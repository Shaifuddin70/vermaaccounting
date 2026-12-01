<?php

declare(strict_types=1);

final class Database
{
    private static ?self $instance = null;
    private PDO $pdo;
    private string $driver;

    private function __construct()
    {
        $config = app_config();
        $db = $config['database'] ?? [];
        $this->driver = strtolower((string) ($db['driver'] ?? 'mysql'));

        if ($this->driver === 'sqlite') {
            $this->pdo = $this->connectSqlite($db);
        } elseif ($this->driver === 'mysql') {
            $this->pdo = $this->connectMysql($db);
        } else {
            throw new RuntimeException('Unsupported database driver: ' . $this->driver);
        }
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    private function connectMysql(array $db): PDO
    {
        $host = $db['host'] ?? '127.0.0.1';
        $port = (int) ($db['port'] ?? 3306);
        $name = $db['name'] ?? '';
        $user = $db['user'] ?? '';
        $pass = $db['password'] ?? '';
        $charset = $db['charset'] ?? 'utf8mb4';

        if ($name === '' || $user === '') {
            throw new RuntimeException('MySQL database name and user are required in config.local.php');
        }

        $dsn = $host === 'localhost'
            ? sprintf('mysql:host=%s;dbname=%s;charset=%s', $host, $name, $charset)
            : sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private function connectSqlite(array $db): PDO
    {
        $path = $db['path'] ?? (DATA_DIR . '/forms.sqlite');
        return new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    /**
     * Run migrate() only when the schema code or target database changed since the last successful run.
     * Web requests skip dozens of DDL/introspection queries this way; CLI always migrates.
     */
    public function migrateIfChanged(): void
    {
        if (PHP_SAPI === 'cli') {
            $this->migrate();
            return;
        }
        $db = app_config()['database'] ?? [];
        $files = [
            __FILE__,
            __DIR__ . '/cms/CmsSchema.php',
            __DIR__ . '/contact_form.php',
            __DIR__ . '/document_submission_form.php',
            __DIR__ . '/tax_intake_form.php',
        ];
        $parts = [$this->driver, (string) ($db['host'] ?? ''), (string) ($db['name'] ?? ''), (string) ($db['path'] ?? '')];
        foreach ($files as $file) {
            $parts[] = $file . ':' . (is_file($file) ? (string) filemtime($file) . ':' . (string) filesize($file) : '-');
        }
        $fingerprint = sha1(implode('|', $parts));
        $stamp = DATA_DIR . '/cache/schema-migrated.txt';
        if (is_file($stamp) && trim((string) @file_get_contents($stamp)) === $fingerprint) {
            return;
        }
        $this->migrate();
        if (!is_dir(dirname($stamp))) {
            @mkdir(dirname($stamp), 0755, true);
        }
        @file_put_contents($stamp, $fingerprint, LOCK_EX);
    }

    public function migrate(): void
    {
        if ($this->driver === 'mysql') {
            $this->migrateMysql();
            return;
        }
        $this->migrateSqlite();
    }

    private function migrateMysql(): void
    {
        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS forms (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                slug VARCHAR(191) NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT,
                schema_json LONGTEXT NOT NULL,
                status ENUM("draft", "published") NOT NULL DEFAULT "draft",
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uk_forms_slug (slug),
                KEY idx_forms_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS submissions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                form_id INT UNSIGNED NOT NULL,
                data_json LONGTEXT NOT NULL,
                status ENUM("pending", "complete") NOT NULL DEFAULT "pending",
                tax_year SMALLINT UNSIGNED DEFAULT NULL,
                ip VARCHAR(45) DEFAULT NULL,
                user_agent VARCHAR(500) DEFAULT NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME DEFAULT NULL,
                KEY idx_submissions_form (form_id),
                KEY idx_submissions_status (status),
                KEY idx_submissions_tax_year (tax_year),
                CONSTRAINT fk_submissions_form
                    FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS submission_files (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                submission_id INT UNSIGNED NOT NULL,
                field_id VARCHAR(64) NOT NULL,
                stored_name VARCHAR(512) NOT NULL,
                original_name VARCHAR(512) NOT NULL,
                mime VARCHAR(128) DEFAULT NULL,
                size INT UNSIGNED DEFAULT 0,
                created_at DATETIME NOT NULL,
                KEY idx_files_submission (submission_id),
                CONSTRAINT fk_files_submission
                    FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(191) NOT NULL,
                email VARCHAR(191) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM("super_admin", "admin", "reviewer", "partner") NOT NULL DEFAULT "reviewer",
                status ENUM("active", "inactive") NOT NULL DEFAULT "active",
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uk_users_email (email),
                KEY idx_users_role (role),
                KEY idx_users_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS activity_log (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NULL,
                user_name VARCHAR(191) NOT NULL DEFAULT "",
                action VARCHAR(64) NOT NULL,
                subject_type VARCHAR(64) NOT NULL DEFAULT "",
                subject_id INT UNSIGNED NULL,
                meta_json TEXT,
                ip VARCHAR(45),
                created_at DATETIME NOT NULL,
                KEY idx_log_user (user_id),
                KEY idx_log_subject (subject_type, subject_id),
                KEY idx_log_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');
        $this->ensureSubmissionStatusColumn();
        $this->ensureSubmissionTaxYearColumn();
        $this->ensureFormsSiteCtaColumns();
        $this->ensureClientsTables();
        $this->ensureClientsSinColumn();
        $this->ensureClientsBirthdayColumns();
        $this->ensureClientsManualSource();
        $this->ensureClientsEmailUnsubscribedColumn();
        $this->ensureClientsAddressColumn();
        $this->ensureClientsAddressPartColumns();
        $this->ensureClientsActiveColumn();
        $this->ensurePartnerRole();
        $this->ensureSubmissionPartnersTable();
        $this->ensureClientPartnersTable();
        $this->ensureUsersReferenceCodeColumn();
        $this->ensureUsersAvatarColumn();
        $this->ensureUsersPermissionsColumn();
        $this->ensureAppSettingsTable();
        $this->ensureEmailCampaignsTables();
        $this->ensureHolidaySchedulesTable();
        $this->ensureFileFoldersTable();
        $this->ensureBlogsTable();
        $this->ensureInvoiceTables();
        $this->ensureInvoiceDiscountFlatColumn();
        $this->ensureInvoiceDiscountLabelColumns();
        $this->ensureInvoiceBillToContactColumns();
        $this->ensureInvoiceAdvanceColumns();
        $this->ensureInvoiceStatusColumns();
        $this->ensureInvoicePaymentsTable();
        $this->ensureSubmissionPaymentsTable();
        $this->ensureOnlinePaymentsTable();
        $this->ensureInvoiceRecurringSchedulesTable();
        $this->ensureEmailTrackingTable();
        $this->ensureReviewsTable();
        $this->ensureContactForm();
        $this->ensureDocumentSubmissionForm();
        $this->ensureTaxIntakeForm();
        CmsSchema::ensure($this->pdo, $this->driver);
    }

    private function migrateSqlite(): void
    {
        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS forms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                description TEXT DEFAULT "",
                schema_json TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "draft",
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS submissions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                form_id INTEGER NOT NULL,
                data_json TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "pending",
                tax_year INTEGER,
                ip TEXT,
                user_agent TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT,
                FOREIGN KEY (form_id) REFERENCES forms(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS submission_files (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                submission_id INTEGER NOT NULL,
                field_id TEXT NOT NULL,
                stored_name TEXT NOT NULL,
                original_name TEXT NOT NULL,
                mime TEXT,
                size INTEGER DEFAULT 0,
                created_at TEXT NOT NULL,
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "reviewer",
                status TEXT NOT NULL DEFAULT "active",
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS activity_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NULL,
                user_name TEXT NOT NULL DEFAULT "",
                action TEXT NOT NULL,
                subject_type TEXT NOT NULL DEFAULT "",
                subject_id INTEGER NULL,
                meta_json TEXT,
                ip TEXT,
                created_at TEXT NOT NULL
            );
        ');
        $this->ensureSubmissionStatusColumn();
        $this->ensureSubmissionTaxYearColumn();
        $this->ensureFormsSiteCtaColumns();
        $this->ensureClientsTables();
        $this->ensureClientsSinColumn();
        $this->ensureClientsBirthdayColumns();
        $this->ensureClientsManualSource();
        $this->ensureClientsEmailUnsubscribedColumn();
        $this->ensureClientsAddressColumn();
        $this->ensureClientsAddressPartColumns();
        $this->ensureClientsActiveColumn();
        $this->ensurePartnerRole();
        $this->ensureSubmissionPartnersTable();
        $this->ensureClientPartnersTable();
        $this->ensureUsersReferenceCodeColumn();
        $this->ensureUsersAvatarColumn();
        $this->ensureUsersPermissionsColumn();
        $this->ensureAppSettingsTable();
        $this->ensureEmailCampaignsTables();
        $this->ensureHolidaySchedulesTable();
        $this->ensureFileFoldersTable();
        $this->ensureBlogsTable();
        $this->ensureInvoiceTables();
        $this->ensureInvoiceDiscountFlatColumn();
        $this->ensureInvoiceDiscountLabelColumns();
        $this->ensureInvoiceBillToContactColumns();
        $this->ensureInvoiceAdvanceColumns();
        $this->ensureInvoiceStatusColumns();
        $this->ensureInvoicePaymentsTable();
        $this->ensureSubmissionPaymentsTable();
        $this->ensureOnlinePaymentsTable();
        $this->ensureInvoiceRecurringSchedulesTable();
        $this->ensureEmailTrackingTable();
        $this->ensureReviewsTable();
        $this->ensureContactForm();
        $this->ensureDocumentSubmissionForm();
        $this->ensureTaxIntakeForm();
        CmsSchema::ensure($this->pdo, $this->driver);
    }

    private function ensureDocumentSubmissionForm(): void
    {
        if (!function_exists('ensure_document_submission_form')) {
            return;
        }
        ensure_document_submission_form();
    }

    private function ensureContactForm(): void
    {
        if (!function_exists('ensure_contact_form')) {
            return;
        }
        ensure_contact_form();
    }

    private function ensureTaxIntakeForm(): void
    {
        if (!function_exists('ensure_tax_intake_form')) {
            return;
        }
        ensure_tax_intake_form();
    }

    private function ensureEmailTrackingTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS email_tracked_sends (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    token CHAR(32) NOT NULL,
                    kind VARCHAR(40) NOT NULL DEFAULT "email",
                    to_email VARCHAR(191) NOT NULL,
                    subject VARCHAR(500) NOT NULL DEFAULT "",
                    campaign_id INT UNSIGNED NULL,
                    recipient_id INT UNSIGNED NULL,
                    client_id INT UNSIGNED NULL,
                    ref_type VARCHAR(40) NULL,
                    ref_id INT UNSIGNED NULL,
                    sent_at DATETIME NOT NULL,
                    opened_at DATETIME NULL,
                    open_count INT UNSIGNED NOT NULL DEFAULT 0,
                    last_opened_at DATETIME NULL,
                    open_user_agent VARCHAR(500) NULL,
                    created_at DATETIME NOT NULL,
                    UNIQUE KEY uq_email_tracked_token (token),
                    KEY idx_email_tracked_campaign (campaign_id),
                    KEY idx_email_tracked_opened (opened_at),
                    KEY idx_email_tracked_sent (sent_at),
                    KEY idx_email_tracked_kind (kind)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS email_tracked_sends (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                token TEXT NOT NULL UNIQUE,
                kind TEXT NOT NULL DEFAULT "email",
                to_email TEXT NOT NULL,
                subject TEXT NOT NULL DEFAULT "",
                campaign_id INTEGER NULL,
                recipient_id INTEGER NULL,
                client_id INTEGER NULL,
                ref_type TEXT NULL,
                ref_id INTEGER NULL,
                sent_at TEXT NOT NULL,
                opened_at TEXT NULL,
                open_count INTEGER NOT NULL DEFAULT 0,
                last_opened_at TEXT NULL,
                open_user_agent TEXT NULL,
                created_at TEXT NOT NULL
            )
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_email_tracked_campaign ON email_tracked_sends(campaign_id)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_email_tracked_opened ON email_tracked_sends(opened_at)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_email_tracked_sent ON email_tracked_sends(sent_at)');
    }

    private function ensureInvoiceTables(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS invoice_services (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    description TEXT,
                    unit_price DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    sort_order INT NOT NULL DEFAULT 0,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    KEY idx_invoice_services_active (is_active),
                    KEY idx_invoice_services_sort (sort_order)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS invoices (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    invoice_number VARCHAR(32) NOT NULL,
                    client_id INT UNSIGNED DEFAULT NULL,
                    bill_to_company VARCHAR(255) DEFAULT NULL,
                    bill_to_name VARCHAR(255) DEFAULT NULL,
                    bill_to_email VARCHAR(191) DEFAULT NULL,
                    bill_to_phone VARCHAR(64) DEFAULT NULL,
                    bill_to_street VARCHAR(255) DEFAULT NULL,
                    bill_to_city VARCHAR(128) DEFAULT NULL,
                    bill_to_province VARCHAR(128) DEFAULT NULL,
                    bill_to_postal VARCHAR(32) DEFAULT NULL,
                    bill_to_country VARCHAR(128) DEFAULT NULL,
                    invoice_date DATE NOT NULL,
                    due_date DATE NOT NULL,
                    currency VARCHAR(8) NOT NULL DEFAULT "CAD",
                    discount_percent DECIMAL(8, 4) NOT NULL DEFAULT 0,
                    discount_flat DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    discount_percent_label VARCHAR(191) DEFAULT NULL,
                    discount_flat_label VARCHAR(191) DEFAULT NULL,
                    advance_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    due_adjustment DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    advance_label VARCHAR(191) DEFAULT NULL,
                    due_adjustment_label VARCHAR(191) DEFAULT NULL,
                    subtotal DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    total DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    amount_due DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    collect_amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    notes TEXT,
                    status ENUM("draft", "approved", "sent", "paid") NOT NULL DEFAULT "draft",
                    created_by_user_id INT UNSIGNED DEFAULT NULL,
                    created_by_name VARCHAR(191) DEFAULT NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    UNIQUE KEY uk_invoices_number (invoice_number),
                    KEY idx_invoices_client (client_id),
                    KEY idx_invoices_status (status),
                    KEY idx_invoices_date (invoice_date),
                    CONSTRAINT fk_invoices_client
                        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS invoice_items (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    invoice_id INT UNSIGNED NOT NULL,
                    service_id INT UNSIGNED DEFAULT NULL,
                    name VARCHAR(255) NOT NULL,
                    description TEXT,
                    unit_price DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    quantity DECIMAL(12, 2) NOT NULL DEFAULT 1.00,
                    amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    sort_order INT NOT NULL DEFAULT 0,
                    KEY idx_invoice_items_invoice (invoice_id),
                    CONSTRAINT fk_invoice_items_invoice
                        FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
                    CONSTRAINT fk_invoice_items_service
                        FOREIGN KEY (service_id) REFERENCES invoice_services(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS invoice_services (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT,
                unit_price REAL NOT NULL DEFAULT 0,
                is_active INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS invoices (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                invoice_number TEXT NOT NULL UNIQUE,
                client_id INTEGER,
                bill_to_company TEXT,
                bill_to_name TEXT,
                bill_to_email TEXT,
                bill_to_phone TEXT,
                bill_to_street TEXT,
                bill_to_city TEXT,
                bill_to_province TEXT,
                bill_to_postal TEXT,
                bill_to_country TEXT,
                invoice_date TEXT NOT NULL,
                due_date TEXT NOT NULL,
                currency TEXT NOT NULL DEFAULT "CAD",
                discount_percent REAL NOT NULL DEFAULT 0,
                discount_flat REAL NOT NULL DEFAULT 0,
                discount_percent_label TEXT,
                discount_flat_label TEXT,
                advance_amount REAL NOT NULL DEFAULT 0,
                due_adjustment REAL NOT NULL DEFAULT 0,
                advance_label TEXT,
                due_adjustment_label TEXT,
                subtotal REAL NOT NULL DEFAULT 0,
                discount_amount REAL NOT NULL DEFAULT 0,
                total REAL NOT NULL DEFAULT 0,
                amount_due REAL NOT NULL DEFAULT 0,
                collect_amount REAL NOT NULL DEFAULT 0,
                notes TEXT,
                status TEXT NOT NULL DEFAULT "draft",
                created_by_user_id INTEGER,
                created_by_name TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
            );

            CREATE TABLE IF NOT EXISTS invoice_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                invoice_id INTEGER NOT NULL,
                service_id INTEGER,
                name TEXT NOT NULL,
                description TEXT,
                unit_price REAL NOT NULL DEFAULT 0,
                quantity REAL NOT NULL DEFAULT 1,
                amount REAL NOT NULL DEFAULT 0,
                sort_order INTEGER NOT NULL DEFAULT 0,
                FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
                FOREIGN KEY (service_id) REFERENCES invoice_services(id) ON DELETE SET NULL
            );
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_invoice_services_active ON invoice_services(is_active)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_invoices_status ON invoices(status)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_invoice_items_invoice ON invoice_items(invoice_id)');
    }

    private function ensureInvoiceDiscountFlatColumn(): void
    {
        if ($this->columnExists('invoices', 'discount_flat')) {
            return;
        }
        if ($this->driver === 'mysql') {
            $this->pdo->exec('ALTER TABLE invoices ADD COLUMN discount_flat DECIMAL(12, 2) NOT NULL DEFAULT 0.00 AFTER discount_percent');
            return;
        }
        $this->pdo->exec('ALTER TABLE invoices ADD COLUMN discount_flat REAL NOT NULL DEFAULT 0');
    }

    private function ensureInvoiceDiscountLabelColumns(): void
    {
        if (!$this->columnExists('invoices', 'discount_percent_label')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN discount_percent_label VARCHAR(191) DEFAULT NULL AFTER discount_flat');
            } else {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN discount_percent_label TEXT');
            }
        }
        if (!$this->columnExists('invoices', 'discount_flat_label')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN discount_flat_label VARCHAR(191) DEFAULT NULL AFTER discount_percent_label');
            } else {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN discount_flat_label TEXT');
            }
        }
    }

    private function ensureInvoiceBillToContactColumns(): void
    {
        if (!$this->columnExists('invoices', 'bill_to_email')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN bill_to_email VARCHAR(191) DEFAULT NULL AFTER bill_to_name');
            } else {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN bill_to_email TEXT');
            }
        }
        if (!$this->columnExists('invoices', 'bill_to_phone')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN bill_to_phone VARCHAR(64) DEFAULT NULL AFTER bill_to_email');
            } else {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN bill_to_phone TEXT');
            }
        }
    }

    private function ensureInvoiceAdvanceColumns(): void
    {
        $moneyType = $this->driver === 'mysql' ? 'DECIMAL(12, 2) NOT NULL DEFAULT 0.00' : 'REAL NOT NULL DEFAULT 0';
        $labelType = $this->driver === 'mysql' ? 'VARCHAR(191) DEFAULT NULL' : 'TEXT';

        if (!$this->columnExists('invoices', 'advance_amount')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN advance_amount {$moneyType} AFTER discount_flat_label");
            } else {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN advance_amount {$moneyType}");
            }
        }
        if (!$this->columnExists('invoices', 'due_adjustment')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN due_adjustment {$moneyType} AFTER advance_amount");
            } else {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN due_adjustment {$moneyType}");
            }
        }
        if (!$this->columnExists('invoices', 'advance_label')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN advance_label {$labelType} AFTER due_adjustment");
            } else {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN advance_label {$labelType}");
            }
        }
        if (!$this->columnExists('invoices', 'due_adjustment_label')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN due_adjustment_label {$labelType} AFTER advance_label");
            } else {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN due_adjustment_label {$labelType}");
            }
        }
        if (!$this->columnExists('invoices', 'amount_due')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN amount_due {$moneyType} AFTER total");
            } else {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN amount_due {$moneyType}");
            }
            // Backfill existing invoices: amount due starts equal to total.
            $this->pdo->exec('UPDATE invoices SET amount_due = total WHERE amount_due = 0 AND total <> 0');
        }
        if (!$this->columnExists('invoices', 'collect_amount')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN collect_amount {$moneyType} NOT NULL DEFAULT 0.00 AFTER amount_due");
            } else {
                $this->pdo->exec("ALTER TABLE invoices ADD COLUMN collect_amount {$moneyType} NOT NULL DEFAULT 0");
            }
        }
    }

    private function ensureInvoicePaymentsTable(): void
    {
        if (!$this->columnExists('invoices', 'amount_paid')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN amount_paid DECIMAL(12, 2) NOT NULL DEFAULT 0.00 AFTER amount_due');
            } else {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN amount_paid REAL NOT NULL DEFAULT 0');
            }
        }

        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS invoice_payments (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    invoice_id INT UNSIGNED NOT NULL,
                    amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    payment_date DATE NOT NULL,
                    method VARCHAR(64) DEFAULT NULL,
                    reference VARCHAR(191) DEFAULT NULL,
                    note TEXT,
                    recorded_by_user_id INT UNSIGNED DEFAULT NULL,
                    recorded_by_name VARCHAR(191) DEFAULT NULL,
                    created_at VARCHAR(32) NOT NULL,
                    KEY idx_invoice_payments_invoice (invoice_id),
                    CONSTRAINT fk_invoice_payments_invoice
                        FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS invoice_payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                invoice_id INTEGER NOT NULL,
                amount REAL NOT NULL DEFAULT 0,
                payment_date TEXT NOT NULL,
                method TEXT,
                reference TEXT,
                note TEXT,
                recorded_by_user_id INTEGER,
                recorded_by_name TEXT,
                created_at TEXT NOT NULL,
                FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
            )
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_invoice_payments_invoice ON invoice_payments(invoice_id)');
    }

    /** Advance payments made through a form's payment field, applied to invoices once verified. */
    private function ensureSubmissionPaymentsTable(): void
    {
        if (!$this->columnExists('invoices', 'source_submission_id')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN source_submission_id INT UNSIGNED DEFAULT NULL');
                $this->pdo->exec('CREATE INDEX idx_invoices_source_submission ON invoices(source_submission_id)');
            } else {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN source_submission_id INTEGER DEFAULT NULL');
                $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_invoices_source_submission ON invoices(source_submission_id)');
            }
        }

        if ($this->driver === 'mysql') {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS submission_payments (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    submission_id INT UNSIGNED NOT NULL,
                    form_id INT UNSIGNED NOT NULL,
                    field_id VARCHAR(64) NOT NULL,
                    amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    method VARCHAR(64) DEFAULT NULL,
                    method_label VARCHAR(120) DEFAULT NULL,
                    reference VARCHAR(200) DEFAULT NULL,
                    payment_date DATE NOT NULL,
                    status VARCHAR(16) NOT NULL DEFAULT 'pending',
                    invoice_id INT UNSIGNED DEFAULT NULL,
                    invoice_payment_id INT UNSIGNED DEFAULT NULL,
                    applied_amount DECIMAL(12, 2) DEFAULT NULL,
                    reviewed_by_user_id INT UNSIGNED DEFAULT NULL,
                    reviewed_by_name VARCHAR(191) DEFAULT NULL,
                    reviewed_at VARCHAR(32) DEFAULT NULL,
                    created_at VARCHAR(32) NOT NULL,
                    UNIQUE KEY uq_submission_payments_field (submission_id, field_id),
                    KEY idx_submission_payments_status (status),
                    KEY idx_submission_payments_invoice (invoice_id),
                    KEY idx_submission_payments_invoice_payment (invoice_payment_id),
                    CONSTRAINT fk_submission_payments_submission
                        FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS submission_payments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                submission_id INTEGER NOT NULL,
                form_id INTEGER NOT NULL,
                field_id TEXT NOT NULL,
                amount REAL NOT NULL DEFAULT 0,
                method TEXT,
                method_label TEXT,
                reference TEXT,
                payment_date TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                invoice_id INTEGER,
                invoice_payment_id INTEGER,
                applied_amount REAL,
                reviewed_by_user_id INTEGER,
                reviewed_by_name TEXT,
                reviewed_at TEXT,
                created_at TEXT NOT NULL,
                UNIQUE (submission_id, field_id),
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
            )
        ");
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_submission_payments_status ON submission_payments(status)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_submission_payments_invoice ON submission_payments(invoice_id)');
    }

    /** Card payments from an invoice or form-submission pay link (Elavon Converge hosted page). */
    private function ensureOnlinePaymentsTable(): void
    {
        if (!$this->columnExists('invoices', 'pay_token')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN pay_token VARCHAR(64) DEFAULT NULL');
                $this->pdo->exec('CREATE UNIQUE INDEX uq_invoices_pay_token ON invoices(pay_token)');
            } else {
                $this->pdo->exec('ALTER TABLE invoices ADD COLUMN pay_token TEXT DEFAULT NULL');
                $this->pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uq_invoices_pay_token ON invoices(pay_token)');
            }
        }

        if (!$this->columnExists('submissions', 'pay_token')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE submissions ADD COLUMN pay_token VARCHAR(64) DEFAULT NULL');
                $this->pdo->exec('CREATE UNIQUE INDEX uq_submissions_pay_token ON submissions(pay_token)');
            } else {
                $this->pdo->exec('ALTER TABLE submissions ADD COLUMN pay_token TEXT DEFAULT NULL');
                $this->pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uq_submissions_pay_token ON submissions(pay_token)');
            }
        }

        if ($this->driver === 'mysql') {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS online_payments (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    invoice_id INT UNSIGNED DEFAULT NULL,
                    submission_id INT UNSIGNED DEFAULT NULL,
                    submission_payment_id INT UNSIGNED DEFAULT NULL,
                    gateway VARCHAR(32) NOT NULL DEFAULT 'elavon',
                    environment VARCHAR(16) NOT NULL DEFAULT 'demo',
                    reference VARCHAR(32) NOT NULL,
                    amount DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
                    base_amount DECIMAL(12, 2) DEFAULT NULL,
                    status VARCHAR(16) NOT NULL DEFAULT 'pending',
                    txn_id VARCHAR(64) DEFAULT NULL,
                    approval_code VARCHAR(32) DEFAULT NULL,
                    card_summary VARCHAR(64) DEFAULT NULL,
                    result_message VARCHAR(255) DEFAULT NULL,
                    invoice_payment_id INT UNSIGNED DEFAULT NULL,
                    created_at VARCHAR(32) NOT NULL,
                    updated_at VARCHAR(32) NOT NULL,
                    UNIQUE KEY uq_online_payments_reference (reference),
                    UNIQUE KEY uq_online_payments_txn (txn_id),
                    KEY idx_online_payments_invoice (invoice_id),
                    KEY idx_online_payments_submission (submission_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS online_payments (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    invoice_id INTEGER,
                    submission_id INTEGER,
                    submission_payment_id INTEGER,
                    gateway TEXT NOT NULL DEFAULT 'elavon',
                    environment TEXT NOT NULL DEFAULT 'demo',
                    reference TEXT NOT NULL UNIQUE,
                    amount REAL NOT NULL DEFAULT 0,
                    base_amount REAL,
                    status TEXT NOT NULL DEFAULT 'pending',
                    txn_id TEXT UNIQUE,
                    approval_code TEXT,
                    card_summary TEXT,
                    result_message TEXT,
                    invoice_payment_id INTEGER,
                    created_at TEXT NOT NULL,
                    updated_at TEXT NOT NULL
                )
            ");
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_online_payments_invoice ON online_payments(invoice_id)');
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_online_payments_submission ON online_payments(submission_id)');
        }

        $this->ensureOnlinePaymentsSubmissionColumns();
    }

    /** Allow online_payments rows for form submissions (invoice_id optional). */
    private function ensureOnlinePaymentsSubmissionColumns(): void
    {
        if ($this->driver === 'mysql') {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM online_payments LIKE 'invoice_id'");
            $col = $stmt ? $stmt->fetch() : false;
            if (is_array($col) && strtoupper((string) ($col['Null'] ?? '')) === 'NO') {
                try {
                    $this->pdo->exec('ALTER TABLE online_payments DROP FOREIGN KEY fk_online_payments_invoice');
                } catch (Throwable) {
                    // Index may already be gone on older installs.
                }
                $this->pdo->exec('ALTER TABLE online_payments MODIFY invoice_id INT UNSIGNED NULL');
            }
        }

        if (!$this->columnExists('online_payments', 'submission_id')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE online_payments ADD COLUMN submission_id INT UNSIGNED DEFAULT NULL AFTER invoice_id');
                $this->pdo->exec('ALTER TABLE online_payments ADD KEY idx_online_payments_submission (submission_id)');
            } else {
                $this->pdo->exec('ALTER TABLE online_payments ADD COLUMN submission_id INTEGER');
                $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_online_payments_submission ON online_payments(submission_id)');
            }
        }

        if (!$this->columnExists('online_payments', 'submission_payment_id')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE online_payments ADD COLUMN submission_payment_id INT UNSIGNED DEFAULT NULL AFTER submission_id');
            } else {
                $this->pdo->exec('ALTER TABLE online_payments ADD COLUMN submission_payment_id INTEGER');
            }
        }

        // Base balance amount (excludes optional card fee stored in amount as the card total).
        if (!$this->columnExists('online_payments', 'base_amount')) {
            if ($this->driver === 'mysql') {
                $this->pdo->exec('ALTER TABLE online_payments ADD COLUMN base_amount DECIMAL(12, 2) DEFAULT NULL AFTER amount');
                $this->pdo->exec('UPDATE online_payments SET base_amount = amount WHERE base_amount IS NULL');
            } else {
                $this->pdo->exec('ALTER TABLE online_payments ADD COLUMN base_amount REAL');
                $this->pdo->exec('UPDATE online_payments SET base_amount = amount WHERE base_amount IS NULL');
            }
        }
    }

    private function ensureInvoiceStatusColumns(): void
    {
        // Remap obsolete void; paid is a first-class status again.
        $this->pdo->exec("UPDATE invoices SET status = 'draft' WHERE status = 'void'");

        if ($this->driver !== 'mysql') {
            return;
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM invoices LIKE 'status'");
        $col = $stmt ? $stmt->fetch() : false;
        $type = strtolower((string) ($col['Type'] ?? ''));
        if (
            $type !== ''
            && str_contains($type, 'approved')
            && str_contains($type, 'paid')
            && !str_contains($type, 'void')
        ) {
            return;
        }

        $this->pdo->exec('ALTER TABLE invoices MODIFY COLUMN status ENUM("draft", "approved", "sent", "paid") NOT NULL DEFAULT "draft"');
    }

    private function ensurePartnerRole(): void
    {
        if ($this->driver !== 'mysql') {
            return;
        }

        $stmt = $this->pdo->query("SHOW COLUMNS FROM users LIKE 'role'");
        $col = $stmt->fetch();
        $type = (string) ($col['Type'] ?? '');
        if ($type !== '' && (!str_contains($type, 'partner') || !str_contains($type, 'super_admin'))) {
            $this->pdo->exec("ALTER TABLE users MODIFY role ENUM('super_admin', 'admin', 'reviewer', 'partner') NOT NULL DEFAULT 'reviewer'");
        }
    }

    private function ensureSubmissionPartnersTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS submission_partners (
                    submission_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    PRIMARY KEY (submission_id, user_id),
                    KEY idx_sp_user (user_id),
                    CONSTRAINT fk_sp_submission
                        FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
                    CONSTRAINT fk_sp_user
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS submission_partners (
                submission_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                PRIMARY KEY (submission_id, user_id),
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_sp_user ON submission_partners(user_id)');
    }

    private function ensureClientPartnersTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS client_partners (
                    client_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    PRIMARY KEY (client_id, user_id),
                    KEY idx_cp_user (user_id),
                    CONSTRAINT fk_cp_client
                        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
                    CONSTRAINT fk_cp_user
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS client_partners (
                client_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                PRIMARY KEY (client_id, user_id),
                FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_cp_user ON client_partners(user_id)');
    }

    private function ensureUsersReferenceCodeColumn(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('users', 'reference_code')) {
                $this->pdo->exec('ALTER TABLE users ADD COLUMN reference_code VARCHAR(64) DEFAULT NULL AFTER email');
            }
            if (!$this->indexExists('users', 'uk_users_reference_code')) {
                $this->pdo->exec('ALTER TABLE users ADD UNIQUE KEY uk_users_reference_code (reference_code)');
            }
            return;
        }

        if (!$this->sqliteColumnExists('users', 'reference_code')) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN reference_code TEXT');
        }
        $this->pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uk_users_reference_code ON users(reference_code)');
    }

    private function ensureUsersAvatarColumn(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('users', 'avatar_path')) {
                $this->pdo->exec('ALTER TABLE users ADD COLUMN avatar_path VARCHAR(255) DEFAULT NULL AFTER reference_code');
            }
            return;
        }

        if (!$this->sqliteColumnExists('users', 'avatar_path')) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN avatar_path TEXT');
        }
    }

    private function ensureUsersPermissionsColumn(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('users', 'permissions_json')) {
                $this->pdo->exec('ALTER TABLE users ADD COLUMN permissions_json JSON DEFAULT NULL AFTER role');
            }
            return;
        }

        if (!$this->sqliteColumnExists('users', 'permissions_json')) {
            $this->pdo->exec('ALTER TABLE users ADD COLUMN permissions_json TEXT');
        }
    }

    private function ensureClientsTables(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS clients (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    sin VARCHAR(64) DEFAULT NULL,
                    email VARCHAR(191) DEFAULT NULL,
                    phone VARCHAR(64) DEFAULT NULL,
                    company VARCHAR(255) DEFAULT NULL,
                    notes TEXT DEFAULT NULL,
                    source ENUM("import", "submission", "manual") NOT NULL DEFAULT "submission",
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    UNIQUE KEY uk_clients_sin (sin),
                    KEY idx_clients_email (email),
                    KEY idx_clients_name (name)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS client_submissions (
                    client_id INT UNSIGNED NOT NULL,
                    submission_id INT UNSIGNED NOT NULL,
                    PRIMARY KEY (client_id, submission_id),
                    KEY idx_cs_submission (submission_id),
                    CONSTRAINT fk_cs_client
                        FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
                    CONSTRAINT fk_cs_submission
                        FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                sin TEXT,
                email TEXT,
                phone TEXT,
                company TEXT,
                notes TEXT,
                source TEXT NOT NULL DEFAULT "submission",
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS client_submissions (
                client_id INTEGER NOT NULL,
                submission_id INTEGER NOT NULL,
                PRIMARY KEY (client_id, submission_id),
                FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE
            );
        ');
    }

    private function ensureClientsSinColumn(): void
    {
        if ($this->driver === 'mysql') {
            if ($this->columnExists('clients', 'cin') && !$this->columnExists('clients', 'sin')) {
                if ($this->indexExists('clients', 'uk_clients_cin')) {
                    $this->pdo->exec('ALTER TABLE clients DROP INDEX uk_clients_cin');
                }
                $this->pdo->exec('ALTER TABLE clients CHANGE COLUMN cin sin VARCHAR(64) DEFAULT NULL');
            }
            if (!$this->columnExists('clients', 'sin')) {
                $this->pdo->exec('ALTER TABLE clients ADD COLUMN sin VARCHAR(64) DEFAULT NULL AFTER name');
            }
            if ($this->indexExists('clients', 'uk_clients_cin') && $this->columnExists('clients', 'sin')) {
                $this->pdo->exec('ALTER TABLE clients DROP INDEX uk_clients_cin');
            }
            if (!$this->indexExists('clients', 'uk_clients_sin')) {
                $this->pdo->exec('ALTER TABLE clients ADD UNIQUE KEY uk_clients_sin (sin)');
            }
            return;
        }

        if ($this->sqliteColumnExists('clients', 'cin') && !$this->sqliteColumnExists('clients', 'sin')) {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN sin TEXT');
            $this->pdo->exec('UPDATE clients SET sin = cin WHERE sin IS NULL OR sin = ""');
        }
        if (!$this->sqliteColumnExists('clients', 'sin')) {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN sin TEXT');
        }
        $this->pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uk_clients_sin ON clients(sin)');
    }

    private function ensureClientsBirthdayColumns(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('clients', 'date_of_birth')) {
                $this->pdo->exec('ALTER TABLE clients ADD COLUMN date_of_birth DATE DEFAULT NULL AFTER company');
            }
            if (!$this->columnExists('clients', 'birthday_last_sent_year')) {
                $this->pdo->exec('ALTER TABLE clients ADD COLUMN birthday_last_sent_year SMALLINT UNSIGNED DEFAULT NULL AFTER date_of_birth');
            }
            if (!$this->indexExists('clients', 'idx_clients_dob')) {
                $this->pdo->exec('ALTER TABLE clients ADD KEY idx_clients_dob (date_of_birth)');
            }
            return;
        }

        if (!$this->sqliteColumnExists('clients', 'date_of_birth')) {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN date_of_birth TEXT');
        }
        if (!$this->sqliteColumnExists('clients', 'birthday_last_sent_year')) {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN birthday_last_sent_year INTEGER');
        }
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_clients_dob ON clients(date_of_birth)');
    }

    private function ensureClientsManualSource(): void
    {
        if ($this->driver !== 'mysql') {
            return;
        }
        $stmt = $this->pdo->query("SHOW COLUMNS FROM clients LIKE 'source'");
        $col = $stmt->fetch();
        $type = (string) ($col['Type'] ?? '');
        if ($type !== '' && !str_contains($type, 'manual')) {
            $this->pdo->exec("ALTER TABLE clients MODIFY source ENUM('import', 'submission', 'manual') NOT NULL DEFAULT 'submission'");
        }
    }

    private function ensureClientsAddressColumn(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('clients', 'address')) {
                $this->pdo->exec('ALTER TABLE clients ADD COLUMN address VARCHAR(500) DEFAULT NULL AFTER company');
            }
            return;
        }

        if (!$this->sqliteColumnExists('clients', 'address')) {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN address TEXT');
        }
    }

    private function ensureClientsAddressPartColumns(): void
    {
        $columns = [
            'address_street' => 'VARCHAR(255)',
            'address_city' => 'VARCHAR(120)',
            'address_province' => 'VARCHAR(64)',
            'address_postal' => 'VARCHAR(16)',
            'address_country' => 'VARCHAR(64)',
        ];
        $added = false;
        $after = 'address';
        foreach ($columns as $column => $type) {
            if ($this->driver === 'mysql') {
                if (!$this->columnExists('clients', $column)) {
                    $this->pdo->exec('ALTER TABLE clients ADD COLUMN ' . $column . ' ' . $type . ' DEFAULT NULL AFTER ' . $after);
                    $added = true;
                }
            } elseif (!$this->sqliteColumnExists('clients', $column)) {
                $this->pdo->exec('ALTER TABLE clients ADD COLUMN ' . $column . ' TEXT');
                $added = true;
            }
            $after = $column;
        }
        if (!$added) {
            return;
        }

        require_once __DIR__ . '/client_helpers.php';
        $rows = $this->pdo->query("
            SELECT id, address FROM clients
            WHERE address IS NOT NULL AND TRIM(address) <> ''
              AND (address_street IS NULL OR address_street = '')
              AND (address_city IS NULL OR address_city = '')
        ")->fetchAll();
        $stmt = $this->pdo->prepare('
            UPDATE clients
            SET address_street = ?, address_city = ?, address_province = ?, address_postal = ?, address_country = ?
            WHERE id = ?
        ');
        foreach ($rows as $row) {
            $parts = client_address_parts((string) $row['address']);
            $stmt->execute([
                $parts['street'],
                $parts['city'],
                $parts['province'],
                $parts['postal'],
                $parts['country'],
                (int) $row['id'],
            ]);
        }
    }

    private function ensureClientsActiveColumn(): void
    {
        $exists = $this->driver === 'mysql'
            ? $this->columnExists('clients', 'is_active')
            : $this->sqliteColumnExists('clients', 'is_active');
        if ($exists) {
            return;
        }

        if ($this->driver === 'mysql') {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER address');
            $this->pdo->exec('ALTER TABLE clients ADD INDEX idx_clients_active (is_active)');
        } else {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1');
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_clients_active ON clients(is_active)');
        }

        // TaxCycle filing statuses that already mean the client has left.
        $this->pdo->exec("
            UPDATE clients SET is_active = 0
            WHERE notes LIKE '%Processing status: No longer a client%'
               OR notes LIKE '%Processing status: Inactive file%'
               OR notes LIKE '%Processing status: Inactive by user%'
        ");
    }

    private function ensureClientsEmailUnsubscribedColumn(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('clients', 'email_unsubscribed_at')) {
                $this->pdo->exec('ALTER TABLE clients ADD COLUMN email_unsubscribed_at DATETIME DEFAULT NULL AFTER updated_at');
                $this->pdo->exec('ALTER TABLE clients ADD KEY idx_clients_email_unsub (email_unsubscribed_at)');
            }
            return;
        }

        if (!$this->sqliteColumnExists('clients', 'email_unsubscribed_at')) {
            $this->pdo->exec('ALTER TABLE clients ADD COLUMN email_unsubscribed_at TEXT');
        }
    }

    private function ensureFormsSiteCtaColumns(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('forms', 'is_site_cta')) {
                $this->pdo->exec('ALTER TABLE forms ADD COLUMN is_site_cta TINYINT(1) NOT NULL DEFAULT 0 AFTER status');
            }
            if (!$this->columnExists('forms', 'cta_label')) {
                $this->pdo->exec('ALTER TABLE forms ADD COLUMN cta_label VARCHAR(191) DEFAULT NULL AFTER is_site_cta');
            }
            return;
        }

        if (!$this->sqliteColumnExists('forms', 'is_site_cta')) {
            $this->pdo->exec('ALTER TABLE forms ADD COLUMN is_site_cta INTEGER NOT NULL DEFAULT 0');
        }
        if (!$this->sqliteColumnExists('forms', 'cta_label')) {
            $this->pdo->exec('ALTER TABLE forms ADD COLUMN cta_label TEXT');
        }
    }

    private function ensureSubmissionTaxYearColumn(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('submissions', 'tax_year')) {
                $this->pdo->exec('ALTER TABLE submissions ADD COLUMN tax_year SMALLINT UNSIGNED DEFAULT NULL AFTER status');
                $this->pdo->exec('ALTER TABLE submissions ADD KEY idx_submissions_tax_year (tax_year)');
            }
            return;
        }

        if (!$this->sqliteColumnExists('submissions', 'tax_year')) {
            $this->pdo->exec('ALTER TABLE submissions ADD COLUMN tax_year INTEGER');
        }
    }

    private function ensureSubmissionStatusColumn(): void
    {
        if ($this->driver === 'mysql') {
            if (!$this->columnExists('submissions', 'status')) {
                $this->pdo->exec("
                    ALTER TABLE submissions
                    ADD COLUMN status ENUM('pending', 'complete') NOT NULL DEFAULT 'pending' AFTER data_json,
                    ADD KEY idx_submissions_status (status)
                ");
            }
            if (!$this->columnExists('submissions', 'updated_at')) {
                $this->pdo->exec('ALTER TABLE submissions ADD COLUMN updated_at DATETIME NULL AFTER created_at');
                $this->pdo->exec('UPDATE submissions SET updated_at = created_at WHERE updated_at IS NULL');
            }
            return;
        }

        if (!$this->sqliteColumnExists('submissions', 'status')) {
            $this->pdo->exec('ALTER TABLE submissions ADD COLUMN status TEXT NOT NULL DEFAULT "pending"');
        }
        if (!$this->sqliteColumnExists('submissions', 'updated_at')) {
            $this->pdo->exec('ALTER TABLE submissions ADD COLUMN updated_at TEXT');
            $this->pdo->exec('UPDATE submissions SET updated_at = created_at WHERE updated_at IS NULL');
        }
    }

    private function ensureEmailCampaignsTables(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS email_campaigns (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    subject VARCHAR(500) NOT NULL,
                    body_html LONGTEXT NOT NULL,
                    status ENUM("draft", "scheduled", "sending", "sent", "cancelled", "failed") NOT NULL DEFAULT "draft",
                    scheduled_at DATETIME NULL,
                    recipient_count INT UNSIGNED NOT NULL DEFAULT 0,
                    sent_count INT UNSIGNED NOT NULL DEFAULT 0,
                    failed_count INT UNSIGNED NOT NULL DEFAULT 0,
                    created_by_user_id INT UNSIGNED NULL,
                    created_by_name VARCHAR(191) NOT NULL DEFAULT "",
                    started_at DATETIME NULL,
                    completed_at DATETIME NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    KEY idx_campaigns_status (status),
                    KEY idx_campaigns_scheduled (scheduled_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS email_campaign_recipients (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    campaign_id INT UNSIGNED NOT NULL,
                    client_id INT UNSIGNED NULL,
                    email VARCHAR(191) NOT NULL,
                    client_name VARCHAR(255) NOT NULL DEFAULT "",
                    status ENUM("pending", "sent", "failed", "skipped") NOT NULL DEFAULT "pending",
                    error_message VARCHAR(500) NULL,
                    sent_at DATETIME NULL,
                    KEY idx_recipients_campaign (campaign_id),
                    KEY idx_recipients_status (campaign_id, status),
                    CONSTRAINT fk_recipients_campaign
                        FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS email_campaigns (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                subject TEXT NOT NULL,
                body_html TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "draft",
                scheduled_at TEXT NULL,
                recipient_count INTEGER NOT NULL DEFAULT 0,
                sent_count INTEGER NOT NULL DEFAULT 0,
                failed_count INTEGER NOT NULL DEFAULT 0,
                created_by_user_id INTEGER NULL,
                created_by_name TEXT NOT NULL DEFAULT "",
                started_at TEXT NULL,
                completed_at TEXT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS email_campaign_recipients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                campaign_id INTEGER NOT NULL,
                client_id INTEGER NULL,
                email TEXT NOT NULL,
                client_name TEXT NOT NULL DEFAULT "",
                status TEXT NOT NULL DEFAULT "pending",
                error_message TEXT NULL,
                sent_at TEXT NULL,
                FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id) ON DELETE CASCADE
            )
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_campaigns_status ON email_campaigns(status)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_recipients_campaign ON email_campaign_recipients(campaign_id)');
    }

    private function ensureInvoiceRecurringSchedulesTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS invoice_recurring_schedules (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    template_invoice_id INT UNSIGNED NOT NULL,
                    day_of_month TINYINT UNSIGNED NOT NULL DEFAULT 1,
                    months_json VARCHAR(64) NOT NULL DEFAULT '[1,2,3,4,5,6,7,8,9,10,11,12]',
                    due_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
                    auto_email TINYINT(1) NOT NULL DEFAULT 1,
                    enabled TINYINT(1) NOT NULL DEFAULT 1,
                    last_run_ym VARCHAR(7) DEFAULT NULL,
                    last_invoice_id INT UNSIGNED DEFAULT NULL,
                    created_by_user_id INT UNSIGNED DEFAULT NULL,
                    created_by_name VARCHAR(191) NOT NULL DEFAULT '',
                    created_at VARCHAR(32) NOT NULL,
                    updated_at VARCHAR(32) NOT NULL,
                    UNIQUE KEY uq_invoice_recurring_template (template_invoice_id),
                    KEY idx_invoice_recurring_enabled (enabled)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS invoice_recurring_schedules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                template_invoice_id INTEGER NOT NULL UNIQUE,
                day_of_month INTEGER NOT NULL DEFAULT 1,
                months_json TEXT NOT NULL DEFAULT '[1,2,3,4,5,6,7,8,9,10,11,12]',
                due_days INTEGER NOT NULL DEFAULT 14,
                auto_email INTEGER NOT NULL DEFAULT 1,
                enabled INTEGER NOT NULL DEFAULT 1,
                last_run_ym TEXT,
                last_invoice_id INTEGER,
                created_by_user_id INTEGER,
                created_by_name TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ");
        $this->pdo->exec(
            'CREATE INDEX IF NOT EXISTS idx_invoice_recurring_enabled ON invoice_recurring_schedules(enabled)'
        );
    }

    private function ensureHolidaySchedulesTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS holiday_email_schedules (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    holiday_month TINYINT UNSIGNED NOT NULL,
                    holiday_day TINYINT UNSIGNED NOT NULL,
                    date_rule VARCHAR(64) NOT NULL DEFAULT "",
                    send_time TIME NOT NULL DEFAULT "09:00:00",
                    subject VARCHAR(500) NOT NULL,
                    body_html LONGTEXT NOT NULL,
                    enabled TINYINT(1) NOT NULL DEFAULT 1,
                    last_sent_year SMALLINT UNSIGNED NULL,
                    last_campaign_id INT UNSIGNED NULL,
                    created_by_user_id INT UNSIGNED NULL,
                    created_by_name VARCHAR(191) NOT NULL DEFAULT "",
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    KEY idx_holiday_date (holiday_month, holiday_day),
                    KEY idx_holiday_enabled (enabled)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            if (!$this->columnExists('holiday_email_schedules', 'date_rule')) {
                $this->pdo->exec('ALTER TABLE holiday_email_schedules ADD COLUMN date_rule VARCHAR(64) NOT NULL DEFAULT "" AFTER holiday_day');
            }
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS holiday_email_schedules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                holiday_month INTEGER NOT NULL,
                holiday_day INTEGER NOT NULL,
                date_rule TEXT NOT NULL DEFAULT "",
                send_time TEXT NOT NULL DEFAULT "09:00:00",
                subject TEXT NOT NULL,
                body_html TEXT NOT NULL,
                enabled INTEGER NOT NULL DEFAULT 1,
                last_sent_year INTEGER NULL,
                last_campaign_id INTEGER NULL,
                created_by_user_id INTEGER NULL,
                created_by_name TEXT NOT NULL DEFAULT "",
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ');
        if (!$this->sqliteColumnExists('holiday_email_schedules', 'date_rule')) {
            $this->pdo->exec('ALTER TABLE holiday_email_schedules ADD COLUMN date_rule TEXT NOT NULL DEFAULT ""');
        }
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_holiday_date ON holiday_email_schedules(holiday_month, holiday_day)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_holiday_enabled ON holiday_email_schedules(enabled)');
    }

    private function ensureFileFoldersTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS file_folders (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    parent_id INT UNSIGNED NULL,
                    name VARCHAR(255) NOT NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    KEY idx_folders_parent (parent_id),
                    CONSTRAINT fk_folders_parent
                        FOREIGN KEY (parent_id) REFERENCES file_folders(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            if (!$this->columnExists('submission_files', 'folder_id')) {
                $this->pdo->exec('
                    ALTER TABLE submission_files
                    ADD COLUMN folder_id INT UNSIGNED NULL AFTER submission_id,
                    ADD KEY idx_files_folder (folder_id)
                ');
            }
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS file_folders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                parent_id INTEGER NULL,
                name TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY (parent_id) REFERENCES file_folders(id) ON DELETE CASCADE
            )
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_folders_parent ON file_folders(parent_id)');
        if (!$this->sqliteColumnExists('submission_files', 'folder_id')) {
            $this->pdo->exec('ALTER TABLE submission_files ADD COLUMN folder_id INTEGER NULL');
            $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_files_folder ON submission_files(folder_id)');
        }
    }

    private function ensureAppSettingsTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS app_settings (
                    setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
                    value_json LONGTEXT NOT NULL,
                    updated_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS app_settings (
                setting_key TEXT NOT NULL PRIMARY KEY,
                value_json TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ');
    }

    private function ensureBlogsTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS blogs (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    uplift_id VARCHAR(64) NOT NULL,
                    title VARCHAR(500) NOT NULL,
                    slug VARCHAR(191) NOT NULL,
                    excerpt TEXT,
                    content_html LONGTEXT NOT NULL,
                    featured_image VARCHAR(1000) DEFAULT NULL,
                    source_status VARCHAR(32) NOT NULL DEFAULT "DRAFT",
                    local_status ENUM("draft", "published") NOT NULL DEFAULT "draft",
                    publish_date DATE DEFAULT NULL,
                    publish_time TIME DEFAULT NULL,
                    author_name VARCHAR(191) DEFAULT NULL,
                    author_url VARCHAR(500) DEFAULT NULL,
                    seo_title VARCHAR(500) DEFAULT NULL,
                    seo_description TEXT,
                    focus_keyword VARCHAR(255) DEFAULT NULL,
                    seo_score SMALLINT UNSIGNED DEFAULT 0,
                    categories_json LONGTEXT,
                    tags_json LONGTEXT,
                    meta_json LONGTEXT,
                    freshness_json LONGTEXT,
                    custom_fields_json LONGTEXT,
                    source_updated_at VARCHAR(64) DEFAULT NULL,
                    last_synced_at DATETIME DEFAULT NULL,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    UNIQUE KEY uk_blogs_uplift_id (uplift_id),
                    UNIQUE KEY uk_blogs_slug (slug),
                    KEY idx_blogs_local_status (local_status),
                    KEY idx_blogs_publish_date (publish_date)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS blogs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                uplift_id TEXT NOT NULL UNIQUE,
                title TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                excerpt TEXT,
                content_html TEXT NOT NULL,
                featured_image TEXT,
                source_status TEXT NOT NULL DEFAULT "DRAFT",
                local_status TEXT NOT NULL DEFAULT "draft",
                publish_date TEXT,
                publish_time TEXT,
                author_name TEXT,
                author_url TEXT,
                seo_title TEXT,
                seo_description TEXT,
                focus_keyword TEXT,
                seo_score INTEGER DEFAULT 0,
                categories_json TEXT,
                tags_json TEXT,
                meta_json TEXT,
                freshness_json TEXT,
                custom_fields_json TEXT,
                source_updated_at TEXT,
                last_synced_at TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_blogs_local_status ON blogs(local_status)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_blogs_publish_date ON blogs(publish_date)');
    }

    private function columnExists(string $table, string $column): bool
    {
        if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) {
            return false;
        }
        if ($this->driver === 'sqlite') {
            return $this->sqliteColumnExists($table, $column);
        }
        $stmt = $this->pdo->query("SHOW COLUMNS FROM `{$table}` LIKE " . $this->pdo->quote($column));
        return (bool) $stmt->fetch();
    }

    private function indexExists(string $table, string $index): bool
    {
        if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $index)) {
            return false;
        }
        if ($this->driver === 'sqlite') {
            $stmt = $this->pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'index' AND name = " . $this->pdo->quote($index));
            return (bool) $stmt->fetch();
        }
        $stmt = $this->pdo->query("SHOW INDEX FROM `{$table}` WHERE Key_name = " . $this->pdo->quote($index));
        return (bool) $stmt->fetch();
    }

    private function sqliteColumnExists(string $table, string $column): bool
    {
        $cols = $this->pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll();
        foreach ($cols as $col) {
            if (($col['name'] ?? '') === $column) {
                return true;
            }
        }
        return false;
    }

    private function ensureReviewsTable(): void
    {
        if ($this->driver === 'mysql') {
            $this->pdo->exec('
                CREATE TABLE IF NOT EXISTS reviews (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    author_name VARCHAR(191) NOT NULL,
                    author_photo_url VARCHAR(1000) DEFAULT NULL,
                    rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
                    review_text TEXT NOT NULL,
                    reviewed_at DATE DEFAULT NULL,
                    review_url VARCHAR(1000) DEFAULT NULL,
                    source VARCHAR(32) NOT NULL DEFAULT "manual",
                    external_id VARCHAR(191) DEFAULT NULL,
                    is_published TINYINT(1) NOT NULL DEFAULT 1,
                    sort_order INT NOT NULL DEFAULT 0,
                    created_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL,
                    UNIQUE KEY uk_reviews_external_id (external_id),
                    KEY idx_reviews_published (is_published),
                    KEY idx_reviews_sort (sort_order),
                    KEY idx_reviews_reviewed_at (reviewed_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ');
            if (!$this->columnExists('reviews', 'review_url')) {
                $this->pdo->exec('ALTER TABLE reviews ADD COLUMN review_url VARCHAR(1000) DEFAULT NULL AFTER reviewed_at');
            }
            return;
        }

        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS reviews (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                author_name TEXT NOT NULL,
                author_photo_url TEXT,
                rating INTEGER NOT NULL DEFAULT 5,
                review_text TEXT NOT NULL,
                reviewed_at TEXT,
                review_url TEXT,
                source TEXT NOT NULL DEFAULT "manual",
                external_id TEXT,
                is_published INTEGER NOT NULL DEFAULT 1,
                sort_order INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )
        ');
        if (!$this->sqliteColumnExists('reviews', 'review_url')) {
            $this->pdo->exec('ALTER TABLE reviews ADD COLUMN review_url TEXT');
        }
        $this->pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uk_reviews_external_id ON reviews(external_id)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reviews_published ON reviews(is_published)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reviews_sort ON reviews(sort_order)');
        $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_reviews_reviewed_at ON reviews(reviewed_at)');
    }
}
