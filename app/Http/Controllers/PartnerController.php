<?php

namespace App\Http\Controllers;

use App\Services\InstallmentFinanceService;
use App\Services\PartnerProfitService;
use App\Services\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerController extends SystemController
{
    /**
     * لوحة الشركاء الرئيسية
     */
    public function index()
    {
        $summary = InstallmentFinanceService::treasurySummary();
        $totalCompanyCapital = round((float) ($summary['capital'] ?? 0.0), 2);
        $totalLiquidity = round((float) ($summary['liquidity'] ?? 0.0), 2);

        // الحصص المعتمدة للشركاء وحساب الإدارة (ثابتة ولا تتأثر بتقلبات الربح اللحظي إلا عند الإقفال أو الإيداع/السحب المباشر)
        $sharesSummary = PartnerProfitService::approvedSharesSummary();
        $activePartners       = $sharesSummary['active_partners'];
        $totalPartnersCapital = $sharesSummary['total_partners_capital'];
        $ahmedCapital         = $sharesSummary['ahmed_capital'];
        $totalApprovedCapital = $sharesSummary['total_approved_capital'];
        $ahmedSharePct        = $sharesSummary['ahmed_share_pct'];
        $partnersSharePct     = $sharesSummary['partners_share_pct'];

        // عرض جميع الشركاء في نفس الجدول بدون تقسيم صفحات
        $partners = PartnerProfitService::regularPartnersQuery()
            ->orderBy('status', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // حساب النسب المعتمدة لكل شريك من إجمالي الحصص المعتمدة (وليس من رأس مال الشركة اللحظي المتغير)
        $partners->transform(function ($p) use ($totalApprovedCapital) {
            $cap = (float) $p->capital;
            $ahmedRatio = (float) ($p->ahmed_ratio ?? 30.00);
            $p->capital_share_pct = ($p->status === 'active' && $totalApprovedCapital > 0)
                ? round(($cap / $totalApprovedCapital) * 100, 4)
                : 0.0;
            $p->effective_profit_pct = round($p->capital_share_pct * (1 - ($ahmedRatio / 100)), 4);
            $p->total_earned = (float) DB::table('partner_period_lines')->where('partner_id', $p->id)->sum('net_share');
            $periodWithdrawn = (float) DB::table('partner_period_lines')->where('partner_id', $p->id)->sum('withdrawn_amount');
            $directWithdrawn = (float) DB::table('partner_movements')
                ->where('partner_id', $p->id)
                ->where('type', 'capital_withdrawal')
                ->sum('amount');
            $p->total_withdrawn_profits = round($periodWithdrawn + $directWithdrawn, 2);
            return $p;
        });

        // أرشيف التقفيلات: 10 دورات لكل صفحة
        $periods = DB::table('partner_periods')
            ->orderBy('end_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'periods_page');

        // سجل تاريخ تغير النسب (النسب كانت كام وبقت كام)
        $shareHistories = DB::table('partner_share_histories')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'history_page');

        $historyIds = $shareHistories->pluck('id')->all();
        $historyLinesGrouped = collect();
        if (!empty($historyIds)) {
            $historyLinesGrouped = DB::table('partner_share_history_lines')
                ->whereIn('history_id', $historyIds)
                ->orderByDesc('is_head')
                ->orderBy('partner_id', 'asc')
                ->get()
                ->groupBy('history_id');
        }

        // الخزائن النشطة للإيداع والسحب
        $accounts = DB::table('accounts')
            ->whereIn('category', ['bank_wallet', 'safe_cash'])
            ->get();

        // إجمالي أرباح حساب الإدارة التراكمية من نسب الشغل + حصة الرصيد المدور
        $totalAhmedCommissionsEarned = (float) DB::table('partner_periods')->where('status', 'closed')->sum('total_ahmed_commission');
        $totalAhmedOwnProfitEarned   = (float) DB::table('partner_periods')->where('status', 'closed')->sum('ahmed_own_profit');
        $totalAhmedTotalEarned       = round($totalAhmedCommissionsEarned + $totalAhmedOwnProfitEarned, 2);
        $headPartnerObj              = $sharesSummary['head_partner'] ?? null;
        $ahmedDirectWithdrawn        = $headPartnerObj
            ? (float) DB::table('partner_movements')
                ->where('partner_id', $headPartnerObj->id)
                ->where('type', 'capital_withdrawal')
                ->sum('amount')
            : 0.0;
        $totalAhmedWithdrawn         = round(
            (float) DB::table('partner_periods')->where('status', 'closed')->sum('ahmed_withdrawn_amount') + $ahmedDirectWithdrawn,
            2
        );

        // معاينة سريعة لصافي ربح الدورة الحالية غير المقفلة (تحت التوزيع لحين الإقفال)
        $lastPeriod = DB::table('partner_periods')->where('status', 'closed')->orderBy('end_date', 'desc')->orderBy('id', 'desc')->first();
        $baseCreatedAt = DB::table('partners')->min('created_at');
        $defaultStartDate = $lastPeriod
            ? $lastPeriod->end_date
            : ($baseCreatedAt ? \Carbon\Carbon::parse($baseCreatedAt)->format('Y-m-d') : now()->format('Y-m-d'));
        $livePreview = PartnerProfitService::previewClosing($defaultStartDate, now()->format('Y-m-d'), $totalCompanyCapital);
        $unclosedPeriodProfit = (float) ($livePreview['gross_profit'] ?? 0.0);

        // سجل التقفيلات السنوية ومقارنة نمو رؤوس الأموال عبر السنوات
        $annualSummary = PartnerProfitService::annualClosingsSummary();

        return view('partners.index', compact(
            'partners',
            'activePartners',
            'totalCompanyCapital',
            'totalApprovedCapital',
            'totalPartnersCapital',
            'ahmedCapital',
            'ahmedSharePct',
            'partnersSharePct',
            'totalLiquidity',
            'periods',
            'shareHistories',
            'historyLinesGrouped',
            'accounts',
            'totalAhmedCommissionsEarned',
            'totalAhmedOwnProfitEarned',
            'totalAhmedTotalEarned',
            'totalAhmedWithdrawn',
            'unclosedPeriodProfit',
            'annualSummary'
        ));
    }

    /**
     * صفحة بروفايل الشريك الفردية والشارتات
     */
    public function show($id)
    {
        $partner = DB::table('partners')->where('id', $id)->first();
        if (!$partner) {
            return redirect()->route('partners.index')->with('error', 'الشريك غير موجود');
        }

        // حساب الإدارة له شاشة مستقلة
        if (!empty($partner->is_head) && $partner->status === 'active') {
            return redirect()->route('partners.ahmed');
        }

        $summary = InstallmentFinanceService::treasurySummary();
        $totalCompanyCapital = round((float) ($summary['capital'] ?? 0.0), 2);

        $sharesSummary = PartnerProfitService::approvedSharesSummary();
        $totalApprovedCapital = $sharesSummary['total_approved_capital'];

        $cap = (float) $partner->capital;
        $ahmedRatio = (float) ($partner->ahmed_ratio ?? 30.00);
        $capitalSharePct = ($partner->status === 'active' && $totalApprovedCapital > 0)
            ? round(($cap / $totalApprovedCapital) * 100, 4)
            : 0.0;
        $effectiveProfitPct = round($capitalSharePct * (1 - ($ahmedRatio / 100)), 4);

        // سجل مشاركاته في التقفيلات السابقة (لكل الشارتات والإجماليات)
        $allLines = DB::table('partner_period_lines as l')
            ->join('partner_periods as p', 'l.period_id', '=', 'p.id')
            ->where('l.partner_id', $id)
            ->select('l.*', 'p.period_name', 'p.start_date', 'p.end_date', 'p.status as period_status')
            ->orderBy('p.end_date', 'asc')
            ->orderBy('p.id', 'asc')
            ->get();

        $totalNetEarned = (float) $allLines->sum('net_share');
        $periodWithdrawn = (float) $allLines->sum('withdrawn_amount');
        $totalReinvested = (float) $allLines->sum('reinvested_amount');

        // جدول التقفيلات مع تقسيم 10 لكل صفحة
        $lines = DB::table('partner_period_lines as l')
            ->join('partner_periods as p', 'l.period_id', '=', 'p.id')
            ->where('l.partner_id', $id)
            ->select('l.*', 'p.period_name', 'p.start_date', 'p.end_date', 'p.status as period_status')
            ->orderBy('p.end_date', 'desc')
            ->orderBy('p.id', 'desc')
            ->paginate(10, ['*'], 'lines_page');

        // الحركات المالية المباشرة (إيداعات وسحوبات) مقسمة 10 لكل صفحة
        $movements = DB::table('partner_movements as m')
            ->leftJoin('accounts as a', 'm.account_id', '=', 'a.id')
            ->where('m.partner_id', $id)
            ->select('m.*', 'a.account_name')
            ->orderBy('m.created_at', 'desc')
            ->orderBy('m.id', 'desc')
            ->paginate(10, ['*'], 'movements_page');

        $directCapitalAdditions = round((float) DB::table('partner_movements')
            ->where('partner_id', $id)
            ->where('type', 'capital_increase')
            ->sum('amount'), 2);

        $directCapitalWithdrawals = round((float) DB::table('partner_movements')
            ->where('partner_id', $id)
            ->where('type', 'capital_withdrawal')
            ->sum('amount'), 2);

        $directCapitalTransfersIn = round((float) DB::table('partner_movements')
            ->where('partner_id', $id)
            ->where('type', 'capital_transfer_in')
            ->sum('amount'), 2);

        $directCapitalTransfersOut = round((float) DB::table('partner_movements')
            ->where('partner_id', $id)
            ->where('type', 'capital_transfer_out')
            ->sum('amount'), 2);

        $otherActivePartners = PartnerProfitService::regularPartnersQuery()
            ->where('status', 'active')
            ->where('id', '!=', $id)
            ->orderBy('name', 'asc')
            ->get();

        // إجمالي المسحوب نقداً = مسحوبات أرباح الدورات + المسحوبات المباشرة من الرصيد / رأس المال
        $totalWithdrawn = round($periodWithdrawn + $directCapitalWithdrawals, 2);

        // سجل تاريخ تغير نسبة هذا الشريك (النسبة كانت كام وبقت كام)
        $shareHistoryLines = DB::table('partner_share_history_lines as hl')
            ->join('partner_share_histories as h', 'hl.history_id', '=', 'h.id')
            ->where('hl.partner_id', $id)
            ->select(
                'hl.*',
                'h.event_type',
                'h.title as event_title',
                'h.total_capital_before',
                'h.total_capital_after',
                'h.notes as event_notes',
                'h.created_at as event_date'
            )
            ->orderBy('h.created_at', 'desc')
            ->orderBy('h.id', 'desc')
            ->paginate(10, ['*'], 'share_history_page');

        // بيانات الشارتات: نمو رأس المال + الأرباح مقابل المسحوبات
        $chartLabels = [];
        $chartCapitalGrowth = [];
        $chartProfits = [];
        $chartWithdrawn = [];
        $chartShares = [];

        if ($allLines->isEmpty()) {
            $chartLabels = ['البداية'];
            $chartCapitalGrowth = [(float) $partner->capital];
            $chartProfits = [0];
            $chartWithdrawn = [0];
            $chartShares = [(float) $capitalSharePct];
        } else {
            foreach ($allLines as $line) {
                $chartLabels[] = $line->period_name ?: $line->end_date;
                $chartCapitalGrowth[] = (float) $line->closing_capital;
                $chartProfits[] = (float) $line->net_share;
                $chartWithdrawn[] = (float) $line->withdrawn_amount;
                $chartShares[] = (float) ($line->closing_share_pct > 0 ? $line->closing_share_pct : $line->capital_share_pct);
            }
        }

        $accounts = DB::table('accounts')->whereIn('category', ['bank_wallet', 'safe_cash'])->get();

        // نسب الأرباح المتوقعة لشهور السنة لشارت المحاكاة (المجموع 25% ~ 30%)
        $defaultProjectionRates = [
            ['month' => 'يناير',   'rate' => 1.5],
            ['month' => 'فبراير',  'rate' => 1.5],
            ['month' => 'مارس',    'rate' => 1.5],
            ['month' => 'أبريل',   'rate' => 2.0],
            ['month' => 'مايو',    'rate' => 4.5],
            ['month' => 'يونيو',   'rate' => 6.0],
            ['month' => 'يوليو',   'rate' => 4.0],
            ['month' => 'أغسطس',   'rate' => 3.0],
            ['month' => 'سبتمبر',  'rate' => 2.0],
            ['month' => 'أكتوبر',  'rate' => 1.5],
            ['month' => 'نوفمبر',  'rate' => 1.5],
            ['month' => 'ديسمبر',  'rate' => 1.0],
        ];

        $savedRates = SystemSetting::get('partner_projection_monthly_rates', $defaultProjectionRates);
        if (is_string($savedRates)) {
            $decoded = json_decode($savedRates, true);
            $seasonalMonthlyRates = (is_array($decoded) && count($decoded) === 12) ? $decoded : $defaultProjectionRates;
        } elseif (is_array($savedRates) && count($savedRates) === 12) {
            $seasonalMonthlyRates = $savedRates;
        } else {
            $seasonalMonthlyRates = $defaultProjectionRates;
        }

        $annualLines = \Illuminate\Support\Facades\Schema::hasTable('partner_annual_closing_lines')
            ? DB::table('partner_annual_closing_lines')
                ->where('partner_id', $id)
                ->orderBy('closing_year', 'asc')
                ->get()
            : collect();

        return view('partners.show', compact(
            'partner',
            'capitalSharePct',
            'effectiveProfitPct',
            'totalCompanyCapital',
            'totalApprovedCapital',
            'lines',
            'movements',
            'shareHistoryLines',
            'annualLines',
            'totalNetEarned',
            'totalWithdrawn',
            'totalReinvested',
            'directCapitalAdditions',
            'directCapitalWithdrawals',
            'directCapitalTransfersIn',
            'directCapitalTransfersOut',
            'otherActivePartners',
            'chartLabels',
            'chartCapitalGrowth',
            'chartProfits',
            'chartWithdrawn',
            'chartShares',
            'accounts',
            'seasonalMonthlyRates'
        ));
    }

    /**
     * تحديث نسب الأرباح المتوقعة لشهور السنة لشارت المحاكاة
     */
    public function updateProjectionRates(Request $request)
    {
        $rates = $request->input('rates', []);
        if (!is_array($rates) || count($rates) !== 12) {
            return back()->with('error', 'يجب إدخال نسب الشهور الـ 12 بالكامل');
        }

        $monthNames = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
        $formatted = [];
        foreach ($monthNames as $idx => $mName) {
            $val = isset($rates[$idx]) ? (float) $rates[$idx] : 0.0;
            $formatted[] = [
                'month' => $mName,
                'rate'  => round($val, 2),
            ];
        }

        SystemSetting::set('partner_projection_monthly_rates', $formatted);

        return back()->with('success', 'تم حفظ وتحديث نسب الأرباح المتوقعة لشهور السنة بنجاح');
    }

    /**
     * صفحة حساب الإدارة التفصيلية (أرباح نسب الشغل والحصة المدورة)
     */
    public function ahmedProfile()
    {
        $summary = InstallmentFinanceService::treasurySummary();
        $totalCompanyCapital = round((float) ($summary['capital'] ?? 0.0), 2);

        $sharesSummary = PartnerProfitService::approvedSharesSummary();
        $partners             = $sharesSummary['active_partners'];
        $totalPartnersCapital = $sharesSummary['total_partners_capital'];
        $ahmedCapital         = $sharesSummary['ahmed_capital'];
        $totalApprovedCapital = $sharesSummary['total_approved_capital'];
        $ahmedSharePct        = $sharesSummary['ahmed_share_pct'];
        $headPartner          = $sharesSummary['head_partner'];

        // سجل التقفيلات السابقة (للشارتات والمجاميع)
        $allPeriods = DB::table('partner_periods')
            ->where('status', 'closed')
            ->orderBy('end_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // التقفيلات مقسمة 10 لكل صفحة للجدول
        $periods = DB::table('partner_periods')
            ->where('status', 'closed')
            ->orderBy('end_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10, ['*'], 'periods_page');

        // سجل تغير نسبة حساب الإدارة (كانت كام وبقت كام)
        $shareHistoryLines = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10, 1, ['pageName' => 'share_history_page']);
        $movements = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10, 1, ['pageName' => 'movements_page']);
        $allMovements = collect();
        $directDeposits = 0.0;
        $directWithdrawals = 0.0;

        if ($headPartner) {
            $shareHistoryLines = DB::table('partner_share_history_lines as hl')
                ->join('partner_share_histories as h', 'hl.history_id', '=', 'h.id')
                ->where('hl.partner_id', $headPartner->id)
                ->select(
                    'hl.*',
                    'h.event_type',
                    'h.title as event_title',
                    'h.total_capital_before',
                    'h.total_capital_after',
                    'h.notes as event_notes',
                    'h.created_at as event_date'
                )
                ->orderBy('h.created_at', 'desc')
                ->orderBy('h.id', 'desc')
                ->paginate(10, ['*'], 'share_history_page');

            $movementsQuery = DB::table('partner_movements as m')
                ->leftJoin('accounts as a', 'm.account_id', '=', 'a.id')
                ->where('m.partner_id', $headPartner->id)
                ->select('m.*', 'a.account_name')
                ->orderBy('m.created_at', 'desc')
                ->orderBy('m.id', 'desc');

            $movements = (clone $movementsQuery)->paginate(10, ['*'], 'movements_page');
            $allMovements = $movementsQuery->get();

            $directDeposits = (float) $allMovements
                ->whereIn('type', ['initial_deposit', 'capital_increase'])
                ->sum('amount');
            $directWithdrawals = (float) $allMovements
                ->where('type', 'capital_withdrawal')
                ->sum('amount');
        }

        $chartLabels = [];
        $chartAhmedCapital = [];
        $chartAhmedCommissions = [];
        $chartAhmedOwnProfit = [];
        $chartAhmedTotalProfit = [];

        $totalCommissions = 0.0;
        $totalOwnProfits = 0.0;
        $totalPeriodWithdrawn = 0.0;
        $totalPeriodReinvested = 0.0;

        foreach ($allPeriods as $p) {
            $ahmedOwnProf = (float) ($p->ahmed_own_profit ?? 0.0);
            $ahmedComm    = (float) ($p->total_ahmed_commission ?? 0.0);
            $ahmedTot     = (float) ($p->ahmed_total_profit ?: ($ahmedOwnProf + $ahmedComm));
            $ahmedClosCap = (float) ($p->ahmed_closing_capital ?? 0.0);

            $totalCommissions += $ahmedComm;
            $totalOwnProfits  += $ahmedOwnProf;
            $totalPeriodWithdrawn  += (float) ($p->ahmed_withdrawn_amount ?? 0.0);
            $totalPeriodReinvested += (float) ($p->ahmed_reinvested_amount ?? 0.0);

            $chartLabels[] = $p->period_name ?: $p->end_date;
            $chartAhmedCapital[] = $ahmedClosCap;
            $chartAhmedCommissions[] = $ahmedComm;
            $chartAhmedOwnProfit[] = $ahmedOwnProf;
            $chartAhmedTotalProfit[] = $ahmedTot;
        }

        $totalEarnedAll = round($totalCommissions + $totalOwnProfits, 2);
        $totalCashWithdrawn = round($totalPeriodWithdrawn + $directWithdrawals, 2);

        $annualLines = ($headPartner && \Illuminate\Support\Facades\Schema::hasTable('partner_annual_closing_lines'))
            ? DB::table('partner_annual_closing_lines')
                ->where('partner_id', $headPartner->id)
                ->orderBy('closing_year', 'asc')
                ->get()
            : collect();

        return view('partners.ahmed', compact(
            'headPartner',
            'totalCompanyCapital',
            'totalApprovedCapital',
            'ahmedCapital',
            'ahmedSharePct',
            'totalPartnersCapital',
            'partners',
            'periods',
            'shareHistoryLines',
            'movements',
            'allMovements',
            'annualLines',
            'totalCommissions',
            'totalOwnProfits',
            'totalEarnedAll',
            'totalPeriodWithdrawn',
            'totalPeriodReinvested',
            'directDeposits',
            'directWithdrawals',
            'totalCashWithdrawn',
            'chartLabels',
            'chartAhmedCapital',
            'chartAhmedCommissions',
            'chartAhmedOwnProfit',
            'chartAhmedTotalProfit'
        ));
    }

    /**
     * حفظ شريك جديد
     */
    public function storePartner(Request $request)
    {
        $isHead = $request->boolean('is_head');
        $capitalVal = (float) ($request->capital ?? 0);
        $accountRule = (!$isHead || $capitalVal > 0) ? 'required|exists:accounts,id' : 'nullable|exists:accounts,id';

        $request->validate([
            'name'                     => 'required|string|max:255',
            'phone'                    => 'nullable|string|max:50',
            'capital'                  => ($isHead ? 'nullable|numeric|min:0' : 'required|numeric|gt:0'),
            'ahmed_ratio'              => ($isHead ? 'nullable' : 'required') . '|numeric|min:0|max:100',
            'monthly_fixed_withdrawal' => 'nullable|numeric|min:0',
            'joined_at'                => 'required|date',
            'account_id'               => $accountRule,
            'notes'                    => 'nullable|string',
        ], [
            'account_id.required' => 'اختيار المحفظة / الخزنة المستلمة لرأس المال إجباري ولا يمكن الحفظ بدونها.',
            'account_id.exists'   => 'المحفظة / الخزنة المختارة غير صحيحة.',
            'capital.required'    => 'يرجى إدخال مبلغ رأس المال المودع للشريك.',
            'capital.gt'          => 'يجب أن يكون مبلغ رأس المال أكبر من صفر.',
        ]);

        try {
            $cleanName = trim($request->name);
            if ($dupMsg = \App\Services\UniqueNameGuardService::conflictMessage($cleanName, 'partner')) {
                return back()->withInput()->with('duplicate_warning', $dupMsg);
            }

            $capital = (float) ($request->capital ?? 0);

            if ($capital > 0 && !$request->filled('account_id')) {
                return back()->withInput()->with('error', 'اختيار المحفظة / الخزنة المستلمة لرأس المال إجباري.');
            }

            $partnerId = DB::transaction(function () use ($request, $isHead, $capital) {
                // حساب إدارة واحد فقط في نفس الوقت
                if ($isHead) {
                    DB::table('partners')->update(['is_head' => 0]);
                }

                $newPartnerId = DB::table('partners')->insertGetId([
                    'name'                     => trim($request->name),
                    'phone'                    => trim($request->phone ?? ''),
                    'capital'                  => 0, // سيتم زيادته عبر depositCapital للتأثير على الخزنة وتسجيل هيستوري النسب
                    'initial_capital'          => $capital,
                    'ahmed_ratio'              => $isHead ? 0 : (float) $request->ahmed_ratio,
                    'monthly_fixed_withdrawal' => $request->filled('monthly_fixed_withdrawal') ? (float) $request->monthly_fixed_withdrawal : null,
                    'default_payout_action'    => 'reinvest',
                    'joined_at'                => $request->joined_at,
                    'status'                   => 'active',
                    'is_head'                  => $isHead ? 1 : 0,
                    'notes'                    => $request->notes,
                    'created_at'               => now(),
                    'updated_at'               => now(),
                ]);

                if ($capital > 0) {
                    PartnerProfitService::depositCapital(
                        $newPartnerId,
                        $capital,
                        (int) $request->account_id,
                        "إيداع رأس مال تأسيسي للمساهم: " . trim($request->name),
                        session('auth_user')?->id ?? 1,
                        true
                    );
                }

                return $newPartnerId;
            });

            if ($isHead) {
                return redirect()->route('partners.ahmed')->with('success', "تم تعيين «{$request->name}» كحساب للإدارة بنجاح.");
            }

            return redirect()->route('partners.show', $partnerId)->with('success', "تمت إضافة الشريك «{$request->name}» وإيداع رأس المال في المحفظة بنجاح وتحديث النسب في الهيستوري.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'حدث خطأ أثناء إضافة الشريك: ' . $e->getMessage());
        }
    }

    /**
     * تعديل بيانات الشريك
     */
    public function updatePartner(Request $request, $id)
    {
        $isHead = $request->boolean('is_head');

        $request->validate([
            'name'                     => 'required|string|max:255',
            'phone'                    => 'nullable|string|max:50',
            'joined_at'                => 'nullable|date',
            'ahmed_ratio'              => ($isHead ? 'nullable' : 'required') . '|numeric|min:0|max:100',
            'monthly_fixed_withdrawal' => 'nullable|numeric|min:0',
            'notes'                    => 'nullable|string',
        ]);

        try {
            $existingPartner = DB::table('partners')->where('id', $id)->first();
            $newName = trim($request->name);
            if ($existingPartner && !\App\Services\UniqueNameGuardService::isSameName($newName, $existingPartner->name)) {
                if ($dupMsg = \App\Services\UniqueNameGuardService::conflictMessage($newName, 'partner', $id)) {
                    return back()->withInput()->with('duplicate_warning', $dupMsg);
                }
            }

            if ($isHead) {
                DB::table('partners')->where('id', '!=', $id)->update(['is_head' => 0]);
            }

            $updateData = [
                'name'                     => trim($request->name),
                'phone'                    => trim($request->phone ?? ''),
                'ahmed_ratio'              => $isHead ? 0 : (float) $request->ahmed_ratio,
                'monthly_fixed_withdrawal' => $request->filled('monthly_fixed_withdrawal') ? (float) $request->monthly_fixed_withdrawal : null,
                'is_head'                  => $isHead ? 1 : 0,
                'notes'                    => $request->notes,
                'updated_at'               => now(),
            ];

            if ($request->filled('joined_at')) {
                $updateData['joined_at'] = $request->joined_at;
            }
            // ملاحظة: رأس المال التأسيسي (initial_capital) ثابت ومحفوظ ولا يُسمح بتعديله أبداً

            DB::table('partners')->where('id', $id)->update($updateData);

            return back()->with('success', 'تم تحديث البيانات بنجاح.');
        } catch (\Throwable $e) {
            return back()->with('error', 'خطأ في التحديث: ' . $e->getMessage());
        }
    }

    /**
     * زيادة رأس مال شريك حالي (تودع في الخزنة وتحدث النسب والهيستوري)
     */
    public function addCapital(Request $request, $id)
    {
        $request->validate([
            'amount'     => 'required|numeric|min:0.01',
            'account_id' => 'required|exists:accounts,id',
            'notes'      => 'nullable|string',
        ], [
            'account_id.required' => 'اختيار المحفظة / الخزنة المستلمة للمبلغ إجباري.',
            'account_id.exists'   => 'المحفظة / الخزنة المختارة غير صحيحة.',
            'amount.required'     => 'يرجى إدخال المبلغ المراد إيداعه.',
            'amount.min'          => 'يجب أن يكون المبلغ أكبر من صفر.',
        ]);

        try {
            $partner = DB::table('partners')->where('id', $id)->first();
            $isInitial = $partner && (float) $partner->capital == 0;

            PartnerProfitService::depositCapital(
                (int) $id,
                (float) $request->amount,
                (int) $request->account_id,
                $request->notes,
                session('auth_user')?->id ?? 1,
                $isInitial
            );

            return back()->with('success', 'تم إيداع المبلغ في المحفظة وتزويد الخزنة، وتم تحديث نسب المساهمة وتسجيلها في سجل الهيستوري.');
        } catch (\Throwable $e) {
            return back()->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * سحب من رصيد / رأس مال الشريك (يخصم من الخزنة ويحدث النسب والهيستوري)
     */
    public function withdrawCapital(Request $request, $id)
    {
        $request->validate([
            'amount'     => 'required|numeric|min:0.01',
            'account_id' => 'required|exists:accounts,id',
            'notes'      => 'nullable|string',
        ]);

        try {
            PartnerProfitService::withdrawCapital(
                (int) $id,
                (float) $request->amount,
                (int) $request->account_id,
                $request->notes,
                session('auth_user')?->id ?? 1,
                false
            );

            return back()->with('success', 'تم سحب المبلغ وخصمه من الخزنة، وتم تحديث نسب المساهمة وتسجيلها في سجل الهيستوري.');
        } catch (\Throwable $e) {
            return back()->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * فصل / تقسيم أو تحويل جزء من حصة شريك إلى شريك جديد أو شريك حالي (تحويل دفتري بدون حركة خزينة)
     */
    public function splitCapital(Request $request, $id)
    {
        $targetMode = $request->input('target_mode', 'new');
        $initMode   = $request->input('initial_capital_mode', 'auto');

        $rules = [
            'target_mode'          => 'required|in:new,existing',
            'transfer_amount'      => 'required|numeric|min:0.01',
            'initial_capital_mode' => 'required|in:auto,custom',
            'notes'                => 'nullable|string|max:1000',
        ];

        if ($initMode === 'custom') {
            $rules['custom_initial_transfer'] = 'required|numeric|min:0';
        }

        if ($targetMode === 'new') {
            $rules['new_name']                     = 'required|string|max:255';
            $rules['new_phone']                    = 'nullable|string|max:50';
            $rules['new_joined_at']                = 'nullable|date';
            $rules['new_ahmed_ratio']              = 'required|numeric|min:0|max:100';
            $rules['new_monthly_fixed_withdrawal'] = 'nullable|numeric|min:0';
        } else {
            $rules['target_partner_id'] = 'required|integer|exists:partners,id';
        }

        $request->validate($rules, [
            'transfer_amount.required'         => 'يرجى إدخال المبلغ المطلوب نقله / تقسيمه.',
            'transfer_amount.min'              => 'يجب أن يكون المبلغ المنقول أكبر من صفر.',
            'new_name.required'                => 'يرجى إدخال اسم الشريك الجديد.',
            'new_ahmed_ratio.required'         => 'يرجى إدخال نسبة الإدارة من ربح الشريك الجديد.',
            'target_partner_id.required'       => 'يرجى اختيار الشريك المستلم.',
            'custom_initial_transfer.required' => 'يرجى إدخال قيمة رأس المال التأسيسي المنقول.',
        ]);

        try {
            if ($targetMode === 'new') {
                $cleanName = trim((string) $request->input('new_name'));
                if ($dupMsg = \App\Services\UniqueNameGuardService::conflictMessage($cleanName, 'partner')) {
                    return back()->withInput()->with('duplicate_warning', $dupMsg);
                }
            }

            $targetData = $targetMode === 'new'
                ? [
                    'name'                     => trim((string) $request->input('new_name')),
                    'phone'                    => trim((string) $request->input('new_phone', '')),
                    'joined_at'                => $request->input('new_joined_at'),
                    'ahmed_ratio'              => (float) $request->input('new_ahmed_ratio', 30),
                    'monthly_fixed_withdrawal' => $request->filled('new_monthly_fixed_withdrawal')
                        ? (float) $request->input('new_monthly_fixed_withdrawal')
                        : null,
                ]
                : [
                    'target_partner_id' => (int) $request->input('target_partner_id'),
                ];

            $customInit = $initMode === 'custom'
                ? (float) $request->input('custom_initial_transfer')
                : null;

            $result = PartnerProfitService::splitOrTransferCapital(
                (int) $id,
                (float) $request->input('transfer_amount'),
                $targetMode,
                $targetData,
                $customInit,
                $request->input('notes'),
                session('auth_user')?->id ?? 1
            );

            $amtFormatted  = number_format($result['transfer_amount'], 2);
            $initFormatted = number_format($result['transfer_initial'], 2);

            if ($targetMode === 'new') {
                $msg = "تم فصل وتقسيم مبلغ ({$amtFormatted} ج) من الشريك «{$result['source_name']}» وإنشاء حساب الشريك الجديد «{$result['target_name']}» (شامل {$initFormatted} ج من التأسيسي) بدون لمس الخزينة، وتم تسجيل العملية في سجل تغير النسب.";
            } else {
                $msg = "تم تحويل مبلغ ({$amtFormatted} ج) من حصة «{$result['source_name']}» إلى حصة «{$result['target_name']}» (شامل {$initFormatted} ج من التأسيسي) بدون لمس الخزينة، وتم تسجيل العملية في سجل تغير النسب.";
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'حدث خطأ أثناء تقسيم / تحويل الحصة: ' . $e->getMessage());
        }
    }

    /**
     * تخارج وتصفية شريك نهائياً
     */
    public function exitPartner(Request $request, $id)
    {
        $request->validate([
            'account_id' => 'required|exists:accounts,id',
            'notes'      => 'nullable|string',
        ]);

        try {
            $partner = DB::table('partners')->where('id', $id)->first();
            if (!$partner) throw new \Exception('الشريك غير موجود');
            if (!empty($partner->is_head)) {
                throw new \Exception('لا يمكن تصفية حساب الإدارة الأساسي.');
            }

            $capital = (float) $partner->capital;
            if ($capital > 0) {
                PartnerProfitService::withdrawCapital(
                    (int) $id,
                    $capital,
                    (int) $request->account_id,
                    $request->notes ?: "تصفية وتخارج نهائي للشريك: {$partner->name}",
                    session('auth_user')?->id ?? 1,
                    true
                );
            } else {
                DB::table('partners')->where('id', $id)->update(['status' => 'exited', 'updated_at' => now()]);
            }

            return redirect()->route('partners.index')->with('success', "تمت تصفية الشريك «{$partner->name}» وتخارجه من الشركة وتحديث النسب بنجاح.");
        } catch (\Throwable $e) {
            return back()->with('error', 'خطأ في التخارج: ' . $e->getMessage());
        }
    }

    /**
     * شاشة إعداد وتقفيل الفترة الشهرية (مقفولة تلقائياً على رأس مال آخر إقفال حتى اللحظة الحالية)
     */
    public function closingView(Request $request)
    {
        $lastPeriod    = DB::table('partner_periods')->where('status', 'closed')->orderBy('id', 'desc')->first();
        $baseCreatedAt = DB::table('partners')->min('created_at');
        $startDate     = $lastPeriod
            ? $lastPeriod->end_date
            : ($baseCreatedAt ? \Carbon\Carbon::parse($baseCreatedAt)->format('Y-m-d') : now()->format('Y-m-d'));
        $endDate       = now()->format('Y-m-d');

        $summary = InstallmentFinanceService::treasurySummary();
        $liveClosingCapital = (float) ($summary['capital'] ?? 0.0);

        $preview   = PartnerProfitService::previewClosing($startDate, $endDate, $liveClosingCapital);
        $startDate = $preview['start_date'];

        $accounts = DB::table('accounts')->whereIn('category', ['bank_wallet', 'safe_cash'])->get();

        return view('partners.closing', compact('preview', 'accounts', 'startDate', 'endDate', 'lastPeriod'));
    }

    /**
     * تنفيذ واعتماد تقفيل الفترة
     */
    public function storePeriod(Request $request)
    {
        $request->validate([
            'period_name' => 'required|string|max:255',
            'decisions'   => 'required|array',
            'notes'       => 'nullable|string',
        ]);

        try {
            $lastPeriod    = DB::table('partner_periods')->where('status', 'closed')->orderBy('id', 'desc')->first();
            $baseCreatedAt = DB::table('partners')->min('created_at');
            $startDate     = $lastPeriod
                ? $lastPeriod->end_date
                : ($baseCreatedAt ? \Carbon\Carbon::parse($baseCreatedAt)->format('Y-m-d') : now()->format('Y-m-d'));
            $endDate       = now()->format('Y-m-d');

            $summary = InstallmentFinanceService::treasurySummary();
            $liveClosingCapital = (float) ($summary['capital'] ?? 0.0);

            $preview = PartnerProfitService::previewClosing($startDate, $endDate, $liveClosingCapital);

            $isAnnualClosing = $request->boolean('is_annual_closing');

            $periodId = PartnerProfitService::executeClosing(
                $preview,
                $request->decisions,
                $request->period_name,
                $request->notes,
                session('auth_user')?->id ?? 1,
                $isAnnualClosing
            );

            $msg = "تم اعتماد تقفيل الفترة «{$request->period_name}» وتوزيع الأرباح وتحديث سجل النسب بنجاح.";
            if ($isAnnualClosing || (\Carbon\Carbon::parse($endDate)->month === 12 && \Carbon\Carbon::parse($endDate)->day === 31)) {
                $closingYr = \Carbon\Carbon::parse($endDate)->year;
                $msg .= " كما تم إقفال السنة المالية {$closingYr} وحفظ أرصدة نهاية العام في سجل التقفيلات السنوية مع بقاء رأس المال التأسيسي ثابتاً.";
            }

            return redirect()->route('partners.period.show', $periodId)->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'حدث خطأ أثناء اعتماد التقفيل: ' . $e->getMessage());
        }
    }

    /**
     * تنفيذ إقفال السنة المالية وحفظ أرصدة نهاية العام في سجل التقفيلات السنوية مع الحفاظ على رأس المال التأسيسي ثابتاً
     */
    public function rolloverAnnualCapital(Request $request)
    {
        try {
            $closingYear = (int) $request->input('closing_year', now()->format('Y'));
            $notes       = trim((string) $request->input('notes', ''));
            $count       = PartnerProfitService::executeAnnualCapitalRollover(
                $closingYear,
                session('auth_user')?->id ?? 1,
                null,
                $notes !== '' ? $notes : null
            );

            return redirect()->route('partners.index', ['tab' => 'annual'])->with(
                'success',
                "تم إقفال السنة المالية ({$closingYear}) وحفظ أرصدة نهاية العام لعدد ({$count}) من الشركاء في سجل التقفيلات السنوية مع الحفاظ على رأس المال التأسيسي ثابتاً."
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض تقرير إقفال سنة مالية محددة (قابل للطباعة A4)
     */
    public function showAnnualClosing($year)
    {
        $year = (int) $year;
        $closing = DB::table('partner_annual_closings')->where('closing_year', $year)->first();
        if (!$closing) {
            return redirect()->route('partners.index', ['tab' => 'annual'])->with('error', "لا يوجد إقفال سنوي مسجل لسنة {$year}.");
        }

        $lines = DB::table('partner_annual_closing_lines')
            ->where('closing_year', $year)
            ->orderByDesc('is_head')
            ->orderBy('partner_id', 'asc')
            ->get();

        return view('partners.annual_show', compact('closing', 'lines'));
    }

    /**
     * عرض تفاصيل تقفيل فترة معتمدة سابقة
     */
    public function showPeriod($id)
    {
        $period = DB::table('partner_periods')->where('id', $id)->first();
        if (!$period) {
            return redirect()->route('partners.index')->with('error', 'التقفيلة غير موجودة');
        }

        $lines = DB::table('partner_period_lines as l')
            ->join('partners as p', 'l.partner_id', '=', 'p.id')
            ->leftJoin('accounts as a', 'l.payout_account_id', '=', 'a.id')
            ->where('l.period_id', $id)
            ->select('l.*', 'p.name as partner_name', 'p.phone as partner_phone', 'a.account_name as payout_account_name')
            ->orderBy('l.partner_id', 'asc')
            ->get();

        $ahmedPayoutAccountName = null;
        if (!empty($period->ahmed_payout_account_id)) {
            $ahmedAcc = DB::table('accounts')->where('id', $period->ahmed_payout_account_id)->first();
            $ahmedPayoutAccountName = $ahmedAcc?->account_name;
        }

        return view('partners.period_show', compact('period', 'lines', 'ahmedPayoutAccountName'));
    }
}
