<?php
declare(strict_types=1);

define('FP_APP', true);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/gate.php';
fp_enforce_coming_soon_gate('json');
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/ledger.php';
require_once __DIR__ . '/ai.php';

try {
    $pdo = fp_pdo();
    fp_ensure_installed($pdo);

    $action = (string) ($_GET['action'] ?? ($_POST['action'] ?? ''));
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    // Public auth endpoints
    if ($action === 'auth_status') {
        $u = fp_current_user($pdo);
        fp_json([
            'ok'            => true,
            'authenticated' => $u !== null,
            'user'          => $u,
            'csrf_token'    => fp_csrf_token(),
            'shop_name'     => fp_get_setting($pdo, 'shop_name', 'دفتر المحل'),
            'shop_subtitle' => fp_get_setting($pdo, 'shop_subtitle', 'خدمات الدفع الإلكتروني والمحافظ'),
        ]);
    }

    if ($action === 'login') {
        if ($method !== 'POST') {
            fp_json(['ok' => false, 'error' => 'Method not allowed'], 405);
        }
        $body = fp_request_body();
        $username = trim((string) ($body['username'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        if ($username === '' || $password === '') {
            fp_json(['ok' => false, 'error' => 'يرجى إدخال اسم المستخدم وكلمة المرور.'], 422);
        }
        $st = $pdo->prepare('SELECT * FROM fp_users WHERE username = ? LIMIT 1');
        $st->execute([$username]);
        $u = $st->fetch();
        if (!$u || (int) $u['is_active'] !== 1 || !password_verify($password, (string) $u['password_hash'])) {
            fp_json(['ok' => false, 'error' => 'اسم المستخدم أو كلمة المرور غير صحيحة.'], 401);
        }
        if (PHP_SAPI !== 'cli') {
            session_regenerate_id(true);
        }
        $_SESSION['fp_user_id'] = (int) $u['id'];
        $_SESSION['fp_csrf'] = bin2hex(random_bytes(24));

        fp_json([
            'ok'         => true,
            'csrf_token' => $_SESSION['fp_csrf'],
            'user'       => [
                'id'           => (int) $u['id'],
                'username'     => (string) $u['username'],
                'display_name' => (string) $u['display_name'],
                'role'         => (string) $u['role'],
            ],
        ]);
    }

    if ($action === 'logout') {
        if ($method === 'POST') {
            fp_verify_csrf();
        }
        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        fp_json(['ok' => true]);
    }

    // All other actions require authentication
    $user = fp_require_auth($pdo);
    $isOwner = $user['role'] === 'owner';

    // Require CSRF + duplicate request_key session guard on all POST mutations
    $reqBody = [];
    if ($method === 'POST') {
        fp_verify_csrf();
        $reqBody = fp_request_body();
        $rk = isset($reqBody['request_key']) ? trim((string) $reqBody['request_key']) : '';
        if ($rk !== '' && !in_array($action, ['login', 'logout'], true)) {
            $seen = $_SESSION['fp_seen_keys'] ?? [];
            if (isset($seen[$rk])) {
                fp_json([
                    'ok'                => false,
                    'duplicate_blocked' => true,
                    'error'             => 'تم تنفيذ هذا الطلب بالفعل — تم منع التكرار.',
                ], 409);
            }
        }
    }

    switch ($action) {
        // ─────────────────────────────────────────────
        // Bootstrap + Dashboard Summary (role-filtered)
        // ─────────────────────────────────────────────
        case 'bootstrap_data': {
            $accounts = $pdo->query("
                SELECT id, code, slug, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side,
                       allow_negative, is_system, opening_balance, balance, is_active, sort_order
                FROM fp_accounts
                WHERE is_group = 0 AND is_active = 1
                ORDER BY sort_order ASC, code ASC
            ")->fetchAll();
            foreach ($accounts as &$a) {
                $a['id'] = (int) $a['id'];
                $a['allow_negative'] = (int) $a['allow_negative'];
                $a['is_system'] = (int) $a['is_system'];
                $a['opening_balance'] = (float) $a['opening_balance'];
                $a['balance'] = (float) $a['balance'];
            }
            unset($a);

            $groups = $pdo->query("
                SELECT g.id, g.slug, g.name, g.color, g.revenue_account_id, a.code AS revenue_code
                FROM fp_service_groups g
                JOIN fp_accounts a ON a.id = g.revenue_account_id
                WHERE g.is_active = 1
                ORDER BY g.sort_order ASC, g.id ASC
            ")->fetchAll();
            foreach ($groups as &$g) {
                $g['id'] = (int) $g['id'];
                $g['revenue_account_id'] = (int) $g['revenue_account_id'];
            }
            unset($g);

            $tools = $pdo->query("
                SELECT id, slug, name, hint, color, icon, parent_account_id, allow_topup, is_system, is_active, sort_order
                FROM fp_tools
                ORDER BY sort_order ASC, id ASC
            ")->fetchAll();
            foreach ($tools as &$tl) {
                $tl['id'] = (int) $tl['id'];
                $tl['parent_account_id'] = (int) $tl['parent_account_id'];
                $tl['allow_topup'] = (int) $tl['allow_topup'];
                $tl['is_system'] = (int) $tl['is_system'];
                $tl['is_active'] = (int) $tl['is_active'];
                $tl['sort_order'] = (int) $tl['sort_order'];
            }
            unset($tl);

            $services = $pdo->query("
                SELECT s.id, s.slug, s.group_id, s.name, s.scopes_json, s.flow, s.default_fee_mode, s.allow_credit, s.is_active,
                       g.name AS group_name, g.color AS group_color
                FROM fp_services s
                JOIN fp_service_groups g ON g.id = s.group_id
                ORDER BY s.sort_order ASC, s.id ASC
            ")->fetchAll();
            foreach ($services as &$sv) {
                $sv['id'] = (int) $sv['id'];
                $sv['group_id'] = (int) $sv['group_id'];
                $sv['allow_credit'] = (int) $sv['allow_credit'];
                $sv['is_active'] = (int) $sv['is_active'];
                $sv['scopes'] = json_decode((string) $sv['scopes_json'], true) ?: [];
                unset($sv['scopes_json']);
            }
            unset($sv);

            // Today's metrics (single day, zero accumulation!)
            $today = fp_today();
            $tdSt = $pdo->prepare("
                SELECT COUNT(*) AS ops_count,
                       COALESCE(SUM(profit_cash),0) AS p_cash,
                       COALESCE(SUM(profit_bal),0) AS p_bal,
                       COALESCE(SUM(profit_credit),0) AS p_cred,
                       COALESCE(SUM(expense_amount),0) AS exp_sum
                FROM fp_journal_entries
                WHERE entry_date = ? AND status = 'posted' AND ref_type <> 'reversal' AND is_opening = 0
            ");
            $tdSt->execute([$today]);
            $td = $tdSt->fetch();

            // Unsettled balance profits today per account (for EOD settlement cards)
            $unSt = $pdo->prepare("
                SELECT primary_account_id AS acc_id, COALESCE(SUM(profit_bal),0) AS earned_bal
                FROM fp_journal_entries
                WHERE entry_date = ? AND status = 'posted' AND profit_bal > 0 AND primary_account_id IS NOT NULL
                GROUP BY primary_account_id
            ");
            $unSt->execute([$today]);
            $unsettled = [];
            foreach ($unSt->fetchAll() as $row) {
                $unsettled[(int) $row['acc_id']] = fp_r2($row['earned_bal']);
            }
            $stDone = $pdo->prepare("
                SELECT primary_account_id AS acc_id, COALESCE(SUM(cost_amount),0) AS settled_amt
                FROM fp_journal_entries
                WHERE entry_date = ? AND status = 'posted' AND ref_type = 'eod_settle' AND primary_account_id IS NOT NULL
                GROUP BY primary_account_id
            ");
            $stDone->execute([$today]);
            foreach ($stDone->fetchAll() as $row) {
                $aid = (int) $row['acc_id'];
                if (isset($unsettled[$aid])) {
                    $unsettled[$aid] = max(0.0, fp_r2($unsettled[$aid] - (float) $row['settled_amt']));
                    if ($unsettled[$aid] <= 0.0) {
                        unset($unsettled[$aid]);
                    }
                }
            }

            // Recent today transactions (active posted entries, max 8)
            $recSt = $pdo->prepare("
                SELECT e.id, e.entry_no, e.entry_date, LEFT(e.entry_time, 5) AS entry_time,
                       e.ref_type, e.ui_cat, e.primary_account_id, e.cost_amount, e.sale_amount,
                       e.profit_cash, e.profit_bal, e.profit_credit, e.expense_amount,
                       e.is_credit, e.description, e.notes, e.status, e.edited_at,
                       a.short_name AS acc_short, g.name AS group_name, g.color AS group_color,
                       p.name AS party_name, eu.display_name AS editor_name
                FROM fp_journal_entries e
                LEFT JOIN fp_accounts a ON a.id = e.primary_account_id
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_parties p ON p.id = e.party_id
                LEFT JOIN fp_users eu ON eu.id = e.edited_by
                WHERE e.entry_date = ? AND e.is_opening = 0 AND e.status = 'posted' AND e.ref_type <> 'reversal'
                ORDER BY e.id DESC
                LIMIT 8
            ");
            $recSt->execute([$today]);
            $todayRecent = fp_attach_line_summaries($pdo, $recSt->fetchAll());

            // Non-negative receivable/payable summary
            $bySlug = [];
            foreach ($accounts as $a) {
                if (!empty($a['slug'])) {
                    $bySlug[$a['slug']] = (float) $a['balance'];
                }
            }
            $custRecv   = fp_r2($bySlug['cust_recv'] ?? 0);
            $repAdvance = fp_r2($bySlug['rep_advance'] ?? 0);
            $repDebt    = fp_r2($bySlug['rep_debt'] ?? 0);
            $otherPay   = fp_r2($bySlug['other_pay'] ?? 0);
            $cashBal    = fp_r2($bySlug['cash'] ?? 0);

            $repBalances = FawryLedger::repPartyBalances($pdo);
            $repBalMap = [];
            $activeRepsCnt = 0;
            foreach ($repBalances as $rb) {
                $repBalMap[$rb['party_id']] = $rb;
                if ($rb['advance'] > 0 || $rb['debt'] > 0) {
                    $activeRepsCnt++;
                }
            }

            $debtByParty = [];
            foreach ($pdo->query("
                SELECT party_id, kind, COUNT(*) AS cnt,
                       COALESCE(SUM(total_amount - paid_amount), 0) AS rem
                FROM fp_debts
                WHERE status = 'open' AND party_id IS NOT NULL
                GROUP BY party_id, kind
            ")->fetchAll() as $dp) {
                $pid = (int) $dp['party_id'];
                if (!isset($debtByParty[$pid])) {
                    $debtByParty[$pid] = ['recv_remaining' => 0.0, 'pay_remaining' => 0.0, 'open_count' => 0];
                }
                if ($dp['kind'] === 'receivable') {
                    $debtByParty[$pid]['recv_remaining'] = fp_r2($dp['rem']);
                } else {
                    $debtByParty[$pid]['pay_remaining'] = fp_r2($dp['rem']);
                }
                $debtByParty[$pid]['open_count'] += (int) $dp['cnt'];
            }

            $parties = $pdo->query("SELECT id, name, COALESCE(phone,'') AS phone, kind FROM fp_parties ORDER BY (kind = 'rep') DESC, name ASC")->fetchAll();
            foreach ($parties as &$pt) {
                $pid = (int) $pt['id'];
                $pt['id'] = $pid;
                $pt['rep_advance']    = $repBalMap[$pid]['advance'] ?? 0.0;
                $pt['rep_debt']       = $repBalMap[$pid]['debt'] ?? 0.0;
                $pt['recv_remaining'] = $debtByParty[$pid]['recv_remaining'] ?? 0.0;
                $pt['pay_remaining']  = $debtByParty[$pid]['pay_remaining'] ?? 0.0;
                $pt['open_count']     = $debtByParty[$pid]['open_count'] ?? 0;
            }
            unset($pt);

            $openDebtsCnt = (int) $pdo->query("SELECT COUNT(DISTINCT CONCAT(kind, ':', COALESCE(party_id, id))) FROM fp_debts WHERE status = 'open'")->fetchColumn() + $activeRepsCnt;

            $totalLogCount = $isOwner
                ? (int) $pdo->query("SELECT COUNT(*) FROM fp_journal_entries WHERE is_opening = 0")->fetchColumn()
                : (int) $td['ops_count'];

            $summary = [
                'today'            => $today,
                'today_ops_count'  => (int) $td['ops_count'],
                'today_profit_cash'=> fp_r2($td['p_cash']),
                'today_profit_bal' => fp_r2($td['p_bal']),
                'today_profit_cred'=> fp_r2($td['p_cred']),
                'today_profit_tot' => fp_r2((float) $td['p_cash'] + (float) $td['p_bal'] + (float) $td['p_cred']),
                'today_expenses'   => fp_r2($td['exp_sum']),
                'cash_liquidity'   => $cashBal,
                'cust_receivables' => $custRecv,
                'rep_advance'      => $repAdvance,
                'rep_debt'         => $repDebt,
                'other_payables'   => $otherPay,
                'total_receivables'=> fp_r2($custRecv + $repAdvance),
                'total_payables'   => fp_r2($otherPay + $repDebt),
                'open_debts_count' => $openDebtsCnt,
                'log_badge_count'  => $totalLogCount,
                'unsettled_by_acc' => $unsettled,
            ];

            // STRICT RBAC: Never send full capital equation to staff!
            if ($isOwner) {
                $integrity = FawryLedger::verifyIntegrity($pdo);
                $openSum = (float) $pdo->query("SELECT COALESCE(SUM(CASE WHEN type='asset' THEN opening_balance WHEN type='liability' THEN -opening_balance ELSE 0 END),0) FROM fp_accounts WHERE is_group = 0")->fetchColumn();
                $summary['digital_balances']  = $integrity['digital_balances'];
                $summary['capital']           = $integrity['capital_by_formula'];
                $summary['capital_by_equity'] = $integrity['capital_by_equity'];
                $summary['open_capital']      = fp_r2($openSum);
                $summary['equation_balanced'] = $integrity['equation_balanced'];
                $summary['trial_balanced']    = $integrity['trial_balanced'];
            } else {
                // Hide revenue/equity/expense/receivable/fixed balances from staff payload (allow cash + tools)
                $accounts = array_values(array_filter($accounts, fn($a) =>
                    ($a['type'] === 'asset' && !in_array($a['ui_group'], ['recv', 'group', 'fixed'], true)) || $a['ui_group'] === 'exp'
                ));
                foreach ($accounts as &$a) {
                    if ($a['ui_group'] === 'exp') {
                        $a['balance'] = 0.0;
                        $a['opening_balance'] = 0.0;
                    }
                }
                unset($a);
            }

            $expenseGroups = $pdo->query("
                SELECT id, code, slug, name, short_name
                FROM fp_accounts
                WHERE type = 'expense' AND is_group = 1 AND parent_id IS NOT NULL
                ORDER BY sort_order ASC, code ASC
            ")->fetchAll();
            foreach ($expenseGroups as &$eg) {
                $eg['id'] = (int) $eg['id'];
            }
            unset($eg);

            fp_json([
                'ok'                   => true,
                'user'                 => $user,
                'csrf_token'           => fp_csrf_token(),
                'shop_name'            => fp_get_setting($pdo, 'shop_name', 'دفتر المحل'),
                'shop_subtitle'        => fp_get_setting($pdo, 'shop_subtitle', 'خدمات الدفع الإلكتروني والمحافظ'),
                'staff_can_edit_today' => fp_get_setting($pdo, 'staff_can_edit_today', '1') === '1',
                'tools'                => $isOwner ? $tools : array_values(array_filter($tools, fn($t) => $t['is_active'] === 1)),
                'accounts'             => $accounts,
                'expense_groups'       => $expenseGroups,
                'groups'               => $groups,
                'services'             => $isOwner ? $services : array_values(array_filter($services, fn($s) => $s['is_active'] === 1)),
                'parties'              => $parties,
                'summary'              => $summary,
                'today_recent'         => $todayRecent,
                'ai_status'            => $isOwner ? (function () use ($pdo) {
                    $c = fp_gemini_config($pdo);
                    return ['configured' => $c['configured'], 'source' => $c['source'], 'masked' => $c['masked']];
                })() : null,
            ]);
        }

        // ─────────────────────────────────────────────
        // Operations Posting (Staff + Owner)
        // ─────────────────────────────────────────────
        case 'record_service': {
            $body = fp_request_body();
            $res = FawryLedger::recordService($pdo, $body, $user);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'record_topup': {
            $body = fp_request_body();
            $res = FawryLedger::recordTopup($pdo, $body, $user);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'record_rep': {
            $body = fp_request_body();
            $res = FawryLedger::recordRepMovement($pdo, $body, $user);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'record_cash': {
            $body = fp_request_body();
            $op = (string) ($body['op'] ?? '');
            if (!$isOwner && in_array($op, ['deposit', 'withdraw'], true)) {
                fp_json(['ok' => false, 'error' => 'الإيداع والمسحوبات الشخصية خاصة بحساب المالك فقط.'], 403);
            }
            $res = FawryLedger::recordCashMovement($pdo, $body, $user);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'record_transfer': {
            $body = fp_request_body();
            $res = FawryLedger::recordTransfer($pdo, $body, $user);
            fp_json(['ok' => true, 'result' => $res]);
        }

        // ─────────────────────────────────────────────
        // Debts & Receivables
        // ─────────────────────────────────────────────
        case 'debts_list': {
            $showSettled = !empty($_GET['show_settled']);
            $where = $showSettled ? "d.status IN ('open','settled')" : "d.status = 'open'";
            $rows = $pdo->query("
                SELECT d.*, e.entry_no
                FROM fp_debts d
                LEFT JOIN fp_journal_entries e ON e.id = d.entry_id
                WHERE {$where}
                ORDER BY (d.status = 'open') DESC, d.id DESC
            ")->fetchAll();
            foreach ($rows as &$r) {
                $r['id'] = (int) $r['id'];
                $r['total_amount'] = (float) $r['total_amount'];
                $r['paid_amount'] = (float) $r['paid_amount'];
                $r['remaining'] = max(0.0, fp_r2($r['total_amount'] - $r['paid_amount']));
            }
            unset($r);

            $repSettledOps = [];
            if ($showSettled) {
                $repSettledOps = $pdo->query("
                    SELECT e.id, e.entry_no, e.entry_date, e.ref_type, e.description, e.cost_amount AS amount,
                           COALESCE(p.id, 0) AS party_id, COALESCE(p.name, 'مندوب الشحن') AS party_name
                    FROM fp_journal_entries e
                    LEFT JOIN fp_parties p ON p.id = e.party_id
                    WHERE e.status = 'posted' AND e.ref_type IN ('rep_pay', 'rep_use_advance')
                    ORDER BY e.id DESC
                    LIMIT 60
                ")->fetchAll();
                foreach ($repSettledOps as &$ro) {
                    $ro['id'] = (int) $ro['id'];
                    $ro['party_id'] = (int) $ro['party_id'];
                    $ro['amount'] = fp_r2($ro['amount']);
                }
                unset($ro);
            }

            $adv = (float) FawryLedger::accountBySlug($pdo, 'rep_advance')['balance'];
            $dbt = (float) FawryLedger::accountBySlug($pdo, 'rep_debt')['balance'];
            fp_json([
                'ok'              => true,
                'debts'           => $rows,
                'reps'            => FawryLedger::repPartyBalances($pdo),
                'rep_settled_ops' => $repSettledOps,
                'rep_advance'     => fp_r2($adv),
                'rep_debt'        => fp_r2($dbt),
            ]);
        }

        case 'debt_settle': {
            $body = fp_request_body();
            $res = !empty($body['party_id'])
                ? FawryLedger::settlePartyDebts($pdo, $body, $user)
                : FawryLedger::settleDebt($pdo, $body, $user);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'party_statement': {
            $partyId = (int) ($_GET['party_id'] ?? 0);
            if ($partyId <= 0) {
                fp_json(['ok' => false, 'error' => 'معرف الشخص / الجهة غير صالح.'], 400);
            }
            $ps = $pdo->prepare('SELECT id, name, COALESCE(phone, \'\') AS phone, kind FROM fp_parties WHERE id = ? LIMIT 1');
            $ps->execute([$partyId]);
            $party = $ps->fetch();
            if (!$party) {
                fp_json(['ok' => false, 'error' => 'الطرف غير موجود.'], 404);
            }
            $party['id'] = (int) $party['id'];

            $from = trim((string) ($_GET['from'] ?? ''));
            $to   = trim((string) ($_GET['to'] ?? ''));
            if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = '';
            if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = '';
            $includeVoided = !empty($_GET['include_voided']);

            $defRepId = FawryLedger::defaultRepPartyId($pdo);
            $partyMatchSql = ($party['kind'] === 'rep' && $partyId === $defRepId)
                ? 'COALESCE(l.party_id, e.party_id, ?) = ?'
                : 'COALESCE(l.party_id, e.party_id) = ?';
            $partyParams = ($party['kind'] === 'rep' && $partyId === $defRepId)
                ? [$defRepId, $partyId]
                : [$partyId];

            $openingBal = 0.0;
            if ($from !== '') {
                $opSt = $pdo->prepare("
                    SELECT COALESCE(SUM(l.debit - l.credit), 0)
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE {$partyMatchSql}
                      AND a.slug IN ('cust_recv','rep_advance','rep_debt','other_pay')
                      AND e.entry_date < ?
                ");
                $opSt->execute([...$partyParams, $from]);
                $openingBal = fp_r2($opSt->fetchColumn());
            }

            $whereParts = [
                $partyMatchSql,
                "a.slug IN ('cust_recv','rep_advance','rep_debt','other_pay')",
            ];
            $qParams = $partyParams;
            if ($from !== '') {
                $whereParts[] = 'e.entry_date >= ?';
                $qParams[] = $from;
            }
            if ($to !== '') {
                $whereParts[] = 'e.entry_date <= ?';
                $qParams[] = $to;
            }
            if (!$includeVoided) {
                $whereParts[] = "e.status <> 'voided'";
                $whereParts[] = "e.ref_type <> 'reversal'";
            }

            $st = $pdo->prepare("
                SELECT e.id, e.entry_no, e.entry_date, LEFT(e.entry_time,5) AS entry_time,
                       e.ref_type, e.description, e.notes, e.status,
                       l.debit, l.credit, l.line_note,
                       a.slug AS acc_slug, COALESCE(oa.short_name, '') AS acc_short
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                JOIN fp_accounts a ON a.id = l.account_id
                LEFT JOIN fp_accounts oa ON oa.id = e.primary_account_id
                WHERE " . implode(' AND ', $whereParts) . "
                ORDER BY e.entry_date ASC, e.id ASC, l.id ASC
            ");
            $st->execute($qParams);
            $rawLines = $st->fetchAll();

            // Merge same-entry lines cleanly (e.g., rep_pay clearing debt 2101 + adding advance 1302 in 1 movement)
            $grouped = [];
            foreach ($rawLines as $ln) {
                $eid = (int) $ln['id'];
                if (!isset($grouped[$eid])) {
                    $grouped[$eid] = [
                        'id'          => $eid,
                        'entry_no'    => $ln['entry_no'],
                        'entry_date'  => $ln['entry_date'],
                        'entry_time'  => $ln['entry_time'],
                        'ref_type'    => $ln['ref_type'],
                        'description' => $ln['description'],
                        'notes'       => $ln['notes'],
                        'status'      => $ln['status'],
                        'acc_short'   => $ln['acc_short'],
                        'debit'       => 0.0,
                        'credit'      => 0.0,
                    ];
                }
                $grouped[$eid]['debit']  = fp_r2($grouped[$eid]['debit'] + (float) $ln['debit']);
                $grouped[$eid]['credit'] = fp_r2($grouped[$eid]['credit'] + (float) $ln['credit']);
            }

            $running = $openingBal;
            $totDebit = 0.0;
            $totCredit = 0.0;
            $rows = [];
            foreach ($grouped as $g) {
                $running = fp_r2($running + $g['debit'] - $g['credit']);
                $totDebit = fp_r2($totDebit + $g['debit']);
                $totCredit = fp_r2($totCredit + $g['credit']);
                $g['running_balance'] = $running;
                $rows[] = $g;
            }

            $repBal = ['advance' => 0.0, 'debt' => 0.0];
            if ($party['kind'] === 'rep') {
                foreach (FawryLedger::repPartyBalances($pdo) as $rb) {
                    if ($rb['party_id'] === $partyId) {
                        $repBal = ['advance' => $rb['advance'], 'debt' => $rb['debt']];
                    }
                }
            }
            $dSt = $pdo->prepare("
                SELECT kind, COALESCE(SUM(total_amount - paid_amount), 0) AS rem
                FROM fp_debts WHERE party_id = ? AND status = 'open' GROUP BY kind
            ");
            $dSt->execute([$partyId]);
            $recvRem = 0.0;
            $payRem  = 0.0;
            foreach ($dSt->fetchAll() as $dr) {
                if ($dr['kind'] === 'receivable') {
                    $recvRem = fp_r2($dr['rem']);
                } else {
                    $payRem = fp_r2($dr['rem']);
                }
            }
            $openDebtsSt = $pdo->prepare("
                SELECT d.id, d.kind, d.debt_date, d.description, d.total_amount, d.paid_amount,
                       (d.total_amount - d.paid_amount) AS remaining, e.entry_no
                FROM fp_debts d
                LEFT JOIN fp_journal_entries e ON e.id = d.entry_id
                WHERE d.party_id = ? AND d.status = 'open'
                ORDER BY d.id ASC
            ");
            $openDebtsSt->execute([$partyId]);
            $openDebts = $openDebtsSt->fetchAll();
            foreach ($openDebts as &$od) {
                $od['id'] = (int) $od['id'];
                $od['total_amount'] = (float) $od['total_amount'];
                $od['paid_amount']  = (float) $od['paid_amount'];
                $od['remaining']    = max(0.0, fp_r2($od['remaining']));
            }
            unset($od);

            fp_json([
                'ok'              => true,
                'party'           => $party,
                'range'           => ['from' => $from, 'to' => $to, 'include_voided' => $includeVoided],
                'opening_balance' => $openingBal,
                'total_debit'     => $totDebit,
                'total_credit'    => $totCredit,
                'closing_balance' => $running,
                'rep_advance'     => $repBal['advance'],
                'rep_debt'        => $repBal['debt'],
                'recv_remaining'  => $recvRem,
                'pay_remaining'   => $payRem,
                'open_debts'      => $openDebts,
                'entries'         => $rows,
            ]);
        }

        case 'party_create': {
            $body = fp_request_body();
            $kind = in_array($body['kind'] ?? '', ['rep', 'customer', 'vendor'], true) ? (string) $body['kind'] : 'rep';
            if ($kind !== 'rep') {
                fp_require_role('owner', $user);
            }
            $name  = trim((string) ($body['name'] ?? ''));
            $phone = trim((string) ($body['phone'] ?? ''));
            $id    = FawryLedger::findOrCreateParty($pdo, $name, $phone, $kind);
            fp_json(['ok' => true, 'party_id' => $id]);
        }

        case 'debt_create': {
            $body = fp_request_body();
            if (($body['kind'] ?? '') === 'payable' && !$isOwner) {
                fp_json(['ok' => false, 'error' => 'إضافة دين جديد علينا خاصة بحساب المالك فقط.'], 403);
            }
            $res = FawryLedger::createManualDebt($pdo, $body, $user);
            fp_json(['ok' => true, 'result' => $res]);
        }

        // ─────────────────────────────────────────────
        // Operations Log (Staff forced to TODAY!)
        // ─────────────────────────────────────────────
        case 'log_list': {
            $dateMode = $isOwner ? (string) ($_GET['date_mode'] ?? 'today') : 'today';
            $cat = (string) ($_GET['cat'] ?? 'all');
            $q = trim((string) ($_GET['q'] ?? ''));
            $from = (string) ($_GET['from'] ?? '');
            $to   = (string) ($_GET['to'] ?? '');

            $where = ['e.is_opening = 0'];
            $params = [];

            if (!$isOwner) {
                $where[] = 'e.entry_date = ?';
                $where[] = "e.ref_type <> 'reversal'";
                $params[] = fp_today();
            } else {
                $ym = date('Y-m');
                if ($dateMode === 'today') {
                    $where[] = 'e.entry_date = ?';
                    $params[] = fp_today();
                } elseif ($dateMode === 'first10') {
                    $where[] = 'e.entry_date BETWEEN ? AND ?';
                    $params[] = "{$ym}-01";
                    $params[] = "{$ym}-10";
                } elseif ($dateMode === 'month') {
                    $where[] = 'e.entry_date BETWEEN ? AND ?';
                    $params[] = "{$ym}-01";
                    $params[] = fp_today();
                } elseif ($dateMode === 'custom' && $from !== '' && $to !== '') {
                    $where[] = 'e.entry_date BETWEEN ? AND ?';
                    $params[] = min($from, $to);
                    $params[] = max($from, $to);
                }
            }

            if ($cat !== 'all') {
                if ($cat === 'credit') {
                    $where[] = "(e.is_credit = 1 OR e.ui_cat = 'debt')";
                } elseif ($cat === 'edited' && $isOwner) {
                    $where[] = 'e.edited_at IS NOT NULL';
                } elseif ($cat !== 'edited') {
                    $where[] = 'e.ui_cat = ?';
                    $params[] = $cat;
                }
            }

            if ($q !== '') {
                $like = '%' . $q . '%';
                $where[] = '(e.entry_no LIKE ? OR e.description LIKE ? OR e.notes LIKE ? OR p.name LIKE ? OR CAST(e.cost_amount AS CHAR) LIKE ? OR eu.display_name LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like, $like);
            }

            $staffCanEdit = fp_get_setting($pdo, 'staff_can_edit_today', '1') === '1';
            $sql = "
                SELECT e.id, e.entry_no, e.entry_date, LEFT(e.entry_time, 5) AS entry_time,
                       e.ref_type, e.ui_cat, e.primary_account_id, e.secondary_account_id,
                       e.service_id, e.expense_account_id, e.fee_mode, e.is_opening,
                       e.cost_amount, e.sale_amount,
                       e.profit_cash, e.profit_bal, e.profit_credit, e.expense_amount,
                       e.is_credit, e.description, e.notes, e.status,
                       e.reversed_entry_id, e.replaces_entry_id,
                       e.created_at, e.edited_at, e.edit_log,
                       a.short_name AS acc_short, g.name AS group_name, g.color AS group_color,
                       p.name AS party_name, u.display_name AS user_name,
                       eu.display_name AS editor_name, pe.entry_no AS replaces_entry_no
                FROM fp_journal_entries e
                LEFT JOIN fp_accounts a ON a.id = e.primary_account_id
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_parties p ON p.id = e.party_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                LEFT JOIN fp_users eu ON eu.id = e.edited_by
                LEFT JOIN fp_journal_entries pe ON pe.id = e.replaces_entry_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY e.entry_date DESC, e.id DESC
                LIMIT 250
            ";
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $rows = fp_attach_line_summaries($pdo, $st->fetchAll());
            foreach ($rows as &$r) {
                $r['can_edit'] = FawryLedger::canEditEntry($r, $user, $staffCanEdit);
            }
            unset($r);
            fp_json(['ok' => true, 'rows' => $rows, 'date_mode' => $dateMode]);
        }

        case 'daily_sheet': {
            $today = fp_today();
            $reqDate = trim((string) ($_GET['date'] ?? $today));
            if (!$isOwner || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reqDate)) {
                $date = $today;
            } else {
                $dtCheck = DateTime::createFromFormat('Y-m-d', $reqDate);
                $date = ($dtCheck && $dtCheck->format('Y-m-d') === $reqDate) ? $reqDate : $today;
            }
            $showVoided = $isOwner && !empty($_GET['show_voided']);

            // All operational asset accounts (cash + machines + wallets — 100% dynamic)
            $accs = $pdo->query("
                SELECT id, slug, name, short_name, ui_group, sort_order
                FROM fp_accounts
                WHERE is_group = 0 AND type = 'asset' AND ui_group NOT IN ('recv','group')
                ORDER BY (slug = 'cash') DESC, sort_order ASC, id ASC
            ")->fetchAll();
            $accMap = [];
            $cashAccId = 0;
            foreach ($accs as $a) {
                $aid = (int) $a['id'];
                if ($a['slug'] === 'cash') {
                    $cashAccId = $aid;
                }
                $accMap[$aid] = [
                    'id'         => $aid,
                    'slug'       => (string) $a['slug'],
                    'name'       => (string) $a['name'],
                    'short_name' => (string) $a['short_name'],
                    'ui_group'   => (string) $a['ui_group'],
                    'open_bal'   => 0.0,
                    'total_in'   => 0.0,
                    'total_out'  => 0.0,
                    'net'        => 0.0,
                    'close_bal'  => 0.0,
                    'ops_count'  => 0,
                ];
            }

            // Opening balance for each account before this day (including opening/adjust entries on this day)
            $stOpen = $pdo->prepare("
                SELECT l.account_id, COALESCE(SUM(l.debit - l.credit), 0) AS bal
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                WHERE e.entry_date < ? OR (e.entry_date = ? AND e.is_opening = 1)
                GROUP BY l.account_id
            ");
            $stOpen->execute([$date, $date]);
            foreach ($stOpen->fetchAll() as $or) {
                $aid = (int) $or['account_id'];
                if (isset($accMap[$aid])) {
                    $accMap[$aid]['open_bal'] = fp_r2($or['bal']);
                }
            }

            // Reconcile same-day opening entries separately so user sees if they adjusted/opened balances on this day
            $stOpenAdj = $pdo->prepare("
                SELECT e.id, LEFT(e.entry_time, 5) AS entry_time, e.ref_type, e.description, e.cost_amount
                FROM fp_journal_entries e
                WHERE e.entry_date = ? AND e.is_opening = 1 AND e.status = 'posted'
                ORDER BY e.id ASC
            ");
            $stOpenAdj->execute([$date]);
            $openingNotes = $stOpenAdj->fetchAll();

            // Fetch ALL non-opening journal entries on this date (with reversal date info for exact same-day void cancellation)
            $staffCanEdit = fp_get_setting($pdo, 'staff_can_edit_today', '1') === '1';
            $stEnt = $pdo->prepare("
                SELECT e.id, e.entry_no, e.entry_date, LEFT(e.entry_time, 5) AS entry_time,
                       e.ref_type, e.ui_cat, e.primary_account_id, e.secondary_account_id,
                       e.service_id, e.expense_account_id, e.fee_mode, e.is_opening,
                       e.cost_amount, e.sale_amount,
                       e.profit_cash, e.profit_bal, e.profit_credit, e.expense_amount,
                       e.is_credit, e.description, e.notes, e.status,
                       e.reversed_entry_id, e.replaces_entry_id,
                       e.created_at, e.edited_at, e.edit_log,
                       orig.entry_date AS orig_entry_date,
                       rev.entry_date AS rev_entry_date,
                       a.short_name AS acc_short,
                       g.name AS group_name,
                       s.name AS service_name,
                       p.name AS party_name,
                       u.display_name AS user_name,
                       eu.display_name AS editor_name
                FROM fp_journal_entries e
                LEFT JOIN fp_journal_entries orig ON orig.id = e.reversed_entry_id
                LEFT JOIN fp_journal_entries rev ON rev.reversed_entry_id = e.id
                LEFT JOIN fp_accounts a ON a.id = e.primary_account_id
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_services s ON s.id = e.service_id
                LEFT JOIN fp_parties p ON p.id = e.party_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                LEFT JOIN fp_users eu ON eu.id = e.edited_by
                WHERE e.entry_date = ? AND e.is_opening = 0
                ORDER BY e.id DESC
            ");
            $stEnt->execute([$date]);
            $allDayEntries = fp_attach_line_summaries($pdo, $stEnt->fetchAll());

            // Fetch raw lines for all non-opening entries on this date to compute exact per-entry & per-account in/out
            $linesByEntry = [];
            if (!empty($allDayEntries)) {
                $eids = array_map(fn($r) => (int) $r['id'], $allDayEntries);
                $ph = implode(',', array_fill(0, count($eids), '?'));
                $stLines = $pdo->prepare("
                    SELECT l.entry_id, l.account_id, a.slug, a.short_name, a.ui_group, a.type, l.debit, l.credit
                    FROM fp_journal_lines l
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE l.entry_id IN ({$ph}) AND a.is_group = 0
                ");
                $stLines->execute($eids);
                foreach ($stLines->fetchAll() as $ln) {
                    $linesByEntry[(int) $ln['entry_id']][] = $ln;
                }
            }

            $kindLabels = [
                'service'         => 'خدمة / بيع',
                'service_credit'  => 'خدمة آجل',
                'topup'           => 'شحن رصيد',
                'transfer'        => 'تحويل بين الحسابات',
                'direct_transfer' => 'تحويل مباشر',
                'eod_settle'      => 'تصفية / تحويل آخر اليوم',
                'commission_pull' => 'سحب عمولات للدرج',
                'expense'         => 'مصروف محل',
                'capital_deposit' => 'إيداع رأس مال',
                'owner_draw'      => 'مسحوبات مالك',
                'owner_withdraw'  => 'مسحوبات مالك',
                'debt_create'     => 'تسجيل آجل / دين',
                'debt_settle'     => 'تحصيل / سداد',
                'debt_collect'    => 'تحصيل آجل',
                'debt_repay'      => 'سداد دين',
                'manual_recv'     => 'تسجيل مستحق لنا',
                'manual_pay'      => 'تسجيل دين / أمانة علينا',
                'rep_credit'      => 'شحن آجل من مندوب',
                'rep_pay'         => 'سداد مندوب',
                'rep_advance'     => 'مقدم لمندوب',
                'rep_use_advance' => 'استلام شحن بمقدم',
                'balance_adjust'  => 'ضبط رصيد',
                'adjusting_entry' => 'قيد تسوية',
                'reversal'        => 'إلغاء عملية سابقة',
            ];

            $profitCash = 0.0;
            $profitBal  = 0.0;
            $profitCred = 0.0;
            $expensesTot = 0.0;
            $salesVol = 0.0;
            $opsCount = 0;
            $servicesCount = 0;
            $voidedCount = 0;
            $balInTotal = 0.0;
            $balOutTotal = 0.0;

            $creditGiven = 0.0;
            $creditCollected = 0.0;
            $debtAdded = 0.0;
            $debtPaid = 0.0;
            $byService = [];
            $cashOutBreak = ['expenses' => 0.0, 'rep_pay' => 0.0, 'topup_or_service' => 0.0, 'other' => 0.0];
            $cashInBreak  = ['services' => 0.0, 'collections' => 0.0, 'capital' => 0.0, 'other' => 0.0];

            $displayRows = [];
            $accOpSeen = [];

            foreach ($allDayEntries as $e) {
                $eid = (int) $e['id'];
                $ref = (string) $e['ref_type'];
                $status = (string) $e['status'];
                $isSameDayVoid = ($status === 'voided' && ($e['rev_entry_date'] ?? '') === $date)
                              || ($ref === 'reversal' && ($e['orig_entry_date'] ?? '') === $date);

                $eCashIn = 0.0;
                $eCashOut = 0.0;
                $eBalIn = 0.0;
                $eBalOut = 0.0;

                foreach ($linesByEntry[$eid] ?? [] as $ln) {
                    $aid = (int) $ln['account_id'];
                    $d = (float) $ln['debit'];
                    $c = (float) $ln['credit'];
                    $slug = (string) $ln['slug'];
                    if ($aid === $cashAccId) {
                        $eCashIn  = fp_r2($eCashIn + $d);
                        $eCashOut = fp_r2($eCashOut + $c);
                    } elseif (isset($accMap[$aid])) {
                        $eBalIn  = fp_r2($eBalIn + $d);
                        $eBalOut = fp_r2($eBalOut + $c);
                    }

                    if (!$isSameDayVoid && isset($accMap[$aid])) {
                        $accMap[$aid]['total_in']  = fp_r2($accMap[$aid]['total_in'] + $d);
                        $accMap[$aid]['total_out'] = fp_r2($accMap[$aid]['total_out'] + $c);
                        if (($d > 0 || $c > 0) && empty($accOpSeen[$aid][$eid])) {
                            $accOpSeen[$aid][$eid] = true;
                            $accMap[$aid]['ops_count']++;
                        }
                    }

                    if (!$isSameDayVoid && $status === 'posted' && $ref !== 'reversal') {
                        if (in_array($slug, ['cust_recv', 'rep_advance'], true)) {
                            $creditGiven     = fp_r2($creditGiven + $d);
                            $creditCollected = fp_r2($creditCollected + $c);
                        } elseif (in_array($slug, ['rep_debt', 'other_pay'], true)) {
                            $debtAdded = fp_r2($debtAdded + $c);
                            $debtPaid  = fp_r2($debtPaid + $d);
                        }
                    }
                }

                if ($isSameDayVoid) {
                    if ($status === 'voided') {
                        $voidedCount++;
                    }
                    if (!$showVoided || $ref === 'reversal') {
                        continue;
                    }
                } elseif ($status === 'posted' && $ref !== 'reversal') {
                    $opsCount++;
                    $pTot = fp_r2($e['profit_cash'] + $e['profit_bal'] + $e['profit_credit']);
                    $profitCash  = fp_r2($profitCash + $e['profit_cash']);
                    $profitBal   = fp_r2($profitBal + $e['profit_bal']);
                    $profitCred  = fp_r2($profitCred + $e['profit_credit']);
                    $expensesTot = fp_r2($expensesTot + $e['expense_amount']);
                    $balInTotal  = fp_r2($balInTotal + $eBalIn);
                    $balOutTotal = fp_r2($balOutTotal + $eBalOut);

                    if (in_array($ref, ['service', 'service_credit'], true)) {
                        $servicesCount++;
                        $vol = (float) $e['cost_amount'];
                        $salesVol = fp_r2($salesVol + $vol);
                        $sKey = (string) ($e['service_name'] ?: $e['description']);
                        if (!isset($byService[$sKey])) {
                            $byService[$sKey] = ['name' => $sKey, 'cnt' => 0, 'volume' => 0.0, 'profit' => 0.0];
                        }
                        $byService[$sKey]['cnt']++;
                        $byService[$sKey]['volume'] = fp_r2($byService[$sKey]['volume'] + $vol);
                        $byService[$sKey]['profit'] = fp_r2($byService[$sKey]['profit'] + $pTot);
                    }

                    // Cash in breakdown
                    if ($eCashIn > 0) {
                        if (in_array($ref, ['service', 'service_credit'], true)) {
                            $cashInBreak['services'] = fp_r2($cashInBreak['services'] + $eCashIn);
                        } elseif (in_array($ref, ['debt_collect', 'debt_settle'], true)) {
                            $cashInBreak['collections'] = fp_r2($cashInBreak['collections'] + $eCashIn);
                        } elseif ($ref === 'capital_deposit') {
                            $cashInBreak['capital'] = fp_r2($cashInBreak['capital'] + $eCashIn);
                        } else {
                            $cashInBreak['other'] = fp_r2($cashInBreak['other'] + $eCashIn);
                        }
                    }
                    // Cash out breakdown
                    if ($eCashOut > 0) {
                        if ($ref === 'expense') {
                            $cashOutBreak['expenses'] = fp_r2($cashOutBreak['expenses'] + $eCashOut);
                        } elseif (in_array($ref, ['rep_pay', 'rep_advance', 'debt_repay', 'debt_settle'], true)) {
                            $cashOutBreak['rep_pay'] = fp_r2($cashOutBreak['rep_pay'] + $eCashOut);
                        } elseif (in_array($ref, ['service', 'service_credit', 'topup'], true)) {
                            $cashOutBreak['topup_or_service'] = fp_r2($cashOutBreak['topup_or_service'] + $eCashOut);
                        } else {
                            $cashOutBreak['other'] = fp_r2($cashOutBreak['other'] + $eCashOut);
                        }
                    }
                } elseif ($ref === 'reversal') {
                    // Cross-day reversal still adjusts balances & shows clearly
                    if (!$isOwner) {
                        continue;
                    }
                    $balInTotal  = fp_r2($balInTotal + $eBalIn);
                    $balOutTotal = fp_r2($balOutTotal + $eBalOut);
                }

                $pTot = fp_r2($e['profit_cash'] + $e['profit_bal'] + $e['profit_credit']);
                $pWhere = $e['profit_cash'] > 0 ? 'كاش' : ($e['profit_bal'] > 0 ? 'رصيد' : ($e['profit_credit'] > 0 ? 'آجل' : ''));

                $tags = [];
                if ($eCashIn > 0 || $eBalIn > 0) $tags[] = 'in';
                if ($eCashOut > 0 || $eBalOut > 0) $tags[] = 'out';
                if ($pTot > 0) $tags[] = 'profit';
                if (in_array($ref, ['expense', 'rep_pay', 'owner_draw', 'owner_withdraw', 'debt_repay'], true) || ($ref === 'debt_settle' && $eCashOut > 0)) $tags[] = 'outflow';
                if ($e['is_credit'] || in_array($ref, ['service_credit', 'debt_create', 'debt_settle', 'debt_collect', 'debt_repay', 'manual_recv', 'manual_pay', 'rep_credit', 'rep_pay', 'rep_advance', 'rep_use_advance'], true)) $tags[] = 'credit';
                if (in_array($ref, ['transfer', 'direct_transfer', 'eod_settle', 'topup', 'commission_pull'], true)) $tags[] = 'transfer';

                $displayRows[] = [
                    'id'             => $eid,
                    'entry_no'       => (string) $e['entry_no'],
                    'entry_time'     => (string) $e['entry_time'],
                    'ref_type'       => $ref,
                    'kind_label'     => $kindLabels[$ref] ?? 'عملية',
                    'ui_cat'         => (string) $e['ui_cat'],
                    'description'    => (string) $e['description'],
                    'notes'          => (string) ($e['notes'] ?? ''),
                    'party_name'     => (string) ($e['party_name'] ?? ''),
                    'acc_short'      => (string) ($e['acc_short'] ?? ''),
                    'cost_amount'    => $e['cost_amount'],
                    'sale_amount'    => $e['sale_amount'],
                    'cash_in'        => $eCashIn,
                    'cash_out'       => $eCashOut,
                    'bal_in'         => $eBalIn,
                    'bal_out'        => $eBalOut,
                    'profit_total'   => $pTot,
                    'profit_where'   => $pWhere,
                    'expense_amount' => $e['expense_amount'],
                    'is_credit'      => $e['is_credit'],
                    'status'         => $status,
                    'is_voided'      => $status === 'voided',
                    'user_name'      => (string) ($e['user_name'] ?? ''),
                    'editor_name'    => (string) ($e['editor_name'] ?? ''),
                    'edited_at'      => $e['edited_at'],
                    'can_edit'       => FawryLedger::canEditEntry($e, $user, $staffCanEdit),
                    'effects'        => $e['effects'],
                    'tags'           => $tags,
                ];
            }

            // Finalize per-account close_bal and filter to active/non-zero accounts
            $accountRows = [];
            $cashSummary = ['open' => 0.0, 'in' => 0.0, 'out' => 0.0, 'net' => 0.0, 'close' => 0.0];
            foreach ($accMap as $a) {
                $a['net'] = fp_r2($a['total_in'] - $a['total_out']);
                $a['close_bal'] = fp_r2($a['open_bal'] + $a['net']);
                if ($a['id'] === $cashAccId) {
                    $cashSummary = [
                        'open'  => $a['open_bal'],
                        'in'    => $a['total_in'],
                        'out'   => $a['total_out'],
                        'net'   => $a['net'],
                        'close' => $a['close_bal'],
                    ];
                }
                if ($a['id'] === $cashAccId || abs($a['open_bal']) > 0.005 || abs($a['total_in']) > 0.005 || abs($a['total_out']) > 0.005 || abs($a['close_bal']) > 0.005) {
                    $accountRows[] = $a;
                }
            }

            $byServiceList = array_values($byService);
            usort($byServiceList, fn($a, $b) => ($b['profit'] <=> $a['profit']) ?: ($b['cnt'] <=> $a['cnt']));

            // Recent active dates for 1-click day hopping (owner only)
            $activeDates = [];
            if ($isOwner) {
                $activeDates = $pdo->query("
                    SELECT entry_date AS dt, COUNT(*) AS cnt
                    FROM fp_journal_entries
                    WHERE is_opening = 0 AND status = 'posted' AND ref_type <> 'reversal'
                    GROUP BY entry_date
                    ORDER BY entry_date DESC
                    LIMIT 12
                ")->fetchAll();
                foreach ($activeDates as &$ad) {
                    $ad['cnt'] = (int) $ad['cnt'];
                }
                unset($ad);
            }

            $profitTotal = fp_r2($profitCash + $profitBal + $profitCred);
            fp_json([
                'ok'            => true,
                'date'          => $date,
                'today'         => $today,
                'is_today'      => $date === $today,
                'can_browse'    => $isOwner,
                'ops_count'     => $opsCount,
                'services_count'=> $servicesCount,
                'voided_count'  => $voidedCount,
                'sales_volume'  => $salesVol,
                'cash'          => $cashSummary,
                'cash_in_break' => $cashInBreak,
                'cash_out_break'=> $cashOutBreak,
                'bal_in_total'  => $balInTotal,
                'bal_out_total' => $balOutTotal,
                'profit'        => [
                    'cash'   => $profitCash,
                    'bal'    => $profitBal,
                    'credit' => $profitCred,
                    'total'  => $profitTotal,
                    'expenses' => $expensesTot,
                    'net'    => fp_r2($profitTotal - $expensesTot),
                ],
                'debts_today'   => [
                    'credit_given'     => $creditGiven,
                    'credit_collected' => $creditCollected,
                    'debt_added'       => $debtAdded,
                    'debt_paid'        => $debtPaid,
                ],
                'accounts'      => $accountRows,
                'by_service'    => $byServiceList,
                'opening_notes' => $openingNotes,
                'entries'       => $displayRows,
                'active_dates'  => $activeDates,
            ]);
        }

        case 'entry_details': {
            $id = (int) ($_GET['id'] ?? 0);
            $st = $pdo->prepare("
                SELECT e.*, p.name AS party_name, p.phone AS party_phone,
                       u.display_name AS user_name, eu.display_name AS editor_name,
                       g.name AS group_name, pe.entry_no AS replaces_entry_no
                FROM fp_journal_entries e
                LEFT JOIN fp_parties p ON p.id = e.party_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                LEFT JOIN fp_users eu ON eu.id = e.edited_by
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_journal_entries pe ON pe.id = e.replaces_entry_id
                WHERE e.id = ? LIMIT 1
            ");
            $st->execute([$id]);
            $entry = $st->fetch();
            if (!$entry) {
                fp_json(['ok' => false, 'error' => 'القيد غير موجود.'], 404);
            }
            if (!$isOwner && $entry['entry_date'] !== fp_today()) {
                fp_json(['ok' => false, 'error' => 'غير مصرح بعرض قيود أيام سابقة.'], 403);
            }
            $dp = $pdo->prepare("SELECT COALESCE(paid_amount, 0) FROM fp_debts WHERE entry_id = ? AND status <> 'voided' LIMIT 1");
            $dp->execute([$id]);
            $entry['debt_paid_amount'] = (float) ($dp->fetchColumn() ?: 0);
            $staffCanEdit = fp_get_setting($pdo, 'staff_can_edit_today', '1') === '1';
            $entry['can_edit'] = FawryLedger::canEditEntry($entry, $user, $staffCanEdit);

            $lSt = $pdo->prepare("
                SELECT l.id, l.account_id, l.debit, l.credit, l.line_note,
                       a.code, a.name AS account_name, a.short_name, a.type, p.name AS party_name
                FROM fp_journal_lines l
                JOIN fp_accounts a ON a.id = l.account_id
                LEFT JOIN fp_parties p ON p.id = l.party_id
                WHERE l.entry_id = ?
                ORDER BY (l.debit > 0) DESC, l.id ASC
            ");
            $lSt->execute([$id]);
            fp_json(['ok' => true, 'entry' => $entry, 'lines' => $lSt->fetchAll()]);
        }

        // ─────────────────────────────────────────────
        // Edit Entry (with full who/when/what audit trail)
        // ─────────────────────────────────────────────
        case 'edit_entry': {
            if ($method !== 'POST') {
                fp_json(['ok' => false, 'error' => 'Method not allowed'], 405);
            }
            $body = fp_request_body();
            $entryId = (int) ($body['entry_id'] ?? 0);
            $st = $pdo->prepare('SELECT id, entry_date, ref_type, status, is_opening FROM fp_journal_entries WHERE id = ? LIMIT 1');
            $st->execute([$entryId]);
            $target = $st->fetch();
            if (!$target) {
                fp_json(['ok' => false, 'error' => 'العملية غير موجودة.'], 404);
            }
            $staffCanEdit = fp_get_setting($pdo, 'staff_can_edit_today', '1') === '1';
            if (!FawryLedger::canEditEntry($target, $user, $staffCanEdit)) {
                $msg = $isOwner
                    ? 'لا يمكن تعديل هذا القيد (ملغي أو افتتاحي أو قيد عكسي).'
                    : 'غير مصرح لك بتعديل هذه العملية.';
                fp_json(['ok' => false, 'error' => $msg], $isOwner ? 422 : 403);
            }
            $res = FawryLedger::editEntry($pdo, $entryId, $body, $user);
            fp_mark_req_done($body);
            fp_json(['ok' => true, 'result' => $res]);
        }

        // ─────────────────────────────────────────────
        // OWNER-ONLY: Void (Reversal Entry)
        // ─────────────────────────────────────────────
        case 'void_entry': {
            fp_require_owner($pdo);
            $body = fp_request_body();
            $rk = !empty($body['request_key']) ? (string) $body['request_key'] : null;
            $res = FawryLedger::voidEntry($pdo, (int) ($body['entry_id'] ?? 0), $user, '', false, $rk);
            fp_mark_req_done($body);
            fp_json(['ok' => true, 'result' => $res]);
        }

        // ─────────────────────────────────────────────
        // OWNER-ONLY: Reports powered by SQL over fp_journal_lines
        // ─────────────────────────────────────────────
        case 'reports': {
            fp_require_owner($pdo);
            $period = (string) ($_GET['period'] ?? '7');
            $ym = date('Y-m');
            $today = fp_today();

            if ($period === 'today') {
                $from = $today; $to = $today; $days = 1; $title = 'النهارده';
            } elseif ($period === 'first10') {
                $from = "{$ym}-01"; $to = "{$ym}-10"; $days = 10; $title = 'أول 10 أيام من الشهر';
            } elseif ($period === 'month') {
                $from = "{$ym}-01"; $to = $today; $days = max(1, (int) date('j')); $title = 'الشهر الحالي';
            } elseif ($period === 'all') {
                $firstDt = (string) ($pdo->query('SELECT MIN(entry_date) FROM fp_journal_entries')->fetchColumn() ?: $today);
                $from = min($firstDt, $today); $to = $today;
                $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
                $title = 'منذ البداية حتى اليوم';
            } elseif ($period === 'custom') {
                $f = (string) ($_GET['from'] ?? date('Y-m-d', strtotime('-6 days')));
                $t = (string) ($_GET['to'] ?? $today);
                $from = min($f, $t); $to = max($f, $t);
                $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
                $title = "{$from} ← {$to}";
            } else {
                $n = max(1, min(365, (int) $period ?: 7));
                $from = date('Y-m-d', strtotime('-' . ($n - 1) . ' days'));
                $to = $today; $days = $n; $title = "آخر {$n} أيام";
            }

            $prevFrom = date('Y-m-d', strtotime($from . " -{$days} days"));
            $prevTo   = date('Y-m-d', strtotime($from . ' -1 day'));

            $filterTool    = trim((string) ($_GET['tool'] ?? 'all'));
            $filterGroupId = (int) ($_GET['group_id'] ?? 0);
            $eFilterSql    = '';
            $eFilterParams = [];
            if ($filterTool !== '' && $filterTool !== 'all') {
                $eFilterSql .= ' AND e.ui_cat = ?';
                $eFilterParams[] = $filterTool;
            }
            if ($filterGroupId > 0) {
                $eFilterSql .= ' AND e.group_id = ?';
                $eFilterParams[] = $filterGroupId;
            }

            // Exact revenue & expense from double-entry journal lines!
            $revExp = function (string $d1, string $d2) use ($pdo, $eFilterSql, $eFilterParams): array {
                $st = $pdo->prepare("
                    SELECT a.type, COALESCE(SUM(l.debit),0) AS sd, COALESCE(SUM(l.credit),0) AS sc
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE e.entry_date BETWEEN ? AND ? AND a.type IN ('revenue','expense') {$eFilterSql}
                    GROUP BY a.type
                ");
                $st->execute([$d1, $d2, ...$eFilterParams]);
                $rev = 0.0; $exp = 0.0;
                foreach ($st->fetchAll() as $r) {
                    if ($r['type'] === 'revenue') $rev = fp_r2((float) $r['sc'] - (float) $r['sd']);
                    if ($r['type'] === 'expense') $exp = fp_r2((float) $r['sd'] - (float) $r['sc']);
                }
                return ['rev' => $rev, 'exp' => $exp, 'net' => fp_r2($rev - $exp)];
            };
            $curRE  = $revExp($from, $to);
            $prevRE = $revExp($prevFrom, $prevTo);

            // Header KPIs (cash/balance/credit profit split + operational service volume + ops count)
            $hdrStats = function (string $d1, string $d2) use ($pdo, $eFilterSql, $eFilterParams): array {
                $st = $pdo->prepare("
                    SELECT COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN 1 ELSE 0 END), 0) AS cnt,
                           COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN e.cost_amount ELSE 0 END), 0) AS vol,
                           COALESCE(SUM(e.profit_cash),0) AS p_cash,
                           COALESCE(SUM(e.profit_bal),0) AS p_bal,
                           COALESCE(SUM(e.profit_credit),0) AS p_cred
                    FROM fp_journal_entries e
                    WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0 {$eFilterSql}
                ");
                $st->execute([$d1, $d2, ...$eFilterParams]);
                $r = $st->fetch();
                return [
                    'cnt'    => (int) $r['cnt'],
                    'vol'    => fp_r2($r['vol']),
                    'p_cash' => fp_r2($r['p_cash']),
                    'p_bal'  => fp_r2($r['p_bal']),
                    'p_cred' => fp_r2($r['p_cred']),
                ];
            };
            $curH  = $hdrStats($from, $to);
            $prevH = $hdrStats($prevFrom, $prevTo);

            // Revenue grouped by Revenue Account / Dynamic Group directly from fp_journal_lines!
            $grpSt = $pdo->prepare("
                SELECT a.id, a.code, COALESCE(g.name, a.short_name) AS name, COALESCE(g.color, 'blue') AS color,
                       COUNT(DISTINCT CASE WHEN e.status='posted' AND e.ref_type<>'reversal' THEN e.id END) AS cnt,
                       COALESCE(SUM(l.credit - l.debit), 0) AS total
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                JOIN fp_accounts a ON a.id = l.account_id
                LEFT JOIN fp_service_groups g ON g.revenue_account_id = a.id
                WHERE e.entry_date BETWEEN ? AND ? AND a.type = 'revenue' {$eFilterSql}
                GROUP BY a.id, a.code, g.name, g.color, a.short_name
                HAVING total > 0
                ORDER BY total DESC
            ");
            $grpSt->execute([$from, $to, ...$eFilterParams]);
            $byGroup = $grpSt->fetchAll();

            // Expenses grouped by Expense Account directly from fp_journal_lines!
            $expSt = $pdo->prepare("
                SELECT a.code, a.short_name AS name,
                       COUNT(DISTINCT CASE WHEN e.status='posted' AND e.ref_type<>'reversal' THEN e.id END) AS cnt,
                       COALESCE(SUM(l.debit - l.credit), 0) AS total
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                JOIN fp_accounts a ON a.id = l.account_id
                WHERE e.entry_date BETWEEN ? AND ? AND a.type = 'expense' {$eFilterSql}
                GROUP BY a.id, a.code, a.short_name
                HAVING total > 0
                ORDER BY total DESC
            ");
            $expSt->execute([$from, $to, ...$eFilterParams]);
            $byExpense = $expSt->fetchAll();

            // Profit by Service (full detail)
            $srvSt = $pdo->prepare("
                SELECT COALESCE(s.id, 0) AS service_id, COALESCE(s.name, e.description) AS name,
                       COALESCE(g.name, 'عام') AS group_name, e.ui_cat,
                       COUNT(*) AS cnt,
                       COALESCE(SUM(e.cost_amount),0) AS total_cost,
                       COALESCE(SUM(e.sale_amount),0) AS total_sale,
                       COALESCE(SUM(e.profit_cash),0) AS p_cash,
                       COALESCE(SUM(e.profit_bal),0) AS p_bal,
                       COALESCE(SUM(e.profit_credit),0) AS p_cred,
                       COALESCE(SUM(e.profit_amount),0) AS total
                FROM fp_journal_entries e
                LEFT JOIN fp_services s ON s.id = e.service_id
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.profit_amount > 0 {$eFilterSql}
                GROUP BY service_id, name, group_name, e.ui_cat
                ORDER BY total DESC
                LIMIT 50
            ");
            $srvSt->execute([$from, $to, ...$eFilterParams]);
            $byService = $srvSt->fetchAll();

            // Profit by Tool / UI Category (with volume + cash/bal/credit split)
            $catSt = $pdo->prepare("
                SELECT e.ui_cat AS cat,
                       COALESCE(t.name, e.ui_cat) AS name,
                       COALESCE(t.color, 'blue') AS color,
                       COUNT(*) AS cnt,
                       COALESCE(SUM(e.sale_amount),0) AS vol,
                       COALESCE(SUM(e.profit_cash),0) AS p_cash,
                       COALESCE(SUM(e.profit_bal),0) AS p_bal,
                       COALESCE(SUM(e.profit_credit),0) AS p_cred,
                       COALESCE(SUM(e.profit_amount),0) AS total
                FROM fp_journal_entries e
                LEFT JOIN fp_tools t ON t.slug = e.ui_cat
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.profit_amount > 0 {$eFilterSql}
                GROUP BY e.ui_cat, t.name, t.color
                ORDER BY total DESC
            ");
            $catSt->execute([$from, $to, ...$eFilterParams]);
            $byCat = $catSt->fetchAll();

            // Profit by Sub-Account (which specific machine account / wallet earned profit)
            $pAccSt = $pdo->prepare("
                SELECT a.id, a.code, a.short_name AS name, a.ui_group,
                       COALESCE(t.color, 'blue') AS color,
                       COUNT(*) AS cnt,
                       COALESCE(SUM(e.sale_amount),0) AS vol,
                       COALESCE(SUM(e.profit_cash),0) AS p_cash,
                       COALESCE(SUM(e.profit_bal),0) AS p_bal,
                       COALESCE(SUM(e.profit_credit),0) AS p_cred,
                       COALESCE(SUM(e.profit_amount),0) AS total
                FROM fp_journal_entries e
                JOIN fp_accounts a ON a.id = e.primary_account_id
                LEFT JOIN fp_tools t ON t.slug = a.ui_group
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.profit_amount > 0 {$eFilterSql}
                GROUP BY a.id, a.code, a.short_name, a.ui_group, t.color
                ORDER BY total DESC
            ");
            $pAccSt->execute([$from, $to, ...$eFilterParams]);
            $byProfitAcc = $pAccSt->fetchAll();

            // Daily comparison chart (current vs previous period)
            $chartDays = min($days, 31);
            $dailySt = $pdo->prepare("
                SELECT e.entry_date AS dt, COALESCE(SUM(l.credit - l.debit),0) AS rev
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                JOIN fp_accounts a ON a.id = l.account_id
                WHERE e.entry_date BETWEEN ? AND ? AND a.type = 'revenue' {$eFilterSql}
                GROUP BY e.entry_date
            ");
            $dailySt->execute([$prevFrom, $to, ...$eFilterParams]);
            $dailyMap = [];
            foreach ($dailySt->fetchAll() as $dr) {
                $dailyMap[$dr['dt']] = fp_r2($dr['rev']);
            }
            $pairs = [];
            for ($i = 0; $i < $chartDays; $i++) {
                $dNow = date('Y-m-d', strtotime($from . " +{$i} days"));
                $dOld = date('Y-m-d', strtotime($dNow . " -{$days} days"));
                $pairs[] = [
                    'date' => $dNow,
                    'day'  => (int) substr($dNow, 8, 2),
                    'now'  => $dailyMap[$dNow] ?? 0.0,
                    'old'  => $dailyMap[$dOld] ?? 0.0,
                ];
            }

            // Account movements in period (real non-group asset accounts)
            $accMovSt = $pdo->prepare("
                SELECT a.id, a.code, a.short_name, a.ui_group, a.opening_balance, a.balance,
                       COUNT(DISTINCT l.entry_id) AS cnt,
                       COALESCE(SUM(l.debit),0) AS total_in,
                       COALESCE(SUM(l.credit),0) AS total_out
                FROM fp_accounts a
                LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                    AND l.entry_id IN (SELECT id FROM fp_journal_entries WHERE entry_date BETWEEN ? AND ? AND is_opening = 0)
                WHERE a.is_group = 0 AND a.type = 'asset' AND a.ui_group NOT IN ('recv','fixed')
                GROUP BY a.id
                ORDER BY a.sort_order ASC, a.code ASC
            ");
            $accMovSt->execute([$from, $to]);
            $accMovements = $accMovSt->fetchAll();

            // Rep statement (from lines touching 1302 or 2101, labeled with rep party name)
            $repRows = $pdo->query("
                SELECT e.entry_no, e.entry_date, LEFT(e.entry_time,5) AS entry_time, e.description, e.status,
                       a.slug, l.debit, l.credit, l.line_note, COALESCE(p.name, 'مندوب الشحن (فوري)') AS party_name
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                JOIN fp_accounts a ON a.id = l.account_id
                LEFT JOIN fp_parties p ON p.id = COALESCE(l.party_id, e.party_id)
                WHERE a.slug IN ('rep_advance','rep_debt')
                ORDER BY e.id DESC, l.id ASC
                LIMIT 60
            ")->fetchAll();
            $repBalances = FawryLedger::repPartyBalances($pdo);

            $integrity = FawryLedger::verifyIntegrity($pdo);
            $openSum = (float) $pdo->query("SELECT COALESCE(SUM(CASE WHEN type='asset' THEN opening_balance WHEN type='liability' THEN -opening_balance ELSE 0 END),0) FROM fp_accounts WHERE is_group = 0")->fetchColumn();

            // Monthly Capital Growth (كان كام وبقى كام ونسبة النمو كل شهر من واقع القيود)
            $mRows = $pdo->query("
                SELECT DATE_FORMAT(e.entry_date, '%Y-%m') AS ym,
                       COALESCE(SUM(CASE WHEN a.slug = 'capital' THEN (l.credit - l.debit) ELSE 0 END), 0) AS eq_in,
                       COALESCE(SUM(CASE WHEN a.slug = 'drawings' THEN (l.debit - l.credit) ELSE 0 END), 0) AS drawings,
                       COALESCE(SUM(CASE WHEN a.type = 'revenue' THEN (l.credit - l.debit) ELSE 0 END), 0) AS rev,
                       COALESCE(SUM(CASE WHEN a.type = 'expense' THEN (l.debit - l.credit) ELSE 0 END), 0) AS exp,
                       COUNT(DISTINCT CASE WHEN e.is_opening = 0 AND e.status = 'posted' AND e.ref_type IN ('service','service_credit') THEN e.id END) AS ops_cnt
                FROM fp_journal_lines l
                JOIN fp_journal_entries e ON e.id = l.entry_id
                JOIN fp_accounts a ON a.id = l.account_id
                WHERE a.type IN ('equity','revenue','expense')
                GROUP BY ym
                ORDER BY ym ASC
            ")->fetchAll();
            $mMap = [];
            foreach ($mRows as $mr) {
                $mMap[$mr['ym']] = $mr;
            }
            if (!isset($mMap[$ym])) {
                $mMap[$ym] = ['ym' => $ym, 'eq_in' => 0, 'drawings' => 0, 'rev' => 0, 'exp' => 0, 'ops_cnt' => 0];
            }
            ksort($mMap);

            $arMonths = [
                '01'=>'يناير','02'=>'فبراير','03'=>'مارس','04'=>'أبريل','05'=>'مايو','06'=>'يونيو',
                '07'=>'يوليو','08'=>'أغسطس','09'=>'سبتمبر','10'=>'أكتوبر','11'=>'نوفمبر','12'=>'ديسمبر'
            ];
            $runCap = 0.0;
            $monthlyCapital = [];
            foreach ($mMap as $mKey => $mr) {
                $startCap = fp_r2($runCap);
                $eqIn     = fp_r2($mr['eq_in']);
                $drawings = fp_r2($mr['drawings']);
                $rev      = fp_r2($mr['rev']);
                $exp      = fp_r2($mr['exp']);
                $netProf  = fp_r2($rev - $exp);
                $endCap   = fp_r2($startCap + $eqIn - $drawings + $netProf);

                // In the starting month (startCap == 0 & eqIn > 0), measure growth relative to initial funded capital
                $baseCap  = ($startCap == 0.0 && $eqIn > 0.0) ? $eqIn : $startCap;
                $diffCap  = fp_r2($endCap - $baseCap);
                $pct      = $baseCap > 0.0 ? round(($diffCap / $baseCap) * 100, 1) : 0.0;

                [$yy, $mm] = explode('-', $mKey);
                $monthlyCapital[] = [
                    'ym'           => $mKey,
                    'label'        => ($arMonths[$mm] ?? $mm) . ' ' . $yy,
                    'start_cap'    => $startCap,
                    'base_cap'     => $baseCap,
                    'equity_in'    => $eqIn,
                    'drawings'     => $drawings,
                    'revenue'      => $rev,
                    'expense'      => $exp,
                    'net_profit'   => $netProf,
                    'end_cap'      => $endCap,
                    'diff'         => $diffCap,
                    'growth_pct'   => $pct,
                    'ops_cnt'      => (int) $mr['ops_cnt'],
                ];
                $runCap = $endCap;
            }

            // ══════════════════════════════════════════════════════════════
            // 4-Pillar Simplified Analytics (Descriptive / Diagnostic / Predictive / Prescriptive)
            // Computed 100% from real double-entry ledger rows (no hardcoded assumptions).
            // ══════════════════════════════════════════════════════════════
            $repAdvBal = (float) FawryLedger::accountBySlug($pdo, 'rep_advance')['balance'];
            $repDbtBal = (float) FawryLedger::accountBySlug($pdo, 'rep_debt')['balance'];
            $curCap    = (float) ($integrity['capital_by_formula'] ?? 0.0);
            $cashNow   = (float) ($integrity['cash_liquidity'] ?? 0.0);
            $digNow    = (float) ($integrity['digital_balances'] ?? 0.0);
            $recvNow   = (float) ($integrity['receivables'] ?? 0.0);
            $payNow    = (float) ($integrity['payables'] ?? 0.0);
            $totAssets = fp_r2($cashNow + $digNow + $recvNow);

            // Active working days in selected period (service ops + revenue/expenses, excluding pure internal transfers)
            $actSt = $pdo->prepare("
                SELECT e.entry_date AS dt,
                       COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN 1 ELSE 0 END), 0) AS ops,
                       COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit), 0) AS rev,
                       COALESCE(SUM(e.expense_amount), 0) AS exp,
                       COALESCE(SUM(CASE WHEN e.ref_type IN ('service','service_credit') THEN e.cost_amount ELSE 0 END), 0) AS vol
                FROM fp_journal_entries e
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0 {$eFilterSql}
                GROUP BY e.entry_date
                HAVING ops > 0 OR rev > 0 OR exp > 0
                ORDER BY e.entry_date ASC
            ");
            $actSt->execute([$from, $to, ...$eFilterParams]);
            $activeDaysRows = $actSt->fetchAll();
            $activeDayCount = count($activeDaysRows);

            $bestDay = null;
            $lowDay  = null;
            foreach ($activeDaysRows as $ar) {
                $rNet = fp_r2((float) $ar['rev'] - (float) $ar['exp']);
                $item = ['date' => (string) $ar['dt'], 'ops' => (int) $ar['ops'], 'rev' => fp_r2($ar['rev']), 'exp' => fp_r2($ar['exp']), 'net' => $rNet, 'vol' => fp_r2($ar['vol'])];
                if ($bestDay === null || $item['net'] > $bestDay['net'] || ($item['net'] === $bestDay['net'] && $item['ops'] > $bestDay['ops'])) {
                    $bestDay = $item;
                }
                if ($lowDay === null || $item['net'] < $lowDay['net']) {
                    $lowDay = $item;
                }
            }

            $avgPerDay = $activeDayCount > 0 ? fp_r2($curRE['net'] / $activeDayCount) : 0.0;
            $avgRevDay = $activeDayCount > 0 ? fp_r2($curRE['rev'] / $activeDayCount) : 0.0;
            $avgOpsDay = $activeDayCount > 0 ? round($curH['cnt'] / $activeDayCount, 1) : 0.0;
            $profitOpsCnt = 0;
            foreach ($byService as $bs) {
                $profitOpsCnt += (int) $bs['cnt'];
            }
            $avgPerOp = $profitOpsCnt > 0 ? fp_r2($curRE['rev'] / $profitOpsCnt) : ($curH['cnt'] > 0 ? fp_r2($curRE['rev'] / $curH['cnt']) : 0.0);
            $revTotSafe = max(0.01, (float) $curH['p_cash'] + (float) $curH['p_bal'] + (float) $curH['p_cred']);
            $hasProfitMix = ((float) $curH['p_cash'] + (float) $curH['p_bal'] + (float) $curH['p_cred']) > 0;
            $topSrv = !empty($byService) ? $byService[0] : null;
            $topTool = !empty($byCat) ? $byCat[0] : null;

            $descriptive = [
                'summary_line' => $curH['cnt'] > 0
                    ? "خلال «{$title}» نفّذت {$curH['cnt']} عملية على مدار {$activeDayCount} " . ($activeDayCount === 1 ? 'يوم عمل' : 'أيام عمل')
                      . '، بإجمالي ربح ' . fp_fmt($curRE['rev']) . ' ج'
                      . ($curRE['exp'] > 0 ? ' ومصاريف ' . fp_fmt($curRE['exp']) . ' ج' : ' وبدون مصاريف')
                      . ' — ليصل صافي الربح إلى ' . fp_fmt($curRE['net']) . ' ج.'
                    : "لا توجد عمليات مسجلة خلال «{$title}» حتى الآن.",
                'active_days'      => $activeDayCount,
                'period_days'      => $days,
                'ops_count'        => $curH['cnt'],
                'avg_ops_per_day'  => $avgOpsDay,
                'volume'           => $curH['vol'],
                'rev'              => $curRE['rev'],
                'exp'              => $curRE['exp'],
                'net'              => $curRE['net'],
                'avg_net_per_day'  => $avgPerDay,
                'avg_profit_per_op'=> $avgPerOp,
                'profit_margin_pct'=> $curRE['rev'] > 0 ? round(($curRE['net'] / $curRE['rev']) * 100, 1) : 0.0,
                'best_day'         => $bestDay,
                'low_day'          => ($activeDayCount >= 2 ? $lowDay : null),
                'top_service'      => $topSrv ? [
                    'name'  => (string) $topSrv['name'],
                    'cnt'   => (int) $topSrv['cnt'],
                    'total' => fp_r2($topSrv['total']),
                    'share' => $curRE['rev'] > 0 ? round(((float) $topSrv['total'] / $curRE['rev']) * 100, 1) : 0.0,
                    'avg'   => (int) $topSrv['cnt'] > 0 ? fp_r2((float) $topSrv['total'] / (int) $topSrv['cnt']) : 0.0,
                ] : null,
                'top_tool'         => $topTool ? [
                    'name'  => (string) ($topTool['name'] ?: $topTool['cat']),
                    'cnt'   => (int) $topTool['cnt'],
                    'total' => fp_r2($topTool['total']),
                ] : null,
                'profit_mix'       => [
                    'cash'     => $curH['p_cash'],
                    'bal'      => $curH['p_bal'],
                    'credit'   => $curH['p_cred'],
                    'cash_pct' => $hasProfitMix ? round(($curH['p_cash'] / $revTotSafe) * 100, 1) : 0.0,
                    'bal_pct'  => $hasProfitMix ? round(($curH['p_bal'] / $revTotSafe) * 100, 1) : 0.0,
                    'cred_pct' => $hasProfitMix ? round(($curH['p_cred'] / $revTotSafe) * 100, 1) : 0.0,
                ],
            ];

            // ── 2. Diagnostic Analytics (ليه حصل كده؟) ──
            $prevSrvSt = $pdo->prepare("
                SELECT COALESCE(s.name, e.description) AS name,
                       COALESCE(SUM(e.profit_amount), 0) AS total
                FROM fp_journal_entries e
                LEFT JOIN fp_services s ON s.id = e.service_id
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.profit_amount > 0 {$eFilterSql}
                GROUP BY name
            ");
            $prevSrvSt->execute([$prevFrom, $prevTo, ...$eFilterParams]);
            $prevSrvMap = [];
            foreach ($prevSrvSt->fetchAll() as $ps) {
                $prevSrvMap[(string) $ps['name']] = fp_r2($ps['total']);
            }
            $curSrvMap = [];
            foreach ($byService as $cs) {
                $curSrvMap[(string) $cs['name']] = fp_r2(($curSrvMap[(string) $cs['name']] ?? 0.0) + (float) $cs['total']);
            }
            $allSrvNames = array_unique(array_merge(array_keys($curSrvMap), array_keys($prevSrvMap)));
            $biggestGain = null;
            $biggestDrop = null;
            foreach ($allSrvNames as $sn) {
                $diff = fp_r2(($curSrvMap[$sn] ?? 0.0) - ($prevSrvMap[$sn] ?? 0.0));
                if ($diff > 0 && ($biggestGain === null || $diff > $biggestGain['diff'])) {
                    $biggestGain = ['name' => $sn, 'diff' => $diff, 'cur' => $curSrvMap[$sn] ?? 0.0];
                }
                if ($diff < 0 && ($biggestDrop === null || $diff < $biggestDrop['diff'])) {
                    $biggestDrop = ['name' => $sn, 'diff' => $diff, 'cur' => $curSrvMap[$sn] ?? 0.0];
                }
            }

            $qualSt = $pdo->prepare("
                SELECT SUM(CASE WHEN status = 'voided' THEN 1 ELSE 0 END) AS voided_cnt,
                       SUM(CASE WHEN edited_at IS NOT NULL THEN 1 ELSE 0 END) AS edited_cnt
                FROM fp_journal_entries e
                WHERE e.entry_date BETWEEN ? AND ? AND e.is_opening = 0 {$eFilterSql}
            ");
            $qualSt->execute([$from, $to, ...$eFilterParams]);
            $qual = $qualSt->fetch() ?: ['voided_cnt' => 0, 'edited_cnt' => 0];
            $voidedCnt = (int) $qual['voided_cnt'];
            $editedCnt = (int) $qual['edited_cnt'];

            $netDiff = fp_r2($curRE['net'] - $prevRE['net']);
            $hasPrev = ($prevH['cnt'] > 0 || abs($prevRE['net']) > 0.005);
            $netChangePct = ($hasPrev && abs($prevRE['net']) > 0.005)
                ? round(($netDiff / abs($prevRE['net'])) * 100, 1)
                : null;

            $diagReasons = [];
            if ($hasPrev) {
                $dirWord = $netDiff > 0 ? 'ارتفع' : ($netDiff < 0 ? 'انخفض' : 'استقر');
                $tone = $netDiff > 0 ? 'good' : ($netDiff < 0 ? 'warn' : 'info');
                $txt = "صافي الربح {$dirWord} بمقدار " . fp_fmt(abs($netDiff)) . ' ج'
                     . ($netChangePct !== null ? ' (' . ($netChangePct >= 0 ? '+' : '') . $netChangePct . '%)' : '')
                     . " مقارنة بالفترة السابقة ({$prevFrom} إلى {$prevTo}).";
                if ($biggestGain && $netDiff >= 0) {
                    $txt .= " السبب الأكبر للزيادة هو «{$biggestGain['name']}» (+" . fp_fmt($biggestGain['diff']) . ' ج).';
                } elseif ($biggestDrop && $netDiff < 0) {
                    $txt .= " السبب الأكبر للتراجع هو «{$biggestDrop['name']}» (−" . fp_fmt(abs($biggestDrop['diff'])) . ' ج).';
                }
                $diagReasons[] = ['tone' => $tone, 'title' => 'مقارنة بالفترة السابقة', 'detail' => $txt];
            } else {
                $diagReasons[] = [
                    'tone'   => 'info',
                    'title'  => 'بداية القياس المقارن',
                    'detail' => "لا توجد عمليات مسجلة في الفترة السابقة ({$prevFrom} إلى {$prevTo}) لمقارنة النسبة بعد — ستظهر أسباب الارتفاع والانخفاض تلقائياً مع استمرار التسجيل.",
                ];
            }

            if ($topSrv && $curRE['rev'] > 0) {
                $share = round(((float) $topSrv['total'] / $curRE['rev']) * 100, 1);
                $avgS  = (int) $topSrv['cnt'] > 0 ? fp_r2((float) $topSrv['total'] / (int) $topSrv['cnt']) : 0.0;
                $diagReasons[] = [
                    'tone'   => $share >= 55 ? 'warn' : 'good',
                    'title'  => $share >= 55 ? 'تركّز عالٍ في خدمة واحدة' : 'تنوع جيد في مصادر الربح',
                    'detail' => "خدمة «{$topSrv['name']}» وحدها تمثّل {$share}% من أرباح الفترة (" . fp_fmt($topSrv['total']) . " ج من {$topSrv['cnt']} عملية، بمتوسط " . fp_fmt($avgS) . ' ج للعملية).',
                ];
            }

            // Highest yield per 100 EGP moved across active tools
            $bestYieldTool = null;
            foreach ($byCat as $bc) {
                $v = (float) $bc['vol'];
                $tP = (float) $bc['total'];
                if ($v > 0 && $tP > 0) {
                    $yld = round(($tP / $v) * 100, 2);
                    if ($bestYieldTool === null || $yld > $bestYieldTool['yield']) {
                        $bestYieldTool = ['name' => (string) ($bc['name'] ?: $bc['cat']), 'yield' => $yld, 'total' => fp_r2($tP), 'vol' => fp_r2($v)];
                    }
                }
            }
            if ($bestYieldTool) {
                $diagReasons[] = [
                    'tone'   => 'good',
                    'title'  => 'الأداة الأعلى عائداً',
                    'detail' => "«{$bestYieldTool['name']}» تحقق متوسط ربح {$bestYieldTool['yield']} ج مقابل كل 100 ج حجم تعامل (إجمالي ربح " . fp_fmt($bestYieldTool['total']) . ' ج).',
                ];
            }

            // Expense pressure
            $expRatio = $curRE['rev'] > 0 ? round(($curRE['exp'] / $curRE['rev']) * 100, 1) : ($curRE['exp'] > 0 ? 100.0 : 0.0);
            if ($curRE['exp'] > 0 && !empty($byExpense)) {
                $topExp = $byExpense[0];
                $diagReasons[] = [
                    'tone'   => $expRatio >= 30 ? 'warn' : 'info',
                    'title'  => 'تأثير المصروفات على الربح',
                    'detail' => "المصاريف استهلكت {$expRatio}% من إجمالي أرباحك (" . fp_fmt($curRE['exp']) . " ج) — أكبر بند هو «{$topExp['name']}» بقيمة " . fp_fmt($topExp['total']) . ' ج.',
                ];
            }

            // Cash share & debt load vs capital
            $cashSharePct = $totAssets > 0 ? round(($cashNow / $totAssets) * 100, 1) : 0.0;
            $debtRatioPct = $curCap > 0 ? round(($payNow / $curCap) * 100, 1) : ($payNow > 0 ? 100.0 : 0.0);
            if ($payNow > 0 || $totAssets > 0) {
                $liqParts = [];
                if ($totAssets > 0) $liqParts[] = "نسبة الكاش في الدرج {$cashSharePct}% من إجمالي أصولك (" . fp_fmt($cashNow) . ' ج)';
                if ($payNow > 0) $liqParts[] = "الديون علينا تمثّل {$debtRatioPct}% من صافي رأس المال (" . fp_fmt($payNow) . ' ج)';
                if ($recvNow > 0) $liqParts[] = 'لينا مستحقات/مقدمات بالخارج ' . fp_fmt($recvNow) . ' ج';
                $diagReasons[] = [
                    'tone'   => ($debtRatioPct >= 50 || $cashSharePct >= 70) ? 'warn' : 'info',
                    'title'  => 'تشخيص السيولة والالتزامات',
                    'detail' => implode(' · ', $liqParts) . '.',
                ];
            }

            if ($voidedCnt > 0 || $editedCnt > 0) {
                $diagReasons[] = [
                    'tone'   => $voidedCnt >= 3 ? 'warn' : 'info',
                    'title'  => 'عمليات ملغاة ومعدّلة',
                    'detail' => "خلال هذه الفترة يوجد {$voidedCnt} عملية ملغاة و{$editedCnt} عملية معدّلة — يمكنك مراجعتها من شاشة السجل للاطمئنان.",
                ];
            }

            $diagnostic = [
                'has_prev'       => $hasPrev,
                'prev_range'     => "{$prevFrom} ← {$prevTo}",
                'prev_net'       => $prevRE['net'],
                'net_diff'       => $netDiff,
                'net_change_pct' => $netChangePct,
                'exp_ratio_pct'  => $expRatio,
                'cash_share_pct' => $cashSharePct,
                'debt_ratio_pct' => $debtRatioPct,
                'voided_count'   => $voidedCnt,
                'edited_count'   => $editedCnt,
                'biggest_gain'   => $biggestGain,
                'biggest_drop'   => $biggestDrop,
                'reasons'        => $diagReasons,
            ];

            // ── 3. Predictive Analytics (إيه اللي متوقع يحصل؟) ──
            // Use selected active days if >= 3; otherwise broaden to last 30 days unfiltered for a steadier baseline
            $histFrom = date('Y-m-d', strtotime($today . ' -29 days'));
            $h30St = $pdo->prepare("
                SELECT e.entry_date AS dt,
                       COALESCE(SUM(e.profit_cash + e.profit_bal + e.profit_credit - e.expense_amount), 0) AS net
                FROM fp_journal_entries e
                WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0
                GROUP BY e.entry_date
                ORDER BY e.entry_date ASC
            ");
            $h30St->execute([$histFrom, $today]);
            $h30Rows = $h30St->fetchAll();

            $predSeries = ($activeDayCount >= 3 && $eFilterSql === '') ? $activeDaysRows : $h30Rows;
            $baseDays = count($predSeries);
            $nets = array_map(fn($r) => fp_r2(isset($r['rev']) ? ((float) $r['rev'] - (float) $r['exp']) : (float) $r['net']), $predSeries);
            $meanNet = $baseDays > 0 ? fp_r2(array_sum($nets) / $baseDays) : 0.0;

            // Simple least-squares slope when >= 3 active days exist (clamped conservatively to avoid wild extrapolation)
            $slope = 0.0;
            $trendDir = 'flat';
            if ($baseDays >= 3) {
                $xm = ($baseDays - 1) / 2.0;
                $num = 0.0; $den = 0.0;
                foreach ($nets as $i => $yv) {
                    $num += ($i - $xm) * ($yv - $meanNet);
                    $den += ($i - $xm) * ($i - $xm);
                }
                if ($den > 0) {
                    $rawSlope = $num / $den;
                    $capSlope = max(5.0, abs($meanNet) * 0.12);
                    $slope = max(-$capSlope, min($capSlope, $rawSlope));
                    if ($slope > max(1.5, abs($meanNet) * 0.03)) $trendDir = 'up';
                    elseif ($slope < -max(1.5, abs($meanNet) * 0.03)) $trendDir = 'down';
                }
            }

            // Conservative spread (±20% for 1-2 days, or observed stddev clamped to 10%-35%)
            $spreadRatio = 0.22;
            if ($baseDays >= 3 && abs($meanNet) > 0.01) {
                $var = 0.0;
                foreach ($nets as $yv) $var += ($yv - $meanNet) * ($yv - $meanNet);
                $sd = sqrt($var / $baseDays);
                $spreadRatio = max(0.10, min(0.35, $sd / abs($meanNet)));
            }

            $projDaily  = fp_r2($meanNet + $slope * 0.35);
            $proj7      = fp_r2($projDaily * 7);
            $proj7Low   = fp_r2($proj7 * (1 - $spreadRatio));
            $proj7High  = fp_r2($proj7 * (1 + $spreadRatio));
            $proj30     = fp_r2($meanNet * 30);
            $proj60     = fp_r2($meanNet * 60);
            $proj90     = fp_r2($meanNet * 90);
            $cap30      = fp_r2($curCap + $proj30);
            $cap60      = fp_r2($curCap + $proj60);
            $cap90      = fp_r2($curCap + $proj90);
            $cap30Pct   = $curCap > 0 ? round(($proj30 / $curCap) * 100, 1) : 0.0;

            $confLevel = $baseDays >= 14 ? 'high' : ($baseDays >= 5 ? 'medium' : 'low');
            $confLabel = $baseDays === 0
                ? 'لا توجد بيانات كافية بعد'
                : ($baseDays >= 14
                    ? "دقة عالية ({$baseDays} يوم عمل)"
                    : ($baseDays >= 5 ? "دقة متوسطة ({$baseDays} أيام عمل)" : "تقدير مبدئي ({$baseDays} " . ($baseDays === 1 ? 'يوم عمل' : 'أيام عمل') . ')'));

            // Account balance runway (estimated days before running dry based on last 14 days actual non-reversal outflows)
            $rwFrom = date('Y-m-d', strtotime($today . ' -13 days'));
            $rwDaysTotal = max(1, (int) $pdo->query("SELECT COUNT(DISTINCT entry_date) FROM fp_journal_entries WHERE entry_date >= '{$rwFrom}' AND is_opening = 0 AND status = 'posted' AND ref_type <> 'reversal'")->fetchColumn());
            $rwSt = $pdo->prepare("
                SELECT a.id, a.slug, a.short_name, a.ui_group, a.balance,
                       COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN l.credit ELSE 0 END), 0) AS out_sum
                FROM fp_accounts a
                LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                LEFT JOIN fp_journal_entries e ON e.id = l.entry_id
                    AND e.entry_date BETWEEN ? AND ?
                    AND e.is_opening = 0
                    AND e.status = 'posted'
                    AND e.ref_type <> 'reversal'
                WHERE a.is_group = 0 AND a.is_active = 1 AND a.type = 'asset' AND a.ui_group NOT IN ('recv','group','pool')
                GROUP BY a.id, a.slug, a.short_name, a.ui_group, a.balance
                HAVING out_sum > 0 OR a.balance > 0
                ORDER BY (a.slug = 'cash') DESC, a.balance ASC
            ");
            $rwSt->execute([$rwFrom, $today]);
            $runways = [];
            foreach ($rwSt->fetchAll() as $rw) {
                $bal = fp_r2($rw['balance']);
                $avgOut = fp_r2((float) $rw['out_sum'] / $rwDaysTotal);
                if ($avgOut < 0.5) continue;
                $daysLeft = round($bal / $avgOut, 1);
                $need7 = max(0.0, fp_r2(($avgOut * 7) - $bal));
                $status = $daysLeft <= 2.0 ? 'urgent' : ($daysLeft <= 5.0 ? 'watch' : 'safe');
                $runways[] = [
                    'id'              => (int) $rw['id'],
                    'slug'            => (string) $rw['slug'],
                    'name'            => (string) $rw['short_name'],
                    'ui_group'        => (string) $rw['ui_group'],
                    'balance'         => $bal,
                    'avg_daily_out'   => $avgOut,
                    'days_left'       => $daysLeft,
                    'suggested_topup' => $need7,
                    'status'          => $status,
                ];
            }
            usort($runways, fn($a, $b) => $a['days_left'] <=> $b['days_left']);

            $predictive = [
                'base_days'      => $baseDays,
                'confidence'     => $confLevel,
                'confidence_lbl' => $confLabel,
                'trend'          => $trendDir,
                'trend_lbl'      => $trendDir === 'up' ? 'اتجاه صاعد' : ($trendDir === 'down' ? 'اتجاه هابط' : 'معدل مستقر'),
                'avg_daily_net'  => $meanNet,
                'proj_7'         => $proj7,
                'proj_7_low'     => $proj7Low,
                'proj_7_high'    => $proj7High,
                'proj_30'        => $proj30,
                'cur_capital'    => $curCap,
                'cap_30'         => $cap30,
                'cap_60'         => $cap60,
                'cap_90'         => $cap90,
                'cap_30_pct'     => $cap30Pct,
                'runways'        => array_slice($runways, 0, 6),
                'rw_base_days'   => $rwDaysTotal,
            ];

            // ── 4. Prescriptive Analytics (أعمل إيه دلوقتي؟) ──
            $actions = [];

            // 4a. Low-runway digital accounts
            foreach ($runways as $rw) {
                if ($rw['slug'] !== 'cash' && $rw['days_left'] <= 3.5) {
                    $isEmpty = $rw['balance'] <= 0.01;
                    $actions[] = [
                        'priority' => $isEmpty || $rw['days_left'] <= 1.5 ? 'high' : 'medium',
                        'tag'      => $isEmpty ? 'أولوية عالية' : 'شحن قريب',
                        'title'    => $isEmpty ? "حساب «{$rw['name']}» رصيده صفر" : "اشحن «{$rw['name']}» قبل ما يفضى",
                        'reason'   => "متوسط السحب اليومي عليه " . fp_fmt($rw['avg_daily_out']) . ' ج والرصيد الحالي ' . fp_fmt($rw['balance']) . " ج (يكفي ~{$rw['days_left']} يوم). اشحنه بحوالي " . fp_fmt($rw['suggested_topup']) . ' ج لتغطية أسبوع شغل مرتاح.',
                        'btn'      => 'شحن / تحويل',
                        'act'      => 'transfer',
                    ];
                    if (count($actions) >= 2) break;
                }
            }

            // 4b. Rep / vendor payables when cash comfortably covers partial or full payment
            $topDebtRep = null;
            $topAdvRep  = null;
            foreach ($repBalances as $rb) {
                if ((float) $rb['debt'] > 0 && ($topDebtRep === null || (float) $rb['debt'] > (float) $topDebtRep['debt'])) {
                    $topDebtRep = $rb;
                }
                if ((float) $rb['advance'] > 0 && ($topAdvRep === null || (float) $rb['advance'] > (float) $topAdvRep['advance'])) {
                    $topAdvRep = $rb;
                }
            }
            if ($payNow > 0) {
                $targetTxt = $topDebtRep
                    ? "أكبر دين حالياً لـ «{$topDebtRep['party_name']}» بقيمة " . fp_fmt($topDebtRep['debt']) . ' ج.'
                    : 'إجمالي المستحق علينا ' . fp_fmt($payNow) . ' ج.';
                $canPayNow = $cashNow >= ($topDebtRep ? (float) $topDebtRep['debt'] : $payNow);
                $actions[] = [
                    'priority' => $debtRatioPct >= 50 ? 'high' : 'medium',
                    'tag'      => $debtRatioPct >= 50 ? 'تقليل الديون' : 'سداد منظّم',
                    'title'    => 'خفّض الديون المستحقة عليك (' . fp_fmt($payNow) . ' ج)',
                    'reason'   => "{$targetTxt} " . ($canPayNow ? 'الدرج فيه سيولة كافية (' . fp_fmt($cashNow) . ' ج) تقدر تسدّد منه الآن وتقلل الالتزامات.' : 'خصّص جزءاً من مبيعات الكاش اليومية للسداد التدريجي.'),
                    'btn'      => 'افتح الديون',
                    'act'      => $topDebtRep ? 'rep_pay:' . (int) $topDebtRep['party_id'] : 'debts',
                ];
            }

            // 4c. Open receivables or rep advances waiting to be collected/used
            $topCustDebt = $pdo->query("
                SELECT party_name, ROUND(SUM(total_amount - paid_amount), 2) AS rem
                FROM fp_debts WHERE kind = 'receivable' AND status = 'open'
                GROUP BY party_name ORDER BY rem DESC LIMIT 1
            ")->fetch();
            if ($topCustDebt && (float) $topCustDebt['rem'] > 0) {
                $actions[] = [
                    'priority' => 'medium',
                    'tag'      => 'تحصيل سيولة',
                    'title'    => "حصّل الآجل من «{$topCustDebt['party_name']}» (" . fp_fmt($topCustDebt['rem']) . ' ج)',
                    'reason'   => 'تحصيل المستحقات أولاً بأول يرجّع الفلوس لدورة الشغل بدل تجميدها في الآجل.',
                    'btn'      => 'تحصيل الآن',
                    'act'      => 'debts',
                ];
            } elseif ($topAdvRep && (float) $topAdvRep['advance'] > 0) {
                $actions[] = [
                    'priority' => 'medium',
                    'tag'      => 'رصيد مقدم لينا',
                    'title'    => "استلم شحن المقدم من «{$topAdvRep['party_name']}» (" . fp_fmt($topAdvRep['advance']) . ' ج)',
                    'reason'   => 'عندك مبلغ مدفوع مقدماً — لما تحتاج تغذّي أي مكنة اسحب منه الأول بدل ما تدفع كاش جديد من الدرج.',
                    'btn'      => 'استلام شحن',
                    'act'      => 'rep_use:' . (int) $topAdvRep['party_id'],
                ];
            }

            // 4d. High idle cash in drawer
            if ($cashSharePct >= 62 && $cashNow >= 200) {
                $suggestMove = fp_r2($cashNow * 0.30);
                $bestAccName = !empty($byProfitAcc) ? (string) $byProfitAcc[0]['name'] : 'أكثر مكنة شغالة';
                $actions[] = [
                    'priority' => 'opportunity',
                    'tag'      => 'فرصة زيادة ربح',
                    'title'    => 'شغّل جزء من الكاش الخامل في الدرج',
                    'reason'   => "{$cashSharePct}% من فلوسك واقفة كاش في الدرج (" . fp_fmt($cashNow) . " ج). لو غذّيت «{$bestAccName}» بحوالي " . fp_fmt($suggestMove) . ' ج هتستقبل عمليات أكتر وتزوّد ربحك اليومي.',
                    'btn'      => 'تغذية مكنة',
                    'act'      => 'transfer',
                ];
            }

            // 4e. High expense ratio
            if ($expRatio >= 25 && !empty($byExpense)) {
                $te = $byExpense[0];
                $actions[] = [
                    'priority' => 'high',
                    'tag'      => 'ضبط المصاريف',
                    'title'    => "راجع بند مصروف «{$te['name']}» (" . fp_fmt($te['total']) . ' ج)',
                    'reason'   => "المصاريف سحبت {$expRatio}% من إجمالي أرباحك — تخفيضها بنسبة 15% يوفّر لك حوالي " . fp_fmt($curRE['exp'] * 0.15) . ' ج صافي في جيبك.',
                    'btn'      => 'مراجعة اليومية',
                    'act'      => 'today',
                ];
            }

            // 4f. Focus on most profitable service + growth target
            if ($topSrv && (float) $topSrv['total'] > 0) {
                $targetDay = fp_r2(max(10.0, $avgRevDay * 1.15));
                $actions[] = [
                    'priority' => 'opportunity',
                    'tag'      => 'هدف ذكي',
                    'title'    => "حافظ على جاهزية «{$topSrv['name']}» وحدّد هدف يومي " . fp_fmt($targetDay) . ' ج',
                    'reason'   => "أعلى خدمة ربحية عندك الآن («{$topSrv['name']}») — زيادة متوسطة 15% عن معدلك الحالي ترفع صافي ربحك الشهري بحوالي " . fp_fmt(($targetDay - $avgRevDay) * 30) . ' ج إضافية.',
                    'btn'      => 'تسجيل عملية',
                    'act'      => 'entry',
                ];
            }

            if (empty($actions)) {
                $actions[] = [
                    'priority' => 'good',
                    'tag'      => 'بداية موفقة',
                    'title'    => 'ابدأ بتسجيل عملياتك اليومية بانتظام',
                    'reason'   => 'كل ما سجّلت المبيعات والشحن والمصاريف أولاً بأول، هيعرضلك النظام هنا خطوات عملية مخصصة لزيادة أرباحك وتنبيهات قبل نفاد أي رصيد.',
                    'btn'      => 'ابدأ عملية جديدة',
                    'act'      => 'entry',
                ];
            }

            // Sort prescriptive actions: high -> medium -> opportunity -> good
            $pRank = ['high' => 1, 'medium' => 2, 'opportunity' => 3, 'good' => 4];
            usort($actions, fn($a, $b) => ($pRank[$a['priority']] ?? 9) <=> ($pRank[$b['priority']] ?? 9));

            fp_json([
                'ok'              => true,
                'range'           => ['from' => $from, 'to' => $to, 'days' => $days, 'title' => $title],
                'cur'             => array_merge($curRE, $curH),
                'prev'            => array_merge($prevRE, $prevH),
                'by_group'        => $byGroup,
                'by_expense'      => $byExpense,
                'by_service'      => $byService,
                'by_cat'          => $byCat,
                'by_profit_acc'   => $byProfitAcc,
                'monthly_capital' => $monthlyCapital,
                'daily_pairs'     => $pairs,
                'acc_movements'   => $accMovements,
                'rep_rows'        => $repRows,
                'rep_balances'    => $repBalances,
                'rep_advance'     => $repAdvBal,
                'rep_debt'        => $repDbtBal,
                'open_capital'    => fp_r2($openSum),
                'integrity'       => $integrity,
                'analytics'       => [
                    'descriptive'  => $descriptive,
                    'diagnostic'   => $diagnostic,
                    'predictive'   => $predictive,
                    'prescriptive' => array_slice($actions, 0, 5),
                ],
            ]);
        }

        // ─────────────────────────────────────────────
        // OWNER-ONLY: Full General Journal, Trial Balance & Account Statement
        // ─────────────────────────────────────────────
        case 'journal_ledger': {
            fp_require_owner($pdo);
            $sub    = (string) ($_GET['sub'] ?? 'overview');
            $period = (string) ($_GET['period'] ?? 'all');
            $cat    = trim((string) ($_GET['cat'] ?? 'all'));
            $today  = fp_today();
            $from   = trim((string) ($_GET['from'] ?? ''));
            $to     = trim((string) ($_GET['to'] ?? ''));
            $pTitle = 'منذ البداية حتى اليوم';

            if ($period === 'today') {
                $from = $today; $to = $today; $pTitle = 'النهارده';
            } elseif ($period === '7') {
                $from = date('Y-m-d', strtotime('-6 days')); $to = $today; $pTitle = 'آخر 7 أيام';
            } elseif ($period === 'month') {
                $from = date('Y-m-01'); $to = $today; $pTitle = 'الشهر الحالي';
            } elseif ($period === '30') {
                $from = date('Y-m-d', strtotime('-29 days')); $to = $today; $pTitle = 'آخر 30 يوم';
            } elseif ($period === 'custom' && ($from !== '' || $to !== '')) {
                if ($from !== '' && $to !== '' && $from > $to) { [$from, $to] = [$to, $from]; }
                $pTitle = ($from ?: 'البداية') . ' ← ' . ($to ?: 'اليوم');
            } else {
                $from = ''; $to = ''; $pTitle = 'منذ البداية حتى اليوم';
            }

            if ($sub === 'overview') {
                $ig = FawryLedger::verifyIntegrity($pdo);
                $bySlug = [];
                foreach ($pdo->query("SELECT slug, balance FROM fp_accounts WHERE is_group = 0 AND slug IS NOT NULL")->fetchAll() as $r) {
                    $bySlug[$r['slug']] = fp_r2($r['balance']);
                }
                $toolsBreakdown = $pdo->query("
                    SELECT t.slug, t.name, t.color, COALESCE(SUM(a.balance), 0) AS balance
                    FROM fp_tools t
                    LEFT JOIN fp_accounts a ON a.ui_group = t.slug AND a.is_group = 0
                    WHERE t.is_active = 1
                    GROUP BY t.id, t.slug, t.name, t.color
                    ORDER BY t.sort_order ASC, t.id ASC
                ")->fetchAll();
                foreach ($toolsBreakdown as &$tb) {
                    $tb['balance'] = fp_r2($tb['balance']);
                }
                unset($tb);

                $dw = [];
                $dp = [];
                if ($from !== '') { $dw[] = 'e.entry_date >= ?'; $dp[] = $from; }
                if ($to !== '')   { $dw[] = 'e.entry_date <= ?'; $dp[] = $to; }
                $dwSql = $dw ? (' AND ' . implode(' AND ', $dw)) : '';

                $topRevSt = $pdo->prepare("
                    SELECT COALESCE(g.name, a.short_name) AS name, COALESCE(SUM(l.credit - l.debit), 0) AS total
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    LEFT JOIN fp_service_groups g ON g.revenue_account_id = a.id
                    WHERE a.type = 'revenue' {$dwSql}
                    GROUP BY a.id, g.name, a.short_name
                    HAVING total > 0
                    ORDER BY total DESC
                    LIMIT 1
                ");
                $topRevSt->execute($dp);
                $topRev = $topRevSt->fetch();

                $topExpSt = $pdo->prepare("
                    SELECT a.short_name AS name, COALESCE(SUM(l.debit - l.credit), 0) AS total
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE a.type = 'expense' {$dwSql}
                    GROUP BY a.id, a.short_name
                    HAVING total > 0
                    ORDER BY total DESC
                    LIMIT 1
                ");
                $topExpSt->execute($dp);
                $topExp = $topExpSt->fetch();

                $pSt = $pdo->prepare("
                    SELECT COALESCE(SUM(CASE WHEN a.type='revenue' THEN (l.credit - l.debit) ELSE 0 END), 0) AS rev,
                           COALESCE(SUM(CASE WHEN a.type='expense' THEN (l.debit - l.credit) ELSE 0 END), 0) AS exp
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE a.type IN ('revenue','expense') {$dwSql}
                ");
                $pSt->execute($dp);
                $pRow = $pSt->fetch();
                $pRev = fp_r2($pRow['rev'] ?? 0);
                $pExp = fp_r2($pRow['exp'] ?? 0);
                $pNet = fp_r2($pRev - $pExp);

                $opsSt = $pdo->prepare("SELECT COUNT(*) FROM fp_journal_entries e WHERE e.status = 'posted' AND e.ref_type <> 'reversal' AND e.is_opening = 0 {$dwSql}");
                $opsSt->execute($dp);
                $periodOps = (int) $opsSt->fetchColumn();

                $ymStart = date('Y-m-01');
                $profRange = function (string $d1, string $d2) use ($pdo): float {
                    $st = $pdo->prepare("
                        SELECT COALESCE(SUM(CASE WHEN a.type='revenue' THEN (l.credit - l.debit) WHEN a.type='expense' THEN -(l.debit - l.credit) ELSE 0 END), 0)
                        FROM fp_journal_lines l
                        JOIN fp_journal_entries e ON e.id = l.entry_id
                        JOIN fp_accounts a ON a.id = l.account_id
                        WHERE e.entry_date BETWEEN ? AND ? AND a.type IN ('revenue','expense')
                    ");
                    $st->execute([$d1, $d2]);
                    return fp_r2($st->fetchColumn());
                };

                fp_json([
                    'ok'              => true,
                    'period_title'    => $pTitle,
                    'period_rev'      => $pRev,
                    'period_exp'      => $pExp,
                    'period_net'      => $pNet,
                    'period_ops'      => $periodOps,
                    'integrity'       => $ig,
                    'capital_base'    => $bySlug['capital'] ?? 0.0,
                    'drawings'        => $bySlug['drawings'] ?? 0.0,
                    'cust_recv'       => $bySlug['cust_recv'] ?? 0.0,
                    'rep_advance'     => $bySlug['rep_advance'] ?? 0.0,
                    'rep_debt'        => $bySlug['rep_debt'] ?? 0.0,
                    'other_pay'       => $bySlug['other_pay'] ?? 0.0,
                    'tools_breakdown' => $toolsBreakdown,
                    'top_revenue'     => $topRev ? ['name' => $topRev['name'], 'total' => fp_r2($topRev['total'])] : null,
                    'top_expense'     => $topExp ? ['name' => $topExp['name'], 'total' => fp_r2($topExp['total'])] : null,
                    'today_net'       => $profRange($today, $today),
                    'month_net'       => $profRange($ymStart, $today),
                    'total_ops'       => (int) $pdo->query("SELECT COUNT(*) FROM fp_journal_entries WHERE status = 'posted' AND ref_type <> 'reversal' AND is_opening = 0")->fetchColumn(),
                ]);
            }

            if ($sub === 'trial') {
                $rows = $pdo->query("
                    SELECT a.id, a.code, a.name, a.short_name, a.type, a.normal_side, a.balance,
                           COALESCE(SUM(l.debit),0) AS sum_debit,
                           COALESCE(SUM(l.credit),0) AS sum_credit
                    FROM fp_accounts a
                    LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                    WHERE a.is_group = 0
                    GROUP BY a.id
                    HAVING sum_debit > 0 OR sum_credit > 0 OR a.balance > 0
                    ORDER BY a.code ASC
                ")->fetchAll();
                fp_json(['ok' => true, 'rows' => $rows, 'integrity' => FawryLedger::verifyIntegrity($pdo)]);
            }

            if ($sub === 'statement') {
                $accId = (int) ($_GET['account_id'] ?? 0);
                $acc = FawryLedger::accountById($pdo, $accId);
                $st = $pdo->prepare("
                    SELECT e.id AS entry_id, e.entry_no, e.entry_date, LEFT(e.entry_time,5) AS entry_time,
                           e.description, e.status, l.debit, l.credit, l.line_note, p.name AS party_name
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    LEFT JOIN fp_parties p ON p.id = l.party_id
                    WHERE l.account_id = ?
                    ORDER BY e.entry_date ASC, e.id ASC, l.id ASC
                ");
                $st->execute([$accId]);
                $runningC = 0;
                $lines = [];
                foreach ($st->fetchAll() as $row) {
                    $dC = fp_to_cents($row['debit']);
                    $cC = fp_to_cents($row['credit']);
                    $runningC += ($acc['normal_side'] === 'debit') ? ($dC - $cC) : ($cC - $dC);
                    $row['running_balance'] = fp_from_cents($runningC);
                    if (($from === '' || $row['entry_date'] >= $from) && ($to === '' || $row['entry_date'] <= $to)) {
                        $lines[] = $row;
                    }
                }
                fp_json(['ok' => true, 'account' => $acc, 'lines' => array_reverse($lines)]);
            }

            if ($sub === 'chart') {
                $all = $pdo->query("
                    SELECT id, code, slug, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, allow_negative, balance, is_active
                    FROM fp_accounts
                    ORDER BY code ASC
                ")->fetchAll();
                fp_json(['ok' => true, 'accounts' => $all]);
            }

            // Default: General Journal Entries with full lines (filtered by period & category)
            $w = ['1=1'];
            $p = [];
            if ($from !== '') { $w[] = 'e.entry_date >= ?'; $p[] = $from; }
            if ($to !== '')   { $w[] = 'e.entry_date <= ?'; $p[] = $to; }
            if ($cat !== '' && $cat !== 'all') { $w[] = 'e.ui_cat = ?'; $p[] = $cat; }

            $st = $pdo->prepare("
                SELECT e.id, e.entry_no, e.entry_date, LEFT(e.entry_time,5) AS entry_time,
                       e.ref_type, e.description, e.notes, e.status, e.is_opening,
                       e.edited_at, e.edit_log, e.replaces_entry_id,
                       u.display_name AS user_name, eu.display_name AS editor_name, pe.entry_no AS replaces_entry_no
                FROM fp_journal_entries e
                LEFT JOIN fp_users u ON u.id = e.created_by
                LEFT JOIN fp_users eu ON eu.id = e.edited_by
                LEFT JOIN fp_journal_entries pe ON pe.id = e.replaces_entry_id
                WHERE " . implode(' AND ', $w) . "
                ORDER BY e.id DESC
                LIMIT 100
            ");
            $st->execute($p);
            $entries = $st->fetchAll();
            if (!empty($entries)) {
                $eIds = array_column($entries, 'id');
                $ph = implode(',', array_fill(0, count($eIds), '?'));
                $ls = $pdo->prepare("
                    SELECT l.entry_id, l.debit, l.credit, l.line_note, a.code, a.short_name, a.name AS account_name, a.type, a.normal_side, p.name AS party_name
                    FROM fp_journal_lines l
                    JOIN fp_accounts a ON a.id = l.account_id
                    LEFT JOIN fp_parties p ON p.id = l.party_id
                    WHERE l.entry_id IN ({$ph})
                    ORDER BY (l.debit > 0) DESC, l.id ASC
                ");
                $ls->execute($eIds);
                $byEntry = [];
                foreach ($ls->fetchAll() as $lr) {
                    $byEntry[(int) $lr['entry_id']][] = $lr;
                }
                foreach ($entries as &$en) {
                    $en['lines'] = $byEntry[(int) $en['id']] ?? [];
                }
                unset($en);
            }
            fp_json(['ok' => true, 'entries' => $entries, 'integrity' => FawryLedger::verifyIntegrity($pdo)]);
        }

        case 'accounting_statements': {
            fp_require_owner($pdo);
            $view   = (string) ($_GET['view'] ?? 'pnl');
            $period = (string) ($_GET['period'] ?? 'month');
            $today  = fp_today();
            $from   = trim((string) ($_GET['from'] ?? ''));
            $to     = trim((string) ($_GET['to'] ?? ''));
            $tool   = trim((string) ($_GET['tool'] ?? 'all'));
            $asOf   = trim((string) ($_GET['as_of'] ?? $today));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOf)) {
                $asOf = $today;
            }
            $year = (int) ($_GET['year'] ?? (int) substr($asOf, 0, 4));
            if ($year < 2000 || $year > 2100) {
                $year = (int) date('Y');
            }

            $firstDbDate = (string) ($pdo->query('SELECT MIN(entry_date) FROM fp_journal_entries')->fetchColumn() ?: $today);
            $prevFrom = '';
            $prevTo   = '';
            $pTitle   = 'الشهر الحالي';
            $hasPrev  = true;

            if ($period === 'today') {
                $from = $today; $to = $today; $pTitle = 'النهارده';
                $prevFrom = date('Y-m-d', strtotime($today . ' -1 day')); $prevTo = $prevFrom;
            } elseif ($period === '7') {
                $from = date('Y-m-d', strtotime('-6 days')); $to = $today; $pTitle = 'آخر 7 أيام';
                $prevFrom = date('Y-m-d', strtotime($from . ' -7 days')); $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
            } elseif ($period === 'month') {
                $from = date('Y-m-01'); $to = $today; $pTitle = 'الشهر الحالي';
                $prevFrom = date('Y-m-01', strtotime('first day of last month'));
                $prevTo   = date('Y-m-t', strtotime('first day of last month'));
            } elseif ($period === '30') {
                $from = date('Y-m-d', strtotime('-29 days')); $to = $today; $pTitle = 'آخر 30 يوم';
                $prevFrom = date('Y-m-d', strtotime($from . ' -30 days')); $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
            } elseif ($period === 'quarter') {
                $qMonth = (int) (floor(((int) date('n') - 1) / 3) * 3) + 1;
                $from = sprintf('%04d-%02d-01', (int) date('Y'), $qMonth);
                $to = $today;
                $pTitle = 'الربع الحالي';
                $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
                $prevFrom = date('Y-m-d', strtotime($from . " -{$days} days"));
                $prevTo   = date('Y-m-d', strtotime($from . ' -1 day'));
            } elseif ($period === 'year') {
                $from = date('Y-01-01'); $to = $today; $pTitle = 'السنة الحالية (' . date('Y') . ')';
                $prevYear = (int) date('Y') - 1;
                $prevFrom = "{$prevYear}-01-01";
                $prevTo   = "{$prevYear}-" . date('m-d');
            } elseif ($period === 'custom' && ($from !== '' || $to !== '')) {
                $f = $from !== '' ? $from : $firstDbDate;
                $t = $to !== '' ? $to : $today;
                $from = min($f, $t); $to = max($f, $t);
                $isFullMonth = preg_match('/^(\d{4})-(\d{2})-01$/', $from, $fm)
                    && $to === date('Y-m-t', strtotime($from));
                if ($isFullMonth) {
                    $arMonths = [1=>'يناير',2=>'فبراير',3=>'مارس',4=>'أبريل',5=>'مايو',6=>'يونيو',7=>'يوليو',8=>'أغسطس',9=>'سبتمبر',10=>'أكتوبر',11=>'نوفمبر',12=>'ديسمبر'];
                    $pTitle   = ($arMonths[(int) $fm[2]] ?? $fm[2]) . ' ' . $fm[1];
                    $prevFrom = date('Y-m-01', strtotime($from . ' -1 month'));
                    $prevTo   = date('Y-m-t', strtotime($prevFrom));
                } else {
                    $days = max(1, (int) round((strtotime($to) - strtotime($from)) / 86400) + 1);
                    $prevFrom = date('Y-m-d', strtotime($from . " -{$days} days"));
                    $prevTo   = date('Y-m-d', strtotime($from . ' -1 day'));
                    $pTitle = "{$from} ← {$to}";
                }
            } else {
                $from = min($firstDbDate, $today); $to = $today; $pTitle = 'منذ البداية حتى اليوم';
                $hasPrev = false;
            }

            $toolSql = '';
            $toolPar = [];
            if ($tool !== '' && $tool !== 'all') {
                $toolSql = ' AND e.ui_cat = ?';
                $toolPar[] = $tool;
            }

            // ── 1) قائمة الأرباح والخسائر (P&L) ──
            if ($view === 'pnl') {
                $revSt = $pdo->prepare("
                    SELECT a.id, a.code, COALESCE(g.name, a.short_name) AS name,
                           COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN (l.credit - l.debit) ELSE 0 END), 0) AS amount,
                           COUNT(DISTINCT CASE WHEN e.id IS NOT NULL AND e.status='posted' AND e.ref_type<>'reversal' AND e.is_opening=0 THEN e.id END) AS cnt
                    FROM fp_accounts a
                    LEFT JOIN fp_service_groups g ON g.revenue_account_id = a.id
                    LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                    LEFT JOIN fp_journal_entries e ON e.id = l.entry_id AND e.entry_date BETWEEN ? AND ? {$toolSql}
                    WHERE a.type = 'revenue' AND a.is_group = 0
                    GROUP BY a.id, a.code, g.name, a.short_name
                    ORDER BY amount DESC, a.code ASC
                ");
                $revSt->execute(array_merge([$from, $to], $toolPar));
                $revRows = $revSt->fetchAll();

                $prevRevMap = [];
                if ($hasPrev) {
                    $prSt = $pdo->prepare("
                        SELECT l.account_id, COALESCE(SUM(l.credit - l.debit), 0) AS amount
                        FROM fp_journal_lines l
                        JOIN fp_journal_entries e ON e.id = l.entry_id
                        JOIN fp_accounts a ON a.id = l.account_id
                        WHERE a.type = 'revenue' AND a.is_group = 0 AND e.entry_date BETWEEN ? AND ? {$toolSql}
                        GROUP BY l.account_id
                    ");
                    $prSt->execute(array_merge([$prevFrom, $prevTo], $toolPar));
                    foreach ($prSt->fetchAll() as $pr) {
                        $prevRevMap[(int) $pr['account_id']] = fp_r2($pr['amount']);
                    }
                }

                // Operational volume & cash/balance/credit split
                $volSt = $pdo->prepare("
                    SELECT COALESCE(SUM(e.cost_amount), 0) AS turnover,
                           COALESCE(SUM(e.profit_cash), 0) AS p_cash,
                           COALESCE(SUM(e.profit_bal), 0) AS p_bal,
                           COALESCE(SUM(e.profit_credit), 0) AS p_cred,
                           COUNT(*) AS ops_cnt
                    FROM fp_journal_entries e
                    WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted'
                      AND e.ref_type IN ('service','service_credit') AND e.is_opening = 0 {$toolSql}
                ");
                $volSt->execute(array_merge([$from, $to], $toolPar));
                $volRow = $volSt->fetch() ?: ['turnover' => 0, 'p_cash' => 0, 'p_bal' => 0, 'p_cred' => 0, 'ops_cnt' => 0];

                $totalRev = 0.0;
                $totalPrevRev = 0.0;
                $revList = [];
                foreach ($revRows as $r) {
                    $amt = fp_r2($r['amount']);
                    $pAmt = $prevRevMap[(int) $r['id']] ?? 0.0;
                    if ($amt == 0.0 && $pAmt == 0.0) continue;
                    $totalRev = fp_r2($totalRev + $amt);
                    $totalPrevRev = fp_r2($totalPrevRev + $pAmt);
                    $revList[] = [
                        'account_id' => (int) $r['id'],
                        'code'       => (string) $r['code'],
                        'name'       => (string) $r['name'],
                        'cnt'        => (int) $r['cnt'],
                        'amount'     => $amt,
                        'prev'       => $pAmt,
                        'diff'       => fp_r2($amt - $pAmt),
                        'pct_change' => $pAmt > 0 ? round((($amt - $pAmt) / $pAmt) * 100, 1) : null,
                    ];
                }
                foreach ($revList as &$rl) {
                    $rl['share_pct'] = $totalRev > 0 ? round(($rl['amount'] / $totalRev) * 100, 1) : 0.0;
                }
                unset($rl);

                // Expenses by Level-2 fixed parent & Level-3 items
                $expSt = $pdo->prepare("
                    SELECT a.id, a.code, a.short_name AS name, a.parent_id,
                           COALESCE(p.code, '5080') AS parent_code,
                           COALESCE(p.slug, 'grp_exp_misc') AS parent_slug,
                           COALESCE(p.name, 'مصروفات أخرى') AS parent_name,
                           COALESCE(SUM(CASE WHEN e.id IS NOT NULL THEN (l.debit - l.credit) ELSE 0 END), 0) AS amount,
                           COUNT(DISTINCT CASE WHEN e.id IS NOT NULL AND e.status='posted' AND e.ref_type<>'reversal' AND e.is_opening=0 THEN e.id END) AS cnt
                    FROM fp_accounts a
                    LEFT JOIN fp_accounts p ON p.id = a.parent_id
                    LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                    LEFT JOIN fp_journal_entries e ON e.id = l.entry_id AND e.entry_date BETWEEN ? AND ? {$toolSql}
                    WHERE a.type = 'expense' AND a.is_group = 0
                    GROUP BY a.id, a.code, a.short_name, a.parent_id, p.code, p.slug, p.name
                    ORDER BY COALESCE(p.code, '5080') ASC, amount DESC, a.code ASC
                ");
                $expSt->execute(array_merge([$from, $to], $toolPar));
                $expRows = $expSt->fetchAll();

                $prevExpMap = [];
                if ($hasPrev) {
                    $peSt = $pdo->prepare("
                        SELECT l.account_id, COALESCE(SUM(l.debit - l.credit), 0) AS amount
                        FROM fp_journal_lines l
                        JOIN fp_journal_entries e ON e.id = l.entry_id
                        JOIN fp_accounts a ON a.id = l.account_id
                        WHERE a.type = 'expense' AND a.is_group = 0 AND e.entry_date BETWEEN ? AND ? {$toolSql}
                        GROUP BY l.account_id
                    ");
                    $peSt->execute(array_merge([$prevFrom, $prevTo], $toolPar));
                    foreach ($peSt->fetchAll() as $pe) {
                        $prevExpMap[(int) $pe['account_id']] = fp_r2($pe['amount']);
                    }
                }

                $nonOpSlugs = ['grp_exp_tax', 'grp_exp_misc'];
                $opGroupsMap = [];
                $nonOpGroupsMap = [];
                $totalOpExp = 0.0;
                $totalPrevOpExp = 0.0;
                $totalNonOpExp = 0.0;
                $totalPrevNonOpExp = 0.0;

                foreach ($expRows as $er) {
                    $amt = fp_r2($er['amount']);
                    $pAmt = $prevExpMap[(int) $er['id']] ?? 0.0;
                    if ($amt == 0.0 && $pAmt == 0.0) continue;
                    $pSlug = (string) $er['parent_slug'];
                    $isNonOp = in_array($pSlug, $nonOpSlugs, true);
                    $targetMap = &$opGroupsMap;
                    if ($isNonOp) {
                        $targetMap = &$nonOpGroupsMap;
                        $totalNonOpExp = fp_r2($totalNonOpExp + $amt);
                        $totalPrevNonOpExp = fp_r2($totalPrevNonOpExp + $pAmt);
                    } else {
                        $totalOpExp = fp_r2($totalOpExp + $amt);
                        $totalPrevOpExp = fp_r2($totalPrevOpExp + $pAmt);
                    }
                    if (!isset($targetMap[$pSlug])) {
                        $targetMap[$pSlug] = [
                            'slug'       => $pSlug,
                            'code'       => (string) $er['parent_code'],
                            'name'       => (string) $er['parent_name'],
                            'total'      => 0.0,
                            'prev_total' => 0.0,
                            'items'      => [],
                        ];
                    }
                    $targetMap[$pSlug]['total'] = fp_r2($targetMap[$pSlug]['total'] + $amt);
                    $targetMap[$pSlug]['prev_total'] = fp_r2($targetMap[$pSlug]['prev_total'] + $pAmt);
                    $targetMap[$pSlug]['items'][] = [
                        'account_id' => (int) $er['id'],
                        'code'       => (string) $er['code'],
                        'name'       => (string) $er['name'],
                        'cnt'        => (int) $er['cnt'],
                        'amount'     => $amt,
                        'prev'       => $pAmt,
                        'diff'       => fp_r2($amt - $pAmt),
                    ];
                }
                unset($targetMap);

                $grossProfit     = $totalRev;
                $prevGrossProfit = $totalPrevRev;
                $opProfit        = fp_r2($grossProfit - $totalOpExp);
                $prevOpProfit    = fp_r2($prevGrossProfit - $totalPrevOpExp);
                $totalAllExp     = fp_r2($totalOpExp + $totalNonOpExp);
                $netProfit       = fp_r2($opProfit - $totalNonOpExp);
                $prevNetProfit   = fp_r2($prevOpProfit - $totalPrevNonOpExp);

                // Debt collections in period (shows cash realized from prior/current credit sales)
                $colSt = $pdo->prepare("
                    SELECT COALESCE(SUM(e.cost_amount), 0)
                    FROM fp_journal_entries e
                    WHERE e.entry_date BETWEEN ? AND ? AND e.status = 'posted' AND e.ref_type = 'debt_collect'
                ");
                $colSt->execute([$from, $to]);
                $debtCollected = fp_r2($colSt->fetchColumn());

                $collectedRev = fp_r2((float) $volRow['p_cash'] + (float) $volRow['p_bal']);
                $creditRev    = fp_r2((float) $volRow['p_cred']);

                fp_json([
                    'ok'           => true,
                    'view'         => 'pnl',
                    'period_title' => $pTitle,
                    'from'         => $from,
                    'to'           => $to,
                    'has_prev'     => $hasPrev,
                    'prev_from'    => $prevFrom,
                    'prev_to'      => $prevTo,
                    'tool'         => $tool,
                    'turnover'     => fp_r2($volRow['turnover']),
                    'ops_count'    => (int) $volRow['ops_cnt'],
                    'revenues'     => $revList,
                    'total_rev'    => $totalRev,
                    'prev_rev'     => $totalPrevRev,
                    'gross_profit' => $grossProfit,
                    'prev_gross'   => $prevGrossProfit,
                    'gross_margin' => $totalRev > 0 ? round(($grossProfit / $totalRev) * 100, 1) : 0.0,
                    'op_expenses'  => array_values($opGroupsMap),
                    'total_op_exp' => $totalOpExp,
                    'prev_op_exp'  => $totalPrevOpExp,
                    'op_profit'    => $opProfit,
                    'prev_op_prof' => $prevOpProfit,
                    'op_margin'    => $totalRev > 0 ? round(($opProfit / $totalRev) * 100, 1) : 0.0,
                    'non_op_items' => array_values($nonOpGroupsMap),
                    'total_non_op' => $totalNonOpExp,
                    'total_exp'    => $totalAllExp,
                    'net_profit'   => $netProfit,
                    'prev_net'     => $prevNetProfit,
                    'net_margin'   => $totalRev > 0 ? round(($netProfit / $totalRev) * 100, 1) : 0.0,
                    'cash_bridge'  => [
                        'book_net'       => $netProfit,
                        'collected_rev'  => $collectedRev,
                        'credit_rev'     => $creditRev,
                        'debt_collected' => $debtCollected,
                        'realized_net'   => fp_r2($collectedRev - $totalAllExp),
                    ],
                ]);
            }

            // ── 2) قائمة التدفقات النقدية (Cash Flow: Direct + Indirect) ──
            if ($view === 'cashflow') {
                $allAccs = $pdo->query('SELECT id, code, slug, short_name, ui_group, type, normal_side, is_group FROM fp_accounts WHERE is_group = 0')->fetchAll();
                $accMap = [];
                $cashIds = [];
                foreach ($allAccs as $a) {
                    $aid = (int) $a['id'];
                    $accMap[$aid] = $a;
                    if ($a['type'] === 'asset' && !in_array($a['ui_group'], ['recv', 'fixed', 'group'], true)) {
                        $cashIds[$aid] = true;
                    }
                }
                $cashIdList = array_keys($cashIds);
                $cashPh = $cashIdList ? implode(',', array_fill(0, count($cashIdList), '?')) : '0';

                $openCash = 0.0;
                if ($period !== 'all' && !empty($cashIdList)) {
                    $opSt = $pdo->prepare("
                        SELECT COALESCE(SUM(l.debit - l.credit), 0)
                        FROM fp_journal_lines l
                        JOIN fp_journal_entries e ON e.id = l.entry_id
                        WHERE l.account_id IN ({$cashPh}) AND e.entry_date < ?
                    ");
                    $opSt->execute(array_merge($cashIdList, [$from]));
                    $openCash = fp_r2($opSt->fetchColumn());
                }

                $endCash = 0.0;
                if (!empty($cashIdList)) {
                    $edSt = $pdo->prepare("
                        SELECT COALESCE(SUM(l.debit - l.credit), 0)
                        FROM fp_journal_lines l
                        JOIN fp_journal_entries e ON e.id = l.entry_id
                        WHERE l.account_id IN ({$cashPh}) AND e.entry_date <= ?
                    ");
                    $edSt->execute(array_merge($cashIdList, [$to]));
                    $endCash = fp_r2($edSt->fetchColumn());
                }
                $netCashChange = fp_r2($endCash - $openCash);

                // Fetch all entries & lines inside $from..$to (respecting period='all' starting from first entry)
                $cfSt = $pdo->prepare("
                    SELECT e.id AS entry_id, e.ref_type, e.description, e.is_opening, e.cost_amount,
                           l.account_id, l.debit, l.credit
                    FROM fp_journal_entries e
                    JOIN fp_journal_lines l ON l.entry_id = e.id
                    WHERE e.entry_date BETWEEN ? AND ?
                    ORDER BY e.id ASC, l.id ASC
                ");
                $cfSt->execute([$from, $to]);
                $byEntry = [];
                foreach ($cfSt->fetchAll() as $row) {
                    $eid = (int) $row['entry_id'];
                    if (!isset($byEntry[$eid])) {
                        $byEntry[$eid] = [
                            'ref_type'    => (string) $row['ref_type'],
                            'description' => (string) $row['description'],
                            'is_opening'  => (int) $row['is_opening'],
                            'cost_amount' => (float) $row['cost_amount'],
                            'lines'       => [],
                        ];
                    }
                    $byEntry[$eid]['lines'][] = $row;
                }

                $opBuckets = [
                    'srv_inflow'  => ['label' => 'تحصيلات وعمولات الخدمات الفورية (صافي التدفق)', 'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                    'debt_col'    => ['label' => 'تحصيلات عملاء البيع الآجل',                    'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                    'rep_flow'    => ['label' => 'مدفوعات ومقدمات مندوبي الشحن',               'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                    'exp_out'     => ['label' => 'المصروفات التشغيلية المدفوعة نقداً',          'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                    'other_op'    => ['label' => 'تسويات ديون وبنود تشغيلية أخرى',             'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                ];
                $invBuckets = [
                    'fixed_in'    => ['label' => 'متحصلات بيع أصول أو معدات',                  'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                    'fixed_out'   => ['label' => 'شراء أجهزة ومعدات وأصول ثابتة',              'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                ];
                $finBuckets = [
                    'cap_in'      => ['label' => 'تمويل ورأس مال مضاف (بما فيها الافتتاحي)',   'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                    'draw_out'    => ['label' => 'مسحوبات وتوزيعات المالك',                     'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                    'other_fin'   => ['label' => 'تمويل وقروض وأمانات غير (إن وُجدت)',          'in' => 0.0, 'out' => 0.0, 'cnt' => 0],
                ];
                $internalCount = 0;
                $internalVolume = 0.0;

                foreach ($byEntry as $en) {
                    $cashDeltaC = 0;
                    $touchesCash = false;
                    $touchesFixed = false;
                    $touchesEquity = false;
                    $touchesRevExp = false;
                    $nonCashCounterparts = [];

                    foreach ($en['lines'] as $ln) {
                        $aid = (int) $ln['account_id'];
                        $acc = $accMap[$aid] ?? null;
                        if (!$acc) continue;
                        $dC = fp_to_cents($ln['debit']);
                        $cC = fp_to_cents($ln['credit']);
                        if (isset($cashIds[$aid])) {
                            $touchesCash = true;
                            $cashDeltaC += ($dC - $cC);
                        } else {
                            $nonCashCounterparts[] = $acc;
                            if ($acc['ui_group'] === 'fixed') $touchesFixed = true;
                            if ($acc['type'] === 'equity' && $acc['slug'] !== 'pos_clearing') $touchesEquity = true;
                            if (in_array($acc['type'], ['revenue', 'expense'], true)) $touchesRevExp = true;
                        }
                    }

                    if (!$touchesCash) continue;
                    if ($cashDeltaC === 0) {
                        $internalCount++;
                        $internalVolume = fp_r2($internalVolume + $en['cost_amount']);
                        continue;
                    }

                    $delta = fp_from_cents($cashDeltaC);
                    $ref = $en['ref_type'];

                    // Classify into Operating / Investing / Financing
                    $isFin = in_array($ref, ['capital_deposit', 'owner_withdraw', 'balance_adjust', 'manual_pay'], true)
                        || ($en['is_opening'] === 1)
                        || ($touchesEquity && !$touchesRevExp && !$touchesFixed);
                    $isInv = !$isFin && $touchesFixed;

                    if ($isFin) {
                        $key = ($ref === 'owner_withdraw' || ($delta < 0 && $ref !== 'manual_pay')) ? 'draw_out'
                            : (($ref === 'manual_pay') ? 'other_fin' : 'cap_in');
                        if ($delta >= 0) $finBuckets[$key]['in'] = fp_r2($finBuckets[$key]['in'] + $delta);
                        else $finBuckets[$key]['out'] = fp_r2($finBuckets[$key]['out'] + abs($delta));
                        $finBuckets[$key]['cnt']++;
                    } elseif ($isInv) {
                        $key = $delta >= 0 ? 'fixed_in' : 'fixed_out';
                        if ($delta >= 0) $invBuckets[$key]['in'] = fp_r2($invBuckets[$key]['in'] + $delta);
                        else $invBuckets[$key]['out'] = fp_r2($invBuckets[$key]['out'] + abs($delta));
                        $invBuckets[$key]['cnt']++;
                    } else {
                        if (in_array($ref, ['service', 'service_credit'], true)) $key = 'srv_inflow';
                        elseif ($ref === 'debt_collect') $key = 'debt_col';
                        elseif (in_array($ref, ['rep_pay', 'rep_advance', 'rep_credit', 'rep_use_advance'], true)) $key = 'rep_flow';
                        elseif ($ref === 'expense') $key = 'exp_out';
                        else $key = 'other_op';

                        if ($delta >= 0) $opBuckets[$key]['in'] = fp_r2($opBuckets[$key]['in'] + $delta);
                        else $opBuckets[$key]['out'] = fp_r2($opBuckets[$key]['out'] + abs($delta));
                        $opBuckets[$key]['cnt']++;
                    }
                }

                $sumBuckets = function (array $buckets): array {
                    $rows = [];
                    $net = 0.0;
                    foreach ($buckets as $k => $b) {
                        $bNet = fp_r2($b['in'] - $b['out']);
                        $net = fp_r2($net + $bNet);
                        $rows[] = [
                            'key'   => $k,
                            'label' => $b['label'],
                            'in'    => $b['in'],
                            'out'   => $b['out'],
                            'net'   => $bNet,
                            'cnt'   => $b['cnt'],
                        ];
                    }
                    return ['rows' => $rows, 'net' => $net];
                };
                $opRes  = $sumBuckets($opBuckets);
                $invRes = $sumBuckets($invBuckets);
                $finRes = $sumBuckets($finBuckets);

                // Indirect Method Reconciliation (Net Profit -> Operating Cash Flow)
                $reSt = $pdo->prepare("
                    SELECT a.slug, a.type,
                           COALESCE(SUM(l.debit), 0) AS sd,
                           COALESCE(SUM(l.credit), 0) AS sc
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE e.entry_date BETWEEN ? AND ? AND a.is_group = 0
                    GROUP BY a.slug, a.type
                ");
                $reSt->execute([$from, $to]);
                $indRev = 0.0; $indExp = 0.0;
                $dCustRecv = 0.0; $dRepAdv = 0.0; $dRepDebt = 0.0; $dOtherPay = 0.0; $dPosClr = 0.0; $deprAdd = 0.0;
                foreach ($reSt->fetchAll() as $ir) {
                    $sd = (float) $ir['sd']; $sc = (float) $ir['sc'];
                    if ($ir['type'] === 'revenue') $indRev = fp_r2($indRev + ($sc - $sd));
                    elseif ($ir['type'] === 'expense') $indExp = fp_r2($indExp + ($sd - $sc));
                    elseif ($ir['slug'] === 'cust_recv') $dCustRecv = fp_r2(-($sd - $sc));
                    elseif ($ir['slug'] === 'rep_advance') $dRepAdv = fp_r2(-($sd - $sc));
                    elseif ($ir['slug'] === 'rep_debt') $dRepDebt = fp_r2($sc - $sd);
                    elseif ($ir['slug'] === 'other_pay') $dOtherPay = fp_r2($sc - $sd);
                    elseif ($ir['slug'] === 'pos_clearing') $dPosClr = fp_r2($sc - $sd);
                    elseif ($ir['slug'] === 'accum_depr') $deprAdd = fp_r2($sc - $sd);
                }
                $indNetProfit = fp_r2($indRev - $indExp);
                $indWorkSum = fp_r2($indNetProfit + $deprAdd + $dCustRecv + $dRepAdv + $dRepDebt + $dOtherPay + $dPosClr);
                $indBridge = fp_r2($opRes['net'] - $indWorkSum);

                $indLines = [
                    ['label' => 'صافي الربح الدفتري للفترة',                       'amount' => $indNetProfit, 'kind' => 'base'],
                    ['label' => '+ الإهلاك (مصروف غير نقدي)',                      'amount' => $deprAdd,      'kind' => 'adj'],
                    ['label' => 'التغير في مستحقات عملاء الآجل',                  'amount' => $dCustRecv,    'kind' => 'wc'],
                    ['label' => 'التغير في مقدمات مندوبي الشحن',                  'amount' => $dRepAdv,      'kind' => 'wc'],
                    ['label' => 'التغير في آجل مندوبي الشحن (المستحق علينا)',     'amount' => $dRepDebt,     'kind' => 'wc'],
                    ['label' => 'التغير في الموردين والديون الأخرى',              'amount' => $dOtherPay,    'kind' => 'wc'],
                    ['label' => 'التغير في تسويات مبيعات الكارت (POS)',           'amount' => $dPosClr,      'kind' => 'wc'],
                ];
                if (abs($indBridge) >= 0.01) {
                    $indLines[] = ['label' => 'تسويات وبنود تشغيلية أخرى غير متكررة', 'amount' => $indBridge, 'kind' => 'adj'];
                }

                // Total current actual cash + digital from accounts table for instant comparison
                $curActualCash = fp_r2($pdo->query("SELECT COALESCE(SUM(balance),0) FROM fp_accounts WHERE is_group=0 AND type='asset' AND ui_group NOT IN ('recv','fixed','group')")->fetchColumn());

                fp_json([
                    'ok'                         => true,
                    'view'                       => 'cashflow',
                    'period_title'               => $pTitle,
                    'from'                       => $from,
                    'to'                         => $to,
                    'opening_cash'               => $openCash,
                    'ending_cash'                => $endCash,
                    'current_actual_cash'        => $curActualCash,
                    'net_change'                 => $netCashChange,
                    'book_net_profit'            => $indNetProfit,
                    'internal_transfers_count'   => $internalCount,
                    'internal_transfers_volume'  => $internalVolume,
                    'operating'                  => $opRes,
                    'investing'                  => $invRes,
                    'financing'                  => $finRes,
                    'indirect_lines'             => $indLines,
                    'reconciled'                 => (fp_r2($openCash + $opRes['net'] + $invRes['net'] + $finRes['net']) === $endCash),
                ]);
            }

            // ── 3) الميزانية العمومية + المؤشرات (CFO) + تحليل 12 شهر ──
            if ($view === 'balancesheet') {
                $asYear = (int) substr($asOf, 0, 4);
                $asYearStart = sprintf('%04d-01-01', $asYear);

                // As-of balances for all leaf accounts
                $bsSt = $pdo->prepare("
                    SELECT a.id, a.code, a.slug, a.name, a.short_name, a.ui_group, a.type, a.normal_side,
                           COALESCE(SUM(l.debit), 0) AS sd,
                           COALESCE(SUM(l.credit), 0) AS sc
                    FROM fp_accounts a
                    LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                        AND l.entry_id IN (SELECT id FROM fp_journal_entries WHERE entry_date <= ?)
                    WHERE a.is_group = 0
                    GROUP BY a.id, a.code, a.slug, a.name, a.short_name, a.ui_group, a.type, a.normal_side
                    ORDER BY a.sort_order ASC, a.code ASC
                ");
                $bsSt->execute([$asOf]);

                $curAssets = []; $fixedAssets = []; $curLiab = [];
                $totCash = 0.0; $totDigital = 0.0; $totRecv = 0.0; $totFixedNet = 0.0;
                $totCurLiab = 0.0; $capBase = 0.0; $drawings = 0.0; $posClr = 0.0;

                foreach ($bsSt->fetchAll() as $r) {
                    $bal = $r['normal_side'] === 'debit'
                        ? fp_r2((float) $r['sd'] - (float) $r['sc'])
                        : fp_r2((float) $r['sc'] - (float) $r['sd']);
                    $aid = (int) $r['id'];

                    if ($r['type'] === 'asset') {
                        if ($r['ui_group'] === 'fixed') {
                            $signed = $r['normal_side'] === 'debit' ? $bal : -$bal;
                            $totFixedNet = fp_r2($totFixedNet + $signed);
                            $fixedAssets[] = ['account_id' => $aid, 'code' => $r['code'], 'name' => $r['short_name'], 'amount' => $signed];
                        } else {
                            if ($r['ui_group'] === 'cash') $totCash = fp_r2($totCash + $bal);
                            elseif ($r['ui_group'] === 'recv') $totRecv = fp_r2($totRecv + $bal);
                            else $totDigital = fp_r2($totDigital + $bal);

                            $catLbl = $r['ui_group'] === 'cash' ? 'نقدية بالخزينة'
                                : ($r['ui_group'] === 'recv' ? 'عملاء ومستحقات' : 'مكن ومحافظ إلكترونية');
                            $curAssets[] = ['account_id' => $aid, 'code' => $r['code'], 'name' => $r['short_name'], 'cat' => $catLbl, 'ui_group' => $r['ui_group'], 'amount' => $bal];
                        }
                    } elseif ($r['type'] === 'liability') {
                        $totCurLiab = fp_r2($totCurLiab + $bal);
                        $curLiab[] = ['account_id' => $aid, 'code' => $r['code'], 'name' => $r['short_name'], 'amount' => $bal];
                    } elseif ($r['type'] === 'equity') {
                        if ($r['slug'] === 'drawings') $drawings = fp_r2($drawings + $bal);
                        elseif ($r['slug'] === 'pos_clearing') $posClr = fp_r2($posClr + $bal);
                        else $capBase = fp_r2($capBase + $bal);
                    }
                }

                // Retained earnings (< $asYearStart) vs YTD Net Profit ($asYearStart..$asOf)
                $reQ = $pdo->prepare("
                    SELECT CASE WHEN e.entry_date < ? THEN 'prior' ELSE 'ytd' END AS bucket,
                           COALESCE(SUM(CASE WHEN a.type = 'revenue' THEN (l.credit - l.debit) ELSE 0 END), 0) AS rev,
                           COALESCE(SUM(CASE WHEN a.type = 'expense' THEN (l.debit - l.credit) ELSE 0 END), 0) AS exp
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE e.entry_date <= ? AND a.type IN ('revenue', 'expense')
                    GROUP BY bucket
                ");
                $reQ->execute([$asYearStart, $asOf]);
                $priorNet = 0.0; $ytdRev = 0.0; $ytdExp = 0.0; $ytdNet = 0.0;
                foreach ($reQ->fetchAll() as $row) {
                    if ($row['bucket'] === 'prior') {
                        $priorNet = fp_r2((float) $row['rev'] - (float) $row['exp']);
                    } else {
                        $ytdRev = fp_r2($row['rev']);
                        $ytdExp = fp_r2($row['exp']);
                        $ytdNet = fp_r2($ytdRev - $ytdExp);
                    }
                }

                $totCurAssets = fp_r2($totCash + $totDigital + $totRecv);
                $totAssets    = fp_r2($totCurAssets + $totFixedNet);
                $totEquity    = fp_r2($capBase + $priorNet + $ytdNet - $drawings + $posClr);
                $totClaims    = fp_r2($totCurLiab + $totEquity);
                $balanceGap   = fp_r2($totAssets - $totClaims);

                // CFO Ratios
                $totCashDigital = fp_r2($totCash + $totDigital);
                $currentRatio   = $totCurLiab > 0 ? round($totCurAssets / $totCurLiab, 2) : null;
                $roePct         = $totEquity > 0 ? round(($ytdNet / $totEquity) * 100, 1) : 0.0;
                $netMarginPct   = $ytdRev > 0 ? round(($ytdNet / $ytdRev) * 100, 1) : 0.0;

                $debtRow = $pdo->query("SELECT COALESCE(SUM(total_amount),0) AS tot, COALESCE(SUM(paid_amount),0) AS paid FROM fp_debts WHERE kind='receivable' AND status<>'voided'")->fetch();
                $collRatePct = (float) $debtRow['tot'] > 0 ? round(((float) $debtRow['paid'] / (float) $debtRow['tot']) * 100, 1) : 100.0;

                // Cash Runway: average daily operating expense in last 90 days up to $asOf
                $d90 = date('Y-m-d', strtotime($asOf . ' -89 days'));
                $burnSt = $pdo->prepare("
                    SELECT COALESCE(SUM(l.debit - l.credit), 0) AS exp90
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE a.type = 'expense' AND a.is_group = 0 AND e.entry_date BETWEEN ? AND ?
                ");
                $burnSt->execute([$d90, $asOf]);
                $exp90 = fp_r2($burnSt->fetchColumn());
                $avgDailyBurn = fp_r2($exp90 / 90);
                $runwayDays = $avgDailyBurn > 0 ? (int) round($totCashDigital / $avgDailyBurn) : null;

                // 12-Month Revenue / Expense / Net Profit Analysis for $year
                $m12St = $pdo->prepare("
                    SELECT MONTH(e.entry_date) AS m,
                           COALESCE(SUM(CASE WHEN a.type = 'revenue' THEN (l.credit - l.debit) ELSE 0 END), 0) AS rev,
                           COALESCE(SUM(CASE WHEN a.type = 'expense' THEN (l.debit - l.credit) ELSE 0 END), 0) AS exp
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE YEAR(e.entry_date) = ? AND a.type IN ('revenue','expense')
                    GROUP BY m
                ");
                $m12St->execute([$year]);
                $m12Map = [];
                foreach ($m12St->fetchAll() as $mr) {
                    $m12Map[(int) $mr['m']] = ['rev' => fp_r2($mr['rev']), 'exp' => fp_r2($mr['exp'])];
                }
                $arMonths = [1=>'يناير',2=>'فبراير',3=>'مارس',4=>'أبريل',5=>'مايو',6=>'يونيو',7=>'يوليو',8=>'أغسطس',9=>'سبتمبر',10=>'أكتوبر',11=>'نوفمبر',12=>'ديسمبر'];
                $monthly12 = [];
                for ($m = 1; $m <= 12; $m++) {
                    $r = $m12Map[$m]['rev'] ?? 0.0;
                    $x = $m12Map[$m]['exp'] ?? 0.0;
                    $monthly12[] = ['m' => $m, 'label' => $arMonths[$m], 'rev' => $r, 'exp' => $x, 'net' => fp_r2($r - $x)];
                }

                // Tool / Sector Profitability for $year (excludes internal transfers)
                $secSt = $pdo->prepare("
                    SELECT e.ui_cat AS slug,
                           COALESCE(t.name, CASE WHEN e.ui_cat='cash' THEN 'الخزينة والمباشر' ELSE e.ui_cat END) AS name,
                           COUNT(*) AS cnt,
                           COALESCE(SUM(e.sale_amount), 0) AS volume,
                           COALESCE(SUM(e.profit_amount), 0) AS profit
                    FROM fp_journal_entries e
                    LEFT JOIN fp_tools t ON t.slug = e.ui_cat
                    WHERE YEAR(e.entry_date) = ? AND e.status = 'posted' AND e.ref_type IN ('service','service_credit')
                    GROUP BY e.ui_cat, t.name
                    ORDER BY profit DESC
                ");
                $secSt->execute([$year]);
                $sectors = [];
                foreach ($secSt->fetchAll() as $sr) {
                    $vol = fp_r2($sr['volume']);
                    $prof = fp_r2($sr['profit']);
                    $sectors[] = [
                        'slug'   => (string) $sr['slug'],
                        'name'   => (string) $sr['name'],
                        'cnt'    => (int) $sr['cnt'],
                        'volume' => $vol,
                        'profit' => $prof,
                        'margin' => $vol > 0 ? round(($prof / $vol) * 100, 2) : 0.0,
                    ];
                }

                // Top 10 Expense Items for $year
                $top10St = $pdo->prepare("
                    SELECT a.id, a.code, a.short_name AS name, COALESCE(p.name, 'أخرى') AS group_name,
                           COALESCE(SUM(l.debit - l.credit), 0) AS total
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    LEFT JOIN fp_accounts p ON p.id = a.parent_id
                    WHERE YEAR(e.entry_date) = ? AND a.type = 'expense' AND a.is_group = 0
                    GROUP BY a.id, a.code, a.short_name, p.name
                    HAVING total > 0
                    ORDER BY total DESC
                    LIMIT 10
                ");
                $top10St->execute([$year]);
                $top10Exp = $top10St->fetchAll();
                $yrTotRev = array_sum(array_column($monthly12, 'rev'));
                $yrTotExp = array_sum(array_column($monthly12, 'exp'));

                fp_json([
                    'ok'               => true,
                    'view'             => 'balancesheet',
                    'as_of'            => $asOf,
                    'year'             => $year,
                    'current_assets'   => $curAssets,
                    'fixed_assets'     => $fixedAssets,
                    'tot_cash'         => $totCash,
                    'tot_digital'      => $totDigital,
                    'tot_cash_digital' => $totCashDigital,
                    'tot_recv'         => $totRecv,
                    'tot_cur_assets'   => $totCurAssets,
                    'tot_fixed_net'    => $totFixedNet,
                    'tot_assets'       => $totAssets,
                    'current_liab'     => $curLiab,
                    'tot_cur_liab'     => $totCurLiab,
                    'equity'           => [
                        'capital_base'     => $capBase,
                        'retained'         => $priorNet,
                        'current_net'      => $ytdNet,
                        'drawings'         => $drawings,
                        'pos_clearing'     => $posClr,
                        'total_equity'     => $totEquity,
                    ],
                    'tot_claims'       => $totClaims,
                    'balance_gap'      => $balanceGap,
                    'is_balanced'      => (abs($balanceGap) < 0.01),
                    'three_link'       => [
                        'pnl_ytd_net'     => $ytdNet,
                        'bs_ytd_net'      => $ytdNet,
                        'cf_ending_cash'  => $totCashDigital,
                        'bs_cash_digital' => $totCashDigital,
                    ],
                    'ratios'           => [
                        'current_ratio'       => $currentRatio,
                        'roe_pct'             => $roePct,
                        'net_margin_pct'      => $netMarginPct,
                        'collection_rate_pct' => $collRatePct,
                        'avg_daily_burn'      => $avgDailyBurn,
                        'cash_runway_days'    => $runwayDays,
                    ],
                    'monthly_12'       => $monthly12,
                    'yr_total_rev'     => fp_r2($yrTotRev),
                    'yr_total_exp'     => fp_r2($yrTotExp),
                    'yr_exp_to_rev'    => $yrTotRev > 0 ? round(($yrTotExp / $yrTotRev) * 100, 1) : 0.0,
                    'sectors'          => $sectors,
                    'top_10_expenses'  => $top10Exp,
                ]);
            }

            // ── 4) الموازنة التقديرية وتوقع السيولة (12 شهر) ──
            if ($view === 'budget') {
                $accs = $pdo->query("
                    SELECT a.id, a.code, a.short_name AS name, a.type, COALESCE(p.name, '') AS parent_name
                    FROM fp_accounts a
                    LEFT JOIN fp_accounts p ON p.id = a.parent_id
                    WHERE a.is_group = 0 AND a.is_active = 1 AND a.type IN ('revenue','expense')
                    ORDER BY a.type ASC, a.code ASC
                ")->fetchAll();

                $bSt = $pdo->prepare('SELECT account_id, month, planned_amount FROM fp_budgets WHERE year = ?');
                $bSt->execute([$year]);
                $planMap = [];
                foreach ($bSt->fetchAll() as $br) {
                    $planMap[(int) $br['account_id']][(int) $br['month']] = fp_r2($br['planned_amount']);
                }

                $aSt = $pdo->prepare("
                    SELECT l.account_id, MONTH(e.entry_date) AS m,
                           SUM(CASE WHEN a.type = 'revenue' THEN (l.credit - l.debit) ELSE (l.debit - l.credit) END) AS actual_amt
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE YEAR(e.entry_date) = ? AND a.type IN ('revenue','expense') AND a.is_group = 0
                    GROUP BY l.account_id, m
                ");
                $aSt->execute([$year]);
                $actMap = [];
                foreach ($aSt->fetchAll() as $ar) {
                    $actMap[(int) $ar['account_id']][(int) $ar['m']] = fp_r2($ar['actual_amt']);
                }

                $items = [];
                $totPlanRev = 0.0; $totActRev = 0.0;
                $totPlanExp = 0.0; $totActExp = 0.0;
                $alerts = [];

                foreach ($accs as $a) {
                    $aid = (int) $a['id'];
                    $months = [];
                    $sumP = 0.0; $sumA = 0.0;
                    for ($m = 1; $m <= 12; $m++) {
                        $p = $planMap[$aid][$m] ?? 0.0;
                        $act = $actMap[$aid][$m] ?? 0.0;
                        $sumP = fp_r2($sumP + $p);
                        $sumA = fp_r2($sumA + $act);
                        $months[$m] = ['planned' => $p, 'actual' => $act];
                    }
                    $var = fp_r2($sumA - $sumP);
                    $varPct = $sumP > 0 ? round(($var / $sumP) * 100, 1) : null;
                    $over = ($a['type'] === 'expense' && $sumP > 0 && $sumA > $sumP);
                    if ($over) {
                        $alerts[] = ['name' => $a['name'], 'planned' => $sumP, 'actual' => $sumA, 'over' => fp_r2($sumA - $sumP)];
                    }
                    if ($a['type'] === 'revenue') {
                        $totPlanRev = fp_r2($totPlanRev + $sumP);
                        $totActRev  = fp_r2($totActRev + $sumA);
                    } else {
                        $totPlanExp = fp_r2($totPlanExp + $sumP);
                        $totActExp  = fp_r2($totActExp + $sumA);
                    }
                    $items[] = [
                        'account_id'  => $aid,
                        'code'        => (string) $a['code'],
                        'name'        => (string) $a['name'],
                        'type'        => (string) $a['type'],
                        'parent_name' => (string) $a['parent_name'],
                        'months'      => $months,
                        'tot_planned' => $sumP,
                        'tot_actual'  => $sumA,
                        'variance'    => $var,
                        'var_pct'     => $varPct,
                        'over_budget' => $over,
                    ];
                }

                // 12-Month Rolling Cash Forecast starting next month
                $curCashNow = fp_r2($pdo->query("SELECT COALESCE(SUM(balance),0) FROM fp_accounts WHERE is_group=0 AND type='asset' AND ui_group NOT IN ('recv','fixed','group')")->fetchColumn());
                $openRecv   = fp_r2($pdo->query("SELECT COALESCE(SUM(balance),0) FROM fp_accounts WHERE slug IN ('cust_recv','rep_advance')")->fetchColumn());
                $openPay    = fp_r2($pdo->query("SELECT COALESCE(SUM(balance),0) FROM fp_accounts WHERE slug IN ('rep_debt','other_pay')")->fetchColumn());

                // Historical monthly average fallback from last 90 days
                $d90 = date('Y-m-d', strtotime($today . ' -89 days'));
                $avgQ = $pdo->prepare("
                    SELECT COALESCE(SUM(CASE WHEN a.type='revenue' THEN (l.credit - l.debit) ELSE 0 END), 0) AS rev,
                           COALESCE(SUM(CASE WHEN a.type='expense' THEN (l.debit - l.credit) ELSE 0 END), 0) AS exp,
                           COUNT(DISTINCT e.entry_date) AS active_days
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    JOIN fp_accounts a ON a.id = l.account_id
                    WHERE e.entry_date BETWEEN ? AND ? AND a.type IN ('revenue','expense')
                ");
                $avgQ->execute([$d90, $today]);
                $avgR = $avgQ->fetch();
                $histActDays = max(1, (int) ($avgR['active_days'] ?? 0));
                $scaleMonth = min(30.0, 30.0) / max(1, min(30, $histActDays));
                $histMonthlyRev = fp_r2(((float) $avgR['rev'] / $histActDays) * 26); // ~26 working days/month
                $histMonthlyExp = fp_r2(((float) $avgR['exp'] / $histActDays) * 26);

                $arMonths = [1=>'يناير',2=>'فبراير',3=>'مارس',4=>'أبريل',5=>'مايو',6=>'يونيو',7=>'يوليو',8=>'أغسطس',9=>'سبتمبر',10=>'أكتوبر',11=>'نوفمبر',12=>'ديسمبر'];
                $forecast = [];
                $runCash = $curCashNow;
                $baseMonthTs = strtotime(date('Y-m-01'));
                for ($i = 0; $i < 12; $i++) {
                    $ts = strtotime("+{$i} month", $baseMonthTs);
                    $fY = (int) date('Y', $ts);
                    $fM = (int) date('n', $ts);
                    $debtIn  = ($i === 0) ? fp_r2($openRecv * 0.6) : (($i === 1) ? fp_r2($openRecv * 0.4) : 0.0);
                    $debtOut = ($i === 0) ? fp_r2($openPay * 0.6)  : (($i === 1) ? fp_r2($openPay * 0.4)  : 0.0);

                    // Realistic Cash Forecast strictly from actual last-90-days performance + open receivables/payables
                    $netM    = fp_r2(($histMonthlyRev + $debtIn) - ($histMonthlyExp + $debtOut));
                    $runCash = fp_r2($runCash + $netM);
                    $forecast[] = [
                        'ym'       => sprintf('%04d-%02d', $fY, $fM),
                        'label'    => $arMonths[$fM] . ' ' . $fY,
                        'inflow'   => fp_r2($histMonthlyRev + $debtIn),
                        'outflow'  => fp_r2($histMonthlyExp + $debtOut),
                        'net'      => $netM,
                        'end_cash' => $runCash,
                        'status'   => $runCash < 0 ? 'deficit' : ($netM < 0 && $runCash < ($histMonthlyExp * 0.5) ? 'tight' : 'ok'),
                    ];
                }

                fp_json([
                    'ok'               => true,
                    'view'             => 'budget',
                    'year'             => $year,
                    'items'            => $items,
                    'tot_plan_rev'     => $totPlanRev,
                    'tot_act_rev'      => $totActRev,
                    'tot_plan_exp'     => $totPlanExp,
                    'tot_act_exp'      => $totActExp,
                    'alerts'           => $alerts,
                    'cur_cash'         => $curCashNow,
                    'hist_monthly_rev' => $histMonthlyRev,
                    'hist_monthly_exp' => $histMonthlyExp,
                    'forecast'         => $forecast,
                ]);
            }

            // ── 5) شجرة الحسابات وقفل الفترات ──
            if ($view === 'periods') {
                $pRows = $pdo->query("SELECT * FROM fp_accounting_periods")->fetchAll();
                $pMap = [];
                foreach ($pRows as $pr) {
                    $pMap[$pr['ym']] = $pr;
                }

                $mStatsSt = $pdo->prepare("
                    SELECT MONTH(e.entry_date) AS m,
                           COUNT(DISTINCT CASE WHEN e.status='posted' AND e.ref_type<>'reversal' AND e.is_opening=0 THEN e.id END) AS ops,
                           COALESCE(SUM(CASE WHEN a.type='revenue' THEN (l.credit - l.debit) ELSE 0 END), 0) AS rev,
                           COALESCE(SUM(CASE WHEN a.type='expense' THEN (l.debit - l.credit) ELSE 0 END), 0) AS exp
                    FROM fp_journal_entries e
                    LEFT JOIN fp_journal_lines l ON l.entry_id = e.id
                    LEFT JOIN fp_accounts a ON a.id = l.account_id
                    WHERE YEAR(e.entry_date) = ?
                    GROUP BY m
                ");
                $mStatsSt->execute([$year]);
                $mStatMap = [];
                foreach ($mStatsSt->fetchAll() as $ms) {
                    $mStatMap[(int) $ms['m']] = $ms;
                }

                $arMonths = [1=>'يناير',2=>'فبراير',3=>'مارس',4=>'أبريل',5=>'مايو',6=>'يونيو',7=>'يوليو',8=>'أغسطس',9=>'سبتمبر',10=>'أكتوبر',11=>'نوفمبر',12=>'ديسمبر'];
                $months = [];
                for ($m = 1; $m <= 12; $m++) {
                    $ymKey = sprintf('%04d-%02d', $year, $m);
                    $pr = $pMap[$ymKey] ?? null;
                    $ms = $mStatMap[$m] ?? ['ops' => 0, 'rev' => 0, 'exp' => 0];
                    $rev = fp_r2($ms['rev']); $exp = fp_r2($ms['exp']);
                    $months[] = [
                        'ym'          => $ymKey,
                        'label'       => $arMonths[$m] . ' ' . $year,
                        'status'      => $pr ? $pr['status'] : 'open',
                        'closed_at'   => $pr['closed_at'] ?? null,
                        'reopened_at' => $pr['reopened_at'] ?? null,
                        'notes'       => $pr['notes'] ?? null,
                        'ops'         => (int) $ms['ops'],
                        'rev'         => $rev,
                        'exp'         => $exp,
                        'net'         => fp_r2($rev - $exp),
                    ];
                }

                $audit = $pdo->query('SELECT * FROM fp_period_audit ORDER BY id DESC LIMIT 40')->fetchAll();
                $tree = $pdo->query('SELECT id, code, slug, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, balance, is_active FROM fp_accounts ORDER BY code ASC')->fetchAll();
                foreach ($tree as &$t) {
                    $t['id'] = (int) $t['id'];
                    $t['parent_id'] = $t['parent_id'] !== null ? (int) $t['parent_id'] : null;
                    $t['is_group'] = (int) $t['is_group'];
                    $t['balance'] = fp_r2($t['balance']);
                }
                unset($t);

                fp_json([
                    'ok'     => true,
                    'view'   => 'periods',
                    'year'   => $year,
                    'months' => $months,
                    'audit'  => $audit,
                    'tree'   => $tree,
                ]);
            }

            // ── 6) تفاصيل أي رقم (Drill-down) ──
            if ($view === 'drilldown') {
                $accId = (int) ($_GET['account_id'] ?? 0);
                $asOfMode = !empty($_GET['as_of']);
                $acc = FawryLedger::accountById($pdo, $accId);
                $dw = $asOfMode ? 'e.entry_date <= ?' : 'e.entry_date BETWEEN ? AND ?';
                $dp = $asOfMode ? [$accId, $asOf] : [$accId, $from, $to];
                if (!$asOfMode && $tool !== '' && $tool !== 'all') {
                    $dw .= ' AND e.ui_cat = ?';
                    $dp[] = $tool;
                }
                $dlSt = $pdo->prepare("
                    SELECT e.id AS entry_id, e.entry_no, e.entry_date, LEFT(e.entry_time, 5) AS entry_time,
                           e.ref_type, e.description, e.notes, e.status,
                           l.debit, l.credit, l.line_note, p.name AS party_name
                    FROM fp_journal_lines l
                    JOIN fp_journal_entries e ON e.id = l.entry_id
                    LEFT JOIN fp_parties p ON p.id = COALESCE(l.party_id, e.party_id)
                    WHERE l.account_id = ? AND {$dw}
                    ORDER BY e.entry_date DESC, e.id DESC
                    LIMIT 150
                ");
                $dlSt->execute($dp);
                $rows = $dlSt->fetchAll();
                $totD = 0.0; $totC = 0.0;
                foreach ($rows as $r) {
                    $totD = fp_r2($totD + (float) $r['debit']);
                    $totC = fp_r2($totC + (float) $r['credit']);
                }
                fp_json([
                    'ok'      => true,
                    'view'    => 'drilldown',
                    'account' => $acc,
                    'lines'   => $rows,
                    'total'   => $acc['normal_side'] === 'debit' ? fp_r2($totD - $totC) : fp_r2($totC - $totD),
                ]);
            }

            fp_json(['ok' => false, 'error' => 'عرض محاسبي غير معروف.'], 422);
        }

        case 'period_toggle': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $ym = trim((string) ($b['ym'] ?? ''));
            $act = (string) ($b['action_type'] ?? 'close');
            $reason = trim((string) ($b['reason'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
                fp_json(['ok' => false, 'error' => 'صيغة الشهر غير صحيحة.'], 422);
            }
            if (!in_array($act, ['close', 'reopen'], true)) {
                fp_json(['ok' => false, 'error' => 'إجراء غير صالح.'], 422);
            }
            if ($act === 'reopen' && mb_strlen($reason) < 3) {
                fp_json(['ok' => false, 'error' => 'يجب كتابة سبب إعادة فتح الشهر المقفول (3 أحرف على الأقل) لتسجيله في سجل التدقيق.'], 422);
            }
            $now = date('Y-m-d H:i:s');
            $who = (string) ($user['display_name'] ?? $user['username']);
            FawryLedger::tx($pdo, function () use ($pdo, $ym, $act, $reason, $now, $user, $who): void {
                if ($act === 'close') {
                    $pdo->prepare("
                        INSERT INTO fp_accounting_periods (ym, status, closed_at, closed_by, notes)
                        VALUES (?, 'closed', ?, ?, ?)
                        ON DUPLICATE KEY UPDATE status = 'closed', closed_at = VALUES(closed_at), closed_by = VALUES(closed_by), notes = VALUES(notes)
                    ")->execute([$ym, $now, $user['id'], $reason !== '' ? mb_substr($reason, 0, 255) : 'تمت المراجعة وقفل الشهر']);
                } else {
                    $pdo->prepare("
                        INSERT INTO fp_accounting_periods (ym, status, reopened_at, reopened_by, notes)
                        VALUES (?, 'open', ?, ?, ?)
                        ON DUPLICATE KEY UPDATE status = 'open', reopened_at = VALUES(reopened_at), reopened_by = VALUES(reopened_by), notes = VALUES(notes)
                    ")->execute([$ym, $now, $user['id'], mb_substr($reason, 0, 255)]);
                }
                $pdo->prepare('INSERT INTO fp_period_audit (ym, action, reason, user_id, user_name) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$ym, $act, $reason !== '' ? mb_substr($reason, 0, 300) : ($act === 'close' ? 'قفل الشهر بعد المراجعة' : ''), $user['id'], $who]);
            });
            fp_json(['ok' => true]);
        }

        case 'adjusting_entry': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $res = FawryLedger::postAdjustingEntry($pdo, $b, $user);
            fp_mark_req_done($b);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'budget_save': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $year = (int) ($b['year'] ?? date('Y'));
            $entries = is_array($b['entries'] ?? null) ? $b['entries'] : [];
            if ($year < 2000 || $year > 2100) {
                fp_json(['ok' => false, 'error' => 'سنة غير صالحة.'], 422);
            }
            FawryLedger::tx($pdo, function () use ($pdo, $year, $entries, $user): void {
                $st = $pdo->prepare("
                    INSERT INTO fp_budgets (year, month, account_id, planned_amount, updated_by)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE planned_amount = VALUES(planned_amount), updated_by = VALUES(updated_by)
                ");
                foreach ($entries as $item) {
                    $aid = (int) ($item['account_id'] ?? 0);
                    $m   = (int) ($item['month'] ?? 0);
                    $amt = max(0.0, fp_r2($item['amount'] ?? 0));
                    if ($aid > 0 && $m >= 1 && $m <= 12) {
                        $st->execute([$year, $m, $aid, $amt, $user['id']]);
                    }
                }
            });
            fp_json(['ok' => true]);
        }

        case 'budget_autofill': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $year = (int) ($b['year'] ?? date('Y'));
            if ($year < 2000 || $year > 2100) {
                fp_json(['ok' => false, 'error' => 'سنة غير صالحة.'], 422);
            }
            // Compute monthly average per revenue/expense account over last 180 days
            $d180 = date('Y-m-d', strtotime('-179 days'));
            $totDays = (int) $pdo->query("SELECT COUNT(DISTINCT entry_date) FROM fp_journal_entries WHERE entry_date >= '{$d180}' AND is_opening = 0")->fetchColumn();
            $monthsSpan = max(1.0, min(6.0, $totDays / 26.0));

            $rows = $pdo->prepare("
                SELECT a.id, a.type,
                       COALESCE(SUM(CASE WHEN a.type='revenue' THEN (l.credit - l.debit) ELSE (l.debit - l.credit) END), 0) AS net_amt
                FROM fp_accounts a
                LEFT JOIN fp_journal_lines l ON l.account_id = a.id
                    AND l.entry_id IN (SELECT id FROM fp_journal_entries WHERE entry_date >= ?)
                WHERE a.is_group = 0 AND a.is_active = 1 AND a.type IN ('revenue','expense')
                GROUP BY a.id, a.type
            ");
            $rows->execute([$d180]);
            $countSaved = 0;
            FawryLedger::tx($pdo, function () use ($pdo, $rows, $monthsSpan, $year, $user, &$countSaved): void {
                $ins = $pdo->prepare("
                    INSERT INTO fp_budgets (year, month, account_id, planned_amount, updated_by)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE planned_amount = VALUES(planned_amount), updated_by = VALUES(updated_by)
                ");
                foreach ($rows->fetchAll() as $r) {
                    $avgM = max(0.0, fp_r2(((float) $r['net_amt']) / $monthsSpan));
                    // Round neatly to nearest 5 EGP when > 20
                    if ($avgM >= 20) $avgM = round($avgM / 5) * 5;
                    for ($m = 1; $m <= 12; $m++) {
                        $ins->execute([$year, $m, (int) $r['id'], $avgM, $user['id']]);
                    }
                    $countSaved++;
                }
            });
            fp_json(['ok' => true, 'accounts_filled' => $countSaved]);
        }

        // ─────────────────────────────────────────────
        // OWNER-ONLY: Dynamic Settings (Services, Groups, Expenses, Accounts, Users)
        // ─────────────────────────────────────────────
        case 'group_create': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $name = trim((string) ($b['name'] ?? ''));
            $color = (string) ($b['color'] ?? 'blue');
            if ($name === '') fp_json(['ok' => false, 'error' => 'اسم البند مطلوب.'], 422);
            if (!in_array($color, ['blue','teal','green','vf','insta','rep'], true)) $color = 'blue';
            $dup = $pdo->prepare('SELECT id FROM fp_service_groups WHERE name = ? LIMIT 1');
            $dup->execute([$name]);
            if ($dup->fetchColumn()) fp_json(['ok' => false, 'error' => 'يوجد بند رئيسي بهذا الاسم بالفعل.'], 409);

            $res = FawryLedger::tx($pdo, function () use ($pdo, $name, $color): array {
                $parentId = (int) FawryLedger::accountBySlug($pdo, 'grp_rev')['id'];
                $maxCode = (int) $pdo->query("SELECT COALESCE(MAX(CAST(code AS UNSIGNED)), 4100) FROM fp_accounts WHERE code >= '4100' AND code < '4190'")->fetchColumn();
                $nextCode = (string) ($maxCode + 1);
                $slug = 'rev_custom_' . $nextCode;
                $pdo->prepare("
                    INSERT INTO fp_accounts (code, slug, name, short_name, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, sort_order)
                    VALUES (?, ?, ?, ?, ?, 'rev', 'revenue', 'credit', 0, 0, 0, 99)
                ")->execute([$nextCode, $slug, "إيرادات {$name}", $name, $parentId]);
                $revId = (int) $pdo->lastInsertId();

                $pdo->prepare('INSERT INTO fp_service_groups (slug, name, color, revenue_account_id, sort_order) VALUES (?, ?, ?, ?, 99)')
                    ->execute(['grp_' . $nextCode, $name, $color, $revId]);
                return ['id' => (int) $pdo->lastInsertId(), 'revenue_code' => $nextCode];
            });
            fp_mark_req_done($b);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'tool_create': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $name = trim((string) ($b['name'] ?? ''));
            $hint = trim((string) ($b['hint'] ?? '')) ?: 'حسابات فرعية';
            $color = in_array($b['color'] ?? '', ['blue','teal','vf','insta','green','rep'], true) ? (string) $b['color'] : 'blue';
            $icon  = in_array($b['icon'] ?? '', ['pos','store','phone','bolt','vault'], true) ? (string) $b['icon'] : 'pos';
            $allowTopup = !empty($b['allow_topup']) ? 1 : 0;
            $firstAccName = trim((string) ($b['first_acc_name'] ?? ''));
            $firstAccMeta = trim((string) ($b['first_acc_meta'] ?? ''));
            $openBal = fp_r2($b['opening_balance'] ?? 0);
            $copySrvIds = is_array($b['copy_service_ids'] ?? null) ? array_map('intval', $b['copy_service_ids']) : [];

            if ($name === '') fp_json(['ok' => false, 'error' => 'اسم الأداة / المكان مطلوب.'], 422);
            if ($openBal < 0) fp_json(['ok' => false, 'error' => 'ممنوع السالب في الرصيد الافتتاحي.'], 422);
            $dup = $pdo->prepare('SELECT id FROM fp_tools WHERE name = ? LIMIT 1');
            $dup->execute([$name]);
            if ($dup->fetchColumn()) fp_json(['ok' => false, 'error' => 'يوجد أداة / مكان بهذا الاسم بالفعل.'], 409);

            $res = FawryLedger::tx($pdo, function () use ($pdo, $name, $hint, $color, $icon, $allowTopup, $firstAccName, $firstAccMeta, $openBal, $copySrvIds, $user): array {
                $assetsId = (int) FawryLedger::accountBySlug($pdo, 'grp_assets')['id'];
                $nextNum = ((int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM fp_tools')->fetchColumn()) + 1;
                $slug = 'tool_' . $nextNum;

                $maxCode = (int) $pdo->query("SELECT COALESCE(MAX(CAST(code AS UNSIGNED)), 1250) FROM fp_accounts WHERE CAST(code AS UNSIGNED) BETWEEN 1250 AND 1899")->fetchColumn();
                $grpCode = (string) ($maxCode + 1);
                $pdo->prepare("
                    INSERT INTO fp_accounts (code, slug, name, short_name, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, 'asset', 'debit', 1, 0, 0, ?)
                ")->execute([$grpCode, 'grp_' . $slug, $name, $name, $assetsId, $slug, 50 + $nextNum]);
                $parentId = (int) $pdo->lastInsertId();

                $pdo->prepare('INSERT INTO fp_tools (slug, name, hint, color, icon, parent_account_id, allow_topup, is_system, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 1, ?)')
                    ->execute([$slug, $name, mb_substr($hint, 0, 120), $color, $icon, $parentId, $allowTopup, 40 + $nextNum * 5]);
                $toolId = (int) $pdo->lastInsertId();

                $accId = null;
                if ($firstAccName !== '') {
                    $accCode = (string) ($maxCode + 2);
                    $shortAcc = mb_substr($name, 0, 20) . ' · ' . mb_substr($firstAccName, 0, 20);
                    $pdo->prepare("
                        INSERT INTO fp_accounts (code, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, opening_balance, balance, is_active, sort_order)
                        VALUES (?, ?, ?, ?, ?, ?, 'asset', 'debit', 0, 0, 0, 0.00, 0.00, 1, ?)
                    ")->execute([$accCode, $firstAccName, $shortAcc, $firstAccMeta !== '' ? $firstAccMeta : null, $parentId, $slug, 60 + $nextNum]);
                    $accId = (int) $pdo->lastInsertId();
                    if ($openBal > 0) {
                        FawryLedger::adjustAccountBalance($pdo, $accId, $openBal, "رصيد افتتاحي — {$name}", $user);
                    }
                }

                if (!empty($copySrvIds)) {
                    $selSrv = $pdo->prepare('SELECT id, scopes_json FROM fp_services WHERE id = ? LIMIT 1');
                    $updSrv = $pdo->prepare('UPDATE fp_services SET scopes_json = ? WHERE id = ?');
                    foreach ($copySrvIds as $sid) {
                        if ($sid <= 0) continue;
                        $selSrv->execute([$sid]);
                        if ($sr = $selSrv->fetch()) {
                            $sc = json_decode((string) $sr['scopes_json'], true) ?: [];
                            if (!in_array($slug, $sc, true)) {
                                $sc[] = $slug;
                                $updSrv->execute([json_encode(array_values($sc)), $sid]);
                            }
                        }
                    }
                }

                return ['id' => $toolId, 'slug' => $slug, 'account_id' => $accId];
            });
            fp_mark_req_done($b);
            fp_json(['ok' => true, 'result' => $res]);
        }

        case 'tool_toggle': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $id = (int) ($b['id'] ?? 0);
            $st = $pdo->prepare('SELECT id, is_system FROM fp_tools WHERE id = ? LIMIT 1');
            $st->execute([$id]);
            $tl = $st->fetch();
            if (!$tl) fp_json(['ok' => false, 'error' => 'الأداة غير موجودة.'], 404);
            if ((int) $tl['is_system'] === 1) fp_json(['ok' => false, 'error' => 'لا يمكن تعطيل الأدوات الافتراضية الأساسية.'], 422);
            $pdo->prepare('UPDATE fp_tools SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$id]);
            fp_json(['ok' => true]);
        }

        case 'service_create': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $name = trim((string) ($b['name'] ?? ''));
            $groupId = (int) ($b['group_id'] ?? 0);
            $scope = (string) ($b['scope'] ?? 'machines');
            $flow = (string) ($b['flow'] ?? 'out');
            $feeMode = (string) ($b['default_fee_mode'] ?? 'cash');
            $allowCred = ($flow === 'out' && !empty($b['allow_credit'])) ? 1 : 0;

            if ($name === '' || $groupId <= 0) fp_json(['ok' => false, 'error' => 'الاسم والبند مطلوبان.'], 422);
            if (!in_array($flow, ['out','in','pos_sale'], true)) $flow = 'out';
            if (!in_array($feeMode, ['cash','balance'], true)) $feeMode = 'cash';

            $allToolSlugs = $pdo->query('SELECT slug FROM fp_tools WHERE is_active = 1 ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($b['scopes']) && is_array($b['scopes'])) {
                $scopes = array_values(array_intersect($b['scopes'], $allToolSlugs));
            } elseif ($scope === 'all_tools') {
                $scopes = $allToolSlugs;
            } elseif ($scope === 'machines') {
                $scopes = ['comp', 'shop'];
            } elseif (in_array($scope, $allToolSlugs, true)) {
                $scopes = [$scope];
            } else {
                $scopes = ['comp', 'shop'];
            }
            if (empty($scopes)) $scopes = ['comp', 'shop'];

            $dup = $pdo->prepare('SELECT id FROM fp_services WHERE group_id = ? AND name = ? LIMIT 1');
            $dup->execute([$groupId, $name]);
            if ($dup->fetchColumn()) fp_json(['ok' => false, 'error' => 'هذه الخدمة موجودة بالفعل تحت نفس البند.'], 409);

            $pdo->prepare('INSERT INTO fp_services (group_id, name, scopes_json, flow, default_fee_mode, allow_credit, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, 1, 50)')
                ->execute([$groupId, $name, json_encode(array_values(array_unique($scopes))), $flow, $feeMode, $allowCred]);
            fp_mark_req_done($b);
            fp_json(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
        }

        case 'service_toggle': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $id = (int) ($b['id'] ?? 0);
            $pdo->prepare('UPDATE fp_services SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$id]);
            fp_json(['ok' => true]);
        }

        case 'service_delete': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $id = (int) ($b['id'] ?? 0);
            $used = (int) $pdo->query("SELECT COUNT(*) FROM fp_journal_entries WHERE service_id = {$id}")->fetchColumn();
            if ($used > 0) {
                $pdo->prepare('UPDATE fp_services SET is_active = 0 WHERE id = ?')->execute([$id]);
                fp_json(['ok' => true, 'soft' => true, 'message' => 'الخدمة عليها عمليات قديمة فتم تعطيلها للحفاظ على سجل القيود.']);
            }
            $pdo->prepare('DELETE FROM fp_services WHERE id = ?')->execute([$id]);
            fp_json(['ok' => true]);
        }

        case 'expense_create': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $name = trim((string) ($b['name'] ?? ''));
            $notes = trim((string) ($b['notes'] ?? ''));
            $parentId = (int) ($b['parent_id'] ?? 0);
            if ($name === '') fp_json(['ok' => false, 'error' => 'اسم بند المصروف مطلوب.'], 422);
            $dup = $pdo->prepare("SELECT id FROM fp_accounts WHERE type = 'expense' AND is_group = 0 AND short_name = ? LIMIT 1");
            $dup->execute([$name]);
            if ($dup->fetchColumn()) fp_json(['ok' => false, 'error' => 'بند المصروف هذا موجود بالفعل.'], 409);

            if ($parentId > 0) {
                $pChk = $pdo->prepare("SELECT id FROM fp_accounts WHERE id = ? AND type = 'expense' AND is_group = 1 AND parent_id IS NOT NULL LIMIT 1");
                $pChk->execute([$parentId]);
                $parentId = (int) $pChk->fetchColumn();
            }
            if ($parentId <= 0) {
                $miscGrp = $pdo->query("SELECT id FROM fp_accounts WHERE slug = 'grp_exp_misc' LIMIT 1")->fetchColumn();
                $parentId = $miscGrp ? (int) $miscGrp : (int) FawryLedger::accountBySlug($pdo, 'grp_exp')['id'];
            }

            $maxCode = (int) $pdo->query("SELECT COALESCE(MAX(CAST(code AS UNSIGNED)), 5100) FROM fp_accounts WHERE is_group = 0 AND code >= '5100' AND code < '5900'")->fetchColumn();
            $nextCode = (string) ($maxCode + 1);
            $pdo->prepare("
                INSERT INTO fp_accounts (code, slug, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, 'exp', 'expense', 'debit', 0, 0, 0, 120)
            ")->execute([$nextCode, 'exp_custom_' . $nextCode, $name, $name, $notes !== '' ? mb_substr($notes, 0, 160) : null, $parentId]);
            fp_mark_req_done($b);
            fp_json(['ok' => true, 'code' => $nextCode]);
        }

        case 'expense_reassign_group': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $accId = (int) ($b['account_id'] ?? 0);
            $parentId = (int) ($b['parent_id'] ?? 0);
            $aChk = $pdo->prepare("SELECT id FROM fp_accounts WHERE id = ? AND type = 'expense' AND is_group = 0 LIMIT 1");
            $aChk->execute([$accId]);
            $pChk = $pdo->prepare("SELECT id FROM fp_accounts WHERE id = ? AND type = 'expense' AND is_group = 1 AND parent_id IS NOT NULL LIMIT 1");
            $pChk->execute([$parentId]);
            if (!$aChk->fetchColumn() || !$pChk->fetchColumn()) {
                fp_json(['ok' => false, 'error' => 'الحساب أو الفئة الرئيسية غير صالحة.'], 422);
            }
            $pdo->prepare('UPDATE fp_accounts SET parent_id = ? WHERE id = ?')->execute([$parentId, $accId]);
            fp_json(['ok' => true]);
        }

        case 'account_create': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $uiGroup = (string) ($b['ui_group'] ?? 'vf');
            $name = trim((string) ($b['name'] ?? ''));
            $short = trim((string) ($b['short_name'] ?? '')) ?: $name;
            $meta = trim((string) ($b['phone_or_meta'] ?? ''));
            $openBal = fp_r2($b['opening_balance'] ?? 0);
            if ($name === '') fp_json(['ok' => false, 'error' => 'اسم الحساب مطلوب.'], 422);
            if ($openBal < 0) fp_json(['ok' => false, 'error' => 'ممنوع السالب في الرصيد الافتتاحي.'], 422);
            $dup = $pdo->prepare('SELECT id FROM fp_accounts WHERE ui_group = ? AND name = ? LIMIT 1');
            $dup->execute([$uiGroup, $name]);
            if ($dup->fetchColumn()) fp_json(['ok' => false, 'error' => 'يوجد حساب بهذا الاسم في نفس المجموعة.'], 409);

            $map = [
                'comp'  => ['grp_comp',  1210, 1219, 25],
                'shop'  => ['grp_shop',  1220, 1229, 35],
                'vf'    => ['grp_vf',    1230, 1239, 45],
                'insta' => ['grp_insta', 1240, 1249, 55],
            ];
            if (isset($map[$uiGroup])) {
                [$pSlug, $lo, $hi, $sort] = $map[$uiGroup];
                $parentId = (int) FawryLedger::accountBySlug($pdo, $pSlug)['id'];
            } else {
                $tSt = $pdo->prepare('SELECT parent_account_id, sort_order FROM fp_tools WHERE slug = ? LIMIT 1');
                $tSt->execute([$uiGroup]);
                $tl = $tSt->fetch();
                if (!$tl) fp_json(['ok' => false, 'error' => 'مجموعة الحساب / الأداة غير صالحة.'], 422);
                $parentId = (int) $tl['parent_account_id'];
                $lo = 1250; $hi = 1899; $sort = (int) $tl['sort_order'] + 5;
            }

            $newId = FawryLedger::tx($pdo, function () use ($pdo, $lo, $hi, $name, $short, $meta, $parentId, $uiGroup, $sort, $openBal, $user): int {
                $maxC = (int) $pdo->query("SELECT COALESCE(MAX(CAST(code AS UNSIGNED)), {$lo}) FROM fp_accounts WHERE CAST(code AS UNSIGNED) BETWEEN {$lo} AND {$hi}")->fetchColumn();
                if ($maxC >= $hi) {
                    $maxC = (int) $pdo->query("SELECT COALESCE(MAX(CAST(code AS UNSIGNED)), 1250) FROM fp_accounts WHERE CAST(code AS UNSIGNED) BETWEEN 1250 AND 1899")->fetchColumn();
                }
                $code = (string) ($maxC + 1);
                $pdo->prepare("
                    INSERT INTO fp_accounts (code, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, opening_balance, balance, is_active, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, 'asset', 'debit', 0, 0, 0, 0.00, 0.00, 1, ?)
                ")->execute([$code, $name, $short, $meta !== '' ? $meta : null, $parentId, $uiGroup, $sort]);
                $id = (int) $pdo->lastInsertId();
                if ($openBal > 0) {
                    FawryLedger::adjustAccountBalance($pdo, $id, $openBal, 'رصيد افتتاحي لحساب جديد', $user);
                }
                return $id;
            });
            fp_mark_req_done($b);
            fp_json(['ok' => true, 'id' => $newId]);
        }

        case 'account_update': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $id = (int) ($b['id'] ?? 0);
            $name = trim((string) ($b['name'] ?? ''));
            $short = trim((string) ($b['short_name'] ?? '')) ?: $name;
            $meta = trim((string) ($b['phone_or_meta'] ?? ''));
            if ($id <= 0 || $name === '') fp_json(['ok' => false, 'error' => 'بيانات غير مكتملة.'], 422);
            $pdo->prepare('UPDATE fp_accounts SET name = ?, short_name = ?, phone_or_meta = ? WHERE id = ? AND is_group = 0')
                ->execute([$name, $short, $meta !== '' ? $meta : null, $id]);
            if (isset($b['target_balance']) && $b['target_balance'] !== '' && $b['target_balance'] !== null) {
                FawryLedger::adjustAccountBalance($pdo, $id, (float) $b['target_balance'], 'ضبط رصيد من الإعدادات', $user);
            }
            fp_json(['ok' => true]);
        }

        case 'users_list': {
            fp_require_owner($pdo);
            $rows = $pdo->query('SELECT id, username, display_name, role, is_active, created_at FROM fp_users ORDER BY id ASC')->fetchAll();
            fp_json(['ok' => true, 'users' => $rows]);
        }

        case 'user_save': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $id = (int) ($b['id'] ?? 0);
            $username = trim((string) ($b['username'] ?? ''));
            $display  = trim((string) ($b['display_name'] ?? ''));
            $role     = ($b['role'] ?? 'staff') === 'owner' ? 'owner' : 'staff';
            $pass     = (string) ($b['password'] ?? '');
            $active   = isset($b['is_active']) ? ((int) $b['is_active'] ? 1 : 0) : 1;

            if ($id > 0) {
                $hasRole = array_key_exists('role', $b);
                if ($id === $user['id'] && isset($b['is_active']) && $active === 0) {
                    fp_json(['ok' => false, 'error' => 'لا يمكنك تعطيل حسابك الحالي.'], 422);
                }
                if ($id === $user['id'] && $hasRole && $role !== 'owner') {
                    fp_json(['ok' => false, 'error' => 'لا يمكنك تغيير صلاحية حسابك الحالي من مالك إلى موظف.'], 422);
                }
                if ($display !== '') {
                    $pdo->prepare('UPDATE fp_users SET display_name = ?, role = ?, is_active = ? WHERE id = ?')->execute([$display, $role, $active, $id]);
                } elseif (isset($b['is_active'])) {
                    $pdo->prepare('UPDATE fp_users SET is_active = ? WHERE id = ?')->execute([$active, $id]);
                }
                if ($pass !== '') {
                    if (strlen($pass) < 4) fp_json(['ok' => false, 'error' => 'كلمة المرور يجب أن تكون 4 أحرف/أرقام على الأقل.'], 422);
                    $pdo->prepare('UPDATE fp_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_BCRYPT), $id]);
                }
                fp_json(['ok' => true]);
            }

            if ($username === '' || $display === '' || strlen($pass) < 4) {
                fp_json(['ok' => false, 'error' => 'أدخل اسم المستخدم والاسم الظاهر وكلمة مرور (4 أحرف على الأقل).'], 422);
            }
            $pdo->prepare('INSERT INTO fp_users (username, display_name, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)')
                ->execute([$username, $display, password_hash($pass, PASSWORD_BCRYPT), $role]);
            fp_json(['ok' => true, 'id' => (int) $pdo->lastInsertId()]);
        }

        case 'shop_settings_save': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $sn = trim((string) ($b['shop_name'] ?? ''));
            $ss = trim((string) ($b['shop_subtitle'] ?? ''));
            if ($sn !== '') fp_set_setting($pdo, 'shop_name', mb_substr($sn, 0, 80));
            fp_set_setting($pdo, 'shop_subtitle', mb_substr($ss, 0, 120));
            if (array_key_exists('staff_can_edit_today', $b)) {
                fp_set_setting($pdo, 'staff_can_edit_today', !empty($b['staff_can_edit_today']) ? '1' : '0');
            }
            fp_json(['ok' => true]);
        }

        case 'ai_settings_save': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            if (!empty($b['clear'])) {
                fp_set_setting($pdo, 'gemini_api_key', '');
            } else {
                $newKey = trim((string) ($b['api_key'] ?? ''));
                if ($newKey === '' || strlen($newKey) < 12) {
                    fp_json(['ok' => false, 'error' => 'أدخل مفتاح تشغيل صالحاً.'], 422);
                }
                fp_set_setting($pdo, 'gemini_api_key', mb_substr($newKey, 0, 200));
            }
            $c = fp_gemini_config($pdo);
            fp_json([
                'ok'        => true,
                'ai_status' => ['configured' => $c['configured'], 'source' => $c['source'], 'masked' => $c['masked']],
            ]);
        }

        case 'ai_analytics': {
            fp_require_owner($pdo);
            $b = fp_request_body();
            $out = fp_handle_ai_analytics($pdo, $b);
            fp_json(array_merge(['ok' => true], $out));
        }

        case 'export_csv': {
            fp_require_owner($pdo);
            $rows = $pdo->query("
                SELECT e.entry_no, e.entry_date, LEFT(e.entry_time,5) AS entry_time, e.ui_cat,
                       COALESCE(g.name,'') AS grp, e.description, COALESCE(p.name,'') AS party,
                       e.cost_amount, e.sale_amount, e.profit_cash, e.profit_bal, e.profit_credit,
                       e.expense_amount, e.status, COALESCE(e.notes,'') AS notes,
                       COALESCE(u.display_name,'') AS creator,
                       COALESCE(eu.display_name,'') AS editor,
                       COALESCE(e.edited_at,'') AS edited_at,
                       COALESCE(e.edit_log,'') AS edit_log
                FROM fp_journal_entries e
                LEFT JOIN fp_service_groups g ON g.id = e.group_id
                LEFT JOIN fp_parties p ON p.id = e.party_id
                LEFT JOIN fp_users u ON u.id = e.created_by
                LEFT JOIN fp_users eu ON eu.id = e.edited_by
                WHERE e.is_opening = 0
                ORDER BY e.id DESC
            ")->fetchAll();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="fawry_shop_' . fp_today() . '.csv"');
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');
            fputcsv($out, ['رقم القيد','التاريخ','الوقت','القسم','البند','البيان','العميل/الطرف','السعر عليك','سعر البيع','مكسب كاش','مكسب رصيد','مكسب آجل','مصروف','الحالة','ملاحظة','أُنشئ بواسطة','آخر تعديل/إلغاء بواسطة','وقت التعديل','سجل التعديلات']);
            $safe = function (string $s): string {
                return ($s !== '' && in_array($s[0], ['=','+','-','@',"\t","\r"], true)) ? "'" . $s : $s;
            };
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['entry_no'], $r['entry_date'], $r['entry_time'], $r['ui_cat'],
                    $safe((string) $r['grp']), $safe((string) $r['description']), $safe((string) $r['party']),
                    $r['cost_amount'], $r['sale_amount'], $r['profit_cash'], $r['profit_bal'], $r['profit_credit'],
                    $r['expense_amount'], $r['status'] === 'posted' ? 'مرحّل' : 'ملغي', $safe((string) $r['notes']),
                    $safe((string) $r['creator']), $safe((string) $r['editor']), (string) $r['edited_at'],
                    $safe(str_replace("\n", ' // ', (string) $r['edit_log'])),
                ]);
            }
            fclose($out);
            exit;
        }

        case 'start_fresh': {
            fp_require_owner($pdo);
            fp_wipe_transactions($pdo);
            fp_json(['ok' => true, 'message' => 'تم تصفير العمليات والأرصدة بنجاح — يمكنك الآن إدخال الأرصدة الافتتاحية الحقيقية من الإعدادات.']);
        }

        default:
            fp_json(['ok' => false, 'error' => 'إجراء غير معروف.'], 404);
    }
} catch (FpDuplicateException $e) {
    fp_json([
        'ok'                => false,
        'duplicate_blocked' => true,
        'confirm_duplicate' => $e->needsConfirm,
        'entry_no'          => $e->existingEntryNo,
        'error'             => $e->getMessage(),
    ], 409);
} catch (RuntimeException $e) {
    fp_json(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (PDOException $e) {
    $driverCode = (int) ($e->errorInfo[1] ?? 0);
    $msg = $driverCode === 1062 ? 'هذه القيمة مسجلة بالفعل (تكرار بيانات).' : 'خطأ في قاعدة البيانات: ' . $e->getMessage();
    fp_json(['ok' => false, 'error' => $msg], 500);
} catch (Throwable $e) {
    fp_json(['ok' => false, 'error' => 'حدث خطأ غير متوقع: ' . $e->getMessage()], 500);
}

function fp_mark_req_done(array $body): void
{
    $rk = isset($body['request_key']) ? trim((string) $body['request_key']) : '';
    if ($rk === '' || PHP_SAPI === 'cli') {
        return;
    }
    $seen = $_SESSION['fp_seen_keys'] ?? [];
    $seen[$rk] = time();
    if (count($seen) > 50) {
        $seen = array_slice($seen, -40, null, true);
    }
    $_SESSION['fp_seen_keys'] = $seen;
}

/**
 * Attach compact operational account deltas (asset/rep lines) to each entry for fast display.
 */
function fp_attach_line_summaries(PDO $pdo, array $entries): array
{
    if (empty($entries)) {
        return [];
    }
    $ids = array_map(fn($r) => (int) $r['id'], $entries);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("
        SELECT l.entry_id, a.slug, a.short_name, a.ui_group, a.normal_side, l.debit, l.credit
        FROM fp_journal_lines l
        JOIN fp_accounts a ON a.id = l.account_id
        WHERE l.entry_id IN ({$ph}) AND a.is_group = 0 AND a.type IN ('asset','liability')
        ORDER BY l.id ASC
    ");
    $st->execute($ids);
    $map = [];
    foreach ($st->fetchAll() as $lr) {
        $eid = (int) $lr['entry_id'];
        $d = (float) $lr['debit'];
        $c = (float) $lr['credit'];
        $delta = $lr['normal_side'] === 'debit' ? fp_r2($d - $c) : fp_r2($c - $d);
        if (abs($delta) < 0.005) {
            continue;
        }
        $map[$eid][] = [
            'name'     => $lr['short_name'],
            'slug'     => $lr['slug'],
            'ui_group' => $lr['ui_group'],
            'dir'      => $delta > 0 ? 'up' : 'down',
            'amount'   => abs($delta),
        ];
    }
    foreach ($entries as &$e) {
        $e['id'] = (int) $e['id'];
        $e['cost_amount'] = (float) $e['cost_amount'];
        $e['sale_amount'] = (float) $e['sale_amount'];
        $e['profit_cash'] = (float) $e['profit_cash'];
        $e['profit_bal'] = (float) $e['profit_bal'];
        $e['profit_credit'] = (float) $e['profit_credit'];
        $e['expense_amount'] = (float) $e['expense_amount'];
        $e['is_credit'] = (int) $e['is_credit'];
        $e['effects'] = $map[$e['id']] ?? [];
    }
    unset($e);
    return $entries;
}
