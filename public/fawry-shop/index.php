<?php
declare(strict_types=1);
define('FP_APP', true);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/gate.php';
fp_enforce_coming_soon_gate('page');
require_once __DIR__ . '/schema.php';

$initError = null;
$shopName = 'دفتر المحل';
$shopSub  = 'خدمات الدفع الإلكتروني والمحافظ';
$csrf     = fp_csrf_token();
try {
    $pdo = fp_pdo();
    fp_ensure_installed($pdo);
    $shopName = fp_get_setting($pdo, 'shop_name', $shopName);
    $shopSub  = fp_get_setting($pdo, 'shop_subtitle', $shopSub);
} catch (Throwable $e) {
    $initError = $e->getMessage();
}
?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($shopName, ENT_QUOTES, 'UTF-8') ?> — نظام الدفع الإلكتروني</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f2ee;
            --card: #ffffff;
            --soft: #f1efea;
            --line: #e4e0d8;
            --line-2: #d2cdc2;
            --ink: #2b3234;
            --muted: #636b6c;
            --subtle: #8f9697;

            --accent: #287271;
            --accent-dark: #1f5c5b;
            --accent-light: #3a9187;
            --gold: #e0a84e;

            --blue: #3a7ca5;   --blue-bg: #e3eff5;
            --teal: #2a8c82;   --teal-bg: #def1ee;
            --vf: #c0654a;     --vf-bg: #f8e9e3;
            --insta: #66789a;  --insta-bg: #e9ecf3;
            --rep: #b27d2b;    --rep-bg: #f8eeda;
            --green: #4b8a5f;  --green-bg: #e5f1e8;
            --red: #b85445;    --red-bg: #f7e7e3;

            --r-xl: 14px; --r-lg: 12px; --r-md: 10px; --r-sm: 8px;
            --shadow: 0 8px 18px rgba(17, 26, 36, 0.08);
            --shadow-strong: 0 8px 18px rgba(17, 26, 36, 0.16);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Cairo', system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, #f5f2ec, #e8f1ee, #f6efe2);
            background-size: 300% 300%; background-attachment: fixed;
            animation: drift 18s ease infinite alternate;
            color: var(--ink); line-height: 1.65; min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        @keyframes drift { to { background-position: 100% 100%; } }
        body::before {
            content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none; opacity: .13;
            background: url("data:image/svg+xml,%3Csvg%20xmlns%3D%27http%3A//www.w3.org/2000/svg%27%20width%3D%27240%27%20height%3D%27240%27%20fill%3D%27none%27%20stroke-width%3D%272%27%20stroke-linecap%3D%27round%27%20stroke-linejoin%3D%27round%27%3E%3Cg%20transform%3D%27translate%2818%2020%29%20rotate%28-14%2018%2018%29%27%20stroke%3D%27%23287271%27%3E%3Crect%20x%3D%272%27%20y%3D%277%27%20width%3D%2734%27%20height%3D%2723%27%20rx%3D%274%27/%3E%3Cpath%20d%3D%27M2%2014h34M7%2023h9%27/%3E%3C/g%3E%3Cg%20transform%3D%27translate%28102%2034%29%20rotate%2812%2018%2018%29%27%20stroke%3D%27%23c4913a%27%3E%3Ccircle%20cx%3D%2718%27%20cy%3D%2718%27%20r%3D%2715%27/%3E%3Ccircle%20cx%3D%2718%27%20cy%3D%2718%27%20r%3D%2710%27/%3E%3Cpath%20d%3D%27M18%2012v12%27/%3E%3C/g%3E%3Cg%20transform%3D%27translate%28184%2014%29%20rotate%2816%2018%2018%29%27%20stroke%3D%27%23287271%27%3E%3Crect%20x%3D%278%27%20y%3D%271%27%20width%3D%2720%27%20height%3D%2734%27%20rx%3D%274%27/%3E%3Cpath%20d%3D%27M15%2030h6%27/%3E%3C/g%3E%3Cg%20transform%3D%27translate%2852%20104%29%20rotate%2810%2018%2018%29%27%20stroke%3D%27%23c0654a%27%3E%3Cpath%20d%3D%27M4%2010h26a3%203%200%20013%203v17a3%203%200%2001-3%203H6a3%203%200%2001-3-3V8a3%203%200%20013-3h22v5M24%2021h9%27/%3E%3C/g%3E%3Cg%20transform%3D%27translate%28150%20112%29%20rotate%28-8%2018%2018%29%27%20stroke%3D%27%23287271%27%3E%3Cpath%20d%3D%27M3%2033h31M7%2033V22M16%2033V14M25%2033V19M5%2013l10-9%208%206%2010-8%27/%3E%3C/g%3E%3Cg%20transform%3D%27translate%2816%20184%29%20rotate%28-10%2018%2018%29%27%20stroke%3D%27%23c4913a%27%3E%3Cpath%20d%3D%27M7%202h22v32l-4-3-4%203-3-3-3%203-4-3-4%203zM12%2011h12M12%2018h12M12%2024h7%27/%3E%3C/g%3E%3C/svg%3E");
        }
        .deco { position: fixed; inset: 0; z-index: -1; pointer-events: none; overflow: hidden; }
        .deco svg { position: absolute; width: 88px; height: 88px; color: #287271; opacity: .24; animation: floaty 7s ease-in-out infinite alternate; }
        .deco .d1 { top: 14%; left: 1%; color: #c4913a; } .deco .d2 { top: 48%; left: 2%; animation-delay: -2s; }
        .deco .d3 { top: 76%; left: 1%; color: #c0654a; animation-delay: -4s; } .deco .d4 { top: 18%; right: 1%; color: #c0654a; animation-delay: -1s; }
        .deco .d5 { top: 52%; right: 2%; color: #c4913a; animation-delay: -3s; } .deco .d6 { top: 78%; right: 1%; animation-delay: -5s; }
        @keyframes floaty { to { transform: translateY(-20px) rotate(9deg); } }
        @media (max-width: 1280px) { .deco { display: none; } }

        button, input, select { font-family: inherit; }
        .ic { width: 16px; height: 16px; flex-shrink: 0; vertical-align: middle; }
        .ic.big { width: 30px; height: 30px; }
        .chip { width: 36px; height: 36px; border-radius: 11px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .c-tone { background: var(--tone); color: #fff; }
        .c-comp { background: var(--blue-bg); color: var(--blue); } .c-shop { background: var(--teal-bg); color: var(--teal); }
        .c-vf { background: var(--vf-bg); color: var(--vf); } .c-insta { background: var(--insta-bg); color: var(--insta); }
        .c-rep { background: var(--rep-bg); color: var(--rep); } .c-cash { background: var(--green-bg); color: var(--green); }

        /* ── Login Screen ── */
        .login-screen {
            min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
        }
        .login-card {
            background: var(--card); border: 1px solid var(--line); border-radius: 20px;
            width: 100%; max-width: 400px; overflow: hidden; box-shadow: 0 20px 44px rgba(31,92,91,.18);
        }
        .login-top {
            background: linear-gradient(120deg, #1f5c5b, #287271, #3a9187); color: #fff;
            padding: 26px 24px 22px; text-align: center;
        }
        .login-logo {
            width: 56px; height: 56px; border-radius: 999px; background: #fff; color: var(--accent);
            font-size: 1.6rem; font-weight: 800; display: inline-flex; align-items: center; justify-content: center;
            margin-bottom: 10px; box-shadow: 0 6px 16px rgba(0,0,0,.15);
        }
        .login-body { padding: 22px 24px 24px; }
        .login-hint {
            margin-top: 14px; padding: 10px 12px; border-radius: 10px; background: var(--soft);
            font-size: 0.75rem; color: var(--muted); text-align: center;
        }
        .login-hint button {
            border: 1px solid var(--line-2); background: #fff; color: var(--accent-dark);
            padding: 2px 9px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; cursor: pointer; margin: 4px 2px 0;
        }
        .login-hint button:hover { border-color: var(--accent); background: var(--teal-bg); }

        /* ── App Shell ── */
        #appShell { display: none; }
        body.is-auth #appShell { display: block; }
        body.is-auth #loginScreen { display: none; }

        .nav-bar {
            position: sticky; top: 0; z-index: 80;
            background: linear-gradient(100deg, #1f5c5b, #287271, #3a8a80);
            color: #fff; box-shadow: 0 4px 14px rgba(17, 26, 36, 0.14);
        }
        .nav-inner {
            max-width: 1280px; margin: 0 auto; padding: 7px 14px;
            display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: nowrap;
        }
        .brand { display: flex; align-items: center; gap: 7px; cursor: pointer; flex-shrink: 0; }
        .brand-mark {
            width: 31px; height: 31px; border-radius: 999px; background: #fff; color: var(--accent);
            display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.88rem;
        }
        .brand-name { font-weight: 800; font-size: 0.9rem; color: #fff; white-space: nowrap; }
        .nav-tabs { display: flex; align-items: center; gap: 2px; flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; }
        .nav-tabs::-webkit-scrollbar { display: none; }
        .nav-tab {
            border: 1px solid transparent; background: transparent; color: rgba(255,255,255,.92);
            padding: 5px 8px; border-radius: 999px; font-size: 0.74rem; font-weight: 600;
            cursor: pointer; transition: all 0.15s ease; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; flex-shrink: 0;
        }
        .nav-tab:hover { background: rgba(255,255,255,.16); color: #fff; }
        .nav-tab.active, .nav-tab.is-cta.active { background: #fff; color: var(--accent); font-weight: 700; }
        .nav-count {
            font-size: 0.67rem; background: var(--soft); color: var(--ink);
            padding: 0 6px; border-radius: 999px; font-weight: 800;
        }
        .nav-count.is-alert { background: var(--gold); color: #fff; }

        .nav-tools { display: flex; align-items: center; gap: 5px; flex-shrink: 0; }
        .user-pill {
            border: 1px solid rgba(255,255,255,.5); background: rgba(255,255,255,.13); color: #fff;
            padding: 4px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 700;
            display: inline-flex; align-items: center; gap: 5px;
        }
        .role-dot { width: 7px; height: 7px; border-radius: 50%; background: #a7f3d0; }
        body[data-role="staff"] .role-dot { background: var(--gold); }

        .nav-right-btn {
            border: 1px solid rgba(255,255,255,.45); background: transparent; color: #fff;
            padding: 5px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 600;
            cursor: pointer; display: inline-flex; align-items: center; gap: 4px; transition: all 0.15s ease;
        }
        .nav-right-btn:hover { background: rgba(255,255,255,.18); border-color: #fff; }
        .view .nav-right-btn, .table-card .nav-right-btn, .modal-card .nav-right-btn {
            color: var(--accent); border-color: var(--accent); background: #fff;
        }
        .view .nav-right-btn:hover, .table-card .nav-right-btn:hover { background: var(--teal-bg); }

        body[data-role="staff"] .owner-only { display: none !important; }
        body[data-role="owner"] .staff-only { display: none !important; }
        body.mask-balances .maskable { filter: blur(7px); user-select: none; transition: filter 0.18s ease; }

        .page { max-width: 1140px; margin: 0 auto; padding: 22px 26px 72px; transition: max-width .2s ease; }
        body[data-view="reports"] .page, body[data-view="ledger"] .page, body[data-view="today"] .page { max-width: 1440px; }
        .day-bar { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); padding: 13px 18px; margin-bottom: 14px; box-shadow: var(--shadow); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
        .day-nav-grp { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .day-btn { background: var(--soft); border: 1px solid var(--line); color: var(--ink); border-radius: 10px; padding: 7px 12px; font-family: inherit; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all .15s; display: inline-flex; align-items: center; gap: 5px; }
        .day-btn:hover:not(:disabled) { border-color: var(--accent); background: #edf7f5; color: var(--accent-dark); }
        .day-btn:disabled { opacity: .45; cursor: not-allowed; }
        .day-btn.is-primary { background: var(--accent); color: #fff; border-color: var(--accent); }
        .day-btn.is-primary:hover { background: var(--accent-dark); color: #fff; }
        .day-title-wrap { display: flex; flex-direction: column; padding: 0 6px; }
        .day-title-wrap strong { font-size: 1rem; font-weight: 900; color: var(--accent-dark); line-height: 1.25; }
        .day-title-wrap small { font-size: 0.72rem; color: var(--muted); font-weight: 700; }
        .day-quick-dates { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; }
        .day-quick-dates .dq-lbl { font-size: 0.74rem; font-weight: 800; color: var(--muted); margin-left: 2px; }
        .dq-pill { background: var(--card); border: 1px solid var(--line); color: var(--ink); border-radius: 999px; padding: 4px 11px; font-family: inherit; font-size: 0.74rem; font-weight: 700; cursor: pointer; transition: all .15s; }
        .dq-pill:hover { border-color: var(--accent); color: var(--accent-dark); }
        .dq-pill.active { background: var(--accent); border-color: var(--accent); color: #fff; }
        .day-story { background: linear-gradient(135deg, #eef8f6, #ffffff 70%); border: 1px solid #c3e2dc; border-right: 4px solid var(--accent); border-radius: 14px; padding: 12px 16px; margin-bottom: 14px; font-size: 0.87rem; font-weight: 700; color: var(--ink); line-height: 1.65; }
        .day-story b { color: var(--accent-dark); font-weight: 900; }
        .day-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 14px; }
        .day-kpi { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); padding: 15px 18px; box-shadow: var(--shadow); border-top: 4px solid var(--accent); display: flex; flex-direction: column; gap: 4px; }
        .day-kpi.is-in { border-top-color: #16935f; background: linear-gradient(180deg, #f3fbf7, #fff 55%); }
        .day-kpi.is-out { border-top-color: #c84b4b; background: linear-gradient(180deg, #fdf5f5, #fff 55%); }
        .day-kpi.is-profit { border-top-color: var(--accent); background: linear-gradient(180deg, #eff8f6, #fff 55%); }
        .day-kpi.is-cash { border-top-color: #256892; background: linear-gradient(180deg, #f2f8fc, #fff 55%); }
        .day-kpi .dk-lbl { font-size: 0.78rem; font-weight: 800; color: var(--muted); display: flex; justify-content: space-between; align-items: center; }
        .day-kpi .dk-val { font-size: 1.55rem; font-weight: 900; color: var(--ink); font-variant-numeric: tabular-nums; line-height: 1.2; }
        .day-kpi.is-in .dk-val { color: #11734a; }
        .day-kpi.is-out .dk-val { color: #a83232; }
        .day-kpi.is-profit .dk-val { color: var(--accent-dark); }
        .day-kpi.is-cash .dk-val { color: #1a5073; }
        .day-kpi .dk-sub { font-size: 0.73rem; color: var(--muted); font-weight: 600; line-height: 1.45; }
        .day-split { display: grid; grid-template-columns: 1.45fr 1fr; gap: 14px; margin-bottom: 14px; }
        .day-box { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); box-shadow: var(--shadow); overflow: hidden; display: flex; flex-direction: column; }
        .day-box-head { padding: 11px 16px; background: var(--soft); border-bottom: 1px solid var(--line); font-size: 0.85rem; font-weight: 900; color: var(--accent-dark); display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .day-mini-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; padding: 12px 14px; }
        .day-mini-stat { background: var(--soft); border: 1px solid var(--line); border-radius: 10px; padding: 9px 11px; }
        .day-mini-stat small { display: block; font-size: 0.71rem; color: var(--muted); font-weight: 700; }
        .day-mini-stat strong { font-size: 0.96rem; font-weight: 900; font-variant-numeric: tabular-nums; }
        .day-srv-row { display: flex; align-items: center; justify-content: space-between; padding: 8px 14px; border-bottom: 1px solid var(--line); font-size: 0.8rem; gap: 10px; }
        .day-srv-row:last-child { border-bottom: 0; }
        .day-in-cell { color: #11734a; font-weight: 800; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .day-out-cell { color: #a83232; font-weight: 800; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .day-sub-tag { display: inline-block; font-size: 0.66rem; font-weight: 700; padding: 1px 6px; border-radius: 6px; background: var(--soft); color: var(--muted); margin-top: 2px; border: 1px solid var(--line); }
        .day-row-void { opacity: .52; background: #faf7f7; text-decoration: line-through; }
        @media (max-width: 1080px) { .day-kpis { grid-template-columns: repeat(2, 1fr); } .day-split { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .day-kpis { grid-template-columns: 1fr; } }
        .brief-card { background: linear-gradient(135deg, #f0f9f7, #ffffff 65%); border: 1.5px solid #bfe2db; border-right: 5px solid var(--accent); border-radius: var(--r-xl); padding: 16px 20px; margin-bottom: 14px; box-shadow: var(--shadow); }
        .brief-title { font-size: 0.98rem; font-weight: 800; color: var(--accent-dark); margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .brief-list { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
        .brief-item { background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 11px 13px; font-size: 0.83rem; line-height: 1.65; }
        .brief-item b { color: var(--accent-dark); }
        .brief-item.is-warn { background: #fffaf0; border-color: #eed6a4; }
        .bal-sheet { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
        .bal-side { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); overflow: hidden; box-shadow: var(--shadow); display: flex; flex-direction: column; }
        .bal-head { padding: 12px 16px; font-weight: 800; font-size: 0.9rem; display: flex; justify-content: space-between; align-items: center; }
        .bal-head.is-assets { background: var(--green-bg); color: var(--green); border-bottom: 1px solid #cce6d8; }
        .bal-head.is-claims { background: var(--blue-bg); color: var(--blue); border-bottom: 1px solid #c9ddeb; }
        .bal-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 16px; border-bottom: 1px solid var(--soft); font-size: 0.83rem; gap: 8px; }
        .bal-row.is-sub { padding-right: 28px; font-size: 0.78rem; color: var(--muted); background: #fcfdfd; }
        .bal-row.is-hi { background: var(--teal-bg); font-weight: 800; color: var(--accent-dark); }
        .bal-foot { margin-top: auto; padding: 12px 16px; background: var(--soft); border-top: 2px solid var(--line-2); display: flex; justify-content: space-between; font-weight: 800; font-size: 0.92rem; }
        .alloc-bar { display: flex; height: 18px; border-radius: 99px; overflow: hidden; background: var(--soft); margin: 8px 0 10px; }
        .alloc-bar > i { display: block; height: 100%; }
        @media (max-width: 960px) { .brief-list, .bal-sheet { grid-template-columns: 1fr; } }
        /* ═══ ACCOUNTING STATEMENTS (القوائم المحاسبية) ═══ */
        .acc-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 11px; margin-bottom: 14px; }
        .acc-kpi { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); padding: 13px 15px; box-shadow: var(--shadow); border-top: 3.5px solid var(--accent); }
        .acc-kpi.is-green { border-top-color: var(--green); }
        .acc-kpi.is-red   { border-top-color: var(--red); }
        .acc-kpi.is-blue  { border-top-color: var(--blue); }
        .acc-kpi.is-rep   { border-top-color: var(--rep); }
        .acc-kpi small { display: block; font-size: 0.72rem; font-weight: 700; color: var(--muted); margin-bottom: 2px; }
        .acc-kpi strong { display: block; font-size: 1.24rem; font-weight: 800; color: var(--ink); font-variant-numeric: tabular-nums; line-height: 1.25; }
        .acc-kpi span.sub { display: block; font-size: 0.7rem; color: var(--muted); margin-top: 3px; }
        .acc-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; align-items: start; }
        .acc-stmt-tbl { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .acc-stmt-tbl th { background: var(--soft); color: var(--accent-dark); font-weight: 800; font-size: 0.73rem; padding: 9px 12px; border-bottom: 1.5px solid var(--line-2); }
        .acc-stmt-tbl td { padding: 8px 12px; border-bottom: 1px solid var(--soft); font-variant-numeric: tabular-nums; }
        .acc-stmt-tbl tr.is-sec td { background: #f4f8f7; font-weight: 800; color: var(--accent-dark); border-top: 1px solid var(--line); }
        .acc-stmt-tbl tr.is-sub td:first-child { padding-right: 26px; color: var(--muted); font-size: 0.78rem; }
        .acc-stmt-tbl tr.is-total td { background: var(--teal-bg); font-weight: 800; color: var(--accent-dark); border-top: 1.5px solid #b5dcd6; border-bottom: 1.5px solid #b5dcd6; font-size: 0.88rem; }
        .acc-stmt-tbl tr.is-grand td { background: linear-gradient(100deg, #1f5c5b, #287271); color: #fff; font-weight: 800; font-size: 0.92rem; }
        .acc-stmt-tbl tr.is-drill { cursor: pointer; transition: background-color .14s ease; }
        .acc-stmt-tbl tr.is-drill:hover td { background: #edf7f5; }
        .acc-click-num { cursor: pointer; text-decoration: underline dotted rgba(40,114,113,.5); text-underline-offset: 3px; }
        .acc-click-num:hover { color: var(--accent-dark); }
        .acc-proof-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
        .acc-proof-card { background: linear-gradient(135deg, #f2faf8, #ffffff); border: 1.5px solid #bfe2db; border-radius: var(--r-xl); padding: 13px 16px; display: flex; align-items: center; justify-content: space-between; gap: 10px; box-shadow: var(--shadow); }
        .acc-cfo-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 14px; }
        .acc-cfo-box { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-lg); padding: 11px 13px; box-shadow: var(--shadow); }
        .acc-cfo-box small { display: block; font-size: 0.7rem; font-weight: 700; color: var(--muted); }
        .acc-cfo-box b { display: block; font-size: 1.08rem; font-weight: 800; color: var(--accent-dark); margin: 2px 0; font-variant-numeric: tabular-nums; }
        .acc-cfo-box span { font-size: 0.67rem; color: var(--subtle); }
        .acc-bgt-inp { width: 72px; border: 1px solid var(--line-2); border-radius: 6px; padding: 3px 5px; font-size: 0.73rem; font-weight: 700; text-align: left; direction: ltr; font-variant-numeric: tabular-nums; background: #fff; }
        .acc-bgt-inp:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 2px rgba(40,114,113,.15); }
        .acc-period-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }
        .acc-period-card { background: var(--card); border: 1.5px solid var(--line); border-radius: var(--r-lg); padding: 12px 14px; box-shadow: var(--shadow); display: flex; flex-direction: column; gap: 6px; }
        .acc-period-card.is-closed { background: #fbf8f4; border-color: #e2c99d; }
        .acc-tree-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 360px), 1fr)); gap: 14px; align-items: stretch; }
        .acc-tree-l1 { border: 1.5px solid var(--line); border-radius: var(--r-xl); margin-bottom: 0; overflow: hidden; background: var(--card); box-shadow: var(--shadow); display: flex; flex-direction: column; }
        .acc-tree-l1-h { padding: 12px 16px; background: var(--soft); border-bottom: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-weight: 800; font-size: 0.95rem; color: var(--accent-dark); }
        .acc-tree-l1-sub { display: block; font-size: 0.74rem; font-weight: 500; color: var(--muted); margin-top: 2px; }
        .acc-tree-l1-f { padding: 10px 16px; background: #f8faf9; border-top: 1.5px solid var(--line); display: flex; align-items: center; justify-content: space-between; font-weight: 800; font-size: 0.86rem; color: var(--accent-dark); margin-top: auto; }
        .acc-tree-l2 { padding: 9px 15px; border-bottom: 1px solid var(--soft); background: #fafcfb; font-weight: 800; font-size: 0.8rem; color: var(--ink); display: flex; align-items: center; justify-content: space-between; }
        .acc-tree-l3 { padding: 9px 16px; border-bottom: 1px solid var(--soft); font-size: 0.82rem; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .acc-tree-l3:last-of-type { border-bottom: none; }
        @media (max-width: 1080px) { .acc-kpis { grid-template-columns: repeat(2, 1fr); } .acc-cfo-grid { grid-template-columns: repeat(3, 1fr); } .acc-period-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 820px) { .acc-grid-2, .acc-proof-grid { grid-template-columns: 1fr; } .acc-cfo-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 560px) { .acc-period-grid { grid-template-columns: 1fr; } }
        .dash-kpis { display: grid; grid-template-columns: repeat(5, 1fr); gap: 11px; margin-bottom: 14px; }
        .dash-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 14px; align-items: stretch; }
        .dash-grid-wide { display: grid; grid-template-columns: 1.3fr 1fr; gap: 14px; margin-bottom: 14px; align-items: stretch; }
        .dash-grid-3 > .table-card, .dash-grid-wide > .table-card { margin-bottom: 0; }
        .cap-chart { display: flex; align-items: flex-end; gap: 12px; height: 155px; padding: 10px 6px 4px; border-bottom: 1px solid var(--line); margin-bottom: 10px; overflow-x: auto; }
        .cap-col { flex: 1; min-width: 72px; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 4px; }
        .cap-bars { display: flex; align-items: flex-end; gap: 4px; height: 102px; }
        .cap-bars i { width: 16px; border-radius: 5px 5px 0 0; display: block; transition: height .25s ease; }
        .cap-bars i.was { background: #c9d5d2; }
        .cap-bars i.now { background: linear-gradient(180deg, #3a8a64, #1f5c5b); }
        .cap-lbl { font-size: 0.7rem; font-weight: 700; color: var(--muted); white-space: nowrap; }
        .bar-row.is-pick { cursor: pointer; padding: 4px 6px; margin: 0 -6px 5px; border-radius: 8px; transition: background .14s; }
        .bar-row.is-pick:hover, .bar-row.is-pick.active { background: var(--teal-bg); }
        .set-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
        .set-tab { border: 1.5px solid var(--line-2); background: var(--card); color: var(--muted); padding: 9px 16px; border-radius: 12px; font-size: 0.84rem; font-weight: 700; cursor: pointer; transition: all .15s; }
        .set-tab:hover { border-color: var(--accent); color: var(--accent-dark); }
        .set-tab.active { background: var(--accent); border-color: var(--accent); color: #fff; box-shadow: 0 6px 16px rgba(40,114,113,.22); }
        .set-pane { display: none; animation: fadeUp .16s ease; }
        .set-pane.active { display: block; }
        .set-hint { background: var(--teal-bg); border-right: 4px solid var(--accent); color: var(--accent-dark); border-radius: 10px; padding: 9px 14px; font-size: 0.8rem; font-weight: 600; margin-bottom: 13px; }
        .set-add-box { display: none; margin-bottom: 14px; animation: fadeUp .16s ease; }
        .set-add-box.open { display: block; }
        .guide-stage { background: linear-gradient(135deg, #0a3d39, #155c56 60%, #1d756d); border-radius: 14px; padding: 10px; text-align: center; color: #fff; margin-bottom: 14px; position: relative; overflow: hidden; }
        .guide-stage video { width: 100%; max-height: 440px; border-radius: 10px; background: #0a3d39; display: block; outline: none; }
        .guide-play { width: 58px; height: 58px; border-radius: 50%; margin: 0 auto 10px; background: rgba(255,255,255,.16); border: 2px solid rgba(255,255,255,.45); display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
        .guide-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; }
        .guide-item { background: var(--soft); border: 1px solid var(--line); border-radius: 10px; padding: 9px 11px; font-size: 0.78rem; cursor: pointer; transition: border-color .15s, background .15s, transform .15s; text-align: right; }
        .guide-item:hover { border-color: var(--accent); background: #edf7f5; transform: translateY(-1px); }
        .guide-item b { display: flex; align-items: center; justify-content: space-between; color: var(--accent-dark); margin-bottom: 2px; }
        .guide-item .g-time { font-size: 0.7rem; font-weight: 800; color: var(--accent); background: rgba(15, 118, 110, 0.12); padding: 1px 7px; border-radius: 999px; direction: ltr; }
        @media (max-width: 720px) { .guide-grid { grid-template-columns: 1fr; } }
        @media (max-width: 1180px) {
            .dash-kpis { grid-template-columns: repeat(3, 1fr); }
            .dash-grid-3, .dash-grid-wide { grid-template-columns: 1fr; }
        }
        .view { display: none; }
        .view.active { display: block; animation: fadeUp .18s ease; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

        .num { font-variant-numeric: tabular-nums; }
        .cur { font-size: 0.72em; font-weight: 600; color: var(--muted); margin-right: 3px; }
        .pos { color: var(--green); }
        .neg { color: var(--red); }

        .section-head { display: flex; align-items: center; justify-content: space-between; margin: 6px 0 11px; gap: 10px; flex-wrap: wrap; }
        .section-title { font-size: 0.93rem; font-weight: 700; color: var(--ink); display: flex; align-items: center; gap: 7px; }
        .dot { width: 8px; height: 8px; border-radius: 999px; display: inline-block; flex-shrink: 0; }

        .new-op {
            width: 100%; display: flex; align-items: center; justify-content: center; gap: 16px;
            border: 2px solid var(--gold); cursor: pointer; color: #fff; text-align: right;
            padding: 14px 18px; margin-bottom: 15px; border-radius: 16px;
            background: linear-gradient(100deg, #1f5c5b, #3a9187, #287271, #1f5c5b);
            background-size: 300% 100%; animation: flow 6s linear infinite;
            box-shadow: 0 10px 22px rgba(17, 26, 36, 0.2);
        }
        .new-op strong { display: block; font-size: 1.28rem; line-height: 1.25; }
        .new-op small { font-size: 0.81rem; opacity: .92; }
        .plus {
            width: 44px; height: 44px; border-radius: 50%; background: var(--gold); color: #fff;
            font-size: 1.85rem; line-height: 42px; text-align: center; font-weight: 800;
            animation: pulse 1.8s infinite; flex-shrink: 0;
        }
        @keyframes flow { to { background-position: 300% 0; } }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(255,255,255,.65); } 100% { box-shadow: 0 0 0 14px rgba(255,255,255,0); } }

        .fab {
            position: fixed; left: 20px; bottom: 20px; z-index: 95;
            border: 2px solid var(--gold); cursor: pointer; border-radius: 99px;
            padding: 10px 18px; color: #fff; font-weight: 800; font-size: 0.9rem;
            background: linear-gradient(100deg, #1f5c5b, #3a9187);
            box-shadow: 0 10px 24px rgba(17, 26, 36, 0.3);
        }
        body[data-view="entry"] .fab, body[data-view="today"] .fab, body[data-view="home"] .fab:not(.show) { display: none; }

        .hero-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 11px; margin-bottom: 13px; }
        .hero-strip.cols-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
        .hero-strip.cols-5 .hero-box:not(.is-split) { padding: 13px 13px; }
        .hero-strip.cols-5 .hero-lbl { font-size: 0.71rem; }
        .hero-strip.cols-5 .hero-lbl span:first-child { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .hero-strip.cols-3 { grid-template-columns: repeat(3, 1fr); }
        .hero-strip.cols-2 { grid-template-columns: repeat(2, 1fr); }
        .hero-box {
            background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl);
            padding: 14px 16px; transition: transform .15s ease;
        }
        .hero-box:hover { transform: translateY(-2px); }
        .hero-box.tint, .hero-box.is-dark, .hero-box.is-split {
            color: #fff; border: none;
            box-shadow: var(--shadow-strong);
        }
        .hero-box.tint, .hero-box.is-dark {
            background: linear-gradient(135deg, var(--tone), var(--tone2, var(--tone)));
        }
        .hero-box.is-split {
            padding: 0; overflow: hidden; display: flex; flex-direction: column;
            background: linear-gradient(to left, #28855b 0%, #1e6e50 50%, #c4453a 50%, #a43228 100%);
        }
        .hero-split-top {
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
            padding: 8px 12px 6px; font-size: 0.74rem; font-weight: 700;
            background: rgba(15, 23, 32, 0.16); color: #fff; border-bottom: 1px solid rgba(255,255,255,0.18);
        }
        .hero-split-grid {
            display: grid; grid-template-columns: 1fr 1fr; flex: 1;
        }
        .hero-split-half {
            padding: 9px 10px 11px; display: flex; flex-direction: column; justify-content: center; min-width: 0;
        }
        .hero-split-half.is-our { border-left: 1px solid rgba(255,255,255,0.22); }
        .hero-split-lbl { font-size: 0.7rem; font-weight: 700; color: rgba(255,255,255,0.9); margin-bottom: 2px; }
        .hero-split-half .hero-val { font-size: 1.15rem; line-height: 1.18; }
        .hero-box.is-dark { --tone: #1f5c5b; --tone2: #33877d; }
        .hero-box.tint.t1 { --tone: #3a7ca5; --tone2: #2e678c; }
        .hero-box.tint.t2 { --tone: #3a8a64; --tone2: #287271; }
        .hero-box.tint.t3 { --tone: #b27d2b; --tone2: #c9943d; }
        .hero-box.tint.t4 { --tone: #b85445; --tone2: #c87456; }
        .hero-box.tint.t5 { --tone: #5a6d90; --tone2: #485875; }
        .hero-box:is(.tint, .is-dark, .is-split) :is(.hero-lbl, .hero-sub, .hero-sub *, .cur, .hero-val, .hero-lbl span, .hero-split-top, .hero-split-top *, .hero-split-lbl) { color: #fff !important; }
        .hero-box .badge { background: rgba(255,255,255,.24); color: #fff; }
        .hero-lbl { font-size: 0.75rem; font-weight: 700; color: var(--muted); margin-bottom: 3px; display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .hero-val { font-size: 1.44rem; font-weight: 800; line-height: 1.2; }
        .hero-sub { font-size: 0.71rem; opacity: .92; margin-top: 4px; display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

        .eq-bar {
            background: var(--card); border: 1px solid var(--line); border-right: 4px solid var(--accent);
            border-radius: var(--r-lg); padding: 9px 14px; margin-bottom: 16px;
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
            font-size: 0.78rem; box-shadow: var(--shadow);
        }
        .eq-parts { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .eq-chip { background: var(--soft); padding: 3px 9px; border-radius: 999px; font-weight: 700; white-space: nowrap; }
        .eq-chip.is-plus { background: var(--green-bg); color: var(--green); }
        .eq-chip.is-minus { background: var(--red-bg); color: var(--red); }
        .eq-chip.is-eq { background: var(--teal-bg); color: var(--accent-dark); border: 1px solid var(--accent); }
        .eq-op { font-weight: 800; color: var(--muted); }

        .staff-strip {
            background: var(--card); border: 1px solid var(--line); border-radius: var(--r-lg);
            padding: 8px 14px; margin-bottom: 12px; display: flex; align-items: center;
            justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: 0.79rem;
        }

        .groups-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 18px; align-items: start; }
        .group-card { background: var(--card); border-radius: var(--r-xl); padding: 14px 16px; box-shadow: var(--shadow); border-top: 5px solid var(--accent); }
        .group-card.g-comp, .group-card.g-blue   { background: linear-gradient(160deg, var(--blue-bg), #fff 72%);  border-top-color: var(--blue); }
        .group-card.g-shop, .group-card.g-teal   { background: linear-gradient(160deg, var(--teal-bg), #fff 72%);  border-top-color: var(--teal); }
        .group-card.g-vf                         { background: linear-gradient(160deg, var(--vf-bg), #fff 72%);    border-top-color: var(--vf); }
        .group-card.g-insta                      { background: linear-gradient(160deg, var(--insta-bg), #fff 72%); border-top-color: var(--insta); }
        .group-card.g-green                      { background: linear-gradient(160deg, var(--green-bg), #fff 72%); border-top-color: var(--green); }
        .group-card.g-rep                        { background: linear-gradient(160deg, var(--rep-bg), #fff 72%);   border-top-color: var(--rep); }
        .group-top { display: flex; align-items: center; justify-content: space-between; padding-bottom: 9px; margin-bottom: 2px; border-bottom: 1px solid var(--line); }
        .group-title-wrap { display: flex; align-items: center; gap: 9px; }
        .group-name { font-size: 0.91rem; font-weight: 700; line-height: 1.2; }
        .group-hint { font-size: 0.7rem; color: var(--muted); }
        .group-total { text-align: left; font-size: 1.12rem; font-weight: 800; }
        .sub-list { display: grid; grid-template-columns: 1fr; }
        .sub-tile {
            border: none; border-bottom: 1px solid rgba(0,0,0,.05); background: transparent;
            padding: 8px 6px; cursor: pointer; display: flex; align-items: center;
            justify-content: space-between; gap: 8px; text-align: right; width: 100%;
        }
        .sub-tile:last-child { border-bottom: none; }
        .sub-tile:hover { background: rgba(255,255,255,.72); border-radius: 8px; }
        .sub-name { font-size: 0.81rem; font-weight: 600; color: var(--ink); }
        .sub-phone { font-size: 0.71rem; color: var(--muted); direction: ltr; display: block; text-align: right; }
        .sub-bal { font-size: 0.96rem; font-weight: 800; color: var(--ink); white-space: nowrap; }

        /* ── Quick Entry ── */
        .entry-layout { display: grid; grid-template-columns: 1.6fr 0.88fr; gap: 15px; align-items: start; }
        .entry-card { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); padding: 18px; box-shadow: var(--shadow); }
        .step-block { margin-bottom: 16px; animation: fadeUp .14s ease; }
        .step-block:last-child { margin-bottom: 0; }
        .step-label { font-size: 0.79rem; font-weight: 700; color: var(--muted); margin-bottom: 7px; display: flex; align-items: center; gap: 7px; }
        .step-num { width: 21px; height: 21px; border-radius: 999px; background: var(--accent); color: #fff; font-size: 0.7rem; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; }

        .tiles-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
        .tiles-grid.cols-4 { grid-template-columns: repeat(4, 1fr); }
        .tiles-grid.cols-2 { grid-template-columns: repeat(2, 1fr); }
        .tile {
            border: 2px solid var(--line); background: var(--card); border-radius: var(--r-lg);
            padding: 12px 10px; cursor: pointer; transition: transform .14s ease, box-shadow .14s ease, opacity .16s ease, filter .16s ease;
            text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 3px; user-select: none;
        }
        .tile:hover { transform: translateY(-2px); }
        .tiles-grid:has(.tile.active) .tile:not(.active),
        .tiles-grid.has-pick .tile:not(.active) {
            opacity: 0.22; filter: grayscale(0.75) saturate(0.4); transform: scale(0.97);
        }
        .tiles-grid:has(.tile.active) .tile:not(.active):hover,
        .tiles-grid.has-pick .tile:not(.active):hover {
            opacity: 0.68; filter: grayscale(0.2);
        }
        .tile.is-compact { padding: 9px 11px; border-radius: var(--r-md); align-items: flex-start; text-align: right; }
        .tile-title { font-size: 0.83rem; font-weight: 700; color: var(--ink); line-height: 1.25; }
        .tile-sub { font-size: 0.7rem; color: var(--muted); font-weight: 600; }
        .tile-tag { font-size: 0.63rem; padding: 1px 6px; border-radius: 999px; background: var(--soft); color: var(--muted); font-weight: 700; }

        #step1Tiles .tile { border-color: transparent; padding: 14px 8px; }
        #step1Tiles [data-cat="comp"]  { background: var(--blue-bg);  --c: var(--blue); }
        #step1Tiles [data-cat="shop"]  { background: var(--teal-bg);  --c: var(--teal); }
        #step1Tiles [data-cat="vf"]    { background: var(--vf-bg);    --c: var(--vf); }
        #step1Tiles [data-cat="insta"] { background: var(--insta-bg); --c: var(--insta); }
        #step1Tiles [data-cat="rep"]   { background: var(--rep-bg);   --c: var(--rep); }
        #step1Tiles [data-cat="cash"]  { background: var(--green-bg); --c: var(--green); }
        #step1Tiles .chip { background: var(--c); color: #fff; }
        .tile.t-blue { --c: var(--blue); } .tile.t-teal { --c: var(--teal); } .tile.t-vf { --c: var(--vf); }
        .tile.t-insta { --c: var(--insta); } .tile.t-rep { --c: var(--rep); } .tile.t-green { --c: var(--green); } .tile.t-red { --c: var(--red); }

        #step2Tiles .tile, #step3Tiles .tile, #step3bTiles .tile, .pick-tiles .tile { border: 1.8px solid var(--c, var(--accent)); }
        .tiles-grid .tile.active, #step1Tiles .tile.active {
            background: var(--c, var(--accent)) !important; border-color: var(--c, var(--accent)) !important;
            box-shadow: var(--shadow-strong); transform: scale(1.02); opacity: 1; filter: none;
        }
        .tiles-grid .tile.active :is(.tile-title, .tile-sub) { color: #fff !important; }
        .tiles-grid .tile.active .tile-tag { background: rgba(255,255,255,.24); color: #fff; }
        #step1Tiles .tile.active .chip { background: rgba(255,255,255,.24); }

        .amount-panel { background: var(--bg); border: 1px solid var(--line); border-radius: var(--r-lg); padding: 14px; }
        .inputs-row { display: grid; grid-template-columns: 1fr 1fr; gap: 11px; margin-bottom: 10px; }
        .big-input-wrap label { display: block; font-size: 0.75rem; font-weight: 700; color: var(--muted); margin-bottom: 3px; }
        .big-input {
            width: 100%; border: 1.5px solid var(--line-2); background: var(--card); border-radius: var(--r-md);
            padding: 9px 12px; font-size: 1.25rem; font-weight: 700; color: var(--ink); font-variant-numeric: tabular-nums;
        }
        .big-input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(40,114,113,.15); }
        .small-input, .select-input {
            width: 100%; border: 1.2px solid var(--line-2); background: var(--card); border-radius: var(--r-sm);
            padding: 7px 10px; font-size: 0.82rem; font-weight: 600; color: var(--ink);
        }
        .small-input:focus, .select-input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(40,114,113,.12); }

        .quick-chips { display: flex; gap: 4px; flex-wrap: wrap; margin-top: 5px; }
        .q-chip { border: 1px solid var(--line-2); background: var(--card); color: var(--muted); padding: 2px 7px; border-radius: 7px; font-size: 0.7rem; font-weight: 700; cursor: pointer; }
        .q-chip:hover { border-color: var(--accent); color: var(--accent); }
        .q-chip.is-dec { background: var(--teal-bg); color: var(--accent-dark); border-color: #b7dcd7; }

        .switch-row { display: grid; grid-template-columns: 1fr 1fr; gap: 7px; margin-bottom: 9px; }
        .sw-btn { border: 1.5px solid var(--line-2); background: var(--card); color: var(--muted); padding: 6px 9px; border-radius: var(--r-md); font-size: 0.77rem; font-weight: 700; cursor: pointer; }
        .sw-btn.is-on-green { border-color: var(--green); background: var(--green-bg); color: var(--green); }
        .sw-btn.is-on-blue  { border-color: var(--blue);  background: var(--blue-bg);  color: var(--blue); }
        .sw-btn.is-on-rep   { border-color: var(--rep);   background: var(--rep-bg);   color: var(--rep); }

        .credit-fields {
            display: grid; grid-template-columns: 1.3fr 1fr; gap: 8px; padding: 9px;
            border-radius: var(--r-md); background: var(--rep-bg); border: 1px solid #e6d0a3; margin-bottom: 9px;
        }
        .gain-box { text-align: center; font-weight: 800; font-size: 0.96rem; padding: 7px 10px; margin-bottom: 9px; border-radius: 10px; background: var(--soft); color: var(--muted); }
        .gain-box.good { background: var(--green-bg); color: var(--green); }
        .gain-box.bad  { background: var(--red-bg); color: var(--red); }

        .impact-strip {
            display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
            padding: 8px 10px; background: var(--card); border: 1px dashed var(--line-2);
            border-radius: var(--r-md); margin-bottom: 9px; font-size: 0.77rem; font-weight: 600;
        }
        .impact-strip.is-blocked { background: var(--red-bg); border-color: var(--red); color: var(--red); border-style: solid; }

        .submit-btn {
            width: 100%; border: none; background: linear-gradient(100deg, #1f5c5b, #3a9187); color: #fff;
            padding: 11px 16px; border-radius: var(--r-md); font-size: 0.92rem; font-weight: 800;
            cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 7px;
        }
        .submit-btn:hover { opacity: .94; }
        .submit-btn:disabled { opacity: .45; cursor: not-allowed; }
        .submit-btn.is-sm { width: auto; padding: 7px 13px; font-size: 0.78rem; }
        .submit-btn.is-danger { background: linear-gradient(100deg, #9c3d32, #b85445); }

        .rail-card { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); padding: 13px 15px; box-shadow: var(--shadow); margin-bottom: 11px; }
        .rail-row { display: flex; align-items: center; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid var(--soft); font-size: 0.79rem; gap: 8px; }
        .rail-row:last-child { border-bottom: none; padding-bottom: 0; }
        .rail-row strong { font-variant-numeric: tabular-nums; white-space: nowrap; }

        .table-card { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); box-shadow: var(--shadow); overflow: hidden; }
        .panel { padding: 15px; margin-bottom: 13px; }
        .panel h3 { font-size: 0.91rem; color: var(--accent); margin-bottom: 9px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .panel small, .empty { color: var(--muted); font-weight: 500; font-size: 0.78rem; }
        .filter-row { padding: 11px 13px; border-bottom: 1px solid var(--line); display: flex; gap: 7px; flex-wrap: wrap; align-items: center; }
        .filter-pills { display: flex; gap: 4px; flex-wrap: wrap; align-items: center; }
        .f-pill { border: 1px solid var(--line-2); background: var(--card); color: var(--muted); padding: 4px 10px; border-radius: 999px; font-size: 0.74rem; font-weight: 700; cursor: pointer; }
        .f-pill.active { background: var(--accent); border-color: var(--accent); color: #fff; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
        th { text-align: right; padding: 9px 11px; font-size: 0.72rem; font-weight: 700; color: var(--accent); background: var(--soft); border-bottom: 1px solid var(--line); white-space: nowrap; }
        td { padding: 9px 11px; border-bottom: 1px solid var(--soft); vertical-align: middle; font-variant-numeric: tabular-nums; }
        tbody tr:hover { background: var(--soft); }
        tbody tr.is-voided { opacity: .52; text-decoration: line-through; background: #fbf4f3; }
        tfoot td { padding: 10px 11px; background: var(--soft); border-top: 1.5px solid var(--line-2); font-weight: 800; }

        .badge { display: inline-flex; align-items: center; gap: 3px; padding: 2px 8px; border-radius: 999px; font-size: 0.69rem; font-weight: 600; white-space: nowrap; }
        .b-blue { background: var(--blue-bg); color: var(--blue); } .b-teal { background: var(--teal-bg); color: var(--teal); }
        .b-vf { background: var(--vf-bg); color: var(--vf); } .b-insta { background: var(--insta-bg); color: var(--insta); }
        .b-rep { background: var(--rep-bg); color: var(--rep); } .b-green { background: var(--green-bg); color: var(--green); }
        .b-red { background: var(--red-bg); color: var(--red); } .b-gray { background: var(--soft); color: var(--muted); }

        .act-btn { border: 1px solid var(--accent); background: var(--teal-bg); color: var(--accent-dark); padding: 3px 9px; border-radius: 7px; font-size: 0.72rem; font-weight: 700; cursor: pointer; white-space: nowrap; }
        .act-btn:hover { background: var(--accent); color: #fff; }
        .act-btn.is-rep { border-color: var(--rep); background: var(--rep-bg); color: var(--rep); }
        .act-btn.is-rep:hover { background: var(--rep); color: #fff; }
        .act-btn.is-green { border-color: #218353; background: #e6f6ed; color: #16653e; }
        .act-btn.is-green:hover { background: #1e7e4f; color: #fff; }
        .act-btn.is-red { border-color: #c84437; background: #fde9e7; color: #a82d22; }
        .act-btn.is-red:hover { background: #c0392b; color: #fff; }
        .nav-right-btn.is-green { background: #e6f6ed; border-color: #84cba6; color: #15623c; font-weight: 800; }
        .nav-right-btn.is-green:hover { background: #1f7d4e; border-color: #1f7d4e; color: #fff; }
        .nav-right-btn.is-red { background: #fde9e7; border-color: #eea9a2; color: #a62b20; font-weight: 800; }
        .nav-right-btn.is-red:hover { background: #c0392b; border-color: #c0392b; color: #fff; }
        .hero-box.tint.is-debts-our { --tone: #1f7a4d; --tone2: #155c39; }
        .hero-box.tint.is-debts-owe { --tone: #c63b2f; --tone2: #9b261c; }
        .table-card.debts-card-our { border: 1.5px solid #96d1b2; border-right: 4px solid #1e7e4f; background: #fafdfb; }
        .table-card.debts-card-our .debts-card-head { padding: 11px 14px; border-bottom: 1px solid #bfe4d0; background: linear-gradient(135deg, #dcf3e6, #eef9f2); color: #14633c; display: flex; align-items: center; justify-content: space-between; }
        .table-card.debts-card-our thead th { background: #f1faf5; color: #175c3a; border-bottom-color: #cde9d9; }
        .table-card.debts-card-our tbody tr:hover td { background: #eff9f3; }
        .table-card.debts-card-owe { border: 1.5px solid #f0aba4; border-right: 4px solid #c0392b; background: #fffbfa; }
        .table-card.debts-card-owe .debts-card-head { padding: 11px 14px; border-bottom: 1px solid #f3c4c0; background: linear-gradient(135deg, #fde4e1, #fff1ef); color: #9c271d; display: flex; align-items: center; justify-content: space-between; }
        .table-card.debts-card-owe thead th { background: #fff4f3; color: #8c241b; border-bottom-color: #f4d0cc; }
        .table-card.debts-card-owe tbody tr:hover td { background: #fff2f0; }
        .del-btn { border: none; background: transparent; color: var(--subtle); cursor: pointer; padding: 3px 7px; border-radius: 6px; font-size: 0.73rem; font-weight: 700; }
        .del-btn:hover { background: var(--red-bg); color: var(--red); }

        /* Journal Entry Card */
        .je-card { border: 1px solid var(--line); border-radius: 12px; margin-bottom: 10px; overflow: hidden; background: #fff; }
        .je-card.is-voided { opacity: .6; border-color: #e5b8b2; }
        .je-head {
            padding: 9px 14px; background: var(--soft); border-bottom: 1px solid var(--line);
            display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: 0.79rem;
        }

        /* Charts */
        .best-banner { display: flex; gap: 12px; align-items: center; padding: 12px 16px; margin-bottom: 13px; border-radius: 14px; background: var(--rep-bg); color: var(--rep); border: 1px solid #ead8b1; }
        .chart { display: flex; align-items: flex-end; gap: 4px; height: 165px; }
        .col { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; font-size: 0.66rem; color: var(--muted); }
        .pair { display: flex; align-items: flex-end; justify-content: center; gap: 2px; width: 100%; }
        .pair i { flex: 1; max-width: 16px; border-radius: 4px 4px 0 0; }
        .pair i.now { background: #287271; } .pair i.old { background: #e0a84e; }
        .legend { display: flex; gap: 14px; font-size: 0.77rem; margin-bottom: 8px; }
        .legend i, .donut-wrap li i { display: inline-block; width: 11px; height: 11px; border-radius: 3px; margin-left: 5px; }
        .bar-row { margin-bottom: 9px; }
        .bar-head { display: flex; justify-content: space-between; font-size: 0.79rem; margin-bottom: 2px; }
        .bar-track { height: 9px; background: var(--soft); border-radius: 99px; overflow: hidden; }
        .bar-track i { display: block; height: 100%; border-radius: 99px; }
        .donut-wrap { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; justify-content: center; }
        .donut { width: 150px; height: 150px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .donut > div { width: 96px; height: 96px; border-radius: 50%; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
        .donut strong { font-size: 0.98rem; }
        .donut-wrap ul { list-style: none; font-size: 0.8rem; min-width: 160px; }
        .donut-wrap li { margin-bottom: 3px; }
        .donut-wrap li b { float: left; margin-right: 10px; }

        .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 9px; }
        .form-grid.cols-4 { grid-template-columns: repeat(4, 1fr); }
        .form-grid.cols-2 { grid-template-columns: 1fr 1fr; }
        .fg label { display: block; font-size: 0.73rem; font-weight: 700; color: var(--muted); margin-bottom: 2px; }

        .modal-bg { position: fixed; inset: 0; z-index: 150; background: rgba(20,32,34,.52); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; padding: 20px; }
        .modal-bg.open { display: flex; }
        .modal-card { background: var(--card); border-radius: 16px; width: 100%; max-width: 520px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 44px rgba(0,0,0,.22); }
        .modal-head { padding: 14px 22px; background: linear-gradient(100deg, #1f5c5b, #287271); color: #fff; display: flex; align-items: center; justify-content: space-between; font-weight: 800; font-size: 0.92rem; }
        .modal-body { padding: 18px 22px; }
        .modal-foot { padding: 12px 22px; background: var(--soft); display: flex; justify-content: flex-end; gap: 7px; }

        .toast-box {
            position: fixed; bottom: 22px; left: 50%; transform: translateX(-50%) translateY(20px);
            background: #1f3332; color: #fff; padding: 11px 20px; border-radius: 999px;
            font-size: 0.83rem; font-weight: 700; box-shadow: 0 10px 26px rgba(0,0,0,.25);
            opacity: 0; pointer-events: none; transition: all 0.2s ease; z-index: 220; white-space: nowrap;
        }
        .toast-box.show { opacity: 1; transform: translateX(-50%) translateY(0); }
        .toast-box.is-ok  { background: linear-gradient(100deg, #166534, #1e7e4f); }
        .toast-box.is-err { background: var(--red); }

        .mobile-nav { display: none; position: fixed; bottom: 0; left: 0; right: 0; background: var(--card); border-top: 1px solid var(--line); padding: 4px 2px; z-index: 90; justify-content: space-around; }
        .m-btn { flex: 1; border: none; background: transparent; color: var(--muted); font-size: 0.62rem; font-weight: 700; display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 5px 1px; border-radius: 9px; cursor: pointer; }
        .m-btn.active { color: var(--accent); background: var(--teal-bg); }

        @media (max-width: 1120px) {
            .hero-strip.cols-5 { grid-template-columns: repeat(2, 1fr); }
            .hero-strip.cols-5 .hero-box.is-split { grid-column: span 2; }
        }
        @media (max-width: 980px) {
            .hero-strip, .hero-strip.cols-5 { grid-template-columns: repeat(2, 1fr); }
            .hero-strip.cols-5 .hero-box.is-split { grid-column: span 2; }
            .groups-grid, .entry-layout { grid-template-columns: 1fr; }
            .form-grid, .form-grid.cols-4 { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 760px) {
            .nav-tabs { display: none; }
            .mobile-nav { display: flex; }
            .page { padding: 14px 16px 82px; }
            .hero-strip, .hero-strip.cols-2, .hero-strip.cols-3, .hero-strip.cols-5 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
            .hero-strip.cols-5 .hero-box.is-split { grid-column: span 2; }
            .hero-val { font-size: 1.12rem; }
            .tiles-grid, .tiles-grid.cols-4 { grid-template-columns: repeat(2, 1fr); }
            .inputs-row, .credit-fields, .form-grid, .form-grid.cols-2, .form-grid.cols-4 { grid-template-columns: 1fr; }
            .fab { bottom: 68px; left: 12px; font-size: 0.82rem; padding: 8px 14px; }
            .toast-box { bottom: 68px; max-width: 92vw; white-space: normal; text-align: center; }
            th, td { white-space: nowrap; }
        }
        .audit-box { background: #fdf6e7; border: 1px solid #ecd49f; border-radius: 9px; padding: 9px 11px; margin-bottom: 11px; font-size: 0.77rem; color: #6e4e10; }
        .audit-box ul { margin: 5px 0 0; padding-right: 17px; }
        .audit-box li { margin-bottom: 3px; line-height: 1.45; }
        .edit-tag { display: inline-block; margin-top: 4px; padding: 2px 7px; border-radius: 7px; font-size: 0.68rem; font-weight: 700; line-height: 1.4; background: #fdf3dc; color: #8a5a00; border: 1px solid #eed295; text-decoration: none; }
        .edit-tag.is-void { background: var(--red-bg); color: var(--red); border-color: #f3c4c0; }
        #v-log th, #v-log td { padding: 8px 8px; font-size: 0.76rem; }
        #v-log .desc-col { min-width: 175px; }
        .act-group { display: inline-flex; gap: 4px; align-items: center; flex-wrap: nowrap; }
        #printStatementArea { display: none; }
        .stmt-doc { font-family: 'Cairo', 'Tahoma', sans-serif; color: #162421; direction: rtl; background: #fff; padding: 4mm 8mm; }
        .stmt-head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2.5px solid #162421; padding-bottom: 12px; margin-bottom: 14px; }
        .stmt-shop { font-size: 1.35rem; font-weight: 800; color: #0f3f3a; line-height: 1.2; }
        .stmt-sub { font-size: 0.78rem; color: #546662; margin-top: 3px; }
        .stmt-badge { border: 2px solid #0f3f3a; border-radius: 9px; padding: 6px 14px; text-align: center; background: #f2f8f7; }
        .stmt-badge strong { display: block; font-size: 1.05rem; color: #0f3f3a; }
        .stmt-badge small { font-size: 0.7rem; color: #546662; }
        .stmt-info { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 16px; border: 1px solid #cdd8d4; border-radius: 8px; padding: 10px 14px; margin-bottom: 12px; font-size: 0.82rem; background: #fafcfb; }
        .stmt-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 14px; }
        .stmt-kpi { border: 1px solid #cdd8d4; border-radius: 8px; padding: 8px 10px; text-align: center; }
        .stmt-kpi span { display: block; font-size: 0.7rem; color: #546662; margin-bottom: 2px; }
        .stmt-kpi strong { font-size: 1rem; font-weight: 800; }
        .stmt-kpi.is-bal { border: 2px solid #0f3f3a; background: #f2f8f7; }
        .stmt-tbl { width: 100%; border-collapse: collapse; font-size: 0.77rem; margin-bottom: 14px; page-break-inside: auto; }
        .stmt-tbl thead { display: table-header-group; }
        .stmt-tbl tr { page-break-inside: avoid; }
        .stmt-sec { margin-top: 12px; page-break-inside: avoid; }
        .stmt-sec-title { font-size: 0.85rem; font-weight: 800; color: #0f3f3a; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 1.5px solid #d5dfdc; }
        .stmt-tbl th { background: #0f3f3a; color: #fff; padding: 7px 8px; text-align: right; border: 1px solid #0f3f3a; font-weight: 700; }
        .stmt-tbl td { padding: 6px 8px; border: 1px solid #d5dfdc; vertical-align: top; }
        .stmt-tbl tbody tr:nth-child(even) { background: #f9fbfa; }
        .stmt-tbl tfoot td { background: #eef3f1; font-weight: 800; border-top: 2px solid #162421; }
        .stmt-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 22px; padding-top: 12px; border-top: 1px dashed #b9c8c3; font-size: 0.78rem; color: #546662; }
        .stmt-sign div { text-align: center; }
        .stmt-sign b { display: block; margin-bottom: 26px; color: #162421; }
        /* ═══ 4-PILLAR SIMPLIFIED ANALYTICS HUB ═══ */
        .an-wrap { margin-bottom: 16px; }
        .an-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 11px; }
        .an-head-title { display: flex; flex-direction: column; gap: 1px; }
        .an-head-title strong { font-size: 0.98rem; font-weight: 900; color: var(--accent-dark); }
        .an-head-title small { font-size: 0.74rem; color: var(--muted); font-weight: 600; }
        .an-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 13px; }
        .an-grid.is-single { grid-template-columns: 1fr; }
        .an-card { background: var(--card); border: 1px solid var(--line); border-radius: var(--r-xl); box-shadow: var(--shadow); overflow: hidden; display: flex; flex-direction: column; border-top: 4px solid var(--an-tone, var(--accent)); transition: transform .22s cubic-bezier(.34,1.56,.64,1), box-shadow .22s ease; }
        .an-card:hover { transform: translateY(-2.5px); box-shadow: 0 12px 26px rgba(15, 76, 70, .11); }
        .an-card.t-desc { --an-tone: #0f766e; --an-soft: #eef8f6; }
        .an-card.t-diag { --an-tone: #1d5f8a; --an-soft: #eef5fa; }
        .an-card.t-pred { --an-tone: #5b469b; --an-soft: #f4f1fb; }
        .an-card.t-pres { --an-tone: #b47412; --an-soft: #fdf7ea; }
        .an-card-head { padding: 12px 16px; background: var(--an-soft); border-bottom: 1px solid var(--line); display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
        .an-step { display: inline-flex; align-items: center; gap: 7px; }
        .an-num { width: 25px; height: 25px; border-radius: 8px; background: var(--an-tone); color: #fff; font-size: 0.78rem; font-weight: 900; display: grid; place-items: center; flex-shrink: 0; }
        .an-q { font-size: 0.94rem; font-weight: 900; color: var(--ink); line-height: 1.2; }
        .an-en { display: block; font-size: 0.69rem; font-weight: 700; color: var(--an-tone); margin-top: 1px; }
        .an-card-body { padding: 13px 16px 15px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
        .an-lead { font-size: 0.82rem; font-weight: 700; color: var(--ink); line-height: 1.65; background: var(--soft); border-right: 3px solid var(--an-tone); padding: 9px 12px; border-radius: 9px; }
        .an-stats { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; }
        .an-grid.is-single .an-stats { grid-template-columns: repeat(4, 1fr); }
        .an-stat { background: var(--soft); border: 1px solid var(--line); border-radius: 10px; padding: 9px 11px; cursor: pointer; }
        .an-stat small { display: block; font-size: 0.7rem; color: var(--muted); font-weight: 700; }
        .an-stat strong { display: block; font-size: 1rem; font-weight: 900; color: var(--ink); margin-top: 2px; font-variant-numeric: tabular-nums; }
        .an-stat span.sub { display: block; font-size: 0.68rem; color: var(--muted); margin-top: 1px; }
        .an-mix-bar { height: 10px; border-radius: 999px; background: #e6ecea; overflow: hidden; display: flex; }
        .an-mix-bar i { display: block; height: 100%; transition: width .45s ease; }
        .an-mix-leg { display: flex; flex-wrap: wrap; gap: 10px; font-size: 0.72rem; font-weight: 700; color: var(--muted); margin-top: 5px; }
        .an-mix-leg b { color: var(--ink); }
        .an-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-left: 4px; vertical-align: middle; }
        .an-reason { display: flex; align-items: flex-start; gap: 9px; padding: 8px 11px; border-radius: 10px; border: 1px solid var(--line); background: #fff; font-size: 0.78rem; line-height: 1.55; }
        .an-reason.is-good { background: #f3fbf7; border-color: #c5e8d6; }
        .an-reason.is-warn { background: #fff9ee; border-color: #efd49f; }
        .an-reason.is-info { background: #f5f8fb; border-color: #d2e0ec; }
        .an-rdot { width: 9px; height: 9px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; background: #1d5f8a; }
        .an-reason.is-good .an-rdot { background: #16935f; }
        .an-reason.is-warn .an-rdot { background: #cf8514; }
        .an-reason b { display: block; font-size: 0.8rem; color: var(--ink); margin-bottom: 1px; }
        .an-proj-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
        .an-proj { background: #f7f4fc; border: 1px solid #dfd7f3; border-radius: 10px; padding: 9px 11px; text-align: center; cursor: pointer; }
        .an-proj small { display: block; font-size: 0.69rem; color: #52457a; font-weight: 700; }
        .an-proj .an-proj-v { display: block; font-size: 1.02rem; font-weight: 900; color: #3d2c73; margin-top: 2px; font-variant-numeric: tabular-nums; }
        .an-proj span.rng { display: block; font-size: 0.66rem; color: var(--muted); margin-top: 2px; }
        .an-rail { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; background: var(--soft); border: 1px solid var(--line); border-radius: 10px; padding: 8px 10px; text-align: center; }
        .an-rail div small { display: block; font-size: 0.66rem; color: var(--muted); font-weight: 700; }
        .an-rail div b { font-size: 0.78rem; font-weight: 900; color: var(--accent-dark); font-variant-numeric: tabular-nums; }
        .an-rw-item { display: flex; flex-direction: column; gap: 3px; padding: 6px 0; border-bottom: 1px dashed var(--line); font-size: 0.75rem; }
        .an-rw-item:last-child { border-bottom: 0; }
        .an-rw-top { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
        .an-rw-bar { height: 6px; border-radius: 999px; background: #e8eceb; overflow: hidden; }
        .an-rw-bar i { display: block; height: 100%; border-radius: 999px; }
        .an-act { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; padding: 10px 12px; border-radius: 11px; border: 1px solid var(--line); border-right: 4px solid var(--act-c, #b47412); background: #fff; }
        .an-act.p-high { --act-c: #c84343; background: #fff7f7; border-color: #f2cccc; }
        .an-act.p-medium { --act-c: #c78114; background: #fffaf0; border-color: #f0dab0; }
        .an-act.p-opportunity { --act-c: #0f766e; background: #f2faf8; border-color: #c2e5de; }
        .an-act.p-good { --act-c: #16935f; background: #f2fbf6; border-color: #c2e8d4; }
        .an-act-tag { display: inline-block; font-size: 0.66rem; font-weight: 800; color: #fff; background: var(--act-c); padding: 1px 7px; border-radius: 999px; margin-bottom: 3px; }
        .an-act b { display: block; font-size: 0.82rem; color: var(--ink); }
        .an-act p { font-size: 0.74rem; color: var(--muted); line-height: 1.52; margin-top: 2px; }
        @media (max-width: 1020px) { .an-grid { grid-template-columns: 1fr; } .an-grid.is-single .an-stats { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .an-proj-row, .an-rail { grid-template-columns: 1fr 1fr; } }

        /* ═══ SLIDING FULL-SCREEN ANALYTICS CURTAIN DRAWER (REPORTS TAB) ═══ */
        @media (min-width: 681px) {
            body.is-auth[data-role="owner"][data-view="reports"] .page { padding-right: 60px; }
        }
        .an-drawer-shell {
            position: fixed; inset: 0; z-index: 112;
            overflow: hidden;
            pointer-events: none; visibility: hidden;
            transition: visibility 0s linear .70s;
        }
        body.is-auth[data-role="owner"][data-view="reports"] .an-drawer-shell {
            visibility: visible;
            transition: visibility 0s linear 0s;
        }
        .an-backdrop {
            position: absolute; inset: 0;
            background: rgba(11, 34, 32, .48);
            opacity: 0; pointer-events: none;
            will-change: opacity;
            overscroll-behavior: contain; touch-action: none;
            transition: opacity .52s cubic-bezier(.32, .72, 0, 1);
        }
        .an-drawer-shell.is-open .an-backdrop {
            opacity: 1; pointer-events: auto;
            transition: opacity .48s cubic-bezier(.22, 1, .36, 1);
        }
        /* Leading / trailing silk curtain veil (pure GPU transform) */
        .an-curtain-veil {
            position: absolute; inset: 0;
            background: linear-gradient(180deg, #0d4f49 0%, #164869 56%, #2f316b 100%);
            transform: translate3d(100%, 0, 0);
            pointer-events: none;
            will-change: transform;
            transition: transform .64s cubic-bezier(.32, .72, 0, 1);
        }
        .an-curtain-veil::after {
            content: ''; position: absolute; top: 0; bottom: 0; right: 100%; width: 56px;
            background: linear-gradient(to left, rgba(9, 32, 30, .34), transparent);
            pointer-events: none;
        }
        body.is-auth[data-role="owner"][data-view="reports"] .an-drawer-shell.is-open .an-curtain-veil {
            transform: translate3d(0, 0, 0);
            transition: transform .52s cubic-bezier(.22, 1, .36, 1);
        }
        .an-drawer {
            --an-rail-w: 46px;
            position: absolute; top: 0; bottom: 0; right: 0;
            width: 100%;
            display: flex; flex-direction: row;
            transform: translate3d(100%, 0, 0);
            transition: transform .54s cubic-bezier(.32, .72, 0, 1);
            will-change: transform;
            pointer-events: none;
        }
        body.is-auth[data-role="owner"][data-view="reports"] .an-drawer {
            transform: translate3d(calc(100% - var(--an-rail-w)), 0, 0);
        }
        body.is-auth[data-role="owner"][data-view="reports"] .an-drawer-shell.is-open .an-drawer {
            transform: translate3d(0, 0, 0);
            transition: transform .68s cubic-bezier(.22, 1, .36, 1);
        }
        .an-drawer-panel {
            flex: 1; min-width: 0; height: 100%;
            position: relative;
            display: flex; flex-direction: column; overflow: hidden;
            contain: layout paint style;
            background:
                radial-gradient(circle at 8% 10%, rgba(40, 114, 113, .085), transparent 36%),
                radial-gradient(circle at 92% 88%, rgba(60, 58, 130, .075), transparent 40%),
                linear-gradient(135deg, #f5f2ec 0%, #eaf2ef 52%, #f5efe4 100%);
            opacity: 0; pointer-events: none;
            transition: opacity 0s linear .58s;
        }
        .an-drawer-panel::before {
            content: ''; position: absolute; top: 0; bottom: 0; left: 0; width: 28px;
            background: linear-gradient(to right, rgba(11, 44, 41, .16), transparent);
            pointer-events: none; z-index: 4;
        }
        .an-drawer-shell.is-open .an-drawer-panel {
            opacity: 1; pointer-events: auto;
            transition: opacity 0s linear 0s;
        }
        .an-drawer-bar {
            flex-shrink: 0;
            background: #fbfbf9;
            border-bottom: 1px solid var(--line);
            box-shadow: 0 3px 14px rgba(17, 26, 36, .05);
            padding: 13px 26px;
            position: relative; z-index: 2;
        }
        .an-drawer-bar-inner {
            max-width: 1460px; margin: 0 auto;
            display: flex; flex-direction: column; gap: 10px;
            opacity: 0; transform: translate3d(34px, 0, 0);
            will-change: transform, opacity;
            transition: transform .22s ease, opacity .18s ease;
        }
        .an-drawer-shell.is-open .an-drawer-bar-inner {
            opacity: 1; transform: translate3d(0, 0, 0);
            transition: transform .52s cubic-bezier(.22, 1, .36, 1) .14s, opacity .38s ease .14s;
        }
        .an-drawer-top {
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        }
        .an-drawer-brand {
            display: flex; align-items: center; gap: 11px; min-width: 0;
        }
        .an-drawer-ico {
            width: 38px; height: 38px; border-radius: 11px; flex-shrink: 0;
            background: linear-gradient(130deg, #0f5f58 0%, #1c4e80 58%, #3c3a82 100%);
            color: #fff; display: grid; place-items: center;
            box-shadow: 0 6px 14px rgba(22, 74, 108, .24);
        }
        .an-drawer-ico svg { width: 19px; height: 19px; }
        .an-title-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .an-period-chip {
            display: inline-flex; align-items: center;
            font-size: 0.7rem; font-weight: 800; color: var(--accent-dark);
            background: var(--teal-bg); border: 1px solid #b9dfd9;
            padding: 2px 9px; border-radius: 999px; white-space: nowrap;
        }
        .an-period-chip:empty { display: none; }
        .an-drawer-actions {
            display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
        }
        .an-close-btn {
            border: 1.5px solid var(--line-2); background: var(--card); color: var(--ink);
            border-radius: 11px; padding: 7px 13px;
            font-family: inherit; font-size: 0.8rem; font-weight: 800; cursor: pointer;
            display: inline-flex; align-items: center; gap: 6px;
            transition: background-color .16s ease, border-color .16s ease, color .16s ease, transform .18s cubic-bezier(.34,1.56,.64,1);
        }
        .an-close-btn:hover { background: var(--teal-bg); border-color: var(--accent); color: var(--accent-dark); transform: translateY(-1.5px); }
        .an-close-btn svg { width: 15px; height: 15px; }
        .an-drawer-scroll {
            flex: 1; min-height: 0; overflow-y: auto;
            overscroll-behavior: contain;
            padding: 18px 26px 90px;
            -webkit-overflow-scrolling: touch;
        }
        .an-drawer-inner {
            max-width: 1460px; margin: 0 auto;
        }
        /* Pure-GPU staggered card glide inside the curtain (zero reflow, interruptible) */
        .an-drawer-shell #rAiTopBanner {
            opacity: 0; transform: translate3d(28px, 0, 0);
            transition: transform .2s ease, opacity .16s ease;
        }
        .an-drawer-shell.is-open #rAiTopBanner {
            opacity: 1; transform: translate3d(0, 0, 0);
            transition: transform .48s cubic-bezier(.22, 1, .36, 1) .16s, opacity .36s ease .16s;
        }
        .an-drawer-shell #rAnalyticsHub .an-card {
            opacity: 0; transform: translate3d(42px, 0, 0) scale(.985);
            will-change: transform, opacity;
            transition: transform .22s ease, opacity .18s ease;
        }
        .an-drawer-shell.is-open #rAnalyticsHub .an-card {
            opacity: 1; transform: translate3d(0, 0, 0) scale(1);
            transition: transform .56s cubic-bezier(.22, 1, .36, 1), opacity .42s ease, box-shadow .22s ease;
        }
        .an-drawer-shell.is-open #rAnalyticsHub .an-card:nth-child(1) { transition-delay: .17s, .17s, 0s; }
        .an-drawer-shell.is-open #rAnalyticsHub .an-card:nth-child(2) { transition-delay: .23s, .23s, 0s; }
        .an-drawer-shell.is-open #rAnalyticsHub .an-card:nth-child(3) { transition-delay: .29s, .29s, 0s; }
        .an-drawer-shell.is-open #rAnalyticsHub .an-card:nth-child(4) { transition-delay: .35s, .35s, 0s; }
        .an-drawer-shell.is-open #rAnalyticsHub .an-card:hover {
            transform: translate3d(0, -2.5px, 0) scale(1);
            transition-delay: 0s;
            transition-duration: .2s;
        }
        .an-edge-rail {
            width: var(--an-rail-w); flex-shrink: 0; height: 100%;
            position: relative; pointer-events: none;
        }
        .an-drawer-shell.is-open .an-edge-rail {
            pointer-events: auto; cursor: pointer;
        }
        /* Full-height vertical curtain rod — unfolds cleanly via GPU scaleY */
        .an-edge-spine {
            position: absolute; inset: 0;
            background: linear-gradient(180deg, #0f5f58 0%, #1c4e80 56%, #3c3a82 100%);
            border-right: 1px solid rgba(255, 255, 255, .22);
            transform-origin: center center;
            transform: scaleY(.26);
            opacity: 0; pointer-events: none;
            will-change: transform, opacity;
            transition: transform .48s cubic-bezier(.32, .72, 0, 1), opacity .22s ease .18s, filter .18s ease;
        }
        .an-edge-spine::before {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(90deg, rgba(255,255,255,.12), transparent 55%, rgba(0,0,0,.12));
        }
        .an-drawer-shell.is-open .an-edge-spine {
            transform: scaleY(1);
            opacity: 1;
            transition: transform .62s cubic-bezier(.22, 1, .36, 1) .04s, opacity .18s ease 0s, filter .18s ease;
        }
        .an-drawer-shell.is-open .an-edge-rail:hover .an-edge-spine {
            filter: brightness(1.1);
        }
        /* Fixed-geometry handle tab (never animates width/height -> zero layout jitter) */
        .an-drawer .an-edge-tab {
            position: absolute; right: 0; top: 50%;
            width: calc(var(--an-rail-w) + 6px);
            height: 196px;
            transform: translate3d(6px, -50%, 0);
            border: none;
            border-radius: 18px 0 0 18px;
            background: transparent;
            color: #fff; cursor: pointer; pointer-events: auto;
            display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 11px;
            padding: 16px 6px 16px 0;
            will-change: transform;
            transition: transform .26s cubic-bezier(.22, 1, .36, 1);
        }
        .an-drawer .an-edge-tab::before {
            content: ''; position: absolute; inset: 0; pointer-events: none;
            border-radius: 18px 0 0 18px;
            border-left: 1.5px solid rgba(255, 255, 255, .28);
            border-top: 1.5px solid rgba(255, 255, 255, .22);
            border-bottom: 1.5px solid rgba(255, 255, 255, .22);
            background: linear-gradient(180deg, #0f5f58 0%, #1c4e80 56%, #3c3a82 100%);
            box-shadow: -6px 0 22px rgba(15, 76, 70, .28), 0 6px 16px rgba(17, 26, 36, .14);
            opacity: 1;
            transition: opacity .12s ease, filter .18s ease;
        }
        .an-drawer-shell:not(.is-open) .an-edge-tab:hover {
            transform: translate3d(0, -50%, 0);
        }
        .an-drawer-shell:not(.is-open) .an-edge-tab:hover::before {
            filter: brightness(1.1);
        }
        .an-drawer-shell.is-open .an-edge-tab {
            transform: translate3d(6px, -50%, 0);
        }
        .an-drawer-shell.is-open .an-edge-tab::before {
            opacity: 0;
        }
        .an-edge-dots {
            display: grid; grid-template-columns: repeat(2, 6px); gap: 3.5px;
            position: relative; z-index: 1;
            transition: transform .48s cubic-bezier(.34, 1.56, .64, 1);
        }
        .an-drawer-shell.is-open .an-edge-dots { transform: rotate(90deg); }
        .an-edge-dots i {
            display: block; width: 6px; height: 6px; border-radius: 50%;
            box-shadow: 0 0 6px rgba(255, 255, 255, .45);
        }
        .an-edge-label {
            writing-mode: vertical-rl;
            font-size: 0.94rem; font-weight: 800; letter-spacing: 0;
            line-height: 1.75; padding: 2px 4px;
            color: #fff; white-space: nowrap;
            position: relative; z-index: 1;
            text-shadow: 0 1px 4px rgba(0, 0, 0, .2);
        }
        .an-edge-arrow {
            width: 17px; height: 17px; flex-shrink: 0;
            position: relative; z-index: 1; opacity: .94;
            transition: transform .5s cubic-bezier(.22, 1, .36, 1);
            animation: anArrowHint 2.2s ease-in-out infinite;
        }
        .an-drawer-shell.is-open .an-edge-arrow {
            animation: none;
            transform: rotate(180deg);
        }
        .an-drawer-shell.is-open .an-edge-rail:hover .an-edge-arrow {
            transform: rotate(180deg) translateX(-3px);
        }
        @keyframes anArrowHint {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(-3px); }
        }
        @media (max-width: 680px) {
            .an-drawer {
                --an-rail-w: 38px;
                width: calc(100% + var(--an-rail-w));
            }
            .an-drawer .an-edge-tab {
                top: 46%;
                height: 162px;
                gap: 8px;
            }
            .an-edge-label { font-size: 0.84rem; line-height: 1.6; }
            .an-drawer-bar { padding: 11px 14px; }
            .an-drawer-scroll { padding: 14px 14px 86px; }
            .an-drawer-ico { display: none; }
        }

        /* ═══ ELDABA AI ADVISOR & CHAT UI ═══ */
        .ai-cta-btn {
            background: linear-gradient(125deg, #0f5f58, #1c4e80 58%, #3c3a82);
            color: #fff; border: none; border-radius: 11px; padding: 8px 15px;
            font-family: inherit; font-size: 0.82rem; font-weight: 800; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 7px;
            box-shadow: 0 6px 18px rgba(22, 74, 108, .24); position: relative; overflow: hidden;
            transition: transform .16s ease, filter .16s ease, box-shadow .16s ease;
        }
        .ai-cta-btn:hover:not(:disabled) { filter: brightness(1.07); transform: translateY(-1.5px); box-shadow: 0 9px 22px rgba(22, 74, 108, .28); }
        .ai-cta-btn:disabled { opacity: .68; cursor: wait; }
        .ai-cta-btn svg { width: 15px; height: 15px; flex-shrink: 0; }
        .ai-banner {
            background: linear-gradient(135deg, #0d3f3c, #183d63 62%, #312f68);
            color: #f3fbf9; border-radius: 14px; padding: 14px 18px; margin-bottom: 12px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
            box-shadow: 0 10px 26px rgba(13, 63, 60, .2);
        }
        .ai-banner strong { font-size: 1rem; font-weight: 900; display: block; color: #fff; line-height: 1.5; }
        .ai-banner small { font-size: 0.76rem; color: rgba(232, 246, 243, .85); font-weight: 600; }
        .ai-loading {
            background: linear-gradient(110deg, #eef6f5 25%, #f4f2fc 50%, #eef6f5 75%);
            background-size: 200% 100%; animation: aiPulse 1.4s ease infinite;
            border: 1px solid #cde0dc; border-radius: 14px; padding: 18px;
            text-align: center; font-size: 0.88rem; font-weight: 800; color: var(--accent-dark);
            margin-bottom: 12px;
        }
        @keyframes aiPulse { 0% { background-position: 100% 0; } 100% { background-position: -100% 0; } }
        .ai-pts { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 8px; }
        .ai-pts li { position: relative; padding: 9px 22px 9px 12px; border-radius: 10px; background: var(--soft); border: 1px solid var(--line); font-size: 0.87rem; line-height: 1.75; color: var(--ink); }
        .ai-pts li::before { content: ''; position: absolute; right: 9px; top: 18px; width: 6px; height: 6px; border-radius: 50%; background: var(--an-tone, var(--accent)); }
        /* ═══ ELDABA AI FLOATING CHATBOT ═══ */
        .ai-bot-fab {
            position: fixed; right: 20px; bottom: 20px; z-index: 120;
            display: inline-flex; align-items: center; gap: 9px;
            background: linear-gradient(130deg, #0d4f49 0%, #174c6e 62%, #31346e 100%);
            color: #fff; border: 1.5px solid rgba(255, 255, 255, .24);
            border-radius: 999px; padding: 11px 18px 11px 15px;
            font-family: inherit; font-size: 0.9rem; font-weight: 900; letter-spacing: .2px;
            cursor: pointer; overflow: visible;
            box-shadow: 0 12px 30px rgba(13, 75, 70, .34), 0 2px 8px rgba(0, 0, 0, .14);
            transition: transform .2s cubic-bezier(.22,1,.36,1), box-shadow .2s ease, filter .18s ease;
        }
        .ai-bot-fab:hover { transform: translateY(-3px) scale(1.025); filter: brightness(1.07); box-shadow: 0 16px 36px rgba(13, 75, 70, .42), 0 4px 12px rgba(0, 0, 0, .16); }
        .ai-bot-fab:active { transform: translateY(0) scale(.97); }
        .ai-bot-fab-ic {
            width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0;
            background: rgba(255, 255, 255, .17); border: 1px solid rgba(255, 255, 255, .28);
            display: inline-flex; align-items: center; justify-content: center; position: relative;
        }
        .ai-bot-fab-ic svg { width: 16px; height: 16px; }
        .ai-bot-fab-dot {
            position: absolute; bottom: -1px; left: -1px;
            width: 9px; height: 9px; border-radius: 50%;
            background: #34d399; border: 2px solid #0f4e49;
        }
        .ai-bot-fab.is-off .ai-bot-fab-dot { background: #94a3b8; }
        .ai-bot-fab .ic-close { display: none; }
        .ai-bot-fab.is-open .ic-spark { display: none; }
        .ai-bot-fab.is-open .ic-close { display: block; }
        .ai-chat-card {
            position: fixed; right: 20px; bottom: 84px; z-index: 125;
            width: 440px; max-width: calc(100vw - 28px);
            height: 600px; max-height: calc(100vh - 108px);
            background: var(--card); border: 1.5px solid #c3d9d4;
            border-radius: 20px;
            box-shadow: 0 22px 56px rgba(10, 44, 41, .26), 0 4px 16px rgba(0, 0, 0, .09);
            overflow: hidden; display: flex; flex-direction: column;
            transform-origin: bottom right;
            opacity: 0; transform: translateY(16px) scale(.94); pointer-events: none; visibility: hidden;
            transition: opacity .22s ease, transform .26s cubic-bezier(.22,1,.36,1), width .24s ease, height .24s ease, visibility .22s ease;
        }
        .ai-chat-card.is-open {
            opacity: 1; transform: translateY(0) scale(1); pointer-events: auto; visibility: visible;
        }
        .ai-chat-card.is-wide {
            width: 680px; height: min(760px, calc(100vh - 108px));
        }
        .ai-chat-head {
            padding: 12px 15px; flex-shrink: 0;
            background: linear-gradient(135deg, #0d4b46 0%, #164869 65%, #2d3263 100%);
            color: #fff; display: flex; align-items: center; justify-content: space-between; gap: 10px;
        }
        .ai-chat-brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .ai-brand-avatar {
            width: 36px; height: 36px; border-radius: 12px; flex-shrink: 0;
            background: rgba(255, 255, 255, .16); border: 1px solid rgba(255, 255, 255, .28);
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.8rem; font-weight: 900; letter-spacing: .5px; color: #fff; position: relative;
        }
        .ai-brand-avatar::after {
            content: ''; position: absolute; bottom: -2px; left: -2px;
            width: 9px; height: 9px; border-radius: 50%;
            background: #34d399; border: 2px solid #0f4b47;
        }
        .ai-brand-avatar.is-off::after { background: #94a3b8; }
        .ai-chat-title { font-size: 0.98rem; font-weight: 900; letter-spacing: .2px; color: #fff; line-height: 1.2; }
        .ai-chat-sub { font-size: 0.74rem; color: rgba(234, 248, 245, .85); font-weight: 600; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ai-head-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
        .ai-head-btn {
            background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .25);
            color: #fff; border-radius: 9px; padding: 5px 10px; height: 31px;
            font-family: inherit; font-size: 0.74rem; font-weight: 800; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center;
            transition: background .15s ease;
        }
        .ai-head-btn.is-ic { width: 31px; padding: 0; }
        .ai-head-btn svg { width: 15px; height: 15px; }
        .ai-head-btn:hover { background: rgba(255, 255, 255, .25); }
        .ai-chat-log {
            flex: 1; min-height: 0; overflow-y: auto;
            display: flex; flex-direction: column; gap: 13px;
            padding: 15px 15px; scroll-behavior: smooth;
            background:
                radial-gradient(circle at 12% 18%, rgba(40, 114, 113, .055), transparent 38%),
                radial-gradient(circle at 88% 82%, rgba(49, 47, 104, .05), transparent 42%),
                #f4f7f6;
        }
        .ai-turn { display: flex; align-items: flex-end; gap: 8px; max-width: 92%; animation: aiMsgIn .22s ease both; }
        .ai-turn.is-user { align-self: flex-start; flex-direction: row; }
        .ai-turn.is-ai { align-self: flex-end; flex-direction: row-reverse; }
        @keyframes aiMsgIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
        .ai-turn-av {
            width: 28px; height: 28px; border-radius: 50%; flex-shrink: 0;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 0.66rem; font-weight: 900;
        }
        .ai-turn.is-ai .ai-turn-av {
            background: linear-gradient(135deg, #0f5f58, #284b7a); color: #fff;
            box-shadow: 0 3px 10px rgba(15, 95, 88, .22);
        }
        .ai-turn.is-user .ai-turn-av {
            background: #d8ece8; color: var(--accent-dark); border: 1px solid #b9dbd4;
        }
        .ai-msg { padding: 11px 14px; border-radius: 15px; word-break: break-word; text-align: right; }
        .ai-msg.is-user {
            background: linear-gradient(135deg, #0f625a, #1d756d);
            color: #fff; font-size: 0.94rem; line-height: 1.72; font-weight: 600;
            border-bottom-right-radius: 4px;
            box-shadow: 0 4px 12px rgba(15, 98, 90, .2);
        }
        .ai-msg.is-ai {
            background: #ffffff; border: 1px solid #d3e2df; color: #152523;
            font-size: 0.98rem; line-height: 1.88; font-weight: 500;
            border-bottom-left-radius: 4px;
            box-shadow: 0 3px 12px rgba(15, 65, 60, .06);
        }
        .ai-msg.is-err {
            background: #fff4f2; border: 1.5px solid #f0b8ae; color: #8c2618;
            font-weight: 700;
        }
        .ai-err-banner {
            background: #fff4f2; border: 1.5px solid #f0b8ae; color: #8c2618;
            border-radius: 13px; padding: 12px 16px; margin-bottom: 12px;
            font-size: 0.9rem; font-weight: 800; text-align: center;
        }
        .ai-msg.is-ai b { color: #0c4f49; font-weight: 800; }
        .ai-msg.is-ai .ai-h { font-size: 1.02rem; font-weight: 900; color: #0d4b46; margin: 9px 0 4px; }
        .ai-msg.is-ai .ai-h:first-child { margin-top: 0; }
        .ai-msg.is-ai .ai-hr { border: none; border-top: 1px solid #dbe7e4; margin: 10px 0; }
        .ai-msg.is-ai .ai-p { margin: 0 0 6px; }
        .ai-msg.is-ai .ai-p:last-child { margin-bottom: 0; }
        .ai-msg.is-ai ul, .ai-msg.is-ai ol { margin: 5px 0 7px; padding-right: 20px; }
        .ai-msg.is-ai li { margin-bottom: 5px; }
        .ai-msg.is-ai li:last-child { margin-bottom: 0; }
        .ai-msg-tbl-wrap { overflow-x: auto; margin: 8px 0; border-radius: 10px; border: 1px solid #d6e4e1; max-width: 100%; }
        .ai-msg-tbl { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
        .ai-msg-tbl th, .ai-msg-tbl td { padding: 6px 9px; border-bottom: 1px solid #e3ecea; text-align: right; white-space: nowrap; }
        .ai-msg-tbl th { background: #edf5f3; color: #0d4b46; font-weight: 800; }
        .ai-msg-meta { font-size: 0.7rem; color: var(--muted); margin-top: 6px; font-weight: 700; display: flex; align-items: center; gap: 6px; }
        .ai-msg.is-user .ai-msg-meta { color: rgba(235, 250, 247, .82); justify-content: flex-start; }
        .ai-typing { display: inline-flex; align-items: center; gap: 9px; color: var(--accent-dark); font-size: 0.9rem; font-weight: 700; }
        .ai-typing-dots { display: inline-flex; gap: 4px; }
        .ai-typing-dots span {
            width: 7px; height: 7px; border-radius: 50%; background: var(--accent);
            animation: aiDotBounce 1.15s infinite ease-in-out;
        }
        .ai-typing-dots span:nth-child(2) { animation-delay: .16s; }
        .ai-typing-dots span:nth-child(3) { animation-delay: .32s; }
        @keyframes aiDotBounce { 0%, 80%, 100% { transform: scale(.6); opacity: .45; } 40% { transform: scale(1.1); opacity: 1; } }
        .ai-chat-foot {
            flex-shrink: 0; background: #fff; border-top: 1px solid #d9e6e3;
            padding: 9px 12px 11px; display: flex; flex-direction: column; gap: 8px;
            position: relative;
        }
        .ai-suggest-wrap {
            display: flex; flex-direction: column; gap: 10px;
            margin-top: 2px;
        }
        .ai-sg-block {
            background: #ffffff; border: 1px solid #d5e4e1; border-radius: 14px;
            padding: 10px 12px; box-shadow: 0 2px 8px rgba(15, 65, 60, .04);
        }
        .ai-sg-title {
            font-size: 0.74rem; font-weight: 900; color: #0e5952;
            margin-bottom: 7px; display: flex; align-items: center; gap: 6px;
        }
        .ai-sg-title::before {
            content: ''; width: 7px; height: 7px; border-radius: 50%;
            background: linear-gradient(135deg, #0f5f58, #284b7a); flex-shrink: 0;
        }
        .ai-sg-list { display: flex; flex-wrap: wrap; gap: 6px; }
        .ai-sg-btn {
            background: #f3f8f7; border: 1px solid #cfe1dd; color: #163633;
            border-radius: 10px; padding: 7px 11px; font-family: inherit;
            font-size: 0.82rem; font-weight: 700; line-height: 1.4; cursor: pointer;
            text-align: right; transition: background .15s ease, border-color .15s ease, color .15s ease, transform .12s ease;
        }
        .ai-sg-btn:hover { background: #e2f2ef; border-color: var(--accent); color: #0a4943; transform: translateY(-1px); }
        .ai-suggest-drawer {
            display: none; max-height: 245px; overflow-y: auto;
            background: #f5f9f8; border: 1px solid #cfe0dc; border-radius: 13px;
            padding: 9px; flex-direction: column; gap: 8px;
            animation: aiMsgIn .18s ease both;
        }
        .ai-suggest-drawer.is-open { display: flex; }
        .ai-suggest-drawer .ai-sg-block { padding: 8px 10px; border-radius: 11px; }
        .ai-suggest-drawer .ai-sg-btn { padding: 5px 10px; font-size: 0.78rem; }
        .ai-chips { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 2px; scrollbar-width: thin; align-items: center; }
        .ai-chip {
            background: #f2f7f6; border: 1px solid #cfe0dc; color: #16403c; white-space: nowrap; flex-shrink: 0;
            border-radius: 999px; padding: 5px 11px; font-family: inherit;
            font-size: 0.75rem; font-weight: 700; cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }
        .ai-chip:hover { border-color: var(--accent); background: #e3f2ef; color: var(--accent-dark); }
        .ai-chip.is-menu {
            background: #e7f3f1; border-color: #9ec9c1; color: #0b4d47; font-weight: 800;
        }
        .ai-chip.is-menu.active { background: #0f5f58; border-color: #0f5f58; color: #fff; }
        .ai-composer {
            display: flex; align-items: flex-end; gap: 7px;
            background: #f5f8f7; border: 1.5px solid #c9dcd8; border-radius: 13px;
            padding: 6px 8px 6px 6px; transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
        }
        .ai-composer:focus-within { border-color: var(--accent); background: #fff; box-shadow: 0 0 0 3px rgba(40, 114, 113, .13); }
        .ai-composer textarea {
            flex: 1; border: none; background: transparent; resize: none; outline: none;
            font-family: inherit; font-size: 0.94rem; line-height: 1.55; color: var(--ink);
            padding: 4px 5px; min-height: 34px; max-height: 108px; overflow-y: auto;
        }
        .ai-send-btn {
            background: linear-gradient(125deg, #0f5f58, #1c4e80);
            color: #fff; border: none; border-radius: 10px; padding: 8px 14px;
            font-family: inherit; font-size: 0.84rem; font-weight: 800; cursor: pointer;
            display: inline-flex; align-items: center; gap: 5px; flex-shrink: 0;
            transition: filter .15s ease, transform .12s ease;
        }
        .ai-send-btn:hover:not(:disabled) { filter: brightness(1.08); transform: translateY(-1px); }
        .ai-send-btn:disabled { opacity: .65; cursor: wait; }
        .ai-send-btn svg { width: 14px; height: 14px; transform: scaleX(-1); }
        @media (max-width: 680px) {
            .ai-bot-fab { bottom: 68px; right: 12px; padding: 9px 14px 9px 12px; font-size: 0.84rem; }
            .ai-chat-card, .ai-chat-card.is-wide {
                right: 8px; left: 8px; bottom: 68px; width: auto; max-width: none;
                height: calc(100vh - 88px); max-height: none; border-radius: 16px;
            }
            #btnAiExpand { display: none; }
            .ai-turn { max-width: 96%; gap: 6px; }
            .ai-turn-av { width: 25px; height: 25px; font-size: 0.62rem; }
            .ai-msg.is-ai { font-size: 0.94rem; padding: 10px 12px; }
        }

        /* ═══ SYSTEM-WIDE MOTION, SPRING INTERACTIONS & COUNT-UP POLISH ═══ */
        .view.active { animation: viewGlideIn .34s cubic-bezier(.22,1,.36,1) both; }
        @keyframes viewGlideIn {
            from { opacity: 0; transform: translateY(14px) scale(.992); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes fxPopIn {
            0%   { opacity: 0; transform: translateY(14px) scale(.97); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes fxRowSlide {
            0%   { opacity: 0; transform: translateX(12px); }
            100% { opacity: 1; transform: translateX(0); }
        }
        @keyframes fxTileBounce {
            0%   { transform: scale(.96); }
            55%  { transform: scale(1.022); }
            100% { transform: scale(1); }
        }
        @keyframes fxRippleWave {
            0%   { transform: translate(-50%,-50%) scale(0); opacity: .42; }
            100% { transform: translate(-50%,-50%) scale(2.8); opacity: 0; }
        }
        @keyframes fxModalSpring {
            0%   { opacity: 0; transform: translateY(20px) scale(.93); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes fxFadeBg {
            from { opacity: 0; }
            to   { opacity: 1; }
        }
        @keyframes fxNumFinish {
            0%   { transform: scale(1); }
            45%  { transform: scale(1.045); }
            100% { transform: scale(1); }
        }
        @keyframes fxShimmerSweep {
            0%   { transform: translateX(130%) skewX(-20deg); }
            100% { transform: translateX(-180%) skewX(-20deg); }
        }
        @keyframes fxBadgePop {
            0%   { transform: scale(.78); }
            60%  { transform: scale(1.16); }
            100% { transform: scale(1); }
        }

        .fx-stagger-in { animation: fxPopIn .38s cubic-bezier(.22,1,.36,1) both; }
        .fx-row-in { animation: fxRowSlide .28s cubic-bezier(.22,1,.36,1) both; }
        .fx-tap-pop { animation: fxTileBounce .26s cubic-bezier(.34,1.56,.64,1); }
        .fx-num-done { display: inline-block; animation: fxNumFinish .32s cubic-bezier(.34,1.56,.64,1); }
        .fx-badge-pop { animation: fxBadgePop .36s cubic-bezier(.34,1.56,.64,1); }

        .fx-ripple-host { position: relative !important; overflow: hidden !important; }
        .fx-ripple {
            position: absolute; border-radius: 50%; pointer-events: none; z-index: 6;
            background: radial-gradient(circle, rgba(255,255,255,.55) 0%, rgba(22,152,136,.28) 65%, transparent 100%);
            animation: fxRippleWave .52s cubic-bezier(.2,.8,.3,1) forwards;
        }
        .fx-ripple.is-dark-ink {
            background: radial-gradient(circle, rgba(15,118,110,.30) 0%, rgba(15,118,110,.12) 65%, transparent 100%);
        }

        /* Juicy spring hover & press across buttons, tiles, and cards */
        button, .nav-tab, .m-btn, .tile, .sub-tile, .f-pill, .dq-pill, .act-btn, .day-btn, .submit-btn, .del-btn, .set-tab, .guide-item {
            transition: transform .18s cubic-bezier(.34,1.56,.64,1), box-shadow .2s ease, background-color .18s ease, border-color .18s ease, color .18s ease;
        }
        .nav-tab:hover, .day-btn:hover:not(:disabled), .act-btn:hover, .f-pill:hover, .dq-pill:hover, .set-tab:hover {
            transform: translateY(-1.5px);
        }
        .nav-tab:active, .m-btn:active, .day-btn:active:not(:disabled), .act-btn:active, .f-pill:active, .dq-pill:active, .del-btn:active, .submit-btn:active, .set-tab:active, .quick-chips button:active {
            transform: scale(.955) !important;
        }
        .tile:hover, .sub-tile:hover, .hero-box:hover, .day-kpi:hover, .group-card:hover, .day-mini-stat:hover, .brief-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 76, 70, .12);
        }
        .tile:active, .sub-tile:active, .hero-box:active, .day-kpi:active, .day-mini-stat:active, .guide-item:active, .brief-item:active {
            transform: scale(.972) !important;
        }
        .hero-box, .day-kpi, .group-card, .day-mini-stat, .brief-item, .day-box, .table-card, .bal-side, .day-story {
            transition: transform .22s cubic-bezier(.34,1.56,.64,1), box-shadow .22s ease, border-color .2s ease;
        }
        .hero-box, .day-kpi, .day-mini-stat, .group-card, .brief-item, .bal-row { cursor: pointer; }

        /* Glossy shimmer sweep on primary CTAs & dark hero cards */
        .new-op, .submit-btn, .hero-box.is-dark { position: relative; overflow: hidden; }
        .fab { overflow: hidden; }
        .new-op::after, .submit-btn::after, .hero-box.is-dark::after {
            content: ''; position: absolute; top: 0; left: 0; width: 42%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,.22), transparent);
            transform: translateX(180%) skewX(-20deg); pointer-events: none;
        }
        .new-op:hover::after, .submit-btn:hover::after, .hero-box.is-dark:hover::after {
            animation: fxShimmerSweep .75s ease;
        }

        /* Elastic modal & toast entrances */
        .modal-bg.open { animation: fxFadeBg .2s ease both; }
        .modal-bg.open .modal-card { animation: fxModalSpring .32s cubic-bezier(.22,1,.36,1) both; }
        .toast-box { transition: transform .34s cubic-bezier(.34,1.56,.64,1), opacity .24s ease; }

        /* Smooth hover highlight on table rows */
        tbody tr { transition: background-color .15s ease, transform .15s ease; }
        tbody tr:hover { background-color: rgba(15, 118, 110, .045); }

        @media (prefers-reduced-motion: reduce) {
            .view.active, .fx-stagger-in, .fx-row-in, .fx-tap-pop, .fx-num-done, .fx-ripple, .modal-bg.open, .modal-bg.open .modal-card,
            .an-drawer-shell, .an-backdrop, .an-curtain-veil, .an-drawer, .an-drawer-panel, .an-drawer-bar-inner, .an-edge-spine, .an-edge-tab, .an-edge-tab::before, .an-edge-dots, .an-edge-arrow,
            .an-drawer-shell #rAiTopBanner, .an-drawer-shell #rAnalyticsHub .an-card {
                animation: none !important; transition: none !important;
            }
        }
        /* ── Animated Ledger Intro Curtain (دليل القوائم المحاسبية) ── */
        .li-overlay {
            position: fixed; inset: 0; z-index: 950;
            display: flex; align-items: center; justify-content: center;
            padding: 20px 18px;
            background: linear-gradient(155deg, rgba(20, 56, 56, 0.96) 0%, rgba(34, 96, 95, 0.95) 52%, rgba(19, 44, 48, 0.97) 100%);
            backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
            clip-path: inset(0 0 100% 0);
            opacity: 0; pointer-events: none;
            transition: clip-path 0.56s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.32s ease;
            overflow-y: auto;
        }
        .li-overlay.is-open { clip-path: inset(0 0 0 0); opacity: 1; pointer-events: auto; }
        .li-beam {
            position: fixed; top: 0; left: 0; right: 0; height: 4px;
            background: linear-gradient(90deg, var(--gold), #7ce2d4, var(--gold));
            transform: scaleX(0); transform-origin: right center;
            transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1) 0.12s;
        }
        .li-overlay.is-open .li-beam { transform: scaleX(1); }
        .li-shell { width: 100%; max-width: 1080px; margin: auto; color: #fff; padding: 8px 0; }
        .li-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
        .li-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 12px; border-radius: 999px;
            background: rgba(224, 168, 78, 0.2); border: 1px solid rgba(224, 168, 78, 0.55);
            color: #f8d899; font-size: 0.76rem; font-weight: 700; margin-bottom: 8px;
        }
        .li-head h2 { font-size: 1.45rem; font-weight: 800; line-height: 1.35; margin-bottom: 4px; color: #fff; }
        .li-head p { font-size: 0.86rem; color: rgba(255, 255, 255, 0.82); }
        .li-close {
            flex: 0 0 auto; width: 38px; height: 38px; border-radius: 11px;
            border: 1px solid rgba(255,255,255,0.25); background: rgba(255,255,255,0.1);
            color: #fff; font-size: 1.1rem; cursor: pointer; font-family: inherit;
            transition: background 0.2s ease, transform 0.2s ease;
        }
        .li-close:hover { background: rgba(255,255,255,0.22); transform: scale(1.06); }
        .li-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 13px; }
        @keyframes liCardIn {
            from { opacity: 0; transform: translateY(22px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .li-card {
            background: rgba(255, 255, 255, 0.97); color: var(--ink);
            border-radius: 15px; padding: 15px 16px;
            border: 1.5px solid rgba(255,255,255,0.5);
            box-shadow: 0 12px 28px rgba(0,0,0,0.22);
            cursor: pointer; text-align: right; font-family: inherit;
            display: flex; flex-direction: column; gap: 9px;
            opacity: 0;
            transition: transform 0.22s cubic-bezier(0.22,1,0.36,1), box-shadow 0.22s ease, border-color 0.22s ease;
        }
        .li-overlay.is-open .li-card { animation: liCardIn 0.46s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
        .li-overlay.is-open .li-card:nth-child(1) { animation-delay: 0.12s; }
        .li-overlay.is-open .li-card:nth-child(2) { animation-delay: 0.18s; }
        .li-overlay.is-open .li-card:nth-child(3) { animation-delay: 0.24s; }
        .li-overlay.is-open .li-card:nth-child(4) { animation-delay: 0.30s; }
        .li-overlay.is-open .li-card:nth-child(5) { animation-delay: 0.36s; }
        .li-overlay.is-open .li-card:nth-child(6) { animation-delay: 0.42s; }
        .li-card:hover { transform: translateY(-4px); border-color: var(--gold); box-shadow: 0 18px 34px rgba(0,0,0,0.3); }
        .li-card-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .li-card-title { display: flex; align-items: center; gap: 8px; font-weight: 800; font-size: 0.94rem; color: var(--accent-dark); }
        .li-num {
            width: 26px; height: 26px; border-radius: 8px; flex: 0 0 auto;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--accent); color: #fff; font-size: 0.8rem; font-weight: 800;
        }
        .li-card.is-plan .li-num { background: var(--rep); }
        .li-tag { font-size: 0.68rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: var(--teal-bg); color: var(--accent-dark); }
        .li-card.is-plan .li-tag { background: var(--rep-bg); color: var(--rep); }
        .li-what { font-size: 0.81rem; color: var(--ink); line-height: 1.55; }
        .li-need {
            font-size: 0.76rem; color: var(--muted); line-height: 1.5;
            background: var(--soft); border-right: 3px solid var(--accent-light);
            border-radius: 8px; padding: 7px 10px; margin-top: auto;
        }
        .li-card.is-plan .li-need { border-right-color: var(--gold); }
        .li-need b { color: var(--accent-dark); }
        .li-go { font-size: 0.74rem; font-weight: 800; color: var(--accent); display: flex; align-items: center; justify-content: flex-end; gap: 4px; }
        .li-card:hover .li-go { color: var(--accent-dark); }
        .li-foot {
            margin-top: 18px; display: flex; align-items: center; justify-content: space-between;
            gap: 12px; flex-wrap: wrap;
            padding-top: 14px; border-top: 1px solid rgba(255,255,255,0.16);
        }
        .li-opt {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: 0.8rem; color: rgba(255,255,255,0.88); cursor: pointer; user-select: none;
        }
        .li-opt input { width: 16px; height: 16px; accent-color: var(--gold); cursor: pointer; }
        .li-enter-btn {
            padding: 11px 26px; border-radius: 12px; border: none;
            background: var(--gold); color: #1b2829;
            font-family: inherit; font-size: 0.92rem; font-weight: 800;
            cursor: pointer; box-shadow: 0 8px 20px rgba(0,0,0,0.22);
            transition: transform 0.2s ease, filter 0.2s ease;
        }
        .li-enter-btn:hover { transform: translateY(-2px); filter: brightness(1.06); }
        @media (max-width: 920px) { .li-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) {
            .li-overlay { align-items: flex-start; padding: 14px 12px; }
            .li-grid { grid-template-columns: 1fr; }
            .li-head h2 { font-size: 1.18rem; }
            .li-enter-btn { width: 100%; }
        }
        @media print {
            @page { size: A4; margin: 14mm 16mm; }
            * { animation: none !important; transition: none !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .nav-bar, .mobile-nav, .no-print, .toast-box, body::before, .deco, .fx-ripple { display: none !important; }
            body { background: #fff !important; }
            .page { max-width: 100%; padding: 0; }
            body.is-printing-stmt #appShell,
            body.is-printing-stmt .modal-bg { display: none !important; }
            body.is-printing-stmt #printStatementArea { display: block !important; }
        }
    </style>
</head>
<body data-role="staff" data-view="home">

<div class="deco no-print" aria-hidden="true">
    <svg class="d1" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.3"><circle cx="18" cy="18" r="15"/><circle cx="18" cy="18" r="10"/><path d="M18 12v12"/></svg>
    <svg class="d2" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.3"><rect x="2" y="7" width="34" height="23" rx="4"/><path d="M2 14h34M7 23h9"/></svg>
    <svg class="d3" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M3 33h31M7 33V22M16 33V14M25 33V19"/></svg>
    <svg class="d4" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M4 10h26a3 3 0 013 3v17a3 3 0 01-3 3H6a3 3 0 01-3-3V8a3 3 0 013-3h22v5"/></svg>
    <svg class="d5" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.3"><rect x="8" y="1" width="20" height="34" rx="4"/><path d="M15 30h6"/></svg>
    <svg class="d6" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M7 2h22v32l-4-3-4 3-3-3-3 3-4-3-4 3zM12 11h12M12 18h12"/></svg>
</div>

<svg style="display:none">
    <symbol id="i-vol" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5L6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 010 7"/><path d="M18.8 5.8a9 9 0 010 12.4"/></symbol>
    <symbol id="i-mute" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5L6 9H2v6h4l5 4V5z"/><path d="M22 9l-6 6M16 9l6 6"/></symbol>
    <symbol id="i-print" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></symbol>
    <symbol id="i-play" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></symbol>
    <symbol id="i-home" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8M5 10v10h14V10"/></symbol>
    <symbol id="i-bolt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2L4 14h7l-1 8 9-12h-7z"/></symbol>
    <symbol id="i-list" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></symbol>
    <symbol id="i-chart" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M12 20V4M20 20v-7"/></symbol>
    <symbol id="i-cash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 6h20v12H2zM12 9a3 3 0 100 6 3 3 0 000-6"/></symbol>
    <symbol id="i-trend" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8M15 7h6v6"/></symbol>
    <symbol id="i-truck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 6h12v10H2zM14 10h4l3 3v3h-7M6 16a2 2 0 100 4 2 2 0 000-4M17 16a2 2 0 100 4 2 2 0 000-4"/></symbol>
    <symbol id="i-pos" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h12v20H6zM9 6h6v4H9zM9 14h.01M12 14h.01M15 14h.01M9 18h.01M12 18h.01M15 18h.01"/></symbol>
    <symbol id="i-store" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l2-5h14l2 5zM5 9v11h14V9M10 20v-6h4v6"/></symbol>
    <symbol id="i-phone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 2h10v20H7zM11 18h2"/></symbol>
    <symbol id="i-down" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v16M5 13l7 7 7-7"/></symbol>
    <symbol id="i-star" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l3 6 6 1-4.5 4 1 6-5.5-3-5.5 3 1-6L3 10l6-1z"/></symbol>
    <symbol id="i-swap" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h14M17 3l4 4-4 4M17 17H3M7 13l-4 4 4 4"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    <symbol id="i-book" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></symbol>
    <symbol id="i-cog" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 01-2.83 2.83l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09a1.65 1.65 0 00-1-1.51 1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09a1.65 1.65 0 001.51-1 1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-vault" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-out" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
    <symbol id="i-bell" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></symbol>
    <symbol id="i-cal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></symbol>
</svg>

<!-- ═══════════ LOGIN SCREEN ═══════════ -->
<div class="login-screen" id="loginScreen">
    <div class="login-card">
        <div class="login-top">
            <div class="login-logo">ف</div>
            <h1 style="font-size:1.25rem;font-weight:800;" id="loginShopName"><?= htmlspecialchars($shopName, ENT_QUOTES, 'UTF-8') ?></h1>
            <div style="font-size:0.78rem;opacity:.88;" id="loginShopSub"><?= htmlspecialchars($shopSub, ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="login-body">
            <?php if ($initError): ?>
                <div style="background:var(--red-bg);color:var(--red);padding:10px;border-radius:10px;font-size:0.8rem;font-weight:700;margin-bottom:12px;">
                    خطأ في الاتصال بقاعدة البيانات: <?= htmlspecialchars($initError, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <form onsubmit="submitLogin(event)">
                <div class="fg" style="margin-bottom:11px;">
                    <label>اسم المستخدم</label>
                    <input type="text" id="loginUser" class="small-input" autocomplete="username" placeholder="admin أو staff" required>
                </div>
                <div class="fg" style="margin-bottom:14px;">
                    <label>كلمة المرور</label>
                    <input type="password" id="loginPass" class="small-input" autocomplete="current-password" placeholder="••••" required>
                </div>
                <div id="loginErr" style="color:var(--red);font-size:0.78rem;font-weight:700;margin-bottom:10px;"></div>
                <button type="submit" class="submit-btn" id="btnLogin">تسجيل الدخول</button>
            </form>
            <div class="login-hint">
                <div>حسابات البداية الافتراضية (يمكن تغييرها من الإعدادات):</div>
                <button type="button" onclick="fillLogin('admin','1234')">المالك: admin / 1234</button>
                <button type="button" onclick="fillLogin('staff','1111')">الموظفة: staff / 1111</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════ APP SHELL ═══════════ -->
<div id="appShell">
    <header class="nav-bar">
        <div class="nav-inner">
            <div class="brand" onclick="go('home')">
                <div class="brand-mark">ف</div>
                <div class="brand-name" id="navShopName"><?= htmlspecialchars($shopName, ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <nav class="nav-tabs">
                <button class="nav-tab active" data-v="home" onclick="go('home')"><svg class="ic"><use href="#i-home"/></svg>الأرصدة</button>
                <button class="nav-tab" data-v="today" onclick="go('today')"><svg class="ic"><use href="#i-cal"/></svg>النهارده <span class="nav-count" id="topTodayCount">0</span></button>
                <button class="nav-tab is-cta" data-v="entry" onclick="go('entry')"><svg class="ic"><use href="#i-bolt"/></svg>إدخال سريع</button>
                <button class="nav-tab" data-v="debts" onclick="go('debts')"><svg class="ic"><use href="#i-clock"/></svg>الآجل والديون <span class="nav-count is-alert" id="topDebtCount">0</span></button>
                <button class="nav-tab" data-v="transfer" onclick="go('transfer')"><svg class="ic"><use href="#i-swap"/></svg>تحويل وتسوية</button>
                <button class="nav-tab" data-v="log" onclick="go('log')"><svg class="ic"><use href="#i-list"/></svg>السجل <span class="nav-count" id="topLogCount">0</span></button>
                <button class="nav-tab owner-only" data-v="reports" onclick="go('reports')"><svg class="ic"><use href="#i-chart"/></svg>التقارير</button>
                <button class="nav-tab owner-only" data-v="ledger" onclick="go('ledger')"><svg class="ic"><use href="#i-book"/></svg>القوائم المحاسبية</button>
                <button class="nav-tab owner-only" data-v="settings" onclick="go('settings')"><svg class="ic"><use href="#i-cog"/></svg>الإعدادات</button>
            </nav>

            <div class="nav-tools">
                <span class="user-pill"><span class="role-dot"></span><span id="navUserName">—</span></span>
                <button class="nav-right-btn" id="btnGuide" onclick="openGuideModal()" title="دليل وشرح النظام (فيديو 3D)" style="font-weight:800;font-family:Georgia,serif;width:30px;justify-content:center;padding:5px 0;">i</button>
                <button class="nav-right-btn" id="btnSound" onclick="toggleSound()" title="صوت وإشعارات إتمام العملية"><svg class="ic"><use href="#i-vol"/></svg></button>
                <button class="nav-right-btn" onclick="toggleMask()" title="إخفاء/إظهار الأرصدة"><svg class="ic"><use href="#i-eye"/></svg></button>
                <button class="nav-right-btn" onclick="doLogout()" title="تسجيل الخروج"><svg class="ic"><use href="#i-out"/></svg></button>
            </div>
        </div>
    </header>

    <main class="page">

        <!-- ═══════ 1. الأرصدة (HOME) ═══════ -->
        <section class="view active" id="v-home">
            <button class="new-op no-print" onclick="newOp()">
                <span class="plus">+</span>
                <span><strong>عملية جديدة</strong><small>فواتير · معاشات · كروت · آجل · محافظ · تسوية</small></span>
            </button>

            <!-- شاشة الموظفة: يوم واحد فقط بدون تراكم -->
            <div class="staff-strip staff-only">
                <div>
                    <span class="badge b-teal">شاشة المحل · يوم واحد فقط</span>
                    <strong style="margin-right:6px;" id="staffTodayDate"></strong>
                    <span style="color:var(--muted);font-size:0.74rem;margin-right:5px;">(بدون تراكم أيام سابقة)</span>
                </div>
                <button class="nav-right-btn" onclick="toggleMask()"><svg class="ic"><use href="#i-eye"/></svg> إخفاء الأرصدة</button>
            </div>

            <div class="hero-strip cols-2 staff-only">
                <div class="hero-box tint t2">
                    <div class="hero-lbl"><span><svg class="ic"><use href="#i-trend"/></svg> ربح النهارده فقط</span><span class="badge" id="stTodayOpsCount">0</span></div>
                    <div class="hero-val num" id="stProfitToday">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub" id="stProfitBreak">كاش 0.00 · رصيد 0.00 · آجل 0.00</div>
                </div>
                <div class="hero-box tint t1" style="cursor:pointer;" onclick="jumpTo('cash')">
                    <div class="hero-lbl"><span><svg class="ic"><use href="#i-cash"/></svg> درج الكاش</span><span class="badge" onclick="event.stopPropagation();go('debts')">آجل: <b id="stOpenDebtBadge">0.00</b></span></div>
                    <div class="hero-val num maskable" id="stCashBal">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub">مصاريف اليوم: <strong id="stTodayExp">0.00 ج</strong></div>
                </div>
            </div>

            <!-- شاشة المالك -->
            <div class="hero-strip cols-5 owner-only">
                <div class="hero-box is-dark">
                    <div class="hero-lbl"><span><svg class="ic"><use href="#i-vault"/></svg> صافي رأس المال</span><span class="badge" id="hEqBadge">متزن ✓</span></div>
                    <div class="hero-val num maskable" id="hGrandTotal">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub" id="hCapitalDiff">افتتاحي: 0.00 ج</div>
                </div>
                <div class="hero-box tint t1" style="cursor:pointer;" onclick="jumpTo('cash')">
                    <div class="hero-lbl"><span><svg class="ic"><use href="#i-cash"/></svg> درج الكاش (السيولة)</span><span>+</span></div>
                    <div class="hero-val num maskable" id="hCashBal">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub">الموجود في الدرج الآن</div>
                </div>
                <div class="hero-box tint t5" style="cursor:pointer;" onclick="document.getElementById('homeGroupsGrid')?.scrollIntoView({behavior:'smooth',block:'start'})">
                    <div class="hero-lbl"><span><svg class="ic"><use href="#i-pos"/></svg> أرصدة المكن والمحافظ</span></div>
                    <div class="hero-val num maskable" id="hDigitalBal">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub" id="hDigitalSub">كاش + أرصدة = 0.00 ج</div>
                </div>
                <div class="hero-box tint t2" style="cursor:pointer;" onclick="go('reports')">
                    <div class="hero-lbl"><span><svg class="ic"><use href="#i-trend"/></svg> ربح النهارده</span><span class="badge" id="hTodayOpsBadge">0</span></div>
                    <div class="hero-val num" id="hProfitToday">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub" id="hProfitTodaySub">كاش 0.00 · رصيد 0.00</div>
                </div>
                <div class="hero-box is-split" style="cursor:pointer;" onclick="go('debts')">
                    <div class="hero-split-top">
                        <span><svg class="ic"><use href="#i-clock"/></svg> المستحقات والديون</span>
                        <span class="badge">تفاصيل</span>
                    </div>
                    <div class="hero-split-grid">
                        <div class="hero-split-half is-our">
                            <span class="hero-split-lbl">لينا برّه</span>
                            <div class="hero-val num maskable" id="hRecvTotal">0.00<span class="cur">ج</span></div>
                        </div>
                        <div class="hero-split-half is-owe">
                            <span class="hero-split-lbl">علينا</span>
                            <div class="hero-val num maskable" id="hPayTotal">0.00<span class="cur">ج</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="eq-bar owner-only">
                <strong style="color:var(--accent-dark);font-size:0.77rem;">معادلة رأس المال:</strong>
                <div class="eq-parts maskable" id="capitalEqParts"></div>
            </div>

            <div class="section-head">
                <div class="section-title">أرصدة المكن والمحافظ <small style="color:var(--muted);font-weight:500;">(اضغط على أي حساب للإدخال السريع)</small></div>
                <button class="nav-right-btn no-print" onclick="go('transfer')"><svg class="ic"><use href="#i-swap"/></svg> تسوية / تحويل</button>
            </div>

            <div class="groups-grid" id="homeGroupsGrid"></div>

            <div class="section-head">
                <div class="section-title">عمليات النهارده فقط <span class="badge b-teal" id="homeTodayCount">0</span></div>
                <button class="nav-right-btn" onclick="go('log')">عرض السجل ←</button>
            </div>
            <div class="table-card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>الوقت</th><th>الخدمة / البند</th><th>الحساب</th><th>المبلغ</th><th>المكسب</th><th>الأثر</th></tr></thead>
                        <tbody id="homeRecentTbody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ═══════ 1B. يومية النهارده (TODAY — يوم بيومه) ═══════ -->
        <section class="view" id="v-today">
            <div class="day-bar no-print">
                <div class="day-nav-grp">
                    <button type="button" class="day-btn owner-only" id="btnDayPrev" onclick="stepTodayDate(-1)">› اليوم السابق</button>
                    <div class="day-title-wrap">
                        <strong id="dayHeadingAr">النهارده</strong>
                        <small id="daySubDate">—</small>
                    </div>
                    <input type="date" id="todayDatePicker" class="small-input owner-only" style="width:155px;padding:6px 10px;font-weight:700;" onchange="loadToday(this.value)">
                    <button type="button" class="day-btn owner-only" id="btnDayNext" onclick="stepTodayDate(1)">اليوم التالي ‹</button>
                    <button type="button" class="day-btn owner-only" id="btnDayNow" onclick="loadToday(APP.summary?.today || '')">رجوع للنهارده</button>
                </div>
                <div class="day-nav-grp">
                    <button type="button" class="day-btn is-primary" onclick="newOp()">+ عملية جديدة</button>
                    <button type="button" class="day-btn" onclick="printDailySheet()"><svg class="ic" style="width:15px;height:15px;"><use href="#i-print"/></svg> طباعة اليومية A4</button>
                </div>
            </div>

            <div class="day-quick-dates owner-only no-print" id="dayQuickDates" style="display:none;"></div>

            <div class="day-story" id="dayStoryBanner">جاري تحميل ملخص اليوم...</div>

            <div class="day-kpis">
                <div class="day-kpi is-in">
                    <div class="dk-lbl"><span>فلوس دخلت الدرج</span><span class="badge b-green" id="dayInBadge">وارد</span></div>
                    <div class="dk-val maskable" id="dayCashIn">0.00 ج</div>
                    <div class="dk-sub" id="dayCashInSub">—</div>
                </div>
                <div class="day-kpi is-out">
                    <div class="dk-lbl"><span>فلوس خرجت من الدرج</span><span class="badge" style="background:#fdeaea;color:#a83232;" id="dayOutBadge">منصرف</span></div>
                    <div class="dk-val maskable" id="dayCashOut">0.00 ج</div>
                    <div class="dk-sub" id="dayCashOutSub">—</div>
                </div>
                <div class="day-kpi is-profit">
                    <div class="dk-lbl"><span>صافي مكسب اليوم</span><span class="badge b-teal" id="dayOpsBadge">0 عملية</span></div>
                    <div class="dk-val maskable" id="dayNetProfit">0.00 ج</div>
                    <div class="dk-sub" id="dayProfitSub">—</div>
                </div>
                <div class="day-kpi is-cash">
                    <div class="dk-lbl"><span>رصيد الدرج آخر اليوم</span><span class="badge" style="background:#e6f2fa;color:#1a5073;">السيولة</span></div>
                    <div class="dk-val maskable" id="dayCashClose">0.00 ج</div>
                    <div class="dk-sub" id="dayCashCloseSub">—</div>
                </div>
            </div>

            <div class="day-split">
                <div class="day-box">
                    <div class="day-box-head">
                        <span>حركة الكاش والمكن والمحافظ في هذا اليوم</span>
                        <span style="font-size:0.72rem;color:var(--muted);font-weight:700;" id="dayAccHint">أول اليوم + دخل − خرج = آخر اليوم</span>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>الحساب</th>
                                    <th>أول اليوم</th>
                                    <th>دخل (+)</th>
                                    <th>خرج (−)</th>
                                    <th>التغير</th>
                                    <th>آخر اليوم</th>
                                </tr>
                            </thead>
                            <tbody id="dayAccTbody"></tbody>
                        </table>
                    </div>
                    <div id="dayOpenNotes" style="display:none;padding:8px 14px;background:#fffaf0;border-top:1px solid #eed6a4;font-size:0.74rem;color:#7a5610;font-weight:700;"></div>
                </div>

                <div class="day-box">
                    <div class="day-box-head">
                        <span>ملخص مكاسب الخدمات والآجل اليوم</span>
                        <span style="font-size:0.72rem;color:var(--muted);font-weight:700;" id="dayVolHint">حجم الشغل: 0.00 ج</span>
                    </div>
                    <div class="day-mini-grid">
                        <div class="day-mini-stat">
                            <small>آجل / مقدم جديد لينا</small>
                            <strong class="pos maskable" id="dayCredGiven">0.00 ج</strong>
                        </div>
                        <div class="day-mini-stat">
                            <small>تحصيلات / تصفية مقدم</small>
                            <strong class="maskable" style="color:var(--accent-dark);" id="dayCredColl">0.00 ج</strong>
                        </div>
                        <div class="day-mini-stat">
                            <small>شحن آجل / دين جديد علينا</small>
                            <strong class="neg maskable" id="dayDebtAdded">0.00 ج</strong>
                        </div>
                        <div class="day-mini-stat">
                            <small>سدادات لمندوبين / جهات</small>
                            <strong class="maskable" style="color:#1a5073;" id="dayDebtPaid">0.00 ج</strong>
                        </div>
                    </div>
                    <div style="border-top:1px solid var(--line);padding:7px 14px;background:var(--soft);font-size:0.74rem;font-weight:800;color:var(--muted);">أرباح الخدمات اليوم</div>
                    <div id="daySrvList" style="flex:1;"></div>
                </div>
            </div>

            <div class="table-card">
                <div style="padding:12px 16px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;background:var(--soft);">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <strong style="font-size:0.9rem;color:var(--accent-dark);">كل عمليات اليوم</strong>
                        <div class="pill-group" id="dayFilterPills">
                            <button type="button" class="f-pill active" data-df="all" onclick="setTodayFilter('all')">الكل</button>
                            <button type="button" class="f-pill" data-df="in" onclick="setTodayFilter('in')">فلوس دخلت</button>
                            <button type="button" class="f-pill" data-df="out" onclick="setTodayFilter('out')">فلوس خرجت</button>
                            <button type="button" class="f-pill" data-df="profit" onclick="setTodayFilter('profit')">بمكسب</button>
                            <button type="button" class="f-pill" data-df="outflow" onclick="setTodayFilter('outflow')">مصاريف وسداد</button>
                            <button type="button" class="f-pill" data-df="credit" onclick="setTodayFilter('credit')">آجل ومندوبين</button>
                            <button type="button" class="f-pill" data-df="transfer" onclick="setTodayFilter('transfer')">تحويلات</button>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <input type="text" id="daySearch" class="small-input" style="width:190px;padding:6px 10px;font-size:0.78rem;" placeholder="ابحث بالاسم أو الخدمة أو المبلغ..." oninput="renderTodayEntries()">
                        <label class="owner-only" style="display:inline-flex;align-items:center;gap:5px;font-size:0.76rem;font-weight:700;color:var(--muted);cursor:pointer;">
                            <input type="checkbox" id="chkDayVoided" onchange="loadToday(todaySelectedDate)">
                            <span id="lblDayVoided">عرض الملغي</span>
                        </label>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>الوقت</th>
                                <th>النوع</th>
                                <th>البيان والشخص</th>
                                <th>دخل (+)</th>
                                <th>خرج (−)</th>
                                <th>المكسب</th>
                                <th>أثر الحسابات</th>
                                <th class="no-print">إجراء</th>
                            </tr>
                        </thead>
                        <tbody id="dayEntriesTbody"></tbody>
                        <tfoot id="dayEntriesTfoot"></tfoot>
                    </table>
                </div>
            </div>
        </section>

        <!-- ═══════ 2. الإدخال السريع (ENTRY) ═══════ -->
        <section class="view" id="v-entry">
            <div class="entry-layout">
                <div class="entry-card">
                    <div class="step-block">
                        <div class="step-label" style="justify-content:space-between;">
                            <span style="display:flex;align-items:center;gap:6px;"><span class="step-num">1</span> اختار المكان / الأداة</span>
                            <button type="button" class="q-chip owner-only" onclick="goSettingsTab('accounts','boxAddTool')">+ أداة جديدة</button>
                        </div>
                        <div class="tiles-grid" id="step1Tiles"></div>
                    </div>

                    <div class="step-block" id="step2Wrap" style="display:none;">
                        <div class="step-label" style="justify-content:space-between;">
                            <span style="display:flex;align-items:center;gap:6px;"><span class="step-num">2</span> <span id="step2Title">اختار الحساب</span></span>
                            <button type="button" class="q-chip owner-only" onclick="goSettingsTab('accounts','boxAddAcc')">+ حساب</button>
                        </div>
                        <div class="tiles-grid" id="step2Tiles"></div>
                    </div>

                    <div class="step-block" id="step3Wrap" style="display:none;">
                        <div class="step-label" style="justify-content:space-between;">
                            <span style="display:flex;align-items:center;gap:6px;"><span class="step-num" id="step3Num">3</span> <span id="step3Title">اختار الخدمة</span></span>
                            <button type="button" class="q-chip owner-only" onclick="goSettingsTab('services','boxAddSrv')">+ خدمة جديدة</button>
                        </div>
                        <div class="tiles-grid" id="step3Tiles"></div>
                    </div>

                    <div class="step-block" id="step3bWrap" style="display:none;">
                        <div class="step-label"><span class="step-num">•</span> <span id="step3bTitle">اختار الخيار</span></div>
                        <div class="tiles-grid" id="step3bTiles"></div>
                    </div>

                    <form class="step-block amount-panel" id="stepAmountForm" style="display:none;" onsubmit="saveEntry(event)">
                        <div id="repPartyWrap" style="display:none;background:var(--rep-bg);border:1px solid #eed7b5;border-radius:10px;padding:10px;margin-bottom:10px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                                <label style="font-size:0.75rem;font-weight:800;color:var(--rep);">اسم المندوب / المورد (لتحديد الحساب بدقة) *</label>
                                <span id="repBalBadge" class="badge b-gray">متصفي</span>
                            </div>
                            <select id="selRepParty" class="select-input" onchange="onRepPartyChange()"></select>
                            <div id="repNewFields" style="display:none;grid-template-columns:1fr 1fr;gap:8px;margin-top:7px;">
                                <input type="text" id="inpNewRepName" class="small-input" placeholder="اكتب اسم المندوب الجديد *" oninput="renderImpact()">
                                <input type="text" id="inpNewRepPhone" class="small-input" placeholder="تليفون المندوب (اختياري)">
                            </div>
                        </div>

                        <div id="creditToggleWrap" style="display:none;">
                            <div class="switch-row">
                                <button type="button" class="sw-btn is-on-green" id="btnPayCash" onclick="setPaymentType(false)">دفع نقدي الآن (كاش بالدرج)</button>
                                <button type="button" class="sw-btn" id="btnPayCredit" onclick="setPaymentType(true)">بيع آجل (على حساب العميل)</button>
                            </div>
                            <div class="credit-fields" id="creditFields" style="display:none;">
                                <div>
                                    <label style="font-size:0.71rem;font-weight:700;color:var(--rep);display:block;margin-bottom:2px;">اسم العميل (مطلوب للآجل) *</label>
                                    <input type="text" id="inpCustName" list="dlCustomers" class="small-input" placeholder="مثال: أ/ طارق حسن" oninput="onCustNameInput('inpCustName','inpCustPhone','custDebtHint')">
                                    <div id="custDebtHint" style="font-size:0.7rem;margin-top:3px;font-weight:700;color:var(--muted);"></div>
                                </div>
                                <div>
                                    <label style="font-size:0.71rem;font-weight:700;color:var(--rep);display:block;margin-bottom:2px;">رقم الموبايل (اختياري)</label>
                                    <input type="text" id="inpCustPhone" class="small-input" placeholder="010xxxxxxxx">
                                </div>
                            </div>
                        </div>

                        <div class="inputs-row" id="inputsRow">
                            <div class="big-input-wrap">
                                <label id="lblAmount">السعر عليك (ج)</label>
                                <input type="number" step="0.01" min="0.01" inputmode="decimal" id="inpAmount" class="big-input" placeholder="0.00" required oninput="renderImpact()">
                                <div class="quick-chips">
                                    <button type="button" class="q-chip" onclick="setAmt(100)">100</button>
                                    <button type="button" class="q-chip" onclick="setAmt(250.75)">250.75</button>
                                    <button type="button" class="q-chip" onclick="setAmt(400)">400</button>
                                    <button type="button" class="q-chip" onclick="setAmt(900)">900</button>
                                    <button type="button" class="q-chip" onclick="setAmt(1000)">1,000</button>
                                    <button type="button" class="q-chip is-dec" onclick="nudgeAmt(0.25)" dir="ltr">+.25</button>
                                    <button type="button" class="q-chip is-dec" onclick="nudgeAmt(0.50)" dir="ltr">+.50</button>
                                    <button type="button" class="q-chip is-dec" onclick="nudgeAmt(0.75)" dir="ltr">+.75</button>
                                </div>
                            </div>
                            <div class="big-input-wrap" id="feeInputWrap">
                                <label id="lblFee">سعر البيع (ج)</label>
                                <input type="number" step="0.01" min="0" inputmode="decimal" id="inpFee" class="big-input" placeholder="0.00" oninput="renderImpact()">
                                <div class="quick-chips">
                                    <button type="button" class="q-chip" onclick="addGain(0)">نفس السعر</button>
                                    <button type="button" class="q-chip is-dec" onclick="addGain(2.5)" dir="ltr">+2.5</button>
                                    <button type="button" class="q-chip" onclick="addGain(5)" dir="ltr">+5</button>
                                    <button type="button" class="q-chip" onclick="addGain(10)" dir="ltr">+10</button>
                                    <button type="button" class="q-chip" onclick="addGain(20)" dir="ltr">+20</button>
                                    <button type="button" class="q-chip" onclick="addGain(50)" dir="ltr">+50</button>
                                </div>
                            </div>
                        </div>

                        <div id="feeModeWrap" style="display:none;">
                            <div style="font-size:0.71rem;font-weight:700;color:var(--muted);margin-bottom:4px;">المكسب دخل فين؟</div>
                            <div class="switch-row">
                                <button type="button" class="sw-btn" id="btnFeeCash" onclick="setFeeMode('cash')">مكسب كاش في الدرج</button>
                                <button type="button" class="sw-btn" id="btnFeeBal" onclick="setFeeMode('balance')">مكسب رصيد ع المكنة / المحفظة</button>
                            </div>
                        </div>

                        <div class="gain-box" id="gainBox">مكسبك هيتحسب لوحده (شامل القروش)</div>
                        <div class="impact-strip" id="impactStrip" style="display:none;"></div>

                        <div style="margin-bottom:9px;">
                            <input type="text" id="inpNote" class="small-input" placeholder="ملاحظة أو رقم تليفون العميل (اختياري)...">
                        </div>
                        <button type="submit" class="submit-btn" id="btnSaveEntry">✓ حفظ العملية (Enter)</button>
                    </form>
                </div>

                <div>
                    <div class="rail-card">
                        <div style="font-size:0.8rem;font-weight:800;margin-bottom:5px;display:flex;justify-content:space-between;">
                            <span>الأرصدة الآن (MySQL لايف)</span><span style="color:var(--green);font-size:0.71rem;">● بدون سالب</span>
                        </div>
                        <div class="maskable" id="railBalances"></div>
                    </div>
                    <div class="rail-card">
                        <div style="font-size:0.8rem;font-weight:800;margin-bottom:5px;">ربح النهارده فقط</div>
                        <div class="rail-row"><span style="color:var(--muted);">كاش في الدرج</span><strong class="pos" id="railProfCash">0.00 ج</strong></div>
                        <div class="rail-row"><span style="color:var(--muted);">رصيد ع المكن/المحافظ</span><strong style="color:var(--blue);" id="railProfBal">0.00 ج</strong></div>
                        <div class="rail-row"><span style="color:var(--muted);">آجل عند عملاء</span><strong style="color:var(--rep);" id="railProfCred">0.00 ج</strong></div>
                        <div class="rail-row" style="border-top:1px solid var(--line);margin-top:4px;padding-top:6px;"><strong>الإجمالي</strong><strong class="pos" id="railProfTot">0.00 ج</strong></div>
                    </div>
                    <div class="rail-card">
                        <div style="font-size:0.8rem;font-weight:800;margin-bottom:5px;">آخر عمليات اليوم</div>
                        <div id="railRecent"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ═══════ 3. الآجل والديون (DEBTS) ═══════ -->
        <section class="view" id="v-debts">
            <div class="section-head">
                <div class="section-title"><svg class="ic"><use href="#i-clock"/></svg> الآجل والمستحقات والديون</div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;" class="no-print">
                    <select id="debtsQuickParty" class="select-input" style="width:auto;min-width:190px;padding:6px 10px;font-size:0.78rem;" onchange="if(this.value){openPartyModal(Number(this.value));this.value='';}">
                        <option value="">كشف حساب عميل / مورد...</option>
                    </select>
                    <button class="nav-right-btn is-green" onclick="openAddDebtModal('receivable')">+ مستحق لينا</button>
                    <button class="nav-right-btn is-red owner-only" onclick="openAddDebtModal('payable')">+ دين علينا</button>
                </div>
            </div>
            <div class="hero-strip cols-3">
                <div class="hero-box tint is-debts-our">
                    <div class="hero-lbl"><span>المستحقات (لينا برّه)</span><span class="badge" id="dRecvCount">0</span></div>
                    <div class="hero-val num" id="dRecvSum">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub" id="dRecvSub">—</div>
                </div>
                <div class="hero-box tint is-debts-owe">
                    <div class="hero-lbl"><span>الديون (علينا برّه)</span><span class="badge" id="dPayCount">0</span></div>
                    <div class="hero-val num" id="dPaySum">0.00<span class="cur">ج</span></div>
                    <div class="hero-sub" id="dPaySub">—</div>
                </div>
                <div class="hero-box is-split" style="cursor:pointer;" onclick="jumpTo('rep')">
                    <div class="hero-split-top">
                        <span>مندوبو الشحن</span>
                        <span class="badge" id="dRepStatus">متصفي</span>
                    </div>
                    <div class="hero-split-grid">
                        <div class="hero-split-half is-our">
                            <span class="hero-split-lbl">مقدم لينا عندهم</span>
                            <div class="hero-val num" id="dRepAdvVal">0.00<span class="cur">ج</span></div>
                        </div>
                        <div class="hero-split-half is-owe">
                            <span class="hero-split-lbl">آجل علينا ليهم</span>
                            <div class="hero-val num" id="dRepDebtVal">0.00<span class="cur">ج</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-card no-print" style="margin-bottom:13px;">
                <div class="filter-row" style="border-bottom:none;justify-content:space-between;">
                    <div class="filter-pills" id="debtsModePills">
                        <button class="f-pill active" data-dm="party" onclick="setDebtsMode('party')">حسب الشخص / الجهة</button>
                        <button class="f-pill" data-dm="items" onclick="setDebtsMode('items')">تفصيل الفواتير والسدادات</button>
                    </div>
                    <label style="font-size:0.78rem;font-weight:700;color:var(--accent-dark);cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                        <input type="checkbox" id="chkShowSettled" onchange="loadDebts()"> عرض المسدّد (عملاء وموردين ومندوبين)
                    </label>
                </div>
            </div>
            <div class="groups-grid">
                <div class="table-card debts-card-our">
                    <div class="debts-card-head">
                        <strong style="font-size:0.86rem;">المستحقات — لينا عند مين؟</strong>
                        <span class="badge b-green">لينا برّه</span>
                    </div>
                    <div class="table-wrap"><table><thead><tr><th>الشخص / الجهة</th><th>التفاصيل</th><th>الإجمالي</th><th>المتبقي</th><th>إجراء</th></tr></thead><tbody id="debtsRecvTbody"></tbody></table></div>
                </div>
                <div class="table-card debts-card-owe">
                    <div class="debts-card-head">
                        <strong style="font-size:0.86rem;">الديون — علينا لمين؟</strong>
                        <span class="badge b-red">علينا برّه</span>
                    </div>
                    <div class="table-wrap"><table><thead><tr><th>الشخص / المندوب / الجهة</th><th>التفاصيل</th><th>الإجمالي</th><th>المتبقي</th><th>إجراء</th></tr></thead><tbody id="debtsPayTbody"></tbody></table></div>
                </div>
            </div>
        </section>

        <!-- ═══════ 4. تحويل وتسوية (TRANSFER) ═══════ -->
        <section class="view" id="v-transfer">
            <div class="section-head"><div class="section-title"><svg class="ic"><use href="#i-swap"/></svg> التحويل بين الحسابات والخزنة وتسوية الرصيد</div></div>

            <div class="table-card panel">
                <h3>
                    <span>تحويل مبلغ من أي حساب أو خزنة إلى أي مكان (وتسوية عمولات آخر اليوم)</span>
                    <small>نقل فوري بين الدرج، المكن، المحافظ، إنستاباي، والحساب المجمع بدون تغيير الربح أو رأس المال</small>
                </h3>
                <div id="eodCardsWrap" class="tiles-grid" style="margin-bottom:12px;"></div>
                <form onsubmit="submitEod(event)" class="amount-panel">
                    <div class="form-grid">
                        <div class="fg"><label>من حساب / خزنة (سحب من)</label><select id="eodFrom" class="select-input" onchange="eodSelectedKind='direct_transfer';updateEodHint()"></select></div>
                        <div class="fg"><label>إلى حساب / خزنة (إيداع في)</label><select id="eodTo" class="select-input" onchange="updateEodHint()"></select></div>
                        <div class="fg">
                            <label style="display:flex;justify-content:space-between;align-items:center;">
                                <span>المبلغ (ج)</span>
                                <button type="button" class="act-btn" style="padding:1px 7px;font-size:0.68rem;" onclick="fillAllFromBal()">كل المتاح</button>
                            </label>
                            <input type="number" step="0.01" min="0.01" inputmode="decimal" id="eodAmount" class="small-input" placeholder="0.00" required oninput="updateEodHint()">
                        </div>
                    </div>
                    <div id="eodHint" class="impact-strip" style="margin:9px 0;"></div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <input type="text" id="eodNote" class="small-input" style="flex:1;min-width:190px;" placeholder="ملاحظة (مثل: تغذية محفظة / تسوية آخر اليوم / تجميع رصيد)...">
                        <button type="button" class="nav-right-btn" onclick="swapTransferAccounts()" title="تبديل من وإلى">⇄ عكس</button>
                        <button type="submit" class="submit-btn is-sm" id="btnEodSubmit">✓ تنفيذ التحويل</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- ═══════ 5. السجل (LOG) ═══════ -->
        <section class="view" id="v-log">
            <div class="section-head">
                <div class="section-title"><svg class="ic"><use href="#i-list"/></svg> <span id="logViewTitle">سجل العمليات</span></div>
                <div style="display:flex;gap:6px;" class="no-print owner-only">
                    <a class="nav-right-btn" style="text-decoration:none;" href="./api.php?action=export_csv">تصدير Excel</a>
                    <button class="nav-right-btn" onclick="window.print()">طباعة</button>
                </div>
            </div>
            <div class="table-card">
                <div class="filter-row no-print">
                    <input type="text" id="logSearch" class="small-input" style="max-width:200px;" placeholder="بحث برقم القيد / الاسم..." oninput="debounceLog()">
                    <div class="filter-pills owner-only" id="logDatePills">
                        <button class="f-pill active" data-ld="today" onclick="setLogDate('today')">النهارده</button>
                        <button class="f-pill" data-ld="first10" onclick="setLogDate('first10')">أول 10 أيام</button>
                        <button class="f-pill" data-ld="month" onclick="setLogDate('month')">الشهر ده</button>
                        <button class="f-pill" data-ld="all" onclick="setLogDate('all')">الكل</button>
                    </div>
                    <span class="badge b-teal staff-only">مقفول من السيرفر على عمليات النهارده فقط</span>
                    <div class="filter-pills" id="logCatPills"></div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>الوقت والمرجع</th><th>القسم</th><th>البيان والحساب</th><th>المبلغ</th><th>المكسب</th><th>الأثر</th><th>الطرف / ملاحظة</th><th class="no-print">إجراء</th></tr></thead>
                        <tbody id="logTbody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ═══════ 6. التقارير — لوحة قيادة المالك الكاملة (REPORTS — OWNER ONLY) ═══════ -->
        <section class="view owner-only" id="v-reports">
            <div class="section-head">
                <div class="section-title"><svg class="ic"><use href="#i-chart"/></svg> لوحة التقارير والأرباح ونمو رأس المال</div>
                <button class="nav-right-btn no-print" onclick="printReportsDocument()"><svg class="ic"><use href="#i-print"/></svg> طباعة التقرير (A4)</button>
            </div>
            <div class="table-card no-print" style="margin-bottom:14px;">
                <div class="filter-row" style="border-bottom:none;">
                    <div class="filter-pills" id="periodPills">
                        <button class="f-pill" data-p="today" onclick="setPeriod('today')">النهارده</button>
                        <button class="f-pill" data-p="first10" onclick="setPeriod('first10')">أول 10 أيام</button>
                        <button class="f-pill active" data-p="7" onclick="setPeriod('7')">7 أيام</button>
                        <button class="f-pill" data-p="month" onclick="setPeriod('month')">الشهر ده</button>
                        <button class="f-pill" data-p="30" onclick="setPeriod('30')">30 يوم</button>
                        <button class="f-pill" data-p="all" onclick="setPeriod('all')">كل الوقت</button>
                    </div>
                    <input type="date" id="repFrom" class="small-input" style="width:auto;padding:4px 8px;font-size:0.74rem;" onchange="setPeriod('custom')">
                    <span style="font-size:0.72rem;color:var(--muted);">←</span>
                    <input type="date" id="repTo" class="small-input" style="width:auto;padding:4px 8px;font-size:0.74rem;" onchange="setPeriod('custom')">
                    <select id="repFilterTool" class="select-input" style="width:auto;min-width:145px;padding:5px 9px;font-size:0.76rem;" onchange="loadReports()">
                        <option value="all">كل الأدوات والأماكن</option>
                    </select>
                    <select id="repFilterGroup" class="select-input" style="width:auto;min-width:135px;padding:5px 9px;font-size:0.76rem;" onchange="loadReports()">
                        <option value="0">كل التصنيفات</option>
                    </select>
                    <button type="button" class="act-btn" id="btnRepReset" style="display:none;" onclick="resetReportFilters()">إلغاء الفلاتر</button>
                </div>
            </div>

            <div class="dash-kpis" id="rKpis"></div>

            <div class="section-head" style="margin-top:6px;margin-bottom:10px;">
                <div class="section-title" style="font-size:0.9rem;">الرسوم البيانية والتفاصيل الكاملة</div>
            </div>

            <div class="dash-grid-wide">
                <div class="table-card panel">
                    <h3><span>نمو رأس المال شهرياً (كان كام وبقى كام)</span><span id="rCapGrowthBadge" class="badge b-green">—</span></h3>
                    <div class="legend"><span><i style="background:#c9d5d2"></i> بداية الشهر</span><span><i style="background:#287271"></i> نهاية الشهر</span></div>
                    <div class="cap-chart" id="rCapChart"></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>الشهر</th><th>كان (بداية)</th><th>إيداع / سحب</th><th>صافي الربح</th><th>بقى (نهاية)</th><th>نسبة النمو</th></tr></thead>
                            <tbody id="rCapTbody"></tbody>
                        </table>
                    </div>
                </div>
                <div class="table-card panel">
                    <h3><span>الأداء اليومي (الحالية مقابل السابقة)</span><small id="rRangeTitle"></small></h3>
                    <div class="best-banner" id="rBest" style="margin-bottom:10px;padding:9px 12px;"></div>
                    <div class="legend"><span><i style="background:#287271"></i> الحالية</span><span><i style="background:#e0a84e"></i> السابقة</span></div>
                    <div class="chart" id="rCompare"></div>
                </div>
            </div>

            <div class="dash-grid-3">
                <div class="table-card panel">
                    <h3><span>المكسب حسب الأداة / المكان</span><small>اضغط للتفصيل</small></h3>
                    <div id="rByTool"></div>
                </div>
                <div class="table-card panel">
                    <h3><span>المكسب حسب الفئة / البند</span><small>اضغط للتفصيل</small></h3>
                    <div id="rByGroup"></div>
                </div>
                <div class="table-card panel">
                    <h3><span>توزيع الأرباح والمصروفات</span></h3>
                    <div class="donut-wrap" id="rDonut" style="margin-bottom:12px;"></div>
                    <div style="border-top:1px solid var(--line);padding-top:10px;">
                        <div style="font-size:0.79rem;font-weight:800;color:var(--red);margin-bottom:6px;">المصروفات</div>
                        <div id="rByExpense"></div>
                    </div>
                </div>
            </div>

            <div class="table-card panel">
                <h3>
                    <span>تفصيل الأرباح بالكامل <small>(حسب كل خدمة وكل حساب)</small></span>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;" class="no-print">
                        <div class="filter-pills" id="rDetModePills">
                            <button class="f-pill active" data-dm="service" onclick="setRepDetailMode('service')">حسب الخدمة</button>
                            <button class="f-pill" data-dm="account" onclick="setRepDetailMode('account')">حسب الحساب الفرعي</button>
                        </div>
                        <div class="filter-pills" id="rDetToolPills"></div>
                    </div>
                </h3>
                <div class="table-wrap">
                    <table id="rDetTable">
                        <thead id="rDetThead"></thead>
                        <tbody id="rDetTbody"></tbody>
                        <tfoot id="rDetTfoot"></tfoot>
                    </table>
                </div>
            </div>

            <div class="dash-grid-wide">
                <div class="table-card panel">
                    <h3>حركة الحسابات والأرصدة في الفترة <small>(ممنوع السالب)</small></h3>
                    <div class="table-wrap"><table><thead><tr><th>الحساب</th><th>حركات</th><th>وارد</th><th>خارج</th><th>صافي الفترة</th><th>الرصيد الحالي</th></tr></thead><tbody id="rAccTbody"></tbody></table></div>
                </div>
                <div style="display:flex;flex-direction:column;gap:14px;">
                    <div class="table-card">
                        <div style="padding:11px 14px;border-bottom:1px solid var(--line);font-weight:800;font-size:0.86rem;">جرد ومطابقة معادلة رأس المال</div>
                        <div class="table-wrap"><table><thead><tr><th>البند</th><th>افتتاحي</th><th>الحالي</th><th>الحالة</th></tr></thead><tbody id="rInvTbody"></tbody><tfoot id="rInvTfoot"></tfoot></table></div>
                    </div>
                    <div class="table-card">
                        <div style="padding:11px 14px;border-bottom:1px solid var(--line);font-weight:800;font-size:0.86rem;display:flex;justify-content:space-between;">
                            <span>كشف حساب المندوبين</span><span id="rRepBadge" class="badge b-gray">0.00</span>
                        </div>
                        <div id="rRepSummaryList" style="padding:8px 12px;border-bottom:1px solid var(--line);display:flex;gap:6px;flex-wrap:wrap;background:var(--soft);"></div>
                        <div class="table-wrap"><table><thead><tr><th>التاريخ</th><th>المندوب</th><th>البيان</th><th>المبلغ</th><th>الحساب</th></tr></thead><tbody id="rRepTbody"></tbody></table></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ═══════ 7. القوائم المحاسبية والتقارير المالية (ACCOUNTING STATEMENTS — OWNER ONLY) ═══════ -->
        <section class="view owner-only" id="v-ledger">
            <div class="section-head">
                <div class="section-title"><svg class="ic"><use href="#i-book"/></svg> القوائم المحاسبية والتقارير المالية</div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;" class="no-print">
                    <div class="filter-pills" id="ledgerSubPills">
                        <button class="f-pill active" data-ls="pnl" onclick="setLedgerSub('pnl')">1) الأرباح والخسائر</button>
                        <button class="f-pill" data-ls="cashflow" onclick="setLedgerSub('cashflow')">2) التدفقات النقدية</button>
                        <button class="f-pill" data-ls="balancesheet" onclick="setLedgerSub('balancesheet')">3) المركز المالي والمؤشرات</button>
                        <button class="f-pill" data-ls="budget" onclick="setLedgerSub('budget')">4) الموازنة والسيولة</button>
                        <button class="f-pill" data-ls="periods" onclick="setLedgerSub('periods')">5) الشجرة وقفل الفترات</button>
                        <button class="f-pill" data-ls="entries" onclick="setLedgerSub('entries')">6) القيود واليوميات</button>
                    </div>
                    <label id="accModeWrap" style="display:none;font-size:0.74rem;color:var(--muted);align-items:center;gap:5px;cursor:pointer;background:var(--card);border:1px solid var(--line-2);padding:4px 10px;border-radius:999px;">
                        <input type="checkbox" id="chkAccMode" onchange="loadLedger()"> وضع المحاسب (مدين/دائن)
                    </label>
                    <button class="act-btn" type="button" onclick="openLedgerIntro(true)" title="شرح سريع لكل تابة في القوائم المحاسبية">دليل التابات</button>
                    <button class="act-btn" id="btnAccExcel" onclick="exportAccountingExcel()" title="تصدير الجدول الحالي إلى Excel (CSV)">تصدير Excel</button>
                    <button class="nav-right-btn" onclick="printAccountingStatement()"><svg class="ic"><use href="#i-print"/></svg> طباعة A4</button>
                </div>
            </div>
            <div class="table-card no-print" id="ledFilterBar" style="margin-bottom:13px;">
                <div class="filter-row" style="border-bottom:none;">
                    <div id="ledRangeControls" style="display:flex;gap:7px;flex-wrap:wrap;align-items:center;">
                        <div class="filter-pills" id="ledPeriodPills">
                            <button class="f-pill active" data-lp="month" onclick="setLedgerPeriod('month')">الشهر ده</button>
                            <button class="f-pill" data-lp="today" onclick="setLedgerPeriod('today')">النهارده</button>
                            <button class="f-pill" data-lp="7" onclick="setLedgerPeriod('7')">7 أيام</button>
                            <button class="f-pill" data-lp="30" onclick="setLedgerPeriod('30')">30 يوم</button>
                            <button class="f-pill" data-lp="quarter" onclick="setLedgerPeriod('quarter')">ربع سنة</button>
                            <button class="f-pill" data-lp="year" onclick="setLedgerPeriod('year')">السنة دي</button>
                            <button class="f-pill" data-lp="all" onclick="setLedgerPeriod('all')">كل الوقت</button>
                        </div>
                        <div style="display:inline-flex;align-items:center;gap:5px;background:var(--soft);padding:3px 8px;border-radius:9px;border:1px solid var(--line);">
                            <span style="font-size:0.73rem;font-weight:800;color:var(--accent-dark);">فلتر بالشهر:</span>
                            <select id="ledMonthPick" class="select-input" style="width:auto;padding:3px 7px;font-size:0.75rem;" onchange="setLedgerMonth(this.value)">
                                <option value="">— اختر شهر —</option>
                                <option value="01">يناير (1)</option>
                                <option value="02">فبراير (2)</option>
                                <option value="03">مارس (3)</option>
                                <option value="04">أبريل (4)</option>
                                <option value="05">مايو (5)</option>
                                <option value="06">يونيو (6)</option>
                                <option value="07">يوليو (7)</option>
                                <option value="08">أغسطس (8)</option>
                                <option value="09">سبتمبر (9)</option>
                                <option value="10">أكتوبر (10)</option>
                                <option value="11">نوفمبر (11)</option>
                                <option value="12">ديسمبر (12)</option>
                            </select>
                            <select id="ledMonthYear" class="select-input" style="width:auto;padding:3px 6px;font-size:0.75rem;" onchange="if(document.getElementById('ledMonthPick').value) setLedgerMonth(document.getElementById('ledMonthPick').value)"></select>
                        </div>
                        <input type="date" id="ledFrom" class="small-input" style="width:auto;padding:4px 8px;font-size:0.74rem;" onchange="setLedgerPeriod('custom')">
                        <span style="font-size:0.72rem;color:var(--muted);">←</span>
                        <input type="date" id="ledTo" class="small-input" style="width:auto;padding:4px 8px;font-size:0.74rem;" onchange="setLedgerPeriod('custom')">
                        <select id="ledFilterTool" class="select-input" style="width:auto;min-width:140px;padding:5px 9px;font-size:0.76rem;display:none;" onchange="loadLedger()">
                            <option value="all">كل القطاعات والأدوات</option>
                        </select>
                        <select id="ledFilterCat" class="select-input" style="width:auto;min-width:145px;padding:5px 9px;font-size:0.76rem;display:none;" onchange="loadLedger()">
                            <option value="all">كل الأقسام</option>
                        </select>
                    </div>
                    <div id="ledAsOfControls" style="display:none;gap:7px;flex-wrap:wrap;align-items:center;">
                        <span style="font-size:0.75rem;font-weight:700;color:var(--muted);">المركز المالي حتى تاريخ:</span>
                        <input type="date" id="ledAsOf" class="small-input" style="width:auto;padding:4px 8px;font-size:0.74rem;" onchange="document.getElementById('ledAsOfMonth').value='';loadLedger()">
                        <div style="display:inline-flex;align-items:center;gap:5px;background:var(--soft);padding:3px 8px;border-radius:9px;border:1px solid var(--line);">
                            <span style="font-size:0.73rem;font-weight:800;color:var(--accent-dark);">نهاية شهر:</span>
                            <select id="ledAsOfMonth" class="select-input" style="width:auto;padding:3px 7px;font-size:0.75rem;" onchange="setAsOfMonth(this.value)">
                                <option value="">— اختر شهر —</option>
                                <option value="01">يناير (1)</option>
                                <option value="02">فبراير (2)</option>
                                <option value="03">مارس (3)</option>
                                <option value="04">أبريل (4)</option>
                                <option value="05">مايو (5)</option>
                                <option value="06">يونيو (6)</option>
                                <option value="07">يوليو (7)</option>
                                <option value="08">أغسطس (8)</option>
                                <option value="09">سبتمبر (9)</option>
                                <option value="10">أكتوبر (10)</option>
                                <option value="11">نوفمبر (11)</option>
                                <option value="12">ديسمبر (12)</option>
                            </select>
                            <select id="ledAsOfYear" class="select-input" style="width:auto;padding:3px 6px;font-size:0.75rem;" onchange="if(document.getElementById('ledAsOfMonth').value) setAsOfMonth(document.getElementById('ledAsOfMonth').value)"></select>
                        </div>
                        <button type="button" class="f-pill" onclick="setAsOfPreset('today')">اليوم</button>
                        <button type="button" class="f-pill" onclick="setAsOfPreset('last_month')">نهاية الشهر الماضي</button>
                        <button type="button" class="f-pill" onclick="setAsOfPreset('last_year')">نهاية العام الماضي</button>
                    </div>
                    <div id="ledYearControls" style="display:none;gap:7px;flex-wrap:wrap;align-items:center;">
                        <span style="font-size:0.75rem;font-weight:700;color:var(--muted);">السنة المحاسبية:</span>
                        <select id="ledYear" class="select-input" style="width:auto;min-width:95px;padding:5px 9px;font-size:0.78rem;" onchange="loadLedger()"></select>
                    </div>
                </div>
            </div>
            <div id="ledgerIntegrityBar" class="eq-bar"></div>
            <div id="ledgerContent"></div>
        </section>

        <!-- ═══════ 8. الإعدادات (SETTINGS — OWNER ONLY) ═══════ -->
        <section class="view owner-only" id="v-settings">
            <div class="section-head"><div class="section-title"><svg class="ic"><use href="#i-cog"/></svg> الإعدادات</div></div>

            <div class="set-tabs" id="setTabBar">
                <button type="button" class="set-tab active" data-st="accounts" onclick="setSettingsTab('accounts')">1) المكن والمحافظ والأرصدة</button>
                <button type="button" class="set-tab" data-st="services" onclick="setSettingsTab('services')">2) الخدمات والعمليات</button>
                <button type="button" class="set-tab" data-st="categories" onclick="setSettingsTab('categories')">3) المصروفات وتصنيفات الأرباح</button>
                <button type="button" class="set-tab" data-st="shop" onclick="setSettingsTab('shop')">4) المحل والموظفين</button>
            </div>

            <!-- التبويب 1: المكن والمحافظ والأرصدة -->
            <div class="set-pane active" id="sp-accounts">
                <div class="set-hint">من هنا تقدر تضبط رصيد أي مكنة أو محفظة أو درج كاش، أو تضيف خط جديد، أو تضيف أداة جديدة (زي ماكينة أمان أو أورنج كاش).</div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:13px;">
                    <button type="button" class="submit-btn is-sm" onclick="toggleSetBox('boxAddAcc')">+ إضافة خط / حساب فرعي</button>
                    <button type="button" class="nav-right-btn" onclick="toggleSetBox('boxAddTool')">+ إضافة أداة جديدة (ماكينة / محفظة / بنك)</button>
                </div>

                <!-- إضافة حساب / خط فرعي -->
                <div class="table-card panel set-add-box" id="boxAddAcc">
                    <h3><span>+ إضافة حساب أو خط فرعي جديد</span><button type="button" class="act-btn" onclick="toggleSetBox('boxAddAcc',false)">إخفاء</button></h3>
                    <form onsubmit="createAccount(event)" class="amount-panel">
                        <div class="form-grid cols-4">
                            <div class="fg"><label>يتبع أي مكنة / محفظة؟</label><select id="naGroup" class="select-input"></select></div>
                            <div class="fg"><label>اسم الحساب *</label><input type="text" id="naName" class="small-input" placeholder="مثال: محفظة 4 أو فرعي 2" required></div>
                            <div class="fg"><label>رقم الخط / ملاحظة (اختياري)</label><input type="text" id="naMeta" class="small-input" placeholder="010xxxxxxxx"></div>
                            <div class="fg"><label>الرصيد الموجود فيه الآن (ج)</label>
                                <div style="display:flex;gap:5px;">
                                    <input type="number" step="0.01" min="0" id="naOpen" class="small-input" value="0">
                                    <button type="submit" class="submit-btn is-sm">حفظ</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- إضافة أداة جديدة (رقم 1) -->
                <div class="table-card panel set-add-box" id="boxAddTool">
                    <h3><span>+ إضافة أداة / مكان جديد (يظهر في الأرصدة والإدخال السريع)</span><button type="button" class="act-btn" onclick="toggleSetBox('boxAddTool',false)">إخفاء</button></h3>
                    <form onsubmit="createTool(event)" class="amount-panel">
                        <div class="form-grid">
                            <div class="fg"><label>اسم الأداة الجديدة *</label><input type="text" id="ntName" class="small-input" placeholder="مثال: ماكينة أمان / أورنج كاش / بنك مصر" required></div>
                            <div class="fg"><label>اللون والأيقونة</label>
                                <div style="display:flex;gap:6px;">
                                    <select id="ntColor" class="select-input">
                                        <option value="blue">أزرق</option><option value="teal">مائي</option><option value="vf">نحاسي</option>
                                        <option value="green">أخضر</option><option value="rep">ذهبي</option><option value="insta">رمادي</option>
                                    </select>
                                    <select id="ntIcon" class="select-input">
                                        <option value="pos">ماكينة</option><option value="phone">محفظة / خط</option>
                                        <option value="bolt">تحويل لحظي</option><option value="store">محل / فرع</option><option value="vault">بنك / خزنة</option>
                                    </select>
                                </div>
                            </div>
                            <div class="fg"><label>هل بتتشحن من المندوب أو الدرج؟</label>
                                <label style="display:flex;align-items:center;gap:6px;margin-top:6px;cursor:pointer;font-size:0.79rem;">
                                    <input type="checkbox" id="ntTopup" checked> نعم، أظهر معها زر «تعبئة / شحن رصيد»
                                </label>
                            </div>
                        </div>
                        <div class="form-grid" style="margin-top:8px;">
                            <div class="fg"><label>اسم أول حساب داخلها</label><input type="text" id="ntAccName" class="small-input" value="الحساب الرئيسي" placeholder="مثال: الرئيسي"></div>
                            <div class="fg"><label>رقم الخط / الوصف (اختياري)</label><input type="text" id="ntAccMeta" class="small-input" placeholder="012xxxxxxxx"></div>
                            <div class="fg"><label>الرصيد الموجود فيها الآن (ج)</label><input type="number" step="0.01" min="0" id="ntOpen" class="small-input" value="0"></div>
                        </div>
                        <div style="margin-top:9px;">
                            <div style="font-size:0.74rem;font-weight:700;color:var(--muted);margin-bottom:5px;">علم على الخدمات اللي تحب تشتغل عليها (اختياري):</div>
                            <div id="ntCopySrvs" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
                        </div>
                        <div style="margin-top:10px;display:flex;justify-content:flex-end;">
                            <button type="submit" class="submit-btn is-sm">✓ إضافة الأداة الآن</button>
                        </div>
                    </form>
                </div>

                <div class="table-card panel">
                    <h3><span>كل الحسابات والمحافظ والأرصدة الحالية</span><small>اضغط «تعديل / ضبط» لتغيير الاسم أو الرقم أو ضبط الرصيد الفعلي</small></h3>
                    <div class="table-wrap">
                        <table><thead><tr><th>المكان / الأداة</th><th>اسم الحساب</th><th>رقم الخط / الوصف</th><th>الرصيد الحالي</th><th>إجراء</th></tr></thead><tbody id="setAccTbody"></tbody></table>
                    </div>
                </div>

                <div class="table-card panel">
                    <h3><span>الأدوات والأماكن الموجودة</span><small>الأساسية محفوظة دائماً — وأي أداة جديدة تقدر توقفها أو تشغلها</small></h3>
                    <div class="table-wrap">
                        <table><thead><tr><th>الأداة / المكان</th><th>عدد الحسابات</th><th>الشحن والتعبئة</th><th>الحالة</th></tr></thead><tbody id="setToolsTbody"></tbody></table>
                    </div>
                </div>
            </div>

            <!-- التبويب 2: الخدمات والعمليات -->
            <div class="set-pane" id="sp-services">
                <div class="set-hint">دي الأزرار اللي بتظهرلك في شاشة الإدخال السريع — تقدر تضيف خدمة جديدة وتحدد هتظهر تحت أي مكنة أو محفظة.</div>

                <div style="margin-bottom:13px;">
                    <button type="button" class="submit-btn is-sm" onclick="toggleSetBox('boxAddSrv')">+ إضافة خدمة جديدة</button>
                </div>

                <div class="table-card panel set-add-box" id="boxAddSrv">
                    <h3><span>+ إضافة خدمة جديدة</span><button type="button" class="act-btn" onclick="toggleSetBox('boxAddSrv',false)">إخفاء</button></h3>
                    <form onsubmit="createService(event)" class="amount-panel">
                        <div class="form-grid">
                            <div class="fg"><label>اسم الخدمة *</label><input type="text" id="srvName" class="small-input" placeholder="مثال: شحن عداد غاز / فاتورة WE" required></div>
                            <div class="fg"><label>تظهر تحت أي مكنة / محفظة؟</label><select id="srvScope" class="select-input"></select></div>
                            <div class="fg"><label>تصنيف الربح في التقارير *</label><select id="srvGroup" class="select-input" required></select></div>
                            <div class="fg"><label>العملية بتمشي إزاي؟</label>
                                <select id="srvFlow" class="select-input">
                                    <option value="out">العميل يدفع كاش ← والرصيد يتخصم من المكنة (فواتير / شحن)</option>
                                    <option value="in">الرصيد يزيد ع المكنة ← وأنا أسلم العميل كاش (معاش / سحب)</option>
                                    <option value="pos_sale">مشتريات كارت فيزا ← الرصيد يزيد ع المكنة فقط</option>
                                </select>
                            </div>
                            <div class="fg"><label>المكسب ينزل فين افتراضياً؟</label>
                                <select id="srvFeeMode" class="select-input">
                                    <option value="cash">كاش في الدرج</option>
                                    <option value="balance">رصيد على المكنة / المحفظة</option>
                                </select>
                            </div>
                            <div class="fg" style="display:flex;align-items:flex-end;gap:10px;">
                                <label style="display:flex;align-items:center;gap:5px;margin-bottom:8px;cursor:pointer;font-size:0.79rem;"><input type="checkbox" id="srvAllowCredit" checked> تسمح بالبيع الآجل</label>
                                <button type="submit" class="submit-btn is-sm" style="margin-right:auto;">✓ إضافة الخدمة</button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="table-card panel">
                    <h3><span>قائمة الخدمات الحالية</span><small>تقدر توقف أي خدمة مؤقتاً أو تحذفها</small></h3>
                    <div class="table-wrap">
                        <table><thead><tr><th>الخدمة</th><th>التصنيف</th><th>تظهر في</th><th>الطريقة</th><th>المكسب</th><th>آجل</th><th>الحالة</th><th></th></tr></thead><tbody id="setSrvTbody"></tbody></table>
                    </div>
                </div>
            </div>

            <!-- التبويب 3: المصروفات وتصنيفات الأرباح -->
            <div class="set-pane" id="sp-categories">
                <div class="set-hint">هنا بتحدد أسماء المصروفات اليومية (زي إيجار أو كهرباء) وتصنيفات الأرباح عشان تطلعلك مرتبة في التقارير.</div>
                <div class="groups-grid">
                    <div class="table-card panel">
                        <h3><span>بنود المصروفات</span><small>مربوطة بالفئة الرئيسية الثابتة لتجميع القوائم المحاسبية</small></h3>
                        <form onsubmit="createExpense(event)" style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
                            <select id="newExpGroup" class="select-input" style="min-width:165px;flex:1;" required></select>
                            <input type="text" id="newExpName" class="small-input" style="min-width:150px;flex:1;" placeholder="مثال: إنترنت / صيانة / نظافة" required>
                            <button type="submit" class="submit-btn is-sm">+ إضافة</button>
                        </form>
                        <div id="setExpWrap" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
                    </div>
                    <div class="table-card panel">
                        <h3><span>تصنيفات الأرباح في التقارير</span><small>لتجميع أرباح كل نوع لوحده</small></h3>
                        <form onsubmit="createGroup(event)" style="display:flex;gap:6px;margin-bottom:12px;">
                            <input type="text" id="newGrpName" class="small-input" placeholder="مثال: أقساط وتمويل / تذاكر" required>
                            <select id="newGrpColor" class="select-input" style="width:110px;">
                                <option value="blue">أزرق</option><option value="teal">مائي</option><option value="green">أخضر</option>
                                <option value="vf">نحاسي</option><option value="insta">رمادي</option><option value="rep">ذهبي</option>
                            </select>
                            <button type="submit" class="submit-btn is-sm">+ إضافة</button>
                        </form>
                        <div id="setGroupsWrap" style="display:flex;gap:6px;flex-wrap:wrap;"></div>
                    </div>
                </div>
            </div>

            <!-- التبويب 4: المحل والموظفين -->
            <div class="set-pane" id="sp-shop">
                <div class="set-hint">غيّر اسم المحل، أضف موظفين وحدد صلاحياتهم، أو صفّر بيانات التجربة لما تجهز تبدأ الشغل الفعلي.</div>
                <div class="groups-grid">
                    <div class="table-card panel">
                        <h3><span>بيانات المحل</span></h3>
                        <form onsubmit="saveShopInfo(event)">
                            <div class="fg" style="margin-bottom:8px;"><label>اسم المحل (يظهر في البرنامج وكشف الحساب المطبوع)</label><input type="text" id="siName" class="small-input" required></div>
                            <div class="fg" style="margin-bottom:10px;"><label>وصف مختصر</label><input type="text" id="siSub" class="small-input"></div>
                            <label style="display:flex;align-items:center;gap:7px;font-size:0.79rem;margin-bottom:12px;cursor:pointer;">
                                <input type="checkbox" id="siStaffEdit" checked>
                                <span>السماح للموظفة بتعديل عمليات اليوم فقط (مع تسجيل اسمها ووقتها تلقائياً)</span>
                            </label>
                            <button type="submit" class="submit-btn is-sm">✓ حفظ بيانات المحل</button>
                        </form>
                    </div>

                    <div class="table-card panel">
                        <h3><span>الموظفين والصلاحيات</span></h3>
                        <div class="table-wrap" style="margin-bottom:10px;">
                            <table><thead><tr><th>اسم الدخول</th><th>الاسم</th><th>الصلاحية</th><th>الحالة</th><th>إجراء</th></tr></thead><tbody id="setUsersTbody"></tbody></table>
                        </div>
                        <form onsubmit="saveNewUser(event)" style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
                            <input type="text" id="nuUser" class="small-input" placeholder="اسم الدخول (انجليزي)" required>
                            <input type="text" id="nuName" class="small-input" placeholder="الاسم الظاهر" required>
                            <input type="password" id="nuPass" class="small-input" placeholder="كلمة المرور (4+)" required>
                            <div style="display:flex;gap:5px;">
                                <select id="nuRole" class="select-input"><option value="staff">موظفة (شاشة اليوم)</option><option value="owner">مالك (كامل)</option></select>
                                <button type="submit" class="submit-btn is-sm">+ إضافة</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="table-card panel" style="border-right:4px solid #3c3a82;margin-bottom:12px;">
                    <h3><span>إعدادات eldaba AI</span><span class="badge b-gray" id="aiKeyStatusBadge">—</span></h3>
                    <p style="font-size:0.79rem;color:var(--muted);margin-bottom:10px;">يُحفظ مفتاح التشغيل داخل قاعدة البيانات على السيرفر فقط ولا يُرفع على GitHub. عند رفع التعديلات للسيرفر أو عند تجديد المفتاح، الصقه هنا واضغط حفظ.</p>
                    <form onsubmit="saveAiKey(event)" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <input type="password" id="siAiKey" class="small-input" style="flex:1;min-width:240px;" autocomplete="off" placeholder="الصق مفتاح تشغيل eldaba AI الجديد هنا...">
                        <button type="submit" class="submit-btn is-sm">✓ حفظ المفتاح</button>
                        <button type="button" class="act-btn" id="btnClearAiKey" style="display:none;" onclick="clearAiKey()">إزالة المفتاح المحفوظ</button>
                    </form>
                </div>

                <div class="table-card panel" style="border-right:4px solid var(--red);">
                    <h3 style="color:var(--red);"><span>تصفير العمليات والبدء من جديد</span></h3>
                    <p style="font-size:0.8rem;color:var(--muted);margin-bottom:10px;">يمسح جميع العمليات والأرصدة ويُعيد الحسابات إلى الصفر — مع الحفاظ على المكن والمحافظ والخدمات والمستخدمين كما هم.</p>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" class="submit-btn is-sm is-danger" onclick="startFresh()">تصفير جميع العمليات والأرصدة</button>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <nav class="mobile-nav">
        <button class="m-btn active" data-v="home" onclick="go('home')"><svg class="ic"><use href="#i-home"/></svg><span>الأرصدة</span></button>
        <button class="m-btn" data-v="today" onclick="go('today')"><svg class="ic"><use href="#i-cal"/></svg><span>النهارده</span></button>
        <button class="m-btn" data-v="entry" onclick="go('entry')"><svg class="ic"><use href="#i-bolt"/></svg><span>إدخال</span></button>
        <button class="m-btn" data-v="debts" onclick="go('debts')"><svg class="ic"><use href="#i-clock"/></svg><span>الآجل</span></button>
        <button class="m-btn" data-v="transfer" onclick="go('transfer')"><svg class="ic"><use href="#i-swap"/></svg><span>تسوية</span></button>
        <button class="m-btn" data-v="log" onclick="go('log')"><svg class="ic"><use href="#i-list"/></svg><span>السجل</span></button>
        <button class="m-btn owner-only" data-v="reports" onclick="go('reports')"><svg class="ic"><use href="#i-chart"/></svg><span>تقارير</span></button>
        <button class="m-btn owner-only" data-v="ledger" onclick="go('ledger')"><svg class="ic"><use href="#i-book"/></svg><span>القوائم</span></button>
        <button class="m-btn owner-only" data-v="settings" onclick="go('settings')"><svg class="ic"><use href="#i-cog"/></svg><span>إعدادات</span></button>
    </nav>

    <button class="fab no-print" onclick="newOp()">+ عملية جديدة</button>

    <!-- Sliding Full-Screen 4-Pillar Analytics Side Drawer (owner-only, visible on Reports tab) -->
    <div class="an-drawer-shell owner-only no-print" id="anDrawerShell">
        <div class="an-backdrop" onclick="toggleAnalyticsDrawer(false)" aria-hidden="true"></div>
        <div class="an-curtain-veil" aria-hidden="true"></div>
        <aside class="an-drawer" id="anDrawer">
            <div class="an-drawer-panel" id="anDrawerPanel" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="anDrawerHeading" inert>
                <div class="an-drawer-bar">
                    <div class="an-drawer-bar-inner">
                        <div class="an-drawer-top">
                            <div class="an-drawer-brand">
                                <span class="an-drawer-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M12 20V4M20 20v-7"/></svg></span>
                                <div class="an-head-title">
                                    <div class="an-title-row">
                                        <strong id="anDrawerHeading">التحليلات الذكية المبسطة (افهم شغلك في 4 خطوات)</strong>
                                        <span class="an-period-chip" id="anDrawerPeriod"></span>
                                    </div>
                                    <small>إجابات مباشرة من أرقامك الفعلية: إيه اللي حصل؟ ليه حصل؟ إيه المتوقع؟ وأعمل إيه دلوقتي؟</small>
                                </div>
                            </div>
                            <div class="an-drawer-actions">
                                <button type="button" class="ai-cta-btn" id="btnRunAiAnalyze" onclick="runAiAnalysis()"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 16l.9 2.1L22 19l-2.1.9L19 22l-.9-2.1L16 19l2.1-.9L19 16z"/></svg><span>حلل بال AI</span></button>
                                <button type="button" class="act-btn" id="btnAiSrcToggle" style="display:none;" onclick="toggleAnalyticsSource()">عرض الإحصائي الفوري</button>
                                <button type="button" class="an-close-btn" id="anCloseBtn" onclick="toggleAnalyticsDrawer(false)" aria-label="إغلاق التحليلات والعودة للتقارير">
                                    <span>رجوع للتقارير</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="filter-pills" id="anFocusPills">
                            <button type="button" class="f-pill active" data-af="all" onclick="setAnalyticsFocus('all')">عرض الأربعة معاً</button>
                            <button type="button" class="f-pill" data-af="desc" onclick="setAnalyticsFocus('desc')">1 · الوصفي</button>
                            <button type="button" class="f-pill" data-af="diag" onclick="setAnalyticsFocus('diag')">2 · التشخيصي</button>
                            <button type="button" class="f-pill" data-af="pred" onclick="setAnalyticsFocus('pred')">3 · التنبؤي</button>
                            <button type="button" class="f-pill" data-af="pres" onclick="setAnalyticsFocus('pres')">4 · التوجيهي</button>
                        </div>
                    </div>
                </div>
                <div class="an-drawer-scroll" id="anDrawerScroll">
                    <div class="an-drawer-inner">
                        <div id="rAiTopBanner" class="no-print"></div>
                        <div class="an-grid" id="rAnalyticsHub"></div>
                    </div>
                </div>
            </div>
            <div class="an-edge-rail" onclick="if(event.target===this && document.getElementById('anDrawerShell')?.classList.contains('is-open')) toggleAnalyticsDrawer(false)">
                <div class="an-edge-spine" aria-hidden="true"></div>
                <button type="button" class="an-edge-tab no-ripple" id="anEdgeTab" onclick="toggleAnalyticsDrawer()" aria-expanded="false" aria-controls="anDrawerPanel" aria-label="فتح التحليلات الأربعة" title="فتح التحليلات الأربعة">
                    <span class="an-edge-dots" aria-hidden="true">
                        <i style="background:#2dd4bf;"></i>
                        <i style="background:#60a5fa;"></i>
                        <i style="background:#c084fc;"></i>
                        <i style="background:#fbbf24;"></i>
                    </span>
                    <span class="an-edge-label">التحليلات</span>
                    <svg class="an-edge-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
            </div>
        </aside>
    </div>

    <!-- Floating eldaba AI Chatbot (owner-only, accessible from every screen) -->
    <button type="button" class="ai-bot-fab owner-only no-print" id="aiBotFab" onclick="toggleAiChat()" aria-label="فتح محادثة eldaba AI">
        <span class="ai-bot-fab-ic">
            <svg class="ic-spark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            <svg class="ic-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            <span class="ai-bot-fab-dot"></span>
        </span>
        <span dir="ltr">eldaba AI</span>
    </button>

    <section class="ai-chat-card owner-only no-print" id="aiChatWidget" aria-label="محادثة eldaba AI">
        <div class="ai-chat-head">
            <div class="ai-chat-brand">
                <span class="ai-brand-avatar" id="aiBrandAvatar" dir="ltr">AI</span>
                <div style="min-width:0;">
                    <div class="ai-chat-title" dir="ltr" style="text-align:right;">eldaba AI</div>
                    <div class="ai-chat-sub">مساعدك الذكي في إدارة المحل</div>
                </div>
            </div>
            <div class="ai-head-actions">
                <button type="button" class="ai-head-btn" id="btnClearAiChat" style="display:none;" onclick="clearAiChat()">جديدة</button>
                <button type="button" class="ai-head-btn is-ic" id="btnAiExpand" onclick="toggleAiChatWide()" title="تكبير أو تصغير النافذة" aria-label="تكبير أو تصغير النافذة"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg></button>
                <button type="button" class="ai-head-btn is-ic" onclick="toggleAiChat(false)" title="إغلاق" aria-label="إغلاق"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
            </div>
        </div>
        <div class="ai-chat-log" id="aiChatLog"></div>
        <div class="ai-chat-foot">
            <div class="ai-suggest-drawer" id="aiSuggestDrawer"></div>
            <div class="ai-chips" id="aiQuickChips" style="display:none;">
                <button type="button" class="ai-chip is-menu" id="btnAiSuggestToggle" onclick="toggleAiSuggestDrawer()">كل الاقتراحات</button>
                <button type="button" class="ai-chip" onclick="askAiPrompt(0,0)">مبيعات الشهر ده</button>
                <button type="button" class="ai-chip" onclick="askAiPrompt(3,0)">أداء الموظفين</button>
                <button type="button" class="ai-chip" onclick="askAiPrompt(1,0)">أسدّد لمين الأول؟</button>
                <button type="button" class="ai-chip" onclick="askAiPrompt(1,1)">أشحن أي مكنة؟</button>
                <button type="button" class="ai-chip" onclick="askAiPrompt(0,2)">أكتر خدمات مربحة</button>
                <button type="button" class="ai-chip" onclick="askAiPrompt(2,1)">العمليات الملغية</button>
            </div>
            <form class="ai-composer" onsubmit="event.preventDefault(); askEldabaAi();">
                <textarea id="aiQuestionInput" rows="1" maxlength="600" placeholder="اكتب رسالتك هنا..." oninput="autoResizeAiInput(this)" onkeydown="handleAiInputKey(event)"></textarea>
                <button type="submit" class="ai-send-btn" id="btnAskAi"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg><span>إرسال</span></button>
            </form>
        </div>
    </section>
</div>

<!-- ═══════════ MODALS ═══════════ -->
<div class="modal-bg" id="entryModal" onclick="if(event.target===this)closeModal('entryModal')">
    <div class="modal-card">
        <div class="modal-head"><span id="emTitle">تفاصيل القيد المحاسبي</span><button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('entryModal')">✕</button></div>
        <div class="modal-body" id="emBody"></div>
        <div class="modal-foot" id="emFoot"></div>
    </div>
</div>

<div class="modal-bg" id="settleDebtModal" onclick="if(event.target===this)closeModal('settleDebtModal')">
    <div class="modal-card">
        <div class="modal-head"><span id="sdTitle">تحصيل / سداد</span><button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('settleDebtModal')">✕</button></div>
        <form onsubmit="submitDebtSettle(event)">
            <div class="modal-body">
                <input type="hidden" id="sdId">
                <input type="hidden" id="sdPartyId">
                <input type="hidden" id="sdKind">
                <div id="sdInfo" style="background:var(--soft);padding:10px;border-radius:9px;margin-bottom:10px;font-size:0.82rem;"></div>
                <div class="fg" style="margin-bottom:9px;"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" inputmode="decimal" id="sdAmount" class="small-input" required></div>
                <div class="fg"><label id="sdAccLabel">الحساب *</label><select id="sdAccount" class="select-input" required></select></div>
                <div id="sdErr" style="color:var(--red);font-size:0.77rem;font-weight:700;margin-top:7px;"></div>
            </div>
            <div class="modal-foot">
                <button type="button" class="nav-right-btn" onclick="closeModal('settleDebtModal')">إلغاء</button>
                <button type="submit" class="submit-btn is-sm">✓ تأكيد وحفظ</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-bg" id="partyModal" onclick="if(event.target===this)closeModal('partyModal')">
    <div class="modal-card" style="max-width:780px;">
        <div class="modal-head">
            <span id="pmTitle">كشف حساب الطرف</span>
            <div style="display:flex;gap:8px;align-items:center;">
                <button type="button" class="nav-right-btn" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.35);color:#fff;padding:4px 10px;font-size:0.75rem;" onclick="printPartyStatement()"><svg class="ic"><use href="#i-print"/></svg> طباعة كشف الحساب</button>
                <button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('partyModal')">✕</button>
            </div>
        </div>
        <div class="modal-body">
            <div id="pmSummary" style="background:var(--soft);padding:10px 12px;border-radius:9px;margin-bottom:9px;font-size:0.83rem;"></div>
            <div style="display:flex;gap:7px;flex-wrap:wrap;align-items:center;margin-bottom:10px;padding:8px 10px;border:1px solid var(--line);border-radius:9px;background:#fff;">
                <span style="font-size:0.74rem;font-weight:700;color:var(--muted);">الفترة:</span>
                <input type="date" id="pmFrom" class="small-input" style="width:auto;padding:4px 7px;font-size:0.74rem;">
                <span style="font-size:0.72rem;color:var(--muted);">←</span>
                <input type="date" id="pmTo" class="small-input" style="width:auto;padding:4px 7px;font-size:0.74rem;">
                <label style="font-size:0.73rem;color:var(--muted);display:flex;align-items:center;gap:4px;cursor:pointer;">
                    <input type="checkbox" id="pmHideVoid" checked onchange="reloadPartyModal()"> إخفاء الملغي والعكسي
                </label>
                <button type="button" class="act-btn" onclick="reloadPartyModal()">عرض</button>
                <button type="button" class="act-btn" onclick="document.getElementById('pmFrom').value='';document.getElementById('pmTo').value='';reloadPartyModal()">من البداية</button>
            </div>
            <div id="pmBody"></div>
        </div>
        <div class="modal-foot" id="pmFoot">
            <button type="button" class="nav-right-btn" onclick="closeModal('partyModal')">إغلاق</button>
        </div>
    </div>
</div>

<datalist id="dlCustomers"></datalist>
<datalist id="dlReps"></datalist>

<div class="modal-bg" id="addDebtModal" onclick="if(event.target===this)closeModal('addDebtModal')">
    <div class="modal-card">
        <div class="modal-head"><span id="adTitle">إضافة بند</span><button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('addDebtModal')">✕</button></div>
        <form onsubmit="submitManualDebt(event)">
            <div class="modal-body">
                <input type="hidden" id="adKind">
                <div class="fg" style="margin-bottom:8px;"><label>الاسم / الجهة *</label><input type="text" id="adParty" list="dlCustomers" class="small-input" oninput="onCustNameInput('adParty','adPhone',null)" required></div>
                <div class="fg" style="margin-bottom:8px;"><label>الهاتف (اختياري)</label><input type="text" id="adPhone" class="small-input"></div>
                <div class="fg" style="margin-bottom:8px;"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" inputmode="decimal" id="adAmount" class="small-input" required></div>
                <div class="fg" style="margin-bottom:8px;"><label>البيان *</label><input type="text" id="adDesc" class="small-input" required></div>
                <div class="fg"><label id="adModeLabel">علاقة المبلغ بدرج الكاش</label>
                    <select id="adMode" class="select-input" onchange="syncAddDebtHint()">
                        <option value="book">حساب قديم (لا يؤثر على الكاش في الدرج الآن)</option>
                        <option value="cash">فلوس طالعة / داخلة درج الكاش دلوقتي</option>
                    </select>
                    <small id="adModeHint" style="display:block;color:var(--muted);font-size:0.72rem;margin-top:4px;"></small>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="nav-right-btn" onclick="closeModal('addDebtModal')">إلغاء</button>
                <button type="submit" class="submit-btn is-sm">✓ حفظ</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-bg" id="editAccModal" onclick="if(event.target===this)closeModal('editAccModal')">
    <div class="modal-card">
        <div class="modal-head"><span>تعديل حساب / ضبط الرصيد</span><button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('editAccModal')">✕</button></div>
        <form onsubmit="submitEditAcc(event)">
            <div class="modal-body">
                <input type="hidden" id="eaId">
                <div class="fg" style="margin-bottom:8px;"><label>الاسم *</label><input type="text" id="eaName" class="small-input" required></div>
                <div class="fg" style="margin-bottom:8px;"><label>الاسم المختصر *</label><input type="text" id="eaShort" class="small-input" required></div>
                <div class="fg" style="margin-bottom:8px;"><label>رقم المحفظة / الوصف</label><input type="text" id="eaMeta" class="small-input"></div>
                <div class="fg"><label>ضبط الرصيد الفعلي إلى (ج — اتركه كما هو بدون تغيير)</label><input type="number" step="0.01" min="0" inputmode="decimal" id="eaBal" class="small-input"></div>
                <small style="color:var(--muted);font-size:0.72rem;">أي تعديل في الرصيد يتم ضبطه تلقائياً مع رأس المال.</small>
            </div>
            <div class="modal-foot">
                <button type="button" class="nav-right-btn" onclick="closeModal('editAccModal')">إلغاء</button>
                <button type="submit" class="submit-btn is-sm">✓ حفظ التعديل</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-bg" id="editEntryModal" onclick="if(event.target===this)closeModal('editEntryModal')">
    <div class="modal-card">
        <div class="modal-head"><span id="eeTitle">تعديل العملية</span><button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('editEntryModal')">✕</button></div>
        <form onsubmit="submitEditEntry(event)">
            <div class="modal-body">
                <input type="hidden" id="eeId">
                <div id="eeMeta" style="background:var(--soft);padding:8px 11px;border-radius:9px;margin-bottom:10px;font-size:0.78rem;color:var(--muted);"></div>
                <div id="eeFields"></div>
                <div class="fg" style="margin-top:8px;"><label id="eeNoteLbl">ملاحظة العملية</label><input type="text" id="eeNote" class="small-input" placeholder="ملاحظة اختيارية"></div>
                <div class="fg" style="margin-top:8px;"><label>سبب التعديل (اختياري — يُحفَظ باسمك ووقتك)</label><input type="text" id="eeReason" class="small-input" placeholder="مثال: خطأ إدخال رقم / تصحيح حساب"></div>
                <div id="eeHistory" style="margin-top:10px;"></div>
                <div id="eeErr" style="color:var(--red);font-size:0.77rem;font-weight:700;margin-top:7px;"></div>
            </div>
            <div class="modal-foot">
                <button type="button" class="nav-right-btn" onclick="closeModal('editEntryModal')">إلغاء</button>
                <button type="submit" class="submit-btn is-sm" id="btnSaveEdit">✓ حفظ التعديل</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-bg" id="guideModal" onclick="if(event.target===this)closeGuideModal()">
    <div class="modal-card" style="max-width:820px;">
        <div class="modal-head">
            <span>ⓘ دليل استخدام النظام — الشرح التفاعلي (3D)</span>
            <button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeGuideModal()">✕</button>
        </div>
        <div class="modal-body">
            <div class="guide-stage" id="guideVideoStage">
                <div class="guide-play"><svg class="ic" style="width:24px;height:24px;"><use href="#i-play"/></svg></div>
                <div style="font-size:1rem;font-weight:800;margin-bottom:4px;">فيديو شرح النظام الكامل (3D Animation)</div>
                <div style="font-size:0.79rem;opacity:.88;max-width:440px;margin:0 auto;">جاري تحميل الفيديو التعريفي للنظام...</div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:7px;">
                <span style="font-size:0.8rem;font-weight:800;color:var(--accent-dark);">فصول الفيديو — اضغط على أي شاشة للانتقال إليها مباشرة:</span>
                <button type="button" class="act-btn" onclick="seekGuideVideo(0)">من البداية (0:00)</button>
            </div>
            <div class="guide-grid">
                <div class="guide-item" onclick="seekGuideVideo(16.5)"><b><span>1) الأرصدة ورأس المال</span><span class="g-time">0:16</span></b>متابعة رصيد كل ماكينة ومحفظة والدرج ورأس المال لحظياً.</div>
                <div class="guide-item" onclick="seekGuideVideo(32.6)"><b><span>2) إدخال سريع</span><span class="g-time">0:33</span></b>اختر المكان ← الحساب ← الخدمة وأدخل السعرين والباقي تلقائي.</div>
                <div class="guide-item" onclick="seekGuideVideo(50.5)"><b><span>3) الآجل والديون</span><span class="g-time">0:50</span></b>اعرف ما لك وما عليك واطبع كشف حساب A4 رسمي لكل شخص.</div>
                <div class="guide-item" onclick="seekGuideVideo(69.0)"><b><span>4) التحويل والسجل</span><span class="g-time">1:09</span></b>نقل الرصيد وسحب الأرباح والمصاريف وسجل التعديل والإلغاء.</div>
                <div class="guide-item" onclick="seekGuideVideo(86.9)"><b><span>5) التقارير والإعدادات</span><span class="g-time">1:27</span></b>أرباحك بالتفصيل ونمو رأس المال شهرياً وإضافة ماكينات وخدمات جديدة.</div>
                <div class="guide-item" onclick="seekGuideVideo(105.8)"><b><span>6) ملخص البداية</span><span class="g-time">1:46</span></b>الخلاصة السريعة لبداية عملك بدقة واتزان كامل.</div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="submit-btn is-sm" onclick="closeGuideModal()">فهمت — إغلاق</button>
        </div>
    </div>
</div>

<!-- Drill-down Modal for Accounting Numbers -->
<div class="modal-bg" id="accDrillModal" onclick="if(event.target===this)closeModal('accDrillModal')">
    <div class="modal-card" style="max-width:780px;">
        <div class="modal-head"><span id="adrTitle">تفاصيل البند</span><button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('accDrillModal')">✕</button></div>
        <div class="modal-body" id="adrBody"></div>
        <div class="modal-foot"><button type="button" class="nav-right-btn" onclick="closeModal('accDrillModal')">إغلاق</button></div>
    </div>
</div>

<!-- Reopen Closed Period / Adjusting Entry Modal -->
<div class="modal-bg" id="accActionModal" onclick="if(event.target===this)closeModal('accActionModal')">
    <div class="modal-card" style="max-width:540px;">
        <div class="modal-head"><span id="aamTitle">إجراء محاسبي</span><button style="background:none;border:none;color:#fff;font-size:1.1rem;cursor:pointer;" onclick="closeModal('accActionModal')">✕</button></div>
        <div class="modal-body" id="aamBody"></div>
    </div>
</div>

<!-- Animated Full-Screen Guide for Accounting Statements Tabs -->
<div class="li-overlay no-print" id="ledgerIntroOverlay" role="dialog" aria-modal="true" aria-labelledby="liTitle">
    <div class="li-beam" aria-hidden="true"></div>
    <div class="li-shell">
        <div class="li-head">
            <div>
                <div class="li-badge">دليل القوائم المحاسبية السريع</div>
                <h2 id="liTitle">كل تابة هنا بتجاوب على سؤال محدد في المحل</h2>
                <p>اضغط على أي كارت عشان تدخل عليه فوراً، أو اضغط «دخول للقوائم المحاسبية» عشان تكمل.</p>
            </div>
            <button type="button" class="li-close" onclick="closeLedgerIntro()" title="إغلاق">✕</button>
        </div>
        <div class="li-grid">
            <button type="button" class="li-card" onclick="pickLedgerIntroTab('pnl')">
                <div class="li-card-top">
                    <div class="li-card-title"><span class="li-num">1</span><span>الأرباح والخسائر</span></div>
                    <span class="li-tag">أساسية</span>
                </div>
                <div class="li-what">بتحسبلك <b>إجمالي الإيرادات والعمولات − المصروفات = صافي الربح</b>، وتوريك كام منه اتحصّل فعلاً وكام لسه آجل.</div>
                <div class="li-need"><b>هتحتاجها في إيه:</b> تعرف إنت كسبت ولا خسرت كام في اليوم أو الأسبوع أو الشهر.</div>
                <div class="li-go">افتح الأرباح والخسائر ←</div>
            </button>
            <button type="button" class="li-card" onclick="pickLedgerIntroTab('cashflow')">
                <div class="li-card-top">
                    <div class="li-card-title"><span class="li-num">2</span><span>التدفقات النقدية</span></div>
                    <span class="li-tag">أساسية</span>
                </div>
                <div class="li-what">بتوريك حركة <b>الفلوس الفعلية</b> اللي دخلت (+) أو خرجت (−) من الدرج والمكن والمحافظ بند ببند.</div>
                <div class="li-need"><b>هتحتاجها في إيه:</b> تعرف الكاش اللي في إيدك راح فين وجيه منين بعيداً عن الآجل.</div>
                <div class="li-go">افتح التدفقات النقدية ←</div>
            </button>
            <button type="button" class="li-card" onclick="pickLedgerIntroTab('balancesheet')">
                <div class="li-card-top">
                    <div class="li-card-title"><span class="li-num">3</span><span>المركز المالي والمؤشرات</span></div>
                    <span class="li-tag">أساسية</span>
                </div>
                <div class="li-what">بتجمعلك <b>اللي معاك وليك</b> قدام <b>اللي عليك وحقك الصافي</b> + أكتر خدمات بتكسب وأكتر مصاريف بتسحب فلوس.</div>
                <div class="li-need"><b>هتحتاجها في إيه:</b> تطمّن آخر الشهر على صحة المحل وصافي حقك الفعلي فيه.</div>
                <div class="li-go">افتح المركز المالي ←</div>
            </button>
            <button type="button" class="li-card is-plan" onclick="pickLedgerIntroTab('budget')">
                <div class="li-card-top">
                    <div class="li-card-title"><span class="li-num">4</span><span>الموازنة والسيولة</span></div>
                    <span class="li-tag">تخطيط</span>
                </div>
                <div class="li-what">بتحط فيها <b>هدف شهري للإيرادات وسقف للمصاريف</b> وتقارنهم بالفعلي + توقع السيولة للـ 12 شهر الجايين.</div>
                <div class="li-need"><b>هتحتاجها في إيه:</b> تخطط للشهور الجاية وتاخد تنبيه لو مصروف معين عدّى السقف.</div>
                <div class="li-go">افتح الموازنة والسيولة ←</div>
            </button>
            <button type="button" class="li-card is-plan" onclick="pickLedgerIntroTab('periods')">
                <div class="li-card-top">
                    <div class="li-card-title"><span class="li-num">5</span><span>الشجرة وقفل الفترات</span></div>
                    <span class="li-tag">تنظيم وقفل</span>
                </div>
                <div class="li-what">فيها <b>قفل الشهور</b> اللي راجعتها + <b>كل حسابات المحل وأرصدتها</b> مجمعة تحت كل حساب رئيسي.</div>
                <div class="li-need"><b>هتحتاجها في إيه:</b> تقفل الشهر عشان محدش يعدّل فيه غلط، أو تفتح كشف حساب أي بند.</div>
                <div class="li-go">افتح الشجرة والفترات ←</div>
            </button>
            <button type="button" class="li-card is-plan" onclick="pickLedgerIntroTab('entries')">
                <div class="li-card-top">
                    <div class="li-card-title"><span class="li-num">6</span><span>القيود واليوميات</span></div>
                    <span class="li-tag">مراجعة</span>
                </div>
                <div class="li-what">ده <b>دفتر التفاصيل الكامل</b> لكل حركة وقيد اتسجل في السيستم بالتاريخ والوقت والمستخدم.</div>
                <div class="li-need"><b>هتحتاجها في إيه:</b> لو عايز تراجع عملية معينة أو تتابع كشف حساب بند بالتفصيل.</div>
                <div class="li-go">افتح القيود واليوميات ←</div>
            </button>
        </div>
        <div class="li-foot">
            <label class="li-opt">
                <input type="checkbox" id="liDontShowChk" onchange="setLedgerIntroHide(this.checked)">
                <span>عدم الإظهار تلقائياً مرة تانية (تقدر تفتحه في أي وقت من زرار «دليل التابات»)</span>
            </label>
            <button type="button" class="li-enter-btn" onclick="closeLedgerIntro()">دخول للقوائم المحاسبية ←</button>
        </div>
    </div>
</div>

<div class="toast-box" id="toast"></div>
<div id="printStatementArea" class="stmt-doc"></div>

<script>
let CSRF = <?= json_encode($csrf) ?>;
let APP = { user: null, accounts: [], groups: [], services: [], parties: [], summary: {}, today_recent: [], shop_name: '', shop_subtitle: '' };
let st = { cat: null, accountId: null, op: null, service: null, sub: null, feeMode: 'cash', isCredit: false, repPartyId: null };
let logDateMode = 'today', logCat = 'all', logTimer = null;
let repPeriod = '7', ledgerSub = 'pnl', debtsViewMode = 'party', trFromId = null, trToId = null;

const r2 = n => Math.round((Number(n || 0) + Number.EPSILON) * 100) / 100;
const fmt = n => r2(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const esc = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
const fmtDt = s => s ? String(s).slice(0, 16).replace(' ', ' · ') : '';

const CATS = {
    comp:['مكنة الشركة','blue'], shop:['مكنة المحل','teal'], vf:['فودافون كاش','vf'],
    insta:['إنستاباي','insta'], pool:['الحساب المجمع','insta'], rep:['المندوب','rep'],
    cash:['الخزنة','green'], transfer:['تحويل / تسوية','insta'], debt:['تحصيل / سداد','rep']
};

// ═══════════ Sound, Notifications & Anti-Duplicate Guards ═══════════
let soundEnabled = localStorage.getItem('fp_sound_on') !== '0';
let audioCtx = null;
const activePostActions = new Set();

function newReqKey() {
    if (window.crypto?.randomUUID) return 'rk_' + crypto.randomUUID().replace(/-/g, '').slice(0, 24);
    return 'rk_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 12);
}

async function getAudioCtx() {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return null;
    if (!audioCtx) audioCtx = new Ctx();
    if (audioCtx.state === 'suspended') {
        try { await audioCtx.resume(); } catch (e) {}
    }
    return audioCtx;
}

// Unlock audio on first click/tap anywhere
document.addEventListener('pointerdown', () => { getAudioCtx(); }, { once: true, passive: true });

async function playSound(kind = 'success') {
    if (!soundEnabled) return;
    try {
        const ctx = await getAudioCtx();
        if (!ctx) return;

        // Tactile micro-sounds for buttons, tiles, boxes, tabs, modals & quick chips (plus cash-bell chimes)
        const isMicro = ['tap','tile','nav','modal','tick'].includes(kind);
        if (isMicro) {
            const now = performance.now();
            if (playSound._lastMicro && now - playSound._lastMicro < 42) return;
            playSound._lastMicro = now;
            const t0 = ctx.currentTime + 0.002;
            const g = ctx.createGain();
            g.connect(ctx.destination);
            const osc = ctx.createOscillator();
            if (kind === 'tile') {
                // Warm marimba/bubble pop for any card, tile, or box click
                osc.type = 'sine';
                osc.frequency.setValueAtTime(520, t0);
                osc.frequency.exponentialRampToValueAtTime(790, t0 + 0.055);
                g.gain.setValueAtTime(0.001, t0);
                g.gain.linearRampToValueAtTime(0.17, t0 + 0.008);
                g.gain.exponentialRampToValueAtTime(0.0008, t0 + 0.095);
                osc.connect(g);
                osc.start(t0); osc.stop(t0 + 0.105);
                // Soft harmonic sparkle
                const o2 = ctx.createOscillator(), g2 = ctx.createGain();
                o2.type = 'triangle';
                o2.frequency.setValueAtTime(1040, t0 + 0.01);
                o2.frequency.exponentialRampToValueAtTime(1320, t0 + 0.06);
                g2.gain.setValueAtTime(0.001, t0 + 0.01);
                g2.gain.linearRampToValueAtTime(0.055, t0 + 0.018);
                g2.gain.exponentialRampToValueAtTime(0.0008, t0 + 0.085);
                o2.connect(g2); g2.connect(ctx.destination);
                o2.start(t0 + 0.01); o2.stop(t0 + 0.095);
            } else if (kind === 'nav') {
                // Smooth two-tone airy glide for switching screens/tabs
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(440, t0);
                osc.frequency.exponentialRampToValueAtTime(680, t0 + 0.075);
                g.gain.setValueAtTime(0.001, t0);
                g.gain.linearRampToValueAtTime(0.14, t0 + 0.009);
                g.gain.exponentialRampToValueAtTime(0.0008, t0 + 0.115);
                osc.connect(g);
                osc.start(t0); osc.stop(t0 + 0.125);
            } else if (kind === 'modal') {
                // Soft crystal chime when opening a modal
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, t0);
                osc.frequency.exponentialRampToValueAtTime(880, t0 + 0.09);
                g.gain.setValueAtTime(0.001, t0);
                g.gain.linearRampToValueAtTime(0.13, t0 + 0.01);
                g.gain.exponentialRampToValueAtTime(0.0008, t0 + 0.14);
                osc.connect(g);
                osc.start(t0); osc.stop(t0 + 0.15);
            } else if (kind === 'tick') {
                // Crisp subtle click for quick amount chips & checkboxes
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(880, t0);
                osc.frequency.exponentialRampToValueAtTime(620, t0 + 0.025);
                g.gain.setValueAtTime(0.001, t0);
                g.gain.linearRampToValueAtTime(0.11, t0 + 0.003);
                g.gain.exponentialRampToValueAtTime(0.0008, t0 + 0.036);
                osc.connect(g);
                osc.start(t0); osc.stop(t0 + 0.045);
            } else {
                // Pleasant tactile button pop ('tap')
                osc.type = 'sine';
                osc.frequency.setValueAtTime(600, t0);
                osc.frequency.exponentialRampToValueAtTime(410, t0 + 0.042);
                g.gain.setValueAtTime(0.001, t0);
                g.gain.linearRampToValueAtTime(0.13, t0 + 0.005);
                g.gain.exponentialRampToValueAtTime(0.0008, t0 + 0.058);
                osc.connect(g);
                osc.start(t0); osc.stop(t0 + 0.068);
            }
            return;
        }

        // Compressor + Master Gain for crisp, loud POS speaker output without clipping
        const comp = ctx.createDynamicsCompressor();
        comp.threshold.setValueAtTime(-12, ctx.currentTime);
        comp.ratio.setValueAtTime(6, ctx.currentTime);
        const master = ctx.createGain();
        master.gain.setValueAtTime(1.55, ctx.currentTime);
        master.connect(comp);
        comp.connect(ctx.destination);

        // Classic bright "Ding-Ding!" cash-bell chime for success; strong alerts for warn/error
        const notes = kind === 'success'
            ? [
                [880.00,  0.00, 0.14, 'triangle', 0.45],
                [1318.51, 0.00, 0.18, 'sine',     0.65],
                [2637.02, 0.00, 0.12, 'sine',     0.22],
                [1108.73, 0.11, 0.34, 'triangle', 0.45],
                [1760.00, 0.11, 0.42, 'sine',     0.70],
                [3520.00, 0.11, 0.25, 'sine',     0.24],
              ]
            : kind === 'warn'
            ? [[660, 0.00, 0.13, 'triangle', 0.55], [660, 0.16, 0.15, 'triangle', 0.55]]
            : [[290, 0.00, 0.15, 'sawtooth', 0.38], [210, 0.16, 0.24, 'sawtooth', 0.42]];

        const t0 = ctx.currentTime + 0.01;
        for (const [freq, off, dur, type, vol] of notes) {
            const osc = ctx.createOscillator(), g = ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, t0 + off);
            g.gain.setValueAtTime(0.001, t0 + off);
            g.gain.linearRampToValueAtTime(vol, t0 + off + 0.012);
            g.gain.exponentialRampToValueAtTime(0.0008, t0 + off + dur);
            osc.connect(g);
            g.connect(master);
            osc.start(t0 + off);
            osc.stop(t0 + off + dur + 0.03);
        }
    } catch (e) {}
}

function syncSoundBtn() {
    const b = document.getElementById('btnSound');
    if (!b) return;
    b.innerHTML = `<svg class="ic"><use href="#${soundEnabled ? 'i-vol' : 'i-mute'}"/></svg>`;
    b.title = soundEnabled ? 'الصوت مفعّل (اضغط للكتم)' : 'الصوت مكتوم (اضغط للتفعيل)';
}

function toggleSound() {
    soundEnabled = !soundEnabled;
    localStorage.setItem('fp_sound_on', soundEnabled ? '1' : '0');
    syncSoundBtn();
    if (soundEnabled) {
        playSound('success');
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().catch(() => {});
        }
        toast('تم تفعيل أصوات الأزرار والتنبيهات');
    } else {
        toast('تم كتم جميع الأصوات');
    }
}

// ═══ GLOBAL RIPPLE, TACTILE SOUND, STAGGER REVEAL & SMOOTH COUNT-UP ENGINE ═══
const FX_REDUCED = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const FX_BOX_SEL = '.tile, .sub-tile, .hero-box, .day-kpi, .day-mini-stat, .an-stat, .an-proj, .group-card, .guide-item, .brief-item, .bal-row, .day-srv-row, .eq-chip';
const FX_BTN_SEL = 'button, .nav-tab, .m-btn, .f-pill, .dq-pill, .act-btn, .day-btn, .submit-btn, .del-btn, .set-tab, .new-op, .fab, .brand, .nav-right-btn';

function spawnRipple(el, clientX, clientY) {
    if (!el || FX_REDUCED() || document.body.classList.contains('is-printing-stmt')) return;
    if (el.disabled || el.classList.contains('no-ripple')) return;
    const cs = getComputedStyle(el);
    if (cs.position === 'static') el.classList.add('fx-ripple-host');
    const rect = el.getBoundingClientRect();
    if (rect.width < 12 || rect.height < 12) return;
    const size = Math.max(rect.width, rect.height) * 0.72;
    const span = document.createElement('span');
    const isLight = !el.classList.contains('is-dark') && !el.classList.contains('submit-btn') && !el.classList.contains('new-op')
        && !el.classList.contains('fab') && !el.classList.contains('active') && !el.classList.contains('is-primary')
        && !el.classList.contains('is-cta') && !el.classList.contains('nav-tab');
    span.className = 'fx-ripple' + (isLight ? ' is-dark-ink' : '');
    span.style.width = span.style.height = size + 'px';
    span.style.left = (clientX - rect.left) + 'px';
    span.style.top  = (clientY - rect.top) + 'px';
    el.appendChild(span);
    setTimeout(() => span.remove(), 540);
}

function triggerTapPop(el) {
    if (!el || FX_REDUCED()) return;
    el.classList.remove('fx-tap-pop');
    void el.offsetWidth;
    el.classList.add('fx-tap-pop');
    clearTimeout(el._popTimer);
    el._popTimer = setTimeout(() => el.classList.remove('fx-tap-pop'), 290);
}

// Single lightweight delegated pointerdown listener for ALL buttons, tiles & boxes
document.addEventListener('pointerdown', (ev) => {
    if (ev.button && ev.button !== 0) return;
    const raw = ev.target;
    if (!raw || !(raw instanceof Element)) return;
    if (raw.closest('#btnSound, video, .modal-bg:not(.open)')) return;

    // Checkboxes & radio toggles -> crisp tick
    if (raw.matches('input[type="checkbox"], input[type="radio"]') || raw.closest('label')?.querySelector('input[type="checkbox"], input[type="radio"]')) {
        playSound('tick');
        return;
    }

    const btn = raw.closest(FX_BTN_SEL);
    const box = raw.closest(FX_BOX_SEL);
    const target = btn || box;
    if (!target || target.disabled) return;

    // Pick matched tactile sound
    if (target.matches('.nav-tab, .m-btn, .new-op, .fab, .brand')) {
        playSound('nav');
    } else if (target.closest('.quick-chips')) {
        playSound('tick');
    } else if (target.matches('#anEdgeTab, #anCloseBtn')) {
        // Sound handled once inside toggleAnalyticsDrawer()
    } else if (target.matches('#btnGuide')) {
        playSound('modal');
    } else if (box && (!btn || btn.matches('.tile, .sub-tile'))) {
        playSound('tile');
    } else {
        playSound('tap');
    }

    spawnRipple(target, ev.clientX, ev.clientY);
    if (target.matches('.tile, .sub-tile, .hero-box, .day-kpi, .day-mini-stat, .guide-item, .brief-item, .f-pill, .dq-pill, .quick-chips button')) {
        triggerTapPop(target);
    }
}, { passive: true });

// Format animated numeric value preserving original decimals, commas & leading sign
function formatCountVal(val, decimals, useCommas, signChar) {
    const fixed = Math.abs(val).toFixed(decimals);
    let out = fixed;
    if (useCommas) {
        const parts = fixed.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        out = parts.join('.');
    }
    if (signChar && Math.abs(val) > 0.0001) return signChar + out;
    return out;
}

function animateTextNodeNumber(node, duration = 660) {
    const orig = node.nodeValue;
    if (!orig) return;
    // Skip ISO dates (2026-12-09), times (03:45), or phone numbers (010xxxxxxxx)
    if (/\d{4}-\d{2}-\d{2}|\d{2}:\d{2}|01[0125]\d{7}/.test(orig)) return;
    const match = orig.match(/([+\-−]?)(\d{1,3}(?:,\d{3})+|\d+)(\.\d+)?/);
    if (!match) return;

    const full = match[0];
    const signChar = match[1] || '';
    const intRaw = match[2];
    const decRaw = match[3] || '';
    const targetNum = parseFloat(intRaw.replace(/,/g, '') + decRaw);
    if (!Number.isFinite(targetNum) || targetNum === 0) return;

    const decimals = decRaw ? decRaw.length - 1 : 0;
    const useCommas = intRaw.includes(',') || targetNum >= 1000;
    const prefix = orig.slice(0, match.index);
    const suffix = orig.slice(match.index + full.length);

    if (node._fxRaf) cancelAnimationFrame(node._fxRaf);
    const startTime = performance.now();
    const startVal = 0;

    const step = (now) => {
        if (!node.isConnected) return;
        const p = Math.min(1, (now - startTime) / duration);
        // Smooth easeOutExpo curve so numbers speed up then settle gently
        const eased = p >= 1 ? 1 : 1 - Math.pow(2, -10 * p);
        if (p >= 1) {
            node.nodeValue = orig; // Guarantee 100% exact original final string
            node._fxRaf = 0;
            const pe = node.parentElement;
            if (pe && pe.matches('.hero-val, .dk-val, .group-total, .sub-bal')) {
                pe.classList.remove('fx-num-done');
                void pe.offsetWidth;
                pe.classList.add('fx-num-done');
                setTimeout(() => pe.classList.remove('fx-num-done'), 340);
            }
            return;
        }
        const cur = startVal + (targetNum - startVal) * eased;
        node.nodeValue = prefix + formatCountVal(cur, decimals, useCommas, signChar) + suffix;
        node._fxRaf = requestAnimationFrame(step);
    };
    node.nodeValue = prefix + formatCountVal(0, decimals, useCommas, '') + suffix;
    node._fxRaf = requestAnimationFrame(step);
}

const FX_NUM_SEL = [
    '.hero-val',
    '.dk-val',
    '.day-mini-stat strong',
    '.group-total',
    '.sub-bal',
    '.eq-chip',
    '.bal-foot span:last-child',
    '.bal-row b',
    '.bal-row.is-hi span:last-child',
    '.day-srv-row .maskable',
    '.an-stat strong',
    '.an-proj-v',
    '#step1Tiles .tile-sub',
].join(', ');

function animateNumbersIn(root, duration = 660) {
    if (!root || FX_REDUCED() || document.body.classList.contains('is-printing-stmt')) return;
    const els = root.querySelectorAll(FX_NUM_SEL);
    els.forEach((el, idx) => {
        // Walk direct text nodes and <span dir="ltr"> children only (preserve <span class="cur">ج</span>)
        const nodes = [];
        el.childNodes.forEach(cn => {
            if (cn.nodeType === 3 && /\d/.test(cn.nodeValue || '')) nodes.push(cn);
            else if (cn.nodeType === 1 && cn.matches('span[dir="ltr"], b') && !cn.classList.contains('cur')) {
                cn.childNodes.forEach(sn => {
                    if (sn.nodeType === 3 && /\d/.test(sn.nodeValue || '')) nodes.push(sn);
                });
            }
        });
        if (!nodes.length) return;
        const d = Math.min(820, duration + Math.min(idx, 6) * 28);
        animateTextNodeNumber(nodes[0], d);
    });
}

function staggerReveal(root, { cards = true, rows = true } = {}) {
    if (!root || FX_REDUCED() || document.body.classList.contains('is-printing-stmt')) return;
    if (cards) {
        const cardEls = root.querySelectorAll('.hero-box, .day-kpi, .an-card, .group-card, .day-box, .table-card, .brief-card, .bal-side, .day-story, .day-bar, .eq-bar, .entry-card, .staff-strip, .je-card');
        cardEls.forEach((el, i) => {
            if (i > 18) return;
            el.classList.remove('fx-stagger-in');
            el.style.animationDelay = '';
            void el.offsetWidth;
            el.style.animationDelay = (i * 32) + 'ms';
            el.classList.add('fx-stagger-in');
            clearTimeout(el._fxStagT);
            el._fxStagT = setTimeout(() => {
                el.classList.remove('fx-stagger-in');
                el.style.animationDelay = '';
            }, 460 + i * 32);
        });
    }
    if (rows) {
        const rowEls = root.querySelectorAll('tbody tr');
        rowEls.forEach((tr, i) => {
            if (i > 16) return;
            tr.classList.remove('fx-row-in');
            tr.style.animationDelay = '';
            void tr.offsetWidth;
            tr.style.animationDelay = (40 + i * 18) + 'ms';
            tr.classList.add('fx-row-in');
            clearTimeout(tr._fxRowT);
            tr._fxRowT = setTimeout(() => {
                tr.classList.remove('fx-row-in');
                tr.style.animationDelay = '';
            }, 380 + i * 18);
        });
    }
}

function animateTilesCascade(wrap) {
    if (!wrap || FX_REDUCED()) return;
    wrap.querySelectorAll('.tile').forEach((el, i) => {
        if (i > 16) return;
        el.classList.remove('fx-stagger-in');
        el.style.animationDelay = '';
        void el.offsetWidth;
        el.style.animationDelay = (i * 26) + 'ms';
        el.classList.add('fx-stagger-in');
        clearTimeout(el._fxStagT);
        el._fxStagT = setTimeout(() => {
            el.classList.remove('fx-stagger-in');
            el.style.animationDelay = '';
        }, 420 + i * 26);
    });
}

function animateActiveView(viewId, opts = {}) {
    const root = typeof viewId === 'string' ? document.getElementById('v-' + viewId) : viewId;
    if (!root || !root.classList.contains('active')) return;
    const now = performance.now();
    if (root._fxLastRun && now - root._fxLastRun < 120) return;
    root._fxLastRun = now;
    staggerReveal(root, opts);
    animateNumbersIn(root, opts.duration || 680);
}

function toast(msg, isErr = false, isOk = false) {
    const el = document.getElementById('toast');
    el.textContent = msg;
    el.className = 'toast-box show' + (isErr ? ' is-err' : isOk ? ' is-ok' : '');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => el.classList.remove('show'), isOk ? 3600 : 3000);
    if (isErr) playSound('error');
}

function notifyDone(msg, title = 'تمت العملية بنجاح') {
    playSound('success');
    toast(msg, false, true);
    if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
        try { new Notification(title, { body: msg }); } catch (e) {}
    }
}

async function runLocked(target, fn) {
    const el = target && target.nodeType ? target : null;
    if (el && el.dataset.busy === '1') return;
    const btns = el ? (el.matches('button') ? [el] : [...el.querySelectorAll('button[type="submit"]')]) : [];
    if (el) el.dataset.busy = '1';
    btns.forEach(b => { b._wasDisabled = b.disabled; b.disabled = true; });
    const reqKey = newReqKey();
    try {
        return await fn(reqKey);
    } finally {
        if (el) delete el.dataset.busy;
        btns.forEach(b => { b.disabled = Boolean(b._wasDisabled); delete b._wasDisabled; });
    }
}

async function api(action, opts = {}) {
    const method = opts.method || 'GET';
    const qs = new URLSearchParams({ action, ...(opts.params || {}) }).toString();
    const fetchOpts = { method, credentials: 'same-origin', headers: {} };
    let bodyObj = opts.body ? { ...opts.body } : null;

    if (method === 'POST') {
        if (activePostActions.has(action)) {
            throw new Error('جاري تنفيذ العملية بالفعل — انتظر لحظة...');
        }
        activePostActions.add(action);
        if (bodyObj && !bodyObj.request_key && !['login', 'logout'].includes(action)) {
            bodyObj.request_key = newReqKey();
        }
        fetchOpts.headers['Content-Type'] = 'application/json';
        fetchOpts.headers['X-CSRF-Token'] = CSRF;
        fetchOpts.body = JSON.stringify(bodyObj || {});
    }

    try {
        const resp = await fetch('./api.php?' + qs, fetchOpts);
        const data = await resp.json().catch(() => ({ ok: false, error: 'استجابة غير صالحة من السيرفر.' }));
        if (resp.status === 401 && data.auth_required) {
            toggleAnalyticsDrawer(false, { silent: true });
            document.body.classList.remove('is-auth');
            throw new Error(data.error || 'يرجى تسجيل الدخول');
        }
        if (resp.status === 409 && data.confirm_duplicate && bodyObj && !bodyObj.force_repeat) {
            playSound('warn');
            if (confirm(data.error)) {
                activePostActions.delete(action);
                return await api(action, {
                    ...opts,
                    body: { ...bodyObj, force_repeat: true, request_key: newReqKey() },
                });
            }
            const cancelErr = new Error('تم إلغاء تكرار العملية.');
            cancelErr.isCancel = true;
            throw cancelErr;
        }
        if (!resp.ok || !data.ok) {
            throw new Error(data.error || 'حدث خطأ أثناء التنفيذ.');
        }
        if (data.csrf_token) CSRF = data.csrf_token;
        return data;
    } finally {
        if (method === 'POST') activePostActions.delete(action);
    }
}

const activeTools = () => (APP.tools || []).filter(t => Number(t.is_active) === 1);
const toolBySlug = sl => (APP.tools || []).find(t => t.slug === sl);
const repParties = () => (APP.parties || []).filter(p => p.kind === 'rep');
const nonRepParties = () => (APP.parties || []).filter(p => p.kind !== 'rep');
const accById = id => APP.accounts.find(a => a.id === Number(id));
const accBySlug = sl => APP.accounts.find(a => a.slug === sl);
const accsByGroup = g => APP.accounts.filter(a => a.ui_group === g);
const sumGroup = g => r2(accsByGroup(g).reduce((a, x) => a + x.balance, 0));
const opAccounts = () => APP.accounts.filter(a => a.type === 'asset' && !['cash','recv','group','fixed'].includes(a.ui_group));
const allOpWithCash = () => [accBySlug('cash'), ...opAccounts()].filter(Boolean);
const catInfo = c => CATS[c] || (toolBySlug(c) ? [toolBySlug(c).name, toolBySlug(c).color] : [c || 'عملية', 'gray']);
const catBadge = c => { const [t, cl] = catInfo(c); return `<span class="badge b-${cl}">${esc(t)}</span>`; };
const profitBadge = t => t.profit_cash > 0 ? `<span class="badge b-green">${fmt(t.profit_cash)} كاش</span>`
    : t.profit_bal > 0 ? `<span class="badge b-blue">${fmt(t.profit_bal)} رصيد</span>`
    : t.profit_credit > 0 ? `<span class="badge b-rep">${fmt(t.profit_credit)} آجل</span>` : '—';
const editBadge = t => {
    if (!t.edited_at) return '';
    const isVoid = t.status === 'voided';
    const lastLine = String(t.edit_log || '').split('\n').filter(Boolean).pop() || '';
    return `<div><span class="edit-tag ${isVoid ? 'is-void' : ''}" title="${esc(lastLine)}">${isVoid ? '✕ أُلغي' : '✎ عُدِّل'} · ${esc(t.editor_name || 'مستخدم')} · ${esc(fmtDt(t.edited_at))}</span></div>`;
};
const auditLogHtml = (text, title = 'سجل التعديلات') => {
    const lines = String(text || '').split('\n').map(x => x.trim()).filter(Boolean);
    if (!lines.length) return '';
    return `<div class="audit-box"><b>${esc(title)} (${lines.length}):</b><ul>${lines.map(l => `<li>${esc(l)}</li>`).join('')}</ul></div>`;
};
const effectsHtml = list => (list || []).map(ef => {
    const cls = ['recv','pay'].includes(ef.ui_group) ? 'b-rep' : (ef.dir === 'up' ? 'b-green' : 'b-red');
    return `<span class="badge ${cls}">${esc(ef.name)} ${ef.dir === 'up' ? '↑' : '↓'} ${fmt(ef.amount)}</span>`;
}).join(' ');
const closeModal = id => document.getElementById(id).classList.remove('open');

// ═══════════ Auth ═══════════
function fillLogin(u, p) { document.getElementById('loginUser').value = u; document.getElementById('loginPass').value = p; }

function resetLogFilters() {
    logDateMode = 'today'; logCat = 'all';
    const q = document.getElementById('logSearch'); if (q) q.value = '';
    document.querySelectorAll('#logDatePills .f-pill').forEach(el => el.classList.toggle('active', el.dataset.ld === 'today'));
    document.querySelectorAll('#logCatPills .f-pill').forEach(el => el.classList.toggle('active', el.dataset.f === 'all'));
}

async function submitLogin(e) {
    e.preventDefault();
    const err = document.getElementById('loginErr'); err.textContent = '';
    const btn = document.getElementById('btnLogin'); btn.disabled = true;
    try {
        await api('login', { method: 'POST', body: { username: document.getElementById('loginUser').value.trim(), password: document.getElementById('loginPass').value } });
        resetLogFilters();
        await refreshBootstrap();
        document.body.classList.add('is-auth');
        go('home');
        toast(`أهلاً بك يا ${APP.user.display_name}`);
    } catch (ex) {
        err.textContent = ex.message;
    } finally { btn.disabled = false; }
}

async function doLogout() {
    try { await api('logout', { method: 'POST' }); } catch (e) {}
    resetLogFilters();
    toggleAnalyticsDrawer(false, { silent: true });
    document.body.classList.remove('is-auth');
    document.getElementById('loginPass').value = '';
}

function toggleMask() {
    document.body.classList.toggle('mask-balances');
    toast(document.body.classList.contains('mask-balances') ? 'تم إخفاء الأرصدة' : 'تم إظهار الأرصدة');
}

function renderLogCatPills() {
    const wrap = document.getElementById('logCatPills');
    if (!wrap) return;
    const toolPills = activeTools().map(t => `<button class="f-pill ${logCat===t.slug?'active':''}" data-f="${esc(t.slug)}" onclick="setLogCat('${esc(t.slug)}')">${esc(t.name)}</button>`).join('');
    wrap.innerHTML = `<button class="f-pill ${logCat==='all'?'active':''}" data-f="all" onclick="setLogCat('all')">الكل</button>`
        + toolPills
        + `<button class="f-pill ${logCat==='credit'?'active':''}" data-f="credit" onclick="setLogCat('credit')">آجل</button>`
        + `<button class="f-pill ${logCat==='transfer'?'active':''}" data-f="transfer" onclick="setLogCat('transfer')">تحويل/تسوية</button>`
        + `<button class="f-pill ${logCat==='rep'?'active':''}" data-f="rep" onclick="setLogCat('rep')">المندوب</button>`
        + `<button class="f-pill ${logCat==='cash'?'active':''}" data-f="cash" onclick="setLogCat('cash')">خزنة</button>`
        + `<button class="f-pill owner-only ${logCat==='edited'?'active':''}" data-f="edited" onclick="setLogCat('edited')">المعدّلة / الملغية</button>`;
}

function renderPartyDatalists() {
    const dlC = document.getElementById('dlCustomers');
    if (dlC) dlC.innerHTML = nonRepParties().map(p => `<option value="${esc(p.name)}">${p.recv_remaining > 0 ? `لينا ${fmt(p.recv_remaining)} ج` : p.pay_remaining > 0 ? `علينا ${fmt(p.pay_remaining)} ج` : ''}</option>`).join('');
    const dlR = document.getElementById('dlReps');
    if (dlR) dlR.innerHTML = repParties().map(p => `<option value="${esc(p.name)}"></option>`).join('');
    const qp = document.getElementById('debtsQuickParty');
    if (qp) {
        const all = APP.parties || [];
        qp.innerHTML = `<option value="">كشف حساب عميل / مورد (${all.length})...</option>` + all.map(p => {
            const kAr = p.kind === 'rep' ? 'مندوب' : p.kind === 'vendor' ? 'مورد' : 'عميل';
            const net = p.kind === 'rep' ? r2(p.rep_advance - p.rep_debt) : r2(p.recv_remaining - p.pay_remaining);
            const bal = net > 0 ? `لينا ${fmt(net)}` : net < 0 ? `علينا ${fmt(-net)}` : 'متصفي';
            return `<option value="${p.id}">${esc(p.name)} (${kAr}) — ${bal}</option>`;
        }).join('');
    }
}

function onCustNameInput(nameId, phoneId, hintId) {
    const val = (document.getElementById(nameId)?.value || '').trim();
    const p = nonRepParties().find(x => x.name === val);
    const phEl = document.getElementById(phoneId);
    if (p && p.phone && phEl && !phEl.value.trim()) phEl.value = p.phone;
    const h = hintId ? document.getElementById(hintId) : null;
    if (h) {
        if (p && p.recv_remaining > 0) {
            h.style.color = 'var(--rep)';
            h.textContent = `رصيده المفتوح حالياً: لينا عنده ${fmt(p.recv_remaining)} ج`;
        } else if (p) {
            h.style.color = 'var(--green)';
            h.textContent = 'عميل مسجّل — رصيده متصفي (0.00 ج)';
        } else {
            h.textContent = '';
        }
    }
}

function renderTopFilterSelects() {
    const rt = document.getElementById('repFilterTool');
    if (rt) {
        const cur = rt.value || 'all';
        rt.innerHTML = `<option value="all">كل الأدوات والأماكن</option>`
            + activeTools().map(t => `<option value="${esc(t.slug)}">${esc(t.name)}</option>`).join('')
            + `<option value="cash">الخزنة والمصاريف</option>`;
        rt.value = [...rt.options].some(o => o.value === cur) ? cur : 'all';
    }
    const rg = document.getElementById('repFilterGroup');
    if (rg) {
        const cur = rg.value || '0';
        rg.innerHTML = `<option value="0">كل التصنيفات</option>`
            + (APP.groups || []).map(g => `<option value="${g.id}">${esc(g.name)}</option>`).join('');
        rg.value = [...rg.options].some(o => o.value === cur) ? cur : '0';
    }
    const lc = document.getElementById('ledFilterCat');
    if (lc) {
        const cur = lc.value || 'all';
        lc.innerHTML = `<option value="all">كل الأقسام</option>`
            + activeTools().map(t => `<option value="${esc(t.slug)}">${esc(t.name)}</option>`).join('')
            + `<option value="rep">المندوب</option><option value="cash">الخزنة والمصاريف</option><option value="transfer">تحويل / تسوية</option><option value="debt">تحصيل / سداد</option>`;
        lc.value = [...lc.options].some(o => o.value === cur) ? cur : 'all';
    }
    const lt = document.getElementById('ledFilterTool');
    if (lt) {
        const cur = lt.value || 'all';
        lt.innerHTML = `<option value="all">كل القطاعات والأدوات</option>`
            + activeTools().map(t => `<option value="${esc(t.slug)}">${esc(t.name)}</option>`).join('')
            + `<option value="cash">الخزنة والمصاريف</option><option value="rep">المندوب</option>`;
        lt.value = [...lt.options].some(o => o.value === cur) ? cur : 'all';
    }
    const curY = new Date().getFullYear();
    let yrOpts = '';
    for (let y = curY + 1; y >= curY - 3; y--) {
        yrOpts += `<option value="${y}" ${y === curY ? 'selected' : ''}>${y}</option>`;
    }
    ['ledYear', 'ledMonthYear', 'ledAsOfYear'].forEach(id => {
        const el = document.getElementById(id);
        if (el && !el.options.length) el.innerHTML = yrOpts;
    });
}

async function refreshBootstrap() {
    const d = await api('bootstrap_data');
    APP = d;
    document.body.dataset.role = d.user.role;
    document.getElementById('navUserName').textContent = d.user.display_name;
    document.getElementById('navShopName').textContent = d.shop_name;
    document.getElementById('loginShopName').textContent = d.shop_name;
    document.getElementById('loginShopSub').textContent = d.shop_subtitle;
    document.title = `${d.shop_name} — نظام الدفع الإلكتروني`;
    document.getElementById('topDebtCount').textContent = d.summary.open_debts_count;
    document.getElementById('topLogCount').textContent = d.summary.log_badge_count;
    const ttc = document.getElementById('topTodayCount');
    if (ttc) ttc.textContent = d.summary.today_ops_count ?? 0;
    document.getElementById('logViewTitle').textContent = d.user.role === 'owner' ? 'سجل العمليات والقيود' : 'سجل عمليات النهارده فقط';
    renderPartyDatalists();
    renderTopFilterSelects();
    renderLogCatPills();
    renderStep1Tiles();

    if (!trFromId || !accById(trFromId)) trFromId = (accBySlug('comp_2') || opAccounts()[0] || {}).id || null;
    if (!trToId || !accById(trToId) || trToId === trFromId) trToId = (accBySlug('pool_main') || opAccounts().find(a => a.id !== trFromId) || {}).id || null;
}

const LEDGER_INTRO_KEY = 'fp_ledger_intro_hide_v1';
function isLedgerIntroHidden() {
    try { return localStorage.getItem(LEDGER_INTRO_KEY) === '1'; } catch { return false; }
}
function setLedgerIntroHide(hide) {
    try { localStorage.setItem(LEDGER_INTRO_KEY, hide ? '1' : '0'); } catch {}
}
function openLedgerIntro(force = false) {
    if (!force && isLedgerIntroHidden()) return;
    const ov = document.getElementById('ledgerIntroOverlay');
    if (!ov) return;
    const chk = document.getElementById('liDontShowChk');
    if (chk) chk.checked = isLedgerIntroHidden();
    ov.scrollTop = 0;
    ov.classList.remove('is-open');
    void ov.offsetWidth;
    requestAnimationFrame(() => ov.classList.add('is-open'));
}
function closeLedgerIntro() {
    const ov = document.getElementById('ledgerIntroOverlay');
    if (ov) ov.classList.remove('is-open');
}
function pickLedgerIntroTab(sub) {
    closeLedgerIntro();
    setLedgerSub(sub);
}
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        const ov = document.getElementById('ledgerIntroOverlay');
        if (ov && ov.classList.contains('is-open')) closeLedgerIntro();
    }
});

async function go(view) {
    if (APP.user && APP.user.role === 'staff' && ['reports','ledger','settings'].includes(view)) {
        toast('هذه الشاشة مخصصة للمالك فقط', true); return;
    }
    const prevView = document.body.dataset.view;
    if (view !== 'reports') toggleAnalyticsDrawer(false, { silent: true });
    if (view !== 'ledger') closeLedgerIntro();
    if (view === 'ledger' && prevView !== 'ledger') openLedgerIntro(false);
    document.body.dataset.view = view;
    document.querySelectorAll('.view').forEach(v => v.classList.remove('active'));
    document.getElementById('v-' + view)?.classList.add('active');
    document.querySelectorAll('[data-v]').forEach(b => b.classList.toggle('active', b.dataset.v === view));

    try {
        if (view === 'home') { renderHome(); }
        if (view === 'today') { await loadToday(); }
        if (view === 'entry') { renderRail(); updateStep1Totals(); }
        if (view === 'debts') { await loadDebts(); }
        if (view === 'transfer') { renderTransfer(); }
        if (view === 'log') { await loadLog(); }
        if (view === 'reports') { await loadReports(); }
        if (view === 'ledger') { await loadLedger(); }
        if (view === 'settings') { await renderSettings(); }
        animateActiveView(view);
        if (view === 'entry') animateTilesCascade(document.getElementById('step1Tiles'));
    } catch (ex) { toast(ex.message, true); }
}

function jumpTo(cat, accId = null) { go('entry'); pickCategory(cat, accId); }
function jumpRepOp(op, repId) {
    go('entry');
    pickCategory('rep');
    st.repPartyId = Number(repId);
    pickOp(op);
}
function newOp() { resetEntry(); go('entry'); window.scrollTo({ top: 0, behavior: 'smooth' }); }

// ═══════════ 1B. TODAY (يومية النهارده — يوم بيومه) ═══════════
let todaySelectedDate = '';
let todayFilter = 'all';
let lastDailySheet = null;

function formatArabicDay(iso) {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return iso || '—';
    const [y, m, d] = iso.split('-').map(Number);
    const dt = new Date(y, m - 1, d);
    try {
        return dt.toLocaleDateString('ar-EG', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    } catch {
        return iso;
    }
}

function addDaysIso(iso, delta) {
    const [y, m, d] = iso.split('-').map(Number);
    const dt = new Date(Date.UTC(y, m - 1, d));
    dt.setUTCDate(dt.getUTCDate() + delta);
    return dt.toISOString().slice(0, 10);
}

function stepTodayDate(delta) {
    const base = todaySelectedDate || APP.summary?.today || new Date().toISOString().slice(0, 10);
    const next = addDaysIso(base, delta);
    const maxD = APP.summary?.today || next;
    if (delta > 0 && next > maxD) return;
    loadToday(next);
}

function setTodayFilter(f) {
    todayFilter = f;
    document.querySelectorAll('#dayFilterPills .f-pill').forEach(b => b.classList.toggle('active', b.dataset.df === f));
    renderTodayEntries();
    staggerReveal(document.getElementById('dayEntriesTbody')?.closest('.table-card'), { cards: false, rows: true });
}

async function loadToday(dateOverride = null) {
    const targetDate = (dateOverride !== null && dateOverride !== '')
        ? dateOverride
        : (todaySelectedDate || APP.summary?.today || '');
    const showVoided = document.getElementById('chkDayVoided')?.checked ? 1 : 0;
    const params = {};
    if (targetDate) params.date = targetDate;
    if (showVoided) params.show_voided = 1;

    const d = await api('daily_sheet', { params });
    lastDailySheet = d;
    todaySelectedDate = d.date;

    const isOwner = APP.user?.role === 'owner';
    const dp = document.getElementById('todayDatePicker');
    if (dp) {
        dp.value = d.date;
        dp.max = d.today;
    }

    const headEl = document.getElementById('dayHeadingAr');
    const subEl  = document.getElementById('daySubDate');
    const arStr  = formatArabicDay(d.date);
    if (d.is_today) {
        headEl.textContent = 'يومية النهارده';
        subEl.textContent = `${arStr} (${d.date})`;
    } else if (d.date === addDaysIso(d.today, -1)) {
        headEl.textContent = 'يومية أمس';
        subEl.textContent = `${arStr} (${d.date})`;
    } else {
        headEl.textContent = `يومية ${d.date}`;
        subEl.textContent = arStr;
    }

    const btnNext = document.getElementById('btnDayNext');
    const btnNow  = document.getElementById('btnDayNow');
    if (btnNext) btnNext.disabled = d.date >= d.today;
    if (btnNow)  btnNow.style.display = d.is_today ? 'none' : 'inline-flex';

    // Quick active-date pills (owner only)
    const qWrap = document.getElementById('dayQuickDates');
    if (qWrap && isOwner) {
        const ads = d.active_dates || [];
        const hasTodayInList = ads.some(x => x.dt === d.today);
        const pills = [];
        if (!hasTodayInList) {
            pills.push(`<button type="button" class="dq-pill ${d.date===d.today?'active':''}" onclick="loadToday('${d.today}')">النهارده (0)</button>`);
        }
        ads.slice(0, 8).forEach(x => {
            const lbl = x.dt === d.today ? 'النهارده' : (x.dt === addDaysIso(d.today, -1) ? 'أمس' : x.dt);
            pills.push(`<button type="button" class="dq-pill ${d.date===x.dt?'active':''}" onclick="loadToday('${esc(x.dt)}')">${esc(lbl)} (${x.cnt})</button>`);
        });
        if (pills.length) {
            qWrap.style.display = 'flex';
            qWrap.innerHTML = `<span class="dq-lbl">أيام بها شغل:</span>${pills.join('')}`;
        } else {
            qWrap.style.display = 'none';
        }
    }

    // Plain-Arabic 1-sentence story
    const c = d.cash, p = d.profit, dt = d.debts_today;
    const dayNameShort = d.is_today ? 'النهارده' : `يوم ${esc(d.date)}`;
    const story = document.getElementById('dayStoryBanner');
    if (d.ops_count === 0) {
        const latestActive = (d.active_dates || []).find(x => x.dt !== d.date);
        story.innerHTML = `لا توجد عمليات مسجلة ${dayNameShort} حتى الآن — رصيد الدرج <b>${fmt(c.close)} ج</b>.`
            + (isOwner && latestActive
                ? ` <button type="button" class="act-btn" style="margin-right:8px;" onclick="loadToday('${esc(latestActive.dt)}')">عرض آخر يوم فيه شغل: ${esc(latestActive.dt)} (${latestActive.cnt} عملية)</button>`
                : '');
    } else {
        const netSign = p.net > 0 ? '+' : (p.net < 0 ? '−' : '');
        const parts = [
            `${dayNameShort}: سجّلت <b>${d.ops_count} عملية</b>`,
            `دخل الدرج <b style="color:#11734a;"><span dir="ltr">+${fmt(c.in)}</span> ج</b> وخرج منه <b style="color:#a83232;"><span dir="ltr">−${fmt(c.out)}</span> ج</b>`,
            `وصافي المكسب <b><span dir="ltr">${netSign}${fmt(Math.abs(p.net))}</span> ج</b>`
            + (p.expenses > 0 ? ` (بعد خصم مصاريف <b>${fmt(p.expenses)} ج</b>)` : ''),
        ];
        if (d.bal_in_total > 0 || d.bal_out_total > 0) {
            parts.push(`وحركة أرصدة المكن والمحافظ: دخل <b>${fmt(d.bal_in_total)} ج</b> · خرج <b>${fmt(d.bal_out_total)} ج</b>`);
        }
        story.innerHTML = parts.join(' — ') + '.';
    }

    // 4 KPI Cards
    const cinB = d.cash_in_break || {}, coutB = d.cash_out_break || {};
    document.getElementById('dayCashIn').innerHTML  = c.in > 0 ? `<span dir="ltr">+${fmt(c.in)}</span> ج` : '0.00 ج';
    const inParts = [];
    if (cinB.services > 0) inParts.push(`مبيعات وخدمات: ${fmt(cinB.services)}`);
    if (cinB.collections > 0) inParts.push(`تحصيل آجل: ${fmt(cinB.collections)}`);
    if (cinB.capital > 0) inParts.push(`إيداع/تمويل: ${fmt(cinB.capital)}`);
    if (cinB.other > 0) inParts.push(`أخرى/تحويل للدرج: ${fmt(cinB.other)}`);
    document.getElementById('dayCashInSub').textContent = (inParts.length ? inParts.join(' · ') : 'لم يدخل كاش للدرج')
        + (d.bal_in_total > 0 ? ` | دخل مكن ومحافظ: ${fmt(d.bal_in_total)} ج` : '');

    document.getElementById('dayCashOut').innerHTML = c.out > 0 ? `<span dir="ltr">−${fmt(c.out)}</span> ج` : '0.00 ج';
    const outParts = [];
    if (coutB.expenses > 0) outParts.push(`مصاريف: ${fmt(coutB.expenses)}`);
    if (coutB.rep_pay > 0) outParts.push(`سداد/مقدم مندوب: ${fmt(coutB.rep_pay)}`);
    if (coutB.topup_or_service > 0) outParts.push(`صرف/شحن: ${fmt(coutB.topup_or_service)}`);
    if (coutB.other > 0) outParts.push(`أخرى: ${fmt(coutB.other)}`);
    document.getElementById('dayCashOutSub').textContent = (outParts.length ? outParts.join(' · ') : 'لم يخرج كاش من الدرج')
        + (d.bal_out_total > 0 ? ` | خرج مكن ومحافظ: ${fmt(d.bal_out_total)} ج` : '');

    const pSign = p.net > 0 ? '+' : (p.net < 0 ? '−' : '');
    document.getElementById('dayOpsBadge').textContent = `${d.ops_count} عملية`;
    document.getElementById('dayNetProfit').innerHTML = `<span dir="ltr">${pSign}${fmt(Math.abs(p.net))}</span> ج`;
    document.getElementById('dayNetProfit').style.color = p.net < 0 ? '#a83232' : 'var(--accent-dark)';
    document.getElementById('dayProfitSub').textContent = `إجمالي الربح ${fmt(p.total)} (كاش ${fmt(p.cash)} · رصيد ${fmt(p.bal)} · آجل ${fmt(p.credit)})`
        + (p.expenses > 0 ? ` − مصاريف ${fmt(p.expenses)}` : '');

    const cNetSign = c.net > 0 ? '+' : (c.net < 0 ? '−' : '');
    document.getElementById('dayCashClose').textContent = `${fmt(c.close)} ج`;
    document.getElementById('dayCashCloseSub').textContent = `أول اليوم: ${fmt(c.open)} ج · صافي حركة اليوم: ${cNetSign}${fmt(Math.abs(c.net))} ج`;

    // Accounts movement table
    const accRows = d.accounts || [];
    document.getElementById('dayAccTbody').innerHTML = accRows.map(a => {
        const isCash = a.slug === 'cash';
        const ns = a.net > 0 ? '+' : (a.net < 0 ? '−' : '');
        const nCls = a.net > 0 ? 'pos' : (a.net < 0 ? 'neg' : '');
        return `<tr style="${isCash ? 'background:#f2f8fc;font-weight:800;' : ''}">
            <td><b>${esc(a.short_name)}</b>${a.ops_count > 0 ? ` <small style="color:var(--muted);">(${a.ops_count})</small>` : ''}</td>
            <td class="maskable">${fmt(a.open_bal)}</td>
            <td class="day-in-cell maskable">${a.total_in > 0 ? `<span dir="ltr">+${fmt(a.total_in)}</span>` : '—'}</td>
            <td class="day-out-cell maskable">${a.total_out > 0 ? `<span dir="ltr">−${fmt(a.total_out)}</span>` : '—'}</td>
            <td class="${nCls} maskable" style="font-weight:800;white-space:nowrap;">${Math.abs(a.net) >= 0.01 ? `<span dir="ltr">${ns}${fmt(Math.abs(a.net))}</span>` : '0.00'}</td>
            <td class="maskable"><b>${fmt(a.close_bal)} ج</b></td>
        </tr>`;
    }).join('') || '<tr><td colspan="6" style="text-align:center;padding:18px;color:var(--muted);">لا توجد حسابات نشطة</td></tr>';

    const openNotesEl = document.getElementById('dayOpenNotes');
    if (d.opening_notes && d.opening_notes.length) {
        openNotesEl.style.display = 'block';
        openNotesEl.innerHTML = 'أرصدة افتتاحية / ضبط رصيد مسجلة في بداية هذا اليوم: '
            + d.opening_notes.map(o => `<span>${esc(o.description)}</span>`).join(' · ');
    } else {
        openNotesEl.style.display = 'none';
    }

    // Debts & services mini summary
    document.getElementById('dayVolHint').textContent = `حجم البيع والخدمات: ${fmt(d.sales_volume)} ج`;
    document.getElementById('dayCredGiven').textContent = `${fmt(dt.credit_given)} ج`;
    document.getElementById('dayCredColl').textContent  = `${fmt(dt.credit_collected)} ج`;
    document.getElementById('dayDebtAdded').textContent = `${fmt(dt.debt_added)} ج`;
    document.getElementById('dayDebtPaid').textContent  = `${fmt(dt.debt_paid)} ج`;

    const srvs = d.by_service || [];
    document.getElementById('daySrvList').innerHTML = srvs.length
        ? srvs.map(s => `<div class="day-srv-row">
            <div><b>${esc(s.name)}</b> <small style="color:var(--muted);">(${s.cnt} عملية · ${fmt(s.volume)} ج)</small></div>
            <div class="maskable" style="font-weight:900;color:${s.profit>0?'#11734a':'var(--muted)'};white-space:nowrap;"><span dir="ltr">${s.profit>0?'+':''}${fmt(s.profit)}</span> ج</div>
        </div>`).join('')
        : '<div style="padding:18px;text-align:center;color:var(--muted);font-size:0.8rem;">لا توجد خدمات مسجلة في هذا اليوم</div>';

    // Voided label count
    const lv = document.getElementById('lblDayVoided');
    if (lv) lv.textContent = d.voided_count > 0 ? `عرض الملغي (${d.voided_count})` : 'عرض الملغي';

    renderTodayEntries();
    animateActiveView('today');
}

function renderTodayEntries() {
    const tbody = document.getElementById('dayEntriesTbody');
    const tfoot = document.getElementById('dayEntriesTfoot');
    if (!lastDailySheet) { tbody.innerHTML = ''; tfoot.innerHTML = ''; return; }

    const q = (document.getElementById('daySearch')?.value || '').trim().toLowerCase();
    const isOwner = APP.user?.role === 'owner';

    const list = (lastDailySheet.entries || []).filter(t => {
        if (todayFilter !== 'all' && !(t.tags || []).includes(todayFilter)) return false;
        if (q) {
            const hay = `${t.description} ${t.kind_label} ${t.party_name} ${t.acc_short} ${t.notes} ${t.cost_amount} ${t.sale_amount}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    if (!list.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:26px;color:var(--muted);">لا توجد عمليات مطابقة في هذا اليوم</td></tr>';
        tfoot.innerHTML = '';
        return;
    }

    let sumCashIn = 0, sumCashOut = 0, sumBalIn = 0, sumBalOut = 0, sumProfit = 0;

    tbody.innerHTML = list.map(t => {
        if (!t.is_voided && t.ref_type !== 'reversal') {
            sumCashIn  = r2(sumCashIn + t.cash_in);
            sumCashOut = r2(sumCashOut + t.cash_out);
            sumBalIn   = r2(sumBalIn + t.bal_in);
            sumBalOut  = r2(sumBalOut + t.bal_out);
            sumProfit  = r2(sumProfit + t.profit_total);
        }

        const inLines = [];
        if (t.cash_in > 0) inLines.push(`<div class="day-in-cell"><span dir="ltr">+${fmt(t.cash_in)}</span> ج <span class="day-sub-tag">درج</span></div>`);
        if (t.bal_in > 0)  inLines.push(`<div class="day-in-cell" style="color:#1b6e65;"><span dir="ltr">+${fmt(t.bal_in)}</span> ج <span class="day-sub-tag">رصيد</span></div>`);

        const outLines = [];
        if (t.cash_out > 0) outLines.push(`<div class="day-out-cell"><span dir="ltr">−${fmt(t.cash_out)}</span> ج <span class="day-sub-tag">درج</span></div>`);
        if (t.bal_out > 0)  outLines.push(`<div class="day-out-cell" style="color:#9e5316;"><span dir="ltr">−${fmt(t.bal_out)}</span> ج <span class="day-sub-tag">رصيد</span></div>`);

        const profCell = t.expense_amount > 0
            ? `<span style="color:#a83232;font-weight:800;"><span dir="ltr">−${fmt(t.expense_amount)}</span> ج</span><br><small style="color:var(--muted);">مصروف</small>`
            : (t.profit_total > 0
                ? `<span style="color:#11734a;font-weight:900;"><span dir="ltr">+${fmt(t.profit_total)}</span> ج</span>${t.profit_where ? `<br><small style="color:var(--muted);">${esc(t.profit_where)}</small>` : ''}`
                : '<span style="color:var(--muted);">—</span>');

        const canVoid = isOwner && t.status === 'posted' && t.ref_type !== 'reversal';
        const kindCls = t.is_voided ? '' : (t.ref_type === 'expense' ? 'background:#fdeaea;color:#a83232;' : (t.ref_type === 'service' ? 'background:#e8f6f0;color:#11734a;' : (t.ref_type.startsWith('rep_') || t.is_credit ? 'background:#fdf4e3;color:#8a5a08;' : 'background:#edf4fa;color:#1a5073;')));

        return `<tr class="${t.is_voided ? 'day-row-void' : ''}">
            <td style="white-space:nowrap;font-weight:800;color:var(--muted);" dir="ltr">${esc(t.entry_time || '—')}</td>
            <td style="white-space:nowrap;"><span class="badge" style="${kindCls}">${esc(t.kind_label)}</span>${t.is_voided ? ' <span class="badge" style="background:#eee;color:#666;">ملغاة</span>' : ''}</td>
            <td>
                <div style="font-weight:800;">${esc(t.description)}</div>
                <small style="color:var(--muted);">${t.party_name ? `<b>${esc(t.party_name)}</b> · ` : ''}${t.acc_short ? `${esc(t.acc_short)} · ` : ''}${esc(t.user_name || '')}${t.notes ? ` — ${esc(t.notes)}` : ''}</small>
                ${editBadge(t)}
            </td>
            <td class="maskable">${inLines.join('') || '<span style="color:var(--muted);">—</span>'}</td>
            <td class="maskable">${outLines.join('') || '<span style="color:var(--muted);">—</span>'}</td>
            <td class="maskable" style="white-space:nowrap;">${profCell}</td>
            <td>${effectsHtml(t.effects)}</td>
            <td class="no-print" style="white-space:nowrap;"><div class="act-group">
                ${t.can_edit ? `<button class="act-btn is-rep" onclick="openEditEntry(${t.id})">تعديل</button>` : ''}
                ${canVoid ? `<button class="del-btn" onclick="voidEntry(${t.id},'${esc(t.entry_no)}')">إلغاء</button>` : ''}
            </div></td>
        </tr>`;
    }).join('');

    const activeShown = list.filter(x => !x.is_voided && x.ref_type !== 'reversal').length;
    tfoot.innerHTML = `<tr style="background:var(--soft);font-weight:900;border-top:2px solid var(--line);">
        <td colspan="3">الإجمالي (${activeShown} عملية نشطة)</td>
        <td class="maskable">
            <div class="day-in-cell"><span dir="ltr">+${fmt(sumCashIn)}</span> ج <span class="day-sub-tag">درج</span></div>
            ${sumBalIn > 0 ? `<div class="day-in-cell" style="color:#1b6e65;font-size:0.75rem;"><span dir="ltr">+${fmt(sumBalIn)}</span> ج <span class="day-sub-tag">رصيد</span></div>` : ''}
        </td>
        <td class="maskable">
            <div class="day-out-cell"><span dir="ltr">−${fmt(sumCashOut)}</span> ج <span class="day-sub-tag">درج</span></div>
            ${sumBalOut > 0 ? `<div class="day-out-cell" style="color:#9e5316;font-size:0.75rem;"><span dir="ltr">−${fmt(sumBalOut)}</span> ج <span class="day-sub-tag">رصيد</span></div>` : ''}
        </td>
        <td class="maskable" style="color:#11734a;white-space:nowrap;"><span dir="ltr">+${fmt(sumProfit)}</span> ج</td>
        <td colspan="2" style="font-size:0.74rem;color:var(--muted);font-weight:700;">صافي الدرج: <span dir="ltr">${sumCashIn - sumCashOut >= 0 ? '+' : '−'}${fmt(Math.abs(r2(sumCashIn - sumCashOut)))}</span> ج</td>
    </tr>`;
}

function printDailySheet() {
    if (!lastDailySheet) { toast('انتظر تحميل يومية اليوم أولاً', true); return; }
    const d = lastDailySheet, c = d.cash, p = d.profit;
    const nowStr = new Date().toLocaleString('ar-EG', { dateStyle: 'medium', timeStyle: 'short' });
    const activeEntries = (d.entries || []).filter(x => !x.is_voided);

    const accRows = (d.accounts || []).map(a => `<tr>
        <td><b>${esc(a.short_name)}</b></td>
        <td>${fmt(a.open_bal)} ج</td>
        <td>${a.total_in > 0 ? '+' + fmt(a.total_in) + ' ج' : '—'}</td>
        <td>${a.total_out > 0 ? '−' + fmt(a.total_out) + ' ج' : '—'}</td>
        <td><b>${fmt(a.close_bal)} ج</b></td>
    </tr>`).join('');

    const opRows = activeEntries.map((t, i) => `<tr>
        <td>${i + 1}</td>
        <td dir="ltr">${esc(t.entry_time || '—')}</td>
        <td>${esc(t.kind_label)}</td>
        <td><b>${esc(t.description)}</b>${t.party_name ? ` — ${esc(t.party_name)}` : ''}${t.notes ? `<br><small>${esc(t.notes)}</small>` : ''}</td>
        <td>${t.cash_in > 0 ? '+' + fmt(t.cash_in) + ' ج' : (t.bal_in > 0 ? '+' + fmt(t.bal_in) + ' (رصيد)' : '—')}</td>
        <td>${t.cash_out > 0 ? '−' + fmt(t.cash_out) + ' ج' : (t.bal_out > 0 ? '−' + fmt(t.bal_out) + ' (رصيد)' : '—')}</td>
        <td>${t.expense_amount > 0 ? '−' + fmt(t.expense_amount) + ' (مصروف)' : (t.profit_total > 0 ? '+' + fmt(t.profit_total) + ' ج' : '—')}</td>
    </tr>`).join('') || '<tr><td colspan="7" style="text-align:center;color:#546662;">لا توجد عمليات مسجلة في هذا اليوم</td></tr>';

    printA4Html(`
        <div class="stmt-head">
            <div>
                <div class="stmt-shop">${esc(APP.shop_name || 'دفتر المحل')}</div>
                <div class="stmt-sub">${esc(APP.shop_subtitle || 'خدمات الدفع الإلكتروني')}</div>
                <div class="stmt-sub">تاريخ الطباعة: ${esc(nowStr)} · طبع بواسطة: ${esc(APP.user?.display_name || '')}</div>
            </div>
            <div class="stmt-badge">
                <strong>كشف اليومية التفصيلي</strong>
                <small>${esc(formatArabicDay(d.date))} (${esc(d.date)})</small>
            </div>
        </div>
        <div class="stmt-info">
            <div><b>التاريخ:</b> ${esc(d.date)} · عدد العمليات: ${d.ops_count} عملية</div>
            <div><b>رصيد الدرج أول اليوم:</b> ${fmt(c.open)} ج · <b>آخر اليوم:</b> ${fmt(c.close)} ج</div>
            <div><b>دخل الدرج:</b> +${fmt(c.in)} ج · <b>خرج من الدرج:</b> −${fmt(c.out)} ج</div>
            <div><b>إجمالي الربح:</b> ${fmt(p.total)} ج · <b>المصاريف:</b> ${fmt(p.expenses)} ج · <b>الصافي:</b> ${p.net >= 0 ? '+' : '−'}${fmt(Math.abs(p.net))} ج</div>
        </div>
        <div class="stmt-sec">
            <div class="stmt-sec-title">1) حركة الكاش والمكن والمحافظ خلال اليوم</div>
            <table class="stmt-tbl">
                <thead><tr><th>الحساب</th><th>أول اليوم</th><th>دخل (+)</th><th>خرج (−)</th><th>آخر اليوم</th></tr></thead>
                <tbody>${accRows}</tbody>
            </table>
        </div>
        <div class="stmt-sec">
            <div class="stmt-sec-title">2) جميع عمليات اليوم (${activeEntries.length} عملية)</div>
            <table class="stmt-tbl">
                <thead><tr><th>#</th><th>الوقت</th><th>النوع</th><th>البيان والشخص</th><th>دخل (+)</th><th>خرج (−)</th><th>المكسب / المصروف</th></tr></thead>
                <tbody>${opRows}</tbody>
                <tfoot><tr>
                    <td colspan="4">إجمالي اليوم (${d.ops_count} عملية)</td>
                    <td>+${fmt(c.in)} ج (درج)</td>
                    <td>−${fmt(c.out)} ج (درج)</td>
                    <td>${p.net >= 0 ? '+' : '−'}${fmt(Math.abs(p.net))} ج (صافي)</td>
                </tr></tfoot>
            </table>
        </div>
        <div class="stmt-sign">
            <div><b>توقيع مسؤول الوردية / الموظف</b><span>........................................</span></div>
            <div><b>اعتماد الإدارة / المالك</b><span>........................................</span></div>
        </div>`);
}

// ═══════════ 1. HOME ═══════════
function renderHome() {
    const s = APP.summary;
    const isOwner = APP.user?.role === 'owner';

    // Staff view
    document.getElementById('staffTodayDate').textContent = s.today;
    document.getElementById('stTodayOpsCount').textContent = `${s.today_ops_count} عملية`;
    document.getElementById('stProfitToday').innerHTML = `${fmt(s.today_profit_tot)}<span class="cur">ج</span>`;
    document.getElementById('stProfitBreak').textContent = `كاش ${fmt(s.today_profit_cash)} · رصيد ${fmt(s.today_profit_bal)} · آجل ${fmt(s.today_profit_cred)}`;
    document.getElementById('stCashBal').innerHTML = `${fmt(s.cash_liquidity)}<span class="cur">ج</span>`;
    document.getElementById('stOpenDebtBadge').textContent = fmt(s.cust_receivables);
    document.getElementById('stTodayExp').textContent = fmt(s.today_expenses) + ' ج';

    // Owner view
    if (isOwner) {
        document.getElementById('hGrandTotal').innerHTML = `${fmt(s.capital)}<span class="cur">ج</span>`;
        document.getElementById('hEqBadge').textContent = (s.equation_balanced && s.trial_balanced) ? 'متزن ✓' : 'مراجعة!';
        const dCap = r2(s.capital - s.open_capital);
        document.getElementById('hCapitalDiff').textContent = `افتتاحي: ${fmt(s.open_capital)} · ${dCap >= 0 ? 'زيادة' : 'نقص'} ${fmt(Math.abs(dCap))} ج`;
        document.getElementById('hCashBal').innerHTML = `${fmt(s.cash_liquidity)}<span class="cur">ج</span>`;
        document.getElementById('hDigitalBal').innerHTML = `${fmt(s.digital_balances)}<span class="cur">ج</span>`;
        document.getElementById('hDigitalSub').textContent = `كاش + أرصدة = ${fmt(r2((s.cash_liquidity || 0) + (s.digital_balances || 0)))} ج`;
        document.getElementById('hProfitToday').innerHTML = `${fmt(s.today_profit_tot)}<span class="cur">ج</span>`;
        document.getElementById('hTodayOpsBadge').textContent = `${s.today_ops_count} اليوم`;
        document.getElementById('hProfitTodaySub').textContent = `كاش ${fmt(s.today_profit_cash)} · رصيد ${fmt(s.today_profit_bal)} · آجل ${fmt(s.today_profit_cred)}`;
        document.getElementById('hRecvTotal').innerHTML = `${fmt(s.total_receivables)}<span class="cur">ج</span>`;
        document.getElementById('hPayTotal').innerHTML = `${fmt(s.total_payables)}<span class="cur">ج</span>`;
        document.getElementById('capitalEqParts').innerHTML = `
            <span class="eq-chip">الأرصدة: ${fmt(s.digital_balances)}</span><span class="eq-op">+</span>
            <span class="eq-chip">الدرج: ${fmt(s.cash_liquidity)}</span><span class="eq-op">+</span>
            <span class="eq-chip is-plus">المستحقات: ${fmt(s.total_receivables)}</span><span class="eq-op">−</span>
            <span class="eq-chip is-minus">الديون: ${fmt(s.total_payables)}</span><span class="eq-op">=</span>
            <span class="eq-chip is-eq">${fmt(s.capital)} ج</span>`;
    }

    document.getElementById('homeGroupsGrid').innerHTML = activeTools().map(t => {
        const isInsta = t.slug === 'insta';
        const list = isInsta ? [...accsByGroup('insta'), ...accsByGroup('pool')] : accsByGroup(t.slug);
        const sumV = r2(list.reduce((a, x) => a + x.balance, 0));
        const withMeta = ['vf', 'insta'].includes(t.slug) || !t.is_system;
        const cardTitle = t.slug === 'vf' ? 'محافظ فودافون كاش' : isInsta ? 'إنستاباي والحساب المجمع' : t.name;
        const cardHint  = t.slug === 'vf' ? `${list.length} محافظ نشطة` : isInsta ? 'تحويل لحظي وحساب التجميع' : `${list.length} حسابات نشطة`;
        return `
            <div class="group-card g-${esc(t.color)}">
                <div class="group-top">
                    <div class="group-title-wrap" style="--tone:var(--${esc(t.color)});"><span class="chip c-tone"><svg class="ic"><use href="#i-${esc(t.icon||'pos')}"/></svg></span>
                        <div><div class="group-name">${esc(cardTitle)}</div><div class="group-hint">${esc(cardHint)}</div></div>
                    </div>
                    <div class="group-total num maskable" style="color:var(--${esc(t.color)});">${fmt(sumV)}<span class="cur">ج</span></div>
                </div>
                <div class="sub-list">${list.map(a => `
                    <button class="sub-tile" onclick="${a.ui_group === 'pool' ? "go('transfer')" : `jumpTo('${esc(t.slug)}',${a.id})`}">
                        <div><span class="sub-name">${esc(a.name)}</span>${withMeta && a.phone_or_meta ? `<span class="sub-phone">${esc(a.phone_or_meta)}</span>` : ''}</div>
                        <span class="sub-bal num maskable">${fmt(a.balance)}<span class="cur">ج</span></span>
                    </button>`).join('') || `<div class="empty" style="padding:10px 4px;font-size:0.75rem;">لا توجد حسابات فرعية بعد</div>`}</div>
            </div>`;
    }).join('');

    document.getElementById('homeTodayCount').textContent = `${s.today_ops_count} اليوم`;
    document.getElementById('homeRecentTbody').innerHTML = (APP.today_recent || []).map(t => `<tr>
            <td style="color:var(--muted);white-space:nowrap;">${esc(t.entry_time)}</td>
            <td><div style="font-weight:700;">${esc(t.description)}</div>${t.group_name ? `<span class="badge b-${esc(t.group_color||'gray')}">${esc(t.group_name)}</span>` : ''}${t.edited_at ? ` <span class="edit-tag" title="عُدِّل بواسطة ${esc(t.editor_name||'')} · ${esc(fmtDt(t.edited_at))}">✎ عُدِّل</span>` : ''}</td>
            <td>${catBadge(t.ui_cat)} <small style="color:var(--muted);">${esc(t.acc_short||'')}</small></td>
            <td style="font-weight:800;">${fmt(t.cost_amount)} ج</td>
            <td>${profitBadge(t)}</td>
            <td>${effectsHtml(t.effects)}</td>
        </tr>`).join('') || '<tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted);">لم تُسجَّل عمليات اليوم بعد</td></tr>';
    animateActiveView('home');
}

// ═══════════ 2. QUICK ENTRY ═══════════
function renderStep1Tiles() {
    const wrap = document.getElementById('step1Tiles');
    if (!wrap) return;
    const s = APP.summary || {};
    const repSub = (s.rep_advance || 0) > 0 ? `لينا ${fmt(s.rep_advance)}` : (s.rep_debt || 0) > 0 ? `علينا ${fmt(s.rep_debt)}` : 'متصفي (0.00)';
    const toolsHtml = activeTools().map(t => `
        <button type="button" class="tile t-${esc(t.color)} ${st.cat===t.slug?'active':''}" data-cat="${esc(t.slug)}" onclick="pickCategory('${esc(t.slug)}')" style="background:var(--${esc(t.color)}-bg);border-color:transparent;--c:var(--${esc(t.color)});">
            <span class="chip" style="background:var(--${esc(t.color)});color:#fff;"><svg class="ic"><use href="#i-${esc(t.icon||'pos')}"/></svg></span>
            <span class="tile-title">${esc(t.name)}</span>
            <span class="tile-sub maskable">${fmt(sumGroup(t.slug))} ج</span>
        </button>`).join('');
    wrap.innerHTML = toolsHtml
        + `<button type="button" class="tile t-rep ${st.cat==='rep'?'active':''}" data-cat="rep" onclick="pickCategory('rep')" style="background:var(--rep-bg);border-color:transparent;--c:var(--rep);"><span class="chip c-rep"><svg class="ic"><use href="#i-truck"/></svg></span><span class="tile-title">مندوب الشحن</span><span class="tile-sub maskable">${repSub}</span></button>`
        + `<button type="button" class="tile ${st.cat==='cash'?'active':''}" data-cat="cash" onclick="pickCategory('cash')" style="background:var(--green-bg);border-color:transparent;--c:var(--green);"><span class="chip c-cash"><svg class="ic"><use href="#i-cash"/></svg></span><span class="tile-title">الخزنة والمصاريف</span><span class="tile-sub maskable">${fmt(s.cash_liquidity || 0)} ج</span></button>`;
    wrap.classList.toggle('has-pick', Boolean(st.cat));
}

function updateStep1Totals() {
    renderStep1Tiles();
}

function pickCategory(cat, preAccId = null) {
    st = { cat, accountId: null, op: null, service: null, sub: null, feeMode: 'cash', isCredit: false, repPartyId: null };
    document.getElementById('step1Tiles').classList.add('has-pick');
    document.querySelectorAll('#step1Tiles .tile').forEach(el => el.classList.toggle('active', el.dataset.cat === cat));
    const s2 = document.getElementById('step2Wrap'), s2t = document.getElementById('step2Tiles');
    s2t.classList.remove('has-pick');
    document.getElementById('step3Tiles').classList.remove('has-pick');
    document.getElementById('step3bTiles').classList.remove('has-pick');
    ['step3Wrap','step3bWrap','stepAmountForm'].forEach(id => document.getElementById(id).style.display = 'none');

    const tool = toolBySlug(cat);
    if (tool) {
        const list = accsByGroup(cat);
        const cls = 't-' + tool.color;
        if (cat === 'insta' && list.length <= 1) {
            s2.style.display = 'none';
            st.accountId = list[0]?.id || null;
            renderStep3(2);
            return;
        }
        if (list.length === 0) {
            document.getElementById('step2Title').textContent = `اختار حساب (${tool.name})`;
            s2t.className = 'tiles-grid cols-2';
            s2t.innerHTML = `<div class="empty" style="grid-column:1/-1;padding:14px;">لا توجد حسابات فرعية تحت «${esc(tool.name)}» — أضف حساباً (رقم 2) من الإعدادات</div>`;
            s2.style.display = 'block';
            reveal(s2);
            return;
        }
        const titles = { comp: 'اختار حساب مكنة الشركة', shop: 'اختار حساب مكنة المحل', vf: 'اختار رقم المحفظة', insta: 'اختار حساب إنستاباي' };
        document.getElementById('step2Title').textContent = titles[cat] || `اختار حساب ${tool.name}`;
        s2t.className = list.length === 2 ? 'tiles-grid cols-2' : 'tiles-grid';
        s2t.innerHTML = list.map(a => `
            <button type="button" class="tile is-compact ${cls}" data-acc="${a.id}" onclick="pickAccount(${a.id})">
                <span class="tile-title" ${cat==='vf'?'dir="ltr"':''}>${esc(cat==='vf' && a.phone_or_meta ? a.phone_or_meta : a.name)}</span>
                <span class="tile-sub num maskable">${cat==='vf' ? esc(a.name)+' · ' : (a.phone_or_meta ? esc(a.phone_or_meta)+' · ' : '')}متاح: ${fmt(a.balance)} ج</span>
            </button>`).join('');
        s2.style.display = 'block';
        if (preAccId) {
            pickAccount(preAccId);
        } else if (!tool.is_system && list.length === 1) {
            pickAccount(list[0].id);
        } else {
            animateTilesCascade(s2t);
            reveal(s2);
        }
    } else {
        s2.style.display = 'none';
        st.accountId = cat === 'cash' ? (accBySlug('cash')?.id || null) : null;
        renderStep3(2);
    }
}

function pickAccount(id) {
    st.accountId = Number(id);
    document.getElementById('step2Tiles').classList.add('has-pick');
    document.querySelectorAll('#step2Tiles .tile').forEach(el => el.classList.toggle('active', Number(el.dataset.acc) === Number(id)));
    renderStep3(3);
}

function renderStep3(stepNum) {
    const s3 = document.getElementById('step3Wrap'), s3t = document.getElementById('step3Tiles');
    document.getElementById('step3Num').textContent = stepNum;
    const isOwner = APP.user?.role === 'owner';
    let tiles = [];

    const tool = toolBySlug(st.cat);
    if (tool) {
        document.getElementById('step3Title').textContent = 'اختار الخدمة / العملية (من الإعدادات)';
        const cls = 't-' + tool.color;
        const srvs = APP.services.filter(sv => sv.is_active === 1 && sv.scopes.includes(st.cat));
        tiles = srvs.map(sv => ({
            id: 'srv:' + sv.id, title: sv.name, tag: sv.group_name, cls,
            sub: sv.flow === 'out' ? 'خصم رصيد ← قبض (كاش/آجل)' : sv.flow === 'in' ? 'زيادة رصيد ← تسليم كاش' : 'مشتريات بالكارت'
        }));
        if (tool.allow_topup === 1) {
            tiles.push({ id: 'topup', title: 'تعبئة / شحن رصيد', sub: 'كاش / آجل / مقدم / إنستاباي', tag: 'تغذية', cls: 't-rep' });
        }
        tiles.push({ id: 'go_transfer', title: 'تحويل مباشر / تسوية', sub: 'لحساب آخر أو للدرج أو المجمع', tag: 'تحويل', cls: 't-insta' });
        s3t.className = tiles.length >= 4 ? 'tiles-grid cols-2' : 'tiles-grid';
    } else if (st.cat === 'rep') {
        document.getElementById('step3Title').textContent = 'اختار حركة المندوب (تصفية تلقائية بدون سالب)';
        tiles = [
            { id: 'rep_advance',     title: 'دفع مقدم للمندوب',      sub: 'ياخد فلوس ويشحن تاني يوم', tag: 'مقدم لينا', cls: 't-rep' },
            { id: 'rep_credit',      title: 'شحن مكنة آجل (علينا)',  sub: 'شحن الآن والسداد لاحقاً',  tag: 'آجل علينا', cls: 't-rep' },
            { id: 'rep_use_advance', title: 'استلام شحن مقابل مقدم', sub: 'تصفية من المقدم عندنا',    tag: 'تصفية',     cls: 't-green' },
            { id: 'rep_pay',         title: 'سداد آجل للمندوب',      sub: 'سداد الشحن الآجل',         tag: 'سداد',      cls: 't-blue' }
        ];
        s3t.className = 'tiles-grid cols-2';
    } else if (st.cat === 'cash') {
        document.getElementById('step3Title').textContent = 'اختار حركة الخزنة';
        tiles = [{ id: 'expense', title: 'مصروف محل', sub: 'إيجار، كهرباء، نثريات...', tag: 'مصروف', cls: 't-red' }];
        if (isOwner) {
            tiles.push({ id: 'deposit',  title: 'إيداع / تمويل للدرج', sub: 'زيادة رأس المال', tag: 'إيداع',   cls: 't-green' });
            tiles.push({ id: 'withdraw', title: 'مسحوبات شخصية',       sub: 'سحب للمالك',      tag: 'مسحوبات', cls: 't-red' });
        }
        s3t.className = tiles.length === 1 ? 'tiles-grid cols-2' : 'tiles-grid';
    }

    s3t.innerHTML = tiles.map(o => `
        <button type="button" class="tile is-compact ${o.cls}" data-op="${esc(o.id)}" onclick="pickOp('${esc(o.id)}')">
            <div style="display:flex;width:100%;justify-content:space-between;align-items:center;gap:5px;">
                <span class="tile-title">${esc(o.title)}</span><span class="tile-tag">${esc(o.tag)}</span>
            </div>
            <span class="tile-sub">${esc(o.sub)}</span>
        </button>`).join('');
    s3.style.display = 'block';
    s3t.classList.remove('has-pick');
    document.getElementById('step3bTiles').classList.remove('has-pick');
    document.getElementById('step3bWrap').style.display = 'none';
    document.getElementById('stepAmountForm').style.display = 'none';
    animateTilesCascade(s3t);
    reveal(s3);
}

function pickOp(opId) {
    if (opId === 'go_transfer') { trFromId = st.accountId; go('transfer'); return; }
    st.op = opId; st.sub = null; st.isCredit = false;
    st.service = opId.startsWith('srv:') ? APP.services.find(x => x.id === Number(opId.slice(4))) : null;
    document.getElementById('step3Tiles').classList.add('has-pick');
    document.querySelectorAll('#step3Tiles .tile').forEach(el => el.classList.toggle('active', el.dataset.op === opId));

    const s3b = document.getElementById('step3bWrap'), s3bt = document.getElementById('step3bTiles');
    s3b.style.display = 'none';
    s3bt.classList.remove('has-pick');
    const s = APP.summary;

    if (opId === 'topup') {
        document.getElementById('step3bTitle').textContent = 'المكنة اتشحنت إزاي؟';
        s3bt.className = 'tiles-grid cols-4';
        const ms = [
            { id: 'cash',        title: 'من الدرج كاش',    sub: `متاح ${fmt(s.cash_liquidity)}` },
            { id: 'rep_credit',  title: 'آجل المندوب',     sub: 'شحن آجل علينا' },
            { id: 'rep_advance', title: 'من مقدم المندوب', sub: `لينا ${fmt(s.rep_advance)}` },
        ];
        opAccounts().filter(a => a.id !== st.accountId && !['comp','shop'].includes(a.ui_group)).forEach(a => {
            ms.push({ id: String(a.id), title: a.short_name, sub: `متاح ${fmt(a.balance)}` });
        });
        s3bt.innerHTML = ms.map(m => `<button type="button" class="tile is-compact t-rep" data-sub="${m.id}" onclick="pickSub('${m.id}')"><span class="tile-title">${esc(m.title)}</span><span class="tile-sub">${esc(m.sub)}</span></button>`).join('');
        s3b.style.display = 'block';
    } else if (opId === 'rep_credit' || opId === 'rep_use_advance') {
        document.getElementById('step3bTitle').textContent = 'المندوب شحن أي حساب؟';
        s3bt.className = 'tiles-grid';
        const topupSlugs = activeTools().filter(t => t.allow_topup === 1).map(t => t.slug);
        const ms = APP.accounts.filter(a => topupSlugs.includes(a.ui_group));
        s3bt.innerHTML = ms.map(a => `<button type="button" class="tile is-compact t-${esc(toolBySlug(a.ui_group)?.color||'blue')}" data-sub="${a.id}" onclick="pickSub('${a.id}')"><span class="tile-title">${esc(a.short_name)}</span><span class="tile-sub maskable">متاح ${fmt(a.balance)}</span></button>`).join('');
        s3b.style.display = 'block';
    } else if (opId === 'rep_advance' || opId === 'rep_pay') {
        document.getElementById('step3bTitle').textContent = 'دفعت للمندوب منين؟';
        s3bt.className = 'tiles-grid cols-4';
        const srcs = allOpWithCash();
        s3bt.innerHTML = srcs.map(a => `<button type="button" class="tile is-compact" data-sub="${a.id}" onclick="pickSub('${a.id}')"><span class="tile-title">${esc(a.short_name)}</span><span class="tile-sub maskable">متاح ${fmt(a.balance)}</span></button>`).join('');
        s3b.style.display = 'block';
    } else if (opId === 'expense') {
        document.getElementById('step3bTitle').textContent = 'اختار بند المصروف';
        s3bt.className = 'tiles-grid';
        s3bt.innerHTML = accsByGroup('exp').map(a => `<button type="button" class="tile is-compact t-red" data-sub="${a.id}" onclick="pickSub('${a.id}')"><span class="tile-title">${esc(a.short_name)}</span><span class="tile-sub">مصروف محل</span></button>`).join('');
        s3b.style.display = 'block';
    }

    const isSrv = !!st.service;
    document.getElementById('creditToggleWrap').style.display = (isSrv && st.service.flow === 'out' && st.service.allow_credit === 1) ? 'block' : 'none';
    document.getElementById('feeInputWrap').style.display = isSrv ? 'block' : 'none';
    document.getElementById('feeModeWrap').style.display = isSrv ? 'block' : 'none';
    document.getElementById('gainBox').style.display = isSrv ? 'block' : 'none';
    document.getElementById('inputsRow').style.gridTemplateColumns = isSrv ? '1fr 1fr' : '1fr';
    document.getElementById('inpFee').required = isSrv;

    if (isSrv) {
        const paysCust = st.service.flow === 'in';
        document.getElementById('lblAmount').textContent = paysCust ? 'السعر عليك: الكاش اللي هتسلمه (ج)' : (st.service.flow === 'pos_sale' ? 'مبلغ المشتريات بالكارت (ج)' : 'السعر عليك: المخصوم من الحساب (ج)');
        document.getElementById('lblFee').textContent = paysCust ? 'سعر البيع: اللي هينزل ع الحساب (ج)' : 'سعر البيع للعميل (ج)';
        setPaymentType(false);
        setFeeMode(st.service.default_fee_mode || (paysCust ? 'balance' : 'cash'));
    } else {
        st.feeMode = 'none';
        document.getElementById('lblAmount').textContent = 'المبلغ (ج)';
    }

    ['inpAmount','inpFee','inpNote','inpCustName','inpCustPhone'].forEach(id => document.getElementById(id).value = '');
    const hint = document.getElementById('custDebtHint'); if (hint) hint.textContent = '';
    const waitSub = s3b.style.display === 'block';
    document.getElementById('stepAmountForm').style.display = waitSub ? 'none' : 'block';
    syncRepPartyPicker();
    renderImpact();
    if (waitSub) reveal(s3b); else openAmount();
}

function pickSub(v) {
    st.sub = v;
    document.getElementById('step3bTiles').classList.add('has-pick');
    document.querySelectorAll('#step3bTiles .tile').forEach(el => el.classList.toggle('active', el.dataset.sub === String(v)));
    syncRepPartyPicker();
    renderImpact(); openAmount();
}

function needsRepParty() {
    return st.cat === 'rep' || (st.op === 'topup' && ['rep_credit', 'rep_advance'].includes(st.sub));
}

function syncRepPartyPicker() {
    const wrap = document.getElementById('repPartyWrap');
    if (!wrap) return;
    if (!needsRepParty()) {
        wrap.style.display = 'none';
        const nm = document.getElementById('inpNewRepName');
        if (nm) nm.required = false;
        return;
    }
    const sel = document.getElementById('selRepParty');
    const reps = repParties();
    sel.innerHTML = reps.map(p => {
        const tag = p.rep_advance > 0 ? `لينا ${fmt(p.rep_advance)} ج` : p.rep_debt > 0 ? `علينا ${fmt(p.rep_debt)} ج` : 'متصفي';
        return `<option value="${p.id}">${esc(p.name)} — ${tag}</option>`;
    }).join('') + `<option value="__new__">+ إضافة مندوب / مورد جديد...</option>`;
    if (st.repPartyId && reps.some(p => p.id === Number(st.repPartyId))) {
        sel.value = String(st.repPartyId);
    } else if (reps.length) {
        sel.value = String(reps[0].id);
        st.repPartyId = reps[0].id;
    } else {
        sel.value = '__new__';
    }
    wrap.style.display = 'block';
    onRepPartyChange();
}

function onRepPartyChange() {
    const sel = document.getElementById('selRepParty');
    const isNew = sel?.value === '__new__';
    const nf = document.getElementById('repNewFields');
    const nm = document.getElementById('inpNewRepName');
    const badge = document.getElementById('repBalBadge');
    if (nf) nf.style.display = isNew ? 'grid' : 'none';
    if (nm) nm.required = needsRepParty() && isNew;
    if (isNew) {
        st.repPartyId = null;
        if (badge) { badge.className = 'badge b-rep'; badge.textContent = 'مندوب جديد'; }
    } else {
        st.repPartyId = Number(sel.value) || null;
        const p = repParties().find(x => x.id === st.repPartyId);
        if (badge && p) {
            if (p.rep_advance > 0) { badge.className = 'badge b-green'; badge.textContent = `لينا عنده ${fmt(p.rep_advance)} ج`; }
            else if (p.rep_debt > 0) { badge.className = 'badge b-red'; badge.textContent = `علينا ليه ${fmt(p.rep_debt)} ج`; }
            else { badge.className = 'badge b-gray'; badge.textContent = 'متصفي (0.00)'; }
        }
    }
    renderImpact();
}

function getRepPayload() {
    if (!needsRepParty()) return {};
    const selVal = document.getElementById('selRepParty')?.value;
    if (selVal === '__new__') {
        return {
            rep_name: (document.getElementById('inpNewRepName')?.value || '').trim(),
            rep_phone: (document.getElementById('inpNewRepPhone')?.value || '').trim(),
        };
    }
    return { rep_party_id: Number(selVal) || 0 };
}

function selectedRepLabel() {
    const sel = document.getElementById('selRepParty');
    if (!sel) return 'المندوب';
    if (sel.value === '__new__') return (document.getElementById('inpNewRepName')?.value || '').trim() || 'مندوب جديد';
    return repParties().find(x => x.id === Number(sel.value))?.name || 'المندوب';
}

function setPaymentType(isCred) {
    st.isCredit = isCred;
    document.getElementById('btnPayCash').className = 'sw-btn' + (!isCred ? ' is-on-green' : '');
    document.getElementById('btnPayCredit').className = 'sw-btn' + (isCred ? ' is-on-rep' : '');
    document.getElementById('creditFields').style.display = isCred ? 'grid' : 'none';
    document.getElementById('inpCustName').required = isCred;
    document.getElementById('feeModeWrap').style.display = (st.service && !isCred) ? 'block' : 'none';
    renderImpact();
}

function setFeeMode(m) {
    st.feeMode = m;
    document.getElementById('btnFeeCash').className = 'sw-btn' + (m === 'cash' ? ' is-on-green' : '');
    document.getElementById('btnFeeBal').className  = 'sw-btn' + (m === 'balance' ? ' is-on-blue' : '');
    renderImpact();
}

function setAmt(v) { document.getElementById('inpAmount').value = v; renderImpact(); }
function nudgeAmt(d) { document.getElementById('inpAmount').value = r2((parseFloat(document.getElementById('inpAmount').value)||0) + d); renderImpact(); }
function addGain(v) { const c = parseFloat(document.getElementById('inpAmount').value)||0; if (c>0) { document.getElementById('inpFee').value = r2(c+v); renderImpact(); } }

function renderImpact() {
    const strip = document.getElementById('impactStrip'), btn = document.getElementById('btnSaveEntry'), box = document.getElementById('gainBox');
    strip.className = 'impact-strip';
    strip.style.display = 'none';
    const cost = r2(parseFloat(document.getElementById('inpAmount').value) || 0);
    const saleRaw = parseFloat(document.getElementById('inpFee').value);
    const gain = st.service ? (Number.isNaN(saleRaw) ? null : r2(saleRaw - cost)) : 0;

    if (st.service) {
        const ready = cost > 0 && gain !== null;
        box.className = 'gain-box' + (ready ? (gain < 0 ? ' bad' : ' good') : '');
        box.textContent = !ready ? 'مكسبك هيتحسب لوحده (شامل القروش)' : gain < 0 ? `سعر البيع أقل من السعر عليك بـ ${fmt(-gain)} ج`
            : `مكسبك: ${fmt(gain)} ج ${st.isCredit ? '(آجل)' : st.feeMode === 'cash' ? '(كاش بالدرج)' : '(رصيد ع الحساب)'}`;
        if (!ready || gain < 0) { btn.disabled = (gain !== null && gain < 0); return; }
    }
    if (cost <= 0) { btn.disabled = false; return; }

    // Client-side preview of balance check (also strictly enforced on MySQL FOR UPDATE!)
    const checks = [];
    const cashBal = APP.summary.cash_liquidity;
    const acc = accById(st.accountId);

    if (st.service && acc) {
        const f = st.service.flow;
        if (f === 'out') {
            if (st.isCredit || st.feeMode === 'cash') {
                checks.push([acc.short_name, acc.balance, cost]);
            } else {
                const netDec = r2(cost - gain);
                if (netDec > 0) checks.push([acc.short_name, acc.balance, netDec]);
            }
        } else if (f === 'in') {
            if (st.feeMode === 'balance') {
                checks.push(['الدرج (كاش)', cashBal, cost]);
            } else {
                const netCash = r2(cost - gain);
                if (netCash > 0) checks.push(['الدرج (كاش)', cashBal, netCash]);
            }
        }
    } else if (st.op === 'topup' && acc && st.sub !== 'rep_credit' && st.sub !== 'rep_advance') {
        const src = st.sub === 'cash' ? accBySlug('cash') : accById(st.sub);
        if (src) checks.push([src.short_name, src.balance, cost]);
    } else if (st.op === 'rep_advance' || st.op === 'rep_pay') {
        const src = accById(st.sub);
        if (src) checks.push([src.short_name, src.balance, cost]);
    } else if (st.op === 'expense' || st.op === 'withdraw') {
        checks.push(['الدرج (كاش)', cashBal, cost]);
    }

    const bad = checks.find(([, avail, need]) => r2(avail - need) < 0);
    if (bad) {
        strip.style.display = 'flex';
        strip.className = 'impact-strip is-blocked';
        strip.innerHTML = `ممنوع السالب: رصيد «${esc(bad[0])}» غير كافٍ — المتاح ${fmt(bad[1])} ج والمطلوب ${fmt(bad[2])} ج`;
        btn.disabled = true;
        return;
    }
    btn.disabled = false;
    strip.innerHTML = '';
}

async function saveEntry(e) {
    e.preventDefault();
    const form = e.target;
    await runLocked(form, async request_key => {
        const amount = r2(parseFloat(document.getElementById('inpAmount').value) || 0);
        const sale   = r2(parseFloat(document.getElementById('inpFee').value) || 0);
        const notes  = document.getElementById('inpNote').value.trim();

        try {
            let res;
            if (st.service) {
                res = await api('record_service', { method: 'POST', body: {
                    request_key, ui_cat: st.cat, account_id: st.accountId, service_id: st.service.id,
                    cost_amount: amount, sale_amount: sale, fee_mode: st.feeMode,
                    is_credit: st.isCredit,
                    customer_name: document.getElementById('inpCustName').value.trim(),
                    customer_phone: document.getElementById('inpCustPhone').value.trim(),
                    notes
                }});
            } else if (st.op === 'topup') {
                res = await api('record_topup', { method: 'POST', body: { request_key, target_account_id: st.accountId, source: st.sub, amount, notes, ...getRepPayload() } });
            } else if (['rep_advance','rep_pay','rep_credit','rep_use_advance'].includes(st.op)) {
                res = await api('record_rep', { method: 'POST', body: {
                    request_key, op: st.op, amount, notes, ...getRepPayload(),
                    target_account_id: ['rep_credit','rep_use_advance'].includes(st.op) ? Number(st.sub) : 0,
                    source_account_id: ['rep_advance','rep_pay'].includes(st.op) ? Number(st.sub) : 0
                }});
            } else if (['expense','deposit','withdraw'].includes(st.op)) {
                res = await api('record_cash', { method: 'POST', body: { request_key, op: st.op, expense_account_id: st.op === 'expense' ? Number(st.sub) : 0, amount, notes } });
            }
            await refreshBootstrap();
            resetEntry();
            renderRail(); updateStep1Totals();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            notifyDone(`✓ تم الترحيل بنجاح — قيد ${res.result.entry_no}`);
        } catch (ex) {
            toast(ex.message, !ex.isCancel);
        }
    });
}

function reveal(el) { setTimeout(() => el.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 50); }
function openAmount() { const f = document.getElementById('stepAmountForm'); f.style.display = 'block'; reveal(f); setTimeout(() => document.getElementById('inpAmount').focus({ preventScroll: true }), 70); }
function resetEntry() {
    st = { cat: null, accountId: null, op: null, service: null, sub: null, feeMode: 'cash', isCredit: false, repPartyId: null };
    ['step1Tiles','step2Tiles','step3Tiles','step3bTiles'].forEach(id => document.getElementById(id)?.classList.remove('has-pick'));
    document.querySelectorAll('#step1Tiles .tile').forEach(el => el.classList.remove('active'));
    ['step2Wrap','step3Wrap','step3bWrap','stepAmountForm','repPartyWrap','repNewFields'].forEach(id => { const el = document.getElementById(id); if (el) el.style.display = 'none'; });
    ['inpAmount','inpFee','inpNote','inpCustName','inpCustPhone','inpNewRepName','inpNewRepPhone'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    const hint = document.getElementById('custDebtHint'); if (hint) hint.textContent = '';
}

function renderRail() {
    const s = APP.summary;
    const toolRows = activeTools().map(t => {
        const val = t.slug === 'insta' ? r2(sumGroup('insta') + sumGroup('pool')) : sumGroup(t.slug);
        const lbl = t.slug === 'insta' ? 'إنستاباي / المجمع' : t.name;
        return `<div class="rail-row"><span><span class="dot" style="background:var(--${esc(t.color)});"></span> ${esc(lbl)}</span><strong style="color:var(--${esc(t.color)});">${fmt(val)} ج</strong></div>`;
    }).join('');
    const openReps = repParties().filter(p => p.rep_advance > 0 || p.rep_debt > 0);
    const repRowsHtml = openReps.length
        ? openReps.map(p => `<div class="rail-row"><span>${esc(p.name)}</span><strong style="color:${p.rep_advance>0?'var(--green)':'var(--red)'};">${p.rep_advance>0?'لينا '+fmt(p.rep_advance):'علينا '+fmt(p.rep_debt)} ج</strong></div>`).join('')
        : `<div class="rail-row"><span>المندوبين</span><strong style="color:var(--muted);">متصفي (0.00 ج)</strong></div>`;
    document.getElementById('railBalances').innerHTML = `
        <div class="rail-row"><span>الدرج (كاش)</span><strong>${fmt(s.cash_liquidity)} ج</strong></div>
        ${toolRows}
        ${repRowsHtml}`;
    document.getElementById('railProfCash').textContent = fmt(s.today_profit_cash) + ' ج';
    document.getElementById('railProfBal').textContent  = fmt(s.today_profit_bal) + ' ج';
    document.getElementById('railProfCred').textContent = fmt(s.today_profit_cred) + ' ج';
    document.getElementById('railProfTot').textContent  = fmt(s.today_profit_tot) + ' ج';
    document.getElementById('railRecent').innerHTML = (APP.today_recent || []).slice(0, 4).map(t => `
        <div class="rail-row"><div><div style="font-weight:700;font-size:0.76rem;">${esc(t.description)}</div><div style="font-size:0.67rem;color:var(--subtle);">${esc(t.entry_time)} · ${esc(t.entry_no)}</div></div><strong>${fmt(t.cost_amount)}</strong></div>`).join('') || '<div class="empty">لا توجد عمليات اليوم</div>';
}

// ═══════════ 3. DEBTS ═══════════
let lastDebts = [], lastReps = [], lastRepSettledOps = [];
function setDebtsMode(m) {
    debtsViewMode = m;
    document.querySelectorAll('#debtsModePills [data-dm]').forEach(el => el.classList.toggle('active', el.dataset.dm === m));
    renderDebtsTables();
}

function groupDebtsByParty(rows, kind) {
    const map = new Map();
    for (const x of rows) {
        if (x.kind !== kind) continue;
        const key = String(x.party_id || ('raw:' + x.party_name));
        if (!map.has(key)) {
            map.set(key, {
                party_id: Number(x.party_id || 0),
                party_name: x.party_name,
                party_phone: x.party_phone || '',
                total_amount: 0,
                paid_amount: 0,
                remaining: 0,
                open_count: 0,
                total_count: 0,
                latest_date: x.debt_date,
                items: []
            });
        }
        const g = map.get(key);
        g.total_amount = r2(g.total_amount + Number(x.total_amount));
        g.paid_amount  = r2(g.paid_amount + Number(x.paid_amount));
        g.remaining    = r2(g.remaining + Number(x.remaining));
        g.total_count++;
        if (x.remaining > 0) g.open_count++;
        g.items.push(x);
    }
    return [...map.values()].sort((a, b) => (b.remaining > 0 ? 1 : 0) - (a.remaining > 0 ? 1 : 0) || b.remaining - a.remaining);
}

async function loadDebts() {
    const show = document.getElementById('chkShowSettled').checked ? 1 : 0;
    const d = await api('debts_list', { params: { show_settled: show } });
    lastDebts = d.debts || [];
    lastReps  = d.reps || [];
    lastRepSettledOps = d.rep_settled_ops || [];
    const openR = lastDebts.filter(x => x.kind === 'receivable' && x.status === 'open');
    const openP = lastDebts.filter(x => x.kind === 'payable' && x.status === 'open');
    const cR = r2(openR.reduce((a,x)=>a+x.remaining,0)), oP = r2(openP.reduce((a,x)=>a+x.remaining,0));
    const repAdvList = lastReps.filter(r => r.advance > 0);
    const repDbtList = lastReps.filter(r => r.debt > 0);
    const openRecvParties = new Set(openR.map(x => String(x.party_id || x.party_name))).size + repAdvList.length;
    const openPayParties  = new Set(openP.map(x => String(x.party_id || x.party_name))).size + repDbtList.length;

    document.getElementById('dRecvSum').innerHTML = `${fmt(r2(cR + d.rep_advance))}<span class="cur">ج</span>`;
    document.getElementById('dRecvSub').textContent = `عملاء: ${fmt(cR)} · مقدم مندوبين: ${fmt(d.rep_advance)}`;
    document.getElementById('dPaySum').innerHTML  = `${fmt(r2(oP + d.rep_debt))}<span class="cur">ج</span>`;
    document.getElementById('dPaySub').textContent = `مندوبين: ${fmt(d.rep_debt)} · جهات أخرى: ${fmt(oP)}`;
    document.getElementById('dRecvCount').textContent = `${openRecvParties} أشخاص`;
    document.getElementById('dPayCount').textContent  = `${openPayParties} أشخاص`;

    const activeReps = lastReps.filter(r => r.advance > 0 || r.debt > 0);
    document.getElementById('dRepStatus').textContent = `${activeReps.length} مندوب`;
    document.getElementById('dRepAdvVal').innerHTML = `${fmt(d.rep_advance)}<span class="cur">ج</span>`;
    document.getElementById('dRepDebtVal').innerHTML = `${fmt(d.rep_debt)}<span class="cur">ج</span>`;

    renderDebtsTables();
    animateActiveView('debts');
}

function renderDebtsTables() {
    const showSettled = Boolean(document.getElementById('chkShowSettled')?.checked);
    const isParty = debtsViewMode === 'party';

    const repAdvRows = lastReps.filter(r => r.advance > 0 || (isParty && showSettled && Number(r.total_adv_in) > 0)).map(r => {
        const totA  = Math.max(Number(r.advance), Number(r.total_adv_in || 0));
        const usedA = r2(totA - Number(r.advance));
        return `<tr style="background:${r.advance>0?'#ebf8f1':'#f8fbf9'};">
            <td><span class="badge b-green">مندوب شحن</span> <strong style="cursor:pointer;" onclick="openPartyModal(${r.party_id})">${esc(r.party_name)}</strong>${r.party_phone?` <small dir="ltr">(${esc(r.party_phone)})</small>`:''}</td>
            <td>${r.advance>0 ? (usedA>0 ? `مقدم شحن · تم استلام ${fmt(usedA)}` : 'مقدم شحن') : 'مقدم سابق (متصفي)'}</td>
            <td>${fmt(totA)}</td>
            <td class="${r.advance>0?'pos':''}"><b>${r.advance>0?fmt(r.advance):'<span class="badge b-green">مسدّد ✓</span>'}</b></td>
            <td style="white-space:nowrap;">
                ${r.advance>0?`<button class="act-btn is-green" onclick="jumpRepOp('rep_use_advance',${r.party_id})">استلام شحن</button>`:''}
                <button class="act-btn is-green" onclick="openPartyModal(${r.party_id})">كشف</button>
            </td>
        </tr>`;
    }).join('');

    const repDebtRows = lastReps.filter(r => r.debt > 0 || (isParty && showSettled && Number(r.total_debt_in) > 0)).map(r => {
        const totD  = Math.max(Number(r.debt), Number(r.total_debt_in || 0));
        const paidD = r2(totD - Number(r.debt));
        return `<tr style="background:${r.debt>0?'#fff0ee':'#fff9f8'};">
            <td><span class="badge b-red">مندوب شحن</span> <strong style="cursor:pointer;" onclick="openPartyModal(${r.party_id})">${esc(r.party_name)}</strong>${r.party_phone?` <small dir="ltr">(${esc(r.party_phone)})</small>`:''}</td>
            <td>${r.debt>0 ? (paidD>0 ? `آجل شحن مكنة · مسدّد ${fmt(paidD)}` : 'آجل شحن مكنة') : 'آجل سابق (متصفي)'}</td>
            <td>${fmt(totD)}</td>
            <td class="${r.debt>0?'neg':''}"><b>${r.debt>0?fmt(r.debt):'<span class="badge b-green">مسدّد ✓</span>'}</b></td>
            <td style="white-space:nowrap;">
                ${r.debt>0?`<button class="act-btn is-red" onclick="jumpRepOp('rep_pay',${r.party_id})">سداد</button>`:''}
                <button class="act-btn is-red" onclick="openPartyModal(${r.party_id})">كشف</button>
            </td>
        </tr>`;
    }).join('');

    let recvBody = repAdvRows;
    let payBody  = repDebtRows;

    if (debtsViewMode === 'party') {
        recvBody += groupDebtsByParty(lastDebts, 'receivable').map(g => `<tr>
            <td><strong style="cursor:pointer;" onclick="${g.party_id?`openPartyModal(${g.party_id})`:''}">${esc(g.party_name)}</strong>${g.party_phone?` <small dir="ltr">(${esc(g.party_phone)})</small>`:''}</td>
            <td style="font-size:0.74rem;color:var(--muted);">${g.open_count ? `${g.open_count} عملية مفتوحة` : `${g.total_count} مسدّدة`} · آخرها ${esc(g.latest_date)}</td>
            <td>${fmt(g.total_amount)}</td>
            <td class="${g.remaining>0?'pos':''}"><b>${g.remaining>0?fmt(g.remaining):'<span class="badge b-green">مسدّد ✓</span>'}</b></td>
            <td style="white-space:nowrap;">
                ${g.remaining>0 && g.party_id ? `<button class="act-btn is-green" onclick="openSettleParty(${g.party_id},'receivable')">تحصيل</button>` : g.remaining>0 ? `<button class="act-btn is-green" onclick="openSettleDebt(${g.items.find(i=>i.remaining>0).id})">تحصيل</button>` : ''}
                ${g.party_id ? `<button class="act-btn is-green" onclick="openPartyModal(${g.party_id})">تفاصيل</button>` : ''}
            </td>
        </tr>`).join('');

        payBody += groupDebtsByParty(lastDebts, 'payable').map(g => `<tr>
            <td><strong style="cursor:pointer;" onclick="${g.party_id?`openPartyModal(${g.party_id})`:''}">${esc(g.party_name)}</strong>${g.party_phone?` <small dir="ltr">(${esc(g.party_phone)})</small>`:''}</td>
            <td style="font-size:0.74rem;color:var(--muted);">${g.open_count ? `${g.open_count} بند مفتوح` : `${g.total_count} مسدّدة`} · ${esc(g.latest_date)}</td>
            <td>${fmt(g.total_amount)}</td>
            <td class="${g.remaining>0?'neg':''}"><b>${g.remaining>0?fmt(g.remaining):'<span class="badge b-green">مسدّد ✓</span>'}</b></td>
            <td style="white-space:nowrap;">
                ${g.remaining>0 && g.party_id ? `<button class="act-btn is-red" onclick="openSettleParty(${g.party_id},'payable')">سداد</button>` : g.remaining>0 ? `<button class="act-btn is-red" onclick="openSettleDebt(${g.items.find(i=>i.remaining>0).id})">سداد</button>` : ''}
                ${g.party_id ? `<button class="act-btn is-red" onclick="openPartyModal(${g.party_id})">تفاصيل</button>` : ''}
            </td>
        </tr>`).join('');
    } else {
        if (showSettled) {
            recvBody += lastRepSettledOps.filter(x => x.ref_type === 'rep_use_advance').map(x => `<tr>
                <td><span class="badge b-green">مندوب شحن</span> <strong>${esc(x.party_name)}</strong><br><small style="color:var(--muted);">${esc(x.description)}</small></td>
                <td style="font-size:0.74rem;color:var(--muted);">${esc(x.entry_date)}</td>
                <td>${fmt(x.amount)}</td>
                <td><span class="badge b-green">تمت التصفية ✓</span></td>
                <td>${x.party_id?`<button class="act-btn is-green" onclick="openPartyModal(${x.party_id})">كشف</button>`:'—'}</td>
            </tr>`).join('');
            payBody += lastRepSettledOps.filter(x => x.ref_type === 'rep_pay').map(x => `<tr>
                <td><span class="badge b-red">مندوب شحن</span> <strong>${esc(x.party_name)}</strong><br><small style="color:var(--muted);">${esc(x.description)}</small></td>
                <td style="font-size:0.74rem;color:var(--muted);">${esc(x.entry_date)}</td>
                <td>${fmt(x.amount)}</td>
                <td><span class="badge b-green">مسدّد ✓</span></td>
                <td>${x.party_id?`<button class="act-btn is-red" onclick="openPartyModal(${x.party_id})">كشف</button>`:'—'}</td>
            </tr>`).join('');
        }
        recvBody += lastDebts.filter(x => x.kind === 'receivable').map(x => `<tr>
            <td><strong>${esc(x.party_name)}</strong> ${x.party_phone?`<small dir="ltr">(${esc(x.party_phone)})</small>`:''}<br><small style="color:var(--muted);">${esc(x.description)}</small></td>
            <td style="font-size:0.74rem;color:var(--muted);">${esc(x.debt_date)}</td>
            <td>${fmt(x.total_amount)}</td>
            <td class="${x.remaining>0?'pos':''}"><b>${x.remaining>0?fmt(x.remaining):'<span class="badge b-green">مسدّد ✓</span>'}</b></td>
            <td>${x.remaining>0?`<button class="act-btn is-green" onclick="openSettleDebt(${x.id})">تحصيل</button>`:'—'}</td>
        </tr>`).join('');

        payBody += lastDebts.filter(x => x.kind === 'payable').map(x => `<tr>
            <td><strong>${esc(x.party_name)}</strong><br><small style="color:var(--muted);">${esc(x.description)}</small></td>
            <td style="font-size:0.74rem;color:var(--muted);">${esc(x.debt_date)}</td>
            <td>${fmt(x.total_amount)}</td>
            <td class="${x.remaining>0?'neg':''}"><b>${x.remaining>0?fmt(x.remaining):'<span class="badge b-green">مسدّد ✓</span>'}</b></td>
            <td>${x.remaining>0?`<button class="act-btn is-red" onclick="openSettleDebt(${x.id})">سداد</button>`:'—'}</td>
        </tr>`).join('');
    }

    document.getElementById('debtsRecvTbody').innerHTML = recvBody || '<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--muted);">لا توجد مستحقات</td></tr>';
    document.getElementById('debtsPayTbody').innerHTML  = payBody  || '<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--muted);">لا توجد ديون علينا</td></tr>';
}

function openSettleDebt(id) {
    const d = lastDebts.find(x => x.id === id); if (!d) return;
    document.getElementById('sdId').value = id;
    document.getElementById('sdPartyId').value = '';
    document.getElementById('sdKind').value = '';
    document.getElementById('sdTitle').textContent = d.kind === 'receivable' ? `تحصيل من ${d.party_name}` : `سداد لـ ${d.party_name}`;
    document.getElementById('sdInfo').innerHTML = `<strong>${esc(d.party_name)}</strong> — ${esc(d.description)}<br>المتبقي: <b>${fmt(d.remaining)} ج</b> (مسدّد سابقاً: ${fmt(d.paid_amount)} ج)`;
    document.getElementById('sdAmount').value = d.remaining;
    document.getElementById('sdAmount').max = d.remaining;
    document.getElementById('sdAccLabel').textContent = d.kind === 'receivable' ? 'استلمت الفلوس فين؟' : 'دفعت منين؟';
    const opts = [accBySlug('cash'), ...opAccounts()].filter(Boolean);
    document.getElementById('sdAccount').innerHTML = opts.map(a => `<option value="${a.id}">${esc(a.short_name)} (متاح: ${fmt(a.balance)} ج)</option>`).join('');
    document.getElementById('sdErr').textContent = '';
    document.getElementById('settleDebtModal').classList.add('open');
}

function openSettleParty(partyId, kind) {
    const g = groupDebtsByParty(lastDebts, kind).find(x => x.party_id === Number(partyId));
    if (!g || g.remaining <= 0) return;
    document.getElementById('sdId').value = '';
    document.getElementById('sdPartyId').value = partyId;
    document.getElementById('sdKind').value = kind;
    document.getElementById('sdTitle').textContent = kind === 'receivable' ? `تحصيل إجمالي من ${g.party_name}` : `سداد إجمالي لـ ${g.party_name}`;
    document.getElementById('sdInfo').innerHTML = `<strong>${esc(g.party_name)}</strong> (${g.open_count} بنود مفتوحة)<br>إجمالي المتبقي: <b>${fmt(g.remaining)} ج</b> (مسدّد سابقاً: ${fmt(g.paid_amount)} ج)<br><small style="color:var(--muted);">يتوزع تلقائياً على الفواتير المفتوحة من الأقدم للأحدث</small>`;
    document.getElementById('sdAmount').value = g.remaining;
    document.getElementById('sdAmount').max = g.remaining;
    document.getElementById('sdAccLabel').textContent = kind === 'receivable' ? 'استلمت الفلوس فين؟' : 'دفعت منين؟';
    const opts = [accBySlug('cash'), ...opAccounts()].filter(Boolean);
    document.getElementById('sdAccount').innerHTML = opts.map(a => `<option value="${a.id}">${esc(a.short_name)} (متاح: ${fmt(a.balance)} ج)</option>`).join('');
    document.getElementById('sdErr').textContent = '';
    document.getElementById('settleDebtModal').classList.add('open');
}

async function submitDebtSettle(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            const pId = Number(document.getElementById('sdPartyId').value || 0);
            const body = {
                request_key,
                account_id: Number(document.getElementById('sdAccount').value),
                amount: parseFloat(document.getElementById('sdAmount').value)
            };
            if (pId > 0) {
                body.party_id = pId;
                body.kind = document.getElementById('sdKind').value;
            } else {
                body.debt_id = Number(document.getElementById('sdId').value);
            }
            const r = await api('debt_settle', { method: 'POST', body });
            closeModal('settleDebtModal');
            closeModal('partyModal');
            await refreshBootstrap(); await loadDebts();
            notifyDone(`✓ تم ترحيل القيد ${r.result.entry_no}`);
        } catch (ex) {
            document.getElementById('sdErr').textContent = ex.message;
            if (!ex.isCancel) playSound('error');
        }
    });
}

let lastPartyStmt = null, activePartyId = null;
const stmtBalLabel = v => v > 0 ? `${fmt(v)} ج <small>(لينا)</small>` : v < 0 ? `${fmt(-v)} ج <small>(علينا)</small>` : '0.00 ج <small>(متصفي)</small>';

async function openPartyModal(partyId, keepFilters = false) {
    if (!partyId) return;
    activePartyId = Number(partyId);
    if (!keepFilters) {
        const f = document.getElementById('pmFrom'), t = document.getElementById('pmTo'), hv = document.getElementById('pmHideVoid');
        if (f) f.value = '';
        if (t) t.value = '';
        if (hv) hv.checked = true;
    }
    try {
        const from = document.getElementById('pmFrom')?.value || '';
        const to   = document.getElementById('pmTo')?.value || '';
        const include_voided = document.getElementById('pmHideVoid')?.checked ? 0 : 1;
        const d = await api('party_statement', { params: { party_id: activePartyId, from, to, include_voided } });
        lastPartyStmt = d;

        const pt = d.party;
        const kindAr = pt.kind === 'rep' ? 'مندوب شحن / مورد' : pt.kind === 'vendor' ? 'مورد / جهة' : 'عميل';
        document.getElementById('pmTitle').textContent = `كشف حساب: ${pt.name}`;

        const netNow = pt.kind === 'rep' ? r2(d.rep_advance - d.rep_debt) : r2(d.recv_remaining - d.pay_remaining);
        const balBadge = netNow > 0
            ? `<span class="badge b-green">لينا عنده الآن: ${fmt(netNow)} ج</span>`
            : netNow < 0
            ? `<span class="badge b-red">علينا ليه الآن: ${fmt(-netNow)} ج</span>`
            : '<span class="badge b-gray">متصفي (0.00 ج)</span>';

        document.getElementById('pmSummary').innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                <div><strong>${esc(pt.name)}</strong> <span class="badge b-gray">${kindAr}</span>${pt.phone?` <small dir="ltr">${esc(pt.phone)}</small>`:''}</div>
                <div>${balBadge}</div>
            </div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;text-align:center;">
                <div style="background:#fff;border:1px solid var(--line);border-radius:7px;padding:5px;"><small style="color:var(--muted);display:block;">عليه / لينا</small><b>${fmt(d.total_debit)} ج</b></div>
                <div style="background:#fff;border:1px solid var(--line);border-radius:7px;padding:5px;"><small style="color:var(--muted);display:block;">له / سداد</small><b>${fmt(d.total_credit)} ج</b></div>
                <div style="background:#fff;border:1px solid var(--line);border-radius:7px;padding:5px;"><small style="color:var(--muted);display:block;">رصيد نهاية الفترة</small><b class="${d.closing_balance>0?'pos':d.closing_balance<0?'neg':''}">${stmtBalLabel(d.closing_balance)}</b></div>
            </div>`;

        const openItems = d.open_debts || [];
        let itemsHtml = '';
        if (openItems.length) {
            itemsHtml = `<h4 style="font-size:0.8rem;margin:6px 0;">الفواتير والبنود المفتوحة (${openItems.length})</h4>
                <div class="table-wrap" style="margin-bottom:10px;"><table><thead><tr><th>التاريخ</th><th>البيان</th><th>الإجمالي</th><th>المسدّد</th><th>المتبقي</th><th></th></tr></thead>
                <tbody>${openItems.map(x => `<tr>
                    <td style="font-size:0.73rem;">${esc(x.debt_date)}</td>
                    <td>${esc(x.description)}${x.entry_no?` <small style="color:var(--muted);">(${esc(x.entry_no)})</small>`:''}</td>
                    <td>${fmt(x.total_amount)}</td>
                    <td>${fmt(x.paid_amount)}</td>
                    <td class="${x.kind==='receivable'?'pos':'neg'}"><b>${fmt(x.remaining)}</b></td>
                    <td><button class="act-btn" onclick="openSettleDebt(${x.id})">${x.kind==='receivable'?'تحصيل':'سداد'}</button></td>
                </tr>`).join('')}</tbody></table></div>`;
        }

        const openRowHtml = from && d.opening_balance !== 0
            ? `<tr style="background:var(--soft);font-weight:700;"><td colspan="3">رصيد سابق قبل ${esc(from)}</td><td>${d.opening_balance>0?fmt(d.opening_balance):'—'}</td><td>${d.opening_balance<0?fmt(-d.opening_balance):'—'}</td><td>${stmtBalLabel(d.opening_balance)}</td></tr>`
            : '';

        const movRows = (d.entries || []).map(en => `<tr style="${en.status==='voided'?'opacity:.55;text-decoration:line-through;':''}">
            <td style="font-size:0.72rem;color:var(--muted);white-space:nowrap;">${esc(en.entry_date)}<br>${esc(en.entry_time)}</td>
            <td><b>${esc(en.entry_no)}</b></td>
            <td>${esc(en.description)}${en.notes?`<br><small style="color:var(--muted);">${esc(en.notes)}</small>`:''}</td>
            <td class="pos">${en.debit>0?fmt(en.debit):'—'}</td>
            <td style="color:var(--blue);">${en.credit>0?fmt(en.credit):'—'}</td>
            <td style="font-weight:700;white-space:nowrap;">${stmtBalLabel(en.running_balance)}</td>
        </tr>`).join('');

        const entriesHtml = `<h4 style="font-size:0.8rem;margin:6px 0;">كشف الحركات التفصيلي</h4>
            <div class="table-wrap"><table><thead><tr><th>التاريخ</th><th>القيد</th><th>البيان</th><th>عليه</th><th>له / سداد</th><th>الرصيد</th></tr></thead>
            <tbody>${openRowHtml}${movRows || (!openRowHtml ? '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:14px;">لا توجد حركات في هذه الفترة</td></tr>' : '')}</tbody></table></div>`;

        document.getElementById('pmBody').innerHTML = itemsHtml + entriesHtml;
        let footHtml = `<button type="button" class="nav-right-btn" onclick="printPartyStatement()"><svg class="ic"><use href="#i-print"/></svg> طباعة كشف حساب (A4)</button><button type="button" class="nav-right-btn" onclick="closeModal('partyModal')">إغلاق</button>`;
        if (pt.kind === 'rep') {
            if (d.rep_debt > 0) footHtml = `<button type="button" class="submit-btn is-sm" onclick="closeModal('partyModal');jumpRepOp('rep_pay',${pt.id})">سداد لـ ${esc(pt.name)}</button>` + footHtml;
            if (d.rep_advance > 0) footHtml = `<button type="button" class="submit-btn is-sm" onclick="closeModal('partyModal');jumpRepOp('rep_use_advance',${pt.id})">استلام شحن من ${esc(pt.name)}</button>` + footHtml;
        } else if (d.recv_remaining > 0) {
            footHtml = `<button type="button" class="submit-btn is-sm" onclick="openSettleParty(${pt.id},'receivable')">تحصيل إجمالي (${fmt(d.recv_remaining)} ج)</button>` + footHtml;
        } else if (d.pay_remaining > 0) {
            footHtml = `<button type="button" class="submit-btn is-sm" onclick="openSettleParty(${pt.id},'payable')">سداد إجمالي (${fmt(d.pay_remaining)} ج)</button>` + footHtml;
        }
        document.getElementById('pmFoot').innerHTML = footHtml;
        document.getElementById('partyModal').classList.add('open');
    } catch (ex) { toast(ex.message, true); }
}

function reloadPartyModal() {
    if (activePartyId) openPartyModal(activePartyId, true);
}

function printPartyStatement() {
    if (!lastPartyStmt) return;
    const d = lastPartyStmt, pt = d.party;
    const kindAr = pt.kind === 'rep' ? 'مندوب شحن / مورد' : pt.kind === 'vendor' ? 'مورد / جهة' : 'عميل';
    const r = d.range || {};
    const periodTxt = (r.from && r.to) ? `من ${r.from} إلى ${r.to}` : r.from ? `من ${r.from} حتى اليوم` : r.to ? `من البداية حتى ${r.to}` : 'من البداية حتى تاريخه';
    const nowStr = new Date().toLocaleString('ar-EG', { dateStyle: 'medium', timeStyle: 'short' });
    const netEnd = r2(d.closing_balance);
    const balStatus = netEnd > 0 ? 'مستحق للمحل عند العميل / الطرف' : netEnd < 0 ? 'مستحق علينا للطرف / المورد' : 'الحساب متصفي';

    const openRow = (r.from && d.opening_balance !== 0)
        ? `<tr style="background:#f2f8f7;font-weight:700;"><td>—</td><td>${esc(r.from)}</td><td>—</td><td>رصيد ما قبل الفترة</td><td>${d.opening_balance>0?fmt(d.opening_balance):'—'}</td><td>${d.opening_balance<0?fmt(-d.opening_balance):'—'}</td><td>${stmtBalLabel(d.opening_balance)}</td></tr>`
        : '';

    const rowsHtml = (d.entries || []).map((en, idx) => `
        <tr style="${en.status==='voided'?'opacity:.6;text-decoration:line-through;':''}">
            <td>${idx + 1}</td>
            <td style="white-space:nowrap;">${esc(en.entry_date)} <small>${esc(en.entry_time)}</small></td>
            <td><b>${esc(en.entry_no)}</b></td>
            <td>${esc(en.description)}${en.notes?`<br><small style="color:#546662;">${esc(en.notes)}</small>`:''}</td>
            <td>${en.debit>0?fmt(en.debit):'—'}</td>
            <td>${en.credit>0?fmt(en.credit):'—'}</td>
            <td style="font-weight:700;white-space:nowrap;">${stmtBalLabel(en.running_balance)}</td>
        </tr>`).join('');

    const openBills = d.open_debts || [];
    const billsBlock = openBills.length ? `
        <div style="margin-top:10px;">
            <div style="font-size:0.82rem;font-weight:800;margin-bottom:5px;color:#0f3f3a;">بيان البنود المفتوحة حالياً (${openBills.length})</div>
            <table class="stmt-tbl">
                <thead><tr><th>التاريخ</th><th>القيد</th><th>البيان</th><th>قيمة البند</th><th>المسدّد</th><th>المتبقي</th></tr></thead>
                <tbody>${openBills.map(x => `<tr>
                    <td>${esc(x.debt_date)}</td>
                    <td>${esc(x.entry_no||'—')}</td>
                    <td>${esc(x.description)}</td>
                    <td>${fmt(x.total_amount)} ج</td>
                    <td>${fmt(x.paid_amount)} ج</td>
                    <td><b>${fmt(x.remaining)} ج</b></td>
                </tr>`).join('')}</tbody>
            </table>
        </div>` : '';

    document.getElementById('printStatementArea').innerHTML = `
        <div class="stmt-head">
            <div>
                <div class="stmt-shop">${esc(APP.shop_name || 'دفتر المحل')}</div>
                <div class="stmt-sub">${esc(APP.shop_subtitle || 'خدمات الدفع الإلكتروني')}</div>
                <div class="stmt-sub">تاريخ الطباعة: ${esc(nowStr)} · طبع بواسطة: ${esc(APP.user?.display_name || 'المدير')}</div>
            </div>
            <div class="stmt-badge">
                <strong>كشف حساب تفصيلي</strong>
                <small>${esc(kindAr)} · رقم الطرف #${pt.id}</small>
            </div>
        </div>
        <div class="stmt-info">
            <div><b>الاسم / الجهة:</b> ${esc(pt.name)}</div>
            <div><b>رقم الهاتف:</b> <span dir="ltr">${esc(pt.phone || '—')}</span></div>
            <div><b>التصنيف:</b> ${esc(kindAr)}</div>
            <div><b>فترة الكشف:</b> ${esc(periodTxt)}</div>
        </div>
        <div class="stmt-kpis">
            <div class="stmt-kpi"><span>رصيد سابق</span><strong>${fmt(Math.abs(d.opening_balance))} ج</strong></div>
            <div class="stmt-kpi"><span>إجمالي عليه</span><strong>${fmt(d.total_debit)} ج</strong></div>
            <div class="stmt-kpi"><span>إجمالي له / السداد</span><strong>${fmt(d.total_credit)} ج</strong></div>
            <div class="stmt-kpi is-bal"><span>صافي الرصيد النهائي</span><strong>${fmt(Math.abs(netEnd))} ج</strong><small style="display:block;font-size:0.68rem;color:#0f3f3a;">${esc(balStatus)}</small></div>
        </div>
        <table class="stmt-tbl">
            <thead><tr><th>#</th><th>التاريخ</th><th>رقم القيد</th><th>البيان والملاحظة</th><th>عليه</th><th>له / سداد</th><th>الرصيد</th></tr></thead>
            <tbody>${openRow}${rowsHtml || (!openRow ? '<tr><td colspan="7" style="text-align:center;padding:16px;color:#546662;">لا توجد حركات مسجلة في هذه الفترة</td></tr>' : '')}</tbody>
            <tfoot><tr><td colspan="4">الإجمالي خلال الفترة</td><td>${fmt(d.total_debit)} ج</td><td>${fmt(d.total_credit)} ج</td><td>${stmtBalLabel(netEnd)}</td></tr></tfoot>
        </table>
        ${billsBlock}
        <div class="stmt-sign">
            <div><b>توقيع المحل / المحاسب</b><span>........................................</span></div>
            <div><b>توقيع المستلم (${esc(pt.name)})</b><span>........................................</span></div>
        </div>`;

    document.body.classList.add('is-printing-stmt');
    const cleanup = () => {
        document.body.classList.remove('is-printing-stmt');
        window.removeEventListener('afterprint', cleanup);
    };
    window.addEventListener('afterprint', cleanup);
    setTimeout(() => window.print(), 60);
}

function syncAddDebtHint() {
    const kind = document.getElementById('adKind').value;
    const mode = document.getElementById('adMode').value;
    const h = document.getElementById('adModeHint');
    if (!h) return;
    if (kind === 'receivable') {
        h.textContent = mode === 'cash'
            ? 'سيتم خصم المبلغ من درج الكاش الآن وتسجيله كمستحق لينا عند العميل.'
            : 'لتسجيل حساب قديم لينا برّه بدون خصم أي فلوس من الدرج الآن.';
    } else {
        h.textContent = mode === 'cash'
            ? 'سيتم إضافة المبلغ لدرج الكاش الآن وتسجيله كدين علينا.'
            : 'لتسجيل دين قديم علينا بدون زيادة الكاش في الدرج الآن.';
    }
}

function openAddDebtModal(kind) {
    document.getElementById('adKind').value = kind;
    document.getElementById('adTitle').textContent = kind === 'receivable' ? 'إضافة مستحق لينا' : 'إضافة دين علينا';
    const sel = document.getElementById('adMode');
    if (sel) {
        sel.options[0].textContent = kind === 'receivable'
            ? 'حساب قديم عند العميل (لا يخصم من الدرج)'
            : 'حساب قديم علينا (لا يغير الكاش بالدرج)';
        sel.options[1].textContent = kind === 'receivable'
            ? 'طلّعتله الفلوس كاش من الدرج دلوقتي'
            : 'استلمت منه الفلوس كاش وحطيتها في الدرج';
        sel.value = 'book';
    }
    syncAddDebtHint();
    ['adParty','adPhone','adAmount','adDesc'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('addDebtModal').classList.add('open');
}

async function submitManualDebt(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            const r = await api('debt_create', { method: 'POST', body: {
                request_key,
                kind: document.getElementById('adKind').value,
                party_name: document.getElementById('adParty').value.trim(),
                party_phone: document.getElementById('adPhone').value.trim(),
                amount: parseFloat(document.getElementById('adAmount').value),
                description: document.getElementById('adDesc').value.trim(),
                effect_mode: document.getElementById('adMode').value
            }});
            closeModal('addDebtModal');
            await refreshBootstrap(); await loadDebts();
            notifyDone(`✓ تم تسجيل البند — قيد ${r.result.entry_no}`);
        } catch (ex) { toast(ex.message, !ex.isCancel); }
    });
}

// ═══════════ 4. TRANSFER & EOD SETTLEMENT ═══════════
let eodSelectedKind = 'direct_transfer';
function renderTransfer() {
    const uns = APP.summary.unsettled_by_acc || {};
    const keys = Object.keys(uns);
    document.getElementById('eodCardsWrap').innerHTML = keys.map(aid => {
        const a = accById(aid); if (!a) return '';
        return `<button type="button" class="tile is-compact t-teal" onclick="fillEod(${a.id},${uns[aid]})">
            <span class="tile-title">${esc(a.short_name)}</span>
            <span class="tile-sub">أرباح رصيد غير مُسوّاة اليوم: <b>${fmt(uns[aid])} ج</b></span>
            <span class="tile-tag" style="background:var(--teal-bg);color:var(--accent-dark);">اضغط للتعبئة ←</span>
        </button>`;
    }).join('') || '<div class="empty" style="grid-column:1/-1;">كل عمولات الرصيد اليوم مُسوّاة — أو حوّل أي مبلغ بحرّية بالأسفل</div>';

    const ops = opAccounts();
    const cash = accBySlug('cash');
    const allTransferAccs = [cash, ...ops].filter(Boolean);
    const ef = document.getElementById('eodFrom');
    const et = document.getElementById('eodTo');
    const desiredFrom = trFromId && accById(trFromId) ? String(trFromId) : (ef.value || String((allTransferAccs.find(a => Number(a.balance) > 0) || allTransferAccs[1] || allTransferAccs[0] || {}).id || ''));
    if (trFromId) trFromId = null;

    ef.innerHTML = allTransferAccs.map(a => `<option value="${a.id}">${esc(a.short_name)} (${fmt(a.balance)} ج)</option>`).join('');
    if (desiredFrom && allTransferAccs.some(a => String(a.id) === desiredFrom)) ef.value = desiredFrom;

    const pt = et.value || String(cash?.id || (allTransferAccs.find(a => String(a.id) !== ef.value) || {}).id || '');
    et.innerHTML = allTransferAccs.map(a => `<option value="${a.id}">${esc(a.short_name)} (${fmt(a.balance)} ج)</option>`).join('');
    if (pt && allTransferAccs.some(a => String(a.id) === pt)) et.value = pt;
    if (ef.value === et.value && allTransferAccs.length > 1) {
        const alt = allTransferAccs.find(a => String(a.id) !== ef.value);
        if (alt) et.value = String(alt.id);
    }
    updateEodHint();
}

function fillEod(aid, val) {
    eodSelectedKind = 'eod_settle';
    document.getElementById('eodFrom').value = String(aid);
    document.getElementById('eodTo').value = String(accBySlug('cash')?.id || '');
    document.getElementById('eodAmount').value = r2(val);
    document.getElementById('eodNote').value = `تسوية عمولات ${accById(aid)?.short_name || ''} للدرج`;
    updateEodHint();
}

function swapTransferAccounts() {
    const ef = document.getElementById('eodFrom'), et = document.getElementById('eodTo');
    const tmp = ef.value;
    ef.value = et.value;
    et.value = tmp;
    eodSelectedKind = 'direct_transfer';
    updateEodHint();
}

function fillAllFromBal() {
    const f = accById(document.getElementById('eodFrom').value);
    if (!f) return;
    document.getElementById('eodAmount').value = r2(Math.max(0, Number(f.balance || 0)));
    updateEodHint();
}

function updateEodHint() {
    const f = accById(document.getElementById('eodFrom').value), t = accById(document.getElementById('eodTo').value);
    const amt = r2(parseFloat(document.getElementById('eodAmount').value) || 0);
    const h = document.getElementById('eodHint'), b = document.getElementById('btnEodSubmit');
    h.className = 'impact-strip';
    if (!f || !t || f.id === t.id) { h.className = 'impact-strip is-blocked'; h.innerHTML = 'اختار حسابين مختلفين للتحويل'; b.disabled = true; return; }
    if (amt > 0 && r2(f.balance - amt) < 0) {
        h.className = 'impact-strip is-blocked';
        h.innerHTML = `ممنوع السالب: المتاح في ${esc(f.short_name)} هو ${fmt(f.balance)} ج`;
        b.disabled = true; return;
    }
    b.disabled = false;
    h.innerHTML = amt > 0
        ? `<span class="badge b-red">${esc(f.short_name)}: ${fmt(f.balance)} ← ${fmt(r2(f.balance - amt))} ج</span> <span class="badge b-green">${esc(t.short_name)}: ${fmt(t.balance)} ← ${fmt(r2(t.balance + amt))} ج</span> <span class="badge b-gray">الربح ورأس المال: بدون تغيير</span>`
        : `تحويل مباشر من <b>${esc(f.short_name)}</b> ← إلى <b>${esc(t.short_name)}</b> بدون تغيير الربح أو رأس المال.`;
}

async function submitEod(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            const toAcc = accById(document.getElementById('eodTo').value);
            const note  = document.getElementById('eodNote').value.trim();
            const kind  = (eodSelectedKind === 'eod_settle' && toAcc?.slug === 'cash') ? 'eod_settle' : 'direct_transfer';
            const r = await api('record_transfer', { method: 'POST', body: {
                request_key, kind,
                from_account_id: Number(document.getElementById('eodFrom').value),
                to_account_id: Number(document.getElementById('eodTo').value),
                amount: parseFloat(document.getElementById('eodAmount').value),
                notes: note
            }});
            eodSelectedKind = 'direct_transfer';
            document.getElementById('eodAmount').value = ''; document.getElementById('eodNote').value = '';
            await refreshBootstrap(); renderTransfer();
            notifyDone(`✓ تم ${kind === 'eod_settle' ? 'ترحيل التسوية' : 'التحويل'} — قيد ${r.result.entry_no}`);
        } catch (ex) { toast(ex.message, !ex.isCancel); }
    });
}

// ═══════════ 5. LOG & ENTRY DETAILS MODAL ═══════════
function setLogDate(m) { logDateMode = m; document.querySelectorAll('#logDatePills .f-pill').forEach(el => el.classList.toggle('active', el.dataset.ld === m)); loadLog(); }
function setLogCat(c)  { logCat = c; document.querySelectorAll('#logCatPills .f-pill').forEach(el => el.classList.toggle('active', el.dataset.f === c)); loadLog(); }
function debounceLog() { clearTimeout(logTimer); logTimer = setTimeout(loadLog, 220); }

async function loadLog() {
    try {
        const d = await api('log_list', { params: { date_mode: logDateMode, cat: logCat, q: document.getElementById('logSearch').value.trim() } });
        const isOwner = APP.user?.role === 'owner';
        document.getElementById('logTbody').innerHTML = (d.rows || []).map(t => {
            const canVoid = isOwner && t.status === 'posted' && t.ref_type !== 'reversal';
            return `<tr class="${t.status==='voided'?'is-voided':''}">
                <td style="white-space:nowrap;font-size:0.74rem;color:var(--muted);"><b>${esc(t.entry_no)}</b><br>${esc(t.entry_date)} · ${esc(t.entry_time)}</td>
                <td>${catBadge(t.ui_cat)}${t.group_name?`<br><span class="badge b-${esc(t.group_color||'gray')}">${esc(t.group_name)}</span>`:''}</td>
                <td class="desc-col">
                    <div style="font-weight:700;">${esc(t.description)}</div>
                    <small style="color:var(--muted);">${esc(t.acc_short||'')} · أنشأه: ${esc(t.user_name||'—')}</small>
                    ${editBadge(t)}
                </td>
                <td style="font-weight:800;white-space:nowrap;">${fmt(t.cost_amount)} ج${t.sale_amount > t.cost_amount ? `<br><small style="color:var(--muted);">بيع ${fmt(t.sale_amount)}</small>` : ''}</td>
                <td style="white-space:nowrap;">${profitBadge(t)}</td>
                <td>${effectsHtml(t.effects)}</td>
                <td style="font-size:0.73rem;color:var(--muted);max-width:150px;">${t.party_name?`<b>${esc(t.party_name)}</b><br>`:''}${esc(t.notes||'—')}</td>
                <td class="no-print" style="white-space:nowrap;"><div class="act-group">
                    ${t.can_edit ? `<button class="act-btn is-rep" onclick="openEditEntry(${t.id})">تعديل</button>` : ''}
                    ${canVoid ? `<button class="del-btn" onclick="voidEntry(${t.id},'${esc(t.entry_no)}')">إلغاء</button>` : ''}
                </div></td>
            </tr>`;
        }).join('') || '<tr><td colspan="8" style="text-align:center;padding:24px;color:var(--muted);">لا توجد عمليات مطابقة</td></tr>';
    } catch (ex) { toast(ex.message, true); }
}

async function openEntryModal(id) {
    try {
        const d = await api('entry_details', { params: { id } });
        const en = d.entry;
        document.getElementById('emTitle').textContent = `تفاصيل القيد ${en.entry_no} (${en.status === 'posted' ? 'مرحّل' : 'ملغي'})`;
        let td = 0, tc = 0;
        const rows = d.lines.map(l => {
            td = r2(td + Number(l.debit)); tc = r2(tc + Number(l.credit));
            return `<tr>
                <td><b>${esc(l.account_name)}</b>${l.party_name?`<br><small>${esc(l.party_name)}</small>`:''}</td>
                <td class="pos"><b>${Number(l.debit)>0?fmt(l.debit):'—'}</b></td>
                <td style="color:var(--blue);"><b>${Number(l.credit)>0?fmt(l.credit):'—'}</b></td>
                <td style="font-size:0.74rem;color:var(--muted);">${esc(l.line_note||'—')}</td>
            </tr>`;
        }).join('');
        const prevBtn = (APP.user?.role === 'owner' && en.replaces_entry_id)
            ? ` · <button type="button" class="act-btn" onclick="openEntryModal(${Number(en.replaces_entry_id)})">عرض السابق ${esc(en.replaces_entry_no||'')}</button>`
            : '';
        const editMeta = en.edited_at
            ? `<div><b>${en.status==='voided'?'أُلغي بواسطة':'آخر تعديل بواسطة'}:</b> ${esc(en.editor_name||'—')} · <span dir="ltr">${esc(fmtDt(en.edited_at))}</span>${prevBtn}</div>`
            : '';
        document.getElementById('emBody').innerHTML = `
            <div style="background:var(--soft);padding:10px 12px;border-radius:10px;margin-bottom:10px;font-size:0.81rem;line-height:1.65;">
                <div><b>البيان:</b> ${esc(en.description)}</div>
                <div><b>التاريخ:</b> ${esc(en.entry_date)} · ${esc(String(en.entry_time).slice(0,5))} · <b>أُنشئ بواسطة:</b> ${esc(en.user_name||'—')} <small style="color:var(--subtle);">(${esc(fmtDt(en.created_at))})</small></div>
                ${editMeta}
                ${en.notes ? `<div><b>ملاحظات:</b> ${esc(en.notes)}</div>` : ''}
            </div>
            ${auditLogHtml(en.edit_log, 'سجل التعديلات والإلغاء')}
            <table><thead><tr><th>الحساب</th><th>مدين</th><th>دائن</th><th>شرح السطر</th></tr></thead>
            <tbody>${rows}</tbody>
            <tfoot><tr><td>الإجمالي (${td===tc?'متزن ✓':'فرق'})</td><td class="pos">${fmt(td)}</td><td style="color:var(--blue);">${fmt(tc)}</td><td></td></tr></tfoot></table>`;
        const canVoid = APP.user?.role === 'owner' && en.status === 'posted' && en.ref_type !== 'reversal' && Number(en.is_opening) === 0;
        document.getElementById('emFoot').innerHTML = `
            <button class="nav-right-btn" onclick="closeModal('entryModal')">إغلاق</button>
            ${en.can_edit ? `<button class="submit-btn is-sm" onclick="closeModal('entryModal');openEditEntry(${en.id})">✎ تعديل العملية</button>` : ''}
            ${canVoid ? `<button class="submit-btn is-sm is-danger" onclick="closeModal('entryModal');voidEntry(${en.id},'${esc(en.entry_no)}')">إلغاء بقيد عكسي</button>` : ''}`;
        document.getElementById('entryModal').classList.add('open');
    } catch (ex) { toast(ex.message, true); }
}

let editingEntry = null;
const accOptsHtml = (list, selId) => list.map(a => `<option value="${a.id}" ${Number(selId)===a.id?'selected':''}>${esc(a.short_name)} (${fmt(a.balance)} ج)</option>`).join('');

async function openEditEntry(id) {
    try {
        const d = await api('entry_details', { params: { id } });
        const en = d.entry;
        if (!en.can_edit) { toast('لا يمكن تعديل هذه العملية.', true); return; }
        editingEntry = en;

        const ref = en.ref_type;
        const hasDebtPay = Number(en.debt_paid_amount || 0) > 0;
        const notesOnly = ['debt_collect','debt_repay'].includes(ref) || hasDebtPay;

        document.getElementById('eeId').value = en.id;
        document.getElementById('eeTitle').textContent = `تعديل العملية ${en.entry_no}`;
        document.getElementById('eeMeta').innerHTML = `<b>${esc(en.description)}</b><br>أُنشئت بواسطة <b>${esc(en.user_name||'—')}</b> · ${esc(en.entry_date)} ${esc(String(en.entry_time).slice(0,5))}`
            + (en.edited_at ? `<br>آخر تعديل: <b>${esc(en.editor_name||'—')}</b> · ${esc(fmtDt(en.edited_at))}` : '');
        document.getElementById('eeNote').value = en.notes || '';
        document.getElementById('eeNoteLbl').textContent = ['manual_recv','manual_pay'].includes(ref) ? 'البيان *' : 'ملاحظة العملية';
        document.getElementById('eeNote').required = ['manual_recv','manual_pay'].includes(ref);
        document.getElementById('eeReason').value = '';
        document.getElementById('eeErr').textContent = '';
        document.getElementById('eeHistory').innerHTML = auditLogHtml(en.edit_log, 'تعديلات سابقة على هذه العملية');

        let html = '';
        if (notesOnly) {
            const msg = hasDebtPay
                ? `تم تحصيل/سداد ${fmt(en.debt_paid_amount)} ج من هذا البند، لذلك يُسمح بتعديل الملاحظة فقط (لتغيير المبلغ ألغِ قيد الدفعة أولاً).`
                : 'لقيد التحصيل/السداد يُسمح بتعديل الملاحظة فقط (لتغيير المبلغ اعكس القيد وسجّل الدفعة الصحيحة).';
            html = `<div class="audit-box">${msg}</div>`;
        } else if (ref === 'service' || ref === 'service_credit') {
            const isCred = ref === 'service_credit';
            html = `
                <div class="fg" style="margin-bottom:8px;"><label>حساب التنفيذ</label><select id="eeAcc" class="select-input">${accOptsHtml(opAccounts(), en.primary_account_id)}</select></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:6px;">
                    <div class="fg"><label>السعر عليك (ج) *</label><input type="number" step="0.01" min="0.01" id="eeCost" class="small-input" value="${r2(en.cost_amount)}" required oninput="updateEditGain()"></div>
                    <div class="fg"><label>سعر البيع (ج) *</label><input type="number" step="0.01" min="0.01" id="eeSale" class="small-input" value="${r2(en.sale_amount)}" required oninput="updateEditGain()"></div>
                </div>
                <div id="eeGainHint" style="font-size:0.76rem;font-weight:700;margin-bottom:8px;color:var(--accent-dark);"></div>
                ${!isCred ? `<div class="fg" style="margin-bottom:8px;"><label>نوع العمولة / المكسب</label><select id="eeFeeMode" class="select-input"><option value="cash" ${en.fee_mode==='cash'?'selected':''}>كاش في الدرج</option><option value="balance" ${en.fee_mode==='balance'?'selected':''}>رصيد على الحساب</option></select></div>`
                : `<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    <div class="fg"><label>اسم العميل *</label><input type="text" id="eeCustName" class="small-input" value="${esc(en.party_name||'')}" required></div>
                    <div class="fg"><label>هاتف العميل</label><input type="text" id="eeCustPhone" class="small-input" value="${esc(en.party_phone||'')}"></div>
                </div>`}`;
        } else if (ref === 'topup') {
            html = `
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    <div class="fg"><label>مصدر الشحن</label><select id="eeSecAcc" class="select-input">${accOptsHtml(allOpWithCash(), en.secondary_account_id)}</select></div>
                    <div class="fg"><label>الحساب المشحون</label><select id="eeAcc" class="select-input">${accOptsHtml(opAccounts(), en.primary_account_id)}</select></div>
                </div>
                <div class="fg"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" id="eeAmt" class="small-input" value="${r2(en.cost_amount)}" required></div>`;
        } else if (['rep_credit','rep_use_advance','rep_advance','rep_pay'].includes(ref)) {
            const isCharge = ['rep_credit','rep_use_advance'].includes(ref);
            const topupSlugs = activeTools().filter(t => t.allow_topup === 1).map(t => t.slug);
            const list = isCharge ? APP.accounts.filter(a => topupSlugs.includes(a.ui_group)) : allOpWithCash();
            html = `
                <div class="fg" style="margin-bottom:8px;"><label>اسم المندوب / المورد *</label><input type="text" id="eeRepName" list="dlReps" class="small-input" value="${esc(en.party_name||'مندوب الشحن (فوري)')}" required></div>
                <div class="fg" style="margin-bottom:8px;"><label>${isCharge ? 'الحساب المشحون' : 'مدفوع من حساب'}</label><select id="eeAcc" class="select-input">${accOptsHtml(list, en.primary_account_id)}</select></div>
                <div class="fg"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" id="eeAmt" class="small-input" value="${r2(en.cost_amount)}" required></div>`;
        } else if (ref === 'expense') {
            html = `
                <div class="fg" style="margin-bottom:8px;"><label>بند المصروف</label><select id="eeExpAcc" class="select-input">${accsByGroup('exp').map(a=>`<option value="${a.id}" ${Number(en.expense_account_id)===a.id?'selected':''}>${esc(a.short_name)}</option>`).join('')}</select></div>
                <div class="fg"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" id="eeAmt" class="small-input" value="${r2(en.cost_amount)}" required></div>`;
        } else if (ref === 'direct_transfer' || ref === 'eod_settle') {
            html = `
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    <div class="fg"><label>من حساب</label><select id="eeAcc" class="select-input">${accOptsHtml(allOpWithCash(), en.primary_account_id)}</select></div>
                    <div class="fg"><label>إلى حساب</label><select id="eeSecAcc" class="select-input">${accOptsHtml(allOpWithCash(), en.secondary_account_id)}</select></div>
                </div>
                <div class="fg"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" id="eeAmt" class="small-input" value="${r2(en.cost_amount)}" required></div>`;
        } else if (ref === 'manual_recv' || ref === 'manual_pay') {
            html = `
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    <div class="fg"><label>الاسم / الجهة *</label><input type="text" id="eeCustName" class="small-input" value="${esc(en.party_name||'')}" required></div>
                    <div class="fg"><label>الهاتف</label><input type="text" id="eeCustPhone" class="small-input" value="${esc(en.party_phone||'')}"></div>
                </div>
                <div class="fg"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" id="eeAmt" class="small-input" value="${r2(en.cost_amount)}" required></div>`;
        } else {
            html = `<div class="fg"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" id="eeAmt" class="small-input" value="${r2(en.cost_amount)}" required></div>`;
        }

        document.getElementById('eeFields').innerHTML = html;
        if (document.getElementById('eeCost')) updateEditGain();
        document.getElementById('editEntryModal').classList.add('open');
    } catch (ex) { toast(ex.message, true); }
}

function updateEditGain() {
    const c = parseFloat(document.getElementById('eeCost')?.value) || 0;
    const s = parseFloat(document.getElementById('eeSale')?.value) || 0;
    const g = r2(s - c);
    const el = document.getElementById('eeGainHint');
    if (!el) return;
    el.style.color = g < 0 ? 'var(--red)' : 'var(--green)';
    el.textContent = g < 0 ? `سعر البيع أقل من السعر عليك بـ ${fmt(-g)} ج` : `المكسب بعد التعديل: ${fmt(g)} ج`;
}

async function submitEditEntry(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        const err = document.getElementById('eeErr'); err.textContent = '';
        const val = id => document.getElementById(id)?.value;

        const body = {
            request_key,
            entry_id: Number(val('eeId')),
            notes: (val('eeNote') ?? '').trim(),
            reason: (val('eeReason') ?? '').trim(),
        };
        if (document.getElementById('eeCost')) { body.cost_amount = parseFloat(val('eeCost')); body.sale_amount = parseFloat(val('eeSale')); }
        if (document.getElementById('eeAmt')) body.amount = parseFloat(val('eeAmt'));
        if (document.getElementById('eeAcc')) body.account_id = Number(val('eeAcc'));
        if (document.getElementById('eeSecAcc')) body.secondary_account_id = Number(val('eeSecAcc'));
        if (document.getElementById('eeExpAcc')) body.expense_account_id = Number(val('eeExpAcc'));
        if (document.getElementById('eeFeeMode')) body.fee_mode = val('eeFeeMode');
        if (document.getElementById('eeCustName')) body.customer_name = val('eeCustName').trim();
        if (document.getElementById('eeCustPhone')) body.customer_phone = val('eeCustPhone').trim();
        if (document.getElementById('eeRepName')) body.rep_name = val('eeRepName').trim();

        try {
            const r = await api('edit_entry', { method: 'POST', body });
            closeModal('editEntryModal');
            await refreshBootstrap();
            const v = document.body.dataset.view;
            if (v === 'log') await loadLog();
            if (v === 'today') await loadToday(todaySelectedDate);
            if (v === 'ledger') await loadLedger();
            if (v === 'home') renderHome();
            notifyDone(r.result.mode === 'reposted'
                ? `✓ تم التعديل — قيد جديد ${r.result.entry_no} (بدلاً من ${r.result.replaced_entry_no})`
                : `✓ تم حفظ تعديل الملاحظة على ${r.result.entry_no}`);
        } catch (ex) {
            err.textContent = ex.message;
            if (!ex.isCancel) playSound('error');
        }
    });
}

async function voidEntry(id, no) {
    if (!confirm(`تأكيد إلغاء القيد ${no} عن طريق إنشاء «قيد عكسي» رسمي؟`)) return;
    try {
        const r = await api('void_entry', { method: 'POST', body: { entry_id: id, request_key: newReqKey() } });
        await refreshBootstrap();
        if (document.body.dataset.view === 'log') await loadLog();
        if (document.body.dataset.view === 'today') await loadToday(todaySelectedDate);
        if (document.body.dataset.view === 'ledger') await loadLedger();
        if (document.body.dataset.view === 'home') renderHome();
        notifyDone(`✓ تم الإلغاء بالقيد العكسي ${r.result.entry_no}`);
    } catch (ex) { toast(ex.message, !ex.isCancel); }
}

// ═══════════ 6. REPORTS DASHBOARD (OWNER) ═══════════
let lastReport = null, repDetMode = 'service', repDetCat = 'all', repDetGroup = 'all';

function setPeriod(p) {
    repPeriod = p;
    document.querySelectorAll('#periodPills [data-p]').forEach(el => el.classList.toggle('active', el.dataset.p === p));
    loadReports();
}

function barsHtml(rows, emptyTxt) {
    const max = Math.max(0.01, ...rows.map(r => Number(r.total || 0)));
    return rows.map(r => `<div class="bar-row"><div class="bar-head"><span>${esc(r.name)} <small>(${r.cnt})</small></span><strong>${fmt(r.total)} ج</strong></div><div class="bar-track"><i style="width:${(Number(r.total)/max)*100}%;background:var(--${r.color||'accent'});"></i></div></div>`).join('') || `<p class="empty">${emptyTxt}</p>`;
}
function growthTxt(now, old) {
    if (!old) return 'لا توجد فترة سابقة';
    const pct = Math.round(((now - old) / Math.abs(old)) * 100);
    return `${pct >= 0 ? '▲' : '▼'} ${Math.abs(pct)}% عن الفترة السابقة`;
}

function setRepDetailMode(m) {
    repDetMode = m;
    document.querySelectorAll('#rDetModePills [data-dm]').forEach(el => el.classList.toggle('active', el.dataset.dm === m));
    renderRepDetailTable();
}

function setRepDetailTool(cat) {
    repDetCat = cat;
    repDetGroup = 'all';
    renderRepToolAndGroupFilters();
    renderRepDetailTable();
}

function setRepDetailGroup(grpName) {
    repDetGroup = (repDetGroup === grpName) ? 'all' : grpName;
    if (repDetGroup !== 'all') repDetMode = 'service';
    document.querySelectorAll('#rDetModePills [data-dm]').forEach(el => el.classList.toggle('active', el.dataset.dm === repDetMode));
    renderRepToolAndGroupFilters();
    renderRepDetailTable();
}

function renderRepToolAndGroupFilters() {
    if (!lastReport) return;
    const d = lastReport;
    const maxT = Math.max(0.01, ...d.by_cat.map(x => Number(x.total || 0)));
    document.getElementById('rByTool').innerHTML = d.by_cat.map(t => {
        const lbl = t.name || catInfo(t.cat)[0], col = t.color || catInfo(t.cat)[1] || 'blue';
        const isAct = repDetCat === t.cat ? 'active' : '';
        return `<div class="bar-row is-pick ${isAct}" onclick="setRepDetailTool('${repDetCat===t.cat?'all':esc(t.cat)}')">
            <div class="bar-head"><span><b>${esc(lbl)}</b> <small>(${t.cnt} عملية · بيع ${fmt(t.vol)})</small></span><strong style="color:var(--${esc(col)});">${fmt(t.total)} ج</strong></div>
            <div class="bar-track"><i style="width:${(Number(t.total)/maxT)*100}%;background:var(--${esc(col)});"></i></div>
            <div style="font-size:0.68rem;color:var(--muted);margin-top:2px;">كاش ${fmt(t.p_cash)} · رصيد ${fmt(t.p_bal)} · آجل ${fmt(t.p_cred)}</div>
        </div>`;
    }).join('') || '<p class="empty">لا توجد أرباح بالفترة</p>';

    const maxG = Math.max(0.01, ...d.by_group.map(x => Number(x.total || 0)));
    document.getElementById('rByGroup').innerHTML = d.by_group.map(g => {
        const isAct = repDetGroup === g.name ? 'active' : '';
        return `<div class="bar-row is-pick ${isAct}" onclick="setRepDetailGroup('${esc(g.name)}')">
            <div class="bar-head"><span><b>${esc(g.name)}</b> <small>(${g.cnt})</small></span><strong>${fmt(g.total)} ج</strong></div>
            <div class="bar-track"><i style="width:${(Number(g.total)/maxG)*100}%;background:var(--${esc(g.color||'accent')});"></i></div>
        </div>`;
    }).join('') || '<p class="empty">لا توجد إيرادات بالفترة</p>';

    const pillsWrap = document.getElementById('rDetToolPills');
    if (pillsWrap) {
        pillsWrap.innerHTML = `<button class="f-pill ${repDetCat==='all'?'active':''}" onclick="setRepDetailTool('all')">كل الأدوات</button>`
            + d.by_cat.map(t => `<button class="f-pill ${repDetCat===t.cat?'active':''}" onclick="setRepDetailTool('${esc(t.cat)}')">${esc(t.name || catInfo(t.cat)[0])}</button>`).join('')
            + (repDetGroup !== 'all' ? `<button class="f-pill active" onclick="setRepDetailGroup('all')">البند: ${esc(repDetGroup)} ✕</button>` : '');
    }
}

function renderRepDetailTable() {
    if (!lastReport) return;
    const d = lastReport;
    const thead = document.getElementById('rDetThead');
    const tbody = document.getElementById('rDetTbody');
    const tfoot = document.getElementById('rDetTfoot');

    if (repDetMode === 'service') {
        const rows = (d.by_service || []).filter(r =>
            (repDetCat === 'all' || r.ui_cat === repDetCat) &&
            (repDetGroup === 'all' || r.group_name === repDetGroup)
        );
        const totP = Math.max(0.01, rows.reduce((a, r) => a + Number(r.total), 0));
        thead.innerHTML = '<tr><th>#</th><th>الخدمة</th><th>البند</th><th>الأداة</th><th>عمليات</th><th>حجم البيع</th><th>مكسب كاش</th><th>مكسب رصيد</th><th>مكسب آجل</th><th>إجمالي المكسب</th><th>النسبة</th></tr>';
        tbody.innerHTML = rows.map((r, i) => `<tr>
            <td>${i + 1}</td>
            <td><strong>${esc(r.name)}</strong></td>
            <td><span class="badge b-gray">${esc(r.group_name)}</span></td>
            <td>${catBadge(r.ui_cat)}</td>
            <td>${r.cnt}</td>
            <td>${fmt(r.total_sale)}</td>
            <td class="pos">${Number(r.p_cash)>0?fmt(r.p_cash):'—'}</td>
            <td style="color:var(--blue);">${Number(r.p_bal)>0?fmt(r.p_bal):'—'}</td>
            <td style="color:var(--rep);">${Number(r.p_cred)>0?fmt(r.p_cred):'—'}</td>
            <td><b class="pos">${fmt(r.total)} ج</b></td>
            <td><span class="badge b-teal">${((Number(r.total)/totP)*100).toFixed(1)}%</span></td>
        </tr>`).join('') || '<tr><td colspan="11" style="text-align:center;padding:18px;color:var(--muted);">لا توجد أرباح مطابقة للفلتر</td></tr>';

        const sumSale = rows.reduce((a,x)=>a+Number(x.total_sale),0), sumC = rows.reduce((a,x)=>a+Number(x.p_cash),0),
              sumB = rows.reduce((a,x)=>a+Number(x.p_bal),0), sumCr = rows.reduce((a,x)=>a+Number(x.p_cred),0),
              sumCnt = rows.reduce((a,x)=>a+Number(x.cnt),0), sumTot = rows.reduce((a,x)=>a+Number(x.total),0);
        tfoot.innerHTML = rows.length ? `<tr><td colspan="4">الإجمالي (${rows.length} خدمة)</td><td>${sumCnt}</td><td>${fmt(sumSale)}</td><td class="pos">${fmt(sumC)}</td><td style="color:var(--blue);">${fmt(sumB)}</td><td style="color:var(--rep);">${fmt(sumCr)}</td><td class="pos">${fmt(sumTot)} ج</td><td>100%</td></tr>` : '';
    } else {
        const rows = (d.by_profit_acc || []).filter(r => repDetCat === 'all' || r.ui_group === repDetCat);
        const totP = Math.max(0.01, rows.reduce((a, r) => a + Number(r.total), 0));
        thead.innerHTML = '<tr><th>#</th><th>الحساب الفرعي</th><th>الأداة</th><th>عمليات</th><th>حجم البيع</th><th>مكسب كاش</th><th>مكسب رصيد</th><th>مكسب آجل</th><th>إجمالي المكسب</th><th>النسبة</th></tr>';
        tbody.innerHTML = rows.map((r, i) => `<tr>
            <td>${i + 1}</td>
            <td><strong>${esc(r.name)}</strong></td>
            <td>${catBadge(r.ui_group)}</td>
            <td>${r.cnt}</td>
            <td>${fmt(r.vol)}</td>
            <td class="pos">${Number(r.p_cash)>0?fmt(r.p_cash):'—'}</td>
            <td style="color:var(--blue);">${Number(r.p_bal)>0?fmt(r.p_bal):'—'}</td>
            <td style="color:var(--rep);">${Number(r.p_cred)>0?fmt(r.p_cred):'—'}</td>
            <td><b class="pos">${fmt(r.total)} ج</b></td>
            <td><span class="badge b-teal">${((Number(r.total)/totP)*100).toFixed(1)}%</span></td>
        </tr>`).join('') || '<tr><td colspan="10" style="text-align:center;padding:18px;color:var(--muted);">لا توجد أرباح على حسابات في هذه الفترة</td></tr>';

        const sumSale = rows.reduce((a,x)=>a+Number(x.vol),0), sumC = rows.reduce((a,x)=>a+Number(x.p_cash),0),
              sumB = rows.reduce((a,x)=>a+Number(x.p_bal),0), sumCr = rows.reduce((a,x)=>a+Number(x.p_cred),0),
              sumCnt = rows.reduce((a,x)=>a+Number(x.cnt),0), sumTot = rows.reduce((a,x)=>a+Number(x.total),0);
        tfoot.innerHTML = rows.length ? `<tr><td colspan="3">الإجمالي (${rows.length} حساب)</td><td>${sumCnt}</td><td>${fmt(sumSale)}</td><td class="pos">${fmt(sumC)}</td><td style="color:var(--blue);">${fmt(sumB)}</td><td style="color:var(--rep);">${fmt(sumCr)}</td><td class="pos">${fmt(sumTot)} ج</td><td>100%</td></tr>` : '';
    }
}

function resetReportFilters() {
    document.getElementById('repFilterTool').value = 'all';
    document.getElementById('repFilterGroup').value = '0';
    repDetCat = 'all'; repDetGroup = 'all';
    loadReports();
}

let anFocus = 'all';
let anSource = 'stats'; // 'stats' (instant formula) | 'ai' (eldaba AI live reading)
let lastAiAnalysis = null;
let aiChatHistory = [];
let anDrawerCounted = false;
let anDrawerFxTimer = 0;

function toggleAnalyticsDrawer(force, opts = {}) {
    const shell = document.getElementById('anDrawerShell');
    const panel = document.getElementById('anDrawerPanel');
    const tab = document.getElementById('anEdgeTab');
    if (!shell) return;
    const wasOpen = shell.classList.contains('is-open');
    const open = typeof force === 'boolean' ? force : !wasOpen;
    if (open && document.body.dataset.view !== 'reports') return;
    if (open === wasOpen) return;

    if (open) {
        const sc = document.getElementById('anDrawerScroll');
        if (sc) sc.scrollTop = 0;
        if (!lastReport) loadReports().catch(() => {});
    }
    if (panel) {
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
        panel.inert = !open;
    }
    if (tab) {
        const lbl = open ? 'إغلاق التحليلات والعودة للتقارير' : 'فتح التحليلات الأربعة';
        tab.setAttribute('aria-expanded', open ? 'true' : 'false');
        tab.setAttribute('aria-label', lbl);
        tab.setAttribute('title', lbl);
    }
    shell.classList.toggle('is-open', open);
    if (!opts.silent) playSound('modal');

    // Run count-up gently once after the curtain glide finishes (avoids mid-flight reflow stutter)
    clearTimeout(anDrawerFxTimer);
    if (open && !anDrawerCounted && lastReport) {
        anDrawerFxTimer = setTimeout(() => {
            if (!shell.classList.contains('is-open')) return;
            const hub = document.getElementById('rAnalyticsHub');
            if (!hub) return;
            anDrawerCounted = true;
            animateNumbersIn(hub, 480);
        }, 560);
    }
}

// Keep background page locked while curtain is open without toggling body scrollbar (zero frame-0 jump)
document.getElementById('anDrawerShell')?.addEventListener('wheel', (ev) => {
    const shell = document.getElementById('anDrawerShell');
    if (shell?.classList.contains('is-open') && !ev.target.closest('#anDrawerScroll')) ev.preventDefault();
}, { passive: false });

function formatAiPlainText(raw) {
    const lines = String(raw || '').split(/\r?\n/);
    let html = '', listTag = '', tblRows = [];
    const inline = (s) => esc(s).replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>').replace(/`([^`]+)`/g, '<b>$1</b>');
    const closeList = () => { if (listTag) { html += `</${listTag}>`; listTag = ''; } };
    const flushTbl = () => {
        if (!tblRows.length) return;
        const rows = tblRows.filter(r => !/^\|?[\s:-]+\|[\s|:-]*$/.test(r));
        if (rows.length) {
            const cells = (r) => r.replace(/^\|/, '').replace(/\|$/, '').split('|').map(c => c.trim());
            const head = cells(rows[0]);
            const body = rows.slice(1).map(cells);
            html += `<div class="ai-msg-tbl-wrap"><table class="ai-msg-tbl"><thead><tr>${head.map(c => `<th>${inline(c)}</th>`).join('')}</tr></thead>`
                + (body.length ? `<tbody>${body.map(r => `<tr>${r.map(c => `<td>${inline(c)}</td>`).join('')}</tr>`).join('')}</tbody>` : '')
                + `</table></div>`;
        }
        tblRows = [];
    };
    for (const ln of lines) {
        const t = ln.trim();
        if (!t) {
            closeList();
            flushTbl();
            continue;
        }
        if (/^\|.+\|$/.test(t)) {
            closeList();
            tblRows.push(t);
            continue;
        }
        flushTbl();
        if (/^[-*_]{3,}$/.test(t)) {
            closeList();
            html += '<hr class="ai-hr">';
            continue;
        }
        const hm = t.match(/^#{1,4}\s+(.*)$/);
        if (hm) {
            closeList();
            html += `<div class="ai-h">${inline(hm[1])}</div>`;
            continue;
        }
        const ulm = t.match(/^[-*•]\s+(.*)$/);
        if (ulm) {
            if (listTag !== 'ul') { closeList(); html += '<ul>'; listTag = 'ul'; }
            html += `<li>${inline(ulm[1])}</li>`;
            continue;
        }
        const olm = t.match(/^\d+[.)]\s+(.*)$/);
        if (olm) {
            if (listTag !== 'ol') { closeList(); html += '<ol>'; listTag = 'ol'; }
            html += `<li>${inline(olm[1])}</li>`;
            continue;
        }
        closeList();
        html += `<div class="ai-p">${inline(t)}</div>`;
    }
    closeList();
    flushTbl();
    return html || esc(raw);
}

function currentReportQueryBody() {
    return {
        period: typeof repPeriod !== 'undefined' ? repPeriod : '7',
        from: document.getElementById('repFrom')?.value || '',
        to: document.getElementById('repTo')?.value || '',
        tool: document.getElementById('repFilterTool')?.value || 'all',
        group_id: Number(document.getElementById('repFilterGroup')?.value || 0),
    };
}

function toggleAiChat(force) {
    const w = document.getElementById('aiChatWidget');
    const fab = document.getElementById('aiBotFab');
    if (!w || !fab) return;
    const open = typeof force === 'boolean' ? force : !w.classList.contains('is-open');
    w.classList.toggle('is-open', open);
    fab.classList.toggle('is-open', open);
    if (open) {
        if (!document.getElementById('aiChatLog')?.innerHTML.trim()) renderAiChatLog();
        playSound('modal');
        setTimeout(() => document.getElementById('aiQuestionInput')?.focus(), 180);
    }
}

function toggleAiChatWide() {
    document.getElementById('aiChatWidget')?.classList.toggle('is-wide');
}

document.addEventListener('keydown', (ev) => {
    if (ev.key !== 'Escape') return;
    if (document.getElementById('aiChatWidget')?.classList.contains('is-open')) {
        toggleAiChat(false);
    } else if (!document.querySelector('.modal-bg.open') && document.getElementById('anDrawerShell')?.classList.contains('is-open')) {
        toggleAnalyticsDrawer(false);
    }
});

function toggleAnalyticsSource() {
    if (!lastAiAnalysis) { anSource = 'stats'; return; }
    anSource = anSource === 'ai' ? 'stats' : 'ai';
    if (anSource === 'ai') renderAiCards(lastAiAnalysis);
    else if (lastReport) {
        document.getElementById('rAiTopBanner').innerHTML = '';
        renderAnalyticsHub(lastReport);
    }
    syncAiSourceBtn();
    const hub = document.getElementById('rAnalyticsHub');
    staggerReveal(hub?.parentElement, { cards: true, rows: false });
}

function syncAiSourceBtn() {
    const btn = document.getElementById('btnAiSrcToggle');
    if (!btn) return;
    if (!lastAiAnalysis) { btn.style.display = 'none'; return; }
    btn.style.display = 'inline-flex';
    btn.textContent = anSource === 'ai' ? 'عرض الإحصائي الفوري' : 'عرض تحليل eldaba AI';
}

function renderAiCards(res) {
    const hub = document.getElementById('rAnalyticsHub');
    const banner = document.getElementById('rAiTopBanner');
    if (!hub || !res?.analysis) return;
    const a = res.analysis;
    banner.innerHTML = `<div class="ai-banner">
        <div>
            <strong>${esc(a.headline || 'تحليل eldaba AI المباشر لفترة ' + (res.period || ''))}</strong>
            <small>قراءة ذكية مولّدة لحظياً من أرقامك الفعلية · فترة: ${esc(res.period || '')} · الساعة <span dir="ltr">${esc(res.at || '')}</span></small>
        </div>
        <span class="badge" style="background:rgba(255,255,255,.16);color:#fff;" dir="ltr">eldaba AI</span>
    </div>`;

    const mkPts = (arr) => `<ul class="ai-pts">${(Array.isArray(arr) ? arr : []).map(x => `<li>${formatAiPlainText(x)}</li>`).join('')}</ul>`;
    const tagLabels = { high: 'أولوية عالية', medium: 'خطوة مهمة', opportunity: 'فرصة ربح', good: 'وضع ممتاز' };

    const descCard = `<article class="an-card t-desc">
        <div class="an-card-head">
            <div class="an-step"><span class="an-num">1</span><div><div class="an-q">إيه اللي حصل؟ (التحليل الوصفي)</div><span class="an-en" dir="ltr">Descriptive · eldaba AI</span></div></div>
            <span class="badge b-teal">eldaba AI</span>
        </div>
        <div class="an-card-body">
            <div class="an-lead">${formatAiPlainText(a.descriptive?.summary || '')}</div>
            ${mkPts(a.descriptive?.points)}
        </div>
    </article>`;

    const diagCard = `<article class="an-card t-diag">
        <div class="an-card-head">
            <div class="an-step"><span class="an-num">2</span><div><div class="an-q">ليه حصل كده؟ (التحليل التشخيصي)</div><span class="an-en" dir="ltr">Diagnostic · eldaba AI</span></div></div>
            <span class="badge b-teal">eldaba AI</span>
        </div>
        <div class="an-card-body">
            <div class="an-lead">${formatAiPlainText(a.diagnostic?.summary || '')}</div>
            ${mkPts(a.diagnostic?.points)}
        </div>
    </article>`;

    const predCard = `<article class="an-card t-pred">
        <div class="an-card-head">
            <div class="an-step"><span class="an-num">3</span><div><div class="an-q">إيه اللي متوقع يحصل؟ (التحليل التنبؤي)</div><span class="an-en" dir="ltr">Predictive · eldaba AI</span></div></div>
            <span class="badge" style="background:#e9e3f9;color:#4a3586;">eldaba AI</span>
        </div>
        <div class="an-card-body">
            <div class="an-lead">${formatAiPlainText(a.predictive?.summary || '')}</div>
            ${mkPts(a.predictive?.points)}
        </div>
    </article>`;

    const presArr = Array.isArray(a.prescriptive) ? a.prescriptive : [];
    const presCard = `<article class="an-card t-pres">
        <div class="an-card-head">
            <div class="an-step"><span class="an-num">4</span><div><div class="an-q">أعمل إيه دلوقتي؟ (التحليل التوجيهي)</div><span class="an-en" dir="ltr">Prescriptive · eldaba AI</span></div></div>
            <span class="badge" style="background:#f9eacc;color:#8a5508;">${presArr.length} توصيات</span>
        </div>
        <div class="an-card-body">
            ${presArr.map(item => {
                const pr = ['high','medium','opportunity','good'].includes(item.priority) ? item.priority : 'medium';
                return `<div class="an-act p-${pr}">
                    <div style="flex:1;">
                        <span class="an-act-tag">${esc(tagLabels[pr] || 'توصية')}</span>
                        <b>${esc(item.title || '')}</b>
                        <p>${esc(item.detail || '')}${item.impact ? `<br><strong style="color:var(--accent-dark);">الأثر المتوقع: ${esc(item.impact)}</strong>` : ''}</p>
                    </div>
                </div>`;
            }).join('')}
        </div>
    </article>`;

    const map = { desc: descCard, diag: diagCard, pred: predCard, pres: presCard };
    hub.classList.toggle('is-single', anFocus !== 'all');
    hub.innerHTML = anFocus === 'all' ? (descCard + diagCard + predCard + presCard) : (map[anFocus] || descCard);
}

async function runAiAnalysis() {
    const btn = document.getElementById('btnRunAiAnalyze');
    const banner = document.getElementById('rAiTopBanner');
    if (!btn || btn.disabled) return;
    if (APP.ai_status && !APP.ai_status.configured) {
        toast('أضف مفتاح تشغيل eldaba AI أولاً من الإعدادات ← المحل والنظام', true);
        return;
    }
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span>جاري التحليل...</span>';
    banner.innerHTML = '<div class="ai-loading">جاري قراءة أرقام المحل وإعداد التحليلات الأربعة عبر eldaba AI...</div>';
    try {
        const res = await api('ai_analytics', {
            method: 'POST',
            body: { mode: 'analyze', ...currentReportQueryBody() },
        });
        lastAiAnalysis = res;
        anSource = 'ai';
        renderAiCards(res);
        syncAiSourceBtn();
        staggerReveal(document.getElementById('rAnalyticsHub')?.parentElement, { cards: true, rows: false });
        playSound('success');
        toast('تم تحديث التحليلات بواسطة eldaba AI', false, true);
    } catch (ex) {
        const msg = ex.message || 'تعذّر التحليل حالياً';
        banner.innerHTML = `<div class="ai-err-banner">${esc(msg)}</div>`;
        toast(msg, true);
    } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

function nowTimeHHMM() {
    const d = new Date();
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}

function autoResizeAiInput(el) {
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = Math.min(120, Math.max(36, el.scrollHeight)) + 'px';
}

function handleAiInputKey(ev) {
    if (ev.key === 'Enter' && !ev.shiftKey) {
        ev.preventDefault();
        askEldabaAi();
    }
}

const AI_PROMPT_GROUPS = [
    {
        title: 'المبيعات والأرباح',
        items: [
            ['تقرير مبيعات وأرباح الشهر ده', 'اعرضلي تقرير شامل لمبيعات وأرباح ومصاريف الشهر الحالي'],
            ['مقارنة الشهور ونمو رأس المال', 'قارن أداء الشهور السابقة واعرضلي نمو رأس المال من البداية'],
            ['أكتر وأقل خدمات مربحة', 'إيه أكتر 5 خدمات بتحققلي ربح وإيه الخدمات اللي ملهاش شغل؟'],
        ],
    },
    {
        title: 'السيولة والديون',
        items: [
            ['أسدّد لمين الأول من الديون؟', 'أسدّد لمين الأول من الديون اللي عليا وهل الكاش في الدرج يكفي؟'],
            ['أشحن أي مكنة وبكام؟', 'أشحن أي مكنة أو محفظة دلوقتي وبمبلغ كام تقريباً؟'],
            ['الديون المفتوحة والمسدّدة', 'اعرضلي ملخص كل الديون والمستحقات المفتوحة والمسدّدة للمندوبين والعملاء'],
        ],
    },
    {
        title: 'العمليات والمتابعة',
        items: [
            ['آخر 5 عمليات بالتفصيل', 'اعرضلي آخر 5 عمليات اتسجلت في المحل بالوقت والموظف والمبلغ'],
            ['العمليات الملغية والمعدّلة', 'هل في عمليات اتلغت أو اتعدّلت؟ اعرضلي تفاصيلها ومين عملها'],
            ['تفصيل المصروفات والتحويلات', 'اعرضلي تفصيل مصروفات المحل كلها وأحدث التحويلات والمسحوبات'],
        ],
    },
    {
        title: 'الموظفين وأوقات الشغل',
        items: [
            ['أداء وأرباح كل موظف', 'اعرضلي تفصيل شغل وأرباح وإلغاءات كل موظف في المحل'],
            ['أكتر ساعة ويوم فيها شغل', 'إيه أكتر ساعة ويوم في الأسبوع فيهم شغل ومكسب؟'],
            ['حركة الدرج آخر 7 أيام', 'اعرضلي حركة درج الكاش داخل وخارج خلال آخر 7 أيام'],
        ],
    },
];

function buildAiSuggestBlocksHtml() {
    return AI_PROMPT_GROUPS.map((g, gi) => `<div class="ai-sg-block">
        <div class="ai-sg-title">${esc(g.title)}</div>
        <div class="ai-sg-list">${g.items.map((it, qi) => `<button type="button" class="ai-sg-btn" onclick="askAiPrompt(${gi},${qi})">${esc(it[0])}</button>`).join('')}</div>
    </div>`).join('');
}

function toggleAiSuggestDrawer(force) {
    const dr = document.getElementById('aiSuggestDrawer');
    const btn = document.getElementById('btnAiSuggestToggle');
    if (!dr) return;
    if (!dr.innerHTML.trim()) dr.innerHTML = buildAiSuggestBlocksHtml();
    const open = typeof force === 'boolean' ? force : !dr.classList.contains('is-open');
    dr.classList.toggle('is-open', open);
    if (btn) btn.classList.toggle('active', open);
}

function askAiPrompt(gi, qi) {
    const item = AI_PROMPT_GROUPS[gi]?.items?.[qi];
    if (!item) return;
    toggleAiSuggestDrawer(false);
    askEldabaAi(item[1]);
}

function renderAiChatLog() {
    const log = document.getElementById('aiChatLog');
    const clr = document.getElementById('btnClearAiChat');
    const chips = document.getElementById('aiQuickChips');
    if (!log) return;
    const hasMsgs = aiChatHistory.length > 0;
    if (clr) clr.style.display = hasMsgs ? 'inline-flex' : 'none';
    if (chips) chips.style.display = hasMsgs ? 'flex' : 'none';
    if (!hasMsgs) toggleAiSuggestDrawer(false);

    const welcome = `<div class="ai-turn is-ai">
        <span class="ai-turn-av" dir="ltr">AI</span>
        <div class="ai-msg is-ai">
            <div class="ai-p">أهلاً بيك في <b>eldaba AI</b>. جرّب أي سؤال من الاقتراحات تحت عشان تستكشف إمكانيات المساعد، أو اكتب سؤالك بأسلوبك العادي (زي اسم عميل، تاريخ محدد، أو ملاحظة عملية).</div>
        </div>
    </div>` + (hasMsgs ? '' : `<div class="ai-suggest-wrap">${buildAiSuggestBlocksHtml()}</div>`);

    const msgs = aiChatHistory.map(m => m.role === 'user'
        ? `<div class="ai-turn is-user">
            <span class="ai-turn-av">أنت</span>
            <div class="ai-msg is-user">
                <div>${esc(m.text).replace(/\n/g, '<br>')}</div>
                ${m.time ? `<div class="ai-msg-meta"><span dir="ltr">${esc(m.time)}</span></div>` : ''}
            </div>
        </div>`
        : `<div class="ai-turn is-ai">
            <span class="ai-turn-av" dir="ltr">AI</span>
            <div class="ai-msg is-ai">
                ${formatAiPlainText(m.text)}
                ${m.meta ? `<div class="ai-msg-meta">${esc(m.meta)}</div>` : ''}
            </div>
        </div>`
    ).join('');
    log.innerHTML = welcome + msgs;
    log.scrollTop = hasMsgs ? log.scrollHeight : 0;
}

function clearAiChat() {
    aiChatHistory = [];
    renderAiChatLog();
}

async function askEldabaAi(preset = null) {
    const inp = document.getElementById('aiQuestionInput');
    const btn = document.getElementById('btnAskAi');
    const q = (preset !== null ? preset : (inp?.value || '')).trim();
    if (!q || btn?.disabled) return;
    if (APP.ai_status && !APP.ai_status.configured) {
        toast('أضف مفتاح تشغيل eldaba AI أولاً من الإعدادات ← المحل والنظام', true);
        return;
    }
    if (inp) { inp.value = ''; autoResizeAiInput(inp); }
    const histToSend = aiChatHistory.slice(-8).map(m => ({ role: m.role, text: m.text }));
    aiChatHistory.push({ role: 'user', text: q, time: nowTimeHHMM() });
    renderAiChatLog();
    btn.disabled = true;
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<span>لحظة...</span>';
    const log = document.getElementById('aiChatLog');
    const waitEl = document.createElement('div');
    waitEl.className = 'ai-turn is-ai';
    waitEl.innerHTML = `<span class="ai-turn-av" dir="ltr">AI</span>
        <div class="ai-msg is-ai">
            <div class="ai-typing">
                <span class="ai-typing-dots"><span></span><span></span><span></span></span>
                <span>جاري البحث في بيانات المحل وكتابة الرد...</span>
            </div>
        </div>`;
    log.appendChild(waitEl);
    log.scrollTop = log.scrollHeight;
    try {
        const res = await api('ai_analytics', {
            method: 'POST',
            body: { mode: 'ask', question: q, history: histToSend, ...currentReportQueryBody() },
        });
        aiChatHistory.push({ role: 'ai', text: res.answer, meta: `eldaba AI · ${res.at}` });
        renderAiChatLog();
        playSound('modal');
    } catch (ex) {
        const msg = ex.message || 'تعذّر الحصول على رد حالياً';
        waitEl.innerHTML = `<span class="ai-turn-av" dir="ltr">AI</span>
            <div class="ai-msg is-ai is-err">
                <div>${esc(msg)}</div>
                <div class="ai-msg-meta">eldaba AI · <span dir="ltr">${esc(nowTimeHHMM())}</span></div>
            </div>`;
        log.scrollTop = log.scrollHeight;
        toast(msg, true);
    } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        if (inp) inp.focus();
    }
}

function syncAiSettingsUi() {
    const st = APP?.ai_status;
    const badge = document.getElementById('aiKeyStatusBadge');
    const clr = document.getElementById('btnClearAiKey');
    const av = document.getElementById('aiBrandAvatar');
    const fab = document.getElementById('aiBotFab');
    const isOff = !!(st && !st.configured);
    if (av) av.classList.toggle('is-off', isOff);
    if (fab) fab.classList.toggle('is-off', isOff);
    renderAiChatLog();
    if (!badge) return;
    if (st?.configured) {
        const srcTxt = st.source === 'settings' ? 'محفوظ بالإعدادات' : (st.source === 'local_file' ? 'ملف محلي آمن' : 'متغير سيرفر');
        badge.className = 'badge b-green';
        badge.textContent = `مفعّل (${srcTxt}: ${st.masked})`;
        if (clr) clr.style.display = st.source === 'settings' ? 'inline-flex' : 'none';
    } else {
        badge.className = 'badge b-gray';
        badge.textContent = 'غير مضاف';
        if (clr) clr.style.display = 'none';
    }
}

async function saveAiKey(ev) {
    ev.preventDefault();
    const inp = document.getElementById('siAiKey');
    const key = (inp?.value || '').trim();
    if (!key) return;
    try {
        const r = await api('ai_settings_save', { method: 'POST', body: { api_key: key } });
        APP.ai_status = r.ai_status;
        if (inp) inp.value = '';
        syncAiSettingsUi();
        notifyDone('✓ تم حفظ مفتاح تشغيل eldaba AI بأمان');
    } catch (ex) { toast(ex.message, true); }
}

async function clearAiKey() {
    if (!confirm('إزالة مفتاح التشغيل المحفوظ في الإعدادات؟')) return;
    try {
        const r = await api('ai_settings_save', { method: 'POST', body: { clear: 1 } });
        APP.ai_status = r.ai_status;
        syncAiSettingsUi();
        toast('تمت إزالة المفتاح المحفوظ');
    } catch (ex) { toast(ex.message, true); }
}

function setAnalyticsFocus(mode) {
    anFocus = mode;
    document.querySelectorAll('#anFocusPills .f-pill').forEach(b => b.classList.toggle('active', b.dataset.af === mode));
    if (anSource === 'ai' && lastAiAnalysis) {
        renderAiCards(lastAiAnalysis);
        staggerReveal(document.getElementById('rAnalyticsHub')?.parentElement, { cards: true, rows: false });
    } else if (lastReport) {
        renderAnalyticsHub(lastReport);
        const hub = document.getElementById('rAnalyticsHub');
        staggerReveal(hub?.parentElement, { cards: true, rows: false });
        animateNumbersIn(hub, 520);
    }
}

function runAnalyticsAction(act) {
    if (!act) return;
    if (act.startsWith('rep_pay:')) { jumpRepOp('rep_pay', Number(act.slice(8))); return; }
    if (act.startsWith('rep_use:')) { jumpRepOp('rep_use_advance', Number(act.slice(8))); return; }
    if (act === 'entry') { newOp(); return; }
    go(act);
}

function renderAnalyticsHub(d) {
    const hub = document.getElementById('rAnalyticsHub');
    if (!hub) return;
    const an = d.analytics;
    if (!an) { hub.innerHTML = ''; return; }
    const desc = an.descriptive, diag = an.diagnostic, pred = an.predictive, pres = an.prescriptive || [];
    const mix = desc.profit_mix || {};

    // 1. Descriptive (الوصفي — إيه اللي حصل؟)
    const bestTxt = desc.best_day ? `${fmt(desc.best_day.net)} ج` : '—';
    const bestSub = desc.best_day ? `${esc(desc.best_day.date)} · ${desc.best_day.ops} عملية` : 'لا توجد أيام نشطة';
    const topSTxt = desc.top_service ? `${fmt(desc.top_service.total)} ج` : '—';
    const topSSub = desc.top_service ? `${esc(desc.top_service.name)} (${desc.top_service.share}%)` : 'لا توجد خدمات رابحة';
    const descCard = `
        <article class="an-card t-desc">
            <div class="an-card-head">
                <div class="an-step">
                    <span class="an-num">1</span>
                    <div>
                        <div class="an-q">إيه اللي حصل؟ (التحليل الوصفي)</div>
                        <span class="an-en" dir="ltr">Descriptive Analytics</span>
                    </div>
                </div>
                <span class="badge b-teal">${desc.active_days} يوم عمل</span>
            </div>
            <div class="an-card-body">
                <div class="an-lead">${esc(desc.summary_line)}</div>
                <div class="an-stats">
                    <div class="an-stat">
                        <small>متوسط صافي الربح اليومي</small>
                        <strong class="maskable">${fmt(desc.avg_net_per_day)} ج</strong>
                        <span class="sub">متوسط ${desc.avg_ops_per_day} عملية / يوم</span>
                    </div>
                    <div class="an-stat">
                        <small>متوسط الربح في العملية</small>
                        <strong class="maskable">${fmt(desc.avg_profit_per_op)} ج</strong>
                        <span class="sub">هامش صافي ${desc.profit_margin_pct}%</span>
                    </div>
                    <div class="an-stat">
                        <small>أعلى يوم في الربح</small>
                        <strong class="maskable">${bestTxt}</strong>
                        <span class="sub">${bestSub}</span>
                    </div>
                    <div class="an-stat">
                        <small>أكثر خدمة جابت مكسب</small>
                        <strong class="maskable">${topSTxt}</strong>
                        <span class="sub">${topSSub}</span>
                    </div>
                </div>
                <div>
                    <div style="font-size:0.72rem;font-weight:800;color:var(--muted);margin-bottom:4px;">مكسبك دخل فين؟</div>
                    <div class="an-mix-bar">
                        <i style="width:${mix.cash_pct||0}%;background:#16935f;" title="كاش بالدرج"></i>
                        <i style="width:${mix.bal_pct||0}%;background:#256892;" title="رصيد على المكنة/المحفظة"></i>
                        <i style="width:${mix.cred_pct||0}%;background:#cf8514;" title="آجل برّه"></i>
                    </div>
                    <div class="an-mix-leg">
                        <span><i class="an-dot" style="background:#16935f;"></i> كاش بالدرج: <b>${fmt(mix.cash||0)} ج</b> (${mix.cash_pct||0}%)</span>
                        <span><i class="an-dot" style="background:#256892;"></i> رصيد: <b>${fmt(mix.bal||0)} ج</b> (${mix.bal_pct||0}%)</span>
                        <span><i class="an-dot" style="background:#cf8514;"></i> آجل: <b>${fmt(mix.credit||0)} ج</b> (${mix.cred_pct||0}%)</span>
                    </div>
                </div>
            </div>
        </article>`;

    // 2. Diagnostic (التشخيصي — ليه حصل كده؟)
    const chBadge = !diag.has_prev
        ? `<span class="badge b-gray">أول فترة قياس</span>`
        : (diag.net_diff >= 0
            ? `<span class="badge b-green"><span dir="ltr">${diag.net_change_pct!==null?'+'+diag.net_change_pct+'%':'+'+fmt(diag.net_diff)}</span> عن السابقة</span>`
            : `<span class="badge b-red"><span dir="ltr">${diag.net_change_pct!==null?diag.net_change_pct+'%':'−'+fmt(Math.abs(diag.net_diff))}</span> عن السابقة</span>`);
    const diagCard = `
        <article class="an-card t-diag">
            <div class="an-card-head">
                <div class="an-step">
                    <span class="an-num">2</span>
                    <div>
                        <div class="an-q">ليه حصل كده؟ (التحليل التشخيصي)</div>
                        <span class="an-en" dir="ltr">Diagnostic Analytics</span>
                    </div>
                </div>
                ${chBadge}
            </div>
            <div class="an-card-body">
                ${(diag.reasons || []).map(r => `
                    <div class="an-reason is-${esc(r.tone||'info')}">
                        <span class="an-rdot"></span>
                        <div><b>${esc(r.title)}</b>${esc(r.detail)}</div>
                    </div>`).join('')}
            </div>
        </article>`;

    // 3. Predictive (التنبؤي — إيه اللي متوقع يحصل؟)
    const trBadge = pred.trend === 'up'
        ? `<span class="badge b-green">${esc(pred.trend_lbl)}</span>`
        : (pred.trend === 'down'
            ? `<span class="badge b-red">${esc(pred.trend_lbl)}</span>`
            : `<span class="badge" style="background:#e9e3f9;color:#4a3586;">${esc(pred.trend_lbl)}</span>`);
    const p30Sign = pred.proj_30 >= 0 ? '+' : '−';
    const c30Sign = pred.cap_30_pct >= 0 ? '+' : '−';
    const rwHtml = (pred.runways || []).length
        ? `<div style="margin-top:2px;">
            <div style="font-size:0.72rem;font-weight:800;color:var(--muted);margin-bottom:3px;">الرصيد الحالي يكفي تقريباً كام يوم؟ (بناءً على آخر ${pred.rw_base_days} ${pred.rw_base_days===1?'يوم':'أيام'} شغل)</div>
            ${pred.runways.map(rw => {
                const col = rw.status === 'urgent' ? '#c84343' : (rw.status === 'watch' ? '#cf8514' : '#16935f');
                const pctBar = Math.max(6, Math.min(100, Math.round((rw.days_left / 10) * 100)));
                const dLbl = rw.days_left >= 30 ? 'أكثر من شهر' : `~${rw.days_left} يوم`;
                return `<div class="an-rw-item">
                    <div class="an-rw-top">
                        <span><b>${esc(rw.name)}</b> <small style="color:var(--muted);">(${fmt(rw.balance)} ج · صرف ~${fmt(rw.avg_daily_out)}/يوم)</small></span>
                        <b style="color:${col};white-space:nowrap;">${dLbl}</b>
                    </div>
                    <div class="an-rw-bar"><i style="width:${pctBar}%;background:${col};"></i></div>
                </div>`;
            }).join('')}
           </div>`
        : `<div style="font-size:0.75rem;color:var(--muted);padding:6px 0;">سيظهر توقع كفاية أرصدة المكن والمحافظ تلقائياً بمجرد وجود عمليات سحب يومية.</div>`;

    const predCard = `
        <article class="an-card t-pred">
            <div class="an-card-head">
                <div class="an-step">
                    <span class="an-num">3</span>
                    <div>
                        <div class="an-q">إيه اللي متوقع يحصل؟ (التحليل التنبؤي)</div>
                        <span class="an-en" dir="ltr">Predictive Analytics</span>
                    </div>
                </div>
                ${trBadge}
            </div>
            <div class="an-card-body">
                <div class="an-proj-row">
                    <div class="an-proj">
                        <small>توقع ربح 7 أيام قادمة</small>
                        <span class="an-proj-v maskable">${fmt(pred.proj_7)} ج</span>
                        <span class="rng">النطاق: ${fmt(pred.proj_7_low)} ← ${fmt(pred.proj_7_high)}</span>
                    </div>
                    <div class="an-proj">
                        <small>توقع صافي 30 يوم</small>
                        <span class="an-proj-v maskable"><span dir="ltr">${p30Sign}${fmt(Math.abs(pred.proj_30))}</span> ج</span>
                        <span class="rng">متوسط ${fmt(pred.avg_daily_net)} ج / يوم</span>
                    </div>
                    <div class="an-proj">
                        <small>رأس المال بعد شهر</small>
                        <span class="an-proj-v maskable">${fmt(pred.cap_30)} ج</span>
                        <span class="rng">نمو متوقع <span dir="ltr">${c30Sign}${Math.abs(pred.cap_30_pct)}%</span></span>
                    </div>
                </div>
                <div class="an-rail">
                    <div><small>الآن</small><b class="maskable">${fmt(pred.cur_capital)} ج</b></div>
                    <div><small>بعد 30 يوم</small><b class="maskable">${fmt(pred.cap_30)} ج</b></div>
                    <div><small>بعد 60 يوم</small><b class="maskable">${fmt(pred.cap_60)} ج</b></div>
                    <div><small>بعد 90 يوم</small><b class="maskable">${fmt(pred.cap_90)} ج</b></div>
                </div>
                ${rwHtml}
                <div style="font-size:0.69rem;color:var(--muted);font-weight:700;">مؤشر الثقة: ${esc(pred.confidence_lbl)} — تزيد الدقة تلقائياً كلما سجّلت أيام عمل أكثر.</div>
            </div>
        </article>`;

    // 4. Prescriptive (التوجيهي — أعمل إيه دلوقتي؟)
    const presCard = `
        <article class="an-card t-pres">
            <div class="an-card-head">
                <div class="an-step">
                    <span class="an-num">4</span>
                    <div>
                        <div class="an-q">أعمل إيه دلوقتي؟ (التحليل التوجيهي)</div>
                        <span class="an-en" dir="ltr">Prescriptive Analytics</span>
                    </div>
                </div>
                <span class="badge" style="background:#f9eacc;color:#8a5508;">${pres.length} خطوات مقترحة</span>
            </div>
            <div class="an-card-body">
                ${pres.map(a => `
                    <div class="an-act p-${esc(a.priority||'medium')}">
                        <div style="flex:1;">
                            <span class="an-act-tag">${esc(a.tag)}</span>
                            <b>${esc(a.title)}</b>
                            <p>${esc(a.reason)}</p>
                        </div>
                        ${a.btn ? `<button type="button" class="act-btn no-print" style="flex-shrink:0;margin-top:4px;" onclick="runAnalyticsAction('${esc(a.act)}')">${esc(a.btn)}</button>` : ''}
                    </div>`).join('')}
            </div>
        </article>`;

    const map = { desc: descCard, diag: diagCard, pred: predCard, pres: presCard };
    hub.classList.toggle('is-single', anFocus !== 'all');
    hub.innerHTML = anFocus === 'all' ? (descCard + diagCard + predCard + presCard) : (map[anFocus] || descCard);
}

async function loadReports() {
    const tool = document.getElementById('repFilterTool')?.value || 'all';
    const group_id = document.getElementById('repFilterGroup')?.value || '0';
    const rst = document.getElementById('btnRepReset');
    if (rst) rst.style.display = (tool !== 'all' || group_id !== '0') ? 'inline-block' : 'none';
    const d = await api('reports', { params: { period: repPeriod, from: document.getElementById('repFrom').value, to: document.getElementById('repTo').value, tool, group_id } });
    lastReport = d;
    anSource = 'stats';
    lastAiAnalysis = null;
    anDrawerCounted = false;
    const periodChip = document.getElementById('anDrawerPeriod');
    if (periodChip) periodChip.textContent = d.range?.title || '';
    const aiB = document.getElementById('rAiTopBanner');
    if (aiB) aiB.innerHTML = '';
    syncAiSourceBtn();
    syncAiSettingsUi();
    renderAnalyticsHub(d);
    const c = d.cur, p = d.prev, ig = d.integrity, mc = d.monthly_capital || [];
    const margin = c.rev > 0 ? Math.round((c.net / c.rev) * 100) : 0;

    // Total lifetime growth from first month's base capital -> current equity
    const firstBase = mc.length ? (mc[0].base_cap || 0) : d.open_capital;
    const curCap = ig.capital_by_formula;
    const capDiff = r2(curCap - firstBase);
    const capPct = firstBase > 0 ? ((capDiff / firstBase) * 100).toFixed(1) : '0.0';

    document.getElementById('rKpis').innerHTML = `
        <div class="hero-box is-dark">
            <div class="hero-lbl"><span>رأس المال الآن</span><span class="badge">${capDiff>=0?'+':''}${capPct}%</span></div>
            <div class="hero-val num">${fmt(curCap)}<span class="cur">ج</span></div>
            <div class="hero-sub">البداية: ${fmt(firstBase)} ← زيادة ${fmt(capDiff)} ج</div>
        </div>
        <div class="hero-box tint t2">
            <div class="hero-lbl"><span>صافي الربح (${esc(d.range.title)})</span><span class="badge">${margin}% هامش</span></div>
            <div class="hero-val num">${fmt(c.net)}<span class="cur">ج</span></div>
            <div class="hero-sub">إيراد ${fmt(c.rev)} · مصروف ${fmt(c.exp)}</div>
        </div>
        <div class="hero-box tint t1">
            <div class="hero-lbl"><span>إجمالي المكسب (قبل المصروف)</span></div>
            <div class="hero-val num">${fmt(c.rev)}<span class="cur">ج</span></div>
            <div class="hero-sub">كاش ${fmt(c.p_cash)} · رصيد ${fmt(c.p_bal)} · آجل ${fmt(c.p_cred)}</div>
        </div>
        <div class="hero-box tint t5">
            <div class="hero-lbl"><span>حجم الشغل</span><span class="badge">${c.cnt} عملية</span></div>
            <div class="hero-val num">${fmt(c.vol)}<span class="cur">ج</span></div>
            <div class="hero-sub">${growthTxt(c.cnt, p.cnt)}</div>
        </div>
        <div class="hero-box tint t4">
            <div class="hero-lbl"><span>المصروفات (${esc(d.range.title)})</span></div>
            <div class="hero-val num">${fmt(c.exp)}<span class="cur">ج</span></div>
            <div class="hero-sub">${d.by_expense.length ? 'أعلاها: ' + esc(d.by_expense[0].name) : 'لا توجد مصروفات'}</div>
        </div>`;

    // Monthly Capital Growth Chart & Table
    const maxCap = Math.max(1, ...mc.flatMap(m => [m.base_cap, m.end_cap]));
    const lastM = mc[mc.length - 1];
    const gBadge = document.getElementById('rCapGrowthBadge');
    if (lastM) {
        gBadge.className = 'badge ' + (lastM.diff >= 0 ? 'b-green' : 'b-red');
        gBadge.textContent = `الشهر الحالي (${lastM.label}): ${lastM.diff>=0?'+':''}${lastM.growth_pct}% (${lastM.diff>=0?'+':''}${fmt(lastM.diff)} ج)`;
    }
    document.getElementById('rCapChart').innerHTML = mc.map(m => {
        const h1 = Math.max(4, Math.round((m.base_cap / maxCap) * 96));
        const h2 = Math.max(4, Math.round((m.end_cap / maxCap) * 96));
        const bCls = m.diff >= 0 ? 'b-green' : 'b-red';
        return `<div class="cap-col" title="${esc(m.label)}: كان ${fmt(m.base_cap)} وبقى ${fmt(m.end_cap)}">
            <span class="badge ${bCls}">${m.growth_pct>=0?'+':''}${m.growth_pct}%</span>
            <div class="cap-bars"><i class="was" style="height:${h1}px"></i><i class="now" style="height:${h2}px"></i></div>
            <span class="cap-lbl">${esc(m.label)}</span>
        </div>`;
    }).join('') || '<p class="empty">لا توجد بيانات شهرية بعد</p>';

    document.getElementById('rCapTbody').innerHTML = mc.map(m => {
        const capFlow = m.start_cap === 0 ? -m.drawings : r2(m.equity_in - m.drawings);
        return `<tr>
            <td><strong>${esc(m.label)}</strong> <small style="color:var(--muted);">(${m.ops_cnt})</small></td>
            <td>${fmt(m.base_cap)} ج</td>
            <td style="color:${capFlow>0?'var(--blue)':capFlow<0?'var(--red)':'var(--muted)'};">${capFlow===0?'—':(capFlow>0?'+':'')+fmt(capFlow)}</td>
            <td class="${m.net_profit>=0?'pos':'neg'}"><b>${m.net_profit>=0?'+':''}${fmt(m.net_profit)}</b></td>
            <td><b>${fmt(m.end_cap)} ج</b></td>
            <td><span class="badge ${m.diff>=0?'b-green':'b-red'}">${m.growth_pct>=0?'+':''}${m.growth_pct}% (${m.diff>=0?'+':''}${fmt(m.diff)})</span></td>
        </tr>`;
    }).join('');

    document.getElementById('rRangeTitle').textContent = d.range.title;
    document.getElementById('rBest').innerHTML = d.by_group.length
        ? `<svg class="ic big"><use href="#i-star"/></svg><div><strong>الأعلى ربحاً (${esc(d.range.title)}): ${esc(d.by_group[0].name)} (${fmt(d.by_group[0].total)} ج)</strong>${d.by_cat.length?` <small>· أفضل أداة: ${esc(d.by_cat[0].name)} (${fmt(d.by_cat[0].total)} ج)</small>`:''}</div>`
        : '<div>لا توجد إيرادات مسجلة في هذه الفترة</div>';

    const maxP = Math.max(1, ...d.daily_pairs.flatMap(x => [x.now, x.old]));
    document.getElementById('rCompare').innerHTML = d.daily_pairs.map(x => `
        <div class="col" title="${x.date}: ${fmt(x.now)} ج مقابل ${fmt(x.old)} ج">
            <div class="pair"><i class="old" style="height:${(x.old/maxP)*130}px"></i><i class="now" style="height:${(x.now/maxP)*130}px"></i></div>
            <span>${x.day}</span>
        </div>`).join('');

    renderRepToolAndGroupFilters();
    renderRepDetailTable();
    document.getElementById('rByExpense').innerHTML = barsHtml(d.by_expense.map(x => ({...x, color:'red'})), 'لم تُسجَّل مصروفات في هذه الفترة');

    const totC = r2(d.by_cat.reduce((a,x)=>a+Number(x.total),0));
    let at = 0;
    const stops = d.by_cat.map(x => { const f=at; at+=(Number(x.total)/totC)*100; const col=x.color||catInfo(x.cat)[1]||'blue'; return `var(--${col}) ${f}% ${at}%`; });
    document.getElementById('rDonut').innerHTML = totC > 0 ? `
        <div class="donut" style="background:conic-gradient(${stops.join(',')})"><div><strong>${fmt(totC)}</strong><small>ج ربح</small></div></div>
        <ul>${d.by_cat.map(x=>{ const lbl=x.name||catInfo(x.cat)[0], col=x.color||catInfo(x.cat)[1]||'blue'; return `<li><i style="background:var(--${col})"></i>${esc(lbl)}<b>${((Number(x.total)/totC)*100).toFixed(1)}%</b></li>`; }).join('')}</ul>`
        : '<p class="empty">لا توجد أرباح بالفترة</p>';

    document.getElementById('rAccTbody').innerHTML = d.acc_movements.map(a => {
        const net = r2(Number(a.total_in) - Number(a.total_out));
        return `<tr><td style="font-weight:700;">${esc(a.short_name)}</td><td>${a.cnt}</td>
            <td class="pos">${fmt(a.total_in)}</td><td class="neg">${fmt(a.total_out)}</td>
            <td>${net===0?'متوازن':net>0?`<span class="pos">↑ ${fmt(net)}</span>`:`<span class="neg">↓ ${fmt(-net)}</span>`}</td>
            <td style="font-weight:800;">${fmt(a.balance)} ج</td></tr>`;
    }).join('');

    document.getElementById('rInvTbody').innerHTML = d.acc_movements.map(a => {
        const diff = r2(Number(a.balance) - Number(a.opening_balance));
        return `<tr><td>${esc(a.short_name)}</td><td>${fmt(a.opening_balance)}</td><td><b>${fmt(a.balance)}</b></td><td>${diff===0?'—':diff>0?`<span class="pos">↑ ${fmt(diff)}</span>`:`<span class="neg">↓ ${fmt(-diff)}</span>`}</td></tr>`;
    }).join('') + `
        <tr style="background:var(--green-bg);"><td class="pos"><b>+ المستحقات (لينا برّه)</b></td><td>0.00</td><td class="pos"><b>${fmt(ig.receivables)}</b></td><td><span class="badge b-green">مُضاف</span></td></tr>
        <tr style="background:var(--red-bg);"><td class="neg"><b>− الديون (علينا برّه)</b></td><td>0.00</td><td class="neg"><b>${fmt(ig.payables)}</b></td><td><span class="badge b-red">مخصوم</span></td></tr>`;

    document.getElementById('rInvTfoot').innerHTML = `<tr><td>صافي رأس المال</td><td>${fmt(d.open_capital)}</td><td style="color:var(--accent-dark);">${fmt(ig.capital_by_formula)} ج</td><td>${ig.equation_balanced?'<span class="badge b-green">مطابق للميزانية ✓</span>':'<span class="badge b-red">فرق</span>'}</td></tr>`;

    const rb = document.getElementById('rRepBadge');
    if (d.rep_advance > 0 && d.rep_debt > 0) { rb.className = 'badge b-rep'; rb.textContent = `لينا ${fmt(d.rep_advance)} · علينا ${fmt(d.rep_debt)} ج`; }
    else if (d.rep_advance > 0) { rb.className = 'badge b-green'; rb.textContent = `لينا مقدم: ${fmt(d.rep_advance)} ج`; }
    else if (d.rep_debt > 0) { rb.className = 'badge b-red'; rb.textContent = `علينا آجل: ${fmt(d.rep_debt)} ج`; }
    else { rb.className = 'badge b-gray'; rb.textContent = 'متصفي (0.00 ج)'; }

    const repList = d.rep_balances || [];
    const rSumEl = document.getElementById('rRepSummaryList');
    if (rSumEl) {
        rSumEl.innerHTML = repList.map(r => {
            const cls = r.advance > 0 ? 'b-green' : r.debt > 0 ? 'b-red' : 'b-gray';
            const txt = r.advance > 0 ? `لينا ${fmt(r.advance)} ج` : r.debt > 0 ? `علينا ${fmt(r.debt)} ج` : 'متصفي';
            return `<span class="badge ${cls}">${esc(r.party_name)}: ${txt}</span>`;
        }).join('') || '<span style="font-size:0.74rem;color:var(--muted);">لا يوجد مندوبين مسجلين</span>';
    }

    document.getElementById('rRepTbody').innerHTML = (d.rep_rows || []).map(r => {
        const amt = Number(r.debit) > 0 ? Number(r.debit) : Number(r.credit);
        const dir = r.slug === 'rep_advance'
            ? (Number(r.debit)>0 ? '<span class="badge b-green">↑ مقدم لينا</span>' : '<span class="badge b-rep">↓ تصفية مقدم</span>')
            : (Number(r.credit)>0 ? '<span class="badge b-red">↑ آجل علينا</span>' : '<span class="badge b-green">↓ سداد آجل</span>');
        return `<tr><td style="font-size:0.73rem;color:var(--muted);">${esc(r.entry_date)}</td><td><b>${esc(r.party_name||'مندوب الشحن')}</b></td><td><b>${esc(r.entry_no)}</b> · ${esc(r.line_note||r.description)}</td><td><b>${fmt(amt)}</b></td><td>${dir}</td></tr>`;
    }).join('') || '<tr><td colspan="5" style="text-align:center;padding:18px;color:var(--muted);">لا توجد حركات</td></tr>';
    animateActiveView('reports');
}

function printA4Html(html) {
    document.getElementById('printStatementArea').innerHTML = html;
    document.body.classList.add('is-printing-stmt');
    const cleanup = () => {
        document.body.classList.remove('is-printing-stmt');
        window.removeEventListener('afterprint', cleanup);
    };
    window.addEventListener('afterprint', cleanup);
    setTimeout(() => window.print(), 60);
}

function printReportsDocument() {
    if (!lastReport) { toast('انتظر تحميل التقرير أولاً', true); return; }
    const d = lastReport, c = d.cur, ig = d.integrity, mc = d.monthly_capital || [];
    const nowStr = new Date().toLocaleString('ar-EG', { dateStyle: 'medium', timeStyle: 'short' });
    const toolSel = document.getElementById('repFilterTool');
    const grpSel  = document.getElementById('repFilterGroup');
    const toolLbl = toolSel?.options[toolSel.selectedIndex]?.text || 'كل الأدوات والأماكن';
    const grpLbl  = grpSel?.options[grpSel.selectedIndex]?.text || 'كل التصنيفات';
    const firstBase = mc.length ? (mc[0].base_cap || 0) : d.open_capital;
    const capDiff = r2(ig.capital_by_formula - firstBase);
    const capPct  = firstBase > 0 ? ((capDiff / firstBase) * 100).toFixed(1) : '0.0';
    const margin  = c.rev > 0 ? Math.round((c.net / c.rev) * 100) : 0;

    const mcRows = mc.map(m => {
        const flow = m.start_cap === 0 ? -m.drawings : r2(m.equity_in - m.drawings);
        return `<tr>
            <td><b>${esc(m.label)}</b></td>
            <td>${fmt(m.base_cap)} ج</td>
            <td>${flow === 0 ? '—' : (flow > 0 ? '+' : '') + fmt(flow) + ' ج'}</td>
            <td><b>${m.net_profit >= 0 ? '+' : ''}${fmt(m.net_profit)} ج</b></td>
            <td><b>${fmt(m.end_cap)} ج</b></td>
            <td><b>${m.growth_pct >= 0 ? '+' : ''}${m.growth_pct}%</b> (${m.diff >= 0 ? '+' : ''}${fmt(m.diff)} ج)</td>
        </tr>`;
    }).join('');

    const toolRows = (d.by_cat || []).map(t => `<tr>
        <td><b>${esc(t.name || catInfo(t.cat)[0])}</b></td>
        <td>${t.cnt}</td>
        <td>${fmt(t.vol)} ج</td>
        <td>${fmt(t.p_cash)} ج</td>
        <td>${fmt(t.p_bal)} ج</td>
        <td>${fmt(t.p_cred)} ج</td>
        <td><b>${fmt(t.total)} ج</b></td>
    </tr>`).join('') || '<tr><td colspan="7" style="text-align:center;color:#546662;">لا توجد أرباح في هذه الفترة</td></tr>';

    const srvList = d.by_service || [];
    const totSrvP = Math.max(0.01, srvList.reduce((a, x) => a + Number(x.total), 0));
    const srvRows = srvList.map((r, i) => `<tr>
        <td>${i + 1}</td>
        <td><b>${esc(r.name)}</b></td>
        <td>${esc(r.group_name)}</td>
        <td>${esc(catInfo(r.ui_cat)[0])}</td>
        <td>${r.cnt}</td>
        <td>${fmt(r.total_sale)} ج</td>
        <td>${fmt(r.p_cash)}</td>
        <td>${fmt(r.p_bal)}</td>
        <td>${fmt(r.p_cred)}</td>
        <td><b>${fmt(r.total)} ج</b></td>
        <td>${((Number(r.total) / totSrvP) * 100).toFixed(1)}%</td>
    </tr>`).join('') || '<tr><td colspan="11" style="text-align:center;color:#546662;">لا توجد خدمات رابحة في هذه الفترة</td></tr>';

    const expBlock = (d.by_expense || []).length ? `
        <div class="stmt-sec">
            <div class="stmt-sec-title">تفصيل المصروفات خلال الفترة</div>
            <table class="stmt-tbl">
                <thead><tr><th>بند المصروف</th><th>عدد الحركات</th><th>الإجمالي</th></tr></thead>
                <tbody>${d.by_expense.map(e => `<tr><td><b>${esc(e.name)}</b></td><td>${e.cnt}</td><td><b>${fmt(e.total)} ج</b></td></tr>`).join('')}</tbody>
                <tfoot><tr><td colspan="2">إجمالي المصروفات</td><td>${fmt(c.exp)} ج</td></tr></tfoot>
            </table>
        </div>` : '';

    const accRows = (d.acc_movements || []).map(a => `<tr>
        <td><b>${esc(a.short_name)}</b></td>
        <td>${a.cnt}</td>
        <td>${fmt(a.total_in)} ج</td>
        <td>${fmt(a.total_out)} ج</td>
        <td><b>${fmt(a.balance)} ج</b></td>
    </tr>`).join('');

    printA4Html(`
        <div class="stmt-head">
            <div>
                <div class="stmt-shop">${esc(APP.shop_name || 'دفتر المحل')}</div>
                <div class="stmt-sub">${esc(APP.shop_subtitle || 'خدمات الدفع الإلكتروني')}</div>
                <div class="stmt-sub">تاريخ الطباعة: ${esc(nowStr)} · طبع بواسطة: ${esc(APP.user?.display_name || 'المدير')}</div>
            </div>
            <div class="stmt-badge">
                <strong>تقرير الأرباح ونمو رأس المال</strong>
                <small>${esc(d.range.title)} (${esc(d.range.from)} ← ${esc(d.range.to)})</small>
            </div>
        </div>
        <div class="stmt-info">
            <div><b>الفترة:</b> ${esc(d.range.title)} (${esc(d.range.from)} إلى ${esc(d.range.to)})</div>
            <div><b>عدد العمليات:</b> ${c.cnt} عملية · حجم التداول: ${fmt(c.vol)} ج</div>
            <div><b>الأداة / المكان:</b> ${esc(toolLbl)}</div>
            <div><b>التصنيف:</b> ${esc(grpLbl)}</div>
        </div>
        <div class="stmt-kpis">
            <div class="stmt-kpi is-bal"><span>رأس المال الآن</span><strong>${fmt(ig.capital_by_formula)} ج</strong><small style="display:block;font-size:0.68rem;color:#0f3f3a;">نمو ${capDiff>=0?'+':''}${capPct}% عن البداية (${fmt(firstBase)})</small></div>
            <div class="stmt-kpi"><span>إجمالي المكسب</span><strong>${fmt(c.rev)} ج</strong><small style="display:block;font-size:0.67rem;color:#546662;">كاش ${fmt(c.p_cash)} · رصيد ${fmt(c.p_bal)} · آجل ${fmt(c.p_cred)}</small></div>
            <div class="stmt-kpi"><span>المصروفات</span><strong>${fmt(c.exp)} ج</strong></div>
            <div class="stmt-kpi"><span>صافي الربح</span><strong>${fmt(c.net)} ج</strong><small style="display:block;font-size:0.68rem;color:#0f3f3a;">هامش ربح ${margin}%</small></div>
        </div>
        ${d.analytics ? `<div class="stmt-sec">
            <div class="stmt-sec-title">ملخص التحليلات الأربعة (الوصفي · التشخيصي · التنبؤي · التوجيهي)</div>
            <table class="stmt-tbl">
                <tbody>
                    <tr><td style="width:23%;"><b>1) الوصفي (إيه اللي حصل؟)</b></td><td>${esc(d.analytics.descriptive.summary_line)} متوسط الربح اليومي: <b>${fmt(d.analytics.descriptive.avg_net_per_day)} ج</b> · متوسط العملية: <b>${fmt(d.analytics.descriptive.avg_profit_per_op)} ج</b>.</td></tr>
                    <tr><td><b>2) التشخيصي (ليه حصل كده؟)</b></td><td>${(d.analytics.diagnostic.reasons || []).slice(0, 3).map(r => `<b>${esc(r.title)}:</b> ${esc(r.detail)}`).join(' · ')}</td></tr>
                    <tr><td><b>3) التنبؤي (إيه المتوقع؟)</b></td><td>توقع ربح 7 أيام: <b>${fmt(d.analytics.predictive.proj_7)} ج</b> · توقع 30 يوم: <b>${fmt(d.analytics.predictive.proj_30)} ج</b> · رأس المال المتوقع بعد شهر: <b>${fmt(d.analytics.predictive.cap_30)} ج</b> (${esc(d.analytics.predictive.confidence_lbl)}).</td></tr>
                    <tr><td><b>4) التوجيهي (أعمل إيه؟)</b></td><td>${(d.analytics.prescriptive || []).slice(0, 3).map((a, i) => `${i + 1}. <b>${esc(a.title)}:</b> ${esc(a.reason)}`).join('<br>')}</td></tr>
                </tbody>
            </table>
        </div>` : ''}
        <div class="stmt-sec">
            <div class="stmt-sec-title">1) نمو رأس المال شهرياً (كان كام وبقى كام)</div>
            <table class="stmt-tbl">
                <thead><tr><th>الشهر</th><th>كان (بداية)</th><th>إيداع / سحب</th><th>صافي الربح</th><th>بقى (نهاية)</th><th>نسبة النمو</th></tr></thead>
                <tbody>${mcRows}</tbody>
            </table>
        </div>
        <div class="stmt-sec">
            <div class="stmt-sec-title">2) ملخص الأرباح حسب الأداة / المكان</div>
            <table class="stmt-tbl">
                <thead><tr><th>الأداة / المكان</th><th>عمليات</th><th>حجم البيع</th><th>كاش</th><th>رصيد</th><th>آجل</th><th>إجمالي المكسب</th></tr></thead>
                <tbody>${toolRows}</tbody>
            </table>
        </div>
        <div class="stmt-sec">
            <div class="stmt-sec-title">3) تفصيل الأرباح حسب كل خدمة</div>
            <table class="stmt-tbl">
                <thead><tr><th>#</th><th>الخدمة</th><th>التصنيف</th><th>الأداة</th><th>عمليات</th><th>حجم البيع</th><th>كاش</th><th>رصيد</th><th>آجل</th><th>المكسب</th><th>النسبة</th></tr></thead>
                <tbody>${srvRows}</tbody>
                ${srvList.length ? `<tfoot><tr><td colspan="4">الإجمالي (${srvList.length} خدمة)</td><td>${srvList.reduce((a,x)=>a+Number(x.cnt),0)}</td><td>${fmt(srvList.reduce((a,x)=>a+Number(x.total_sale),0))} ج</td><td>${fmt(srvList.reduce((a,x)=>a+Number(x.p_cash),0))}</td><td>${fmt(srvList.reduce((a,x)=>a+Number(x.p_bal),0))}</td><td>${fmt(srvList.reduce((a,x)=>a+Number(x.p_cred),0))}</td><td>${fmt(srvList.reduce((a,x)=>a+Number(x.total),0))} ج</td><td>100%</td></tr></tfoot>` : ''}
            </table>
        </div>
        ${expBlock}
        <div class="stmt-sec">
            <div class="stmt-sec-title">4) حركة وأرصدة الحسابات وجرد رأس المال</div>
            <table class="stmt-tbl">
                <thead><tr><th>الحساب</th><th>حركات</th><th>وارد</th><th>خارج</th><th>الرصيد الحالي</th></tr></thead>
                <tbody>${accRows}</tbody>
                <tfoot><tr><td colspan="4">صافي رأس المال (الأرصدة ${fmt(ig.digital_balances)} + الدرج ${fmt(ig.cash_liquidity)} + مستحقات ${fmt(ig.receivables)} − ديون ${fmt(ig.payables)})</td><td>${fmt(ig.capital_by_formula)} ج (${ig.equation_balanced?'متزن ✓':'مراجعة'})</td></tr></tfoot>
            </table>
        </div>
        <div class="stmt-sign">
            <div><b>إعداد ومراجعة</b><span>........................................</span></div>
            <div><b>اعتماد الإدارة / المالك</b><span>........................................</span></div>
        </div>`);
}

// ═══════════ 7. ACCOUNTING STATEMENTS & CFO SUITE (القوائم المحاسبية — OWNER) ═══════════
let lastStmtAccId = null, ledPeriod = 'month', cfMode = 'direct', lastAccPayload = null, accTreeFilter = '';

function setLedgerSub(s) {
    ledgerSub = s;
    lastStmtAccId = null;
    document.querySelectorAll('#ledgerSubPills .f-pill').forEach(el => el.classList.toggle('active', el.dataset.ls === s));
    loadLedger();
}
function setLedgerPeriod(p) {
    ledPeriod = p;
    document.querySelectorAll('#ledPeriodPills [data-lp]').forEach(el => el.classList.toggle('active', el.dataset.lp === p));
    const mp = document.getElementById('ledMonthPick');
    if (mp) mp.value = '';
    if (p !== 'custom') {
        const lf = document.getElementById('ledFrom'), lt = document.getElementById('ledTo');
        if (lf) lf.value = '';
        if (lt) lt.value = '';
    }
    loadLedger();
}
function setLedgerMonth(mm, yyyy = null, switchToSub = null) {
    if (!mm) {
        setLedgerPeriod('month');
        return;
    }
    const ySel = document.getElementById('ledMonthYear');
    const yr = Number(yyyy || ySel?.value || new Date().getFullYear());
    const mNum = Number(mm);
    const pad = n => String(n).padStart(2, '0');
    const lastDay = new Date(yr, mNum, 0).getDate();
    const fromStr = `${yr}-${pad(mNum)}-01`;
    const toStr   = `${yr}-${pad(mNum)}-${pad(lastDay)}`;

    const mp = document.getElementById('ledMonthPick');
    if (mp) mp.value = pad(mNum);
    if (ySel) ySel.value = String(yr);
    const lf = document.getElementById('ledFrom'), lt = document.getElementById('ledTo');
    if (lf) lf.value = fromStr;
    if (lt) lt.value = toStr;

    // Sync Balance Sheet "as of" date to end of this month as well
    const ao = document.getElementById('ledAsOf');
    const aom = document.getElementById('ledAsOfMonth');
    const aoy = document.getElementById('ledAsOfYear');
    if (ao) ao.value = toStr;
    if (aom) aom.value = pad(mNum);
    if (aoy) aoy.value = String(yr);

    ledPeriod = 'custom';
    document.querySelectorAll('#ledPeriodPills [data-lp]').forEach(el => el.classList.remove('active'));
    if (switchToSub) {
        setLedgerSub(switchToSub);
    } else {
        loadLedger();
    }
}
function setAsOfMonth(mm, yyyy = null) {
    if (!mm) return;
    const ySel = document.getElementById('ledAsOfYear');
    const yr = Number(yyyy || ySel?.value || new Date().getFullYear());
    const mNum = Number(mm);
    const pad = n => String(n).padStart(2, '0');
    const lastDay = new Date(yr, mNum, 0).getDate();
    const toStr = `${yr}-${pad(mNum)}-${pad(lastDay)}`;
    const inp = document.getElementById('ledAsOf');
    if (inp) inp.value = toStr;
    loadLedger();
}
function reviewPeriodMonth(ym, targetSub = 'pnl') {
    const [yr, mm] = String(ym || '').split('-');
    if (!yr || !mm) return;
    setLedgerMonth(mm, yr, targetSub);
}
function setAsOfPreset(preset) {
    const inp = document.getElementById('ledAsOf');
    if (!inp) return;
    const aom = document.getElementById('ledAsOfMonth');
    if (aom) aom.value = '';
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    if (preset === 'today') {
        inp.value = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())}`;
    } else if (preset === 'last_month') {
        const d = new Date(now.getFullYear(), now.getMonth(), 0);
        inp.value = `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}`;
    } else if (preset === 'last_year') {
        inp.value = `${now.getFullYear()-1}-12-31`;
    }
    loadLedger();
}
function setCashFlowMode(mode) {
    cfMode = mode;
    if (lastAccPayload && lastAccPayload.view === 'cashflow') {
        renderCashFlowStatement(lastAccPayload);
    } else {
        loadLedger();
    }
}

function linePlainHtml(l) {
    const dr = Number(l.debit || 0), cr = Number(l.credit || 0);
    const amt = dr > 0 ? dr : cr;
    const isUp = (l.normal_side === 'debit') ? (dr > 0) : (cr > 0);
    const verb = l.type === 'revenue' ? (isUp ? 'مكسب +' : 'تخفيض مكسب −')
        : l.type === 'expense' ? (isUp ? 'مصروف +' : 'رد مصروف −')
        : l.type === 'liability' ? (isUp ? 'دين علينا زاد +' : 'سداد دين علينا −')
        : isUp ? 'زاد +' : 'نقص −';
    const cls = (l.type === 'liability' || l.type === 'expense')
        ? (isUp ? 'b-red' : 'b-green')
        : (isUp ? 'b-green' : 'b-red');
    return `<tr>
        <td><b>${esc(l.short_name)}</b>${l.party_name?` <small style="color:var(--muted);">(${esc(l.party_name)})</small>`:''}</td>
        <td><span class="badge ${cls}">${verb}${fmt(amt)} ج</span></td>
        <td style="color:var(--muted);font-size:0.76rem;">${esc(l.line_note||'—')}</td>
    </tr>`;
}

function accDeltaBadge(cur, prev, hasPrev, invertGood = false) {
    if (!hasPrev) return '—';
    const diff = r2(cur - prev);
    if (Math.abs(diff) < 0.01) return '<span class="badge b-gray">0.00</span>';
    const pct = prev > 0 ? ` (${diff >= 0 ? '+' : ''}${((diff / prev) * 100).toFixed(1)}%)` : '';
    const isGood = invertGood ? (diff < 0) : (diff > 0);
    return `<span class="badge ${isGood ? 'b-green' : 'b-red'}">${diff >= 0 ? '+' : ''}${fmt(diff)}${pct}</span>`;
}

async function openAccDrilldown(accountId, label, asOfMode = false) {
    if (!accountId) return;
    const body = document.getElementById('adrBody');
    const title = document.getElementById('adrTitle');
    title.textContent = `تفاصيل حركات: ${label}`;
    body.innerHTML = '<div style="text-align:center;padding:24px;color:var(--muted);font-weight:700;">جاري تحميل الحركات...</div>';
    document.getElementById('accDrillModal').classList.add('open');
    try {
        const d = await api('accounting_statements', {
            params: {
                view: 'drilldown',
                account_id: accountId,
                period: ledPeriod,
                from: document.getElementById('ledFrom')?.value || '',
                to: document.getElementById('ledTo')?.value || '',
                tool: document.getElementById('ledFilterTool')?.value || 'all',
                as_of: asOfMode ? (document.getElementById('ledAsOf')?.value || '') : '',
            }
        });
        const rows = d.lines || [];
        const isDr = d.account?.normal_side === 'debit';
        body.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding:9px 12px;background:var(--soft);border-radius:10px;font-size:0.8rem;">
                <span><b>${esc(d.account?.name || label)}</b> (${esc(d.account?.code || '')}) · ${rows.length} حركة</span>
                <strong style="color:var(--accent-dark);">الصافي: ${fmt(d.total)} ج</strong>
            </div>
            <div class="table-wrap" style="max-height:56vh;overflow-y:auto;">
                <table>
                    <thead><tr><th>رقم القيد</th><th>التاريخ</th><th>البيان</th><th>مدين</th><th>دائن</th><th>الأثر</th></tr></thead>
                    <tbody>${rows.map(l => {
                        const dr = Number(l.debit), cr = Number(l.credit);
                        const net = isDr ? r2(dr - cr) : r2(cr - dr);
                        return `<tr>
                            <td><button class="act-btn" onclick="closeModal('accDrillModal');openEntryModal(${l.entry_id})">${esc(l.entry_no)}</button></td>
                            <td style="font-size:0.74rem;color:var(--muted);">${esc(l.entry_date)} ${esc(l.entry_time)}</td>
                            <td><b>${esc(l.description)}</b>${l.line_note?`<br><small style="color:var(--muted);">${esc(l.line_note)}</small>`:''}${l.party_name?` <span class="badge b-gray">${esc(l.party_name)}</span>`:''}</td>
                            <td class="pos">${dr>0?fmt(dr):'—'}</td>
                            <td style="color:var(--blue);">${cr>0?fmt(cr):'—'}</td>
                            <td><b class="${net>=0?'pos':'neg'}">${net>=0?'+':''}${fmt(net)}</b></td>
                        </tr>`;
                    }).join('') || '<tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted);">لا توجد حركات مطابقة في هذه الفترة</td></tr>'}</tbody>
                </table>
            </div>`;
    } catch (ex) {
        body.innerHTML = `<div style="color:var(--red);padding:16px;">${esc(ex.message)}</div>`;
    }
}

function renderPnlStatement(d) {
    const box = document.getElementById('ledgerContent');
    const hp = Boolean(d.has_prev);
    const cb = d.cash_bridge || {};

    const revRows = (d.revenues || []).map(r => `
        <tr class="is-drill" onclick="openAccDrilldown(${r.account_id}, '${esc(r.name)}', false)" title="اضغط لعرض التفاصيل">
            <td><b>${esc(r.name)}</b> <small style="color:var(--muted);">(${r.cnt} عملية · ${r.share_pct}%)</small></td>
            <td><b class="acc-click-num pos">+${fmt(r.amount)} ج</b></td>
            ${hp ? `<td>${fmt(r.prev)} ج</td><td>${accDeltaBadge(r.amount, r.prev, true)}</td>` : ''}
        </tr>`).join('') || `<tr><td colspan="${hp?4:2}" style="text-align:center;color:var(--muted);padding:12px;">لا توجد إيرادات مسجلة في هذه الفترة</td></tr>`;

    const allExpItems = [...(d.op_expenses || []), ...(d.non_op_items || [])]
        .flatMap(g => g.items || []);

    const expRows = allExpItems.map(it => `
        <tr class="is-drill" onclick="openAccDrilldown(${it.account_id}, '${esc(it.name)}', false)" title="اضغط لعرض تفاصيل المصروف">
            <td><b>${esc(it.name)}</b> <small style="color:var(--muted);">(${it.cnt} حركة)</small></td>
            <td><b class="acc-click-num neg">−${fmt(it.amount)} ج</b></td>
            ${hp ? `<td>${fmt(it.prev)} ج</td><td>${accDeltaBadge(it.amount, it.prev, true, true)}</td>` : ''}
        </tr>`).join('') || `<tr><td colspan="${hp?4:2}" style="text-align:center;color:var(--muted);padding:12px;">لا توجد مصروفات مسجلة في هذه الفترة</td></tr>`;

    const prevTotExp = r2([...(d.op_expenses || []), ...(d.non_op_items || [])].reduce((s, g) => s + Number(g.prev_total || 0), 0));

    box.innerHTML = `
        <div class="acc-kpis">
            <div class="acc-kpi is-blue"><small>إجمالي الإيرادات والعمولات</small><strong>${fmt(d.total_rev)} ج</strong><span class="sub">من ${d.ops_count} عملية (حجم شغل ${fmt(d.turnover)} ج)</span></div>
            <div class="acc-kpi is-red"><small>إجمالي المصروفات</small><strong>${fmt(d.total_exp)} ج</strong><span class="sub">كل مصاريف المحل خلال الفترة</span></div>
            <div class="acc-kpi ${d.net_profit>=0?'is-green':'is-red'}"><small>صافي الربح</small><strong>${d.net_profit>=0?'+':''}${fmt(d.net_profit)} ج</strong><span class="sub">نسبة صافي الربح: ${d.net_margin}%</span></div>
            <div class="acc-kpi ${cb.realized_net>=0?'is-green':'is-red'}"><small>الربح المحصّل فعلاً</small><strong>${cb.realized_net>=0?'+':''}${fmt(cb.realized_net)} ج</strong><span class="sub">${cb.credit_rev>0 ? `باقي ${fmt(cb.credit_rev)} ج عمولات آجلة` : 'كل الأرباح اتحصلت بالكامل ✓'}</span></div>
        </div>

        <div class="table-card panel">
            <h3>
                <span>الأرباح والخسائر — ${esc(d.period_title)}</span>
                <small>اضغط على أي بند لعرض تفاصيله · ${esc(d.from)} ← ${esc(d.to)}</small>
            </h3>
            <div class="table-wrap">
                <table class="acc-stmt-tbl">
                    <thead><tr><th>البند</th><th style="width:155px;">الفترة الحالية</th>${hp?'<th style="width:140px;">الفترة السابقة</th><th style="width:160px;">التغير</th>':''}</tr></thead>
                    <tbody>
                        <tr class="is-sec"><td colspan="${hp?4:2}">أولاً: الإيرادات والعمولات (+)</td></tr>
                        ${revRows}
                        <tr class="is-total">
                            <td>= إجمالي الإيرادات</td>
                            <td class="pos">+${fmt(d.total_rev)} ج</td>
                            ${hp ? `<td>${fmt(d.prev_gross)} ج</td><td>${accDeltaBadge(d.total_rev, d.prev_gross, true)}</td>` : ''}
                        </tr>
                        <tr class="is-sec"><td colspan="${hp?4:2}">ثانياً: المصروفات (−)</td></tr>
                        ${expRows}
                        <tr class="is-total">
                            <td>= إجمالي المصروفات</td>
                            <td class="neg">−${fmt(d.total_exp)} ج</td>
                            ${hp ? `<td>${fmt(prevTotExp)} ج</td><td>${accDeltaBadge(d.total_exp, prevTotExp, true, true)}</td>` : ''}
                        </tr>
                        <tr class="is-grand">
                            <td>= صافي الربح (الإيرادات − المصروفات)</td>
                            <td>${d.net_profit >= 0 ? '+' : ''}${fmt(d.net_profit)} ج</td>
                            ${hp ? `<td>${fmt(d.prev_net)} ج</td><td>${accDeltaBadge(d.net_profit, d.prev_net, true)}</td>` : ''}
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        ${(cb.credit_rev > 0 || cb.debt_collected > 0) ? `
        <div class="brief-card" style="margin-bottom:0;">
            <div class="brief-title"><span>ملخص الآجل والتحصيل</span><span class="badge b-teal">توضيح</span></div>
            <div class="brief-list">
                <div class="brief-item">من إجمالي الإيرادات، اتحصّل فوراً <b>${fmt(cb.collected_rev)} ج</b> (والصافي المحقّق بعد المصاريف: <b>${fmt(cb.realized_net)} ج</b>).</div>
                <div class="brief-item ${cb.credit_rev>0?'is-warn':''}">عمولات آجلة لسه متحصّلتش: <b>${fmt(cb.credit_rev)} ج</b> · وتحصيلات آجل قديم استلمتها خلال الفترة: <b>${fmt(cb.debt_collected)} ج</b>.</div>
            </div>
        </div>` : ''}`;
}

function renderCashFlowStatement(d) {
    const box = document.getElementById('ledgerContent');
    const secRows = (title, shortTitle, grp, toneCls) => `
        <tr class="is-sec"><td colspan="4">${title}</td></tr>
        ${(grp.rows || []).map(r => `
            <tr class="is-sub">
                <td>${esc(r.label)} <small>(${r.cnt} حركة)</small></td>
                <td>${r.in > 0 ? `<span class="pos">+${fmt(r.in)} ج</span>` : '<span style="color:var(--subtle);">—</span>'}</td>
                <td>${r.out > 0 ? `<span class="neg">−${fmt(r.out)} ج</span>` : '<span style="color:var(--subtle);">—</span>'}</td>
                <td><b class="${r.net>=0?'pos':'neg'}">${r.net>=0?'+':''}${fmt(r.net)} ج</b></td>
            </tr>`).join('')}
        <tr class="is-total">
            <td colspan="3">= صافي ${shortTitle}</td>
            <td class="${toneCls}">${grp.net>=0?'+':''}${fmt(grp.net)} ج</td>
        </tr>`;

    box.innerHTML = `
        <div class="acc-kpis">
            <div class="acc-kpi"><small>الفلوس أول الفترة</small><strong>${fmt(d.opening_cash)} ج</strong><span class="sub">درج + مكن + محافظ قبل ${esc(d.from)}</span></div>
            <div class="acc-kpi ${d.operating.net>=0?'is-green':'is-red'}"><small>صافي كاش الشغل اليومي</small><strong>${d.operating.net>=0?'+':''}${fmt(d.operating.net)} ج</strong><span class="sub">اللي دخل من الشغل − المصاريف والمدفوعات</span></div>
            <div class="acc-kpi is-blue"><small>صافي الزيادة / النقص</small><strong>${d.net_change>=0?'+':''}${fmt(d.net_change)} ج</strong><span class="sub">شغل ${fmt(d.operating.net)} · أجهزة ${fmt(d.investing.net)} · تمويل ${fmt(d.financing.net)}</span></div>
            <div class="acc-kpi is-green"><small>الفلوس آخر الفترة</small><strong>${fmt(d.ending_cash)} ج</strong><span class="sub">${d.reconciled ? '✓ مطابق 100% لأرصدة الدرج والمكن والمحافظ' : '⚠ يحتاج مراجعة'}</span></div>
        </div>

        <div class="table-card panel">
            <h3>
                <span>حركة الفلوس الفعلية (التدفقات النقدية) — ${esc(d.period_title)}</span>
                <span class="badge b-teal">الداخل والخارج فعلياً</span>
            </h3>
            <div style="font-size:0.78rem;color:var(--muted);margin-bottom:10px;padding:8px 12px;background:var(--soft);border-radius:9px;">
                توضح الفلوس الفعلية اللي <b>دخلت (+)</b> أو <b>خرجت (−)</b> من الدرج والمكن والمحافظ خلال الفترة.
                ${d.internal_transfers_count > 0
                    ? ` — ✓ تم استبعاد <b>${d.internal_transfers_count}</b> تحويل داخلي بين الخزن والمحافظ (${fmt(d.internal_transfers_volume)} ج) تلقائياً حتى لا يُحسب الكاش مرتين.`
                    : ' — ✓ التحويلات الداخلية بين الدرج والمكن والمحافظ لا تُحسب هنا لأنها مجرد نقل فلوس.'}
            </div>
            <div class="table-wrap">
                <table class="acc-stmt-tbl">
                    <thead><tr><th>البند</th><th style="width:140px;">دخل (+)</th><th style="width:140px;">خرج (−)</th><th style="width:150px;">الصافي</th></tr></thead>
                    <tbody>
                        ${secRows('1) الشغل اليومي (الخدمات والآجل والمصاريف)', 'الشغل اليومي', d.operating, d.operating.net >= 0 ? 'pos' : 'neg')}
                        ${secRows('2) شراء وبيع أجهزة ومعدات', 'الأجهزة والمعدات', d.investing, d.investing.net >= 0 ? 'pos' : 'neg')}
                        ${secRows('3) رأس المال والمسحوبات الشخصية', 'رأس المال والمسحوبات', d.financing, d.financing.net >= 0 ? 'pos' : 'neg')}
                        <tr class="is-sec"><td colspan="4">الخلاصة (حسبة الفلوس من أول الفترة لآخرها)</td></tr>
                        <tr class="is-sub"><td colspan="3">الفلوس اللي كانت معاك أول الفترة (درج + مكن + محافظ)</td><td><b>${fmt(d.opening_cash)} ج</b></td></tr>
                        <tr class="is-sub"><td colspan="3">+ صافي الزيادة / النقص خلال الفترة</td><td><b class="${d.net_change>=0?'pos':'neg'}">${d.net_change>=0?'+':''}${fmt(d.net_change)} ج</b></td></tr>
                        <tr class="is-grand">
                            <td colspan="3">= إجمالي الفلوس اللي معاك آخر الفترة (${d.reconciled ? 'مطابق 100% ✓' : 'مراجعة'})</td>
                            <td>${fmt(d.ending_cash)} ج</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>`;
}

function renderBalanceSheetAndCfo(d) {
    const box = document.getElementById('ledgerContent');
    const eq = d.equity || {};
    const rt = d.ratios || {};
    const lk = d.three_link || {};
    const pnlMatch = Math.abs(lk.pnl_ytd_net - lk.bs_ytd_net) < 0.01;
    const cfMatch  = Math.abs(lk.cf_ending_cash - lk.bs_cash_digital) < 0.01;

    const m12Max = Math.max(1, ...(d.monthly_12 || []).flatMap(m => [m.rev, m.exp]));
    const m12Bars = (d.monthly_12 || []).map(m => {
        const hR = Math.round((m.rev / m12Max) * 115);
        const hE = Math.round((m.exp / m12Max) * 115);
        return `<div class="col" title="${esc(m.label)}: إيراد ${fmt(m.rev)} · مصروف ${fmt(m.exp)} · صافي ${fmt(m.net)}">
            <div class="pair"><i class="now" style="height:${hR}px"></i><i class="old" style="height:${hE}px;background:var(--red);"></i></div>
            <span>${esc(m.label.slice(0,5))}</span>
        </div>`;
    }).join('');

    box.innerHTML = `
        ${!d.is_balanced ? `<div class="table-card panel" style="border:2px solid var(--red);background:var(--red-bg);color:var(--red);font-weight:800;">⚠ تنبيه: فيه فرق في توازن الحسابات بقيمة ${fmt(d.balance_gap)} ج — إجمالي اللي معاك وليك (${fmt(d.tot_assets)}) لا يساوي اللي عليك + حقك (${fmt(d.tot_claims)}).</div>` : ''}

        <div class="acc-proof-grid">
            <div class="acc-proof-card">
                <div>
                    <small style="font-size:0.72rem;color:var(--muted);font-weight:700;">تأكيد تطابق الأرباح</small>
                    <b style="display:block;font-size:0.94rem;color:var(--accent-dark);">صافي ربح السنة: ${fmt(lk.pnl_ytd_net)} ج (مسجّل في حقك: ${fmt(lk.bs_ytd_net)} ج)</b>
                </div>
                <span class="badge ${pnlMatch?'b-green':'b-red'}">${pnlMatch?'سليم 100% ✓':'فيه فرق'}</span>
            </div>
            <div class="acc-proof-card">
                <div>
                    <small style="font-size:0.72rem;color:var(--muted);font-weight:700;">تأكيد تطابق الكاش والمكن</small>
                    <b style="display:block;font-size:0.94rem;color:var(--accent-dark);">الكاش وأرصدة المكن والمحافظ: ${fmt(lk.bs_cash_digital)} ج</b>
                </div>
                <span class="badge ${cfMatch?'b-green':'b-red'}">${cfMatch?'سليم 100% ✓':'فيه فرق'}</span>
            </div>
        </div>

        <div class="acc-cfo-grid">
            <div class="acc-cfo-box"><small>قدرة سداد الديون (السيولة)</small><b>${rt.current_ratio !== null ? rt.current_ratio + ' مرة' : 'ممتازة (لا ديون)'}</b><span>فلوسك تغطي الديون اللي عليك كام مرة</span></div>
            <div class="acc-cfo-box"><small>عائد رأس المال</small><b>${rt.roe_pct}%</b><span>كل 100 ج من رأس مالك كسبت كام في السنة</span></div>
            <div class="acc-cfo-box"><small>نسبة صافي الربح</small><b>${rt.net_margin_pct}%</b><span>صافي اللي بيتبقالك من كل 100 ج إيراد</span></div>
            <div class="acc-cfo-box"><small>نسبة تحصيل الآجل</small><b>${rt.collection_rate_pct}%</b><span>اللي اتلم فعلياً من إجمالي الآجل</span></div>
            <div class="acc-cfo-box"><small>الكاش يكفي مصاريف كام يوم</small><b>${rt.cash_runway_days !== null ? rt.cash_runway_days + ' يوم' : 'مرتفع جداً'}</b><span>متوسط مصاريفك اليومية: ${fmt(rt.avg_daily_burn)} ج</span></div>
        </div>

        <div class="acc-grid-2">
            <div class="table-card panel">
                <h3><span>اللي معاك وليك (الأصول) — حتى ${esc(d.as_of)}</span><span class="badge b-green">${fmt(d.tot_assets)} ج</span></h3>
                <div class="table-wrap">
                    <table class="acc-stmt-tbl">
                        <tbody>
                            <tr class="is-sec"><td colspan="2">الكاش والمكن والمحافظ والمستحقات</td></tr>
                            ${(d.current_assets || []).map(a => `<tr class="is-drill" onclick="openAccDrilldown(${a.account_id}, '${esc(a.name)}', true)"><td><b>${esc(a.name)}</b> <small style="color:var(--muted);">(${esc(a.cat)})</small></td><td style="text-align:left;"><b class="acc-click-num">${fmt(a.amount)} ج</b></td></tr>`).join('')}
                            <tr class="is-total"><td>إجمالي الكاش والمكن والمستحقات</td><td style="text-align:left;">${fmt(d.tot_cur_assets)} ج</td></tr>
                            <tr class="is-sec"><td colspan="2">المعدات والأجهزة (الأصول الثابتة)</td></tr>
                            ${(d.fixed_assets || []).map(a => `<tr class="is-drill" onclick="openAccDrilldown(${a.account_id}, '${esc(a.name)}', true)"><td>${esc(a.name)}</td><td style="text-align:left;"><b class="acc-click-num">${fmt(a.amount)} ج</b></td></tr>`).join('')}
                            <tr class="is-total"><td>صافي الأصول الثابتة</td><td style="text-align:left;">${fmt(d.tot_fixed_net)} ج</td></tr>
                            <tr class="is-grand"><td>إجمالي كل اللي معاك وليك (الأصول)</td><td style="text-align:left;">${fmt(d.tot_assets)} ج</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-card panel">
                <h3><span>اللي عليك وحقك الصافي — حتى ${esc(d.as_of)}</span><span class="badge b-blue">${fmt(d.tot_claims)} ج</span></h3>
                <div class="table-wrap">
                    <table class="acc-stmt-tbl">
                        <tbody>
                            <tr class="is-sec"><td colspan="2">الفلوس اللي عليك (الالتزامات والديون)</td></tr>
                            ${(d.current_liab || []).map(a => `<tr class="is-drill" onclick="openAccDrilldown(${a.account_id}, '${esc(a.name)}', true)"><td><b>${esc(a.name)}</b></td><td style="text-align:left;"><b class="acc-click-num ${a.amount>0?'neg':''}">${fmt(a.amount)} ج</b></td></tr>`).join('')}
                            <tr class="is-total"><td>إجمالي اللي عليك</td><td style="text-align:left;">${fmt(d.tot_cur_liab)} ج</td></tr>
                            <tr class="is-sec"><td colspan="2">صافي حقك في المحل (حقوق الملكية)</td></tr>
                            <tr><td>رأس المال الأساسي والتمويل</td><td style="text-align:left;"><b>${fmt(eq.capital_base)} ج</b></td></tr>
                            <tr><td>أرباح مرحّلة من سنين سابقة</td><td style="text-align:left;"><b>${fmt(eq.retained)} ج</b></td></tr>
                            <tr><td>صافي ربح السنة دي حتى الآن</td><td style="text-align:left;"><b class="${eq.current_net>=0?'pos':'neg'}">${eq.current_net>=0?'+':''}${fmt(eq.current_net)} ج</b></td></tr>
                            ${eq.drawings > 0 ? `<tr><td>(−) مسحوبات شخصية للمالك</td><td style="text-align:left;" class="neg">− ${fmt(eq.drawings)} ج</td></tr>` : ''}
                            ${Math.abs(eq.pos_clearing) >= 0.01 ? `<tr><td>تسويات مبيعات الكارت (POS)</td><td style="text-align:left;">${fmt(eq.pos_clearing)} ج</td></tr>` : ''}
                            <tr class="is-total"><td>إجمالي صافي حقك في المحل</td><td style="text-align:left;">${fmt(eq.total_equity)} ج</td></tr>
                            <tr class="is-grand"><td>إجمالي اللي عليك + حقك (${d.is_balanced?'متطابق 100% ✓':'فيه فرق!'})</td><td style="text-align:left;">${fmt(d.tot_claims)} ج</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="table-card panel">
            <h3><span>الإيرادات والمصروفات كل شهر (${d.year})</span><small>المصاريف واخدة <b>${d.yr_exp_to_rev}%</b> من الإيرادات</small></h3>
            <div class="legend"><span><i style="background:var(--accent)"></i> الإيرادات</span><span><i style="background:var(--red)"></i> المصروفات</span></div>
            <div class="chart" style="margin-bottom:12px;">${m12Bars}</div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>الشهر</th>${(d.monthly_12||[]).map(m=>`<th>${esc(m.label)}</th>`).join('')}<th>الإجمالي</th></tr></thead>
                    <tbody>
                        <tr><td><b>الإيرادات</b></td>${(d.monthly_12||[]).map(m=>`<td class="pos">${fmt(m.rev)}</td>`).join('')}<td><b class="pos">${fmt(d.yr_total_rev)}</b></td></tr>
                        <tr><td><b>المصروفات</b></td>${(d.monthly_12||[]).map(m=>`<td class="neg">${fmt(m.exp)}</td>`).join('')}<td><b class="neg">${fmt(d.yr_total_exp)}</b></td></tr>
                        <tr><td><b>الصافي</b></td>${(d.monthly_12||[]).map(m=>`<td><b class="${m.net>=0?'pos':'neg'}">${fmt(m.net)}</b></td>`).join('')}<td><b>${fmt(r2(d.yr_total_rev-d.yr_total_exp))}</b></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="acc-grid-2">
            <div class="table-card panel">
                <h3><span>أكتر الخدمات اللي بتكسبك (${d.year})</span><small>بدون التحويلات الداخلية</small></h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>الخدمة / الأداة</th><th>عمليات</th><th>حجم التعامل</th><th>الربح</th><th>نسبة الربح %</th></tr></thead>
                        <tbody>${(d.sectors || []).map(s => `<tr>
                            <td><b>${esc(s.name)}</b></td><td>${s.cnt}</td><td>${fmt(s.volume)} ج</td>
                            <td class="pos"><b>${fmt(s.profit)} ج</b></td><td><span class="badge b-teal">${s.margin}%</span></td>
                        </tr>`).join('') || '<tr><td colspan="5" style="text-align:center;color:var(--muted);padding:14px;">لا توجد عمليات مسجلة لهذه السنة</td></tr>'}</tbody>
                    </table>
                </div>
            </div>
            <div class="table-card panel">
                <h3><span>أكتر 10 مصاريف بتسحب فلوس (${d.year})</span><small>${d.yr_exp_to_rev}% من الإيرادات</small></h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>#</th><th>البند</th><th>الإجمالي</th></tr></thead>
                        <tbody>${(d.top_10_expenses || []).map((e, idx) => `<tr class="is-drill" onclick="openAccDrilldown(${e.id}, '${esc(e.name)}', false)">
                            <td>${idx+1}</td><td><b class="acc-click-num">${esc(e.name)}</b></td><td class="neg"><b>${fmt(e.total)} ج</b></td>
                        </tr>`).join('') || '<tr><td colspan="3" style="text-align:center;color:var(--muted);padding:14px;">لا توجد مصروفات مسجلة لهذه السنة</td></tr>'}</tbody>
                    </table>
                </div>
            </div>
        </div>`;
}

function renderBudgetAndForecast(d) {
    const box = document.getElementById('ledgerContent');
    const mNames = ['ينا','فبر','مار','أبر','ماي','يون','يول','أغس','سبت','أكت','نوف','ديس'];
    const alertsHtml = (d.alerts || []).length
        ? `<div class="audit-box" style="background:var(--red-bg);border-color:#e5b8b2;color:var(--red);"><b>⚠ تنبيه تجاوز سقف الموازنة (${d.alerts.length} بند):</b><ul>${d.alerts.map(a => `<li><b>${esc(a.name)}</b>: المستهدف ${fmt(a.planned)} ج · الفعلي ${fmt(a.actual)} ج (تجاوز بـ <b>+${fmt(a.over)} ج</b>)</li>`).join('')}</ul></div>`
        : '';

    const fcList = d.forecast || [];
    const deficitCount = fcList.filter(f => f.status === 'deficit').length;
    const tightCount   = fcList.filter(f => f.status === 'tight').length;
    const fcWarn = deficitCount > 0
        ? `<div class="audit-box" style="background:var(--red-bg);border-color:#e5b8b2;color:var(--red);"><b>⚠ تحذير عجز سيولة متوقع:</b> يوجد ${deficitCount} شهر في الـ 12 شهراً القادمة قد ينخفض فيه الكاش عن الصفر بناءً على أدائك الفعلي.</div>`
        : (tightCount > 0 ? `<div class="audit-box"><b>تنبيه سيولة:</b> يوجد ${tightCount} شهر متوقع فيها انخفاض حاد في هامش السيولة.</div>` : '');

    const revItems = (d.items || []).filter(i => i.type === 'revenue');
    const expItems = (d.items || []).filter(i => i.type === 'expense');

    const renderGroupRows = (list, label, isExp) => `
        <tr class="is-sec"><td colspan="17">${label}</td></tr>
        ${list.map(it => {
            const pctCls = it.var_pct === null ? 'b-gray' : (isExp ? (it.over_budget ? 'b-red' : 'b-green') : (it.variance >= 0 ? 'b-green' : 'b-rep'));
            return `<tr>
                <td style="white-space:nowrap;"><b>${esc(it.name)}</b>${it.over_budget?' <span class="badge b-red">تجاوز!</span>':''}</td>
                ${mNames.map((_, idx) => {
                    const m = idx + 1;
                    const cell = it.months[m] || { planned: 0, actual: 0 };
                    return `<td style="padding:5px 4px;">
                        <input type="number" step="1" min="0" class="acc-bgt-inp" data-acc="${it.account_id}" data-m="${m}" value="${cell.planned || 0}">
                        <div style="font-size:0.65rem;color:${cell.actual>0?(isExp&&cell.planned>0&&cell.actual>cell.planned?'var(--red)':'var(--muted)'):'var(--subtle)'};">ف: ${fmt(cell.actual)}</div>
                    </td>`;
                }).join('')}
                <td><b>${fmt(it.tot_planned)}</b></td>
                <td><b>${fmt(it.tot_actual)}</b></td>
                <td><span class="badge ${pctCls}">${it.variance>=0?'+':''}${fmt(it.variance)}${it.var_pct!==null?` (${it.var_pct}%)`:''}</span></td>
            </tr>`;
        }).join('')}`;

    box.innerHTML = `
        <div class="acc-kpis">
            <div class="acc-kpi is-blue"><small>إجمالي مستهدف الإيرادات (${d.year})</small><strong>${fmt(d.tot_plan_rev)} ج</strong><span class="sub">الفعلي المحقق: ${fmt(d.tot_act_rev)} ج</span></div>
            <div class="acc-kpi is-red"><small>سقف المصروفات المخططة (${d.year})</small><strong>${fmt(d.tot_plan_exp)} ج</strong><span class="sub">الفعلي المصروف: ${fmt(d.tot_act_exp)} ج</span></div>
            <div class="acc-kpi is-green"><small>صافي الربح المستهدف</small><strong>${fmt(r2(d.tot_plan_rev - d.tot_plan_exp))} ج</strong><span class="sub">صافي الربح الفعلي: ${fmt(r2(d.tot_act_rev - d.tot_act_exp))} ج</span></div>
            <div class="acc-kpi"><small>السيولة النقدية الحالية (نقطة التوقع)</small><strong>${fmt(d.cur_cash)} ج</strong><span class="sub">متوقع بعد 12 شهر (بالفعلي): ${fmt(fcList.slice(-1)[0]?.end_cash ?? d.cur_cash)} ج</span></div>
        </div>
        ${alertsHtml}
        <div class="table-card panel">
            <h3>
                <span>الموازنة التقديرية والمخطط مقابل الفعلي (${d.year}) — 12 شهر</span>
                <div style="display:flex;gap:7px;flex-wrap:wrap;" class="no-print">
                    <button type="button" class="act-btn is-rep" onclick="autoFillBudget(${d.year})">⚡ توليد تلقائي من الشهور السابقة</button>
                    <button type="button" class="submit-btn is-sm" onclick="saveBudgetGrid(${d.year})">✓ حفظ الموازنة</button>
                </div>
            </h3>
            <div class="table-wrap">
                <table class="acc-stmt-tbl" style="font-size:0.75rem;">
                    <thead><tr><th>البند</th>${mNames.map(mn=>`<th>${mn}</th>`).join('')}<th>المستهدف</th><th>الفعلي</th><th>الانحراف</th></tr></thead>
                    <tbody>
                        ${renderGroupRows(revItems, 'بنود الإيرادات المستهدفة', false)}
                        ${renderGroupRows(expItems, 'بنود المصروفات (السقف المخطط)', true)}
                    </tbody>
                </table>
            </div>
        </div>

        ${fcWarn}
        <div class="table-card panel">
            <h3>
                <span>توقع السيولة للـ 12 شهر القادمة (حسب الأداء الفعلي)</span>
                <span class="badge b-teal">توقع واقعي</span>
            </h3>
            <div style="font-size:0.77rem;color:var(--muted);margin-bottom:10px;padding:7px 11px;background:var(--soft);border-radius:9px;">
                محسوب بناءً على <b>متوسط أدائك الفعلي لآخر 90 يوم فقط</b> (إيراد شهري ${fmt(d.hist_monthly_rev ?? 0)} ج · مصروف شهري ${fmt(d.hist_monthly_exp ?? 0)} ج) + الأرصدة الآجلة والديون المفتوحة حالياً.
            </div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>الشهر</th><th>متحصلات متوقعة</th><th>التزامات ومصروفات متوقعة</th><th>صافي الشهر</th><th>الرصيد النقدي المتوقع</th><th>الحالة</th></tr></thead>
                    <tbody>${fcList.map(f => `<tr>
                        <td><b>${esc(f.label)}</b></td>
                        <td class="pos">+${fmt(f.inflow)} ج</td>
                        <td class="neg">−${fmt(f.outflow)} ج</td>
                        <td><b class="${f.net>=0?'pos':'neg'}">${f.net>=0?'+':''}${fmt(f.net)} ج</b></td>
                        <td><b>${fmt(f.end_cash)} ج</b></td>
                        <td><span class="badge ${f.status==='deficit'?'b-red':(f.status==='tight'?'b-rep':'b-green')}">${f.status==='deficit'?'عجز سيولة!':(f.status==='tight'?'حرج':'آمن ✓')}</span></td>
                    </tr>`).join('')}</tbody>
                </table>
            </div>
        </div>`;
}

async function autoFillBudget(year) {
    if (!confirm(`سيتم حساب متوسط الشهور السابقة واقتراح موازنة تلقائية لعام ${year}. متابعة؟`)) return;
    try {
        const r = await api('budget_autofill', { method: 'POST', body: { year } });
        notifyDone(`✓ تم توليد الموازنة التقديرية لـ ${r.accounts_filled} بند`);
        loadLedger();
    } catch (ex) { toast(ex.message, true); }
}

async function saveBudgetGrid(year) {
    const entries = [...document.querySelectorAll('.acc-bgt-inp')].map(el => ({
        account_id: Number(el.dataset.acc),
        month: Number(el.dataset.m),
        amount: parseFloat(el.value) || 0,
    }));
    try {
        await api('budget_save', { method: 'POST', body: { year, entries } });
        notifyDone('✓ تم حفظ الموازنة التقديرية وتحديث المقارنة');
        loadLedger();
    } catch (ex) { toast(ex.message, true); }
}

const normalizeAr = s => String(s || '').replace(/[أإآٱ]/g,'ا').replace(/ى/g,'ي').replace(/ة/g,'ه').replace(/[ً-ْـ]/g,'').trim().toLowerCase();

function renderTreeAndPeriods(d) {
    const box = document.getElementById('ledgerContent');
    const tree = d.tree || [];
    const l1 = tree.filter(a => a.parent_id === null);
    const byParent = {};
    tree.forEach(a => {
        if (a.parent_id !== null) {
            (byParent[a.parent_id] ||= []).push(a);
        }
    });
    const expGroups = tree.filter(a => a.type === 'expense' && a.is_group === 1 && a.parent_id !== null);
    const leafAccounts = tree.filter(a => a.is_group === 0);

    const periodsHtml = (d.months || []).map(m => {
        const isClosed = m.status === 'closed';
        return `<div class="acc-period-card ${isClosed ? 'is-closed' : ''}">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <b style="font-size:0.86rem;">${esc(m.label)}</b>
                <span class="badge ${isClosed ? 'b-rep' : 'b-green'}">${isClosed ? '🔒 مقفول' : 'مفتوح'}</span>
            </div>
            <div style="font-size:0.73rem;color:var(--muted);">
                ${m.ops} عملية · ربح <b>${fmt(m.net)} ج</b>
                ${m.notes ? `<br><small>${esc(m.notes)}</small>` : ''}
            </div>
            <div style="display:flex;flex-direction:column;gap:5px;">
                <button type="button" class="act-btn" style="width:100%;background:var(--teal-bg);color:var(--accent-dark);border-color:transparent;" onclick="reviewPeriodMonth('${esc(m.ym)}','pnl')">مراجعة الشهر قبل القفل</button>
                ${isClosed
                    ? `<button type="button" class="act-btn is-rep" style="width:100%;" onclick="openReopenPeriodModal('${esc(m.ym)}','${esc(m.label)}')">إعادة فتح (صلاحية المالك)</button>`
                    : `<button type="button" class="act-btn" style="width:100%;" onclick="closePeriodMonth('${esc(m.ym)}','${esc(m.label)}')">قفل الشهر بعد المراجعة</button>`}
            </div>
        </div>`;
    }).join('');

    const qNorm = normalizeAr(accTreeFilter);
    const rootHints = {
        '1000': 'كل اللي في إيدك أو ليك برّه (كاش الخزينة، المكن والمحافظ، المستحقات)',
        '2000': 'الفلوس اللي عليك برّه (آجل المندوبين والموردين)',
        '3000': 'رأس المال اللي بدأ بيه المحل والمسحوبات الشخصية',
        '4000': 'كل الأرباح والعمولات اللي دخلت المحل',
        '5000': 'كل مصاريف تشغيل المحل (إيجار، كهرباء، مرتبات...)',
    };
    const collectLeaves = (nodeId) => {
        const kids = byParent[nodeId] || [];
        let out = [];
        for (const k of kids) {
            if (k.is_group === 1) {
                out = out.concat(collectLeaves(k.id));
            } else {
                out.push(k);
            }
        }
        return out;
    };
    const calcSubtreeBalance = (nodeId) => {
        const self = tree.find(x => x.id === nodeId);
        const kids = byParent[nodeId] || [];
        if (!self) return 0;
        if (self.is_group !== 1 && kids.length === 0) return Number(self.balance || 0);
        return r2(kids.reduce((s, ch) => {
            const val = calcSubtreeBalance(ch.id);
            const sign = (ch.normal_side && self.normal_side && ch.normal_side !== self.normal_side) ? -1 : 1;
            return s + sign * val;
        }, Number(self.is_group === 0 ? (self.balance || 0) : 0)));
    };
    const renderLeafRow = (a) => `
        <div class="acc-tree-l3">
            <span>
                <b>${esc(a.name)}</b>
                ${a.phone_or_meta ? `<small style="color:var(--muted);"> (${esc(a.phone_or_meta)})</small>` : ''}
            </span>
            <span style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <b>${fmt(a.balance)} ج</b>
                <button type="button" class="act-btn" onclick="loadLedger(${a.id})">كشف الحساب</button>
            </span>
        </div>`;

    const treeCardsHtml = l1.map(root => {
        const rootMatches = qNorm && normalizeAr(root.name + ' ' + root.code).includes(qNorm);
        const allLeaves = collectLeaves(root.id);
        const visibleLeaves = (!qNorm || rootMatches)
            ? allLeaves
            : allLeaves.filter(a => normalizeAr(a.name + ' ' + a.code + ' ' + (a.phone_or_meta || '')).includes(qNorm));
        if (qNorm && !rootMatches && visibleLeaves.length === 0) return '';
        const rootTotal = calcSubtreeBalance(root.id);
        const hint = rootHints[String(root.code)] || '';
        return `
            <div class="acc-tree-l1">
                <div class="acc-tree-l1-h">
                    <div>
                        <span>${esc(root.name)}</span>
                        ${hint ? `<span class="acc-tree-l1-sub">${esc(hint)}</span>` : ''}
                    </div>
                    <span class="badge b-teal" style="font-size:0.82rem;">الإجمالي: ${fmt(rootTotal)} ج</span>
                </div>
                ${visibleLeaves.length ? visibleLeaves.map(renderLeafRow).join('') : '<div class="acc-tree-l3" style="color:var(--muted);">لا توجد بنود فرعية</div>'}
                <div class="acc-tree-l1-f">
                    <span>إجمالي ${esc(root.name)}</span>
                    <span>${fmt(rootTotal)} ج</span>
                </div>
            </div>`;
    }).join('');

    box.innerHTML = `
        <div class="table-card panel">
            <h3>
                <span>شاشة قفل الفترات المحاسبية (${d.year})</span>
                <button type="button" class="submit-btn is-sm no-print" onclick="openAdjustingEntryModal()">+ قيد تسوية (في الشهر المفتوح)</button>
            </h3>
            <div style="font-size:0.76rem;color:var(--muted);margin-bottom:10px;">أول ما الشهر يتقفل، السيستم بيمنع إضافة أو تعديل أو إلغاء أي قيد تاريخه جوه الشهر ده. أي تصحيح بعد القفل بيتسجل كقيد تسوية في الشهر المفتوح الحالي.</div>
            <div class="acc-period-grid">${periodsHtml}</div>
            ${(d.audit || []).length ? `
                <details style="margin-top:6px;">
                    <summary style="cursor:pointer;font-size:0.79rem;font-weight:800;color:var(--accent-dark);">سجل تدقيق الفترات (${d.audit.length} حركة قفل / إعادة فتح)</summary>
                    <div class="table-wrap" style="margin-top:8px;">
                        <table><thead><tr><th>الشهر</th><th>الإجراء</th><th>السبب</th><th>المستخدم</th><th>الوقت</th></tr></thead>
                        <tbody>${d.audit.map(au => `<tr>
                            <td><b>${esc(au.ym)}</b></td>
                            <td><span class="badge ${au.action==='close'?'b-teal':'b-rep'}">${au.action==='close'?'قفل شهر':'إعادة فتح'}</span></td>
                            <td>${esc(au.reason||'—')}</td>
                            <td>${esc(au.user_name||'—')}</td>
                            <td style="font-size:0.73rem;color:var(--muted);">${esc(fmtDt(au.created_at))}</td>
                        </tr>`).join('')}</tbody></table>
                    </div>
                </details>` : ''}
        </div>

        <div class="table-card panel">
            <h3>
                <span>حسابات المحل وأرصدتها (الحساب الرئيسي ← البنود الفرعية)</span>
                <input type="text" class="small-input no-print" style="width:220px;" placeholder="بحث باسم الحساب..." value="${esc(accTreeFilter)}" oninput="accTreeFilter=this.value;renderTreeAndPeriods(lastAccPayload)">
            </h3>
            <div style="font-size:0.78rem;color:var(--muted);margin-bottom:12px;">كل حساب رئيسي تحته البنود الخاصة بيه، وفي آخر كل قسم بيظهر الإجمالي بتاعه.</div>
            ${treeCardsHtml ? `<div class="acc-tree-grid">${treeCardsHtml}</div>` : '<div class="empty">لا توجد حسابات مطابقة للبحث</div>'}
        </div>`;
    window._accLeafAccounts = leafAccounts;
}

async function closePeriodMonth(ym, label) {
    if (!confirm(`تأكيد قفل شهر «${label}» (${ym})؟\nسيتم منع أي إضافة أو تعديل أو إلغاء تاريخه داخل هذا الشهر.`)) return;
    try {
        await api('period_toggle', { method: 'POST', body: { ym, action_type: 'close' } });
        notifyDone(`✓ تم قفل شهر ${label}`);
        loadLedger();
    } catch (ex) { toast(ex.message, true); }
}

function openReopenPeriodModal(ym, label) {
    document.getElementById('aamTitle').textContent = `إعادة فتح شهر ${label} (${ym})`;
    document.getElementById('aamBody').innerHTML = `
        <form onsubmit="submitReopenPeriod(event, '${esc(ym)}')">
            <div style="background:var(--rep-bg);color:var(--rep);padding:9px 12px;border-radius:9px;font-size:0.78rem;font-weight:700;margin-bottom:10px;">
                تنبيه: إعادة فتح شهر مقفول يتم تسجيله باسمك ووقتك والسبب في سجل التدقيق (Audit Log).
            </div>
            <div class="fg" style="margin-bottom:12px;">
                <label>سبب إعادة الفتح (إجباري) *</label>
                <input type="text" id="aamReason" class="small-input" placeholder="مثال: تصحيح قيد مصروف يوم 15" required minlength="3">
            </div>
            <div style="display:flex;justify-content:flex-end;gap:7px;">
                <button type="button" class="nav-right-btn" onclick="closeModal('accActionModal')">إلغاء</button>
                <button type="submit" class="submit-btn is-sm">تأكيد إعادة الفتح</button>
            </div>
        </form>`;
    document.getElementById('accActionModal').classList.add('open');
}

async function submitReopenPeriod(e, ym) {
    e.preventDefault();
    const reason = document.getElementById('aamReason')?.value.trim() || '';
    try {
        await api('period_toggle', { method: 'POST', body: { ym, action_type: 'reopen', reason } });
        closeModal('accActionModal');
        notifyDone('✓ تم إعادة فتح الشهر وتسجيل السبب في سجل التدقيق');
        loadLedger();
    } catch (ex) { toast(ex.message, true); }
}

function openAdjustingEntryModal() {
    const accs = window._accLeafAccounts || APP.accounts || [];
    const opts = accs.map(a => `<option value="${a.id}">${esc(a.code)} — ${esc(a.name)}</option>`).join('');
    document.getElementById('aamTitle').textContent = 'تسجيل قيد تسوية (Adjusting Entry)';
    document.getElementById('aamBody').innerHTML = `
        <form onsubmit="submitAdjustingEntry(event)">
            <div style="background:var(--soft);padding:8px 11px;border-radius:9px;font-size:0.76rem;color:var(--muted);margin-bottom:10px;">
                يُستخدم لتسجيل تصحيح أو إهلاك أو تسوية جردية داخل شهر مفتوح دون تعديل الشهور المقفولة.
            </div>
            <div class="form-grid cols-2" style="margin-bottom:9px;">
                <div class="fg"><label>التاريخ (في شهر مفتوح) *</label><input type="date" id="adjDate" class="small-input" value="${esc(APP.summary?.today || new Date().toISOString().slice(0,10))}" required></div>
                <div class="fg"><label>المبلغ (ج) *</label><input type="number" step="0.01" min="0.01" id="adjAmt" class="small-input" required></div>
            </div>
            <div class="fg" style="margin-bottom:9px;"><label>الحساب المدين (من حـ/) *</label><select id="adjDr" class="select-input" required>${opts}</select></div>
            <div class="fg" style="margin-bottom:9px;"><label>الحساب الدائن (إلى حـ/) *</label><select id="adjCr" class="select-input" required>${opts}</select></div>
            <div class="fg" style="margin-bottom:9px;"><label>بيان التسوية *</label><input type="text" id="adjDesc" class="small-input" placeholder="مثال: تسوية إهلاك أو تصحيح رصيد" required></div>
            <div class="fg" style="margin-bottom:12px;"><label>ملاحظات إضافية</label><input type="text" id="adjNote" class="small-input" placeholder="اختياري"></div>
            <div style="display:flex;justify-content:flex-end;gap:7px;">
                <button type="button" class="nav-right-btn" onclick="closeModal('accActionModal')">إلغاء</button>
                <button type="submit" class="submit-btn is-sm">✓ ترحيل قيد التسوية</button>
            </div>
        </form>`;
    document.getElementById('accActionModal').classList.add('open');
}

async function submitAdjustingEntry(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            const r = await api('adjusting_entry', { method: 'POST', body: {
                request_key,
                entry_date: document.getElementById('adjDate').value,
                debit_account_id: Number(document.getElementById('adjDr').value),
                credit_account_id: Number(document.getElementById('adjCr').value),
                amount: parseFloat(document.getElementById('adjAmt').value) || 0,
                description: document.getElementById('adjDesc').value.trim(),
                notes: document.getElementById('adjNote').value.trim(),
            }});
            closeModal('accActionModal');
            await refreshBootstrap();
            notifyDone(`✓ تم ترحيل قيد التسوية (${r.result.entry_no})`);
            loadLedger();
        } catch (ex) { toast(ex.message, true); }
    });
}

async function reassignExpenseGroup(accId, parentId) {
    try {
        await api('expense_reassign_group', { method: 'POST', body: { account_id: accId, parent_id: Number(parentId) } });
        notifyDone('✓ تم تحديث الفئة الرئيسية للمصروف');
        loadLedger();
    } catch (ex) { toast(ex.message, true); }
}

function exportAccountingExcel() {
    const d = lastAccPayload;
    if (!d) { toast('افتح القائمة المطلوب تصديرها أولاً', true); return; }
    const rows = [];
    const safe = v => `"${String(v ?? '').replace(/"/g, '""')}"`;

    if (d.view === 'pnl') {
        rows.push(['قائمة الأرباح والخسائر', d.period_title, `${d.from} -> ${d.to}`]);
        rows.push(['البند', 'الكود', 'العمليات', 'الفترة الحالية', 'الفترة السابقة']);
        (d.revenues || []).forEach(r => rows.push([r.name, r.code, r.cnt, r.amount, r.prev]));
        rows.push(['مجمل الربح', '', '', d.gross_profit, d.prev_gross]);
        [...(d.op_expenses || []), ...(d.non_op_items || [])].forEach(g => {
            rows.push([g.name, g.code, '', g.total, g.prev_total]);
            (g.items || []).forEach(i => rows.push(['  ' + i.name, i.code, i.cnt, i.amount, i.prev]));
        });
        rows.push(['صافي الربح الدفتري', '', '', d.net_profit, d.prev_net]);
    } else if (d.view === 'cashflow') {
        rows.push(['قائمة التدفقات النقدية', d.period_title, `${d.from} -> ${d.to}`]);
        rows.push(['النشاط / البند', 'الداخل', 'الخارج', 'صافي الأثر']);
        [...(d.operating?.rows||[]), ...(d.investing?.rows||[]), ...(d.financing?.rows||[])].forEach(r => rows.push([r.label, r.in, r.out, r.net]));
        rows.push(['رصيد أول الفترة', '', '', d.opening_cash]);
        rows.push(['صافي التغير النقدي', '', '', d.net_change]);
        rows.push(['رصيد آخر الفترة', '', '', d.ending_cash]);
    } else if (d.view === 'balancesheet') {
        rows.push(['المركز المالي والمؤشرات', `حتى ${d.as_of}`]);
        rows.push(['البند', 'القيمة']);
        (d.current_assets || []).forEach(a => rows.push([a.name, a.amount]));
        rows.push(['إجمالي الأصول المتداولة', d.tot_cur_assets]);
        (d.fixed_assets || []).forEach(a => rows.push([a.name, a.amount]));
        rows.push(['إجمالي الأصول', d.tot_assets]);
        (d.current_liab || []).forEach(a => rows.push([a.name, a.amount]));
        rows.push(['رأس المال الأساسي', d.equity?.capital_base]);
        rows.push(['أرباح محتجزة', d.equity?.retained]);
        rows.push(['صافي ربح السنة', d.equity?.current_net]);
        rows.push(['إجمالي الالتزامات وحقوق الملكية', d.tot_claims]);
    } else if (d.view === 'budget') {
        rows.push(['الموازنة التقديرية وتوقع السيولة', d.year]);
        rows.push(['البند', 'النوع', 'المستهدف', 'الفعلي', 'الانحراف']);
        (d.items || []).forEach(i => rows.push([i.name, i.type === 'revenue' ? 'إيراد' : 'مصروف', i.tot_planned, i.tot_actual, i.variance]));
        rows.push([]);
        rows.push(['توقع السيولة 12 شهر', 'متحصلات', 'مصروفات', 'الصافي', 'الرصيد المتوقع']);
        (d.forecast || []).forEach(f => rows.push([f.label, f.inflow, f.outflow, f.net, f.end_cash]));
    } else {
        window.location.href = './api.php?action=export_csv';
        return;
    }

    const csv = '\uFEFF' + rows.map(r => r.map(safe).join(',')).join('\r\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `accounting_${d.view}_${new Date().toISOString().slice(0,10)}.csv`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
}

function printAccountingStatement() {
    const d = lastAccPayload;
    if (!d || ['entries','statement','periods'].includes(ledgerSub)) {
        window.print();
        return;
    }
    const nowStr = new Date().toLocaleString('ar-EG', { dateStyle: 'medium', timeStyle: 'short' });
    const hdr = (title, sub) => `
        <div class="stmt-head">
            <div>
                <div class="stmt-shop">${esc(APP.shop_name || 'دفتر المحل')}</div>
                <div class="stmt-sub">${esc(APP.shop_subtitle || 'خدمات الدفع الإلكتروني')}</div>
                <div class="stmt-sub">تاريخ الطباعة: ${esc(nowStr)} · طبع بواسطة: ${esc(APP.user?.display_name || 'المالك')}</div>
            </div>
            <div class="stmt-badge"><strong>${esc(title)}</strong><small>${esc(sub)}</small></div>
        </div>`;
    const sign = `<div class="stmt-sign"><div><b>إعداد ومراجعة</b><span>........................................</span></div><div><b>اعتماد الإدارة / المالك</b><span>........................................</span></div></div>`;

    if (d.view === 'pnl') {
        const expRows = [...(d.op_expenses||[]), ...(d.non_op_items||[])].map(g =>
            `<tr style="background:#f2f8f7;"><td><b>${esc(g.code)} · ${esc(g.name)}</b></td><td><b>${fmt(g.total)} ج</b></td></tr>`
            + (g.items||[]).map(i => `<tr><td style="padding-right:20px;">— ${esc(i.name)}</td><td>${fmt(i.amount)} ج</td></tr>`).join('')
        ).join('');
        printA4Html(hdr('قائمة الأرباح والخسائر (P&L)', `${d.period_title} (${d.from} ← ${d.to})`) + `
            <table class="stmt-tbl">
                <thead><tr><th>البند المحاسبي</th><th style="width:160px;">القيمة</th></tr></thead>
                <tbody>
                    ${(d.revenues||[]).map(r=>`<tr><td><b>${esc(r.name)}</b> (${r.cnt} عملية)</td><td>${fmt(r.amount)} ج</td></tr>`).join('')}
                    <tr style="background:#eef3f1;"><td><b>= مجمل الربح / الإيرادات</b></td><td><b>${fmt(d.gross_profit)} ج</b></td></tr>
                    ${expRows}
                    <tr style="background:#eef3f1;"><td><b>= ربح التشغيل (${d.op_margin}%)</b></td><td><b>${fmt(d.op_profit)} ج</b></td></tr>
                </tbody>
                <tfoot><tr><td>صافي الربح الدفتري (${d.net_margin}%)</td><td>${fmt(d.net_profit)} ج</td></tr></tfoot>
            </table>` + sign);
    } else if (d.view === 'cashflow') {
        const rList = [...(d.operating?.rows||[]), ...(d.investing?.rows||[]), ...(d.financing?.rows||[])]
            .map(r => `<tr><td>${esc(r.label)}</td><td>${fmt(r.in)}</td><td>${fmt(r.out)}</td><td><b>${fmt(r.net)} ج</b></td></tr>`).join('');
        printA4Html(hdr('قائمة التدفقات النقدية', `${d.period_title} (${d.from} ← ${d.to})`) + `
            <table class="stmt-tbl">
                <thead><tr><th>البند</th><th>داخل</th><th>خارج</th><th>الصافي</th></tr></thead>
                <tbody>${rList}</tbody>
                <tfoot>
                    <tr><td colspan="3">أول الفترة (${fmt(d.opening_cash)} ج) + صافي التغير (${fmt(d.net_change)} ج) = رصيد آخر الفترة</td><td>${fmt(d.ending_cash)} ج</td></tr>
                </tfoot>
            </table>` + sign);
    } else if (d.view === 'balancesheet') {
        printA4Html(hdr('المركز المالي والمؤشرات (Balance Sheet)', `حتى تاريخ ${d.as_of}`) + `
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <table class="stmt-tbl"><thead><tr><th>الأصول</th><th>القيمة</th></tr></thead>
                    <tbody>${(d.current_assets||[]).map(a=>`<tr><td>${esc(a.name)}</td><td>${fmt(a.amount)} ج</td></tr>`).join('')}
                    ${(d.fixed_assets||[]).map(a=>`<tr><td>${esc(a.name)}</td><td>${fmt(a.amount)} ج</td></tr>`).join('')}</tbody>
                    <tfoot><tr><td>إجمالي الأصول</td><td>${fmt(d.tot_assets)} ج</td></tr></tfoot>
                </table>
                <table class="stmt-tbl"><thead><tr><th>الالتزامات وحقوق الملكية</th><th>القيمة</th></tr></thead>
                    <tbody>${(d.current_liab||[]).map(a=>`<tr><td>${esc(a.name)}</td><td>${fmt(a.amount)} ج</td></tr>`).join('')}
                    <tr><td>رأس المال الأساسي</td><td>${fmt(d.equity?.capital_base)} ج</td></tr>
                    <tr><td>أرباح محتجزة</td><td>${fmt(d.equity?.retained)} ج</td></tr>
                    <tr><td>صافي ربح السنة</td><td>${fmt(d.equity?.current_net)} ج</td></tr>
                    ${(d.equity?.drawings||0)>0?`<tr><td>− مسحوبات</td><td>− ${fmt(d.equity.drawings)} ج</td></tr>`:''}</tbody>
                    <tfoot><tr><td>إجمالي الالتزامات وحقوق الملكية (${d.is_balanced?'متزن ✓':'فجوة'})</td><td>${fmt(d.tot_claims)} ج</td></tr></tfoot>
                </table>
            </div>` + sign);
    } else if (d.view === 'budget') {
        printA4Html(hdr(`الموازنة التقديرية وتوقع السيولة (${d.year})`, 'المخطط مقابل الفعلي') + `
            <table class="stmt-tbl">
                <thead><tr><th>البند</th><th>المستهدف</th><th>الفعلي</th><th>الانحراف</th></tr></thead>
                <tbody>${(d.items||[]).map(i=>`<tr><td>${esc(i.name)}</td><td>${fmt(i.tot_planned)} ج</td><td>${fmt(i.tot_actual)} ج</td><td>${fmt(i.variance)} ج</td></tr>`).join('')}</tbody>
            </table>` + sign);
    }
}

async function loadLedger(stmtAccId = null) {
    if (stmtAccId) lastStmtAccId = stmtAccId;
    const sub = lastStmtAccId ? 'statement' : ledgerSub;

    const isRange  = ['pnl', 'cashflow', 'entries', 'statement'].includes(sub);
    const isAsOf   = sub === 'balancesheet';
    const isYear   = ['budget', 'periods'].includes(sub);

    const rc = document.getElementById('ledRangeControls');
    const ac = document.getElementById('ledAsOfControls');
    const yc = document.getElementById('ledYearControls');
    if (rc) rc.style.display = isRange ? 'flex' : 'none';
    if (ac) ac.style.display = isAsOf  ? 'flex' : 'none';
    if (yc) yc.style.display = isYear  ? 'flex' : 'none';

    const accWrap = document.getElementById('accModeWrap');
    if (accWrap) accWrap.style.display = (sub === 'entries' || sub === 'statement') ? 'inline-flex' : 'none';
    const catSel = document.getElementById('ledFilterCat');
    if (catSel) catSel.style.display = (sub === 'entries') ? 'inline-block' : 'none';
    const toolSel = document.getElementById('ledFilterTool');
    if (toolSel) toolSel.style.display = (sub === 'pnl') ? 'inline-block' : 'none';

    const bar = document.getElementById('ledgerIntegrityBar');
    const box = document.getElementById('ledgerContent');

    if (['pnl', 'cashflow', 'balancesheet', 'budget', 'periods'].includes(sub)) {
        const d = await api('accounting_statements', {
            params: {
                view: sub,
                period: ledPeriod,
                from: document.getElementById('ledFrom')?.value || '',
                to: document.getElementById('ledTo')?.value || '',
                tool: toolSel?.value || 'all',
                as_of: document.getElementById('ledAsOf')?.value || '',
                year: document.getElementById('ledYear')?.value || new Date().getFullYear(),
            }
        });
        lastAccPayload = d;
        const sum = APP.summary || {};
        bar.innerHTML = `
            <strong style="color:var(--accent-dark);">القوائم المحاسبية الموثّقة:</strong>
            <div class="eq-parts">
                <span class="eq-chip is-eq">صافي حقوق الملكية: ${fmt(sum.capital ?? 0)} ج</span>
                <span class="eq-chip is-plus">السيولة المتاحة: ${fmt(r2((sum.cash_liquidity||0) + (sum.digital_balances||0)))} ج</span>
                <span class="eq-chip ${sum.equation_balanced !== false ? 'is-plus' : 'is-minus'}">${sum.equation_balanced !== false ? '✓ القوائم متزنة 100%' : 'يرجى المراجعة'}</span>
            </div>`;

        if (sub === 'pnl') renderPnlStatement(d);
        else if (sub === 'cashflow') renderCashFlowStatement(d);
        else if (sub === 'balancesheet') renderBalanceSheetAndCfo(d);
        else if (sub === 'budget') renderBudgetAndForecast(d);
        else if (sub === 'periods') renderTreeAndPeriods(d);
        animateActiveView('ledger');
        return;
    }

    const accMode = Boolean(document.getElementById('chkAccMode')?.checked);
    const params = {
        sub,
        period: ledPeriod,
        from: document.getElementById('ledFrom')?.value || '',
        to: document.getElementById('ledTo')?.value || '',
        cat: catSel?.value || 'all',
        ...(lastStmtAccId ? { account_id: lastStmtAccId } : {})
    };
    const d = await api('journal_ledger', { params });
    if (d.integrity) {
        const ig = d.integrity;
        const okAll = ig.equation_balanced && ig.trial_balanced && ig.negative_accounts.length === 0;
        bar.innerHTML = `
            <strong style="color:var(--accent-dark);">توازن دفتر اليومية:</strong>
            <div class="eq-parts">
                <span class="eq-chip is-eq">رأس المال الفعلي: ${fmt(ig.capital_by_formula)} ج</span>
                <span class="eq-chip is-plus">صافي المكسب الكلي: ${fmt(ig.net_profit)} ج</span>
                <span class="eq-chip ${okAll?'is-plus':'is-minus'}">${okAll?'✓ ميزان المراجعة متزن 100%':'يرجى المراجعة'}</span>
            </div>`;
    } else {
        bar.innerHTML = '';
    }

    if (sub === 'entries') {
        box.innerHTML = (d.entries || []).map(en => `
            <div class="je-card ${en.status==='voided'?'is-voided':''}">
                <div class="je-head">
                    <div>
                        <b>${esc(en.entry_no)}</b> · <span style="color:var(--muted);">${esc(en.entry_date)} ${esc(en.entry_time)}</span> · <strong>${esc(en.description)}</strong>
                        ${en.user_name ? `<small style="color:var(--muted);"> (${esc(en.user_name)})</small>` : ''}
                        ${en.replaces_entry_no ? `<span class="badge b-gray">بديل ${esc(en.replaces_entry_no)}</span>` : ''}
                        ${editBadge(en)}
                    </div>
                    <div>
                        <span class="badge ${en.status==='posted'?'b-green':'b-red'}">${en.status==='posted'?'مُنفّذة':'ملغية'}</span>
                        ${en.status==='posted' && en.ref_type!=='reversal' && !Number(en.is_opening) ? `<button class="act-btn is-rep" onclick="openEditEntry(${en.id})">تعديل</button> <button class="del-btn" onclick="voidEntry(${en.id},'${esc(en.entry_no)}')">إلغاء</button>` : ''}
                    </div>
                </div>
                ${accMode
                    ? `<table><thead><tr><th>كود</th><th>الحساب</th><th style="width:130px;">مدين</th><th style="width:130px;">دائن</th><th>شرح السطر</th></tr></thead>
                       <tbody>${(en.lines||[]).map(l=>`<tr><td>${esc(l.code)}</td><td><b>${esc(l.short_name)}</b>${l.party_name?` (${esc(l.party_name)})`:''}</td><td class="pos">${Number(l.debit)>0?fmt(l.debit):'—'}</td><td style="color:var(--blue);">${Number(l.credit)>0?fmt(l.credit):'—'}</td><td style="color:var(--muted);font-size:0.74rem;">${esc(l.line_note||'—')}</td></tr>`).join('')}</tbody></table>`
                    : `<table><thead><tr><th>الحساب اللي اتأثر</th><th style="width:170px;">إيه اللي حصل؟</th><th>التفاصيل</th></tr></thead>
                       <tbody>${(en.lines||[]).map(linePlainHtml).join('')}</tbody></table>`
                }
            </div>`).join('') || '<div class="table-card panel empty">لا توجد حركات مطابقة للفترة أو القسم</div>';
    } else if (sub === 'statement') {
        const a = d.account;
        const isDrNorm = a.normal_side === 'debit';
        box.innerHTML = `<div class="table-card panel">
            <h3><span>حركات حساب: ${esc(a.name)} (الرصيد الآن: ${fmt(a.balance)} ج)</span><button class="nav-right-btn" onclick="lastStmtAccId=null;loadLedger()">← رجوع</button></h3>
            <div class="table-wrap"><table>
                <thead><tr><th>رقم الحركة</th><th>التاريخ</th><th>البيان</th><th>${accMode?'مدين':'زاد (+)'}</th><th>${accMode?'دائن':'نقص (−)'}</th><th>الرصيد بعد الحركة</th></tr></thead>
                <tbody>${(d.lines||[]).map(l => {
                    const dr = Number(l.debit), cr = Number(l.credit);
                    const c1 = accMode ? dr : (isDrNorm ? dr : cr);
                    const c2 = accMode ? cr : (isDrNorm ? cr : dr);
                    return `<tr>
                        <td><button class="act-btn" onclick="openEntryModal(${l.entry_id})">${esc(l.entry_no)}</button></td>
                        <td style="font-size:0.74rem;color:var(--muted);">${esc(l.entry_date)} · ${esc(l.entry_time)}</td>
                        <td>${esc(l.line_note||l.description)}${l.party_name?` <small>(${esc(l.party_name)})</small>`:''}</td>
                        <td class="pos">${c1>0?fmt(c1):'—'}</td>
                        <td class="${accMode?'':'neg'}" style="${accMode?'color:var(--blue);':''}">${c2>0?fmt(c2):'—'}</td>
                        <td><b>${fmt(l.running_balance)} ج</b></td>
                    </tr>`;
                }).join('') || '<tr><td colspan="6" style="text-align:center;padding:20px;color:var(--muted);">لا توجد حركات على هذا الحساب</td></tr>'}</tbody>
            </table></div></div>`;
    }
    animateActiveView('ledger');
}

// ═══════════ 8. SETTINGS & SYSTEM GUIDE (OWNER) ═══════════
let activeSetTab = 'accounts';
function setSettingsTab(tab) {
    activeSetTab = tab;
    document.querySelectorAll('#setTabBar .set-tab').forEach(b => b.classList.toggle('active', b.dataset.st === tab));
    document.querySelectorAll('#v-settings .set-pane').forEach(p => p.classList.toggle('active', p.id === 'sp-' + tab));
    staggerReveal(document.getElementById('sp-' + tab));
}
function toggleSetBox(id, force = null) {
    const el = document.getElementById(id);
    if (!el) return;
    const willOpen = force !== null ? Boolean(force) : !el.classList.contains('open');
    ['boxAddTool','boxAddAcc','boxAddSrv'].forEach(bid => { if (bid !== id) document.getElementById(bid)?.classList.remove('open'); });
    el.classList.toggle('open', willOpen);
    if (willOpen) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
async function goSettingsTab(tab, openBoxId = null) {
    await go('settings');
    setSettingsTab(tab);
    if (openBoxId) toggleSetBox(openBoxId, true);
}

const HAS_GUIDE_VIDEO = <?= is_file(__DIR__ . '/guide-3d.mp4') ? 'true' : 'false' ?>;
const GUIDE_VIDEO_VER = <?= is_file(__DIR__ . '/guide-3d.mp4') ? (int) filemtime(__DIR__ . '/guide-3d.mp4') : 0 ?>;
const HAS_GUIDE_POSTER = <?= is_file(__DIR__ . '/guide-3d-poster.jpg') ? 'true' : 'false' ?>;
function openGuideModal() {
    const stage = document.getElementById('guideVideoStage');
    if (stage && HAS_GUIDE_VIDEO && !stage.dataset.loaded) {
        stage.dataset.loaded = '1';
        stage.style.padding = '8px';
        const posterAttr = HAS_GUIDE_POSTER ? ` poster="./guide-3d-poster.jpg?v=${GUIDE_VIDEO_VER}"` : '';
        stage.innerHTML = `<video id="guideVideoEl" src="./video.php?v=${GUIDE_VIDEO_VER}"${posterAttr} controls playsinline preload="metadata"></video>`;
    }
    document.getElementById('guideModal').classList.add('open');
}
function seekGuideVideo(sec) {
    const v = document.getElementById('guideVideoEl');
    if (!v) return;
    v.currentTime = sec;
    v.play().catch(() => {});
}
function closeGuideModal() {
    const v = document.getElementById('guideVideoEl');
    if (v && !v.paused) v.pause();
    closeModal('guideModal');
}

async function renderSettings() {
    setSettingsTab(activeSetTab);
    document.getElementById('siName').value = APP.shop_name;
    document.getElementById('siSub').value  = APP.shop_subtitle;
    document.getElementById('siStaffEdit').checked = APP.staff_can_edit_today !== false;
    syncAiSettingsUi();

    // Tools table + quick-copy services checkboxes
    document.getElementById('setToolsTbody').innerHTML = (APP.tools || []).map(t => {
        const cnt = accsByGroup(t.slug).length;
        return `<tr style="${t.is_active?'':'opacity:.5;'}">
            <td><span class="badge b-${esc(t.color)}">${esc(t.name)}</span></td>
            <td><b>${cnt}</b> حساب</td>
            <td>${t.allow_topup ? '<span class="badge b-green">مسموح ✓</span>' : '—'}</td>
            <td>${t.is_system ? '<span class="badge b-teal">أساسية (افتراضي)</span>' : `<button class="act-btn" onclick="toggleTool(${t.id})">${t.is_active?'مفعّلة':'معطّلة'}</button>`}</td>
        </tr>`;
    }).join('');

    document.getElementById('ntCopySrvs').innerHTML = APP.services.filter(s => s.is_active === 1).map(s => `
        <label class="badge b-gray" style="cursor:pointer;display:inline-flex;align-items:center;gap:4px;padding:4px 9px;">
            <input type="checkbox" class="nt-srv-chk" value="${s.id}"> ${esc(s.name)}
        </label>`).join('');

    const toolOpts = activeTools().map(t => `<option value="${esc(t.slug)}">${esc(t.name)}</option>`).join('');
    document.getElementById('srvScope').innerHTML = `
        <option value="machines">المكنتين (الشركة + المحل)</option>
        <option value="all_tools">كل الأدوات والمكن والمحافظ</option>
        ${toolOpts}`;
    document.getElementById('naGroup').innerHTML = `${toolOpts}<option value="pool">حساب مجمع</option>`;

    document.getElementById('srvGroup').innerHTML = APP.groups.map(g => `<option value="${g.id}">${esc(g.name)}</option>`).join('');

    const flowAr = { out:'كاش مقابل رصيد', in:'رصيد مقابل كاش', pos_sale:'مشتريات كارت' };
    document.getElementById('setSrvTbody').innerHTML = APP.services.map(sv => `<tr style="${sv.is_active?'':'opacity:.5;'}">
        <td><b>${esc(sv.name)}</b></td>
        <td><span class="badge b-${esc(sv.group_color)}">${esc(sv.group_name)}</span></td>
        <td>${sv.scopes.includes('comp')&&sv.scopes.includes('shop')&&sv.scopes.length===2?'المكنتين':sv.scopes.map(x=>catInfo(x)[0]).join(' · ')}</td>
        <td><small>${flowAr[sv.flow]||sv.flow}</small></td>
        <td>${sv.default_fee_mode==='cash'?'<span class="badge b-green">كاش</span>':'<span class="badge b-blue">رصيد</span>'}</td>
        <td>${sv.allow_credit&&sv.flow==='out'?'✓':'—'}</td>
        <td><button class="act-btn" onclick="toggleSrv(${sv.id})">${sv.is_active?'مفعّلة':'معطّلة'}</button></td>
        <td><button class="del-btn" onclick="deleteSrv(${sv.id})">حذف</button></td>
    </tr>`).join('');

    document.getElementById('setGroupsWrap').innerHTML = APP.groups.map(g => `<span class="badge b-${esc(g.color)}" style="padding:6px 12px;font-size:0.79rem;">${esc(g.name)}</span>`).join('');
    document.getElementById('setExpWrap').innerHTML = accsByGroup('exp').map(a => `<span class="badge b-red" style="padding:6px 12px;font-size:0.79rem;">${esc(a.short_name)}</span>`).join('');
    const negSel = document.getElementById('newExpGroup');
    if (negSel) {
        negSel.innerHTML = (APP.expense_groups || []).map(g => `<option value="${g.id}">${esc(g.code)} · ${esc(g.name)}</option>`).join('');
    }

    const editAccs = APP.accounts.filter(a => a.type === 'asset' && !['recv','group','fixed'].includes(a.ui_group));
    document.getElementById('setAccTbody').innerHTML = editAccs.map(a => `<tr>
        <td>${catBadge(a.ui_group)}</td><td><b>${esc(a.name)}</b></td>
        <td style="font-size:0.75rem;color:var(--muted);">${esc(a.phone_or_meta||'—')}</td>
        <td><b>${fmt(a.balance)} ج</b></td>
        <td><button class="act-btn" onclick="openEditAcc(${a.id})">تعديل / ضبط</button></td>
    </tr>`).join('');

    const ud = await api('users_list');
    document.getElementById('setUsersTbody').innerHTML = (ud.users||[]).map(u => `<tr>
        <td><b>${esc(u.username)}</b></td><td>${esc(u.display_name)}</td>
        <td><span class="badge ${u.role==='owner'?'b-teal':'b-rep'}">${u.role==='owner'?'مالك':'موظفة'}</span></td>
        <td>${Number(u.is_active)?'<span class="badge b-green">نشط</span>':'<span class="badge b-red">موقوف</span>'}</td>
        <td style="white-space:nowrap;">
            <button class="act-btn" onclick="promptResetPass(${u.id},'${esc(u.username)}')">باسورد</button>
            ${u.id !== APP.user?.id ? `<button class="act-btn" onclick="toggleUserActive(${u.id},${Number(u.is_active)?0:1})">${Number(u.is_active)?'إيقاف':'تفعيل'}</button>` : ''}
        </td>
    </tr>`).join('');
}

async function createTool(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            const copyIds = [...document.querySelectorAll('.nt-srv-chk:checked')].map(el => Number(el.value));
            await api('tool_create', { method: 'POST', body: {
                request_key,
                name: document.getElementById('ntName').value.trim(),
                color: document.getElementById('ntColor').value,
                icon: document.getElementById('ntIcon').value,
                allow_topup: document.getElementById('ntTopup').checked,
                first_acc_name: document.getElementById('ntAccName').value.trim(),
                first_acc_meta: document.getElementById('ntAccMeta').value.trim(),
                opening_balance: parseFloat(document.getElementById('ntOpen').value) || 0,
                copy_service_ids: copyIds,
            }});
            document.getElementById('ntName').value = '';
            document.getElementById('ntAccMeta').value = '';
            document.getElementById('ntOpen').value = '0';
            document.querySelectorAll('.nt-srv-chk').forEach(el => { el.checked = false; });
            toggleSetBox('boxAddTool', false);
            await refreshBootstrap(); await renderSettings();
            notifyDone('✓ تمت إضافة الأداة وتظهر الآن في الأرصدة والإدخال السريع');
        } catch (ex) { toast(ex.message, true); }
    });
}
async function toggleTool(id) {
    try { await api('tool_toggle', { method:'POST', body:{id} }); await refreshBootstrap(); await renderSettings(); notifyDone('✓ تم تحديث حالة الأداة'); }
    catch (ex) { toast(ex.message, true); }
}

async function createService(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            await api('service_create', { method: 'POST', body: {
                request_key,
                name: document.getElementById('srvName').value.trim(),
                group_id: Number(document.getElementById('srvGroup').value),
                scope: document.getElementById('srvScope').value,
                flow: document.getElementById('srvFlow').value,
                default_fee_mode: document.getElementById('srvFeeMode').value,
                allow_credit: document.getElementById('srvAllowCredit').checked
            }});
            document.getElementById('srvName').value = '';
            toggleSetBox('boxAddSrv', false);
            await refreshBootstrap(); await renderSettings();
            notifyDone('✓ تمت إضافة الخدمة بنجاح');
        } catch (ex) { toast(ex.message, true); }
    });
}
async function toggleSrv(id) { try { await api('service_toggle', { method:'POST', body:{id} }); await refreshBootstrap(); await renderSettings(); notifyDone('✓ تم تحديث حالة الخدمة'); } catch (ex) { toast(ex.message, true); } }
async function deleteSrv(id) {
    if (!confirm('حذف/تعطيل هذه الخدمة؟')) return;
    try {
        const r = await api('service_delete', { method:'POST', body:{id} });
        await refreshBootstrap(); await renderSettings();
        notifyDone(r.message || 'تم حذف الخدمة');
    } catch (ex) { toast(ex.message, true); }
}
async function createGroup(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            const r = await api('group_create', { method:'POST', body:{ request_key, name: document.getElementById('newGrpName').value.trim(), color: document.getElementById('newGrpColor').value } });
            document.getElementById('newGrpName').value = '';
            await refreshBootstrap(); await renderSettings();
            notifyDone('✓ تم إضافة تصنيف الأرباح بنجاح');
        } catch (ex) { toast(ex.message, true); }
    });
}
async function createExpense(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            await api('expense_create', { method:'POST', body:{ request_key, parent_id: Number(document.getElementById('newExpGroup')?.value || 0), name: document.getElementById('newExpName').value.trim() } });
            document.getElementById('newExpName').value = '';
            await refreshBootstrap(); await renderSettings();
            notifyDone('✓ تم إضافة بند المصروف بنجاح');
        } catch (ex) { toast(ex.message, true); }
    });
}
async function createAccount(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            await api('account_create', { method:'POST', body:{
                request_key,
                ui_group: document.getElementById('naGroup').value,
                name: document.getElementById('naName').value.trim(),
                phone_or_meta: document.getElementById('naMeta').value.trim(),
                opening_balance: parseFloat(document.getElementById('naOpen').value) || 0
            }});
            document.getElementById('naName').value = ''; document.getElementById('naMeta').value = ''; document.getElementById('naOpen').value = '0';
            toggleSetBox('boxAddAcc', false);
            await refreshBootstrap(); await renderSettings();
            notifyDone('✓ تمت إضافة الحساب بنجاح');
        } catch (ex) { toast(ex.message, true); }
    });
}
function openEditAcc(id) {
    const a = accById(id); if (!a) return;
    document.getElementById('eaId').value = a.id;
    document.getElementById('eaName').value = a.name;
    document.getElementById('eaShort').value = a.short_name;
    document.getElementById('eaMeta').value = a.phone_or_meta || '';
    document.getElementById('eaBal').value = a.balance;
    document.getElementById('editAccModal').classList.add('open');
}
async function submitEditAcc(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            await api('account_update', { method:'POST', body:{
                request_key,
                id: Number(document.getElementById('eaId').value),
                name: document.getElementById('eaName').value.trim(),
                short_name: document.getElementById('eaShort').value.trim(),
                phone_or_meta: document.getElementById('eaMeta').value.trim(),
                target_balance: document.getElementById('eaBal').value
            }});
            closeModal('editAccModal');
            await refreshBootstrap(); await renderSettings();
            notifyDone('✓ تم التحديث وضبط الرصيد بقيد متزن');
        } catch (ex) { toast(ex.message, true); }
    });
}
async function saveNewUser(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            await api('user_save', { method:'POST', body:{
                request_key,
                username: document.getElementById('nuUser').value.trim(),
                display_name: document.getElementById('nuName').value.trim(),
                password: document.getElementById('nuPass').value,
                role: document.getElementById('nuRole').value
            }});
            ['nuUser','nuName','nuPass'].forEach(id => document.getElementById(id).value = '');
            await renderSettings();
            notifyDone('✓ تم إضافة المستخدم');
        } catch (ex) { toast(ex.message, true); }
    });
}
async function promptResetPass(id, uname) {
    const p = prompt(`أدخل كلمة المرور الجديدة للمستخدم (${uname}) — 4 أحرف على الأقل:`);
    if (!p) return;
    try {
        await api('user_save', { method:'POST', body:{ id, password: p } });
        notifyDone('✓ تم تغيير كلمة المرور');
    } catch (ex) { toast(ex.message, true); }
}
async function toggleUserActive(id, active) {
    try {
        await api('user_save', { method:'POST', body:{ id, is_active: active } });
        await renderSettings();
        notifyDone(active ? '✓ تم تفعيل المستخدم' : 'تم إيقاف المستخدم');
    } catch (ex) { toast(ex.message, true); }
}
async function saveShopInfo(e) {
    e.preventDefault();
    await runLocked(e.target, async request_key => {
        try {
            await api('shop_settings_save', { method:'POST', body:{
                request_key,
                shop_name: document.getElementById('siName').value.trim(),
                shop_subtitle: document.getElementById('siSub').value.trim(),
                staff_can_edit_today: document.getElementById('siStaffEdit').checked
            }});
            await refreshBootstrap();
            notifyDone('✓ تم حفظ بيانات المحل والإعدادات');
        } catch (ex) { toast(ex.message, true); }
    });
}
async function startFresh() {
    if (!confirm('تحذير: سيتم مسح جميع العمليات وتصفير الأرصدة بالكامل مع الإبقاء على المكن والمحافظ والخدمات والمستخدمين! هل أنت متأكد؟')) return;
    try {
        const r = await api('start_fresh', { method:'POST' });
        await refreshBootstrap(); await renderSettings();
        notifyDone(r.message);
    } catch (ex) { toast(ex.message, true); }
}

// ═══════════ Boot ═══════════
(async function boot() {
    syncSoundBtn();
    const now = new Date();
    const ym = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}`;
    const todayIso = `${ym}-${String(now.getDate()).padStart(2,'0')}`;
    document.getElementById('repFrom').value = `${ym}-01`;
    document.getElementById('repTo').value = todayIso;
    const ledAsOf = document.getElementById('ledAsOf');
    if (ledAsOf) ledAsOf.value = todayIso;

    try {
        const stAuth = await api('auth_status');
        if (stAuth.authenticated) {
            await refreshBootstrap();
            document.body.classList.add('is-auth');
            renderHome();
        }
    } catch (e) {}

    const btn = document.querySelector('.new-op');
    if (btn && 'IntersectionObserver' in window) {
        new IntersectionObserver(([e]) => document.querySelector('.fab')?.classList.toggle('show', !e.isIntersecting)).observe(btn);
    }
})();
</script>
</body>
</html>
