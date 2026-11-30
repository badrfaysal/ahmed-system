<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>كشف حساب مختصر — {{ $brief['jamia_name'] }} ({{ $brief['member_name'] }})</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.rtl.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/fonts/fonts.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Cairo', 'IBM Plex Sans Arabic', Tahoma, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            margin: 0;
            padding: 18px 12px;
        }
        .brief-sheet {
            max-width: 560px;
            margin: 0 auto;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 14px;
            padding: 18px 20px 20px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        }
        .brief-header {
            text-align: center;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .brief-company {
            font-size: 0.92rem;
            font-weight: 800;
            color: #0f766e;
            margin-bottom: 2px;
        }
        .brief-title {
            font-size: 1.2rem;
            font-weight: 900;
            color: #0f172a;
            margin: 0 0 4px;
        }
        .brief-meta {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px 14px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #334155;
            margin-top: 6px;
        }
        .brief-member-chip {
            display: inline-block;
            background: {{ $brief['highlight'] }};
            color: #000000;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 2px 10px;
            font-weight: 900;
        }
        .brief-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border: 1.5px solid #334155;
        }
        .brief-table th,
        .brief-table td {
            border: 1px solid #475569;
            padding: 6px 10px;
            text-align: center;
            vertical-align: middle;
            font-size: 0.95rem;
            font-weight: 800;
            color: #0f172a;
        }
        .brief-table thead th {
            background: #1e293b;
            color: #ffffff;
            font-size: 0.88rem;
            padding: 8px 10px;
        }
        .brief-table td.col-turn {
            width: 56px;
            background: #d9d9d9;
        }
        .brief-table td.col-date {
            width: 135px;
            background: #d9d9d9;
            direction: ltr;
            font-variant-numeric: tabular-nums;
        }
        .brief-table td.col-name {
            background: #d9d9d9;
            color: #1e293b;
        }
        .brief-table tr.is-member-row td.col-name {
            background: {{ $brief['highlight'] }} !important;
            color: #000000 !important;
            font-weight: 900;
        }
        .brief-footer {
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 700;
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print { display: none !important; }
            .brief-sheet {
                box-shadow: none !important;
                border: 1px solid #475569 !important;
                border-radius: 0 !important;
                max-width: 100% !important;
                padding: 10px 14px !important;
            }
        }
    </style>
</head>
<body>

    <div class="d-flex justify-content-between align-items-center mb-3 no-print" style="max-width:560px; margin:0 auto;">
        <a href="{{ route('cashflows.index') }}" class="btn btn-outline-secondary btn-sm fw-bold px-3">
            <i class="fa fa-arrow-right me-1"></i> رجوع للجمعيات
        </a>
        <button type="button" onclick="window.print()" class="btn btn-success btn-sm fw-bold px-4">
            <i class="fa fa-print me-1"></i> طباعة / PDF
        </button>
    </div>

    <div class="brief-sheet">
        <div class="brief-header">
            <div class="brief-company">{{ $companyName }} — كشف حساب مختصر</div>
            <h1 class="brief-title">{{ $brief['jamia_name'] }}</h1>
            <div class="brief-meta">
                <span>المساهم: <span class="brief-member-chip">{{ $brief['member_name'] }}</span></span>
                <span>عدد الأدوار: <b>{{ $brief['member_turns_count'] }}</b></span>
                <span>القسط: <b>{{ number_format($brief['monthly_installment'], 0) }} ج</b></span>
                <span>القبض: <b>{{ number_format($brief['total_amount'], 0) }} ج</b></span>
            </div>
        </div>

        <table class="brief-table">
            <thead>
                <tr>
                    <th style="width:56px;">م</th>
                    <th style="width:135px;">التاريخ</th>
                    <th>الاسم</th>
                </tr>
            </thead>
            <tbody>
                @foreach($brief['rows'] as $row)
                    <tr class="{{ $row['is_member'] ? 'is-member-row' : '' }}">
                        <td class="col-turn">{{ $row['turn'] }}</td>
                        <td class="col-date">{{ $row['date_label'] }}</td>
                        <td class="col-name">{{ $row['label'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="brief-footer">
            <span>إجمالي المدة: {{ $brief['duration_months'] }} شهر</span>
            <span>تاريخ الإصدار: {{ now()->format('Y/m/d') }}</span>
        </div>
    </div>

</body>
</html>
