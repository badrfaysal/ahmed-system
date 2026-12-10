<?php
declare(strict_types=1);

if (!defined('FP_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

class FpDuplicateException extends RuntimeException
{
    public bool $needsConfirm;
    public string $existingEntryNo;

    public function __construct(string $message, bool $needsConfirm = false, string $existingEntryNo = '')
    {
        parent::__construct($message, 409);
        $this->needsConfirm = $needsConfirm;
        $this->existingEntryNo = $existingEntryNo;
    }
}

class FawryLedger
{
    public const OP_GROUPS = ['cash', 'comp', 'shop', 'vf', 'insta', 'pool'];
    public const OWNER_ONLY_REFS = ['capital_deposit', 'owner_withdraw', 'manual_pay', 'balance_adjust'];
    public const EDITABLE_REFS = [
        'service', 'service_credit', 'topup',
        'rep_credit', 'rep_use_advance', 'rep_advance', 'rep_pay',
        'expense', 'capital_deposit', 'owner_withdraw',
        'direct_transfer', 'eod_settle',
        'manual_recv', 'manual_pay',
        'debt_collect', 'debt_repay',
    ];

    /**
     * Fetch a single operational account (cash/machines/wallets/instapay/pool/custom tools).
     */
    public static function opAccount(PDO $pdo, int $id, bool $allowCash = true): array
    {
        $acc = self::accountById($pdo, $id);
        $isNonCashOp = ($acc['type'] === 'asset' && !in_array($acc['ui_group'], ['cash', 'recv', 'group', 'fixed'], true));
        if (!$isNonCashOp && !($allowCash && $acc['ui_group'] === 'cash')) {
            throw new RuntimeException('الحساب المختار غير صالح لهذه العملية.');
        }
        return $acc;
    }

    /**
     * Block any add/edit/void inside a closed accounting month (YYYY-MM).
     */
    public static function assertPeriodOpen(PDO $pdo, string $entryDate): void
    {
        $ym = substr(trim($entryDate), 0, 7);
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
            return;
        }
        try {
            $st = $pdo->prepare('SELECT status FROM fp_accounting_periods WHERE ym = ? LIMIT 1');
            $st->execute([$ym]);
            if ($st->fetchColumn() === 'closed') {
                throw new RuntimeException("الشهر المحاسبي ({$ym}) مقفول — ممنوع إضافة أو تعديل أو إلغاء أي حركة فيه. سجّل قيد تسوية في الشهر المفتوح الحالي أو أعد فتح الشهر من القوائم المحاسبية (صلاحية المالك).");
            }
        } catch (PDOException $e) {
            // Table not yet created during initial install
        }
    }

    /**
     * Single source of truth for whether a user may edit an entry.
     */
    public static function canEditEntry(array $entry, array $user, bool $staffCanEditToday = true): bool
    {
        if (($entry['status'] ?? '') !== 'posted') return false;
        if ((int) ($entry['is_opening'] ?? 0) === 1) return false;
        $ref = (string) ($entry['ref_type'] ?? '');
        if (!in_array($ref, self::EDITABLE_REFS, true)) return false;

        if (($user['role'] ?? '') === 'owner') return true;
        if (!$staffCanEditToday) return false;
        if (($entry['entry_date'] ?? '') !== fp_today()) return false;
        return !in_array($ref, self::OWNER_ONLY_REFS, true);
    }

    private static function userLabel(PDO $pdo, array $user): string
    {
        if (!empty($user['display_name'])) {
            return (string) $user['display_name'];
        }
        $uid = (int) ($user['id'] ?? 0);
        if ($uid > 0) {
            $st = $pdo->prepare('SELECT display_name FROM fp_users WHERE id = ? LIMIT 1');
            $st->execute([$uid]);
            $name = $st->fetchColumn();
            if ($name) return (string) $name;
        }
        return 'مستخدم';
    }

    private static function reqMeta(array $in): array
    {
        return [
            'request_key'  => !empty($in['request_key']) ? (string) $in['request_key'] : null,
            'force_repeat' => !empty($in['force_repeat']),
        ];
    }

    private static function appendAudit(?string $prev, string $when, string $who, string $text): string
    {
        $line = "{$when} | {$who} — {$text}";
        $prev = trim((string) $prev);
        return $prev !== '' ? ($prev . "\n" . $line) : $line;
    }

    /**
     * Fetch a single account by slug or throw.
     */
    public static function accountBySlug(PDO $pdo, string $slug): array
    {
        $st = $pdo->prepare('SELECT * FROM fp_accounts WHERE slug = ? LIMIT 1');
        $st->execute([$slug]);
        $row = $st->fetch();
        if (!$row) {
            throw new RuntimeException("الحساب النظامي غير موجود: {$slug}");
        }
        return $row;
    }

    /**
     * Fetch a single active non-group account by ID or throw.
     */
    public static function accountById(PDO $pdo, int $id): array
    {
        $st = $pdo->prepare('SELECT * FROM fp_accounts WHERE id = ? AND is_group = 0 LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            throw new RuntimeException('الحساب المختار غير موجود أو أنه حساب تجميعي.');
        }
        return $row;
    }

    /**
     * Find or create a party (customer / rep / vendor).
     */
    public static function findOrCreateParty(PDO $pdo, string $name, string $phone = '', string $kind = 'customer'): int
    {
        $name = trim($name);
        $phone = trim($phone);
        if ($name === '') {
            throw new RuntimeException('اسم العميل / الجهة مطلوب.');
        }
        $st = $pdo->prepare('SELECT id, phone FROM fp_parties WHERE kind = ? AND name = ? LIMIT 1');
        $st->execute([$kind, $name]);
        $found = $st->fetch();
        if ($found) {
            if ($phone !== '' && empty($found['phone'])) {
                $pdo->prepare('UPDATE fp_parties SET phone = ? WHERE id = ?')->execute([$phone, $found['id']]);
            }
            return (int) $found['id'];
        }
        $ins = $pdo->prepare('INSERT INTO fp_parties (name, phone, kind) VALUES (?, ?, ?)');
        $ins->execute([$name, $phone !== '' ? $phone : null, $kind]);
        return (int) $pdo->lastInsertId();
    }

    public static function defaultRepPartyId(PDO $pdo): int
    {
        $id = (int) $pdo->query("SELECT id FROM fp_parties WHERE kind = 'rep' ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($id > 0) {
            return $id;
        }
        return self::findOrCreateParty($pdo, 'مندوب الشحن (فوري)', '', 'rep');
    }

    /**
     * Resolve explicit rep party by ID or name, falling back to default Rep.
     */
    public static function resolveRepPartyId(PDO $pdo, array $in): int
    {
        $repId = (int) ($in['rep_party_id'] ?? 0);
        if ($repId > 0) {
            $st = $pdo->prepare("SELECT id FROM fp_parties WHERE id = ? AND kind = 'rep' LIMIT 1");
            $st->execute([$repId]);
            if ($st->fetchColumn()) {
                return $repId;
            }
            throw new RuntimeException('المندوب المختار غير موجود.');
        }
        $repName = trim((string) ($in['rep_name'] ?? ''));
        if ($repName !== '') {
            return self::findOrCreateParty($pdo, $repName, trim((string) ($in['rep_phone'] ?? '')), 'rep');
        }
        return self::defaultRepPartyId($pdo);
    }

    /**
     * Exact per-rep balances computed from control accounts 1302 (rep_advance) & 2101 (rep_debt).
     */
    public static function repPartyBalances(PDO $pdo): array
    {
        $defId = self::defaultRepPartyId($pdo);
        $advId = (int) self::accountBySlug($pdo, 'rep_advance')['id'];
        $dbtId = (int) self::accountBySlug($pdo, 'rep_debt')['id'];
        $sql = "
            SELECT p.id AS party_id, p.name AS party_name, COALESCE(p.phone, '') AS party_phone,
                   COALESCE(SUM(CASE WHEN l.account_id = {$advId} THEN (l.debit - l.credit) ELSE 0 END), 0) AS advance,
                   COALESCE(SUM(CASE WHEN l.account_id = {$dbtId} THEN (l.credit - l.debit) ELSE 0 END), 0) AS debt,
                   COALESCE(SUM(CASE WHEN l.account_id = {$advId} AND e.status = 'posted' AND e.ref_type <> 'reversal' THEN l.debit ELSE 0 END), 0) AS total_adv_in,
                   COALESCE(SUM(CASE WHEN l.account_id = {$dbtId} AND e.status = 'posted' AND e.ref_type <> 'reversal' THEN l.credit ELSE 0 END), 0) AS total_debt_in
            FROM fp_parties p
            LEFT JOIN fp_journal_lines l
                   ON COALESCE(l.party_id, {$defId}) = p.id
                  AND l.account_id IN ({$advId}, {$dbtId})
            LEFT JOIN fp_journal_entries e ON e.id = l.entry_id
            WHERE p.kind = 'rep'
            GROUP BY p.id, p.name, p.phone
            ORDER BY p.id ASC
        ";
        $rows = $pdo->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['party_id']      = (int) $r['party_id'];
            $r['advance']       = max(0.0, fp_r2($r['advance']));
            $r['debt']          = max(0.0, fp_r2($r['debt']));
            $r['total_adv_in']  = fp_r2($r['total_adv_in']);
            $r['total_debt_in'] = fp_r2($r['total_debt_in']);
        }
        unset($r);
        usort($rows, fn($a, $b) => (($b['debt'] > 0 || $b['advance'] > 0) <=> ($a['debt'] > 0 || $a['advance'] > 0)) ?: ($a['party_id'] <=> $b['party_id']));
        return $rows;
    }

    /**
     * Run a callback inside a transaction (reuses outer transaction if already active).
     */
    public static function tx(PDO $pdo, callable $fn): mixed
    {
        $started = !$pdo->inTransaction();
        if ($started) {
            $pdo->beginTransaction();
        }
        try {
            $res = $fn();
            if ($started) {
                $pdo->commit();
            }
            return $res;
        } catch (Throwable $e) {
            if ($started && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Core double-entry posting engine.
     * Guarantees:
     *   1) SUM(debit) === SUM(credit) in exact integer piasters.
     *   2) Concurrency-safe FOR UPDATE locks ordered by account_id ASC.
     *   3) Zero negative balances for any account with allow_negative = 0.
     *
     * Each line: ['account_id' => int, 'debit' => float, 'credit' => float, 'party_id' => ?int, 'note' => ?string]
     */
    public static function postEntry(PDO $pdo, array $header, array $lines, bool $deferNegCheck = false): array
    {
        return self::tx($pdo, function () use ($pdo, $header, $lines, $deferNegCheck): array {
            $cleanLines = [];
            $totalDebitCents = 0;
            $totalCreditCents = 0;
            $accountIds = [];

            foreach ($lines as $ln) {
                $accId = (int) ($ln['account_id'] ?? 0);
                $dCents = fp_to_cents($ln['debit'] ?? 0);
                $cCents = fp_to_cents($ln['credit'] ?? 0);
                if ($accId <= 0) {
                    throw new RuntimeException('سطر القيد يحتوي على حساب غير صالح.');
                }
                if ($dCents < 0 || $cCents < 0) {
                    throw new RuntimeException('ممنوع إدخال قيم سالبة في سطور القيد.');
                }
                if ($dCents > 0 && $cCents > 0) {
                    throw new RuntimeException('لا يمكن أن يحتوي سطر القيد على مدين ودائن معاً.');
                }
                if ($dCents === 0 && $cCents === 0) {
                    continue;
                }
                $cleanLines[] = [
                    'account_id' => $accId,
                    'party_id'   => !empty($ln['party_id']) ? (int) $ln['party_id'] : null,
                    'debit_c'    => $dCents,
                    'credit_c'   => $cCents,
                    'note'       => isset($ln['note']) ? mb_substr(trim((string) $ln['note']), 0, 255) : null,
                ];
                $totalDebitCents  += $dCents;
                $totalCreditCents += $cCents;
                $accountIds[$accId] = true;
            }

            if (count($cleanLines) < 2) {
                throw new RuntimeException('القيد المحاسبي يجب أن يحتوي على طرفين على الأقل.');
            }
            if ($totalDebitCents <= 0) {
                throw new RuntimeException('قيمة القيد يجب أن تكون أكبر من صفر.');
            }
            if ($totalDebitCents !== $totalCreditCents) {
                $diff = fp_fmt(fp_from_cents(abs($totalDebitCents - $totalCreditCents)));
                throw new RuntimeException("القيد غير متزن — الفرق {$diff} ج.");
            }

            // Lock accounts in ascending ID order to avoid deadlocks
            $sortedIds = array_keys($accountIds);
            sort($sortedIds, SORT_NUMERIC);
            $placeholders = implode(',', array_fill(0, count($sortedIds), '?'));
            $lockStmt = $pdo->prepare("SELECT * FROM fp_accounts WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE");
            $lockStmt->execute($sortedIds);
            $locked = [];
            foreach ($lockStmt->fetchAll() as $row) {
                $locked[(int) $row['id']] = $row;
            }

            // Aggregate net balance deltas per account
            $netDeltaCents = [];
            foreach ($cleanLines as $ln) {
                $aid = $ln['account_id'];
                if (!isset($locked[$aid])) {
                    throw new RuntimeException("الحساب #{$aid} غير موجود في دليل الحسابات.");
                }
                $acc = $locked[$aid];
                if ((int) $acc['is_group'] === 1) {
                    throw new RuntimeException("لا يمكن الترحيل على حساب تجميعي ({$acc['name']}).");
                }
                $delta = $acc['normal_side'] === 'debit'
                    ? ($ln['debit_c'] - $ln['credit_c'])
                    : ($ln['credit_c'] - $ln['debit_c']);
                $netDeltaCents[$aid] = ($netDeltaCents[$aid] ?? 0) + $delta;
            }

            // Enforce NO NEGATIVE BALANCE rule strictly on server (deferred only mid-edit inside the same transaction)
            if (!$deferNegCheck) {
                foreach ($netDeltaCents as $aid => $deltaC) {
                    $acc = $locked[$aid];
                    $curC = fp_to_cents($acc['balance']);
                    $newC = $curC + $deltaC;
                    if ((int) $acc['allow_negative'] === 0 && $newC < 0) {
                        $avail = fp_fmt(fp_from_cents($curC));
                        $need  = fp_fmt(fp_from_cents(abs($deltaC)));
                        throw new RuntimeException("ممنوع السالب: رصيد «{$acc['short_name']}» غير كافٍ — المتاح {$avail} ج والمطلوب {$need} ج.");
                    }
                }
            }

            // 1) Hard idempotency check by unique request_key (blocks double-clicks & network retries 100%)
            $reqKey = isset($header['request_key']) ? mb_substr(trim((string) $header['request_key']), 0, 64) : '';
            if ($reqKey === '') {
                $reqKey = null;
            } else {
                $dupSt = $pdo->prepare('SELECT entry_no FROM fp_journal_entries WHERE request_key = ? LIMIT 1 FOR UPDATE');
                $dupSt->execute([$reqKey]);
                if ($prevNo = $dupSt->fetchColumn()) {
                    throw new FpDuplicateException("تم تسجيل هذه العملية بالفعل (قيد {$prevNo}) — تم منع التكرار.", false, (string) $prevNo);
                }
            }

            // 2) Short-window identical-operation guard (catches accidental rapid repeat within 15s unless force_repeat)
            $refType = (string) ($header['ref_type'] ?? 'general');
            $isOpen  = !empty($header['is_opening']) ? 1 : 0;
            $createdBy = !empty($header['created_by']) ? (int) $header['created_by'] : null;
            if (!$deferNegCheck && $isOpen === 0 && empty($header['force_repeat']) && !in_array($refType, ['reversal', 'balance_adjust'], true) && $createdBy !== null) {
                $pId   = !empty($header['primary_account_id']) ? (int) $header['primary_account_id'] : 0;
                $sId   = !empty($header['secondary_account_id']) ? (int) $header['secondary_account_id'] : 0;
                $srvId = !empty($header['service_id']) ? (int) $header['service_id'] : 0;
                $expId = !empty($header['expense_account_id']) ? (int) $header['expense_account_id'] : 0;
                $ptyId = !empty($header['party_id']) ? (int) $header['party_id'] : 0;
                $repChk = $pdo->prepare("
                    SELECT entry_no FROM fp_journal_entries
                    WHERE status = 'posted'
                      AND created_by = ?
                      AND ref_type = ?
                      AND COALESCE(primary_account_id, 0) = ?
                      AND COALESCE(secondary_account_id, 0) = ?
                      AND COALESCE(service_id, 0) = ?
                      AND COALESCE(expense_account_id, 0) = ?
                      AND COALESCE(party_id, 0) = ?
                      AND cost_amount = ?
                      AND sale_amount = ?
                      AND fee_mode = ?
                      AND is_credit = ?
                      AND created_at >= DATE_SUB(NOW(), INTERVAL 15 SECOND)
                    ORDER BY id DESC LIMIT 1
                ");
                $repChk->execute([
                    $createdBy, $refType, $pId, $sId, $srvId, $expId, $ptyId,
                    fp_r2($header['cost_amount'] ?? 0),
                    fp_r2($header['sale_amount'] ?? 0),
                    (string) ($header['fee_mode'] ?? 'none'),
                    !empty($header['is_credit']) ? 1 : 0,
                ]);
                if ($prevNo = $repChk->fetchColumn()) {
                    throw new FpDuplicateException(
                        "تنبيه منع التكرار: نفس العملية تماماً مسجلة من ثوانٍ (قيد {$prevNo}). هل هذه عملية جديدة وتريد تكرارها فعلاً؟",
                        true,
                        (string) $prevNo
                    );
                }
            }

            // Insert journal header with temporary unique entry_no, then finalize JE-000001
            $entryDate = !empty($header['entry_date']) ? (string) $header['entry_date'] : fp_today();
            $entryTime = !empty($header['entry_time']) ? (string) $header['entry_time'] : fp_now_time();
            self::assertPeriodOpen($pdo, $entryDate);
            $tmpNo = 'TMP-' . bin2hex(random_bytes(8));

            $insHdr = $pdo->prepare("
                INSERT INTO fp_journal_entries (
                    entry_no, entry_date, entry_time, ref_type, ui_cat,
                    primary_account_id, secondary_account_id, service_id, group_id, party_id, expense_account_id,
                    cost_amount, sale_amount, profit_amount, profit_cash, profit_bal, profit_credit, expense_amount,
                    fee_mode, is_credit, description, notes, status, reversed_entry_id, request_key, is_opening, created_by
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, 'posted', ?, ?, ?, ?
                )
            ");
            $insHdr->execute([
                $tmpNo,
                $entryDate,
                $entryTime,
                $refType,
                (string) ($header['ui_cat'] ?? 'cash'),
                !empty($header['primary_account_id']) ? (int) $header['primary_account_id'] : null,
                !empty($header['secondary_account_id']) ? (int) $header['secondary_account_id'] : null,
                !empty($header['service_id']) ? (int) $header['service_id'] : null,
                !empty($header['group_id']) ? (int) $header['group_id'] : null,
                !empty($header['party_id']) ? (int) $header['party_id'] : null,
                !empty($header['expense_account_id']) ? (int) $header['expense_account_id'] : null,
                fp_r2($header['cost_amount'] ?? 0),
                fp_r2($header['sale_amount'] ?? 0),
                fp_r2($header['profit_amount'] ?? 0),
                fp_r2($header['profit_cash'] ?? 0),
                fp_r2($header['profit_bal'] ?? 0),
                fp_r2($header['profit_credit'] ?? 0),
                fp_r2($header['expense_amount'] ?? 0),
                (string) ($header['fee_mode'] ?? 'none'),
                !empty($header['is_credit']) ? 1 : 0,
                mb_substr(trim((string) ($header['description'] ?? 'قيد يومية')), 0, 255),
                isset($header['notes']) && trim((string) $header['notes']) !== '' ? mb_substr(trim((string) $header['notes']), 0, 500) : null,
                !empty($header['reversed_entry_id']) ? (int) $header['reversed_entry_id'] : null,
                $reqKey,
                $isOpen,
                $createdBy,
            ]);

            $entryId = (int) $pdo->lastInsertId();
            $entryNo = 'JE-' . str_pad((string) $entryId, 6, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE fp_journal_entries SET entry_no = ? WHERE id = ?')->execute([$entryNo, $entryId]);

            // Insert lines
            $insLine = $pdo->prepare('INSERT INTO fp_journal_lines (entry_id, account_id, party_id, debit, credit, line_note) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($cleanLines as $ln) {
                $insLine->execute([
                    $entryId,
                    $ln['account_id'],
                    $ln['party_id'],
                    fp_from_cents($ln['debit_c']),
                    fp_from_cents($ln['credit_c']),
                    $ln['note'],
                ]);
            }

            // Update cached account balances atomically
            $updAcc = $pdo->prepare('UPDATE fp_accounts SET balance = ? WHERE id = ?');
            foreach ($netDeltaCents as $aid => $deltaC) {
                $newBal = fp_from_cents(fp_to_cents($locked[$aid]['balance']) + $deltaC);
                $updAcc->execute([$newBal, $aid]);
            }

            return [
                'entry_id'     => $entryId,
                'entry_no'     => $entryNo,
                'total_debit'  => fp_from_cents($totalDebitCents),
                'total_credit' => fp_from_cents($totalCreditCents),
            ];
        });
    }

    /**
     * Record a dynamic service operation (bill, pension, ATM card, airtime, wallet send/receive, card POS).
     * Automatically builds balanced double-entry lines in the background!
     */
    public static function recordService(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $serviceId = (int) ($in['service_id'] ?? 0);
            $accountId = (int) ($in['account_id'] ?? 0);
            $costC = fp_to_cents($in['cost_amount'] ?? 0);
            $saleC = fp_to_cents($in['sale_amount'] ?? 0);
            $isCredit = !empty($in['is_credit']);
            $notes = trim((string) ($in['notes'] ?? ''));

            if ($costC <= 0) {
                throw new RuntimeException('السعر عليك يجب أن يكون أكبر من صفر.');
            }
            if ($saleC < $costC) {
                throw new RuntimeException('سعر البيع أقل من السعر عليك.');
            }
            $gainC = $saleC - $costC;
            $cost = fp_from_cents($costC);
            $sale = fp_from_cents($saleC);
            $gain = fp_from_cents($gainC);

            $srvStmt = $pdo->prepare("
                SELECT s.*, g.name AS group_name, g.revenue_account_id
                FROM fp_services s
                JOIN fp_service_groups g ON g.id = s.group_id
                WHERE s.id = ? LIMIT 1
            ");
            $srvStmt->execute([$serviceId]);
            $srv = $srvStmt->fetch();
            if (!$srv) {
                throw new RuntimeException('الخدمة المختارة غير موجودة.');
            }

            $acc = self::opAccount($pdo, $accountId, false);

            $cashAcc = self::accountBySlug($pdo, 'cash');
            $revAccId = (int) $srv['revenue_account_id'];
            $flow = (string) $srv['flow'];
            $uiCat = (string) ($in['ui_cat'] ?? $acc['ui_group']);

            $feeMode = isset($in['fee_mode']) && in_array($in['fee_mode'], ['cash', 'balance'], true)
                ? (string) $in['fee_mode']
                : (string) $srv['default_fee_mode'];

            if ($isCredit && ($flow !== 'out' || (int) $srv['allow_credit'] !== 1)) {
                throw new RuntimeException('هذه الخدمة لا تدعم البيع الآجل.');
            }

            $partyId = null;
            $custName = trim((string) ($in['customer_name'] ?? ''));
            $custPhone = trim((string) ($in['customer_phone'] ?? ''));
            if ($isCredit) {
                if ($custName === '') {
                    throw new RuntimeException('يرجى إدخال اسم العميل لتسجيل البيع الآجل.');
                }
                $partyId = self::findOrCreateParty($pdo, $custName, $custPhone, 'customer');
                $feeMode = 'credit';
            }

            $lines = [];
            $profCash = 0.0;
            $profBal = 0.0;
            $profCred = 0.0;

            if ($flow === 'out') {
                if ($isCredit) {
                    // Dr 1301 عملاء آجل (sale) | Cr Account (cost) + Cr 41xx إيراد (gain)
                    $recvAcc = self::accountBySlug($pdo, 'cust_recv');
                    $lines[] = ['account_id' => $recvAcc['id'], 'party_id' => $partyId, 'debit' => $sale, 'credit' => 0, 'note' => "مستحق آجل: {$custName}"];
                    $lines[] = ['account_id' => $acc['id'], 'debit' => 0, 'credit' => $cost, 'note' => "خصم تكلفة {$srv['name']}"];
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $revAccId, 'debit' => 0, 'credit' => $gain, 'note' => "عمولة {$srv['name']} (آجل)"];
                    }
                    $profCred = $gain;
                } elseif ($feeMode === 'cash') {
                    // Dr 1101 الدرج (sale) | Cr Account (cost) + Cr 41xx إيراد (gain)
                    $lines[] = ['account_id' => $cashAcc['id'], 'debit' => $sale, 'credit' => 0, 'note' => "تحصيل نقدي {$srv['name']}"];
                    $lines[] = ['account_id' => $acc['id'], 'debit' => 0, 'credit' => $cost, 'note' => "خصم رصيد {$srv['name']}"];
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $revAccId, 'debit' => 0, 'credit' => $gain, 'note' => "عمولة كاش — {$srv['name']}"];
                    }
                    $profCash = $gain;
                } else {
                    // feeMode === 'balance': عمولة نزلت رصيد على المكنة/المحفظة
                    // Dr 1101 الدرج (cost) | Cr Account (cost - gain) + Cr 41xx إيراد (gain)
                    $netAccCredit = fp_from_cents($costC - $gainC);
                    $lines[] = ['account_id' => $cashAcc['id'], 'debit' => $cost, 'credit' => 0, 'note' => "تحصيل أصل {$srv['name']}"];
                    if ($costC - $gainC > 0) {
                        $lines[] = ['account_id' => $acc['id'], 'debit' => 0, 'credit' => $netAccCredit, 'note' => "صافي خصم رصيد (بعد عمولة الرصيد)"];
                    } elseif ($costC - $gainC < 0) {
                        $lines[] = ['account_id' => $acc['id'], 'debit' => fp_from_cents($gainC - $costC), 'credit' => 0, 'note' => "صافي زيادة عمولة رصيد"];
                    }
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $revAccId, 'debit' => 0, 'credit' => $gain, 'note' => "عمولة رصيد — {$srv['name']}"];
                    }
                    $profBal = $gain;
                }
            } elseif ($flow === 'in') {
                // صرف معاش / سحب كارت / استلام محفظة أو إنستاباي
                if ($feeMode === 'balance') {
                    // Dr Account (sale = 950) | Cr 1101 الدرج (cost = 900) + Cr 41xx إيراد (gain = 50)
                    $lines[] = ['account_id' => $acc['id'], 'debit' => $sale, 'credit' => 0, 'note' => "إضافة رصيد {$srv['name']}"];
                    $lines[] = ['account_id' => $cashAcc['id'], 'debit' => 0, 'credit' => $cost, 'note' => "تسليم كاش للعميل"];
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $revAccId, 'debit' => 0, 'credit' => $gain, 'note' => "عمولة رصيد — {$srv['name']}"];
                    }
                    $profBal = $gain;
                } else {
                    // العميل دفع العمولة كاش (أو اتخصمت من الكاش المسلم له)
                    // Dr Account (cost = 900) | Cr 1101 الدرج (cost - gain = 850) + Cr 41xx إيراد (gain = 50)
                    $lines[] = ['account_id' => $acc['id'], 'debit' => $cost, 'credit' => 0, 'note' => "إضافة أصل {$srv['name']}"];
                    if ($costC - $gainC > 0) {
                        $lines[] = ['account_id' => $cashAcc['id'], 'debit' => 0, 'credit' => fp_from_cents($costC - $gainC), 'note' => "صافي كاش مسلّم للعميل (بعد خصم العمولة)"];
                    } elseif ($costC - $gainC < 0) {
                        $lines[] = ['account_id' => $cashAcc['id'], 'debit' => fp_from_cents($gainC - $costC), 'credit' => 0, 'note' => "صافي كاش مستلم"];
                    }
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $revAccId, 'debit' => 0, 'credit' => $gain, 'note' => "عمولة كاش — {$srv['name']}"];
                    }
                    $profCash = $gain;
                }
            } else {
                // pos_sale: مشتريات بضاعة بالكارت (تزود رصيد المكنة)
                $posClr = self::accountBySlug($pdo, 'pos_clearing');
                if ($feeMode === 'balance') {
                    $lines[] = ['account_id' => $acc['id'], 'debit' => $sale, 'credit' => 0, 'note' => "مشتريات بالكارت"];
                    $lines[] = ['account_id' => $posClr['id'], 'debit' => 0, 'credit' => $cost, 'note' => "قيمة مبيعات الكارت"];
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $revAccId, 'debit' => 0, 'credit' => $gain, 'note' => "عمولة كارت (رصيد)"];
                    }
                    $profBal = $gain;
                } else {
                    $lines[] = ['account_id' => $acc['id'], 'debit' => $cost, 'credit' => 0, 'note' => "مشتريات بالكارت"];
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $cashAcc['id'], 'debit' => $gain, 'credit' => 0, 'note' => "عمولة كارت كاش"];
                    }
                    $lines[] = ['account_id' => $posClr['id'], 'debit' => 0, 'credit' => $cost, 'note' => "قيمة مبيعات الكارت"];
                    if ($gainC > 0) {
                        $lines[] = ['account_id' => $revAccId, 'debit' => 0, 'credit' => $gain, 'note' => "عمولة كارت (كاش)"];
                    }
                    $profCash = $gain;
                }
            }

            $desc = $srv['name'] . ($isCredit ? " (آجل — {$custName})" : '');
            $posted = self::postEntry($pdo, self::reqMeta($in) + [
                'entry_date'         => $in['entry_date'] ?? fp_today(),
                'entry_time'         => $in['entry_time'] ?? fp_now_time(),
                'ref_type'           => $isCredit ? 'service_credit' : 'service',
                'ui_cat'             => $uiCat,
                'primary_account_id' => $acc['id'],
                'service_id'         => (int) $srv['id'],
                'group_id'           => (int) $srv['group_id'],
                'party_id'           => $partyId,
                'cost_amount'        => $cost,
                'sale_amount'        => $sale,
                'profit_amount'      => $gain,
                'profit_cash'        => $profCash,
                'profit_bal'         => $profBal,
                'profit_credit'      => $profCred,
                'fee_mode'           => $feeMode,
                'is_credit'          => $isCredit ? 1 : 0,
                'description'        => $desc,
                'notes'              => $notes,
                'created_by'         => $user['id'],
            ], $lines);

            if ($isCredit) {
                $insDebt = $pdo->prepare("
                    INSERT INTO fp_debts (kind, party_id, party_name, party_phone, description, service_name, entry_id, debt_date, debt_time, total_amount, paid_amount, status, created_by)
                    VALUES ('receivable', ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, 'open', ?)
                ");
                $insDebt->execute([
                    $partyId,
                    $custName,
                    $custPhone !== '' ? $custPhone : null,
                    $notes !== '' ? $notes : $srv['name'],
                    $srv['name'],
                    $posted['entry_id'],
                    $in['entry_date'] ?? fp_today(),
                    $in['entry_time'] ?? fp_now_time(),
                    $sale,
                    $user['id'],
                ]);
                $posted['debt_id'] = (int) $pdo->lastInsertId();
            }

            return $posted;
        });
    }

    /**
     * Record machine top-up (from cash/insta/pool/wallet OR via Rep credit/advance).
     */
    public static function recordTopup(PDO $pdo, array $in, array $user): array
    {
        $source = (string) ($in['source'] ?? 'cash');
        $targetId = (int) ($in['target_account_id'] ?? 0);
        $amount = fp_r2($in['amount'] ?? 0);
        if ($amount <= 0) {
            throw new RuntimeException('المبلغ يجب أن يكون أكبر من صفر.');
        }

        if ($source === 'rep_credit' || $source === 'rep_advance') {
            return self::recordRepMovement($pdo, self::reqMeta($in) + [
                'op'                => $source === 'rep_credit' ? 'rep_credit' : 'rep_use_advance',
                'target_account_id' => $targetId,
                'amount'            => $amount,
                'rep_party_id'      => $in['rep_party_id'] ?? 0,
                'rep_name'          => $in['rep_name'] ?? '',
                'rep_phone'         => $in['rep_phone'] ?? '',
                'notes'             => $in['notes'] ?? '',
                'entry_date'        => $in['entry_date'] ?? fp_today(),
                'entry_time'        => $in['entry_time'] ?? fp_now_time(),
            ], $user);
        }

        return self::tx($pdo, function () use ($pdo, $in, $user, $source, $targetId, $amount): array {
            $srcAcc = is_numeric($source)
                ? self::opAccount($pdo, (int) $source)
                : self::accountBySlug($pdo, $source);
            if ($srcAcc['type'] !== 'asset' || in_array($srcAcc['ui_group'], ['recv', 'group'], true)) {
                throw new RuntimeException('مصدر الشحن غير صالح.');
            }
            $dstAcc = self::opAccount($pdo, $targetId, false);
            if ($srcAcc['id'] === $dstAcc['id']) {
                throw new RuntimeException('لا يمكن الشحن من نفس الحساب إلى نفسه.');
            }
            return self::postEntry($pdo, self::reqMeta($in) + [
                'entry_date'           => $in['entry_date'] ?? fp_today(),
                'entry_time'           => $in['entry_time'] ?? fp_now_time(),
                'ref_type'             => 'topup',
                'ui_cat'               => $dstAcc['ui_group'],
                'primary_account_id'   => $dstAcc['id'],
                'secondary_account_id' => $srcAcc['id'],
                'cost_amount'          => $amount,
                'sale_amount'          => $amount,
                'description'          => "تعبئة {$dstAcc['short_name']} من {$srcAcc['short_name']}",
                'notes'                => trim((string) ($in['notes'] ?? '')),
                'created_by'           => $user['id'],
            ], [
                ['account_id' => $dstAcc['id'], 'debit' => $amount, 'credit' => 0, 'note' => 'شحن رصيد'],
                ['account_id' => $srcAcc['id'], 'debit' => 0, 'credit' => $amount, 'note' => "تغذية {$dstAcc['short_name']}"],
            ]);
        });
    }

    /**
     * Record Rep (مندوب الشحن) movement with AUTOMATIC NETTING between:
     *   1302 rep_advance (مقدم لينا عند المندوب — always >= 0)
     *   2101 rep_debt    (آجل علينا للمندوب — always >= 0)
     */
    public static function recordRepMovement(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $op = (string) ($in['op'] ?? '');
            $amtC = fp_to_cents($in['amount'] ?? 0);
            if ($amtC <= 0) {
                throw new RuntimeException('المبلغ يجب أن يكون أكبر من صفر.');
            }
            $amount = fp_from_cents($amtC);
            $notes = trim((string) ($in['notes'] ?? ''));

            $advAcc  = self::accountBySlug($pdo, 'rep_advance');
            $debtAcc = self::accountBySlug($pdo, 'rep_debt');
            $defRepId   = self::defaultRepPartyId($pdo);
            $repPartyId = self::resolveRepPartyId($pdo, $in);
            $rpSt = $pdo->prepare('SELECT name FROM fp_parties WHERE id = ? LIMIT 1');
            $rpSt->execute([$repPartyId]);
            $repName = (string) ($rpSt->fetchColumn() ?: 'مندوب الشحن');

            // Lock both control accounts first, then compute exact per-rep balances for auto-netting (no cross-rep pooling!)
            $ids = [(int) $advAcc['id'], (int) $debtAcc['id']];
            sort($ids, SORT_NUMERIC);
            $lk = $pdo->prepare('SELECT id, balance FROM fp_accounts WHERE id IN (?, ?) ORDER BY id ASC FOR UPDATE');
            $lk->execute($ids);

            $pbSt = $pdo->prepare('
                SELECT account_id,
                       COALESCE(SUM(debit - credit), 0) AS net_dr,
                       COALESCE(SUM(credit - debit), 0) AS net_cr
                FROM fp_journal_lines
                WHERE account_id IN (?, ?) AND COALESCE(party_id, ?) = ?
                GROUP BY account_id
            ');
            $pbSt->execute([(int) $advAcc['id'], (int) $debtAcc['id'], $defRepId, $repPartyId]);
            $curAdvC = 0;
            $curDebtC = 0;
            foreach ($pbSt->fetchAll() as $pb) {
                if ((int) $pb['account_id'] === (int) $advAcc['id']) {
                    $curAdvC = max(0, fp_to_cents($pb['net_dr']));
                } elseif ((int) $pb['account_id'] === (int) $debtAcc['id']) {
                    $curDebtC = max(0, fp_to_cents($pb['net_cr']));
                }
            }

            if ($op === 'rep_credit' || $op === 'rep_use_advance') {
                // المندوب شحنلنا مكنة: نقفل المقدم اللي لينا عند هذا المندوب الأول (1302)، والباقي يتسجل آجل عليه (2101)
                $dstAcc = self::opAccount($pdo, (int) ($in['target_account_id'] ?? 0), false);
                $useAdvC = min($amtC, $curAdvC);
                $addDebtC = $amtC - $useAdvC;

                $lines = [
                    ['account_id' => $dstAcc['id'], 'debit' => $amount, 'credit' => 0, 'note' => "شحن رصيد من {$repName}"],
                ];
                if ($useAdvC > 0) {
                    $lines[] = ['account_id' => $advAcc['id'], 'party_id' => $repPartyId, 'debit' => 0, 'credit' => fp_from_cents($useAdvC), 'note' => "تصفية من المقدم عند {$repName}"];
                }
                if ($addDebtC > 0) {
                    $lines[] = ['account_id' => $debtAcc['id'], 'party_id' => $repPartyId, 'debit' => 0, 'credit' => fp_from_cents($addDebtC), 'note' => "آجل مستحق لـ {$repName}"];
                }

                $desc = $op === 'rep_use_advance'
                    ? "استلام شحن مقابل المقدم: {$repName} ({$dstAcc['short_name']})"
                    : "شحن آجل من {$repName} ({$dstAcc['short_name']})";

                return self::postEntry($pdo, self::reqMeta($in) + [
                    'entry_date'         => $in['entry_date'] ?? fp_today(),
                    'entry_time'         => $in['entry_time'] ?? fp_now_time(),
                    'ref_type'           => $op,
                    'ui_cat'             => 'rep',
                    'primary_account_id' => $dstAcc['id'],
                    'party_id'           => $repPartyId,
                    'cost_amount'        => $amount,
                    'sale_amount'        => $amount,
                    'description'        => $desc,
                    'notes'              => $notes,
                    'created_by'         => $user['id'],
                ], $lines);
            }

            if ($op === 'rep_advance' || $op === 'rep_pay') {
                // دفعنا للمندوب: نسدد الآجل اللي علينا لهذا المندوب الأول (2101)، والباقي يتسجل مقدم لينا عنده (1302)
                $srcAcc = self::opAccount($pdo, (int) ($in['source_account_id'] ?? 0));
                $payDebtC = min($amtC, $curDebtC);
                $addAdvC  = $amtC - $payDebtC;

                $lines = [];
                if ($payDebtC > 0) {
                    $lines[] = ['account_id' => $debtAcc['id'], 'party_id' => $repPartyId, 'debit' => fp_from_cents($payDebtC), 'credit' => 0, 'note' => "سداد آجل لـ {$repName}"];
                }
                if ($addAdvC > 0) {
                    $lines[] = ['account_id' => $advAcc['id'], 'party_id' => $repPartyId, 'debit' => fp_from_cents($addAdvC), 'credit' => 0, 'note' => "دفع مقدم لـ {$repName} لشحن قادم"];
                }
                $lines[] = ['account_id' => $srcAcc['id'], 'debit' => 0, 'credit' => $amount, 'note' => "تسليم مبلغ لـ {$repName}"];

                $desc = $op === 'rep_advance'
                    ? "دفع مقدم لـ {$repName} من {$srcAcc['short_name']}"
                    : "سداد آجل لـ {$repName} من {$srcAcc['short_name']}";

                return self::postEntry($pdo, self::reqMeta($in) + [
                    'entry_date'         => $in['entry_date'] ?? fp_today(),
                    'entry_time'         => $in['entry_time'] ?? fp_now_time(),
                    'ref_type'           => $op,
                    'ui_cat'             => 'rep',
                    'primary_account_id' => $srcAcc['id'],
                    'party_id'           => $repPartyId,
                    'cost_amount'        => $amount,
                    'sale_amount'        => $amount,
                    'description'        => $desc,
                    'notes'              => $notes,
                    'created_by'         => $user['id'],
                ], $lines);
            }

            throw new RuntimeException('نوع حركة المندوب غير صحيح.');
        });
    }

    /**
     * Record cash drawer movement: expense, capital deposit, or owner drawing.
     */
    public static function recordCashMovement(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $op = (string) ($in['op'] ?? '');
            $amount = fp_r2($in['amount'] ?? 0);
            if ($amount <= 0) {
                throw new RuntimeException('المبلغ يجب أن يكون أكبر من صفر.');
            }
            $notes = trim((string) ($in['notes'] ?? ''));
            $cashAcc = self::accountBySlug($pdo, 'cash');

            if ($op === 'expense') {
                $expAcc = self::accountById($pdo, (int) ($in['expense_account_id'] ?? 0));
                if ($expAcc['type'] !== 'expense') {
                    throw new RuntimeException('حساب المصروف المختار غير صحيح.');
                }
                return self::postEntry($pdo, self::reqMeta($in) + [
                    'entry_date'         => $in['entry_date'] ?? fp_today(),
                    'entry_time'         => $in['entry_time'] ?? fp_now_time(),
                    'ref_type'           => 'expense',
                    'ui_cat'             => 'cash',
                    'primary_account_id' => $cashAcc['id'],
                    'expense_account_id' => $expAcc['id'],
                    'cost_amount'        => $amount,
                    'sale_amount'        => $amount,
                    'expense_amount'     => $amount,
                    'description'        => "مصروف: {$expAcc['short_name']}",
                    'notes'              => $notes,
                    'created_by'         => $user['id'],
                ], [
                    ['account_id' => $expAcc['id'], 'debit' => $amount, 'credit' => 0, 'note' => $expAcc['name']],
                    ['account_id' => $cashAcc['id'], 'debit' => 0, 'credit' => $amount, 'note' => 'صرف نقدي من الدرج'],
                ]);
            }

            if ($op === 'deposit') {
                $capAcc = self::accountBySlug($pdo, 'capital');
                return self::postEntry($pdo, self::reqMeta($in) + [
                    'entry_date'         => $in['entry_date'] ?? fp_today(),
                    'entry_time'         => $in['entry_time'] ?? fp_now_time(),
                    'ref_type'           => 'capital_deposit',
                    'ui_cat'             => 'cash',
                    'primary_account_id' => $cashAcc['id'],
                    'cost_amount'        => $amount,
                    'sale_amount'        => $amount,
                    'description'        => 'إيداع / تمويل إضافي في الدرج',
                    'notes'              => $notes,
                    'created_by'         => $user['id'],
                ], [
                    ['account_id' => $cashAcc['id'], 'debit' => $amount, 'credit' => 0, 'note' => 'توريد كاش للدرج'],
                    ['account_id' => $capAcc['id'], 'debit' => 0, 'credit' => $amount, 'note' => 'زيادة رأس المال'],
                ]);
            }

            if ($op === 'withdraw') {
                $drawAcc = self::accountBySlug($pdo, 'drawings');
                return self::postEntry($pdo, self::reqMeta($in) + [
                    'entry_date'         => $in['entry_date'] ?? fp_today(),
                    'entry_time'         => $in['entry_time'] ?? fp_now_time(),
                    'ref_type'           => 'owner_withdraw',
                    'ui_cat'             => 'cash',
                    'primary_account_id' => $cashAcc['id'],
                    'cost_amount'        => $amount,
                    'sale_amount'        => $amount,
                    'description'        => 'مسحوبات شخصية للمالك',
                    'notes'              => $notes,
                    'created_by'         => $user['id'],
                ], [
                    ['account_id' => $drawAcc['id'], 'debit' => $amount, 'credit' => 0, 'note' => 'مسحوبات شخصية'],
                    ['account_id' => $cashAcc['id'], 'debit' => 0, 'credit' => $amount, 'note' => 'صرف نقدي من الدرج'],
                ]);
            }

            throw new RuntimeException('نوع حركة الخزنة غير صالح.');
        });
    }

    /**
     * Record direct transfer between any two accounts (including pooled accounts) or EOD commission settlement.
     */
    public static function recordTransfer(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $kind = (string) ($in['kind'] ?? 'direct_transfer');
            if (!in_array($kind, ['direct_transfer', 'eod_settle'], true)) {
                $kind = 'direct_transfer';
            }
            $fromAcc = self::opAccount($pdo, (int) ($in['from_account_id'] ?? 0));
            $toAcc   = self::opAccount($pdo, (int) ($in['to_account_id'] ?? 0));
            $amount  = fp_r2($in['amount'] ?? 0);
            $notes   = trim((string) ($in['notes'] ?? ''));

            if ($fromAcc['id'] === $toAcc['id']) {
                throw new RuntimeException('اختار حسابين مختلفين للتحويل.');
            }
            if ($amount <= 0) {
                throw new RuntimeException('المبلغ يجب أن يكون أكبر من صفر.');
            }

            $desc = $kind === 'eod_settle'
                ? "تسوية عمولات: {$fromAcc['short_name']} ← {$toAcc['short_name']}"
                : "تحويل مباشر: {$fromAcc['short_name']} ← {$toAcc['short_name']}";

            return self::postEntry($pdo, self::reqMeta($in) + [
                'entry_date'           => $in['entry_date'] ?? fp_today(),
                'entry_time'           => $in['entry_time'] ?? fp_now_time(),
                'ref_type'             => $kind,
                'ui_cat'               => 'transfer',
                'primary_account_id'   => $fromAcc['id'],
                'secondary_account_id' => $toAcc['id'],
                'cost_amount'          => $amount,
                'sale_amount'          => $amount,
                'description'          => $desc,
                'notes'                => $notes !== '' ? $notes : ($kind === 'eod_settle' ? 'تسوية أرباح الرصيد آخر اليوم بدون تغيير رأس المال' : 'تحويل مباشر بين الحسابات بدون خزنة السيستم'),
                'created_by'           => $user['id'],
            ], [
                ['account_id' => $toAcc['id'],   'debit' => $amount, 'credit' => 0, 'note' => "وارد من {$fromAcc['short_name']}"],
                ['account_id' => $fromAcc['id'], 'debit' => 0, 'credit' => $amount, 'note' => "محوَّل إلى {$toAcc['short_name']}"],
            ]);
        });
    }

    /**
     * Collect customer receivable or repay vendor/other payable (full or partial).
     */
    public static function settleDebt(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $debtId = (int) ($in['debt_id'] ?? 0);
            $accId  = (int) ($in['account_id'] ?? 0);
            $amtC   = fp_to_cents($in['amount'] ?? 0);

            $st = $pdo->prepare('SELECT * FROM fp_debts WHERE id = ? FOR UPDATE');
            $st->execute([$debtId]);
            $debt = $st->fetch();
            if (!$debt || $debt['status'] !== 'open') {
                throw new RuntimeException('هذا البند غير موجود أو تم تسديده بالفعل.');
            }
            $remC = fp_to_cents($debt['total_amount']) - fp_to_cents($debt['paid_amount']);
            if ($amtC <= 0 || $amtC > $remC) {
                $remFmt = fp_fmt(fp_from_cents($remC));
                throw new RuntimeException("المبلغ يجب أن يكون بين 0.01 و {$remFmt} ج.");
            }
            $amount = fp_from_cents($amtC);
            $acc = self::opAccount($pdo, $accId);
            $isRecv = $debt['kind'] === 'receivable';
            $ctrlAcc = self::accountBySlug($pdo, $isRecv ? 'cust_recv' : 'other_pay');
            $partyId = !empty($debt['party_id']) ? (int) $debt['party_id'] : null;

            $lines = $isRecv
                ? [
                    ['account_id' => $acc['id'],     'debit' => $amount, 'credit' => 0, 'note' => "تحصيل آجل من {$debt['party_name']}"],
                    ['account_id' => $ctrlAcc['id'], 'party_id' => $partyId, 'debit' => 0, 'credit' => $amount, 'note' => "تسديد مستحق: {$debt['description']}"],
                ]
                : [
                    ['account_id' => $ctrlAcc['id'], 'party_id' => $partyId, 'debit' => $amount, 'credit' => 0, 'note' => "سداد دين: {$debt['description']}"],
                    ['account_id' => $acc['id'],     'debit' => 0, 'credit' => $amount, 'note' => "دفع إلى {$debt['party_name']}"],
                ];

            $newPaidC = fp_to_cents($debt['paid_amount']) + $amtC;
            $newStatus = $newPaidC >= fp_to_cents($debt['total_amount']) ? 'settled' : 'open';
            $remAfter = fp_fmt(fp_from_cents(max(0, fp_to_cents($debt['total_amount']) - $newPaidC)));

            $posted = self::postEntry($pdo, self::reqMeta($in) + [
                'entry_date'         => fp_today(),
                'entry_time'         => fp_now_time(),
                'ref_type'           => $isRecv ? 'debt_collect' : 'debt_repay',
                'ui_cat'             => 'debt',
                'primary_account_id' => $acc['id'],
                'party_id'           => $partyId,
                'cost_amount'        => $amount,
                'sale_amount'        => $amount,
                'description'        => ($isRecv ? "تحصيل آجل: " : "سداد دين: ") . $debt['party_name'],
                'notes'              => $newStatus === 'settled' ? 'تم التسديد بالكامل' : "دفعة جزئية — متبقي {$remAfter} ج",
                'created_by'         => $user['id'],
            ], $lines);

            $pdo->prepare('UPDATE fp_debts SET paid_amount = ?, status = ? WHERE id = ?')
                ->execute([fp_from_cents($newPaidC), $newStatus, $debtId]);

            $pdo->prepare("
                INSERT INTO fp_debt_payments (debt_id, entry_id, account_id, amount, paid_date, paid_time, status, created_by)
                VALUES (?, ?, ?, ?, ?, ?, 'active', ?)
            ")->execute([$debtId, $posted['entry_id'], $acc['id'], $amount, fp_today(), fp_now_time(), $user['id']]);

            return $posted;
        });
    }

    /**
     * Collect from / repay to a specific party across all their open debts (FIFO oldest first) in ONE journal entry.
     */
    public static function settlePartyDebts(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $partyId = (int) ($in['party_id'] ?? 0);
            $kind    = (string) ($in['kind'] ?? 'receivable');
            $accId   = (int) ($in['account_id'] ?? 0);
            $amtC    = fp_to_cents($in['amount'] ?? 0);

            if ($partyId <= 0 || !in_array($kind, ['receivable', 'payable'], true) || $amtC <= 0) {
                throw new RuntimeException('بيانات التحصيل / السداد غير صالحة.');
            }

            $st = $pdo->prepare("SELECT * FROM fp_debts WHERE party_id = ? AND kind = ? AND status = 'open' ORDER BY id ASC FOR UPDATE");
            $st->execute([$partyId, $kind]);
            $rows = $st->fetchAll();
            if (empty($rows)) {
                throw new RuntimeException('لا توجد بنود مفتوحة لهذا الشخص.');
            }

            $totalRemC = 0;
            foreach ($rows as $r) {
                $totalRemC += max(0, fp_to_cents($r['total_amount']) - fp_to_cents($r['paid_amount']));
            }
            if ($amtC > $totalRemC) {
                throw new RuntimeException('المبلغ أكبر من إجمالي المتبقي على هذا الشخص (' . fp_fmt(fp_from_cents($totalRemC)) . ' ج).');
            }

            $partyName = (string) $rows[0]['party_name'];
            $isRecv    = $kind === 'receivable';
            $acc       = self::opAccount($pdo, $accId);
            $ctrlAcc   = self::accountBySlug($pdo, $isRecv ? 'cust_recv' : 'other_pay');
            $amount    = fp_from_cents($amtC);
            $remAfterC = $totalRemC - $amtC;

            $lines = $isRecv
                ? [
                    ['account_id' => $acc['id'],     'debit' => $amount, 'credit' => 0, 'note' => "تحصيل إجمالي من {$partyName}"],
                    ['account_id' => $ctrlAcc['id'], 'party_id' => $partyId, 'debit' => 0, 'credit' => $amount, 'note' => "تصفية آجل: {$partyName}"],
                ]
                : [
                    ['account_id' => $ctrlAcc['id'], 'party_id' => $partyId, 'debit' => $amount, 'credit' => 0, 'note' => "سداد إجمالي لـ {$partyName}"],
                    ['account_id' => $acc['id'],     'debit' => 0, 'credit' => $amount, 'note' => "دفع إلى {$partyName}"],
                ];

            $posted = self::postEntry($pdo, self::reqMeta($in) + [
                'entry_date'         => fp_today(),
                'entry_time'         => fp_now_time(),
                'ref_type'           => $isRecv ? 'debt_collect' : 'debt_repay',
                'ui_cat'             => 'debt',
                'primary_account_id' => $acc['id'],
                'party_id'           => $partyId,
                'cost_amount'        => $amount,
                'sale_amount'        => $amount,
                'description'        => ($isRecv ? "تحصيل آجل: " : "سداد دين: ") . $partyName,
                'notes'              => $remAfterC === 0 ? 'تم التسديد بالكامل' : 'دفعة مجمعة — متبقي ' . fp_fmt(fp_from_cents($remAfterC)) . ' ج',
                'created_by'         => $user['id'],
            ], $lines);

            $leftC = $amtC;
            $updDebt = $pdo->prepare('UPDATE fp_debts SET paid_amount = ?, status = ? WHERE id = ?');
            $insPay  = $pdo->prepare("INSERT INTO fp_debt_payments (debt_id, entry_id, account_id, amount, paid_date, paid_time, status, created_by) VALUES (?, ?, ?, ?, ?, ?, 'active', ?)");
            foreach ($rows as $r) {
                if ($leftC <= 0) {
                    break;
                }
                $totC = fp_to_cents($r['total_amount']);
                $paidC = fp_to_cents($r['paid_amount']);
                $rowRemC = max(0, $totC - $paidC);
                if ($rowRemC <= 0) {
                    continue;
                }
                $takeC = min($leftC, $rowRemC);
                $newPaidC = $paidC + $takeC;
                $newStatus = $newPaidC >= $totC ? 'settled' : 'open';
                $updDebt->execute([fp_from_cents($newPaidC), $newStatus, (int) $r['id']]);
                $insPay->execute([(int) $r['id'], $posted['entry_id'], $acc['id'], fp_from_cents($takeC), fp_today(), fp_now_time(), $user['id']]);
                $leftC -= $takeC;
            }

            return $posted;
        });
    }

    /**
     * Add manual receivable or payable (either opening/book entry vs capital, or cash-backed).
     */
    public static function createManualDebt(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $kind = (string) ($in['kind'] ?? 'receivable');
            if (!in_array($kind, ['receivable', 'payable'], true)) {
                throw new RuntimeException('نوع البند غير صحيح.');
            }
            $party = trim((string) ($in['party_name'] ?? ''));
            $phone = trim((string) ($in['party_phone'] ?? ''));
            $desc  = trim((string) ($in['description'] ?? ''));
            $amt   = fp_r2($in['amount'] ?? 0);
            $mode  = (string) ($in['effect_mode'] ?? 'book'); // 'book' | 'cash'

            if ($party === '' || $desc === '' || $amt <= 0) {
                throw new RuntimeException('يرجى إدخال الاسم والبيان ومبلغ أكبر من صفر.');
            }

            $isRecv = $kind === 'receivable';
            $partyId = self::findOrCreateParty($pdo, $party, $phone, $isRecv ? 'customer' : 'vendor');
            $ctrlAcc = self::accountBySlug($pdo, $isRecv ? 'cust_recv' : 'other_pay');
            $counterAcc = self::accountBySlug($pdo, $mode === 'cash' ? 'cash' : 'capital');

            $lines = $isRecv
                ? [
                    ['account_id' => $ctrlAcc['id'],    'party_id' => $partyId, 'debit' => $amt, 'credit' => 0, 'note' => "مستحق: {$party}"],
                    ['account_id' => $counterAcc['id'], 'debit' => 0, 'credit' => $amt, 'note' => $mode === 'cash' ? 'صرف نقدي من الدرج' : 'رصيد مستحق سابق (مقابل رأس المال)'],
                ]
                : [
                    ['account_id' => $counterAcc['id'], 'debit' => $amt, 'credit' => 0, 'note' => $mode === 'cash' ? 'استلام نقدي بالدرج' : 'رصيد دين سابق (مقابل رأس المال)'],
                    ['account_id' => $ctrlAcc['id'],    'party_id' => $partyId, 'debit' => 0, 'credit' => $amt, 'note' => "دين علينا: {$party}"],
                ];

            $eDate = !empty($in['entry_date']) ? (string) $in['entry_date'] : fp_today();
            $eTime = !empty($in['entry_time']) ? (string) $in['entry_time'] : fp_now_time();
            $posted = self::postEntry($pdo, self::reqMeta($in) + [
                'entry_date'         => $eDate,
                'entry_time'         => $eTime,
                'ref_type'           => $isRecv ? 'manual_recv' : 'manual_pay',
                'ui_cat'             => 'debt',
                'primary_account_id' => $mode === 'cash' ? $counterAcc['id'] : null,
                'party_id'           => $partyId,
                'cost_amount'        => $amt,
                'sale_amount'        => $amt,
                'is_credit'          => $isRecv ? 1 : 0,
                'description'        => ($isRecv ? "مستحق جديد: " : "دين جديد علينا: ") . $party,
                'notes'              => $desc,
                'created_by'         => $user['id'],
            ], $lines);

            $pdo->prepare("
                INSERT INTO fp_debts (kind, party_id, party_name, party_phone, description, service_name, entry_id, debt_date, debt_time, total_amount, paid_amount, status, created_by)
                VALUES (?, ?, ?, ?, ?, 'يدوي', ?, ?, ?, ?, 0.00, 'open', ?)
            ")->execute([$kind, $partyId, $party, $phone !== '' ? $phone : null, $desc, $posted['entry_id'], $eDate, $eTime, $amt, $user['id']]);

            return $posted;
        });
    }

    /**
     * Safe REVERSAL ENTRY (قيد عكسي) — preserves full ledger history & original period date.
     */
    public static function voidEntry(PDO $pdo, int $entryId, array $user, string $reason = '', bool $deferNegCheck = false, ?string $requestKey = null): array
    {
        return self::tx($pdo, function () use ($pdo, $entryId, $user, $reason, $deferNegCheck, $requestKey): array {
            $st = $pdo->prepare('SELECT * FROM fp_journal_entries WHERE id = ? FOR UPDATE');
            $st->execute([$entryId]);
            $orig = $st->fetch();
            if (!$orig) {
                throw new RuntimeException('القيد غير موجود.');
            }
            if ($orig['status'] === 'voided') {
                throw new RuntimeException('هذا القيد ملغي بالفعل.');
            }
            if ($orig['ref_type'] === 'reversal') {
                throw new RuntimeException('لا يمكن إلغاء قيد عكسي.');
            }
            if ((int) $orig['is_opening'] === 1) {
                throw new RuntimeException('لا يمكن إلغاء قيد الأرصدة الافتتاحية — عدّل الرصيد من الإعدادات.');
            }

            // If entry created a debt, make sure no active payments exist first
            $dSt = $pdo->prepare("SELECT * FROM fp_debts WHERE entry_id = ? AND status <> 'voided' FOR UPDATE");
            $dSt->execute([$entryId]);
            $linkedDebt = $dSt->fetch();
            if ($linkedDebt && fp_to_cents($linkedDebt['paid_amount']) > 0) {
                throw new RuntimeException('لا يمكن إلغاء هذه العملية لأن لها دفعات تحصيل/سداد مسجلة — ألغِ قيد الدفعة أولاً.');
            }

            // Invert debit/credit lines on the original entry date so historical reports remain exact
            $lSt = $pdo->prepare('SELECT * FROM fp_journal_lines WHERE entry_id = ?');
            $lSt->execute([$entryId]);
            $revLines = [];
            foreach ($lSt->fetchAll() as $ln) {
                $revLines[] = [
                    'account_id' => (int) $ln['account_id'],
                    'party_id'   => !empty($ln['party_id']) ? (int) $ln['party_id'] : null,
                    'debit'      => (float) $ln['credit'],
                    'credit'     => (float) $ln['debit'],
                    'note'       => "عكس {$orig['entry_no']}",
                ];
            }

            $reason = trim($reason);
            $rev = self::postEntry($pdo, [
                'entry_date'         => $orig['entry_date'],
                'entry_time'         => $orig['entry_time'],
                'ref_type'           => 'reversal',
                'ui_cat'             => $orig['ui_cat'],
                'primary_account_id' => $orig['primary_account_id'],
                'party_id'           => $orig['party_id'],
                'cost_amount'        => (float) $orig['cost_amount'],
                'sale_amount'        => (float) $orig['sale_amount'],
                'description'        => "قيد عكسي لإلغاء {$orig['entry_no']} — {$orig['description']}",
                'notes'              => $reason !== '' ? $reason : 'إلغاء آمن بقيد عكسي للحفاظ على سلامة دفتر اليومية',
                'reversed_entry_id'  => $entryId,
                'request_key'        => $deferNegCheck ? null : $requestKey,
                'created_by'         => $user['id'],
            ], $revLines, $deferNegCheck);

            $now = date('Y-m-d H:i:s');
            $who = self::userLabel($pdo, $user);
            $logMsg = "إلغاء بقيد عكسي ({$rev['entry_no']})" . ($reason !== '' ? " — {$reason}" : '');
            $newLog = self::appendAudit($orig['edit_log'] ?? null, $now, $who, $logMsg);

            $pdo->prepare("UPDATE fp_journal_entries SET status = 'voided', edited_by = ?, edited_at = ?, edit_log = ? WHERE id = ?")
                ->execute([$user['id'], $now, $newLog, $entryId]);

            if ($linkedDebt) {
                $pdo->prepare("UPDATE fp_debts SET status = 'voided' WHERE id = ?")->execute([$linkedDebt['id']]);
            }

            // If this entry was a debt payment (single or multi-bill), roll back paid_amount on every linked debt
            $dpSt = $pdo->prepare("SELECT * FROM fp_debt_payments WHERE entry_id = ? AND status = 'active' FOR UPDATE");
            $dpSt->execute([$entryId]);
            $updPay = $pdo->prepare("UPDATE fp_debt_payments SET status = 'voided' WHERE id = ?");
            $parentDebtSt = $pdo->prepare('SELECT * FROM fp_debts WHERE id = ? FOR UPDATE');
            $updParentDebt = $pdo->prepare('UPDATE fp_debts SET paid_amount = ?, status = ? WHERE id = ?');
            foreach ($dpSt->fetchAll() as $dp) {
                $updPay->execute([$dp['id']]);
                $parentDebtSt->execute([$dp['debt_id']]);
                if ($pd = $parentDebtSt->fetch()) {
                    $newPaid = max(0, fp_to_cents($pd['paid_amount']) - fp_to_cents($dp['amount']));
                    $newSt = $newPaid >= fp_to_cents($pd['total_amount']) ? 'settled' : 'open';
                    $updParentDebt->execute([fp_from_cents($newPaid), $newSt, $pd['id']]);
                }
            }

            return $rev;
        });
    }

    /**
     * Edit an operation safely with full "who & when & what changed" audit trail.
     * - Notes-only change: updates in place without cluttering the journal.
     * - Financial change: atomically voids original + reposts corrected entry in one transaction.
     */
    public static function editEntry(PDO $pdo, int $entryId, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $entryId, $in, $user): array {
            $st = $pdo->prepare('SELECT * FROM fp_journal_entries WHERE id = ? FOR UPDATE');
            $st->execute([$entryId]);
            $orig = $st->fetch();
            if (!$orig) {
                throw new RuntimeException('العملية غير موجودة.');
            }
            if ($orig['status'] !== 'posted' || (int) $orig['is_opening'] === 1 || !in_array($orig['ref_type'], self::EDITABLE_REFS, true)) {
                throw new RuntimeException('لا يمكن تعديل هذا القيد (ملغي أو افتتاحي أو قيد عكسي).');
            }
            self::assertPeriodOpen($pdo, (string) $orig['entry_date']);

            $ref = (string) $orig['ref_type'];
            $oldNotes = trim((string) ($orig['notes'] ?? ''));
            $newNotes = array_key_exists('notes', $in) ? trim((string) $in['notes']) : $oldNotes;
            $reason   = mb_substr(trim((string) ($in['reason'] ?? '')), 0, 200);

            $oldPartyName = '';
            $oldPartyPhone = '';
            if (!empty($orig['party_id'])) {
                $ps = $pdo->prepare('SELECT name, phone FROM fp_parties WHERE id = ? LIMIT 1');
                $ps->execute([(int) $orig['party_id']]);
                if ($pr = $ps->fetch()) {
                    $oldPartyName  = (string) $pr['name'];
                    $oldPartyPhone = (string) ($pr['phone'] ?? '');
                }
            }

            $accName = fn(int $aid): string => $aid > 0 ? (string) self::accountById($pdo, $aid)['short_name'] : '—';
            $diffs = [];
            $financial = false;

            $oldCost = fp_r2($orig['cost_amount']);
            $oldSale = fp_r2($orig['sale_amount']);
            $oldPri  = (int) ($orig['primary_account_id'] ?? 0);
            $oldSec  = (int) ($orig['secondary_account_id'] ?? 0);
            $oldExp  = (int) ($orig['expense_account_id'] ?? 0);
            $oldFee  = (string) $orig['fee_mode'];

            // Read & compare editable fields by ref_type
            $newCost = $oldCost;
            $newSale = $oldSale;
            $newPri  = $oldPri;
            $newSec  = $oldSec;
            $newExp  = $oldExp;
            $newFee  = $oldFee;
            $newPartyName  = $oldPartyName;
            $newPartyPhone = $oldPartyPhone;

            if ($ref === 'service' || $ref === 'service_credit') {
                $newCost = fp_r2($in['cost_amount'] ?? $oldCost);
                $newSale = fp_r2($in['sale_amount'] ?? $oldSale);
                $newPri  = !empty($in['account_id']) ? (int) $in['account_id'] : $oldPri;
                $isCred  = $ref === 'service_credit';
                $newFee  = $isCred ? 'credit' : (in_array($in['fee_mode'] ?? '', ['cash', 'balance'], true) ? (string) $in['fee_mode'] : $oldFee);

                if (fp_to_cents($newCost) !== fp_to_cents($oldCost)) { $diffs[] = "التكلفة: " . fp_fmt($oldCost) . " ← " . fp_fmt($newCost); $financial = true; }
                if (fp_to_cents($newSale) !== fp_to_cents($oldSale)) { $diffs[] = "البيع: " . fp_fmt($oldSale) . " ← " . fp_fmt($newSale); $financial = true; }
                if ($newPri !== $oldPri) { $diffs[] = "الحساب: {$accName($oldPri)} ← {$accName($newPri)}"; $financial = true; }
                if (!$isCred && $newFee !== $oldFee) {
                    $feeAr = ['cash' => 'كاش', 'balance' => 'رصيد'];
                    $diffs[] = "العمولة: " . ($feeAr[$oldFee] ?? $oldFee) . " ← " . ($feeAr[$newFee] ?? $newFee);
                    $financial = true;
                }
                if ($isCred) {
                    $newPartyName  = trim((string) ($in['customer_name'] ?? $oldPartyName));
                    $newPartyPhone = trim((string) ($in['customer_phone'] ?? $oldPartyPhone));
                    if ($newPartyName !== $oldPartyName) { $diffs[] = "العميل: {$oldPartyName} ← {$newPartyName}"; $financial = true; }
                    if ($newPartyPhone !== $oldPartyPhone) { $diffs[] = "الهاتف: " . ($oldPartyPhone ?: '—') . " ← " . ($newPartyPhone ?: '—'); $financial = true; }
                }
            } elseif ($ref === 'topup') {
                $newCost = fp_r2($in['amount'] ?? $oldCost);
                $newPri  = !empty($in['account_id']) ? (int) $in['account_id'] : $oldPri;
                $newSec  = !empty($in['secondary_account_id']) ? (int) $in['secondary_account_id'] : $oldSec;
                if (fp_to_cents($newCost) !== fp_to_cents($oldCost)) { $diffs[] = "المبلغ: " . fp_fmt($oldCost) . " ← " . fp_fmt($newCost); $financial = true; }
                if ($newPri !== $oldPri) { $diffs[] = "المشحون: {$accName($oldPri)} ← {$accName($newPri)}"; $financial = true; }
                if ($newSec !== $oldSec) { $diffs[] = "المصدر: {$accName($oldSec)} ← {$accName($newSec)}"; $financial = true; }
            } elseif (in_array($ref, ['rep_credit', 'rep_use_advance', 'rep_advance', 'rep_pay'], true)) {
                $newCost = fp_r2($in['amount'] ?? $oldCost);
                $newPri  = !empty($in['account_id']) ? (int) $in['account_id'] : $oldPri;
                $newPartyName  = trim((string) ($in['rep_name'] ?? $in['customer_name'] ?? $oldPartyName));
                $newPartyPhone = trim((string) ($in['rep_phone'] ?? $in['customer_phone'] ?? $oldPartyPhone));
                if (fp_to_cents($newCost) !== fp_to_cents($oldCost)) { $diffs[] = "المبلغ: " . fp_fmt($oldCost) . " ← " . fp_fmt($newCost); $financial = true; }
                if ($newPri !== $oldPri) { $diffs[] = "الحساب: {$accName($oldPri)} ← {$accName($newPri)}"; $financial = true; }
                if ($newPartyName !== $oldPartyName && $newPartyName !== '') { $diffs[] = "المندوب: {$oldPartyName} ← {$newPartyName}"; $financial = true; }
            } elseif ($ref === 'expense') {
                $newCost = fp_r2($in['amount'] ?? $oldCost);
                $newExp  = !empty($in['expense_account_id']) ? (int) $in['expense_account_id'] : $oldExp;
                if (fp_to_cents($newCost) !== fp_to_cents($oldCost)) { $diffs[] = "المبلغ: " . fp_fmt($oldCost) . " ← " . fp_fmt($newCost); $financial = true; }
                if ($newExp !== $oldExp) { $diffs[] = "البند: {$accName($oldExp)} ← {$accName($newExp)}"; $financial = true; }
            } elseif ($ref === 'capital_deposit' || $ref === 'owner_withdraw') {
                $newCost = fp_r2($in['amount'] ?? $oldCost);
                if (fp_to_cents($newCost) !== fp_to_cents($oldCost)) { $diffs[] = "المبلغ: " . fp_fmt($oldCost) . " ← " . fp_fmt($newCost); $financial = true; }
            } elseif ($ref === 'direct_transfer' || $ref === 'eod_settle') {
                $newCost = fp_r2($in['amount'] ?? $oldCost);
                $newPri  = !empty($in['account_id']) ? (int) $in['account_id'] : $oldPri;
                $newSec  = !empty($in['secondary_account_id']) ? (int) $in['secondary_account_id'] : $oldSec;
                if (fp_to_cents($newCost) !== fp_to_cents($oldCost)) { $diffs[] = "المبلغ: " . fp_fmt($oldCost) . " ← " . fp_fmt($newCost); $financial = true; }
                if ($newPri !== $oldPri) { $diffs[] = "من: {$accName($oldPri)} ← {$accName($newPri)}"; $financial = true; }
                if ($newSec !== $oldSec) { $diffs[] = "إلى: {$accName($oldSec)} ← {$accName($newSec)}"; $financial = true; }
            } elseif ($ref === 'manual_recv' || $ref === 'manual_pay') {
                $newCost       = fp_r2($in['amount'] ?? $oldCost);
                $newPartyName  = trim((string) ($in['customer_name'] ?? $oldPartyName));
                $newPartyPhone = trim((string) ($in['customer_phone'] ?? $oldPartyPhone));
                if ($newNotes === '') {
                    throw new RuntimeException('بيان البند مطلوب.');
                }
                if (fp_to_cents($newCost) !== fp_to_cents($oldCost)) { $diffs[] = "المبلغ: " . fp_fmt($oldCost) . " ← " . fp_fmt($newCost); $financial = true; }
                if ($newPartyName !== $oldPartyName) { $diffs[] = "الطرف: {$oldPartyName} ← {$newPartyName}"; $financial = true; }
                if ($newPartyPhone !== $oldPartyPhone) { $diffs[] = "الهاتف: " . ($oldPartyPhone ?: '—') . " ← " . ($newPartyPhone ?: '—'); $financial = true; }
            }

            if ($newNotes !== $oldNotes) {
                $diffs[] = 'تعديل الملاحظة';
            }
            if (empty($diffs)) {
                throw new RuntimeException('لم يتم إجراء أي تغيير على العملية.');
            }

            $now = date('Y-m-d H:i:s');
            $who = self::userLabel($pdo, $user);
            $summary = implode(' | ', $diffs) . ($reason !== '' ? " | السبب: {$reason}" : '');
            $combinedLog = self::appendAudit($orig['edit_log'] ?? null, $now, $who, $summary);

            // Fast path: notes-only edit (no reversal clutter needed)
            if (!$financial) {
                $pdo->prepare('UPDATE fp_journal_entries SET notes = ?, edited_by = ?, edited_at = ?, edit_log = ? WHERE id = ?')
                    ->execute([$newNotes !== '' ? $newNotes : null, $user['id'], $now, $combinedLog, $entryId]);
                if ($ref === 'manual_recv' || $ref === 'manual_pay') {
                    $pdo->prepare("UPDATE fp_debts SET description = ? WHERE entry_id = ? AND status <> 'voided'")
                        ->execute([mb_substr($newNotes, 0, 255), $entryId]);
                }
                return ['mode' => 'notes', 'entry_id' => $entryId, 'entry_no' => $orig['entry_no'], 'summary' => $summary];
            }

            // Financial edit: atomically void original (defer negative check until repost completes)
            self::voidEntry($pdo, $entryId, $user, "استُبدل بتعديل: {$summary}", true);

            // Preserve original creator, date, and time; stamp editor separately & forward request_key idempotency
            $creator = ['id' => !empty($orig['created_by']) ? (int) $orig['created_by'] : (int) $user['id']];
            $dt = [
                'entry_date'   => $orig['entry_date'],
                'entry_time'   => $orig['entry_time'],
                'notes'        => $newNotes,
                'request_key'  => !empty($in['request_key']) ? (string) $in['request_key'] : null,
                'force_repeat' => true,
            ];

            if ($ref === 'service' || $ref === 'service_credit') {
                $newAcc = self::opAccount($pdo, $newPri, false);
                $posted = self::recordService($pdo, $dt + [
                    'ui_cat'         => $newAcc['ui_group'],
                    'account_id'     => $newPri,
                    'service_id'     => (int) $orig['service_id'],
                    'cost_amount'    => $newCost,
                    'sale_amount'    => $newSale,
                    'fee_mode'       => $newFee,
                    'is_credit'      => ($ref === 'service_credit'),
                    'customer_name'  => $newPartyName,
                    'customer_phone' => $newPartyPhone,
                ], $creator);
            } elseif ($ref === 'topup') {
                $posted = self::recordTopup($pdo, $dt + [
                    'source'            => (string) $newSec,
                    'target_account_id' => $newPri,
                    'amount'            => $newCost,
                ], $creator);
            } elseif (in_array($ref, ['rep_credit', 'rep_use_advance'], true)) {
                $posted = self::recordRepMovement($pdo, $dt + [
                    'op'                => $ref,
                    'target_account_id' => $newPri,
                    'amount'            => $newCost,
                    'rep_name'          => $newPartyName,
                    'rep_phone'         => $newPartyPhone,
                ], $creator);
            } elseif (in_array($ref, ['rep_advance', 'rep_pay'], true)) {
                $posted = self::recordRepMovement($pdo, $dt + [
                    'op'                => $ref,
                    'source_account_id' => $newPri,
                    'amount'            => $newCost,
                    'rep_name'          => $newPartyName,
                    'rep_phone'         => $newPartyPhone,
                ], $creator);
            } elseif ($ref === 'expense') {
                $posted = self::recordCashMovement($pdo, $dt + [
                    'op'                 => 'expense',
                    'expense_account_id' => $newExp,
                    'amount'             => $newCost,
                ], $creator);
            } elseif ($ref === 'capital_deposit' || $ref === 'owner_withdraw') {
                $posted = self::recordCashMovement($pdo, $dt + [
                    'op'     => $ref === 'capital_deposit' ? 'deposit' : 'withdraw',
                    'amount' => $newCost,
                ], $creator);
            } elseif ($ref === 'direct_transfer' || $ref === 'eod_settle') {
                $posted = self::recordTransfer($pdo, $dt + [
                    'kind'            => $ref,
                    'from_account_id' => $newPri,
                    'to_account_id'   => $newSec,
                    'amount'          => $newCost,
                ], $creator);
            } elseif ($ref === 'manual_recv' || $ref === 'manual_pay') {
                $posted = self::createManualDebt($pdo, $dt + [
                    'kind'        => $ref === 'manual_recv' ? 'receivable' : 'payable',
                    'party_name'  => $newPartyName,
                    'party_phone' => $newPartyPhone,
                    'description' => $newNotes,
                    'amount'      => $newCost,
                    'effect_mode' => !empty($orig['primary_account_id']) ? 'cash' : 'book',
                ], $creator);
            } else {
                throw new RuntimeException('نوع العملية لا يدعم التعديل المالي.');
            }

            // Final strict NO-NEGATIVE guard across all protected accounts before commit
            $neg = $pdo->query('SELECT short_name, balance FROM fp_accounts WHERE is_group = 0 AND allow_negative = 0 AND balance < 0 LIMIT 1')->fetch();
            if ($neg) {
                throw new RuntimeException("ممنوع السالب: التعديل سيؤدي لرصيد سالب في «{$neg['short_name']}» (" . fp_fmt($neg['balance']) . ' ج).');
            }

            // Stamp editor metadata & link back to replaced entry
            $pdo->prepare('UPDATE fp_journal_entries SET replaces_entry_id = ?, edited_by = ?, edited_at = ?, edit_log = ? WHERE id = ?')
                ->execute([$entryId, $user['id'], $now, $combinedLog, $posted['entry_id']]);

            return [
                'mode'              => 'reposted',
                'entry_id'          => $posted['entry_id'],
                'entry_no'          => $posted['entry_no'],
                'replaced_entry_no' => $orig['entry_no'],
                'summary'           => $summary,
            ];
        });
    }

    /**
     * Adjust an operational asset account to a target non-negative balance via a balanced Capital entry.
     */
    public static function adjustAccountBalance(PDO $pdo, int $accountId, float $targetBalance, string $note, array $user): ?array
    {
        return self::tx($pdo, function () use ($pdo, $accountId, $targetBalance, $note, $user): ?array {
            $targetC = fp_to_cents($targetBalance);
            if ($targetC < 0) {
                throw new RuntimeException('ممنوع السالب: الرصيد يجب أن يكون صفر أو أكبر.');
            }
            $acc = self::opAccount($pdo, $accountId);

            $curC = fp_to_cents($acc['balance']);
            $diffC = $targetC - $curC;
            if ($diffC === 0) {
                return null;
            }
            $capAcc = self::accountBySlug($pdo, 'capital');
            $amt = fp_from_cents(abs($diffC));

            $lines = $diffC > 0
                ? [
                    ['account_id' => $acc['id'],    'debit' => $amt, 'credit' => 0, 'note' => 'ضبط / رصيد افتتاحي'],
                    ['account_id' => $capAcc['id'], 'debit' => 0, 'credit' => $amt, 'note' => "مقابل ضبط {$acc['short_name']}"],
                ]
                : [
                    ['account_id' => $capAcc['id'], 'debit' => $amt, 'credit' => 0, 'note' => "تسوية تخفيض {$acc['short_name']}"],
                    ['account_id' => $acc['id'],    'debit' => 0, 'credit' => $amt, 'note' => 'ضبط / تخفيض رصيد'],
                ];

            $posted = self::postEntry($pdo, [
                'entry_date'         => fp_today(),
                'entry_time'         => fp_now_time(),
                'ref_type'           => 'balance_adjust',
                'ui_cat'             => $acc['ui_group'],
                'primary_account_id' => $acc['id'],
                'cost_amount'        => $amt,
                'sale_amount'        => $amt,
                'description'        => "ضبط رصيد {$acc['short_name']} إلى " . fp_fmt($targetBalance) . ' ج',
                'notes'              => $note !== '' ? $note : 'تعديل رصيد افتتاحي / جرد فعلي مقابل رأس المال',
                'is_opening'         => 1,
                'created_by'         => $user['id'],
            ], $lines);

            // If no non-opening operational entries exist yet, update opening_balance too
            $opCount = (int) $pdo->query("SELECT COUNT(*) FROM fp_journal_entries WHERE is_opening = 0")->fetchColumn();
            if ($opCount === 0) {
                $pdo->prepare('UPDATE fp_accounts SET opening_balance = ? WHERE id = ?')->execute([fp_from_cents($targetC), $acc['id']]);
            }

            return $posted;
        });
    }

    /**
     * Post a manual owner adjusting entry (قيد تسوية) inside an open accounting period.
     */
    public static function postAdjustingEntry(PDO $pdo, array $in, array $user): array
    {
        return self::tx($pdo, function () use ($pdo, $in, $user): array {
            $debitAccId  = (int) ($in['debit_account_id'] ?? 0);
            $creditAccId = (int) ($in['credit_account_id'] ?? 0);
            $amount      = fp_r2($in['amount'] ?? 0);
            $entryDate   = trim((string) ($in['entry_date'] ?? '')) ?: fp_today();
            $desc        = trim((string) ($in['description'] ?? ''));
            $notes       = trim((string) ($in['notes'] ?? ''));

            if ($debitAccId <= 0 || $creditAccId <= 0 || $debitAccId === $creditAccId) {
                throw new RuntimeException('اختر حسابين مختلفين للمدين والدائن.');
            }
            if ($amount <= 0) {
                throw new RuntimeException('المبلغ يجب أن يكون أكبر من صفر.');
            }
            if ($desc === '') {
                throw new RuntimeException('بيان قيد التسوية مطلوب.');
            }

            $drAcc = self::accountById($pdo, $debitAccId);
            $crAcc = self::accountById($pdo, $creditAccId);

            return self::postEntry($pdo, self::reqMeta($in) + [
                'entry_date'           => $entryDate,
                'entry_time'           => fp_now_time(),
                'ref_type'             => 'adjusting_entry',
                'ui_cat'               => 'cash',
                'primary_account_id'   => $drAcc['id'],
                'secondary_account_id' => $crAcc['id'],
                'cost_amount'          => $amount,
                'sale_amount'          => $amount,
                'description'          => 'قيد تسوية: ' . $desc,
                'notes'                => $notes !== '' ? $notes : "مدين: {$drAcc['short_name']} | دائن: {$crAcc['short_name']}",
                'created_by'           => $user['id'],
            ], [
                ['account_id' => $drAcc['id'], 'debit' => $amount, 'credit' => 0, 'note' => $desc],
                ['account_id' => $crAcc['id'], 'debit' => 0, 'credit' => $amount, 'note' => $desc],
            ]);
        });
    }

    /**
     * Full mathematical integrity check across the entire MySQL ledger.
     */
    public static function verifyIntegrity(PDO $pdo): array
    {
        $totals = $pdo->query('SELECT COALESCE(SUM(debit),0) AS td, COALESCE(SUM(credit),0) AS tc FROM fp_journal_lines')->fetch();
        $td = fp_to_cents($totals['td']);
        $tc = fp_to_cents($totals['tc']);

        // Compare cached balance vs actual journal lines for every leaf account
        $rows = $pdo->query("
            SELECT a.id, a.code, a.short_name, a.type, a.normal_side, a.allow_negative, a.balance, a.ui_group,
                   COALESCE(SUM(l.debit),0) AS sum_d, COALESCE(SUM(l.credit),0) AS sum_c
            FROM fp_accounts a
            LEFT JOIN fp_journal_lines l ON l.account_id = a.id
            WHERE a.is_group = 0
            GROUP BY a.id
        ")->fetchAll();

        $mismatches = [];
        $negatives = [];
        $digitalC = 0; $cashC = 0; $recvC = 0; $fixedNetC = 0; $payC = 0;
        $equityNetC = 0; $revC = 0; $expC = 0;

        foreach ($rows as $r) {
            $calcC = $r['normal_side'] === 'debit'
                ? (fp_to_cents($r['sum_d']) - fp_to_cents($r['sum_c']))
                : (fp_to_cents($r['sum_c']) - fp_to_cents($r['sum_d']));
            $cachedC = fp_to_cents($r['balance']);
            if ($calcC !== $cachedC) {
                $mismatches[] = $r['code'] . ':' . ($cachedC - $calcC);
            }
            if ((int) $r['allow_negative'] === 0 && $cachedC < 0) {
                $negatives[] = $r['code'] . ':' . fp_from_cents($cachedC);
            }
            if ($r['ui_group'] === 'cash') {
                $cashC += $cachedC;
            } elseif ($r['ui_group'] === 'fixed') {
                $fixedNetC += ($r['normal_side'] === 'debit' ? $cachedC : -$cachedC);
            } elseif ($r['type'] === 'asset' && !in_array($r['ui_group'], ['recv', 'group'], true)) {
                $digitalC += $cachedC;
            } elseif ($r['ui_group'] === 'recv') {
                $recvC += $cachedC;
            } elseif ($r['ui_group'] === 'pay') {
                $payC += $cachedC;
            } elseif ($r['type'] === 'equity') {
                $equityNetC += ($r['normal_side'] === 'credit' ? $cachedC : -$cachedC);
            } elseif ($r['type'] === 'revenue') {
                $revC += $cachedC;
            } elseif ($r['type'] === 'expense') {
                $expC += $cachedC;
            }
        }

        $capitalByAssetsC = $digitalC + $cashC + $recvC + $fixedNetC - $payC;
        $capitalByEquityC = $equityNetC + ($revC - $expC);

        return [
            'trial_balanced'     => ($td === $tc),
            'total_debit'        => fp_from_cents($td),
            'total_credit'       => fp_from_cents($tc),
            'cache_mismatches'   => $mismatches,
            'negative_accounts'  => $negatives,
            'capital_by_formula' => fp_from_cents($capitalByAssetsC),
            'capital_by_equity'  => fp_from_cents($capitalByEquityC),
            'equation_balanced'  => ($capitalByAssetsC === $capitalByEquityC),
            'digital_balances'   => fp_from_cents($digitalC),
            'cash_liquidity'     => fp_from_cents($cashC),
            'receivables'        => fp_from_cents($recvC),
            'fixed_assets_net'   => fp_from_cents($fixedNetC),
            'payables'           => fp_from_cents($payC),
            'total_revenue'      => fp_from_cents($revC),
            'total_expense'      => fp_from_cents($expC),
            'net_profit'         => fp_from_cents($revC - $expC),
        ];
    }
}
