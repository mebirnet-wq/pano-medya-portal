<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Finance {
    public static function init() {
        add_action('wp_ajax_pmp_finance_list', array(__CLASS__, 'list_transactions'));
        add_action('wp_ajax_pmp_finance_save', array(__CLASS__, 'save_transaction'));
    }

    private static function verify_request() {
        if (!is_user_logged_in() || (!current_user_can('pmp_access_portal') && !current_user_can('manage_options'))) {
            wp_send_json_error(array('message' => 'Bu işlem için yetkiniz bulunmuyor.'), 403);
        }
        check_ajax_referer('pmp_calendar', 'nonce');
    }

    private static function period_range($period) {
        $today = current_time('Y-m-d');
        if ($period === 'all') {
            return array('start' => '2000-01-01', 'end' => date('Y-m-d', strtotime($today . ' +1 day')), 'label' => 'Tüm zamanlar');
        }
        if (preg_match('/^\d{4}$/', $period)) {
            $year = (int) $period;
            if ($year < 2000 || $year > 2100) { return false; }
            return array('start' => sprintf('%04d-01-01', $year), 'end' => sprintf('%04d-01-01', $year + 1), 'label' => (string) $year);
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) { return false; }
        $parts = explode('-', $period);
        if ((int) $parts[1] < 1 || (int) $parts[1] > 12) { return false; }
        $start = $period . '-01';
        return array('start' => $start, 'end' => date('Y-m-d', strtotime($start . ' +1 month')), 'label' => $period);
    }

    public static function list_transactions() {
        self::verify_request();
        global $wpdb;
        $finance = $wpdb->prefix . 'pmp_finance';
        $customers = $wpdb->prefix . 'pmp_customers';
        $events = $wpdb->prefix . 'pmp_events';
        $assignments = $wpdb->prefix . 'pmp_assignments';
        $staff = $wpdb->prefix . 'pmp_staff';

        $period = isset($_POST['month']) ? sanitize_text_field(wp_unslash($_POST['month'])) : current_time('Y-m');
        $range = self::period_range($period);
        if (!$range) { wp_send_json_error(array('message' => 'Geçersiz raporlama dönemi.'), 400); }

        $direction = isset($_POST['direction']) ? sanitize_key(wp_unslash($_POST['direction'])) : 'all';
        if (!in_array($direction, array('all', 'income', 'expense'), true)) { $direction = 'all'; }
        $where_direction = $direction === 'all' ? '' : $wpdb->prepare(' AND f.direction=%s', $direction);

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT f.id, f.customer_id, f.event_id, f.assignment_id, f.direction, f.category, f.title, f.amount, f.transaction_date, f.payment_method, f.notes, c.couple_name, e.title AS event_title FROM {$finance} f LEFT JOIN {$customers} c ON c.id=f.customer_id LEFT JOIN {$events} e ON e.id=f.event_id WHERE f.transaction_date >= %s AND f.transaction_date < %s {$where_direction} ORDER BY f.transaction_date DESC, f.id DESC LIMIT 500",
            $range['start'], $range['end']
        ), ARRAY_A);

        $totals = $wpdb->get_row($wpdb->prepare(
            "SELECT COALESCE(SUM(CASE WHEN direction='income' THEN amount ELSE 0 END),0) AS income, COALESCE(SUM(CASE WHEN direction='expense' THEN amount ELSE 0 END),0) AS expense, COUNT(*) AS transaction_count FROM {$finance} WHERE transaction_date >= %s AND transaction_date < %s",
            $range['start'], $range['end']
        ), ARRAY_A);

        $receivable = $wpdb->get_row(
            "SELECT COALESCE(SUM(GREATEST(c.contract_total - COALESCE(p.paid,0),0)),0) AS total, COUNT(*) AS customer_count
             FROM {$customers} c
             LEFT JOIN (SELECT customer_id,SUM(amount) AS paid FROM {$finance} WHERE direction='income' AND category='customer_payment' GROUP BY customer_id) p ON p.customer_id=c.id
             WHERE c.status='active' AND c.contract_total > 0",
            ARRAY_A
        );

        $receivables = $wpdb->get_results(
            "SELECT c.id,c.couple_name,c.phone,c.contract_total,COALESCE(p.paid,0) AS paid,GREATEST(c.contract_total-COALESCE(p.paid,0),0) AS balance
             FROM {$customers} c
             LEFT JOIN (SELECT customer_id,SUM(amount) AS paid FROM {$finance} WHERE direction='income' AND category='customer_payment' GROUP BY customer_id) p ON p.customer_id=c.id
             WHERE c.status='active' AND c.contract_total > COALESCE(p.paid,0)
             ORDER BY balance DESC,c.couple_name ASC LIMIT 100",
            ARRAY_A
        );

        $pending = $wpdb->get_row(
            "SELECT COALESCE(SUM(a.agreed_payment),0) AS total, COUNT(*) AS count
             FROM {$assignments} a WHERE a.payment_status='pending'",
            ARRAY_A
        );

        $pending_rows = $wpdb->get_results(
            "SELECT a.id,a.agreed_payment,e.title AS event_title,e.starts_at,s.full_name,s.staff_role
             FROM {$assignments} a
             INNER JOIN {$events} e ON e.id=a.event_id
             INNER JOIN {$staff} s ON s.id=a.staff_id
             WHERE a.payment_status='pending'
             ORDER BY e.starts_at DESC,a.id DESC LIMIT 100",
            ARRAY_A
        );

        $methods = $wpdb->get_results($wpdb->prepare(
            "SELECT payment_method,COALESCE(SUM(CASE WHEN direction='income' THEN amount ELSE 0 END),0) AS income,COALESCE(SUM(CASE WHEN direction='expense' THEN amount ELSE 0 END),0) AS expense
             FROM {$finance} WHERE transaction_date >= %s AND transaction_date < %s GROUP BY payment_method ORDER BY payment_method ASC",
            $range['start'], $range['end']
        ), ARRAY_A);

        wp_send_json_success(array(
            'transactions' => $rows ? $rows : array(),
            'totals' => $totals ? $totals : array('income'=>0,'expense'=>0,'transaction_count'=>0),
            'receivable' => $receivable ? $receivable : array('total'=>0,'customer_count'=>0),
            'receivables' => $receivables ? $receivables : array(),
            'pending_staff' => $pending ? $pending : array('total'=>0,'count'=>0),
            'pending_assignments' => $pending_rows ? $pending_rows : array(),
            'payment_methods' => $methods ? $methods : array(),
            'period' => $period,
            'period_label' => $range['label'],
            'direction' => $direction
        ));
    }

    public static function save_transaction() {
        self::verify_request();
        global $wpdb;
        $direction = isset($_POST['direction']) ? sanitize_key(wp_unslash($_POST['direction'])) : '';
        $category = isset($_POST['category']) ? sanitize_key(wp_unslash($_POST['category'])) : 'other';
        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $amount_raw = isset($_POST['amount']) ? str_replace(',', '.', sanitize_text_field(wp_unslash($_POST['amount']))) : '';
        $amount = is_numeric($amount_raw) ? (float) $amount_raw : 0;
        $date = isset($_POST['transaction_date']) ? sanitize_text_field(wp_unslash($_POST['transaction_date'])) : '';
        $method = isset($_POST['payment_method']) ? sanitize_key(wp_unslash($_POST['payment_method'])) : 'cash';
        $customer_id = isset($_POST['customer_id']) ? absint($_POST['customer_id']) : 0;
        $event_id = isset($_POST['event_id']) ? absint($_POST['event_id']) : 0;
        $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
        $categories = array('customer_payment','print','staff','travel','accommodation','food','salon','equipment','rent','marketing','other');
        $methods = array('cash','bank','card','transfer','other');
        if (!in_array($direction, array('income','expense'), true) || !in_array($category, $categories, true) || !in_array($method, $methods, true) || $title === '' || $amount <= 0 || $amount > 999999999 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            wp_send_json_error(array('message' => 'İşlem türü, açıklama, tutar ve geçerli tarih zorunludur.'), 400);
        }
        $parts = explode('-', $date);
        if (count($parts) !== 3 || !checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])) {
            wp_send_json_error(array('message' => 'İşlem tarihi geçerli değil.'), 400);
        }
        if ($customer_id) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}pmp_customers WHERE id=%d", $customer_id));
            if (!$exists) { wp_send_json_error(array('message' => 'Seçilen müşteri bulunamadı.'), 404); }
        }
        if ($event_id) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}pmp_events WHERE id=%d", $event_id));
            if (!$exists) { wp_send_json_error(array('message' => 'Seçilen etkinlik bulunamadı.'), 404); }
        }
        if ($direction === 'income' && $category === 'customer_payment' && !$customer_id) {
            wp_send_json_error(array('message' => 'Müşteri tahsilatını cari hesaba işlemek için müşteri seçilmelidir.'), 400);
        }
        $ok = $wpdb->insert($wpdb->prefix . 'pmp_finance', array(
            'customer_id'=>$customer_id, 'event_id'=>$event_id, 'direction'=>$direction,
            'category'=>$category, 'title'=>$title, 'amount'=>$amount,
            'transaction_date'=>$date, 'payment_method'=>$method, 'notes'=>$notes,
            'created_by'=>get_current_user_id(), 'created_at'=>current_time('mysql')
        ), array('%d','%d','%s','%s','%s','%f','%s','%s','%s','%d','%s'));
        if (!$ok) { wp_send_json_error(array('message'=>'Finans kaydı kaydedilemedi.'), 500); }
        wp_send_json_success(array('id'=>(int)$wpdb->insert_id, 'message'=>'Finans kaydı oluşturuldu.'));
    }
}
