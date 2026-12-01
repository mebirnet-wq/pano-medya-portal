<?php
if (!defined('ABSPATH')) { exit; }
final class PMP_Salons {
    public static function init() {
        add_action('wp_ajax_pmp_salons_list', array(__CLASS__, 'list_salons'));
        add_action('wp_ajax_pmp_salon_save', array(__CLASS__, 'save_salon'));
        add_action('wp_ajax_pmp_salon_toggle', array(__CLASS__, 'toggle_salon'));
    }
    private static function verify() {
        if (!is_user_logged_in() || (!current_user_can('pmp_access_portal') && !current_user_can('manage_options'))) { wp_send_json_error(array('message'=>'Bu işlem için yetkiniz bulunmuyor.'),403); }
        check_ajax_referer('pmp_calendar','nonce');
    }
    public static function list_salons() {
        self::verify(); global $wpdb;
        $rows=$wpdb->get_results("SELECT * FROM {$wpdb->prefix}pmp_salons ORDER BY active DESC,name ASC LIMIT 200",ARRAY_A);
        wp_send_json_success(array('salons'=>$rows?$rows:array()));
    }
    public static function save_salon() {
        self::verify(); global $wpdb;
        $id=isset($_POST['id'])?absint($_POST['id']):0;
        $name=isset($_POST['name'])?sanitize_text_field(wp_unslash($_POST['name'])):'';
        $times=array();
        foreach(array('day_start'=>'13:00','day_end'=>'17:00','evening_start'=>'17:00','evening_end'=>'23:00') as $key=>$default){
            $value=isset($_POST[$key])?sanitize_text_field(wp_unslash($_POST[$key])):$default;
            if(!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/',$value)){wp_send_json_error(array('message'=>'Saatler HH:MM biçiminde olmalıdır.'),400);}
            $times[$key]=$value;
        }
        if($name===''||$times['day_start'] >= $times['day_end']||$times['day_end'] > $times['evening_start']||$times['evening_start'] >= $times['evening_end']){wp_send_json_error(array('message'=>'Salon adı ve çakışmayan gündüz/akşam saatleri girilmelidir.'),400);}
        $data=array(
            'name'=>$name,
            'contact_name'=>isset($_POST['contact_name'])?sanitize_text_field(wp_unslash($_POST['contact_name'])):'',
            'phone'=>isset($_POST['phone'])?sanitize_text_field(wp_unslash($_POST['phone'])):'',
            'address'=>isset($_POST['address'])?sanitize_textarea_field(wp_unslash($_POST['address'])):'',
            'city'=>isset($_POST['city'])?sanitize_text_field(wp_unslash($_POST['city'])):'',
            'district'=>isset($_POST['district'])?sanitize_text_field(wp_unslash($_POST['district'])):'',
            'day_start'=>$times['day_start'].':00','day_end'=>$times['day_end'].':00',
            'evening_start'=>$times['evening_start'].':00','evening_end'=>$times['evening_end'].':00'
        );
        if($id){$ok=$wpdb->update($wpdb->prefix.'pmp_salons',$data,array('id'=>$id));}
        else{$data['active']=1;$data['created_at']=current_time('mysql');$ok=$wpdb->insert($wpdb->prefix.'pmp_salons',$data);}
        if($ok===false){wp_send_json_error(array('message'=>'Salon kaydı yazılamadı.'),500);}
        wp_send_json_success(array('message'=>'Salon bilgileri kaydedildi.'));
    }
    public static function toggle_salon() {
        self::verify(); global $wpdb;
        $id=isset($_POST['id'])?absint($_POST['id']):0;$active=!empty($_POST['active'])?1:0;
        if(!$id){wp_send_json_error(array('message'=>'Geçersiz salon.'),400);}
        $ok=$wpdb->update($wpdb->prefix.'pmp_salons',array('active'=>$active),array('id'=>$id));
        if($ok===false){wp_send_json_error(array('message'=>'Salon durumu güncellenemedi.'),500);}
        wp_send_json_success(array('message'=>$active?'Salon aktif edildi.':'Salon pasife alındı.'));
    }
}