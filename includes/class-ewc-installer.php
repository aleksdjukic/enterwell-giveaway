<?php
if (!defined('ABSPATH')) exit;

class EWC_Installer {
    public static function activate(){
        global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $table = EWC_TABLE;
        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(50) NULL,
            city VARCHAR(120) NULL,
            receipt VARCHAR(120) NOT NULL,
            attachment_id BIGINT UNSIGNED NULL,
            ip VARCHAR(45) NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_email (email),
            UNIQUE KEY uniq_receipt (receipt),
            KEY idx_created (created_at)
        ) {$charset};";
        dbDelta($sql);
    }
}
