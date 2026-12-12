<?php
/**
 * Server-side eldaba AI analytics & live read-only shop DB advisor for /fawry-shop/.
 * Uses the Gemini Interactions API (POST /v1/interactions) with store=false and strict
 * parameterized, read-only function tools scoped exclusively to fp_* shop tables.
 * API key priority: (1) fp_settings['gemini_api_key'], (2) gitignored ai.local.php, (3) env GEMINI_API_KEY.
 */
declare(strict_types=1);

if (!defined('FP_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

const FP_AI_DEFAULT_MODEL   = 'gemini-4-hydrogen';
const FP_AI_CHAT_MODEL      = 'gemini-3.5-flash-lite';
const FP_AI_FALLBACK_MODEL  = 'gemini-3.1-flash-lite';
const FP_AI_MAX_TOOL_ROUNDS = 6;
const FP_AI_MAX_TOOL_CALLS  = 12;

function fp_gemini_mask_key(string $key): string
{
    $len = strlen($key);
    if ($len <= 8) {
        return $len > 0 ? '••••' : '';
    }
    return substr($key, 0, 4) . '••••••' . substr($key, -3);
}

function fp_gemini_config(PDO $pdo): array
{
    $dbKey = trim((string) fp_get_setting($pdo, 'gemini_api_key', ''));
    $model = trim((string) fp_get_setting($pdo, 'gemini_model', ''));
    $key = '';
    $source = 'none';

    if ($dbKey !== '') {
        $key = $dbKey;
        $source = 'settings';
    } elseif (is_file(__DIR__ . '/ai.local.php')) {
        $local = require __DIR__ . '/ai.local.php';
        if (is_array($local) && !empty($local['api_key'])) {
            $key = trim((string) $local['api_key']);
            $source = 'local_file';
            if ($model === '' && !empty($local['model'])) {
                $model = trim((string) $local['model']);
            }
        }
    }

    if ($key === '' && function_exists('fp_gate_env')) {
        $envKey = trim((string) (fp_gate_env('GEMINI_API_KEY') ?? ''));
        if ($envKey !== '') {
            $key = $envKey;
            $source = 'env';
        }
    }

    if ($model === '') {
        $envModel = function_exists('fp_gate_env') ? trim((string) (fp_gate_env('GEMINI_MODEL') ?? '')) : '';
        $model = $envModel !== '' ? $envModel : FP_AI_DEFAULT_MODEL;
    }

    return [
        'configured' => $key !== '',
        'key'        => $key,
        'source'     => $source,
        'model'      => $model,
        'masked'     => fp_gemini_mask_key($key),
    ];
}

function fp_ai_date($val, string $fallback): string
{
    $s = trim((string) ($val ?? ''));
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) ? $s : $fallback;
}

function fp_ai_month($val, string $fallback): string
{
    $s = trim((string) ($val ?? ''));
    return preg_match('/^\d{4}-\d{2}$/', $s) ? $s : $fallback;
}

function fp_ai_like(string $q): string
{
    return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($q)) . '%';
}

function fp_ai_ref_label(string $ref, bool $isOpening = false): string
{
    if ($isOpening) {
        return 'رصيد افتتاحي';
    }
    static $map = [
        'service'         => 'تنفيذ خدمة',
        'service_credit'  => 'خدمة آجل',
        'topup'           => 'شحن رصيد مكنة/محفظة',
        'rep_credit'      => 'شحن آجل من مندوب',
        'rep_use_advance' => 'استلام شحن مقابل مقدم مندوب',
        'rep_advance'     => 'دفع مقدم لمندوب',
        'rep_pay'         => 'سداد آجل لمندوب',
        'expense'         => 'مصروف تشغيل',
        'capital_deposit' => 'زيادة رأس مال',
        'owner_withdraw'  => 'مسحوبات شخصية',
        'direct_transfer' => 'تحويل مباشر بين الحسابات',
        'eod_settle'      => 'تسوية عمولات',
        'debt_collect'    => 'تحصيل مستحق من عميل',
        'debt_repay'      => 'سداد دين',
        'manual_recv'     => 'مستحق مسجّل يدوياً',
        'manual_pay'      => 'دين مسجّل يدوياً',
        'reversal'        => 'إلغاء وعكس عملية',
        'balance_adjust'  => 'تعديل رصيد',
    ];
    return $map[$ref] ?? 'عملية مالية';
}

function fp_ai_weekday_ar(int $mysqlDow): string
{
    // MySQL DAYOFWEEK(): 1=Sunday ... 7=Saturday
    static $days = [
        1 => 'الأحد',
        2 => 'الاثنين',
        3 => 'الثلاثاء',
        4 => 'الأربعاء',
        5 => 'الخميس',
        6 => 'الجمعة',
        7 => 'السبت',
    ];
    return $days[$mysqlDow] ?? '';
}

function fp_ai_party_kind_ar(string $kind): string
{
    return $kind === 'rep' ? 'مندوب شحن' : ($kind === 'vendor' ? 'مورد / جهة' : 'عميل');
}

function fp_ai_status_ar(string $status): string
{
    return $status === 'voided' ? 'ملغية' : ($status === 'settled' ? 'مسدّدة' : ($status === 'open' ? 'مفتوحة' : 'معتمدة'));
}

function fp_ai_strip_phones(?string $txt): string
{
    $s = trim((string) ($txt ?? ''));
    if ($s === '') {
        return '';
    }
    return (string) preg_replace('/\b(?:\+?2)?01[0125]\d{8}\b/', '[رقم مخفي]', $s);
}

/**
 * Build a compact, privacy-safe live financial snapshot straight from fp_* shop tables.
 */
function fp_build_ai_snapshot(PDO $pdo, array $opts): array
{
    $today  = fp_today();
    $ym     = date('Y-m');
    $period = (string) ($opts['period'] ?? '7');
    $firstDt = (string) ($pdo->query('SELECT MIN(entry_date) FROM fp_journal_entries')->fetchColumn() ?: $today);

    if ($period === 'today') {
        $from = $today; $to = $today; $days = 1; $title = 'النهارده';
    } elseif ($period === 'first10') {
        $from = "{$ym}-01"; $to = "{$ym}-10"; $days = 10; $title = 'أول 10 أيام من الشهر';
    } elseif ($period === 'month') {
        $from = "{$ym}-01"; $to = $today; $days = max(1, (int) date('j')); $title = 'الشهر الحالي';
    } elseif ($period === 'all') {
        $from = min($firstDt, $today); $to = $today;
        $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
        $title = 'منذ البداية حتى اليوم';
    } elseif ($period === 'custom') {
        $f = fp_ai_date($opts['from'] ?? '', date('Y-m-d', strtotime('-6 days')));
        $t = fp_ai_date($opts['to'] ?? '', $today);
        $from = min($f, $t); $to = max($f, $t);
        $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
        $title = "{$from} إلى {$to}";
    } else {
        $n = max(1, min(365, (int) $period ?: 7));
        $from = date('Y-m-d', strtotime('-' . ($n - 1) . ' days'));
        $to = $today; $days = $n; $title = "آخر {$n} أيام";
    }

    $prevFrom = date('Y-m-d', strtotime($from . " -{$days} days"));
    $prevTo   = date('Y-m-d', strtotime($from . ' -1 day'));

    $filterTool    = trim((string) ($opts['tool'] ?? 'all'));
    $filterGroupId = (int) ($opts['group_id'] ?? 0);
    $fSql = '';
    $fParams = [];
    if ($filterTool !== '' && $filterTool !== 'all') {
        $fSql .= ' AND e.ui_cat = ?';
        $fParams[] = $filterTool;
    }
    if ($filterGroupId > 0) {
        $fSql .= ' AND e.group_id = ?';
        $fParams[] = $filterGroupId;
    }

    $periodAgg = function (string $d1, string $d2) use ($pdo, $fSql, $fParams): array {
        $st = $pdo->prepare("
            SELECT COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN 1 ELSE 0 END), 0) AS ops,
                   COUNT(DISTINCT CASE WHEN e.ref_type IN ('service','service_credit') OR e.expense_amount > 0 THEN e.entry_date END) AS active_days,
                   COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN e.cost_amount ELSE 0 END), 0) AS volume,
                   COALESCE(SUM(e.profit_cash), 0) AS p_cash,
                   COALESCE(SUM(e.profit_bal), 0) AS p_bal,
                   COALESCE(SUM(e.profit_credit), 0) AS p_cred,
                   COALESCE(SUM(e.expense_amount), 0) AS expenses
            FROM fp_journal_entries e
            WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0 {$fSql}
        ");
        $st->execute([$d1, $d2, ...$fParams]);
        $r = $st->fetch() ?: [];
        $rev = fp_r2((float) ($r['p_cash'] ?? 0) + (float) ($r['p_bal'] ?? 0) + (float) ($r['p_cred'] ?? 0));
        $exp = fp_r2((float) ($r['expenses'] ?? 0));
        return [
            'from'        => $d1,
            'to'          => $d2,
            'ops'         => (int) ($r['ops'] ?? 0),
            'active_days' => (int) ($r['active_days'] ?? 0),
            'volume'      => fp_r2((float) ($r['volume'] ?? 0)),
            'revenue'     => $rev,
            'profit_cash' => fp_r2((float) ($r['p_cash'] ?? 0)),
            'profit_bal'  => fp_r2((float) ($r['p_bal'] ?? 0)),
            'profit_cred' => fp_r2((float) ($r['p_cred'] ?? 0)),
            'expenses'    => $exp,
            'net_profit'  => fp_r2($rev - $exp),
        ];
    };

    $qSt = $pdo->prepare("
        SELECT SUM(CASE WHEN status='voided' THEN 1 ELSE 0 END) AS voided,
               SUM(CASE WHEN edited_at IS NOT NULL THEN 1 ELSE 0 END) AS edited
        FROM fp_journal_entries e
        WHERE e.entry_date BETWEEN ? AND ? AND e.is_opening = 0 {$fSql}
    ");
    $qSt->execute([$from, $to, ...$fParams]);
    $qr = $qSt->fetch() ?: ['voided' => 0, 'edited' => 0];

    $srvSt = $pdo->prepare("
        SELECT COALESCE(s.name, e.description) AS name,
               COALESCE(g.name, 'عام') AS grp,
               COUNT(*) AS ops,
               ROUND(COALESCE(SUM(e.sale_amount), 0), 2) AS sales,
               ROUND(COALESCE(SUM(e.profit_amount), 0), 2) AS profit
        FROM fp_journal_entries e
        LEFT JOIN fp_services s ON s.id = e.service_id
        LEFT JOIN fp_service_groups g ON g.id = e.group_id
        WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.profit_amount > 0 {$fSql}
        GROUP BY name, grp
        ORDER BY profit DESC
        LIMIT 15
    ");
    $srvSt->execute([$from, $to, ...$fParams]);

    $expSt = $pdo->prepare("
        SELECT a.short_name AS name,
               COUNT(DISTINCT e.id) AS ops,
               ROUND(COALESCE(SUM(l.debit - l.credit), 0), 2) AS total
        FROM fp_journal_lines l
        JOIN fp_journal_entries e ON e.id = l.entry_id
        JOIN fp_accounts a ON a.id = l.account_id
        WHERE e.entry_date BETWEEN ? AND ? AND a.type = 'expense' AND e.status = 'posted' AND e.ref_type <> 'reversal' {$fSql}
        GROUP BY a.id, a.short_name
        HAVING total > 0
        ORDER BY total DESC
        LIMIT 10
    ");
    $expSt->execute([$from, $to, ...$fParams]);

    $histFrom = date('Y-m-d', strtotime($today . ' -13 days'));
    $dSt = $pdo->prepare("
        SELECT e.entry_date AS dt,
               COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN 1 ELSE 0 END), 0) AS ops,
               ROUND(COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit), 0), 2) AS revenue,
               ROUND(COALESCE(SUM(e.expense_amount), 0), 2) AS expenses,
               ROUND(COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN e.cost_amount ELSE 0 END), 0), 2) AS volume
        FROM fp_journal_entries e
        WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0
        GROUP BY e.entry_date
        HAVING ops > 0 OR revenue > 0 OR expenses > 0
        ORDER BY e.entry_date ASC
    ");
    $dSt->execute([$histFrom, $today]);
    $dailyHist = $dSt->fetchAll();
    $rwDays = max(1, count($dailyHist));

    $mRows = $pdo->query("
        SELECT DATE_FORMAT(e.entry_date, '%Y-%m') AS month,
               COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN 1 ELSE 0 END), 0) AS ops,
               COUNT(DISTINCT CASE WHEN e.ref_type IN ('service','service_credit') OR e.expense_amount > 0 THEN e.entry_date END) AS active_days,
               ROUND(COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN e.cost_amount ELSE 0 END), 0), 2) AS volume,
               ROUND(COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit), 0), 2) AS revenue,
               ROUND(COALESCE(SUM(e.expense_amount), 0), 2) AS expenses,
               ROUND(COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit - e.expense_amount), 0), 2) AS net_profit
        FROM fp_journal_entries e
        WHERE e.status = 'posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0
        GROUP BY month
        ORDER BY month DESC
        LIMIT 6
    ")->fetchAll();
    $mRows = array_reverse($mRows);

    $accSt = $pdo->prepare("
        SELECT a.short_name AS name, a.ui_group, ROUND(a.balance, 2) AS balance,
               ROUND(COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.debit ELSE 0 END), 0), 2) AS in_14d,
               ROUND(COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.credit ELSE 0 END), 0), 2) AS out_14d
        FROM fp_accounts a
        LEFT JOIN fp_journal_lines l ON l.account_id = a.id
        LEFT JOIN fp_journal_entries e ON e.id = l.entry_id
            AND e.entry_date BETWEEN ? AND ? AND e.is_opening = 0 AND e.status = 'posted' AND e.ref_type <> 'reversal'
        WHERE a.is_group = 0 AND a.is_active = 1 AND a.type = 'asset' AND a.ui_group NOT IN ('recv','group')
        GROUP BY a.id, a.short_name, a.ui_group, a.balance
        HAVING a.balance <> 0 OR in_14d > 0 OR out_14d > 0 OR a.ui_group = 'cash'
        ORDER BY (a.ui_group = 'cash') DESC, a.balance DESC
    ");
    $accSt->execute([$histFrom, $today]);
    $accs = [];
    foreach ($accSt->fetchAll() as $a) {
        $avgOut = fp_r2((float) $a['out_14d'] / $rwDays);
        $accs[] = [
            'name'          => (string) $a['name'],
            'balance'       => (float) $a['balance'],
            'avg_daily_out' => $avgOut,
            'est_days_left' => $avgOut >= 0.5 ? round((float) $a['balance'] / $avgOut, 1) : null,
        ];
    }

    $reps = [];
    foreach (FawryLedger::repPartyBalances($pdo) as $rb) {
        if ($rb['debt'] > 0 || $rb['advance'] > 0) {
            $reps[] = [
                'name'        => $rb['party_name'],
                'we_owe_them' => $rb['debt'],
                'they_owe_us' => $rb['advance'],
            ];
        }
    }

    $custDebts = $pdo->query("
        SELECT party_name AS name, kind, ROUND(SUM(total_amount - paid_amount), 2) AS remaining
        FROM fp_debts
        WHERE status = 'open'
        GROUP BY party_name, kind
        HAVING remaining > 0
        ORDER BY remaining DESC
        LIMIT 12
    ")->fetchAll();
    foreach ($custDebts as &$cd) {
        $cd['direction'] = $cd['kind'] === 'receivable' ? 'لينا عنده' : 'علينا ليه';
        unset($cd['kind']);
    }
    unset($cd);

    $staffQuick = array_map(fn($u) => [
        'name'   => (string) $u['display_name'],
        'role'   => $u['role'] === 'owner' ? 'المالك / المدير' : 'موظف',
        'active' => (bool) $u['is_active'],
        'ops'    => (int) $u['ops'],
    ], $pdo->query("
        SELECT u.display_name, u.role, u.is_active,
               SUM(CASE WHEN e.id IS NOT NULL AND e.status='posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0 THEN 1 ELSE 0 END) AS ops
        FROM fp_users u
        LEFT JOIN fp_journal_entries e ON e.created_by = u.id
        GROUP BY u.id, u.display_name, u.role, u.is_active
        ORDER BY u.id ASC
        LIMIT 25
    ")->fetchAll());

    $ig = FawryLedger::verifyIntegrity($pdo);
    $openSum = (float) $pdo->query("SELECT COALESCE(SUM(CASE WHEN type='asset' THEN opening_balance WHEN type='liability' THEN -opening_balance ELSE 0 END), 0) FROM fp_accounts WHERE is_group = 0")->fetchColumn();
    $totalEntriesAll = (int) $pdo->query('SELECT COUNT(*) FROM fp_journal_entries')->fetchColumn();

    return [
        'shop_name'         => fp_get_setting($pdo, 'shop_name', 'محل خدمات دفع إلكتروني'),
        'currency'          => 'جنيه مصري (ج)',
        'today_date'        => $today,
        'day_of_month'      => (int) date('j'),
        'first_record_date' => $firstDt,
        'total_records_all' => $totalEntriesAll,
        'period_title'      => $title,
        'filters'           => ['tool' => $filterTool, 'group_id' => $filterGroupId],
        'position_now'      => [
            'net_capital'       => fp_r2((float) $ig['capital_by_formula']),
            'opening_capital'   => fp_r2($openSum),
            'cash_in_drawer'    => fp_r2((float) $ig['cash_liquidity']),
            'digital_balances'  => fp_r2((float) $ig['digital_balances']),
            'receivables_total' => fp_r2((float) $ig['receivables']),
            'payables_total'    => fp_r2((float) $ig['payables']),
            'balanced'          => (bool) ($ig['equation_balanced'] ?? true),
        ],
        'current_period'    => array_merge($periodAgg($from, $to), [
            'voided_ops' => (int) ($qr['voided'] ?? 0),
            'edited_ops' => (int) ($qr['edited'] ?? 0),
        ]),
        'previous_period'   => $periodAgg($prevFrom, $prevTo),
        'daily_last_14d'    => $dailyHist,
        'monthly_last_6m'   => $mRows,
        'accounts_status'   => $accs,
        'top_services'      => $srvSt->fetchAll(),
        'expenses_by_item'  => $expSt->fetchAll(),
        'reps_balances'     => $reps,
        'other_open_debts'  => $custDebts,
        'staff_list'        => $staffQuick,
    ];
}

/**
 * Function tool declarations strictly scoped to read-only queries over /fawry-shop/ (fp_* tables).
 */
function fp_ai_tool_declarations(): array
{
    return [
        [
            'type'        => 'function',
            'name'        => 'search_entries',
            'description' => 'Search and list individual shop operations/transactions with filters and matching aggregate totals. Use this when asked about specific dates, times, notes, individual operations, largest/smallest entries, voided or edited entries, credit sales, or entries for a specific service, account, party, or employee.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'from_date'    => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD (inclusive).'],
                    'to_date'      => ['type' => 'string', 'description' => 'End date YYYY-MM-DD (inclusive).'],
                    'query'        => ['type' => 'string', 'description' => 'Text to search in description, notes, entry_no, service name, or party name.'],
                    'status'       => ['type' => 'string', 'enum' => ['posted', 'voided', 'all'], 'description' => 'Entry status filter (default posted).'],
                    'only_edited'  => ['type' => 'boolean', 'description' => 'If true, return only entries that were edited after creation.'],
                    'only_credit'  => ['type' => 'boolean', 'description' => 'If true, return only credit (deferred/آجل) service entries.'],
                    'ref_type'     => ['type' => 'string', 'description' => 'Optional operation type: service, service_credit, topup, rep_credit, rep_use_advance, rep_advance, rep_pay, expense, capital_deposit, owner_withdraw, direct_transfer, eod_settle, debt_collect, debt_repay, manual_recv, manual_pay, reversal, balance_adjust.'],
                    'service_name' => ['type' => 'string', 'description' => 'Partial service name in Arabic.'],
                    'group_name'   => ['type' => 'string', 'description' => 'Partial service group name in Arabic (e.g. فواتير، معاشات، محافظ).'],
                    'account_name' => ['type' => 'string', 'description' => 'Partial account/machine/wallet name (e.g. الدرج، إيرتايم، الرئيسي، إنستاباي، VF).'],
                    'party_name'   => ['type' => 'string', 'description' => 'Partial customer, vendor, or rep name.'],
                    'staff_name'   => ['type' => 'string', 'description' => 'Partial employee display name or username who created the entry.'],
                    'min_amount'   => ['type' => 'number', 'description' => 'Minimum operation amount (EGP).'],
                    'max_amount'   => ['type' => 'number', 'description' => 'Maximum operation amount (EGP).'],
                    'sort'         => ['type' => 'string', 'enum' => ['newest', 'oldest', 'amount_desc', 'profit_desc'], 'description' => 'Sort order (default newest).'],
                    'limit'        => ['type' => 'integer', 'description' => 'Max rows to return (1 to 50, default 20).'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_entry_details',
            'description' => 'Get full details of a single operation by numeric entry_id or entry_no, including exact time, notes, edit history log, who created/edited it, and balance movements on each affected account.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'entry_id' => ['type' => 'integer', 'description' => 'Numeric ID of the entry.'],
                    'entry_no' => ['type' => 'string', 'description' => 'Entry reference number (e.g. JE-...).'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_daily_summary',
            'description' => 'Get day-by-day summary (weekday name, ops count, volume, revenue, profit cash/balance/credit, expenses, net profit, voided/edited counts) for any date range up to 90 days. Use for dates older than 14 days, best/worst day, comparing two dates, or day-by-day breakdowns.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'from_date'  => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD.'],
                    'to_date'    => ['type' => 'string', 'description' => 'End date YYYY-MM-DD.'],
                    'group_name' => ['type' => 'string', 'description' => 'Optional partial service group name filter.'],
                    'staff_name' => ['type' => 'string', 'description' => 'Optional partial employee name filter.'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_monthly_summary',
            'description' => 'Get complete month-by-month financial performance and cumulative capital growth across the shop history (or between from_month and to_month YYYY-MM).',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'from_month' => ['type' => 'string', 'description' => 'Optional start month YYYY-MM.'],
                    'to_month'   => ['type' => 'string', 'description' => 'Optional end month YYYY-MM.'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_hourly_and_weekday_pattern',
            'description' => 'Analyze busiest hours of the day (0-23) and busiest days of the week by operation count, volume, and profit across a date range.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'from_date' => ['type' => 'string', 'description' => 'Optional start date YYYY-MM-DD. Defaults to all history.'],
                    'to_date'   => ['type' => 'string', 'description' => 'Optional end date YYYY-MM-DD. Defaults to today.'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'list_parties_debts',
            'description' => 'List all shipping reps (open and settled), all customer/vendor debts and receivables (open, settled, voided, or all), and registered party directory matching an optional search term.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'kind'   => ['type' => 'string', 'enum' => ['all', 'rep', 'receivable', 'payable'], 'description' => 'Party/debt category filter (default all).'],
                    'status' => ['type' => 'string', 'enum' => ['open', 'settled', 'voided', 'all'], 'description' => 'Settlement status filter (default all).'],
                    'query'  => ['type' => 'string', 'description' => 'Optional partial party name search.'],
                    'limit'  => ['type' => 'integer', 'description' => 'Max rows per list (1 to 60, default 40).'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_party_statement',
            'description' => 'Get the full detailed account statement for a specific customer, vendor, or shipping rep by name (or party_id), including current open balance, all bills (open/settled/voided), all installment payments with dates and accounts, and shipping rep charge/payment movements.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'party_name'      => ['type' => 'string', 'description' => 'Partial or full name of the customer, vendor, or rep.'],
                    'party_id'        => ['type' => 'integer', 'description' => 'Optional numeric party ID if known.'],
                    'include_settled' => ['type' => 'boolean', 'description' => 'Include fully settled debts and history (default true).'],
                    'limit'           => ['type' => 'integer', 'description' => 'Max movement lines to return (1 to 60, default 35).'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_account_activity',
            'description' => 'List all shop tools/machines/wallets/cash drawer (including zero-balance or inactive accounts) with opening and current balances, total money in/out during a date range, and recent movements when account_name is specified.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'account_name'     => ['type' => 'string', 'description' => 'Optional partial name of a specific account/machine/wallet to fetch recent movements for.'],
                    'from_date'        => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD (default 30 days ago).'],
                    'to_date'          => ['type' => 'string', 'description' => 'End date YYYY-MM-DD (default today).'],
                    'include_inactive' => ['type' => 'boolean', 'description' => 'Include deactivated accounts (default false).'],
                    'limit'            => ['type' => 'integer', 'description' => 'Max movement rows if account_name is provided (1 to 40, default 25).'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_services_breakdown',
            'description' => 'Get complete breakdown of all services and service groups (ops, cost, sales, profit, average profit per operation, profit margin %) for any date range, optionally including services with zero operations.',
            'parameters'  => [
                'type'         => 'object',
                'properties'   => [
                    'from_date'    => ['type' => 'string', 'description' => 'Optional start date YYYY-MM-DD (defaults to all history).'],
                    'to_date'      => ['type' => 'string', 'description' => 'Optional end date YYYY-MM-DD (defaults to today).'],
                    'group_name'   => ['type' => 'string', 'description' => 'Optional partial group name filter.'],
                    'include_zero' => ['type' => 'boolean', 'description' => 'If true, include active catalog services that had 0 operations in the range.'],
                    'limit'        => ['type' => 'integer', 'description' => 'Max service rows (1 to 80, default 50).'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_expenses_breakdown',
            'description' => 'Get all expense categories and optionally individual expense records (date, time, category, paid-from account, amount, notes, employee) for any date range.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'from_date'     => ['type' => 'string', 'description' => 'Optional start date YYYY-MM-DD (defaults to all history).'],
                    'to_date'       => ['type' => 'string', 'description' => 'Optional end date YYYY-MM-DD (defaults to today).'],
                    'category_name' => ['type' => 'string', 'description' => 'Optional partial expense item name filter.'],
                    'include_items' => ['type' => 'boolean', 'description' => 'Include individual expense entries (default true).'],
                    'limit'         => ['type' => 'integer', 'description' => 'Max individual expense entries (1 to 50, default 30).'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_staff_activity',
            'description' => 'Get activity and audit summary per shop user/employee (display name, role, active status, operations created, total volume, total profit, expenses recorded, edited count, voided count, first/last operation timestamp) for any date range.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'from_date'  => ['type' => 'string', 'description' => 'Optional start date YYYY-MM-DD (defaults to all history).'],
                    'to_date'    => ['type' => 'string', 'description' => 'Optional end date YYYY-MM-DD (defaults to today).'],
                    'staff_name' => ['type' => 'string', 'description' => 'Optional partial employee name filter.'],
                ],
            ],
        ],
        [
            'type'        => 'function',
            'name'        => 'get_capital_and_transfers',
            'description' => 'Get opening balances, capital deposits/funding, owner personal drawings/withdrawals, direct transfers between accounts, top-ups, and balance adjustments across any date range, plus live capital equation.',
            'parameters'  => [
                'type'       => 'object',
                'properties' => [
                    'from_date' => ['type' => 'string', 'description' => 'Optional start date YYYY-MM-DD (defaults to all history).'],
                    'to_date'   => ['type' => 'string', 'description' => 'Optional end date YYYY-MM-DD (defaults to today).'],
                    'limit'     => ['type' => 'integer', 'description' => 'Max records to return (1 to 50, default 30).'],
                ],
            ],
        ],
    ];
}

/**
 * Execute a whitelisted, parameterized, strictly read-only tool over fp_* shop tables.
 */
function fp_ai_execute_tool(PDO $pdo, string $name, array $args): array
{
    $today   = fp_today();
    $firstDt = (string) ($pdo->query('SELECT MIN(entry_date) FROM fp_journal_entries')->fetchColumn() ?: $today);

    switch ($name) {
        case 'search_entries': {
            $where = ['1=1'];
            $params = [];

            if (!empty($args['from_date'])) {
                $where[] = 'e.entry_date >= ?';
                $params[] = fp_ai_date($args['from_date'], $firstDt);
            }
            if (!empty($args['to_date'])) {
                $where[] = 'e.entry_date <= ?';
                $params[] = fp_ai_date($args['to_date'], $today);
            }
            $status = (string) ($args['status'] ?? 'posted');
            if ($status === 'posted') {
                $where[] = "e.status = 'posted' AND e.ref_type <> 'reversal'";
            } elseif ($status === 'voided') {
                $where[] = "e.status = 'voided'";
            }
            if (!empty($args['only_edited'])) {
                $where[] = 'e.edited_at IS NOT NULL';
            }
            if (!empty($args['only_credit'])) {
                $where[] = 'e.is_credit = 1';
            }
            if (!empty($args['ref_type'])) {
                $where[] = 'e.ref_type = ?';
                $params[] = trim((string) $args['ref_type']);
            }
            if (!empty($args['query'])) {
                $lk = fp_ai_like((string) $args['query']);
                $where[] = '(e.description LIKE ? OR e.notes LIKE ? OR e.entry_no LIKE ? OR s.name LIKE ? OR p.name LIKE ?)';
                array_push($params, $lk, $lk, $lk, $lk, $lk);
            }
            if (!empty($args['service_name'])) {
                $where[] = '(s.name LIKE ? OR e.description LIKE ?)';
                $lk = fp_ai_like((string) $args['service_name']);
                array_push($params, $lk, $lk);
            }
            if (!empty($args['group_name'])) {
                $where[] = 'g.name LIKE ?';
                $params[] = fp_ai_like((string) $args['group_name']);
            }
            if (!empty($args['account_name'])) {
                $lk = fp_ai_like((string) $args['account_name']);
                $where[] = 'EXISTS (SELECT 1 FROM fp_journal_lines jl JOIN fp_accounts ja ON ja.id = jl.account_id WHERE jl.entry_id = e.id AND (ja.short_name LIKE ? OR ja.name LIKE ?))';
                array_push($params, $lk, $lk);
            }
            if (!empty($args['party_name'])) {
                $lk = fp_ai_like((string) $args['party_name']);
                $where[] = '(p.name LIKE ? OR e.description LIKE ? OR EXISTS (SELECT 1 FROM fp_debts d WHERE d.entry_id = e.id AND d.party_name LIKE ?))';
                array_push($params, $lk, $lk, $lk);
            }
            if (!empty($args['staff_name'])) {
                $lk = fp_ai_like((string) $args['staff_name']);
                $where[] = '(u.display_name LIKE ? OR u.username LIKE ?)';
                array_push($params, $lk, $lk);
            }
            if (isset($args['min_amount']) && is_numeric($args['min_amount'])) {
                $where[] = 'GREATEST(e.cost_amount, e.sale_amount, e.expense_amount) >= ?';
                $params[] = (float) $args['min_amount'];
            }
            if (isset($args['max_amount']) && is_numeric($args['max_amount'])) {
                $where[] = 'GREATEST(e.cost_amount, e.sale_amount, e.expense_amount) <= ?';
                $params[] = (float) $args['max_amount'];
            }

            $wSql = implode(' AND ', $where);
            $joins = '
                FROM fp_journal_entries e
                LEFT JOIN fp_services s ON s.id = e.service_id
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_parties p ON p.id = e.party_id
                LEFT JOIN fp_accounts a1 ON a1.id = e.primary_account_id
                LEFT JOIN fp_accounts a2 ON a2.id = e.secondary_account_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                LEFT JOIN fp_users ue ON ue.id = e.edited_by
            ';

            $aggSt = $pdo->prepare("
                SELECT COUNT(*) AS total_matched,
                       ROUND(COALESCE(SUM(GREATEST(e.cost_amount, e.sale_amount)), 0), 2) AS total_volume,
                       ROUND(COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit), 0), 2) AS total_profit,
                       ROUND(COALESCE(SUM(e.expense_amount), 0), 2) AS total_expenses
                {$joins}
                WHERE {$wSql}
            ");
            $aggSt->execute($params);
            $agg = $aggSt->fetch() ?: [];

            $sort = (string) ($args['sort'] ?? 'newest');
            $orderSql = match ($sort) {
                'oldest'      => 'e.entry_date ASC, e.entry_time ASC, e.id ASC',
                'amount_desc' => 'GREATEST(e.cost_amount, e.sale_amount, e.expense_amount) DESC, e.id DESC',
                'profit_desc' => 'e.profit_amount DESC, e.id DESC',
                default       => 'e.entry_date DESC, e.entry_time DESC, e.id DESC',
            };
            $limit = max(1, min(50, (int) ($args['limit'] ?? 20)));

            $st = $pdo->prepare("
                SELECT e.id, e.entry_no, e.entry_date, e.entry_time, e.ref_type, e.is_opening, e.status,
                       e.is_credit, e.cost_amount, e.sale_amount, e.profit_amount,
                       e.profit_cash, e.profit_bal, e.profit_credit, e.expense_amount,
                       e.description, e.notes, e.edited_at,
                       s.name AS service_name, g.name AS group_name, p.name AS party_name,
                       a1.short_name AS primary_account, a2.short_name AS secondary_account,
                       u.display_name AS created_by_name, ue.display_name AS edited_by_name
                {$joins}
                WHERE {$wSql}
                ORDER BY {$orderSql}
                LIMIT {$limit}
            ");
            $st->execute($params);
            $rows = [];
            foreach ($st->fetchAll() as $r) {
                $rows[] = [
                    'id'                => (int) $r['id'],
                    'entry_no'          => (string) $r['entry_no'],
                    'date'              => (string) $r['entry_date'],
                    'time'              => substr((string) $r['entry_time'], 0, 5),
                    'type'              => fp_ai_ref_label((string) $r['ref_type'], (bool) $r['is_opening']),
                    'status'            => fp_ai_status_ar((string) $r['status']),
                    'description'       => fp_ai_strip_phones((string) $r['description']),
                    'notes'             => fp_ai_strip_phones($r['notes']),
                    'service'           => $r['service_name'] ?: null,
                    'group'             => $r['group_name'] ?: null,
                    'party'             => $r['party_name'] ?: null,
                    'primary_account'   => $r['primary_account'] ?: null,
                    'secondary_account' => $r['secondary_account'] ?: null,
                    'cost'              => fp_r2((float) $r['cost_amount']),
                    'sale'              => fp_r2((float) $r['sale_amount']),
                    'profit'            => fp_r2((float) $r['profit_amount']),
                    'expense'           => fp_r2((float) $r['expense_amount']),
                    'is_credit'         => (bool) $r['is_credit'],
                    'created_by'        => $r['created_by_name'] ?: 'النظام',
                    'edited'            => $r['edited_at'] !== null ? ($r['edited_at'] . ($r['edited_by_name'] ? ' بواسطة ' . $r['edited_by_name'] : '')) : null,
                ];
            }
            return [
                'summary' => [
                    'total_matched'  => (int) ($agg['total_matched'] ?? 0),
                    'shown_rows'     => count($rows),
                    'total_volume'   => (float) ($agg['total_volume'] ?? 0),
                    'total_profit'   => (float) ($agg['total_profit'] ?? 0),
                    'total_expenses' => (float) ($agg['total_expenses'] ?? 0),
                ],
                'entries' => $rows,
            ];
        }

        case 'get_entry_details': {
            $id = (int) ($args['entry_id'] ?? 0);
            $no = trim((string) ($args['entry_no'] ?? ''));
            if ($id <= 0 && $no === '') {
                return ['error' => 'حدد رقم العملية (entry_id أو entry_no).'];
            }
            $st = $pdo->prepare("
                SELECT e.*, s.name AS service_name, g.name AS group_name, p.name AS party_name,
                       u.display_name AS created_by_name, ue.display_name AS edited_by_name
                FROM fp_journal_entries e
                LEFT JOIN fp_services s ON s.id = e.service_id
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_parties p ON p.id = e.party_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                LEFT JOIN fp_users ue ON ue.id = e.edited_by
                WHERE " . ($id > 0 ? 'e.id = ?' : 'e.entry_no = ?') . '
                LIMIT 1
            ');
            $st->execute([$id > 0 ? $id : $no]);
            $e = $st->fetch();
            if (!$e) {
                return ['found' => false, 'message' => 'لا توجد عملية بهذا الرقم.'];
            }
            $lSt = $pdo->prepare("
                SELECT a.short_name, a.normal_side, l.debit, l.credit, l.line_note, p.name AS party_name
                FROM fp_journal_lines l
                JOIN fp_accounts a ON a.id = l.account_id
                LEFT JOIN fp_parties p ON p.id = l.party_id
                WHERE l.entry_id = ?
                ORDER BY l.id ASC
            ");
            $lSt->execute([(int) $e['id']]);
            $moves = [];
            foreach ($lSt->fetchAll() as $l) {
                $dr = (float) $l['debit'];
                $cr = (float) $l['credit'];
                $isNormalInc = ($l['normal_side'] === 'debit') ? ($dr > 0) : ($cr > 0);
                $amt = max($dr, $cr);
                $moves[] = [
                    'account'   => (string) $l['short_name'],
                    'direction' => $isNormalInc ? 'زيادة' : 'نقص',
                    'amount'    => fp_r2($amt),
                    'party'     => $l['party_name'] ?: null,
                    'note'      => fp_ai_strip_phones($l['line_note']),
                ];
            }
            return [
                'found'             => true,
                'id'                => (int) $e['id'],
                'entry_no'          => (string) $e['entry_no'],
                'date'              => (string) $e['entry_date'],
                'time'              => substr((string) $e['entry_time'], 0, 8),
                'type'              => fp_ai_ref_label((string) $e['ref_type'], (bool) $e['is_opening']),
                'status'            => fp_ai_status_ar((string) $e['status']),
                'description'       => fp_ai_strip_phones((string) $e['description']),
                'notes'             => fp_ai_strip_phones($e['notes']),
                'service'           => $e['service_name'] ?: null,
                'group'             => $e['group_name'] ?: null,
                'party'             => $e['party_name'] ?: null,
                'cost'              => fp_r2((float) $e['cost_amount']),
                'sale'              => fp_r2((float) $e['sale_amount']),
                'profit'            => fp_r2((float) $e['profit_amount']),
                'profit_cash'       => fp_r2((float) $e['profit_cash']),
                'profit_balance'    => fp_r2((float) $e['profit_bal']),
                'profit_credit'     => fp_r2((float) $e['profit_credit']),
                'expense'           => fp_r2((float) $e['expense_amount']),
                'created_by'        => $e['created_by_name'] ?: 'النظام',
                'created_at'        => (string) $e['created_at'],
                'edited_by'         => $e['edited_by_name'] ?: null,
                'edited_at'         => $e['edited_at'] ?: null,
                'edit_log'          => $e['edit_log'] ? fp_ai_strip_phones((string) $e['edit_log']) : null,
                'reversed_entry_id' => $e['reversed_entry_id'] ? (int) $e['reversed_entry_id'] : null,
                'replaces_entry_id' => $e['replaces_entry_id'] ? (int) $e['replaces_entry_id'] : null,
                'balance_movements' => $moves,
            ];
        }

        case 'get_daily_summary': {
            $to   = fp_ai_date($args['to_date'] ?? '', $today);
            $defFrom = date('Y-m-d', strtotime($to . ' -29 days'));
            $from = fp_ai_date($args['from_date'] ?? '', max($firstDt, $defFrom));
            if ($from > $to) {
                [$from, $to] = [$to, $from];
            }
            if ((strtotime($to) - strtotime($from)) > 90 * 86400) {
                $from = date('Y-m-d', strtotime($to . ' -89 days'));
            }
            $where = ['e.entry_date BETWEEN ? AND ?', 'e.is_opening = 0'];
            $params = [$from, $to];
            if (!empty($args['group_name'])) {
                $where[] = 'g.name LIKE ?';
                $params[] = fp_ai_like((string) $args['group_name']);
            }
            if (!empty($args['staff_name'])) {
                $lk = fp_ai_like((string) $args['staff_name']);
                $where[] = '(u.display_name LIKE ? OR u.username LIKE ?)';
                array_push($params, $lk, $lk);
            }
            $st = $pdo->prepare("
                SELECT e.entry_date AS dt,
                       DAYOFWEEK(e.entry_date) AS dow,
                       SUM(CASE WHEN e.status='posted' AND e.ref_type IN ('service','service_credit') THEN 1 ELSE 0 END) AS ops,
                       ROUND(COALESCE(SUM(CASE WHEN e.status='posted' AND e.ref_type IN ('service','service_credit') THEN e.cost_amount ELSE 0 END), 0), 2) AS volume,
                       ROUND(COALESCE(SUM(CASE WHEN e.status='posted' AND e.ref_type <> 'reversal' THEN e.profit_cash ELSE 0 END), 0), 2) AS profit_cash,
                       ROUND(COALESCE(SUM(CASE WHEN e.status='posted' AND e.ref_type <> 'reversal' THEN e.profit_bal ELSE 0 END), 0), 2) AS profit_balance,
                       ROUND(COALESCE(SUM(CASE WHEN e.status='posted' AND e.ref_type <> 'reversal' THEN e.profit_credit ELSE 0 END), 0), 2) AS profit_credit,
                       ROUND(COALESCE(SUM(CASE WHEN e.status='posted' AND e.ref_type <> 'reversal' THEN e.expense_amount ELSE 0 END), 0), 2) AS expenses,
                       SUM(CASE WHEN e.status='voided' THEN 1 ELSE 0 END) AS voided,
                       SUM(CASE WHEN e.edited_at IS NOT NULL THEN 1 ELSE 0 END) AS edited
                FROM fp_journal_entries e
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                WHERE " . implode(' AND ', $where) . "
                GROUP BY e.entry_date, dow
                ORDER BY e.entry_date ASC
            ");
            $st->execute($params);
            $days = [];
            foreach ($st->fetchAll() as $r) {
                $rev = fp_r2((float) $r['profit_cash'] + (float) $r['profit_balance'] + (float) $r['profit_credit']);
                $exp = fp_r2((float) $r['expenses']);
                $days[] = [
                    'date'           => (string) $r['dt'],
                    'weekday'        => fp_ai_weekday_ar((int) $r['dow']),
                    'ops'            => (int) $r['ops'],
                    'volume'         => (float) $r['volume'],
                    'revenue'        => $rev,
                    'profit_cash'    => (float) $r['profit_cash'],
                    'profit_balance' => (float) $r['profit_balance'],
                    'profit_credit'  => (float) $r['profit_credit'],
                    'expenses'       => $exp,
                    'net_profit'     => fp_r2($rev - $exp),
                    'voided'         => (int) $r['voided'],
                    'edited'         => (int) $r['edited'],
                ];
            }
            return ['from' => $from, 'to' => $to, 'active_days' => count($days), 'days' => $days];
        }

        case 'get_monthly_summary': {
            $openSum = fp_r2((float) $pdo->query("SELECT COALESCE(SUM(CASE WHEN type='asset' THEN opening_balance WHEN type='liability' THEN -opening_balance ELSE 0 END), 0) FROM fp_accounts WHERE is_group = 0")->fetchColumn());
            $rows = $pdo->query("
                SELECT DATE_FORMAT(e.entry_date, '%Y-%m') AS month,
                       SUM(CASE WHEN e.is_opening = 0 AND e.ref_type IN ('service','service_credit') THEN 1 ELSE 0 END) AS ops,
                       COUNT(DISTINCT CASE WHEN e.is_opening = 0 AND (e.ref_type IN ('service','service_credit') OR e.expense_amount > 0) THEN e.entry_date END) AS active_days,
                       ROUND(COALESCE(SUM(CASE WHEN e.is_opening = 0 AND e.ref_type IN ('service','service_credit') THEN e.cost_amount ELSE 0 END), 0), 2) AS volume,
                       ROUND(COALESCE(SUM(CASE WHEN e.is_opening = 0 THEN e.profit_cash ELSE 0 END), 0), 2) AS profit_cash,
                       ROUND(COALESCE(SUM(CASE WHEN e.is_opening = 0 THEN e.profit_bal ELSE 0 END), 0), 2) AS profit_balance,
                       ROUND(COALESCE(SUM(CASE WHEN e.is_opening = 0 THEN e.profit_credit ELSE 0 END), 0), 2) AS profit_credit,
                       ROUND(COALESCE(SUM(CASE WHEN e.is_opening = 0 THEN e.expense_amount ELSE 0 END), 0), 2) AS expenses,
                       ROUND(COALESCE(SUM(CASE WHEN e.ref_type = 'capital_deposit' THEN GREATEST(e.cost_amount, e.sale_amount) ELSE 0 END), 0), 2) AS capital_added,
                       ROUND(COALESCE(SUM(CASE WHEN e.ref_type = 'owner_withdraw' THEN GREATEST(e.cost_amount, e.sale_amount) ELSE 0 END), 0), 2) AS owner_withdrawals
                FROM fp_journal_entries e
                WHERE e.status = 'posted' AND e.ref_type <> 'reversal'
                GROUP BY month
                ORDER BY month ASC
            ")->fetchAll();
            $fromM = !empty($args['from_month']) ? fp_ai_month($args['from_month'], '2000-01') : '2000-01';
            $toM   = !empty($args['to_month']) ? fp_ai_month($args['to_month'], '2099-12') : '2099-12';
            $runningCap = $openSum;
            $out = [];
            foreach ($rows as $r) {
                $m = (string) $r['month'];
                $startCap = $runningCap;
                $rev = fp_r2((float) $r['profit_cash'] + (float) $r['profit_balance'] + (float) $r['profit_credit']);
                $exp = fp_r2((float) $r['expenses']);
                $net = fp_r2($rev - $exp);
                $added = fp_r2((float) $r['capital_added']);
                $withd = fp_r2((float) $r['owner_withdrawals']);
                $runningCap = fp_r2($startCap + $net + $added - $withd);
                if ($m >= $fromM && $m <= $toM) {
                    $out[] = [
                        'month'             => $m,
                        'ops'               => (int) $r['ops'],
                        'active_days'       => (int) $r['active_days'],
                        'volume'            => (float) $r['volume'],
                        'revenue'           => $rev,
                        'expenses'          => $exp,
                        'net_profit'        => $net,
                        'capital_added'     => $added,
                        'owner_withdrawals' => $withd,
                        'capital_start'     => $startCap,
                        'capital_end'       => $runningCap,
                        'growth_pct'        => $startCap > 0 ? round(($net / $startCap) * 100, 1) : null,
                    ];
                }
            }
            return ['opening_capital' => $openSum, 'months_count' => count($out), 'months' => $out];
        }

        case 'get_hourly_and_weekday_pattern': {
            $from = fp_ai_date($args['from_date'] ?? '', $firstDt);
            $to   = fp_ai_date($args['to_date'] ?? '', $today);
            $hSt = $pdo->prepare("
                SELECT HOUR(e.entry_time) AS hr,
                       COUNT(*) AS ops,
                       ROUND(COALESCE(SUM(e.cost_amount), 0), 2) AS volume,
                       ROUND(COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit), 0), 2) AS revenue
                FROM fp_journal_entries e
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type IN ('service','service_credit') AND e.is_opening = 0
                GROUP BY hr
                ORDER BY hr ASC
            ");
            $hSt->execute([$from, $to]);
            $hours = array_map(fn($r) => [
                'hour'    => sprintf('%02d:00', (int) $r['hr']),
                'ops'     => (int) $r['ops'],
                'volume'  => (float) $r['volume'],
                'revenue' => (float) $r['revenue'],
            ], $hSt->fetchAll());

            $wSt = $pdo->prepare("
                SELECT DAYOFWEEK(e.entry_date) AS dow,
                       COUNT(DISTINCT e.entry_date) AS sample_days,
                       COUNT(*) AS ops,
                       ROUND(COALESCE(SUM(e.cost_amount), 0), 2) AS volume,
                       ROUND(COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit), 0), 2) AS revenue
                FROM fp_journal_entries e
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type IN ('service','service_credit') AND e.is_opening = 0
                GROUP BY dow
                ORDER BY revenue DESC
            ");
            $wSt->execute([$from, $to]);
            $weekdays = array_map(fn($r) => [
                'weekday'     => fp_ai_weekday_ar((int) $r['dow']),
                'sample_days' => (int) $r['sample_days'],
                'ops'         => (int) $r['ops'],
                'volume'      => (float) $r['volume'],
                'revenue'     => (float) $r['revenue'],
            ], $wSt->fetchAll());

            return ['from' => $from, 'to' => $to, 'by_hour' => $hours, 'by_weekday' => $weekdays];
        }

        case 'list_parties_debts': {
            $kind   = (string) ($args['kind'] ?? 'all');
            $status = (string) ($args['status'] ?? 'all');
            $query  = trim((string) ($args['query'] ?? ''));
            $limit  = max(1, min(60, (int) ($args['limit'] ?? 40)));
            $out    = [];

            if ($kind === 'all' || $kind === 'rep') {
                $reps = [];
                foreach (FawryLedger::repPartyBalances($pdo) as $rb) {
                    if ($query !== '' && mb_stripos((string) $rb['party_name'], $query) === false) {
                        continue;
                    }
                    $isOpen = ($rb['debt'] > 0 || $rb['advance'] > 0);
                    if ($status === 'open' && !$isOpen) {
                        continue;
                    }
                    if ($status === 'settled' && $isOpen) {
                        continue;
                    }
                    $reps[] = [
                        'party_id'        => $rb['party_id'],
                        'name'            => $rb['party_name'],
                        'we_owe_now'      => $rb['debt'],
                        'they_owe_us_now' => $rb['advance'],
                        'total_credited'  => $rb['total_debt_in'],
                        'total_paid_back' => fp_r2(max(0.0, (float) $rb['total_debt_in'] - (float) $rb['debt'])),
                        'total_advances'  => $rb['total_adv_in'],
                        'status'          => $isOpen ? 'مفتوح' : 'متصفي / مسدّد',
                    ];
                }
                $out['reps'] = array_slice($reps, 0, $limit);
            }

            if ($kind !== 'rep') {
                $where = ['1=1'];
                $params = [];
                if ($kind === 'receivable' || $kind === 'payable') {
                    $where[] = 'kind = ?';
                    $params[] = $kind;
                }
                if (in_array($status, ['open', 'settled', 'voided'], true)) {
                    $where[] = 'status = ?';
                    $params[] = $status;
                }
                if ($query !== '') {
                    $where[] = 'party_name LIKE ?';
                    $params[] = fp_ai_like($query);
                }
                $st = $pdo->prepare("
                    SELECT party_id, party_name, kind, status,
                           COUNT(*) AS bills_count,
                           ROUND(SUM(total_amount), 2) AS total_amount,
                           ROUND(SUM(paid_amount), 2) AS paid_amount,
                           ROUND(SUM(total_amount - paid_amount), 2) AS remaining,
                           MIN(debt_date) AS first_date,
                           MAX(debt_date) AS last_date
                    FROM fp_debts
                    WHERE " . implode(' AND ', $where) . "
                    GROUP BY party_id, party_name, kind, status
                    ORDER BY (status = 'open') DESC, remaining DESC, last_date DESC
                    LIMIT {$limit}
                ");
                $st->execute($params);
                $debts = [];
                foreach ($st->fetchAll() as $r) {
                    $debts[] = [
                        'party_id'    => $r['party_id'] ? (int) $r['party_id'] : null,
                        'name'        => (string) $r['party_name'],
                        'direction'   => $r['kind'] === 'receivable' ? 'لينا عنده (مستحق)' : 'علينا ليه (دين)',
                        'status'      => fp_ai_status_ar((string) $r['status']),
                        'bills_count' => (int) $r['bills_count'],
                        'total'       => (float) $r['total_amount'],
                        'paid'        => (float) $r['paid_amount'],
                        'remaining'   => (float) $r['remaining'],
                        'first_date'  => (string) $r['first_date'],
                        'last_date'   => (string) $r['last_date'],
                    ];
                }
                $out['customers_and_others'] = $debts;
            }

            if ($query !== '') {
                $pSt = $pdo->prepare('SELECT id, name, kind, notes, created_at FROM fp_parties WHERE name LIKE ? ORDER BY name ASC LIMIT 20');
                $pSt->execute([fp_ai_like($query)]);
                $out['matching_directory'] = array_map(fn($p) => [
                    'party_id' => (int) $p['id'],
                    'name'     => (string) $p['name'],
                    'kind'     => fp_ai_party_kind_ar((string) $p['kind']),
                    'notes'    => fp_ai_strip_phones($p['notes']),
                ], $pSt->fetchAll());
            }
            return $out;
        }

        case 'get_party_statement': {
            $pid   = (int) ($args['party_id'] ?? 0);
            $pname = trim((string) ($args['party_name'] ?? ''));
            if ($pid <= 0 && $pname === '') {
                return ['error' => 'حدد اسم الشخص/المندوب أو رقمه.'];
            }
            $incSettled = !array_key_exists('include_settled', $args) || (bool) $args['include_settled'];
            $limit = max(1, min(60, (int) ($args['limit'] ?? 35)));

            $matches = [];
            if ($pid > 0) {
                $st = $pdo->prepare('SELECT id, name, kind, notes FROM fp_parties WHERE id = ? LIMIT 1');
                $st->execute([$pid]);
                $matches = $st->fetchAll();
            } else {
                $st = $pdo->prepare('SELECT id, name, kind, notes FROM fp_parties WHERE name LIKE ? ORDER BY id ASC LIMIT 10');
                $st->execute([fp_ai_like($pname)]);
                $matches = $st->fetchAll();
            }

            // Debt rows (by party_id or name match)
            $dWhere = [];
            $dParams = [];
            if ($pid > 0) {
                $dWhere[] = 'party_id = ?';
                $dParams[] = $pid;
            } else {
                $dWhere[] = 'party_name LIKE ?';
                $dParams[] = fp_ai_like($pname);
            }
            if (!$incSettled) {
                $dWhere[] = "status = 'open'";
            }
            $dSt = $pdo->prepare("
                SELECT id, kind, party_name, description, service_name, entry_id, debt_date, debt_time,
                       total_amount, paid_amount, ROUND(total_amount - paid_amount, 2) AS remaining, status
                FROM fp_debts
                WHERE " . implode(' AND ', $dWhere) . "
                ORDER BY debt_date DESC, debt_time DESC, id DESC
                LIMIT {$limit}
            ");
            $dSt->execute($dParams);
            $bills = [];
            $debtIds = [];
            foreach ($dSt->fetchAll() as $b) {
                $debtIds[] = (int) $b['id'];
                $bills[] = [
                    'debt_id'     => (int) $b['id'],
                    'entry_id'    => $b['entry_id'] ? (int) $b['entry_id'] : null,
                    'party_name'  => (string) $b['party_name'],
                    'direction'   => $b['kind'] === 'receivable' ? 'لينا عنده' : 'علينا ليه',
                    'date'        => (string) $b['debt_date'],
                    'time'        => substr((string) $b['debt_time'], 0, 5),
                    'description' => fp_ai_strip_phones((string) $b['description']),
                    'service'     => $b['service_name'] ?: null,
                    'total'       => (float) $b['total_amount'],
                    'paid'        => (float) $b['paid_amount'],
                    'remaining'   => (float) $b['remaining'],
                    'status'      => fp_ai_status_ar((string) $b['status']),
                ];
            }

            $payments = [];
            if (!empty($debtIds)) {
                $ph = implode(',', array_fill(0, count($debtIds), '?'));
                $paySt = $pdo->prepare("
                    SELECT dp.debt_id, dp.entry_id, dp.paid_date, dp.paid_time, dp.amount, dp.status,
                           a.short_name AS account_name, u.display_name AS staff_name
                    FROM fp_debt_payments dp
                    JOIN fp_accounts a ON a.id = dp.account_id
                    LEFT JOIN fp_users u ON u.id = dp.created_by
                    WHERE dp.debt_id IN ({$ph})
                    ORDER BY dp.paid_date DESC, dp.paid_time DESC, dp.id DESC
                    LIMIT {$limit}
                ");
                $paySt->execute($debtIds);
                foreach ($paySt->fetchAll() as $p) {
                    $payments[] = [
                        'debt_id' => (int) $p['debt_id'],
                        'date'    => (string) $p['paid_date'],
                        'time'    => substr((string) $p['paid_time'], 0, 5),
                        'amount'  => (float) $p['amount'],
                        'account' => (string) $p['account_name'],
                        'status'  => $p['status'] === 'active' ? 'معتمد' : 'ملغي',
                        'by'      => $p['staff_name'] ?: 'النظام',
                    ];
                }
            }

            // Shipping rep ledger summary & movements
            $repBalances = [];
            $repMoves = [];
            $repIds = array_map(fn($m) => (int) $m['id'], array_filter($matches, fn($m) => $m['kind'] === 'rep'));
            if (!empty($repIds)) {
                $defId = FawryLedger::defaultRepPartyId($pdo);
                $advId = (int) FawryLedger::accountBySlug($pdo, 'rep_advance')['id'];
                $dbtId = (int) FawryLedger::accountBySlug($pdo, 'rep_debt')['id'];
                foreach (FawryLedger::repPartyBalances($pdo) as $rb) {
                    if (in_array((int) $rb['party_id'], $repIds, true)) {
                        $repBalances[] = [
                            'party_id'        => $rb['party_id'],
                            'name'            => $rb['party_name'],
                            'we_owe_now'      => $rb['debt'],
                            'they_owe_us_now' => $rb['advance'],
                            'total_credited'  => $rb['total_debt_in'],
                            'total_advances'  => $rb['total_adv_in'],
                        ];
                    }
                }
                $ph = implode(',', array_fill(0, count($repIds), '?'));
                $rmSt = $pdo->prepare("
                    SELECT DISTINCT e.id, e.entry_no, e.entry_date, e.entry_time, e.ref_type, e.status,
                           GREATEST(e.cost_amount, e.sale_amount) AS amount,
                           e.description, e.notes, p.name AS rep_name, u.display_name AS staff_name
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    LEFT JOIN fp_parties p ON p.id = COALESCE(l.party_id, ?)
                    LEFT JOIN fp_users u ON u.id = e.created_by
                    WHERE l.account_id IN (?, ?) AND COALESCE(l.party_id, ?) IN ({$ph})
                      AND e.ref_type <> 'reversal'
                    ORDER BY e.entry_date DESC, e.entry_time DESC, e.id DESC
                    LIMIT {$limit}
                ");
                $rmSt->execute([$defId, $advId, $dbtId, $defId, ...$repIds]);
                foreach ($rmSt->fetchAll() as $rm) {
                    $repMoves[] = [
                        'entry_id'    => (int) $rm['id'],
                        'entry_no'    => (string) $rm['entry_no'],
                        'rep_name'    => (string) ($rm['rep_name'] ?? ''),
                        'date'        => (string) $rm['entry_date'],
                        'time'        => substr((string) $rm['entry_time'], 0, 5),
                        'type'        => fp_ai_ref_label((string) $rm['ref_type']),
                        'amount'      => (float) $rm['amount'],
                        'status'      => fp_ai_status_ar((string) $rm['status']),
                        'description' => fp_ai_strip_phones((string) $rm['description']),
                        'notes'       => fp_ai_strip_phones($rm['notes']),
                        'by'          => $rm['staff_name'] ?: 'النظام',
                    ];
                }
            }

            if (empty($matches) && empty($bills)) {
                return ['found' => false, 'message' => 'لم يتم العثور على عميل أو مورد أو مندوب بهذا الاسم.'];
            }

            return [
                'found'            => true,
                'matched_parties'  => array_map(fn($m) => [
                    'party_id' => (int) $m['id'],
                    'name'     => (string) $m['name'],
                    'kind'     => fp_ai_party_kind_ar((string) $m['kind']),
                    'notes'    => fp_ai_strip_phones($m['notes']),
                ], $matches),
                'rep_balances'     => $repBalances,
                'rep_movements'    => $repMoves,
                'debt_bills'       => $bills,
                'debt_payments'    => $payments,
            ];
        }

        case 'get_account_activity': {
            $to   = fp_ai_date($args['to_date'] ?? '', $today);
            $from = fp_ai_date($args['from_date'] ?? '', date('Y-m-d', strtotime($to . ' -29 days')));
            $incInactive = !empty($args['include_inactive']);
            $accFilter = trim((string) ($args['account_name'] ?? ''));
            $where = ["a.is_group = 0", "a.type = 'asset'", "a.ui_group NOT IN ('recv','group')"];
            $params = [$from, $to];
            if (!$incInactive) {
                $where[] = 'a.is_active = 1';
            }
            if ($accFilter !== '') {
                $lk = fp_ai_like($accFilter);
                $where[] = '(a.short_name LIKE ? OR a.name LIKE ?)';
                array_push($params, $lk, $lk);
            }
            $st = $pdo->prepare("
                SELECT a.id, a.short_name, a.name, a.ui_group, a.is_active,
                       ROUND(a.opening_balance, 2) AS opening_balance,
                       ROUND(a.balance, 2) AS current_balance,
                       COUNT(DISTINCT e.id) AS ops_in_range,
                       ROUND(COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.debit ELSE 0 END), 0), 2) AS total_in,
                       ROUND(COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.credit ELSE 0 END), 0), 2) AS total_out
                FROM fp_accounts a
                LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                LEFT JOIN fp_journal_entries e ON e.id = l.entry_id
                    AND e.entry_date BETWEEN ? AND ? AND e.is_opening = 0 AND e.status = 'posted' AND e.ref_type <> 'reversal'
                WHERE " . implode(' AND ', $where) . "
                GROUP BY a.id, a.short_name, a.name, a.ui_group, a.is_active, a.opening_balance, a.balance
                ORDER BY a.sort_order ASC, a.id ASC
            ");
            $st->execute($params);
            $accRows = $st->fetchAll();
            $accounts = array_map(fn($a) => [
                'name'            => (string) $a['short_name'],
                'active'          => (bool) $a['is_active'],
                'opening_balance' => (float) $a['opening_balance'],
                'current_balance' => (float) $a['current_balance'],
                'ops_in_range'    => (int) $a['ops_in_range'],
                'money_in'        => (float) $a['total_in'],
                'money_out'       => (float) $a['total_out'],
                'net_change'      => fp_r2((float) $a['total_in'] - (float) $a['total_out']),
            ], $accRows);

            $res = ['from' => $from, 'to' => $to, 'accounts' => $accounts];

            if ($accFilter !== '' && !empty($accRows)) {
                $limit = max(1, min(40, (int) ($args['limit'] ?? 25)));
                $ids = array_map(fn($a) => (int) $a['id'], array_slice($accRows, 0, 5));
                $ph = implode(',', array_fill(0, count($ids), '?'));
                $mSt = $pdo->prepare("
                    SELECT e.id AS entry_id, e.entry_date, e.entry_time, e.ref_type, e.description, e.notes,
                           a.short_name AS account_name, l.debit, l.credit, u.display_name AS staff_name
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    LEFT JOIN fp_users u ON u.id = e.created_by
                    WHERE l.account_id IN ({$ph}) AND e.entry_date BETWEEN ? AND ?
                      AND e.status = 'posted' AND e.ref_type <> 'reversal'
                    ORDER BY e.entry_date DESC, e.entry_time DESC, e.id DESC
                    LIMIT {$limit}
                ");
                $mSt->execute([...$ids, $from, $to]);
                $res['recent_movements'] = array_map(fn($m) => [
                    'entry_id'    => (int) $m['entry_id'],
                    'account'     => (string) $m['account_name'],
                    'date'        => (string) $m['entry_date'],
                    'time'        => substr((string) $m['entry_time'], 0, 5),
                    'type'        => fp_ai_ref_label((string) $m['ref_type']),
                    'direction'   => ((float) $m['debit'] > 0) ? 'دخل (+)' : 'خرج (-)',
                    'amount'      => fp_r2(max((float) $m['debit'], (float) $m['credit'])),
                    'description' => fp_ai_strip_phones((string) $m['description']),
                    'notes'       => fp_ai_strip_phones($m['notes']),
                    'by'          => $m['staff_name'] ?: 'النظام',
                ], $mSt->fetchAll());
            }
            return $res;
        }

        case 'get_services_breakdown': {
            $from = fp_ai_date($args['from_date'] ?? '', $firstDt);
            $to   = fp_ai_date($args['to_date'] ?? '', $today);
            $incZero = !empty($args['include_zero']);
            $grpFilter = trim((string) ($args['group_name'] ?? ''));
            $limit = max(1, min(80, (int) ($args['limit'] ?? 50)));

            $params = [$from, $to];
            $where = ['1=1'];
            if ($grpFilter !== '') {
                $where[] = 'g.name LIKE ?';
                $params[] = fp_ai_like($grpFilter);
            }
            $having = $incZero ? '' : 'HAVING ops > 0';
            $st = $pdo->prepare("
                SELECT s.name AS service_name, g.name AS group_name, s.is_active,
                       COUNT(e.id) AS ops,
                       ROUND(COALESCE(SUM(e.cost_amount), 0), 2) AS cost_total,
                       ROUND(COALESCE(SUM(e.sale_amount), 0), 2) AS sales_total,
                       ROUND(COALESCE(SUM(e.profit_amount), 0), 2) AS profit_total,
                       ROUND(COALESCE(SUM(e.profit_cash), 0), 2) AS profit_cash,
                       ROUND(COALESCE(SUM(e.profit_bal), 0), 2) AS profit_balance,
                       ROUND(COALESCE(SUM(e.profit_credit), 0), 2) AS profit_credit
                FROM fp_services s
                JOIN fp_service_groups g ON g.id = s.group_id
                LEFT JOIN fp_journal_entries e ON e.service_id = s.id
                    AND e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal'
                WHERE " . implode(' AND ', $where) . "
                GROUP BY s.id, s.name, g.name, s.is_active
                {$having}
                ORDER BY profit_total DESC, ops DESC, s.name ASC
                LIMIT {$limit}
            ");
            $st->execute($params);
            $rows = [];
            foreach ($st->fetchAll() as $r) {
                $ops = (int) $r['ops'];
                $vol = max((float) $r['cost_total'], (float) $r['sales_total']);
                $prf = (float) $r['profit_total'];
                $rows[] = [
                    'service'        => (string) $r['service_name'],
                    'group'          => (string) $r['group_name'],
                    'active'         => (bool) $r['is_active'],
                    'ops'            => $ops,
                    'cost_total'     => (float) $r['cost_total'],
                    'sales_total'    => (float) $r['sales_total'],
                    'profit_total'   => $prf,
                    'avg_profit_op'  => $ops > 0 ? fp_r2($prf / $ops) : 0.0,
                    'margin_pct'     => $vol > 0 ? round(($prf / $vol) * 100, 2) : 0.0,
                ];
            }
            return ['from' => $from, 'to' => $to, 'count' => count($rows), 'services' => $rows];
        }

        case 'get_expenses_breakdown': {
            $from = fp_ai_date($args['from_date'] ?? '', $firstDt);
            $to   = fp_ai_date($args['to_date'] ?? '', $today);
            $cat  = trim((string) ($args['category_name'] ?? ''));
            $incItems = !array_key_exists('include_items', $args) || (bool) $args['include_items'];
            $limit = max(1, min(50, (int) ($args['limit'] ?? 30)));

            $where = ["e.entry_date BETWEEN ? AND ?", "a.type = 'expense'", "e.status = 'posted'", "e.ref_type <> 'reversal'"];
            $params = [$from, $to];
            if ($cat !== '') {
                $where[] = '(a.short_name LIKE ? OR a.name LIKE ?)';
                $lk = fp_ai_like($cat);
                array_push($params, $lk, $lk);
            }
            $wSql = implode(' AND ', $where);

            $cSt = $pdo->prepare("
                SELECT a.short_name AS category, COUNT(DISTINCT e.id) AS ops,
                       ROUND(COALESCE(SUM(l.debit - l.credit), 0), 2) AS total
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                JOIN fp_accounts a ON a.id = l.account_id
                WHERE {$wSql}
                GROUP BY a.id, a.short_name
                HAVING total > 0
                ORDER BY total DESC
            ");
            $cSt->execute($params);
            $cats = $cSt->fetchAll();
            $grand = fp_r2(array_sum(array_map(fn($c) => (float) $c['total'], $cats)));

            $res = ['from' => $from, 'to' => $to, 'total_expenses' => $grand, 'by_category' => $cats];
            if ($incItems) {
                $iSt = $pdo->prepare("
                    SELECT e.id AS entry_id, e.entry_date, e.entry_time, a.short_name AS category,
                           ap.short_name AS paid_from, ROUND(l.debit - l.credit, 2) AS amount,
                           e.description, e.notes, u.display_name AS staff_name
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    LEFT JOIN fp_accounts ap ON ap.id = e.primary_account_id
                    LEFT JOIN fp_users u ON u.id = e.created_by
                    WHERE {$wSql} AND (l.debit - l.credit) > 0
                    ORDER BY e.entry_date DESC, e.entry_time DESC, e.id DESC
                    LIMIT {$limit}
                ");
                $iSt->execute($params);
                $res['items'] = array_map(fn($r) => [
                    'entry_id'    => (int) $r['entry_id'],
                    'date'        => (string) $r['entry_date'],
                    'time'        => substr((string) $r['entry_time'], 0, 5),
                    'category'    => (string) $r['category'],
                    'paid_from'   => $r['paid_from'] ?: null,
                    'amount'      => (float) $r['amount'],
                    'description' => fp_ai_strip_phones((string) $r['description']),
                    'notes'       => fp_ai_strip_phones($r['notes']),
                    'by'          => $r['staff_name'] ?: 'النظام',
                ], $iSt->fetchAll());
            }
            return $res;
        }

        case 'get_staff_activity': {
            $from = fp_ai_date($args['from_date'] ?? '', $firstDt);
            $to   = fp_ai_date($args['to_date'] ?? '', $today);
            $sf   = trim((string) ($args['staff_name'] ?? ''));
            $params = [$from, $to];
            $uWhere = '1=1';
            if ($sf !== '') {
                $lk = fp_ai_like($sf);
                $uWhere = '(u.display_name LIKE ? OR u.username LIKE ?)';
                array_push($params, $lk, $lk);
            }
            $st = $pdo->prepare("
                SELECT u.id, u.display_name, u.role, u.is_active,
                       SUM(CASE WHEN e.id IS NOT NULL AND e.status='posted' AND e.ref_type IN ('service','service_credit') AND e.is_opening = 0 THEN 1 ELSE 0 END) AS ops,
                       ROUND(COALESCE(SUM(CASE WHEN e.id IS NOT NULL AND e.status='posted' AND e.ref_type IN ('service','service_credit') AND e.is_opening = 0 THEN e.cost_amount ELSE 0 END), 0), 2) AS volume,
                       ROUND(COALESCE(SUM(CASE WHEN e.id IS NOT NULL AND e.status='posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0 THEN (e.profit_cash + e.profit_bal + e.profit_credit) ELSE 0 END), 0), 2) AS revenue,
                       ROUND(COALESCE(SUM(CASE WHEN e.id IS NOT NULL AND e.status='posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0 THEN e.expense_amount ELSE 0 END), 0), 2) AS expenses,
                       SUM(CASE WHEN e.id IS NOT NULL AND e.status='voided' THEN 1 ELSE 0 END) AS voided_ops,
                       SUM(CASE WHEN e.id IS NOT NULL AND e.edited_at IS NOT NULL THEN 1 ELSE 0 END) AS edited_ops,
                       MIN(CASE WHEN e.id IS NOT NULL THEN CONCAT(e.entry_date, ' ', LEFT(e.entry_time, 5)) END) AS first_activity,
                       MAX(CASE WHEN e.id IS NOT NULL THEN CONCAT(e.entry_date, ' ', LEFT(e.entry_time, 5)) END) AS last_activity
                FROM fp_users u
                LEFT JOIN fp_journal_entries e ON e.created_by = u.id AND e.entry_date BETWEEN ? AND ?
                WHERE {$uWhere}
                GROUP BY u.id, u.display_name, u.role, u.is_active
                ORDER BY ops DESC, u.id ASC
            ");
            $st->execute($params);
            $staff = array_map(fn($r) => [
                'name'           => (string) $r['display_name'],
                'role'           => $r['role'] === 'owner' ? 'المالك / المدير' : 'موظف',
                'active'         => (bool) $r['is_active'],
                'ops_count'      => (int) $r['ops'],
                'volume'         => (float) $r['volume'],
                'revenue'        => (float) $r['revenue'],
                'expenses'       => (float) $r['expenses'],
                'voided_ops'     => (int) $r['voided_ops'],
                'edited_ops'     => (int) $r['edited_ops'],
                'first_activity' => $r['first_activity'] ?: null,
                'last_activity'  => $r['last_activity'] ?: null,
            ], $st->fetchAll());
            return ['from' => $from, 'to' => $to, 'staff' => $staff];
        }

        case 'get_capital_and_transfers': {
            $from  = fp_ai_date($args['from_date'] ?? '', $firstDt);
            $to    = fp_ai_date($args['to_date'] ?? '', $today);
            $limit = max(1, min(50, (int) ($args['limit'] ?? 30)));
            $st = $pdo->prepare("
                SELECT e.id, e.entry_date, e.entry_time, e.ref_type, e.is_opening,
                       GREATEST(e.cost_amount, e.sale_amount) AS amount,
                       e.description, e.notes, a1.short_name AS from_acc, a2.short_name AS to_acc,
                       u.display_name AS staff_name
                FROM fp_journal_entries e
                LEFT JOIN fp_accounts a1 ON a1.id = e.primary_account_id
                LEFT JOIN fp_accounts a2 ON a2.id = e.secondary_account_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted'
                  AND (e.is_opening = 1 OR e.ref_type IN ('capital_deposit','owner_withdraw','direct_transfer','eod_settle','topup','balance_adjust'))
                ORDER BY e.entry_date DESC, e.entry_time DESC, e.id DESC
                LIMIT {$limit}
            ");
            $st->execute([$from, $to]);
            $items = array_map(fn($r) => [
                'entry_id'    => (int) $r['id'],
                'date'        => (string) $r['entry_date'],
                'time'        => substr((string) $r['entry_time'], 0, 5),
                'type'        => fp_ai_ref_label((string) $r['ref_type'], (bool) $r['is_opening']),
                'amount'      => (float) $r['amount'],
                'from'        => $r['from_acc'] ?: null,
                'to'          => $r['to_acc'] ?: null,
                'description' => fp_ai_strip_phones((string) $r['description']),
                'notes'       => fp_ai_strip_phones($r['notes']),
                'by'          => $r['staff_name'] ?: 'النظام',
            ], $st->fetchAll());
            $ig = FawryLedger::verifyIntegrity($pdo);
            return [
                'from'            => $from,
                'to'              => $to,
                'net_capital_now' => fp_r2((float) $ig['capital_by_formula']),
                'cash_now'        => fp_r2((float) $ig['cash_liquidity']),
                'digital_now'     => fp_r2((float) $ig['digital_balances']),
                'receivables_now' => fp_r2((float) $ig['receivables']),
                'payables_now'    => fp_r2((float) $ig['payables']),
                'records'         => $items,
            ];
        }

        default:
            return ['error' => 'أداة استعلام غير مدعومة.'];
    }
}

/**
 * Low-level HTTP call to POST /v1/interactions. Returns decoded array or throws user-friendly Arabic error.
 */
function fp_ai_http_interaction(#[\SensitiveParameter] string $apiKey, array $payload): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('إضافة cURL غير مفعّلة على السيرفر.');
    }
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $ch = curl_init('https://generativelanguage.googleapis.com/v1/interactions');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => 22,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json; charset=utf-8',
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => $body,
    ]);
    $raw = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $curlErr !== '') {
        return ['_transient' => true, '_error' => 'تعذّر الاتصال بخدمة eldaba AI — تأكد من اتصال الإنترنت على السيرفر.'];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ['_transient' => true, '_error' => "استجابة غير متوقعة من eldaba AI (رمز {$http})."];
    }
    if ($http !== 200) {
        $msg = (string) ($data['error']['message'] ?? '');
        $statusStr = (string) ($data['error']['status'] ?? '');
        $isQuota = $http === 429
            || strcasecmp($statusStr, 'RESOURCE_EXHAUSTED') === 0
            || stripos($msg, 'quota') !== false
            || stripos($msg, 'rate limit') !== false;
        if ($isQuota) {
            $q = fp_ai_quota_message($msg);
            return [
                '_transient' => true,
                '_is_limit'  => true,
                '_is_daily'  => $q['daily'],
                '_http'      => $http,
                '_cooldown'  => $q['cooldown'],
                '_error'     => $q['text'],
            ];
        }
        if ($http === 400 || $http === 401 || $http === 403) {
            if (stripos($msg, 'leaked') !== false || stripos($msg, 'revoked') !== false) {
                throw new RuntimeException('تم إيقاف مفتاح eldaba AI — أنشئ مفتاحاً جديداً وأضفه من الإعدادات.');
            }
            if (stripos($msg, 'API key') !== false || $http === 401 || $http === 403) {
                throw new RuntimeException('مفتاح eldaba AI غير صالح أو ليست له صلاحية — راجعه من شاشة الإعدادات.');
            }
            throw new RuntimeException('تعذّر تنفيذ الطلب حالياً — جرّب إعادة صياغة السؤال.');
        }
        if (in_array($http, [500, 502, 503, 504], true)) {
            return [
                '_transient' => true,
                '_http'      => $http,
                '_cooldown'  => 15,
                '_error'     => 'خدمة eldaba AI مزدحمة مؤقتاً — حاول مرة أخرى بعد لحظات.',
            ];
        }
        throw new RuntimeException('حدث خطأ مؤقت في eldaba AI — حاول مرة أخرى بعد لحظات.');
    }
    return $data;
}

function fp_ai_format_retry_ar(string $msg): string
{
    if (!preg_match('/retry in\s+(?:(\d+)h)?(?:(\d+)m)?(\d+(?:\.\d+)?)?s/i', $msg, $m)) {
        return '';
    }
    $h = (int) ($m[1] ?? 0);
    $min = (int) ($m[2] ?? 0);
    $sec = isset($m[3]) && $m[3] !== '' ? (int) ceil((float) $m[3]) : 0;
    $parts = [];
    if ($h > 0) {
        $parts[] = $h === 1 ? 'ساعة' : ($h === 2 ? 'ساعتين' : ($h <= 10 ? "{$h} ساعات" : "{$h} ساعة"));
    }
    if ($min > 0) {
        $parts[] = $min === 1 ? 'دقيقة' : ($min === 2 ? 'دقيقتين' : ($min <= 10 ? "{$min} دقائق" : "{$min} دقيقة"));
    }
    if (empty($parts) && $sec > 0) {
        $parts[] = $sec === 1 ? 'ثانية' : ($sec === 2 ? 'ثانيتين' : ($sec <= 10 ? "{$sec} ثواني" : "{$sec} ثانية"));
    }
    return implode(' و', $parts);
}

function fp_ai_quota_message(string $msg): array
{
    $isDaily = stripos($msg, 'per day') !== false
        || stripos($msg, 'daily') !== false
        || stripos($msg, 'billing') !== false
        || stripos($msg, 'exhausted') !== false && stripos($msg, 'minute') === false && preg_match('/\d+h/i', $msg);
    $wait = fp_ai_format_retry_ar($msg);
    if ($isDaily) {
        $txt = $wait !== ''
            ? "الليمت خلص لليوم — هيتجدد بعد {$wait}، أو تقدر تضيف مفتاح جديد من الإعدادات."
            : 'الليمت خلص لليوم — جرّب تاني بكرة أو أضف مفتاح جديد من الإعدادات.';
        return ['daily' => true, 'cooldown' => 600, 'text' => $txt];
    }
    $txt = $wait !== ''
        ? "الليمت خلص مؤقتاً — استنى {$wait} وجرّب تاني."
        : 'الليمت خلص مؤقتاً — استنى دقيقة وجرّب تاني.';
    return ['daily' => false, 'cooldown' => 45, 'text' => $txt];
}

function fp_ai_collect_text(array $steps): string
{
    $parts = [];
    foreach ($steps as $step) {
        if (($step['type'] ?? '') !== 'model_output') {
            continue;
        }
        foreach (($step['content'] ?? []) as $c) {
            if (($c['type'] ?? '') === 'text' && isset($c['text'])) {
                $parts[] = (string) $c['text'];
            }
        }
    }
    return trim(implode("\n", $parts));
}

function fp_ai_cooldown_file(): string
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'fp_eldaba_ai_cd.json';
}

function fp_ai_cooldown_key(#[\SensitiveParameter] string $apiKey, string $model): string
{
    return substr(hash('sha256', $apiKey . '|' . $model), 0, 16);
}

function fp_ai_order_candidates(#[\SensitiveParameter] string $apiKey, array $models): array
{
    $models = array_values(array_unique(array_filter($models, fn($m) => is_string($m) && $m !== '')));
    $now = time();
    $map = [];
    $raw = @file_get_contents(fp_ai_cooldown_file());
    if (is_string($raw) && $raw !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) {
            $map = $dec;
        }
    }
    $ready = [];
    $cooling = [];
    foreach ($models as $m) {
        $until = (int) ($map[fp_ai_cooldown_key($apiKey, $m)] ?? 0);
        if ($until > $now) {
            $cooling[$m] = $until;
        } else {
            $ready[] = $m;
        }
    }
    if (!empty($ready)) {
        return $ready;
    }
    asort($cooling);
    return array_keys($cooling);
}

function fp_ai_mark_cooldown(#[\SensitiveParameter] string $apiKey, string $model, int $seconds): void
{
    if ($seconds <= 0) {
        return;
    }
    $file = fp_ai_cooldown_file();
    $now = time();
    $map = [];
    $raw = @file_get_contents($file);
    if (is_string($raw) && $raw !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) {
            foreach ($dec as $k => $ts) {
                if ((int) $ts > $now) {
                    $map[$k] = (int) $ts;
                }
            }
        }
    }
    $map[fp_ai_cooldown_key($apiKey, $model)] = $now + $seconds;
    @file_put_contents($file, json_encode($map), LOCK_EX);
}

/**
 * Normalize response steps before echoing them back in stateless mode:
 * PHP decodes empty JSON objects `{}` as `[]`, which must be re-encoded as `{}` for tool call arguments.
 */
function fp_ai_normalize_step(array $step): array
{
    $type = (string) ($step['type'] ?? '');
    if ($type !== '' && str_ends_with($type, '_call') && array_key_exists('arguments', $step)) {
        if (is_array($step['arguments']) && empty($step['arguments'])) {
            $step['arguments'] = new stdClass();
        }
    }
    return $step;
}

/**
 * Stateless call with optional read-only function calling loop (store=false, zero server-side persistence).
 */
function fp_call_ai(
    #[\SensitiveParameter] string $apiKey,
    array $preferredModels,
    string $systemInstruction,
    string $userInput,
    int $maxTokens = 2000,
    ?PDO $pdoForTools = null,
    string $thinkingLevel = 'minimal'
): array {
    $candidates = fp_ai_order_candidates($apiKey, $preferredModels);
    $useTools = $pdoForTools !== null;
    $tools = $useTools ? fp_ai_tool_declarations() : null;
    $lastErr = 'خطأ مؤقت في eldaba AI — حاول مرة أخرى بعد لحظات.';
    $limitErr = '';
    $started = microtime(true);

    foreach ($candidates as $tryModel) {
        $stepsInput = [
            [
                'type'    => 'user_input',
                'content' => [['type' => 'text', 'text' => $userInput]],
            ],
        ];
        $executedIds = [];
        $toolCallsCount = 0;
        $toolsUsed = [];
        $fallbackToNext = false;
        $maxRounds = $useTools ? FP_AI_MAX_TOOL_ROUNDS : 1;

        for ($round = 0; $round < $maxRounds; $round++) {
            if ($round > 0 && (microtime(true) - $started) > 45.0) {
                throw new RuntimeException('استغرق البحث في السجلات وقتاً أطول من المعتاد — جرّب تضييق السؤال أو تحديد الفترة.');
            }
            $payload = [
                'model'              => $tryModel,
                'store'              => false,
                'system_instruction' => $systemInstruction,
                'input'              => $useTools ? $stepsInput : $userInput,
                'generation_config'  => [
                    'max_output_tokens' => $maxTokens,
                    'thinking_level'    => $thinkingLevel,
                ],
            ];
            if ($useTools && $round < $maxRounds - 1 && $toolCallsCount < FP_AI_MAX_TOOL_CALLS) {
                $payload['tools'] = $tools;
            }

            $data = fp_ai_http_interaction($apiKey, $payload);
            if (!empty($data['_transient'])) {
                $lastErr = (string) ($data['_error'] ?? $lastErr);
                if (!empty($data['_is_limit']) && ($limitErr === '' || !empty($data['_is_daily']))) {
                    $limitErr = $lastErr;
                }
                fp_ai_mark_cooldown($apiKey, $tryModel, (int) ($data['_cooldown'] ?? 20));
                $fallbackToNext = true;
                break;
            }

            $respSteps = is_array($data['steps'] ?? null) ? $data['steps'] : [];
            $pendingCalls = [];
            if ($useTools) {
                foreach ($respSteps as $st) {
                    if (($st['type'] ?? '') === 'function_result' && !empty($st['call_id'])) {
                        $executedIds[(string) $st['call_id']] = true;
                    }
                }
                foreach ($respSteps as $st) {
                    if (($st['type'] ?? '') === 'function_call' && !empty($st['id']) && !isset($executedIds[(string) $st['id']])) {
                        $pendingCalls[] = $st;
                    }
                }
            }

            if ($useTools && !empty($pendingCalls) && $toolCallsCount < FP_AI_MAX_TOOL_CALLS) {
                foreach ($respSteps as $st) {
                    $stepsInput[] = is_array($st) ? fp_ai_normalize_step($st) : $st;
                }
                foreach ($pendingCalls as $fc) {
                    $callId = (string) $fc['id'];
                    $fnName = (string) ($fc['name'] ?? '');
                    $fnArgs = is_array($fc['arguments'] ?? null) ? $fc['arguments'] : [];
                    $executedIds[$callId] = true;
                    $toolCallsCount++;
                    $toolsUsed[$fnName] = true;
                    try {
                        $resultData = fp_ai_execute_tool($pdoForTools, $fnName, $fnArgs);
                        $isErr = isset($resultData['error']);
                    } catch (Throwable $te) {
                        $resultData = ['error' => 'تعذّر قراءة هذا الجزء من السجل.'];
                        $isErr = true;
                    }
                    $resultJson = json_encode($resultData, JSON_UNESCAPED_UNICODE);
                    if (is_string($resultJson) && strlen($resultJson) > 28000) {
                        $resultJson = (string) json_encode([
                            'truncated' => true,
                            'note'      => 'النتيجة كبيرة وتم اختصارها — ضيّق الفلاتر أو الفترة لتفاصيل أدق.',
                            'preview'   => mb_strcut($resultJson, 0, 26500, 'UTF-8'),
                        ], JSON_UNESCAPED_UNICODE);
                    }
                    $stepsInput[] = [
                        'type'     => 'function_result',
                        'call_id'  => $callId,
                        'name'     => $fnName,
                        'is_error' => $isErr,
                        'result'   => [['type' => 'text', 'text' => (string) $resultJson]],
                    ];
                }
                continue;
            }

            $text = fp_ai_collect_text($respSteps);
            if ($text !== '') {
                return [
                    'text'        => $text,
                    'status'      => (string) ($data['status'] ?? 'completed'),
                    'tools_count' => $toolCallsCount,
                    'tools_used'  => array_keys($toolsUsed),
                ];
            }
            $lastErr = 'لم يكتمل الرد — حاول مرة أخرى بعد لحظات.';
            break;
        }

        if (!$fallbackToNext && $lastErr !== '') {
            continue;
        }
    }

    throw new RuntimeException($limitErr !== '' ? $limitErr : $lastErr);
}

function fp_extract_json_object(string $text): ?array
{
    $clean = trim($text);
    if (preg_match('/```(?:json)?\s*(\{[\s\S]*\})\s*```/u', $clean, $m)) {
        $clean = $m[1];
    } elseif (preg_match('/(\{[\s\S]*\})/u', $clean, $m)) {
        $clean = $m[1];
    }
    $decoded = json_decode($clean, true);
    return is_array($decoded) ? $decoded : null;
}

function fp_handle_ai_analytics(PDO $pdo, array $body): array
{
    if (function_exists('set_time_limit')) {
        @set_time_limit(75);
    }

    $cfg = fp_gemini_config($pdo);
    if (!$cfg['configured']) {
        throw new RuntimeException('مفتاح تشغيل eldaba AI غير مضاف بعد — أضفه من الإعدادات ← المحل والنظام.');
    }

    // Gentle 2-second per-session cooldown to prevent double-click bursts
    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
        $last = (float) ($_SESSION['fp_ai_last_ts'] ?? 0);
        if ((microtime(true) - $last) < 2.0) {
            throw new RuntimeException('انتظر ثانيتين قبل إرسال طلب جديد.');
        }
        $_SESSION['fp_ai_last_ts'] = microtime(true);
    }

    $mode = (string) ($body['mode'] ?? 'analyze');
    $snapshot = fp_build_ai_snapshot($pdo, [
        'period'   => $body['period'] ?? '7',
        'from'     => $body['from'] ?? '',
        'to'       => $body['to'] ?? '',
        'tool'     => $body['tool'] ?? 'all',
        'group_id' => $body['group_id'] ?? 0,
    ]);
    $snapJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE);

    if ($mode === 'ask') {
        $q = trim((string) ($body['question'] ?? ''));
        if ($q === '') {
            throw new RuntimeException('اكتب سؤالك أولاً.');
        }
        $q = mb_substr($q, 0, 600);

        $histLines = [];
        if (!empty($body['history']) && is_array($body['history'])) {
            foreach (array_slice($body['history'], -8) as $h) {
                $role = ($h['role'] ?? '') === 'ai' ? 'eldaba AI' : 'صاحب المحل';
                $ht = mb_substr(trim((string) ($h['text'] ?? '')), 0, 450);
                if ($ht !== '') {
                    $histLines[] = "{$role}: {$ht}";
                }
            }
        }

        $sys = "أنت «eldaba AI»، المساعد الذكي والمستشار المالي والعملي الخاص بسيستم محل الدفع الإلكتروني والمحافظ (فوري).\n"
             . "لديك ملخص سريع مرفق للفترة المفتوحة الآن، والأهم أن لديك أدوات قراءة مباشرة من قاعدة بيانات المحل تتيح لك البحث في:\n"
             . "- أي عملية فردية بالتاريخ أو الساعة أو الملاحظة أو المبلغ أو الحالة (معتمدة/ملغية/معدّلة).\n"
             . "- تفاصيل أي عملية كاملة وحركات الحسابات التي أثّرت فيها.\n"
             . "- ملخص أي يوم أو فترة (حتى الأقدم من 14 يوماً) والملخص الشهري ونمو رأس المال بالكامل.\n"
             . "- أوقات الذروة بالساعة وباليوم في الأسبوع.\n"
             . "- كل المندوبين والعملاء والموردين (مفتوح ومسدّد وملغي) وكشف حساب تفصيلي لأي شخص بالأقساط والتواريخ.\n"
             . "- كل المكن والمحافظ والدرج (شاملة الحسابات الصفرية أو الموقوفة) وحركات أي حساب.\n"
             . "- كل الخدمات والمجموعات (حتى التي لم تحقق مبيعات) وكل بنود وتفاصيل المصروفات.\n"
             . "- نشاط وأداء الموظفين والمستخدمين (عدد العمليات، الأرباح، التعديلات، الإلغاءات).\n"
             . "- رأس المال والتمويل والمسحوبات الشخصية والتحويلات المباشرة.\n\n"
             . "قواعد صارمة:\n"
             . "1. تحدّث بعربية واضحة وطبيعية وبسيطة جداً تناسب صاحب المحل، بدون أي إيموجي وبدون مصطلحات محاسبية معقدة (ممنوع مدين/دائن/أكواد حسابات).\n"
             . "2. لا تذكر أبداً اسم أي مزود خارجي أو اسم موديل أو أسماء الأدوات التقنية البرمجية — أنت «eldaba AI» فقط.\n"
             . "3. إذا كان السؤال يحتاج معلومة غير موجودة بالكامل في الملخص المرفق (مثل عملية معينة، عميل، مندوب، ديون مسدّدة، موظف، تاريخ قديم، وقت ذروة، مقارنة شهور، أو ملاحظة) استدعِ الأداة المناسبة فوراً قبل الإجابة — لا تقل «المعلومة غير متاحة» قبل أن تبحث بالأدوات أولاً.\n"
             . "4. إذا سألك المستخدم عن أنظمة أخرى خارج سيستم المحل (مثل المقاولات أو الخزنة العامة أو البنزين)، وضّح بلطف أنك مرتبط ببيانات سيستم المحل فقط.\n"
             . "5. التزم 100% بالأرقام الحقيقية الواردة من البيانات أو الأدوات — ممنوع تماماً تأليف أي رقم، واكتب العملة «ج».\n"
             . "6. قدّم إجابة منظمة وواضحة ومريحة في القراءة (فقرة تمهيدية قصيرة ثم نقاط مرتبة مع إبراز الأرقام والأسماء المهمة بـ **علامتي نجمة**).";

        $input = "ملخص سريع لبيانات المحل الآن (JSON):\n{$snapJson}\n\n"
               . (!empty($histLines) ? "سجل المحادثة السابق:\n" . implode("\n", $histLines) . "\n\n" : '')
               . "سؤال صاحب المحل الآن:\n{$q}";

        $chatModels = [FP_AI_CHAT_MODEL, FP_AI_FALLBACK_MODEL, $cfg['model']];
        $res = fp_call_ai($cfg['key'], $chatModels, $sys, $input, 1600, $pdo, 'minimal');
        return [
            'mode'        => 'ask',
            'answer'      => $res['text'],
            'period'      => $snapshot['period_title'],
            'checked_db'  => ($res['tools_count'] ?? 0) > 0,
            'at'          => date('H:i'),
        ];
    }

    // Full 4-Pillar Deep AI Analysis (Descriptive / Diagnostic / Predictive / Prescriptive)
    $sys = "أنت «eldaba AI»، مستشار مالي خبير لمحلات الدفع الإلكتروني والمحافظ (فوري) في مصر.\n"
         . "المطلوب: تحليل بيانات المحل المرفقة وتقديم قراءة حقيقية ذكية ومبسطة جداً تغطي أنواع التحليل الأربعة:\n"
         . "1) descriptive (التحليل الوصفي — إيه اللي حصل؟)\n"
         . "2) diagnostic (التحليل التشخيصي — ليه حصل كده؟)\n"
         . "3) predictive (التحليل التنبؤي — إيه اللي متوقع يحصل؟)\n"
         . "4) prescriptive (التحليل التوجيهي — أعمل إيه دلوقتي؟)\n\n"
         . "قواعد صارمة:\n"
         . "- استخدم لغة عربية بسيطة وطبيعية جداً لصاحب الشغل، بدون أي إيموجي وبدون مدين/دائن أو أكواد.\n"
         . "- لا تذكر أي اسم موديل أو مزود خارجي.\n"
         . "- التزم 100% بالأرقام الحقيقية في الـ JSON المرفق فقط — لا تؤلف أي رقم أبداً.\n"
         . "- لو عدد أيام العمل قليل (مثل يوم أو يومين)، وضّح ذلك بأمانة في التنبؤي.\n"
         . "- راعِ ذكاء التوقيت (يوم {$snapshot['day_of_month']} من الشهر) وحركة الدرج ورصيد المكن وديون المندوبين.\n"
         . "- أعد النتيجة كـ JSON صالح فقط بهذا الشكل بالضبط بدون أي نص خارجه:\n"
         . '{"headline":"جملة واحدة قوية تلخص وضع المحل الآن",'
         . '"descriptive":{"summary":"فقرة قصيرة واضحة من جملتين","points":["نقطة 1","نقطة 2","نقطة 3"]},'
         . '"diagnostic":{"summary":"فقرة قصيرة تفسر الأسباب الحقيقية","points":["سبب 1","سبب 2","سبب 3"]},'
         . '"predictive":{"summary":"فقرة قصيرة عن المتوقع ودرجة الثقة","points":["توقع 1","توقع 2","توقع 3"]},'
         . '"prescriptive":[{"priority":"high|medium|opportunity|good","title":"عنوان الخطوة","detail":"شرح عملي مختصر بالرقم","impact":"الفائدة المتوقعة"}]}';

    $input = "حلّل بيانات المحل التالية لفترة «{$snapshot['period_title']}»:\n{$snapJson}";
    $anModels = [$cfg['model'], FP_AI_CHAT_MODEL, FP_AI_FALLBACK_MODEL];
    $res = fp_call_ai($cfg['key'], $anModels, $sys, $input, 2600, null, 'low');
    $parsed = fp_extract_json_object($res['text']);

    if (!$parsed || empty($parsed['descriptive']) || empty($parsed['diagnostic']) || empty($parsed['predictive']) || empty($parsed['prescriptive'])) {
        throw new RuntimeException('تعذّر تنسيق رد eldaba AI — اضغط إعادة التحليل مرة أخرى.');
    }

    return [
        'mode'     => 'analyze',
        'analysis' => $parsed,
        'period'   => $snapshot['period_title'],
        'at'       => date('H:i'),
    ];
}
