<?php
/**
 * Pembaruan struktur database otomatis untuk instalasi lama.
 * Versi skema disimpan di tabel settings (schema_version).
 * Instalasi baru langsung memakai versi terbaru dari install/schema.sql.
 */

define('SCHEMA_VERSION', 2);

function run_migrations()
{
    $current = (int) setting('schema_version', 1);
    if ($current >= SCHEMA_VERSION) {
        return;
    }
    $migrations = [
        // v1.1.0: pendaftaran siswa baru perlu persetujuan admin
        2 => function () {
            $cols = array_column(db_all('SHOW COLUMNS FROM users'), 'Field');
            $add = [
                'approval_status' => "VARCHAR(10) NOT NULL DEFAULT 'approved' AFTER `is_active`",
                'registration_note' => 'VARCHAR(255) NULL AFTER `approval_status`',
                'reviewed_by' => 'INT UNSIGNED NULL AFTER `registration_note`',
                'reviewed_at' => 'DATETIME NULL AFTER `reviewed_by`',
                'reject_reason' => 'VARCHAR(255) NULL AFTER `reviewed_at`',
            ];
            foreach ($add as $col => $def) {
                if (!in_array($col, $cols, true)) {
                    db()->exec("ALTER TABLE users ADD COLUMN `$col` $def");
                }
            }
            if (!db_val("SHOW INDEX FROM users WHERE Key_name = 'idx_users_approval'")) {
                db()->exec('ALTER TABLE users ADD KEY `idx_users_approval` (`approval_status`)');
            }
        },
    ];
    foreach ($migrations as $version => $migrate) {
        if ($version > $current) {
            $migrate();
            setting_save('schema_version', (string) $version);
        }
    }
    settings_all(true);
}
