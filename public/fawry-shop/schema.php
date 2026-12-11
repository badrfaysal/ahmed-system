<?php
declare(strict_types=1);

if (!defined('FP_APP')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Idempotent installer for all fp_* tables on the shared MySQL database.
 */
function fp_ensure_installed(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }

    // Fast path if already installed
    $prevVer = false;
    try {
        $exists = $pdo->query("SHOW TABLES LIKE 'fp_settings'")->fetchColumn();
        if ($exists) {
            $prevVer = $pdo->query("SELECT s_value FROM fp_settings WHERE s_key = 'schema_version' LIMIT 1")->fetchColumn();
            if ($prevVer === '1.4') {
                $checked = true;
                return;
            }
        }
    } catch (Throwable $e) {
        // continue to install
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_settings (
            s_key VARCHAR(80) NOT NULL PRIMARY KEY,
            s_value TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(60) NOT NULL UNIQUE,
            display_name VARCHAR(120) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('owner','staff') NOT NULL DEFAULT 'staff',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_accounts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(20) NOT NULL UNIQUE,
            slug VARCHAR(60) NULL UNIQUE,
            name VARCHAR(140) NOT NULL,
            short_name VARCHAR(90) NOT NULL,
            phone_or_meta VARCHAR(160) NULL,
            parent_id INT UNSIGNED NULL,
            ui_group VARCHAR(30) NOT NULL DEFAULT 'group',
            type ENUM('asset','liability','equity','revenue','expense') NOT NULL,
            normal_side ENUM('debit','credit') NOT NULL,
            is_group TINYINT(1) NOT NULL DEFAULT 0,
            allow_negative TINYINT(1) NOT NULL DEFAULT 0,
            is_system TINYINT(1) NOT NULL DEFAULT 0,
            opening_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 100,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_fp_acc_parent (parent_id),
            KEY idx_fp_acc_type (type),
            KEY idx_fp_acc_uigroup (ui_group)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_parties (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(140) NOT NULL,
            phone VARCHAR(40) NULL,
            kind ENUM('customer','rep','vendor') NOT NULL DEFAULT 'customer',
            notes VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_fp_party_kind (kind),
            KEY idx_fp_party_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_service_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            color VARCHAR(20) NOT NULL DEFAULT 'blue',
            revenue_account_id INT UNSIGNED NOT NULL,
            sort_order INT NOT NULL DEFAULT 100,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_fp_sg_rev FOREIGN KEY (revenue_account_id) REFERENCES fp_accounts(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_tools (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(30) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            hint VARCHAR(120) NULL,
            color VARCHAR(20) NOT NULL DEFAULT 'blue',
            icon VARCHAR(20) NOT NULL DEFAULT 'pos',
            parent_account_id INT UNSIGNED NOT NULL,
            allow_topup TINYINT(1) NOT NULL DEFAULT 1,
            is_system TINYINT(1) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 50,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_fp_tool_parent FOREIGN KEY (parent_account_id) REFERENCES fp_accounts(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_services (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NULL UNIQUE,
            group_id INT UNSIGNED NOT NULL,
            name VARCHAR(140) NOT NULL,
            scopes_json VARCHAR(500) NOT NULL,
            flow ENUM('out','in','pos_sale') NOT NULL DEFAULT 'out',
            default_fee_mode ENUM('cash','balance') NOT NULL DEFAULT 'cash',
            allow_credit TINYINT(1) NOT NULL DEFAULT 1,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 100,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_fp_srv_grp FOREIGN KEY (group_id) REFERENCES fp_service_groups(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_journal_entries (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            entry_no VARCHAR(30) NOT NULL UNIQUE,
            entry_date DATE NOT NULL,
            entry_time TIME NOT NULL,
            ref_type VARCHAR(40) NOT NULL,
            ui_cat VARCHAR(30) NOT NULL DEFAULT 'cash',
            primary_account_id INT UNSIGNED NULL,
            secondary_account_id INT UNSIGNED NULL,
            service_id INT UNSIGNED NULL,
            group_id INT UNSIGNED NULL,
            party_id INT UNSIGNED NULL,
            expense_account_id INT UNSIGNED NULL,
            cost_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            sale_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            profit_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            profit_cash DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            profit_bal DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            profit_credit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            expense_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            fee_mode ENUM('cash','balance','credit','none') NOT NULL DEFAULT 'none',
            is_credit TINYINT(1) NOT NULL DEFAULT 0,
            description VARCHAR(255) NOT NULL,
            notes VARCHAR(500) NULL,
            status ENUM('posted','voided') NOT NULL DEFAULT 'posted',
            reversed_entry_id BIGINT UNSIGNED NULL,
            replaces_entry_id BIGINT UNSIGNED NULL,
            request_key VARCHAR(64) NULL UNIQUE,
            is_opening TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            edited_by INT UNSIGNED NULL,
            edited_at DATETIME NULL,
            edit_log TEXT NULL,
            KEY idx_fp_je_date (entry_date),
            KEY idx_fp_je_status (status),
            KEY idx_fp_je_cat (ui_cat),
            KEY idx_fp_je_ref (ref_type),
            KEY idx_fp_je_grp (group_id),
            KEY idx_fp_je_party (party_id),
            KEY idx_fp_je_edited (edited_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_journal_lines (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            entry_id BIGINT UNSIGNED NOT NULL,
            account_id INT UNSIGNED NOT NULL,
            party_id INT UNSIGNED NULL,
            debit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            credit DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            line_note VARCHAR(255) NULL,
            CONSTRAINT fk_fp_jl_entry FOREIGN KEY (entry_id) REFERENCES fp_journal_entries(id) ON DELETE CASCADE,
            CONSTRAINT fk_fp_jl_acc FOREIGN KEY (account_id) REFERENCES fp_accounts(id),
            KEY idx_fp_jl_acc (account_id),
            KEY idx_fp_jl_party (party_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_debts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            kind ENUM('receivable','payable') NOT NULL,
            party_id INT UNSIGNED NULL,
            party_name VARCHAR(140) NOT NULL,
            party_phone VARCHAR(40) NULL,
            description VARCHAR(255) NOT NULL,
            service_name VARCHAR(140) NULL,
            entry_id BIGINT UNSIGNED NULL,
            debt_date DATE NOT NULL,
            debt_time TIME NOT NULL,
            total_amount DECIMAL(14,2) NOT NULL,
            paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            status ENUM('open','settled','voided') NOT NULL DEFAULT 'open',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_fp_debt_kind_st (kind, status),
            KEY idx_fp_debt_entry (entry_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_debt_payments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            debt_id BIGINT UNSIGNED NOT NULL,
            entry_id BIGINT UNSIGNED NOT NULL,
            account_id INT UNSIGNED NOT NULL,
            amount DECIMAL(14,2) NOT NULL,
            paid_date DATE NOT NULL,
            paid_time TIME NOT NULL,
            status ENUM('active','voided') NOT NULL DEFAULT 'active',
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_fp_dp_debt FOREIGN KEY (debt_id) REFERENCES fp_debts(id) ON DELETE CASCADE,
            CONSTRAINT fk_fp_dp_entry FOREIGN KEY (entry_id) REFERENCES fp_journal_entries(id),
            CONSTRAINT fk_fp_dp_acc FOREIGN KEY (account_id) REFERENCES fp_accounts(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Auto-migrate existing tables safely (adds edit audit + request_key idempotency columns if missing)
    $jeCols = $pdo->query('SHOW COLUMNS FROM fp_journal_entries')->fetchAll(PDO::FETCH_COLUMN);
    $migrations = [
        'replaces_entry_id' => 'ALTER TABLE fp_journal_entries ADD COLUMN replaces_entry_id BIGINT UNSIGNED NULL AFTER reversed_entry_id',
        'request_key'       => 'ALTER TABLE fp_journal_entries ADD COLUMN request_key VARCHAR(64) NULL UNIQUE AFTER replaces_entry_id',
        'edited_by'         => 'ALTER TABLE fp_journal_entries ADD COLUMN edited_by INT UNSIGNED NULL AFTER created_at',
        'edited_at'         => 'ALTER TABLE fp_journal_entries ADD COLUMN edited_at DATETIME NULL AFTER edited_by, ADD KEY idx_fp_je_edited (edited_at)',
        'edit_log'          => 'ALTER TABLE fp_journal_entries ADD COLUMN edit_log TEXT NULL AFTER edited_at',
    ];
    foreach ($migrations as $col => $sql) {
        if (!in_array($col, $jeCols, true)) {
            $pdo->exec($sql);
        }
    }
    if ($prevVer !== false && version_compare((string) $prevVer, '1.3', '<')) {
        $pdo->exec('ALTER TABLE fp_services MODIFY COLUMN scopes_json VARCHAR(500) NOT NULL');
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_accounting_periods (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ym CHAR(7) NOT NULL UNIQUE,
            status ENUM('open','closed') NOT NULL DEFAULT 'open',
            closed_at DATETIME NULL,
            closed_by INT UNSIGNED NULL,
            reopened_at DATETIME NULL,
            reopened_by INT UNSIGNED NULL,
            notes VARCHAR(255) NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_fp_ap_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_period_audit (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ym CHAR(7) NOT NULL,
            action ENUM('close','reopen') NOT NULL,
            reason VARCHAR(300) NULL,
            user_id INT UNSIGNED NULL,
            user_name VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_fp_pa_ym (ym),
            KEY idx_fp_pa_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fp_budgets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            year SMALLINT UNSIGNED NOT NULL,
            month TINYINT UNSIGNED NOT NULL,
            account_id INT UNSIGNED NOT NULL,
            planned_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            updated_by INT UNSIGNED NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_fp_bgt (year, month, account_id),
            CONSTRAINT fk_fp_bgt_acc FOREIGN KEY (account_id) REFERENCES fp_accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Seed defaults on very first run
    fp_seed_users($pdo);
    fp_seed_base_structure($pdo);
    fp_seed_default_tools($pdo);
    fp_ensure_3level_tree($pdo);

    if (fp_get_setting($pdo, 'shop_name', '') === '') {
        fp_set_setting($pdo, 'shop_name', 'دفتر المحل');
    }
    if (fp_get_setting($pdo, 'shop_subtitle', '') === '') {
        fp_set_setting($pdo, 'shop_subtitle', 'خدمات الدفع الإلكتروني والمحافظ');
    }
    if (fp_get_setting($pdo, 'staff_can_edit_today', '') === '') {
        fp_set_setting($pdo, 'staff_can_edit_today', '1');
    }
    fp_set_setting($pdo, 'schema_version', '1.4');

    $checked = true;
}

function fp_seed_default_tools(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT COUNT(*) FROM fp_tools')->fetchColumn() > 0) {
        return;
    }
    $findId = function (string $slug) use ($pdo): int {
        $st = $pdo->prepare('SELECT id FROM fp_accounts WHERE slug = ? LIMIT 1');
        $st->execute([$slug]);
        return (int) $st->fetchColumn();
    };
    $ins = $pdo->prepare('INSERT INTO fp_tools (slug, name, hint, color, icon, parent_account_id, allow_topup, is_system, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 1, ?)');
    foreach ([
        ['comp',  'مكنة الشركة',  'حسابات فرعية',         'blue',  'pos',   $findId('grp_comp'),  1, 10],
        ['shop',  'مكنة المحل',   'حسابات فرعية',         'teal',  'store', $findId('grp_shop'),  1, 20],
        ['vf',    'فودافون كاش',  'محافظ نشطة',           'vf',    'phone', $findId('grp_vf'),    0, 30],
        ['insta', 'إنستاباي',     'تحويل لحظي وحساب تجميع', 'insta', 'bolt',  $findId('grp_insta'), 0, 40],
    ] as [$slug, $name, $hint, $color, $icon, $pid, $topup, $sort]) {
        if ($pid > 0) {
            $ins->execute([$slug, $name, $hint, $color, $icon, $pid, $topup, $sort]);
        }
    }
}

function fp_seed_users(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM fp_users')->fetchColumn();
    if ($count > 0) {
        return;
    }
    $stmt = $pdo->prepare('INSERT INTO fp_users (username, display_name, password_hash, role, is_active) VALUES (?, ?, ?, ?, 1)');
    $stmt->execute(['admin', 'المالك (المدير)', password_hash('1234', PASSWORD_BCRYPT), 'owner']);
    $stmt->execute(['staff', 'موظفة المحل', password_hash('1111', PASSWORD_BCRYPT), 'staff']);
}

function fp_seed_base_structure(PDO $pdo): void
{
    $accCount = (int) $pdo->query('SELECT COUNT(*) FROM fp_accounts')->fetchColumn();
    if ($accCount === 0) {
        $ins = $pdo->prepare("
            INSERT INTO fp_accounts
                (code, slug, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, opening_balance, balance, is_active, sort_order)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0.00, 0.00, 1, ?)
        ");
        $ids = [];
        $add = function (
            string $code, ?string $slug, string $name, string $short, ?string $meta,
            ?string $parentCode, string $uiGroup, string $type, string $side,
            int $isGroup, int $allowNeg, int $isSys, int $sort
        ) use ($pdo, $ins, &$ids): int {
            $pid = $parentCode !== null ? ($ids[$parentCode] ?? null) : null;
            $ins->execute([$code, $slug, $name, $short, $meta, $pid, $uiGroup, $type, $side, $isGroup, $allowNeg, $isSys, $sort]);
            $id = (int) $pdo->lastInsertId();
            $ids[$code] = $id;
            return $id;
        };

        // 1xxx — الأصول
        $add('1000', 'grp_assets',   'الأصول',                        'الأصول',          null, null,   'group', 'asset', 'debit', 1, 0, 1, 10);
        $add('1100', 'grp_cash',     'النقدية بالخزينة',              'النقدية',         null, '1000', 'group', 'asset', 'debit', 1, 0, 1, 11);
        $add('1101', 'cash',         'درج المحل (كاش)',               'الدرج (كاش)',     'السيولة النقدية الفعلية بالدرج', '1100', 'cash', 'asset', 'debit', 0, 0, 1, 12);

        $add('1200', 'grp_digital',  'أرصدة المكن والمحافظ',          'المكن والمحافظ',  null, '1000', 'group', 'asset', 'debit', 1, 0, 1, 20);
        $add('1210', 'grp_comp',     'مكنة الشركة',                   'مكنة الشركة',     null, '1200', 'group', 'asset', 'debit', 1, 0, 1, 21);
        $add('1211', 'comp_1',       'الرئيسي',                       'الشركة · الرئيسي', null, '1210', 'comp',  'asset', 'debit', 0, 0, 0, 22);
        $add('1212', 'comp_2',       'إيرتايم',                       'الشركة · إيرتايم', null, '1210', 'comp',  'asset', 'debit', 0, 0, 0, 23);
        $add('1213', 'comp_3',       'كاش أوت',                       'الشركة · كاش أوت', null, '1210', 'comp',  'asset', 'debit', 0, 0, 0, 24);

        $add('1220', 'grp_shop',     'مكنة المحل',                    'مكنة المحل',      null, '1200', 'group', 'asset', 'debit', 1, 0, 1, 30);
        $add('1221', 'shop_1',       'الرئيسي',                       'المحل · الرئيسي',  null, '1220', 'shop',  'asset', 'debit', 0, 0, 0, 31);
        $add('1222', 'shop_2',       'إيرتايم',                       'المحل · إيرتايم',  null, '1220', 'shop',  'asset', 'debit', 0, 0, 0, 32);
        $add('1223', 'shop_3',       'كاش أوت',                       'المحل · كاش أوت',  null, '1220', 'shop',  'asset', 'debit', 0, 0, 0, 33);

        $add('1230', 'grp_vf',       'محافظ فودافون كاش',             'فودافون كاش',     null, '1200', 'group', 'asset', 'debit', 1, 0, 1, 40);
        $add('1231', 'vf_1',         'محفظة 1 (أساسي)',               'VF 5678',         '01012345678', '1230', 'vf', 'asset', 'debit', 0, 0, 0, 41);
        $add('1232', 'vf_2',         'محفظة 2',                       'VF 5432',         '01098765432', '1230', 'vf', 'asset', 'debit', 0, 0, 0, 42);
        $add('1233', 'vf_3',         'محفظة 3',                       'VF 7788',         '01055667788', '1230', 'vf', 'asset', 'debit', 0, 0, 0, 43);

        $add('1240', 'grp_insta',    'إنستاباي',                      'إنستاباي',         null, '1200', 'group', 'asset', 'debit', 1, 0, 1, 50);
        $add('1241', 'insta_1',      'إنستاباي المحل',                'إنستاباي',         '01022334455 · shop@instapay', '1240', 'insta', 'asset', 'debit', 0, 0, 0, 51);

        $add('1300', 'grp_recv',     'المستحقات (لينا برّه)',         'المستحقات',       null, '1000', 'group', 'asset', 'debit', 1, 0, 1, 60);
        $add('1301', 'cust_recv',    'عملاء البيع الآجل',             'عملاء آجل',       null, '1300', 'recv',  'asset', 'debit', 0, 0, 1, 61);
        $add('1302', 'rep_advance',  'مقدمات عند مندوب الشحن',        'مقدم المندوب',    'لينا عند المندوب (موجب دائماً)', '1300', 'recv', 'asset', 'debit', 0, 0, 1, 62);

        // 2xxx — الالتزامات (الديون علينا)
        $add('2000', 'grp_liab',     'الالتزامات والديون (علينا)',    'الديون',          null, null,   'group', 'liability', 'credit', 1, 0, 1, 70);
        $add('2101', 'rep_debt',     'آجل مندوب الشحن (فوري)',        'آجل المندوب',     'علينا للمندوب (موجب دائماً)', '2000', 'pay', 'liability', 'credit', 0, 0, 1, 71);
        $add('2102', 'other_pay',    'موردين وديون أخرى علينا',       'ديون أخرى',       null, '2000', 'pay', 'liability', 'credit', 0, 0, 1, 72);

        // 3xxx — حقوق الملكية / رأس المال
        $add('3000', 'grp_eq',       'حقوق الملكية ورأس المال',       'رأس المال',       null, null,   'group', 'equity', 'credit', 1, 1, 1, 80);
        $add('3101', 'capital',      'رأس المال الافتتاحي والتمويل',  'رأس المال',       null, '3000', 'equity', 'equity', 'credit', 0, 1, 1, 81);
        $add('3102', 'drawings',     'مسحوبات شخصية للمالك',          'مسحوبات شخصية',   null, '3000', 'equity', 'equity', 'debit',  0, 0, 1, 82);

        // 4xxx — الإيرادات والعمولات
        $add('4000', 'grp_rev',      'الإيرادات والعمولات',           'الإيرادات',       null, null,   'group', 'revenue', 'credit', 1, 0, 1, 90);
        $add('4101', 'rev_bills',    'عمولات فواتير',                 'إيراد فواتير',    null, '4000', 'rev', 'revenue', 'credit', 0, 0, 0, 91);
        $add('4102', 'rev_pensions', 'عمولات صرف معاشات',             'إيراد معاشات',    null, '4000', 'rev', 'revenue', 'credit', 0, 0, 0, 92);
        $add('4103', 'rev_cards_out','عمولات سحب كروت',               'إيراد سحب كروت',  null, '4000', 'rev', 'revenue', 'credit', 0, 0, 0, 93);
        $add('4104', 'rev_airtime',  'أرباح كروت شحن ورصيد',          'إيراد كروت شحن',  null, '4000', 'rev', 'revenue', 'credit', 0, 0, 0, 94);
        $add('4105', 'rev_pos_buy',  'عمولات مشتريات بالكارت',        'إيراد كارت POS',  null, '4000', 'rev', 'revenue', 'credit', 0, 0, 0, 95);
        $add('4106', 'rev_wallets',  'عمولات محافظ وإنستاباي',        'إيراد محافظ',     null, '4000', 'rev', 'revenue', 'credit', 0, 0, 0, 96);
        $add('4199', 'pos_clearing', 'مبيعات بضاعة بالكارت (تسوية)',  'مبيعات بالكارت',  null, '3000', 'equity', 'equity', 'credit', 0, 1, 1, 83);

        // 5xxx — المصروفات
        $add('5000', 'grp_exp',      'المصروفات التشغيلية',           'المصروفات',       null, null,   'group', 'expense', 'debit', 1, 0, 1, 110);
        $add('5101', 'exp_rent',     'إيجار المحل',                   'إيجار',           null, '5000', 'exp', 'expense', 'debit', 0, 0, 0, 111);
        $add('5102', 'exp_utils',    'كهرباء ومياه وإنترنت',          'كهرباء ونت',      null, '5000', 'exp', 'expense', 'debit', 0, 0, 0, 112);
        $add('5103', 'exp_salaries', 'مرتبات وأجور',                  'مرتبات',          null, '5000', 'exp', 'expense', 'debit', 0, 0, 0, 113);
        $add('5104', 'exp_hosp',     'شاي وضيافة',                    'شاي وضيافة',      null, '5000', 'exp', 'expense', 'debit', 0, 0, 0, 114);
        $add('5105', 'exp_trans',    'مواصلات ونقل',                  'مواصلات',         null, '5000', 'exp', 'expense', 'debit', 0, 0, 0, 115);
        $add('5106', 'exp_maint',    'ورق رول وصيانة',                'ورق رول وصيانة',  null, '5000', 'exp', 'expense', 'debit', 0, 0, 0, 116);
        $add('5107', 'exp_misc',     'مصروفات نثرية',                 'نثريات',          null, '5000', 'exp', 'expense', 'debit', 0, 0, 0, 117);
    }

    // Seed default Rep party
    $repExists = $pdo->query("SELECT id FROM fp_parties WHERE kind = 'rep' LIMIT 1")->fetchColumn();
    if (!$repExists) {
        $pdo->prepare("INSERT INTO fp_parties (name, phone, kind, notes) VALUES ('مندوب الشحن (فوري)', '', 'rep', 'الحساب الرئيسي لمندوب تعبئة المكن')")->execute();
    }

    // Seed service groups mapped to revenue accounts
    $sgCount = (int) $pdo->query('SELECT COUNT(*) FROM fp_service_groups')->fetchColumn();
    if ($sgCount === 0) {
        $getAcc = function (string $slug) use ($pdo): int {
            $st = $pdo->prepare('SELECT id FROM fp_accounts WHERE slug = ? LIMIT 1');
            $st->execute([$slug]);
            return (int) $st->fetchColumn();
        };
        $insSg = $pdo->prepare('INSERT INTO fp_service_groups (slug, name, color, revenue_account_id, sort_order) VALUES (?, ?, ?, ?, ?)');
        $groups = [
            ['bills',     'فواتير',           'blue',  'rev_bills',     1],
            ['pensions',  'صرف معاشات',       'green', 'rev_pensions',  2],
            ['cards_out', 'سحب كروت',         'teal',  'rev_cards_out', 3],
            ['airtime',   'كروت شحن ورصيد',   'vf',    'rev_airtime',   4],
            ['pos_buy',   'مشتريات بالكارت',  'insta', 'rev_pos_buy',   5],
            ['wallets',   'محافظ وتحويلات',   'rep',   'rev_wallets',   6],
        ];
        foreach ($groups as [$sl, $nm, $col, $revSlug, $ord]) {
            $insSg->execute([$sl, $nm, $col, $getAcc($revSlug), $ord]);
        }
    }

    // Seed dynamic services
    $srvCount = (int) $pdo->query('SELECT COUNT(*) FROM fp_services')->fetchColumn();
    if ($srvCount === 0) {
        $getGrp = function (string $slug) use ($pdo): int {
            $st = $pdo->prepare('SELECT id FROM fp_service_groups WHERE slug = ? LIMIT 1');
            $st->execute([$slug]);
            return (int) $st->fetchColumn();
        };
        $insSrv = $pdo->prepare('INSERT INTO fp_services (slug, group_id, name, scopes_json, flow, default_fee_mode, allow_credit, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)');
        $services = [
            ['srv_bill_util',  'bills',     'فاتورة كهرباء / مياه / غاز', ['comp','shop'], 'out',      'cash',    1, 1],
            ['srv_bill_net',   'bills',     'فاتورة نت أرضي',             ['comp','shop'], 'out',      'cash',    1, 2],
            ['srv_bill_mob',   'bills',     'شحن فواتير موبايل',          ['comp','shop'], 'out',      'cash',    1, 3],
            ['srv_cards',      'airtime',   'بيع كروت شحن ورصيد',         ['comp','shop'], 'out',      'cash',    1, 4],
            ['srv_pension',    'pensions',  'صرف معاش',                   ['comp','shop'], 'in',       'balance', 0, 5],
            ['srv_atm',        'cards_out', 'سحب كارت (ATM / فيزا)',      ['comp','shop'], 'in',       'balance', 0, 6],
            ['srv_card_buy',   'pos_buy',   'مشتريات بالكارت',            ['comp','shop'], 'pos_sale', 'balance', 0, 7],
            ['srv_vf_send',    'wallets',   'تحويل فودافون كاش (إرسال)',  ['vf'],          'out',      'cash',    1, 8],
            ['srv_vf_recv',    'wallets',   'سحب فودافون كاش (استلام)',   ['vf'],          'in',       'balance', 0, 9],
            ['srv_insta_send', 'wallets',   'إرسال إنستاباي',             ['insta'],       'out',      'cash',    1, 10],
            ['srv_insta_recv', 'wallets',   'سحب / استلام إنستاباي',      ['insta'],       'in',       'balance', 0, 11],
        ];
        foreach ($services as [$sl, $gSlug, $nm, $scopes, $flow, $mode, $cred, $ord]) {
            $insSrv->execute([$sl, $getGrp($gSlug), $nm, json_encode($scopes), $flow, $mode, $cred, $ord]);
        }
    }
}

function fp_ensure_3level_tree(PDO $pdo): void
{
    $getBySlug = function (string $slug) use ($pdo): ?array {
        $st = $pdo->prepare('SELECT * FROM fp_accounts WHERE slug = ? LIMIT 1');
        $st->execute([$slug]);
        return $st->fetch() ?: null;
    };

    $grpExp = $getBySlug('grp_exp');
    if ($grpExp) {
        $expGroups = [
            ['5010', 'grp_exp_payroll', 'الرواتب والأجور والعمالة',        'رواتب وأجور',        111],
            ['5020', 'grp_exp_rent',    'الإيجارات والمرافق والاتصالات',   'إيجارات ومرافق',     112],
            ['5030', 'grp_exp_trans',   'النقل والمواصلات',                 'نقل ومواصلات',       113],
            ['5040', 'grp_exp_admin',   'مصاريف إدارية ومكتبية وضيافة',    'إدارية وضيافة',      114],
            ['5050', 'grp_exp_comm',    'العمولات والتسويق والمصاريف البنكية','عمولات وبنكية',    115],
            ['5060', 'grp_exp_tax',     'ضرائب ورسوم حكومية',              'ضرائب ورسوم',        116],
            ['5070', 'grp_exp_bad',     'إهلاك وديون معدومة وهالك',        'إهلاك ومعدوم',       117],
            ['5080', 'grp_exp_misc',    'تبرعات ونثريات طارئة',            'نثريات طارئة',       118],
        ];
        $insGrp = $pdo->prepare("
            INSERT INTO fp_accounts (code, slug, name, short_name, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, sort_order)
            VALUES (?, ?, ?, ?, ?, 'group', 'expense', 'debit', 1, 0, 1, ?)
        ");
        $grpIds = [];
        foreach ($expGroups as [$code, $slug, $name, $short, $sort]) {
            $ex = $getBySlug($slug);
            if ($ex) {
                $grpIds[$slug] = (int) $ex['id'];
            } else {
                $insGrp->execute([$code, $slug, $name, $short, (int) $grpExp['id'], $sort]);
                $grpIds[$slug] = (int) $pdo->lastInsertId();
            }
        }

        // Migrate default seed leaf expenses from direct grp_exp child to their fixed Level-2 parent group
        $leafMap = [
            'exp_salaries' => 'grp_exp_payroll',
            'exp_rent'     => 'grp_exp_rent',
            'exp_utils'    => 'grp_exp_rent',
            'exp_trans'    => 'grp_exp_trans',
            'exp_hosp'     => 'grp_exp_admin',
            'exp_maint'    => 'grp_exp_admin',
            'exp_misc'     => 'grp_exp_misc',
        ];
        $updParent = $pdo->prepare('UPDATE fp_accounts SET parent_id = ? WHERE slug = ? AND parent_id = ?');
        foreach ($leafMap as $lSlug => $pSlug) {
            if (!empty($grpIds[$pSlug])) {
                $updParent->execute([$grpIds[$pSlug], $lSlug, (int) $grpExp['id']]);
            }
        }
        // Any custom leaf expenses created before v1.4 directly under grp_exp move cleanly into grp_exp_misc
        if (!empty($grpIds['grp_exp_misc'])) {
            $pdo->prepare("UPDATE fp_accounts SET parent_id = ? WHERE type = 'expense' AND is_group = 0 AND parent_id = ?")
                ->execute([$grpIds['grp_exp_misc'], (int) $grpExp['id']]);
        }
    }

    // Ensure non-current fixed assets & accumulated depreciation structure exists (zero balance by default)
    $grpAssets = $getBySlug('grp_assets');
    if ($grpAssets) {
        $grpFixed = $getBySlug('grp_fixed');
        if (!$grpFixed) {
            $pdo->prepare("
                INSERT INTO fp_accounts (code, slug, name, short_name, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, sort_order)
                VALUES ('1400', 'grp_fixed', 'الأصول الثابتة (أجهزة ومعدات)', 'أصول ثابتة', ?, 'group', 'asset', 'debit', 1, 0, 1, 65)
            ")->execute([(int) $grpAssets['id']]);
            $fixedParentId = (int) $pdo->lastInsertId();
        } else {
            $fixedParentId = (int) $grpFixed['id'];
        }
        if (!$getBySlug('fixed_equip')) {
            $pdo->prepare("
                INSERT INTO fp_accounts (code, slug, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, sort_order)
                VALUES ('1401', 'fixed_equip', 'أجهزة وماكينات ومعدات المحل', 'أجهزة ومعدات', 'أصول ثابتة طويلة الأجل', ?, 'fixed', 'asset', 'debit', 0, 0, 1, 66)
            ")->execute([$fixedParentId]);
        }
        if (!$getBySlug('accum_depr')) {
            $pdo->prepare("
                INSERT INTO fp_accounts (code, slug, name, short_name, phone_or_meta, parent_id, ui_group, type, normal_side, is_group, allow_negative, is_system, sort_order)
                VALUES ('1490', 'accum_depr', 'مجمع إهلاك الأصول الثابتة', 'مجمع الإهلاك', 'يُطرح من تكلفة الأصول الثابتة', ?, 'fixed', 'asset', 'credit', 0, 1, 1, 67)
            ")->execute([$fixedParentId]);
        }
    }

    // Remove deprecated "الحساب المجمع" (pool) cleanly on existing installs
    $pdo->exec("UPDATE fp_accounts SET name = 'إنستاباي', short_name = 'إنستاباي' WHERE slug = 'grp_insta' AND name LIKE '%المجمع%'");
    $poolRows = $pdo->query("SELECT id, balance FROM fp_accounts WHERE ui_group = 'pool' OR slug = 'pool_main'")->fetchAll();
    foreach ($poolRows as $pr) {
        $pid = (int) $pr['id'];
        $hasLines = (int) $pdo->query("SELECT COUNT(*) FROM fp_journal_lines WHERE account_id = {$pid}")->fetchColumn();
        if ($hasLines === 0 && abs((float) $pr['balance']) < 0.005) {
            $pdo->exec("DELETE FROM fp_budgets WHERE account_id = {$pid}");
            $pdo->exec("DELETE FROM fp_accounts WHERE id = {$pid}");
        } else {
            $pdo->exec("UPDATE fp_accounts SET is_active = 0 WHERE id = {$pid}");
        }
    }
}

/**
 * Wipe transactions and reset balances to zero while keeping accounts, tools, services, and users intact.
 */
function fp_wipe_transactions(PDO $pdo): void
{
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $pdo->exec('TRUNCATE TABLE fp_debt_payments');
    $pdo->exec('TRUNCATE TABLE fp_debts');
    $pdo->exec('TRUNCATE TABLE fp_journal_lines');
    $pdo->exec('TRUNCATE TABLE fp_journal_entries');
    $pdo->exec('TRUNCATE TABLE fp_accounting_periods');
    $pdo->exec('TRUNCATE TABLE fp_period_audit');
    $pdo->exec("DELETE FROM fp_parties WHERE kind <> 'rep'");
    $pdo->exec('UPDATE fp_accounts SET opening_balance = 0.00, balance = 0.00');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}
