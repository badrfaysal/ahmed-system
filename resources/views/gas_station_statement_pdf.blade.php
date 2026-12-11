<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $reportCode = 'STN-STMT-' . now()->format('Ymd-Hi');
        $showDaily  = request()->has('show_daily') ? request()->boolean('show_daily') : !$showDetails;
        $companyNote = $selectedCompany ? ($selectedCompany->company_name ?? $selectedCompany->name) : null;
    @endphp
    <title>كشف حساب محطة {{ $stationName }} ({{ $periodLabel }})</title>
    <link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">

    <style id="pageOrientationStyle">
        @page {
            size: A4 portrait;
            margin: 0mm !important;
        }
    </style>

    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: #0f172a;
            font-family: 'IBM Plex Sans Arabic', 'Cairo', Tahoma, sans-serif;
            font-size: 11.5px;
            line-height: 1.38;
        }

        /* ── شريط التحكم العلوي (يختفي عند الطباعة و PDF) ── */
        .control-bar {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #fff;
            padding: 12px 20px;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.28);
            border-bottom: 3px solid #10b981;
        }
        .control-inner {
            max-width: 1120px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .ctrl-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .ctrl-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            font-weight: 800;
        }
        .ctrl-title .badge-stn {
            background: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
            border: 1px solid rgba(16, 185, 129, 0.45);
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
        }
        .ctrl-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-ctrl {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 7px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.12s ease;
        }
        .btn-ctrl:hover { transform: translateY(-1px); }
        .btn-pdf {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.35);
            font-size: 13px;
            padding: 8px 18px;
        }
        .btn-wa {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: #fff;
        }
        .btn-secondary-ctrl {
            background: rgba(255,255,255,0.12);
            color: #f8fafc;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .filter-strip {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            background: rgba(15, 23, 42, 0.55);
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.12);
        }
        .filter-strip label {
            font-size: 11px;
            color: #94a3b8;
            font-weight: 600;
        }
        .filter-strip select,
        .filter-strip input[type="date"] {
            background: #fff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 4px 8px;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 600;
            height: 30px;
        }
        .period-pill {
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid rgba(255,255,255,0.22);
            background: rgba(255,255,255,0.06);
            color: #e2e8f0;
            cursor: pointer;
            font-family: inherit;
        }
        .period-pill.active {
            background: #f59e0b;
            color: #0f172a;
            border-color: #fbbf24;
        }
        .chk-opt {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            color: #e2e8f0 !important;
            font-size: 11.5px !important;
            font-weight: 600 !important;
        }

        /* ── ورقة التقرير الرئيسية (A4 Portrait) ── */
        .report-sheet {
            max-width: 820px;
            margin: 18px auto 36px auto;
            background: #ffffff;
            padding: 16px 18px;
            border-radius: 10px;
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.12);
        }
        .print-margin-table {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            border: none;
            table-layout: fixed;
        }
        .print-margin-spacer {
            height: 0;
            padding: 0;
            border: none;
        }
        .print-margin-body {
            padding: 0;
            border: none;
            vertical-align: top;
            width: 100%;
        }

        @media print {
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                font-size: 11px;
                line-height: 1.32;
            }
            .no-print, .control-bar {
                display: none !important;
            }
            .report-sheet {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
            .print-margin-table > thead { display: table-header-group; }
            .print-margin-table > tfoot { display: table-footer-group; }
            .print-margin-spacer { height: 4mm !important; }
            .print-margin-body { padding: 0 5.5mm !important; }
            .kpi-grid-4 { grid-template-columns: repeat(4, 1fr) !important; gap: 5px !important; }
            .ledger-strip { grid-template-columns: repeat(5, 1fr) !important; gap: 5px !important; }
        }

        /* ── الترويسة الرسمية ── */
        .doc-header {
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 5px;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }
        .brand-block h1 {
            margin: 0 0 2px 0;
            font-size: 17px;
            font-weight: 800;
            color: #0f172a;
            font-family: 'Cairo', sans-serif;
        }
        .brand-block .sub {
            font-size: 10.8px;
            color: #475569;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .doc-type-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfdf5;
            color: #065f46;
            border: 1.5px solid #6ee7b7;
            padding: 2.5px 9px;
            border-radius: 6px;
            font-weight: 800;
            font-size: 11px;
        }
        .meta-box {
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            min-width: 220px;
            overflow: hidden;
            flex-shrink: 0;
        }
        .meta-box table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        .meta-box td {
            padding: 2.5px 7px;
            border-bottom: 1px solid #e2e8f0;
        }
        .meta-box tr:last-child td { border-bottom: none; }
        .meta-box td.k {
            background: #f1f5f9;
            color: #475569;
            font-weight: 700;
            width: 82px;
        }
        .meta-box td.v {
            font-weight: 700;
            color: #0f172a;
        }

        /* ── شريط توجيه المحطة ── */
        .station-banner {
            background: linear-gradient(90deg, #f8fafc 0%, #ecfdf5 100%);
            border: 1.5px solid #a7f3d0;
            border-right: 5px solid #059669;
            border-radius: 8px;
            padding: 5px 10px;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            break-inside: avoid;
        }
        .station-banner .to-label {
            font-size: 10px;
            color: #475569;
            font-weight: 700;
        }
        .station-banner .to-name {
            font-size: 13.5px;
            font-weight: 800;
            color: #064e3b;
        }

        /* ── شريط مطابقة الرصيد (حساب المحطة) ── */
        .ledger-strip {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 5px;
            margin-bottom: 6px;
            break-inside: avoid;
        }
        .ledger-strip.cols-4 {
            grid-template-columns: repeat(4, 1fr);
        }
        .ledger-box {
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 5px 7px;
            background: #f8fafc;
            text-align: center;
        }
        .ledger-box.due {
            background: #fef2f2;
            border: 1.5px solid #fca5a5;
        }
        .ledger-box.paid {
            background: #f0fdf4;
            border-color: #86efac;
        }
        .ledger-box .lbl {
            display: block;
            font-size: 9.5px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 1px;
        }
        .ledger-box .val {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }
        .ledger-box.due .val  { color: #b91c1c; }
        .ledger-box.paid .val { color: #047857; }
        .ledger-box .sub {
            display: block;
            font-size: 8.8px;
            color: #64748b;
        }

        /* ── كروت ملخص الفترة ── */
        .kpi-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
            margin-bottom: 6px;
            break-inside: avoid;
        }
        .kpi-card {
            border: 1px solid #cbd5e1;
            border-top: 3px solid #0284c7;
            border-radius: 6px;
            padding: 5px 8px;
            background: #ffffff;
            min-width: 0;
        }
        .kpi-card.amber  { border-top-color: #f59e0b; }
        .kpi-card.orange { border-top-color: #ea580c; }
        .kpi-card.navy   { border-top-color: #0f172a; background: #f8fafc; }
        .kpi-card .lbl {
            font-size: 9.6px;
            font-weight: 700;
            color: #64748b;
            display: block;
        }
        .kpi-card .val {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            display: block;
            font-variant-numeric: tabular-nums;
            line-height: 1.25;
        }
        .kpi-card .sub {
            font-size: 9px;
            color: #64748b;
            display: block;
        }

        /* ── عناوين الأقسام ── */
        .sec-head {
            background: #f1f5f9;
            border-right: 4px solid #0f172a;
            padding: 4px 9px;
            margin: 7px 0 4px 0;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            break-after: avoid;
            page-break-after: avoid;
        }
        .sec-head h3 {
            margin: 0;
            font-size: 11.8px;
            font-weight: 800;
            color: #0f172a;
        }
        .sec-head span {
            font-size: 9.6px;
            color: #475569;
            font-weight: 600;
        }

        /* ── الجداول ── */
        .tbl {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 7px;
        }
        .tbl thead { display: table-header-group; }
        .tbl tfoot { display: table-row-group; }
        .tbl tr { break-inside: avoid; page-break-inside: avoid; }
        .tbl > thead > tr > th {
            background: #0f172a;
            color: #ffffff;
            padding: 4px 3px;
            font-weight: 700;
            font-size: 9.5px;
            text-align: center;
            border: 1px solid #1e293b;
            line-height: 1.2;
            overflow-wrap: break-word;
        }
        .tbl > tbody > tr > td {
            padding: 2.8px 3px;
            border: 1px solid #cbd5e1;
            text-align: center;
            vertical-align: middle;
            color: #1e293b;
            line-height: 1.22;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }
        .tbl > tbody > tr:nth-child(even) > td {
            background: #f8fafc;
        }
        .tbl > tfoot > tr > td {
            background: #f1f5f9 !important;
            font-weight: 800;
            font-size: 9.8px;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-top: 2px solid #0f172a;
            padding: 3.5px 3px;
            text-align: center;
        }
        @media print {
            .tbl > thead > tr > th { font-size: 9.4px; padding: 3.5px 2px; }
            .tbl > tbody > tr > td { font-size: 9.6px; padding: 2.2px 2px; }
            .tbl > tfoot > tr > td { font-size: 9.6px; padding: 3px 2px; }
        }

        .b-fuel, .b-cash, .b-mixed {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 4px;
            font-weight: 700;
            font-size: 8.6px;
            white-space: nowrap;
        }
        .b-fuel  { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .b-cash  { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .b-mixed { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }

        .text-right { text-align: right !important; }
        .fw-bold    { font-weight: 700 !important; }
        .fw-800     { font-weight: 800 !important; }
        .c-blue     { color: #1d4ed8 !important; }
        .c-amber    { color: #b45309 !important; }
        .c-orange   { color: #c2410c !important; }
        .c-green    { color: #047857 !important; }
        .c-red      { color: #b91c1c !important; }
        .c-muted    { color: #64748b !important; }

        /* ── التوقيعات والتذييل ── */
        .signatures-box {
            border: 1.5px solid #0f172a;
            border-radius: 8px;
            padding: 5px 10px;
            margin-top: 6px;
            background: #ffffff;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sig-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            text-align: center;
        }
        .sig-item .t {
            font-weight: 800;
            font-size: 10.2px;
            color: #0f172a;
            margin-bottom: 12px;
        }
        .sig-item .l {
            border-bottom: 1.5px dashed #94a3b8;
            width: 78%;
            margin: 0 auto 3px auto;
        }
        .sig-item .s {
            font-size: 9px;
            color: #64748b;
        }
        .doc-footer {
            margin-top: 5px;
            padding-top: 4px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 9.2px;
            color: #64748b;
        }

        @media screen and (max-width: 720px) {
            .kpi-grid-4, .ledger-strip { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

    {{-- ═══════════ شريط التحكم والفلاتر (يختفي في الطباعة) ═══════════ --}}
    <div class="control-bar no-print">
        <div class="control-inner">
            <div class="ctrl-row">
                <div class="ctrl-title">
                    <i class="fa fa-gas-pump text-warning"></i>
                    <span>كشف حساب ومطابقة محطة الوقود</span>
                    <span class="badge-stn">{{ $station ? 'محطة: ' . $stationName : 'لم يتم اختيار محطة' }}</span>
                </div>

                <div class="ctrl-actions">
                    <button type="button" class="btn-ctrl btn-wa" onclick="copyStationWhatsappSummary()" id="btnCopyWa">
                        <i class="fa-brands fa-whatsapp"></i> نسخ ملخص واتساب للمحطة
                    </button>
                    <button type="button" class="btn-ctrl btn-pdf" onclick="printStationStatement()">
                        <i class="fa fa-file-pdf"></i> طباعة / حفظ PDF
                    </button>
                    <a href="{{ route('gas.index') }}" class="btn-ctrl btn-secondary-ctrl">
                        <i class="fa fa-arrow-right"></i> العودة للبنزينة
                    </a>
                </div>
            </div>

            <form method="GET" action="{{ route('gas.station_statement') }}" id="stationStmtForm" class="filter-strip">
                <input type="hidden" name="period" id="inp_period" value="{{ $filterPeriod }}">

                <label><i class="fa fa-gas-pump"></i> المحطة:</label>
                <select name="station_id" id="inp_station_id" onchange="this.form.submit()">
                    <option value="" {{ $selectedStationId === '' ? 'selected' : '' }}>-- اختر المحطة --</option>
                    @foreach($stations as $st)
                        <option value="{{ $st->id }}" {{ (string)$selectedStationId === (string)$st->id ? 'selected' : '' }}>
                            {{ $st->station_name ?? $st->name }}
                        </option>
                    @endforeach
                </select>

                <label><i class="fa fa-building"></i> شركة النقل:</label>
                <select name="filter_company" onchange="this.form.submit()">
                    <option value="all" {{ $selectedCompanyId === '' ? 'selected' : '' }}>-- كل الشركات --</option>
                    @foreach($companies as $c)
                        <option value="{{ $c->id }}" {{ (string)$selectedCompanyId === (string)$c->id ? 'selected' : '' }}>
                            {{ $c->company_name ?? $c->name }}
                        </option>
                    @endforeach
                </select>

                <span style="color:#475569;">|</span>
                <label><i class="fa fa-calendar-week"></i> الفترة:</label>
                <button type="button" class="period-pill {{ $filterPeriod === 'today' ? 'active' : '' }}" onclick="setStmtPeriod('today')">اليوم</button>
                <button type="button" class="period-pill {{ $filterPeriod === 'yesterday' ? 'active' : '' }}" onclick="setStmtPeriod('yesterday')">أمس</button>
                <button type="button" class="period-pill {{ $filterPeriod === 'week' ? 'active' : '' }}" onclick="setStmtPeriod('week')">آخر أسبوع</button>
                <button type="button" class="period-pill {{ $filterPeriod === 'month' ? 'active' : '' }}" onclick="setStmtPeriod('month')">آخر شهر</button>
                <button type="button" class="period-pill {{ $filterPeriod === 'this_month' ? 'active' : '' }}" onclick="setStmtPeriod('this_month')">هذا الشهر</button>
                <button type="button" class="period-pill {{ $filterPeriod === '3months' ? 'active' : '' }}" onclick="setStmtPeriod('3months')">3 شهور</button>
                <button type="button" class="period-pill {{ $filterPeriod === 'all' ? 'active' : '' }}" onclick="setStmtPeriod('all')">كل الوقت</button>

                <label>من:</label>
                <input type="date" name="filter_from" id="inp_from" value="{{ $resolvedFrom }}" onchange="document.getElementById('inp_period').value='custom'">
                <label>إلى:</label>
                <input type="date" name="filter_to" id="inp_to" value="{{ $resolvedTo }}" onchange="document.getElementById('inp_period').value='custom'">
                <button type="submit" class="period-pill" style="background:#2563eb; color:#fff; border-color:#3b82f6;">تطبيق</button>

                <div style="margin-right:auto; display:inline-flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <label class="chk-opt">
                        <input type="hidden" name="show_details" value="0">
                        <input type="checkbox" name="show_details" value="1" {{ $showDetails ? 'checked' : '' }} onchange="this.form.submit()">
                        <span>التفصيلي</span>
                    </label>
                    <label class="chk-opt">
                        <input type="hidden" name="show_daily" value="0">
                        <input type="checkbox" name="show_daily" value="1" {{ $showDaily ? 'checked' : '' }} onchange="this.form.submit()">
                        <span>الملخص اليومي</span>
                    </label>
                    <label class="chk-opt">
                        <input type="hidden" name="show_payments" value="0">
                        <input type="checkbox" name="show_payments" value="1" {{ $showPayments ? 'checked' : '' }} onchange="this.form.submit()">
                        <span>السدادات</span>
                    </label>
                    @if($selectedCompanyId === '')
                        <label class="chk-opt">
                            <input type="hidden" name="show_company" value="0">
                            <input type="checkbox" name="show_company" value="1" {{ $showCompany ? 'checked' : '' }} onchange="this.form.submit()">
                            <span>عمود الشركة</span>
                        </label>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- ═══════════ ورقة كشف الحساب المطبوعة (A4 Portrait) ═══════════ --}}
    <div class="report-sheet">
        <table class="print-margin-table">
            <thead><tr><td class="print-margin-spacer"></td></tr></thead>
            <tbody><tr><td class="print-margin-body">

                {{-- 1. الترويسة --}}
                <div class="doc-header">
                    <div class="brand-block">
                        <h1>شركة الضبع — إدارة تشغيل ومحاسبة الشاحنات</h1>
                        <div class="sub">كشف حساب رسمي ومطابقة مسحوبات الوقود والنقدية والسدادات</div>
                        <div class="doc-type-pill">
                            <i class="fa fa-gas-pump"></i> كشف حساب موجه إلى: محطة {{ $stationName }}
                        </div>
                    </div>

                    <div class="meta-box">
                        <table>
                            <tr>
                                <td class="k">كود الكشف</td>
                                <td class="v" dir="ltr">{{ $reportCode }}</td>
                            </tr>
                            <tr>
                                <td class="k">الفترة</td>
                                <td class="v">{{ $periodLabel }}</td>
                            </tr>
                            <tr>
                                <td class="k">نطاق التاريخ</td>
                                <td class="v" dir="ltr">{{ $resolvedFrom ?: 'البداية' }} &larr; {{ $resolvedTo ?: now()->toDateString() }}</td>
                            </tr>
                            <tr>
                                <td class="k">تاريخ الإصدار</td>
                                <td class="v" dir="ltr">{{ now()->format('Y-m-d H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- 2. شريط الجهة المستلمة --}}
                <div class="station-banner">
                    <div>
                        <div class="to-label">السادة / إدارة محطة الوقود:</div>
                        <div class="to-name">
                            ⛽ محطة {{ $stationName }}
                            @if($companyNote)
                                <span style="font-size:11.5px; color:#334155; font-weight:700;"> — (مسحوبات شركة: {{ $companyNote }} فقط)</span>
                            @endif
                        </div>
                    </div>
                    <div style="text-align:left;">
                        <div class="to-label">حجم مسحوبات الفترة</div>
                        <div style="font-size:12.5px; font-weight:800; color:#0f172a;">
                            {{ $summary->ops }} حركة · {{ number_format($summary->liters, 1) }} لتر · {{ $summary->trucks }} شاحنة
                        </div>
                    </div>
                </div>

                @if(!$station)
                    <div style="border: 2px dashed #f59e0b; background: #fffbeb; border-radius: 10px; padding: 34px; text-align: center; margin: 16px 0;">
                        <div style="font-size: 16px; font-weight: 800; color: #92400e; margin-bottom: 6px;">⚠️ من فضلك اختر المحطة أولاً</div>
                        <div style="color: #78350f; font-size: 12px;">لا توجد محطة افتراضية — اختر محطة الوقود من القائمة في الشريط العلوي لعرض وطباعة كشف الحساب الخاص بها.</div>
                    </div>
                @else
                {{-- 3. مطابقة رصيد حساب المحطة (عند عرض كافة مسحوبات المحطة) --}}
                @if($selectedCompanyId === '')
                    <div class="ledger-strip {{ $ledger->has_opening ? '' : 'cols-4' }}">
                        @if($ledger->has_opening)
                            <div class="ledger-box">
                                <span class="lbl">رصيد سابق (قبل الفترة)</span>
                                <span class="val">{{ number_format($ledger->opening, 2) }} ج</span>
                                <span class="sub">مرحل من فترات سابقة</span>
                            </div>
                        @endif
                        <div class="ledger-box">
                            <span class="lbl">+ مسحوبات الفترة</span>
                            <span class="val c-blue">{{ number_format($ledger->charges, 2) }} ج</span>
                            <span class="sub">{{ number_format($summary->liters, 1) }} لتر + {{ number_format($summary->cash, 0) }} نقدية</span>
                        </div>
                        <div class="ledger-box paid">
                            <span class="lbl">− المسدد خلال الفترة</span>
                            <span class="val">{{ number_format($ledger->paid, 2) }} ج</span>
                            <span class="sub">{{ $payments->count() }} دفعة مسجلة</span>
                        </div>
                        <div class="ledger-box">
                            <span class="lbl">− خصومات / تسويات</span>
                            <span class="val">{{ number_format($ledger->discount, 2) }} ج</span>
                            <span class="sub">تسويات سداد</span>
                        </div>
                        <div class="ledger-box due">
                            <span class="lbl">= الرصيد المستحق للمحطة</span>
                            <span class="val">{{ number_format($ledger->closing, 2) }} ج</span>
                            @if(abs($ledger->current - $ledger->closing) >= 0.01)
                                <span class="sub">القائم حتى اليوم: {{ number_format($ledger->current, 2) }} ج</span>
                            @else
                                <span class="sub">{{ $ledger->closing <= 0.01 ? 'الحساب مسدد بالكامل ✓' : 'رصيد قائم للمحطة' }}</span>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- 4. كروت ملخص مسحوبات الفترة --}}
                <div class="kpi-grid-4">
                    <div class="kpi-card amber">
                        <span class="lbl">إجمالي الوقود المسحوب</span>
                        <span class="val c-amber">{{ number_format($summary->liters, 1) }} لتر</span>
                        <span class="sub">{{ $summary->fuel_ops }} عملية تفويل</span>
                    </div>
                    <div class="kpi-card">
                        <span class="lbl">قيمة الوقود (بسعر المحطة)</span>
                        <span class="val c-blue">{{ number_format($summary->fuel_value, 2) }} ج</span>
                        <span class="sub">متوسط اللتر: {{ $summary->avg_price > 0 ? number_format($summary->avg_price, 2) . ' ج' : '—' }}</span>
                    </div>
                    <div class="kpi-card orange">
                        <span class="lbl">نقدية وعُهد من المحطة</span>
                        <span class="val c-orange">{{ number_format($summary->cash, 2) }} ج</span>
                        <span class="sub">{{ $summary->cash_ops }} حركة نقدية</span>
                    </div>
                    <div class="kpi-card navy">
                        <span class="lbl">إجمالي مستحق مسحوبات الفترة</span>
                        <span class="val">{{ number_format($summary->due, 2) }} ج</span>
                        <span class="sub">{{ $summary->ops }} حركة إجمالية</span>
                    </div>
                </div>

                @if($rows->isEmpty() && $payments->isEmpty())
                    <div style="border: 2px dashed #cbd5e1; border-radius: 10px; padding: 30px; text-align: center; margin: 14px 0;">
                        <div style="font-size: 15px; font-weight: 800; color: #334155; margin-bottom: 5px;">لا توجد مسحوبات أو سدادات مسجلة لهذه المحطة ضمن الفترة المحددة</div>
                        <div style="color: #64748b; font-size: 11.5px;">يمكنك اختيار فترة زمنية أخرى من الشريط العلوي (مثل: آخر شهر أو كل الوقت).</div>
                    </div>
                @else

                    {{-- 5. الملخص اليومي (عند التفعيل) --}}
                    @if($showDaily && $dailySummary->isNotEmpty())
                        <div class="sec-head">
                            <h3>📅 الملخص اليومي لمسحوبات المحطة ({{ $dailySummary->count() }} يوم)</h3>
                            <span>مجمع يومياً لتسهيل المطابقة مع دفاتر المحطة</span>
                        </div>
                        <table class="tbl">
                            <colgroup>
                                <col style="width:8%;">
                                <col style="width:18%;">
                                <col style="width:12%;">
                                <col style="width:15%;">
                                <col style="width:16%;">
                                <col style="width:15%;">
                                <col style="width:16%;">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>التاريخ</th>
                                    <th>الحركات</th>
                                    <th>اللترات</th>
                                    <th>قيمة الوقود (ج)</th>
                                    <th>نقدية المحطة (ج)</th>
                                    <th>الإجمالي للمحطة (ج)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dailySummary as $dIdx => $dRow)
                                    <tr>
                                        <td class="c-muted fw-bold">{{ $dIdx + 1 }}</td>
                                        <td dir="ltr" class="fw-bold">{{ $dRow->date }}</td>
                                        <td>{{ $dRow->ops }}</td>
                                        <td class="fw-bold c-amber">{{ $dRow->liters > 0 ? number_format($dRow->liters, 1) : '—' }}</td>
                                        <td class="fw-bold">{{ $dRow->fuel_value > 0 ? number_format($dRow->fuel_value, 2) : '—' }}</td>
                                        <td class="fw-bold {{ $dRow->cash > 0 ? 'c-orange' : 'c-muted' }}">{{ $dRow->cash > 0 ? number_format($dRow->cash, 2) : '—' }}</td>
                                        <td class="fw-800">{{ number_format($dRow->due, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="2" class="text-right">الإجمالي اليومي المجمع</td>
                                    <td>{{ $summary->ops }}</td>
                                    <td class="c-amber" style="white-space:nowrap;">{{ number_format($summary->liters, 1) }} ل</td>
                                    <td>{{ number_format($summary->fuel_value, 2) }}</td>
                                    <td class="c-orange">{{ number_format($summary->cash, 2) }}</td>
                                    <td>{{ number_format($summary->due, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif

                    {{-- 6. جدول العمليات التفصيلي الموجه للمحطة --}}
                    @if($showDetails && $rows->isNotEmpty())
                        <div class="sec-head">
                            <h3>📋 سجل العمليات التفصيلي بمحطة {{ $stationName }} ({{ $rows->count() }} حركة)</h3>
                            <span>يشمل تفويلات الوقود والنقدية المنصرفة من المحطة فقط</span>
                        </div>
                        <table class="tbl">
                            <colgroup>
                                <col style="width:{{ $showCompany ? '6%' : '6.5%' }};">
                                <col style="width:{{ $showCompany ? '10%' : '11%' }};">
                                @if($showCompany)<col style="width:11.5%;">@endif
                                <col style="width:{{ $showCompany ? '7.5%' : '8.5%' }};">
                                <col style="width:{{ $showCompany ? '17%' : '22%' }};">
                                <col style="width:{{ $showCompany ? '7.5%' : '8.5%' }};">
                                <col style="width:{{ $showCompany ? '7.5%' : '8%' }};">
                                <col style="width:{{ $showCompany ? '6.5%' : '7%' }};">
                                <col style="width:{{ $showCompany ? '9%' : '10%' }};">
                                <col style="width:{{ $showCompany ? '8%' : '8.5%' }};">
                                <col style="width:{{ $showCompany ? '9.5%' : '10%' }};">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>التاريخ</th>
                                    @if($showCompany)<th>الشركة</th>@endif
                                    <th>الشاحنة</th>
                                    <th>السائق</th>
                                    <th>البيان</th>
                                    <th>اللترات</th>
                                    <th>السعر</th>
                                    <th>قيمة الوقود</th>
                                    <th>نقدية</th>
                                    <th>الإجمالي (ج)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $tx)
                                    @php $dt = \Carbon\Carbon::parse($tx->created_at); @endphp
                                    <tr>
                                        <td class="fw-bold c-muted">#{{ $tx->id }}</td>
                                        <td dir="ltr" style="line-height:1.15;">
                                            <div class="fw-bold">{{ $dt->format('Y-m-d') }}</div>
                                            <div class="c-muted" style="font-size:8.4px;">{{ $dt->format('H:i') }}</div>
                                        </td>
                                        @if($showCompany)
                                            <td class="fw-bold">{{ $tx->company_name }}</td>
                                        @endif
                                        <td class="fw-800">{{ $tx->car_label }}</td>
                                        <td class="text-right fw-bold">{{ $tx->driver_name ?: '—' }}</td>
                                        <td>
                                            @if($tx->kind === 'mixed')
                                                <span class="b-mixed">وقود+نقدي</span>
                                            @elseif($tx->kind === 'fuel')
                                                <span class="b-fuel">وقود</span>
                                            @else
                                                <span class="b-cash">نقدية</span>
                                            @endif
                                        </td>
                                        <td class="fw-bold {{ $tx->liters_val > 0 ? 'c-amber' : 'c-muted' }}">
                                            {{ $tx->liters_val > 0 ? number_format($tx->liters_val, 1) : '—' }}
                                        </td>
                                        <td class="c-muted">
                                            {{ $tx->price_val > 0 ? number_format($tx->price_val, 2) : '—' }}
                                        </td>
                                        <td class="fw-bold">
                                            {{ $tx->fuel_value > 0 ? number_format($tx->fuel_value, 2) : '—' }}
                                        </td>
                                        <td class="fw-bold {{ $tx->station_cash > 0 ? 'c-orange' : 'c-muted' }}">
                                            {{ $tx->station_cash > 0 ? number_format($tx->station_cash, 2) : '—' }}
                                        </td>
                                        <td class="fw-800">{{ number_format($tx->due, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="{{ $showCompany ? 6 : 5 }}" class="text-right">إجمالي المسحوبات ({{ $summary->ops }} حركة)</td>
                                    <td class="c-amber" style="white-space:nowrap;">{{ number_format($summary->liters, 1) }} ل</td>
                                    <td>{{ $summary->avg_price > 0 ? number_format($summary->avg_price, 2) : '—' }}</td>
                                    <td>{{ number_format($summary->fuel_value, 2) }}</td>
                                    <td class="c-orange">{{ number_format($summary->cash, 2) }}</td>
                                    <td>{{ number_format($summary->due, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif

                    {{-- 7. سجل الدفعات المسددة للمحطة خلال الفترة --}}
                    @if($showPayments && $selectedCompanyId === '' && $payments->isNotEmpty())
                        <div class="sec-head" style="border-right-color:#059669; background:#f0fdf4;">
                            <h3 style="color:#065f46;">💵 سجل الدفعات والسدادات المسددة لمحطة {{ $stationName }} ({{ $payments->count() }} دفعة)</h3>
                            <span>كافة المبالغ المحولة أو المدفوعة للمحطة خلال الفترة المحددة</span>
                        </div>
                        <table class="tbl">
                            <colgroup>
                                <col style="width:10%;">
                                <col style="width:28%;">
                                <col style="width:18%;">
                                <col style="width:24%;">
                                <col style="width:20%;">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>تاريخ السداد</th>
                                    <th>عمليات مغطاة</th>
                                    <th>المبلغ المسدد (ج)</th>
                                    <th>خصم / تسوية (ج)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $pIdx => $pay)
                                    @php $pdt = \Carbon\Carbon::parse($pay->created_at); @endphp
                                    <tr>
                                        <td class="c-muted fw-bold">{{ $pIdx + 1 }}</td>
                                        <td dir="ltr" class="fw-bold">{{ $pdt->format('Y-m-d H:i') }}</td>
                                        <td>{{ $pay->items }}</td>
                                        <td class="fw-800 c-green">{{ number_format($pay->amount, 2) }}</td>
                                        <td class="fw-bold c-muted">{{ $pay->discount > 0 ? number_format($pay->discount, 2) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right">إجمالي المسدد للمحطة خلال الفترة</td>
                                    <td class="c-green">{{ number_format($ledger->paid, 2) }} ج</td>
                                    <td>{{ $ledger->discount > 0 ? number_format($ledger->discount, 2) . ' ج' : '—' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif

                @endif
                @endif

                {{-- 8. التوقيعات والتذييل --}}
                <div class="signatures-box">
                    <div class="sig-grid">
                        <div class="sig-item">
                            <div class="t">إعداد ومراجعة حسابات شركة الضبع</div>
                            <div class="l"></div>
                            <div class="s">الاسم والتوقيع: .....................................</div>
                        </div>
                        <div class="sig-item">
                            <div class="t">مراجعة ومطابقة محطة ({{ $stationName }})</div>
                            <div class="l"></div>
                            <div class="s">الاسم والتوقيع: .....................................</div>
                        </div>
                        <div class="sig-item">
                            <div class="t">الاعتماد والمصادقة الختامية</div>
                            <div class="l"></div>
                            <div class="s">التوقيع والخاتم: .....................................</div>
                        </div>
                    </div>
                </div>

                <div class="doc-footer">
                    <span>صادر عن منظومة شركة الضبع — كشف حساب محطة ({{ $stationName }}) · كود: {{ $reportCode }}</span>
                    <span>الفترة: {{ $periodLabel }} | تاريخ الطباعة: {{ now()->format('Y-m-d h:i A') }}</span>
                </div>

            </td></tr></tbody>
            <tfoot><tr><td class="print-margin-spacer"></td></tr></tfoot>
        </table>
    </div>

    <div id="stmtTopToast" class="no-print" style="display:none; position:fixed; top:16px; left:50%; transform:translateX(-50%); z-index:99999; background:#1e293b; color:#fff; border:2px solid #f59e0b; padding:9px 18px; border-radius:999px; font-weight:800; font-size:12.5px; box-shadow:0 8px 24px rgba(0,0,0,0.28); align-items:center; gap:8px;"></div>

    <script>
        const HAS_SELECTED_STATION = {{ $station ? 'true' : 'false' }};
        let stmtToastTimer = null;

        function showStmtTopToast(msg) {
            const el = document.getElementById('stmtTopToast');
            if (!el) return;
            el.textContent = msg;
            el.style.display = 'inline-flex';
            clearTimeout(stmtToastTimer);
            stmtToastTimer = setTimeout(() => { el.style.display = 'none'; }, 2800);
        }

        function ensureStationSelected() {
            if (HAS_SELECTED_STATION) return true;
            showStmtTopToast('⚠️ من فضلك اختر المحطة أولاً');
            const sel = document.getElementById('inp_station_id');
            if (sel) {
                sel.focus();
                sel.style.outline = '2px solid #f59e0b';
                setTimeout(() => { sel.style.outline = ''; }, 2000);
            }
            return false;
        }

        function printStationStatement() {
            if (!ensureStationSelected()) return;
            window.print();
        }

        function setStmtPeriod(p) {
            document.getElementById('inp_period').value = p;
            if (p !== 'custom') {
                document.getElementById('inp_from').value = '';
                document.getElementById('inp_to').value = '';
            }
            document.getElementById('stationStmtForm').submit();
        }

        function copyStationWhatsappSummary() {
            if (!ensureStationSelected()) return;
            const lines = [
                '⛽ *كشف حساب محطة {{ addslashes($stationName) }}*',
                '📅 الفترة: {{ addslashes($periodLabel) }}',
                '🚛 العمليات: {{ $summary->ops }} حركة ({{ number_format($summary->liters, 1) }} لتر)',
                '🛢️ قيمة الوقود: {{ number_format($summary->fuel_value, 2) }} ج',
                @if($summary->cash > 0)
                '💵 نقدية من المحطة: {{ number_format($summary->cash, 2) }} ج',
                @endif
                '📊 إجمالي مسحوبات الفترة: {{ number_format($summary->due, 2) }} ج',
                @if($selectedCompanyId === '')
                @if($ledger->has_opening)
                '⏮️ رصيد سابق: {{ number_format($ledger->opening, 2) }} ج',
                @endif
                '✅ المسدد خلال الفترة: {{ number_format($ledger->paid + $ledger->discount, 2) }} ج',
                '💰 *الرصيد المستحق للمحطة: {{ number_format($ledger->closing, 2) }} ج*',
                @endif
            ];
            const text = lines.join('\n');
            navigator.clipboard.writeText(text).then(() => {
                const btn = document.getElementById('btnCopyWa');
                if (btn) {
                    const old = btn.innerHTML;
                    btn.innerHTML = '<i class="fa fa-check"></i> تم نسخ الملخص!';
                    setTimeout(() => { btn.innerHTML = old; }, 2200);
                }
            }).catch(() => {
                prompt('انسخ الرسالة لإرسالها للمحطة:', text);
            });
        }
    </script>
</body>
</html>
