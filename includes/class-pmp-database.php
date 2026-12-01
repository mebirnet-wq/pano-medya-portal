<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Database {
    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $collate = $wpdb->get_charset_collate();
        $p = $wpdb->prefix . 'pmp_';
        $sql = array();
        $sql[] = "CREATE TABLE {$p}customers (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            couple_name VARCHAR(190) NOT NULL,
            customer_type VARCHAR(20) NOT NULL DEFAULT 'individual',
            full_name VARCHAR(190) NOT NULL DEFAULT '',
            company_name VARCHAR(190) NOT NULL DEFAULT '',
            tax_office VARCHAR(120) NOT NULL DEFAULT '',
            tax_number VARCHAR(40) NOT NULL DEFAULT '',
            contact_person VARCHAR(190) NOT NULL DEFAULT '',
            bride_name VARCHAR(100) NOT NULL DEFAULT '',
            groom_name VARCHAR(100) NOT NULL DEFAULT '',
            phone VARCHAR(40) NOT NULL DEFAULT '',
            partner_phone VARCHAR(40) NOT NULL DEFAULT '',
            email VARCHAR(190) NOT NULL DEFAULT '',
            wedding_date DATE NULL,
            venue VARCHAR(190) NOT NULL DEFAULT '',
            package_name VARCHAR(190) NOT NULL DEFAULT '',
            contract_total DECIMAL(12,2) NOT NULL DEFAULT 0,
            notes LONGTEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY wedding_date (wedding_date),
            KEY status (status)
        ) {$collate};";
        $sql[] = "CREATE TABLE {$p}salons (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            contact_name VARCHAR(190) NOT NULL DEFAULT '',
            phone VARCHAR(40) NOT NULL DEFAULT '',
            address TEXT NULL,
            city VARCHAR(100) NOT NULL DEFAULT '',
            district VARCHAR(100) NOT NULL DEFAULT '',
            day_start TIME NOT NULL DEFAULT '13:00:00',
            day_end TIME NOT NULL DEFAULT '17:00:00',
            evening_start TIME NOT NULL DEFAULT '17:00:00',
            evening_end TIME NOT NULL DEFAULT '23:00:00',
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY active (active)
        ) {$collate};";
        $sql[] = "CREATE TABLE {$p}events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            title VARCHAR(190) NOT NULL,
            event_type VARCHAR(40) NOT NULL DEFAULT 'meeting',
            contract_total DECIMAL(12,2) NOT NULL DEFAULT 0,
            salon_digital_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
            salon_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            linked_event_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            conflict_override TINYINT(1) NOT NULL DEFAULT 0,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NULL,
            venue VARCHAR(190) NOT NULL DEFAULT '',
            city VARCHAR(100) NOT NULL DEFAULT '',
            district VARCHAR(100) NOT NULL DEFAULT '',
            address TEXT NULL,
            contact_name VARCHAR(190) NOT NULL DEFAULT '',
            contact_phone VARCHAR(40) NOT NULL DEFAULT '',
            notes LONGTEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'planned',
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY starts_at (starts_at),
            KEY customer_id (customer_id),
            KEY event_type (event_type)
        ) {$collate};";
        $sql[] = "CREATE TABLE {$p}finance (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            customer_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            event_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            assignment_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            direction VARCHAR(10) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'other',
            title VARCHAR(190) NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            transaction_date DATE NOT NULL,
            payment_method VARCHAR(30) NOT NULL DEFAULT 'cash',
            notes TEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY transaction_date (transaction_date),
            KEY customer_id (customer_id),
            KEY assignment_id (assignment_id),
            KEY direction (direction)
        ) {$collate};";
        $sql[] = "CREATE TABLE {$p}staff (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            full_name VARCHAR(190) NOT NULL,
            phone VARCHAR(40) NOT NULL DEFAULT '',
            staff_role VARCHAR(40) NOT NULL DEFAULT 'external',
            payment_type VARCHAR(30) NOT NULL DEFAULT 'per_job',
            active TINYINT(1) NOT NULL DEFAULT 1,
            notes TEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY active (active)
        ) {$collate};";
        $sql[] = "CREATE TABLE {$p}assignments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id BIGINT UNSIGNED NOT NULL,
            staff_id BIGINT UNSIGNED NOT NULL,
            agreed_payment DECIMAL(12,2) NOT NULL DEFAULT 0,
            payment_status VARCHAR(20) NOT NULL DEFAULT 'pending',
            notes TEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY event_id (event_id),
            KEY staff_id (staff_id)
        ) {$collate};";
        $sql[] = "CREATE TABLE {$p}customer_files (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            customer_id BIGINT UNSIGNED NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(100) NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
            category VARCHAR(30) NOT NULL DEFAULT 'other',
            notes TEXT NULL,
            uploaded_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY customer_id (customer_id),
            KEY category (category)
        ) {$collate};";
        foreach ($sql as $statement) { dbDelta($statement); }
        update_option('pmp_db_version', PMP_VERSION);
    }
}
