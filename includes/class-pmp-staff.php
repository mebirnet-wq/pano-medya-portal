<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Staff {
    public static function init() {
        add_action('wp_ajax_pmp_staff_list', array(__CLASS__, 'list_staff'));
        add_action('wp_ajax_pmp_staff_save', array(__CLASS__, 'save_staff'));
        add_action('wp_ajax_pmp_staff_toggle', array(__CLASS__, 'toggle_staff'));
    }
    private static function verify_request() {
        if (!is_user_logged_in() || (!current_user_can('pmp_access_portal') && !current_user_can('manage_options'))) {
            wp_send_json_error(array('message'=>'Bu işlem için yetkiniz bulunmuyor.'),403);
        }
        check_ajax_referer('pmp_calendar','nonce');
    }
    public static function list_staff() {
        self::verify_request();
        global $wpdb;
        $rows=$wpdb->get_results("SELECT id, full_name, phone, staff_role, payment_type, active, notes FROM {$wpdb->prefix}pmp_staff ORDER BY active DESC, full_name ASC LIMIT 300",ARRAY_A);
        wp_send_json_success(array('staff'=>$rows?$rows:array()));
    }
    public static function save_staff() {
        self::verify_request();
        global $wpdb;
        $id=isset($_POST['id'])?absint($_POST['id']):0;
        $name=isset($_POST['full_name'])?sanitize_text_field(wp_unslash($_POST['full_name'])):'';
        $phone=isset($_POST['phone'])?sanitize_text_field(wp_unslash($_POST['phone'])):'';
        $role=isset($_POST['staff_role'])?sanitize_key(wp_unslash($_POST['staff_role'])):'external';
        $payment=isset($_POST['payment_type'])?sanitize_key(wp_unslash($_POST['payment_type'])):'per_job';
        $notes=isset($_POST['notes'])?sanitize_textarea_field(wp_unslash($_POST['notes'])):'';
        $roles=array('photographer','cameraman','sales','office','accounting','editor','external','other');
        $payments=array('per_job','monthly','commission','daily');
        if($name===''||!in_array($role,$roles,true)||!in_array($payment,$payments,true)){
            wp_send_json_error(array('message'=>'Personel adı, görev türü ve ödeme tipi geçerli olmalıdır.'),400);
        }
        $data=array('full_name'=>$name,'phone'=>$phone,'staff_role'=>$role,'payment_type'=>$payment,'notes'=>$notes);
        if($id){
            $exists=$wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}pmp_staff WHERE id=%d",$id));
            if(!$exists){wp_send_json_error(array('message'=>'Personel kaydı bulunamadı.'),404);}
            $ok=$wpdb->update($wpdb->prefix.'pmp_staff',$data,array('id'=>$id),array('%s','%s','%s','%s','%s'),array('%d'));
        }else{
            $data['active']=1;$data['created_at']=current_time('mysql');
            $ok=$wpdb->insert($wpdb->prefix.'pmp_staff',$data,array('%s','%s','%s','%s','%s','%d','%s'));
            $id=(int)$wpdb->insert_id;
        }
        if($ok===false){wp_send_json_error(array('message'=>'Personel kaydedilemedi.'),500);}
        wp_send_json_success(array('id'=>$id,'message'=>'Personel kaydı kaydedildi.'));
    }
    public static function toggle_staff() {
        self::verify_request();
        global $wpdb;
        $id=isset($_POST['id'])?absint($_POST['id']):0;
        $active=isset($_POST['active'])?absint($_POST['active']):0;
        if(!$id){wp_send_json_error(array('message'=>'Geçersiz personel kaydı.'),400);}
        $ok=$wpdb->update($wpdb->prefix.'pmp_staff',array('active'=>$active?1:0),array('id'=>$id),array('%d'),array('%d'));
        if($ok===false||$ok===0){wp_send_json_error(array('message'=>'Personel durumu güncellenemedi.'),404);}
        wp_send_json_success(array('message'=>$active?'Personel aktif edildi.':'Personel pasife alındı.'));
    }
}
