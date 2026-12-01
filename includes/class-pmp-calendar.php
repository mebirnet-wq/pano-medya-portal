<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Calendar {
    public static function init() {
        add_action('wp_ajax_pmp_events_list', array(__CLASS__, 'list_events'));
        add_action('wp_ajax_pmp_event_options', array(__CLASS__, 'event_options'));
        add_action('wp_ajax_pmp_event_detail', array(__CLASS__, 'event_detail'));
        add_action('wp_ajax_pmp_event_save', array(__CLASS__, 'save_event'));
        add_action('wp_ajax_pmp_event_delete', array(__CLASS__, 'delete_event'));
    }

    private static function allowed() {
        return is_user_logged_in() && (current_user_can('pmp_access_portal') || current_user_can('manage_options'));
    }

    private static function verify_request() {
        if (!self::allowed()) {
            wp_send_json_error(array('message' => 'Bu işlem için yetkiniz bulunmuyor.'), 403);
        }
        check_ajax_referer('pmp_calendar', 'nonce');
    }

    public static function list_events() {
        self::verify_request();
        global $wpdb;
        $month = isset($_POST['month']) ? sanitize_text_field(wp_unslash($_POST['month'])) : '';
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            wp_send_json_error(array('message' => 'Geçersiz ay bilgisi.'), 400);
        }
        $start = $month . '-01 00:00:00';
        $end = gmdate('Y-m-d H:i:s', strtotime($start . ' +1 month'));
        $table = $wpdb->prefix . 'pmp_events';
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT e.id, e.customer_id, e.salon_id, e.linked_event_id, e.title, e.event_type, e.contract_total, e.salon_digital_fee, e.starts_at, e.ends_at, e.venue, e.city, e.district, e.address, e.contact_name, e.contact_phone, e.status, c.couple_name FROM {$table} e LEFT JOIN {$wpdb->prefix}pmp_customers c ON c.id=e.customer_id WHERE e.starts_at >= %s AND e.starts_at < %s ORDER BY e.starts_at ASC",
            $start, $end
        ), ARRAY_A);
        wp_send_json_success(array('events' => $rows ? $rows : array()));
    }

    public static function event_options() {
        self::verify_request();
        global $wpdb;
        $rows = $wpdb->get_results("SELECT id,title,event_type,starts_at,venue,city,district FROM {$wpdb->prefix}pmp_events ORDER BY starts_at DESC LIMIT 500", ARRAY_A);
        wp_send_json_success(array('events' => $rows ? $rows : array()));
    }


    public static function event_detail() {
        self::verify_request();
        global $wpdb;
        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if (!$id) { wp_send_json_error(array('message' => 'Geçersiz organizasyon.'), 400); }
        $events = $wpdb->prefix . 'pmp_events';
        $event = $wpdb->get_row($wpdb->prepare(
            "SELECT e.*, c.couple_name, c.phone AS customer_phone, c.partner_phone AS customer_partner_phone FROM {$events} e LEFT JOIN {$wpdb->prefix}pmp_customers c ON c.id=e.customer_id WHERE e.id=%d", $id
        ), ARRAY_A);
        if (!$event) { wp_send_json_error(array('message' => 'Organizasyon bulunamadı.'), 404); }
        $assignments = $wpdb->get_results($wpdb->prepare(
            "SELECT a.id,a.staff_id,a.agreed_payment,a.payment_status,a.notes,s.full_name,s.staff_role,s.phone FROM {$wpdb->prefix}pmp_assignments a INNER JOIN {$wpdb->prefix}pmp_staff s ON s.id=a.staff_id WHERE a.event_id=%d ORDER BY s.full_name ASC", $id
        ), ARRAY_A);
        $transactions = $wpdb->get_results($wpdb->prepare(
            "SELECT id,direction,category,title,amount,transaction_date,payment_method,notes FROM {$wpdb->prefix}pmp_finance WHERE event_id=%d ORDER BY transaction_date DESC,id DESC LIMIT 300", $id
        ), ARRAY_A);
        $totals = $wpdb->get_row($wpdb->prepare(
            "SELECT COALESCE(SUM(CASE WHEN direction='income' THEN amount ELSE 0 END),0) AS income, COALESCE(SUM(CASE WHEN direction='expense' THEN amount ELSE 0 END),0) AS expense FROM {$wpdb->prefix}pmp_finance WHERE event_id=%d", $id
        ), ARRAY_A);
        $paid_staff = $wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(agreed_payment),0) FROM {$wpdb->prefix}pmp_assignments WHERE event_id=%d AND payment_status='paid'", $id));
        $pending_staff = $wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(agreed_payment),0) FROM {$wpdb->prefix}pmp_assignments WHERE event_id=%d AND payment_status<>'paid'", $id));
        wp_send_json_success(array(
            'event'=>$event, 'assignments'=>$assignments ? $assignments : array(),
            'transactions'=>$transactions ? $transactions : array(),
            'totals'=>array('contract_total'=>(float)$event['contract_total'],'received'=>(float)$totals['income'],'balance'=>max(0,(float)$event['contract_total']-(float)$totals['income']),'income'=>(float)$totals['income'],'expense'=>(float)$totals['expense'],'net'=>(float)$totals['income']-(float)$totals['expense'],'staff_paid'=>(float)$paid_staff,'staff_pending'=>(float)$pending_staff,'projected_net'=>(float)$totals['income']-(float)$totals['expense']-(float)$pending_staff)
        ));
    }

    public static function save_event() {
        self::verify_request();
        global $wpdb;
        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $type = isset($_POST['event_type']) ? sanitize_key(wp_unslash($_POST['event_type'])) : 'meeting';
        $starts = isset($_POST['starts_at']) ? sanitize_text_field(wp_unslash($_POST['starts_at'])) : '';
        $ends = isset($_POST['ends_at']) ? sanitize_text_field(wp_unslash($_POST['ends_at'])) : '';
        $venue = isset($_POST['venue']) ? sanitize_text_field(wp_unslash($_POST['venue'])) : '';
        $city = isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '';
        $district = isset($_POST['district']) ? sanitize_text_field(wp_unslash($_POST['district'])) : '';
        $address = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : '';
        $contact_name = isset($_POST['contact_name']) ? sanitize_text_field(wp_unslash($_POST['contact_name'])) : '';
        $contact_phone = isset($_POST['contact_phone']) ? sanitize_text_field(wp_unslash($_POST['contact_phone'])) : '';
        $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
        $contract_raw = isset($_POST['contract_total']) ? str_replace(',', '.', sanitize_text_field(wp_unslash($_POST['contract_total']))) : '0';
        $contract_total = is_numeric($contract_raw) ? (float) $contract_raw : 0;
        $digital_raw = isset($_POST['salon_digital_fee']) ? str_replace(',', '.', sanitize_text_field(wp_unslash($_POST['salon_digital_fee']))) : '0';
        $salon_digital_fee = is_numeric($digital_raw) ? (float) $digital_raw : 0;
        $deposit_raw = isset($_POST['initial_deposit']) ? str_replace(',', '.', sanitize_text_field(wp_unslash($_POST['initial_deposit']))) : '0';
        $initial_deposit = is_numeric($deposit_raw) ? (float) $deposit_raw : 0;
        $customer_id = isset($_POST['customer_id']) ? absint($_POST['customer_id']) : 0;
        $salon_id = isset($_POST['salon_id']) ? absint($_POST['salon_id']) : 0;
        $allowed_types = array('wedding','salon_org','shoot','outdoor','salon','clip','delivery','meeting','payment','other');
        if ($title === '' || !preg_match('/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/', $starts) || !in_array($type, $allowed_types, true) || $contract_total < 0 || $initial_deposit < 0 || $salon_digital_fee < 0 || $contract_total > 999999999 || $initial_deposit > 999999999 || $salon_digital_fee > 999999999 || ($contract_total > 0 && $initial_deposit > $contract_total)) {
            wp_send_json_error(array('message' => 'Başlık, geçerli tarih ve etkinlik türü zorunludur.'), 400);
        }
        $start_mysql = str_replace('T', ' ', $starts) . ':00';
        $end_mysql = null;
        if ($ends !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $ends) || $ends < $starts) {
                wp_send_json_error(array('message' => 'Bitiş tarihi başlangıç tarihinden önce olamaz.'), 400);
            }
            $end_mysql = str_replace('T', ' ', $ends) . ':00';
        }
        if ($salon_id) {
            $valid_salon = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}pmp_salons WHERE id=%d AND active=1", $salon_id));
            if (!$valid_salon) { wp_send_json_error(array('message' => 'Seçilen salon bulunamadı veya pasif.'), 400); }
        }
        if ($type === 'salon_org' && !$salon_id) { wp_send_json_error(array('message' => 'Salon organizasyonu için salon seçmelisiniz.'), 400); }
        $conflict_override = !empty($_POST['conflict_override']) ? 1 : 0;
        if ($type === 'salon_org' && $salon_id) {
            $conflict_end_mysql = $end_mysql ? $end_mysql : date('Y-m-d H:i:s', strtotime($start_mysql . ' +2 hours'));
            $event_id_for_check = isset($_POST['id']) ? absint($_POST['id']) : 0;
            $salon_conflict = $wpdb->get_row($wpdb->prepare(
                "SELECT id,title,starts_at,ends_at FROM {$wpdb->prefix}pmp_events WHERE salon_id=%d AND event_type='salon_org' AND id<>%d AND starts_at < %s AND COALESCE(ends_at,DATE_ADD(starts_at,INTERVAL 2 HOUR)) > %s LIMIT 1",
                $salon_id, $event_id_for_check, $conflict_end_mysql, $start_mysql
            ), ARRAY_A);
            if ($salon_conflict && (!$conflict_override || !current_user_can('manage_options'))) {
                wp_send_json_error(array('message'=>'Bu salonda seçilen saatlerle çakışan başka bir organizasyon var: '.$salon_conflict['title'].' ('.mysql2date('d.m.Y H:i', $salon_conflict['starts_at']).'). Yetkili kullanıcı onayı gerekir.'),409);
            }
        }
        if ($customer_id) {
            $customer_table = $wpdb->prefix . 'pmp_customers';
            $valid_customer = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$customer_table} WHERE id = %d AND status = 'active'", $customer_id));
            if (!$valid_customer) {
                wp_send_json_error(array('message' => 'Seçilen müşteri bulunamadı veya arşivlenmiş.'), 400);
            }
        }
        $table = $wpdb->prefix . 'pmp_events';
        $event_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $record = array(
            'customer_id' => $customer_id,
            'title' => $title,
            'event_type' => $type,
            'salon_id' => $salon_id,
            'contract_total' => $contract_total,
            'salon_digital_fee' => $salon_digital_fee,
            'starts_at' => $start_mysql,
            'ends_at' => $end_mysql,
            'venue' => $venue,
            'city' => $city,
            'district' => $district,
            'address' => $address,
            'contact_name' => $contact_name,
            'contact_phone' => $contact_phone,
            'notes' => $notes,
            'status' => 'planned',
            'created_by' => get_current_user_id(),
            'created_at' => current_time('mysql')
        );
        if ($event_id) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE id=%d", $event_id));
            if (!$exists) { wp_send_json_error(array('message' => 'Organizasyon kaydı bulunamadı.'), 404); }
            unset($record['created_by'], $record['created_at']);
            $ok = $wpdb->update($table, $record, array('id' => $event_id));
            $saved_id = $event_id;
            $success_message = 'Organizasyon bilgileri güncellendi.';
        } else {
            $record['status'] = 'planned';
            $record['created_by'] = get_current_user_id();
            $record['created_at'] = current_time('mysql');
            $ok = $wpdb->insert($table, $record);
            $saved_id = (int) $wpdb->insert_id;
            $success_message = 'Organizasyon takvime eklendi.';
            if ($initial_deposit > 0 && $ok !== false && $saved_id > 0) {
                $deposit_ok = $wpdb->insert($wpdb->prefix . 'pmp_finance', array(
                    'customer_id' => $customer_id, 'event_id' => $saved_id, 'direction' => 'income',
                    'category' => 'customer_payment', 'title' => 'Organizasyon kaporası', 'amount' => $initial_deposit,
                    'transaction_date' => current_time('Y-m-d'), 'payment_method' => 'cash', 'notes' => 'Organizasyon oluşturulurken girilen kapora.',
                    'created_by' => get_current_user_id(), 'created_at' => current_time('mysql')
                ));
                if (!$deposit_ok) { wp_send_json_error(array('message' => 'Organizasyon kaydedildi ancak kapora kaydı oluşturulamadı. Organizasyon dosyasından tekrar tahsilat ekleyebilirsiniz.'), 500); }
            }
        }
        if ($ok === false || (!$event_id && !$ok)) {
            wp_send_json_error(array('message' => 'Kayıt veritabanına yazılamadı.'), 500);
        }
        wp_send_json_success(array('id' => $saved_id, 'message' => $success_message));
    }

    public static function delete_event() {
        self::verify_request();
        global $wpdb;
        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if (!$id) { wp_send_json_error(array('message' => 'Geçersiz kayıt.'), 400); }
        $deleted = $wpdb->delete($wpdb->prefix . 'pmp_events', array('id' => $id), array('%d'));
        if (!$deleted) { wp_send_json_error(array('message' => 'Kayıt bulunamadı veya silinemedi.'), 404); }
        wp_send_json_success(array('message' => 'Etkinlik silindi.'));
    }
}
