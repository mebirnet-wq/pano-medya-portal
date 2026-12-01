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

    public static function list_transactions() {
        self::verify_request();
        global $wpdb;
        $table = $wpdb->prefix . 'pmp_finance';
        $month = isset($_POST['month']) ? sanitize_text_field(wp_unslash($_POST['month'])) : current_time('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            wp_send_json_error(array('message' => 'Geçersiz dönem bilgisi.'), 400);
        }
        $start = $month . '-01';
        $end = date('Y-m-d', strtotime($start . ' +1 month'));
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT f.id, f.customer_id, f.event_id, f.direction, f.category, f.title, f.amount, f.transaction_date, f.payment_method, f.notes, c.couple_name, e.title AS event_title FROM {$table} f LEFT JOIN {$wpdb->prefix}pmp_customers c ON c.id=f.customer_id LEFT JOIN {$wpdb->prefix}pmp_events e ON e.id=f.event_id WHERE f.transaction_date >= %s AND f.transaction_date < %s ORDER BY f.transaction_date DESC, f.id DESC LIMIT 250",
            $start, $end
        ), ARRAY_A);
        $totals = $wpdb->get_row($wpdb->prepare(
            "SELECT COALESCE(SUM(CASE WHEN direction='income' THEN amount ELSE 0 END),0) AS income, COALESCE(SUM(CASE WHEN direction='expense' THEN amount ELSE 0 END),0) AS expense FROM {$table} WHERE transaction_date >= %s AND transaction_date < %s",
            $start, $end
        ), ARRAY_A);
        wp_send_json_success(array('transactions' => $rows ? $rows : array(), 'totals' => $totals ? $totals : array('income'=>0,'expense'=>0), 'month'=>$month));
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
