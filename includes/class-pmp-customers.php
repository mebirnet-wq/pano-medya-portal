<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Customers {
    public static function init() {
        add_action('wp_ajax_pmp_customers_list', array(__CLASS__, 'list_customers'));
        add_action('wp_ajax_pmp_customer_detail', array(__CLASS__, 'customer_detail'));
        add_action('wp_ajax_pmp_customer_save', array(__CLASS__, 'save_customer'));
        add_action('wp_ajax_pmp_customer_archive', array(__CLASS__, 'archive_customer'));
    }

    private static function verify_request() {
        if (!is_user_logged_in() || (!current_user_can('pmp_access_portal') && !current_user_can('manage_options'))) {
            wp_send_json_error(array('message' => 'Bu işlem için yetkiniz bulunmuyor.'), 403);
        }
        check_ajax_referer('pmp_calendar', 'nonce');
    }

    public static function list_customers() {
        self::verify_request();
        global $wpdb;
        $table = $wpdb->prefix . 'pmp_customers';
        $rows = $wpdb->get_results("SELECT id, couple_name, customer_type, full_name, company_name, tax_office, tax_number, bride_name, groom_name, phone, partner_phone, email, wedding_date, venue, package_name, contract_total, notes, status FROM {$table} WHERE status = 'active' ORDER BY updated_at DESC, id DESC LIMIT 500", ARRAY_A);
        wp_send_json_success(array('customers' => $rows ? $rows : array()));
    }


    public static function customer_detail() {
        self::verify_request();
        global $wpdb;
        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if (!$id) { wp_send_json_error(array('message'=>'Geçersiz müşteri kaydı.'),400); }
        $customer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}pmp_customers WHERE id=%d",$id),ARRAY_A);
        if (!$customer) { wp_send_json_error(array('message'=>'Müşteri kaydı bulunamadı.'),404); }
        $events = $wpdb->get_results($wpdb->prepare("SELECT id,title,event_type,starts_at,ends_at,venue,city,district,address,contact_name,contact_phone,status FROM {$wpdb->prefix}pmp_events WHERE customer_id=%d ORDER BY starts_at DESC LIMIT 100",$id),ARRAY_A);
        $transactions = $wpdb->get_results($wpdb->prepare("SELECT id,direction,category,title,amount,transaction_date,payment_method,notes FROM {$wpdb->prefix}pmp_finance WHERE customer_id=%d ORDER BY transaction_date DESC,id DESC LIMIT 100",$id),ARRAY_A);
        $files = $wpdb->get_results($wpdb->prepare("SELECT id,original_name,file_size,category,notes,created_at FROM {$wpdb->prefix}pmp_customer_files WHERE customer_id=%d ORDER BY created_at DESC,id DESC LIMIT 100",$id),ARRAY_A);
        $paid = (float)$wpdb->get_var($wpdb->prepare("SELECT COALESCE(SUM(amount),0) FROM {$wpdb->prefix}pmp_finance WHERE customer_id=%d AND direction='income' AND category='customer_payment'",$id));
        wp_send_json_success(array('customer'=>$customer,'events'=>$events?$events:array(),'transactions'=>$transactions?$transactions:array(),'files'=>$files?$files:array(),'paid'=>$paid,'balance'=>max(0,(float)$customer['contract_total']-$paid)));
    }

    public static function save_customer() {
        self::verify_request();
        global $wpdb;
        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $type = isset($_POST['customer_type']) && $_POST['customer_type'] === 'corporate' ? 'corporate' : 'individual';
        $full_name = isset($_POST['full_name']) ? sanitize_text_field(wp_unslash($_POST['full_name'])) : '';
        $company_name = isset($_POST['company_name']) ? sanitize_text_field(wp_unslash($_POST['company_name'])) : '';
        $tax_office = isset($_POST['tax_office']) ? sanitize_text_field(wp_unslash($_POST['tax_office'])) : '';
        $tax_number = isset($_POST['tax_number']) ? sanitize_text_field(wp_unslash($_POST['tax_number'])) : '';
        $contact_person = isset($_POST['contact_person']) ? sanitize_text_field(wp_unslash($_POST['contact_person'])) : '';
        $bride = isset($_POST['bride_name']) ? sanitize_text_field(wp_unslash($_POST['bride_name'])) : '';
        $groom = isset($_POST['groom_name']) ? sanitize_text_field(wp_unslash($_POST['groom_name'])) : '';
        $phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $partner_phone = isset($_POST['partner_phone']) ? sanitize_text_field(wp_unslash($_POST['partner_phone'])) : '';
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $legacy = $id ? $wpdb->get_row($wpdb->prepare("SELECT wedding_date, venue, package_name, contract_total FROM {$wpdb->prefix}pmp_customers WHERE id=%d", $id), ARRAY_A) : array();
        $wedding = isset($_POST['wedding_date']) ? sanitize_text_field(wp_unslash($_POST['wedding_date'])) : (!empty($legacy['wedding_date']) ? $legacy['wedding_date'] : '');
        $venue = isset($_POST['venue']) ? sanitize_text_field(wp_unslash($_POST['venue'])) : (!empty($legacy['venue']) ? $legacy['venue'] : '');
        $package = isset($_POST['package_name']) ? sanitize_text_field(wp_unslash($_POST['package_name'])) : (!empty($legacy['package_name']) ? $legacy['package_name'] : '');
        $total = isset($_POST['contract_total']) ? (float) str_replace(',', '.', sanitize_text_field(wp_unslash($_POST['contract_total']))) : (isset($legacy['contract_total']) ? (float) $legacy['contract_total'] : 0);
        $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
        if (($type === 'corporate' && $company_name === '') || ($type === 'individual' && $full_name === '' && $bride === '' && $groom === '')) {
            wp_send_json_error(array('message' => $type === 'corporate' ? 'Firma adı zorunludur.' : 'Müşteri adı zorunludur.'), 400);
        }
        if ($email !== '' && !is_email($email)) {
            wp_send_json_error(array('message' => 'E-posta adresi geçerli değil.'), 400);
        }
        if ($wedding !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $wedding)) {
            wp_send_json_error(array('message' => 'Düğün tarihi geçersiz.'), 400);
        }
        if ($total < 0 || $total > 999999999) {
            wp_send_json_error(array('message' => 'Sözleşme tutarı geçersiz.'), 400);
        }
        $couple = $type === 'corporate' ? $company_name : ($full_name !== '' ? $full_name : trim($bride . ($bride && $groom ? ' & ' : '') . $groom));
        $data = array(
            'couple_name' => $couple, 'customer_type' => $type, 'full_name' => $full_name, 'company_name' => $company_name, 'tax_office' => $tax_office, 'tax_number' => $tax_number, 'contact_person' => $contact_person, 'bride_name' => $type === 'individual' ? $bride : '', 'groom_name' => $type === 'individual' ? $groom : '',
            'phone' => $phone, 'partner_phone' => $partner_phone, 'email' => $email,
            'wedding_date' => $wedding !== '' ? $wedding : null, 'venue' => $venue,
            'package_name' => $package, 'contract_total' => $total, 'notes' => $notes,
            'updated_at' => current_time('mysql')
        );
        $formats = array('%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%s','%f','%s','%s');
        $table = $wpdb->prefix . 'pmp_customers';
        if ($id) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE id = %d AND status = 'active'", $id));
            if (!$exists) { wp_send_json_error(array('message' => 'Müşteri kaydı bulunamadı.'), 404); }
            $ok = $wpdb->update($table, $data, array('id' => $id), $formats, array('%d'));
        } else {
            $data['status'] = 'active';
            $data['created_by'] = get_current_user_id();
            $data['created_at'] = current_time('mysql');
            $ok = $wpdb->insert($table, $data, array_merge($formats, array('%s','%d','%s')));
            $id = (int) $wpdb->insert_id;
        }
        if ($ok === false) { wp_send_json_error(array('message' => 'Müşteri kaydı veritabanına yazılamadı.'), 500); }
        wp_send_json_success(array('id' => $id, 'message' => 'Müşteri kaydedildi.'));
    }

    public static function archive_customer() {
        self::verify_request();
        global $wpdb;
        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if (!$id) { wp_send_json_error(array('message' => 'Geçersiz müşteri kaydı.'), 400); }
        $table = $wpdb->prefix . 'pmp_customers';
        $updated = $wpdb->update($table, array('status' => 'archived', 'updated_at' => current_time('mysql')), array('id' => $id), array('%s','%s'), array('%d'));
        if (!$updated) { wp_send_json_error(array('message' => 'Müşteri bulunamadı veya arşivlenemedi.'), 404); }
        wp_send_json_success(array('message' => 'Müşteri arşive taşındı.'));
    }
}
