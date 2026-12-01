<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Assignments {
    public static function init() {
        add_action('wp_ajax_pmp_assignment_options', array(__CLASS__, 'options'));
        add_action('wp_ajax_pmp_assignments_list', array(__CLASS__, 'list_assignments'));
        add_action('wp_ajax_pmp_assignment_save', array(__CLASS__, 'save_assignment'));
        add_action('wp_ajax_pmp_assignment_status', array(__CLASS__, 'update_status'));
    }
    private static function verify_request() {
        if (!is_user_logged_in() || (!current_user_can('pmp_access_portal') && !current_user_can('manage_options'))) {
            wp_send_json_error(array('message'=>'Bu işlem için yetkiniz bulunmuyor.'),403);
        }
        check_ajax_referer('pmp_calendar','nonce');
    }
    public static function options() {
        self::verify_request();
        global $wpdb;
        $events=$wpdb->get_results($wpdb->prepare("SELECT id,title,starts_at,ends_at FROM {$wpdb->prefix}pmp_events WHERE starts_at >= %s ORDER BY starts_at ASC LIMIT 250", current_time("mysql")), ARRAY_A);
        $staff=$wpdb->get_results("SELECT id,full_name,staff_role FROM {$wpdb->prefix}pmp_staff WHERE active=1 ORDER BY full_name ASC LIMIT 300",ARRAY_A);
        wp_send_json_success(array('events'=>$events?$events:array(),'staff'=>$staff?$staff:array()));
    }
    public static function list_assignments() {
        self::verify_request();
        global $wpdb;
        $rows=$wpdb->get_results("SELECT a.id,a.event_id,a.staff_id,a.agreed_payment,a.payment_status,a.notes,e.title AS event_title,e.starts_at,e.ends_at,e.venue,s.full_name,s.staff_role FROM {$wpdb->prefix}pmp_assignments a INNER JOIN {$wpdb->prefix}pmp_events e ON e.id=a.event_id INNER JOIN {$wpdb->prefix}pmp_staff s ON s.id=a.staff_id ORDER BY e.starts_at DESC,a.id DESC LIMIT 300",ARRAY_A);
        wp_send_json_success(array('assignments'=>$rows?$rows:array()));
    }
    public static function save_assignment() {
        self::verify_request();
        global $wpdb;
        $event_id=isset($_POST['event_id'])?absint($_POST['event_id']):0;
        $staff_id=isset($_POST['staff_id'])?absint($_POST['staff_id']):0;
        $raw=isset($_POST['agreed_payment'])?str_replace(',','.',sanitize_text_field(wp_unslash($_POST['agreed_payment']))):'0';
        $amount=is_numeric($raw)?(float)$raw:0;
        $notes=isset($_POST['notes'])?sanitize_textarea_field(wp_unslash($_POST['notes'])):'';
        if(!$event_id||!$staff_id||$amount<0||$amount>999999999){wp_send_json_error(array('message'=>'Etkinlik, personel ve geçerli ödeme tutarı seçilmelidir.'),400);}
        $event=$wpdb->get_row($wpdb->prepare("SELECT id,starts_at,ends_at FROM {$wpdb->prefix}pmp_events WHERE id=%d",$event_id),ARRAY_A);
        $staff=$wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}pmp_staff WHERE id=%d AND active=1",$staff_id));
        if(!$event||!$staff){wp_send_json_error(array('message'=>'Etkinlik bulunamadı veya personel aktif değil.'),404);}
        $end=$event['ends_at']?$event['ends_at']:date('Y-m-d H:i:s',strtotime($event['starts_at'].' +2 hours'));
        $conflict=$wpdb->get_var($wpdb->prepare(
            "SELECT a.id FROM {$wpdb->prefix}pmp_assignments a INNER JOIN {$wpdb->prefix}pmp_events e ON e.id=a.event_id WHERE a.staff_id=%d AND e.id<>%d AND e.starts_at < %s AND COALESCE(e.ends_at,DATE_ADD(e.starts_at,INTERVAL 2 HOUR)) > %s LIMIT 1",
            $staff_id,$event_id,$end,$event['starts_at']
        ));
        if($conflict){wp_send_json_error(array('message'=>'Personelin bu saat aralığında başka bir görevi var. Çakışmayı çözmeden atama yapılamaz.'),409);}
        $existing=$wpdb->get_row($wpdb->prepare("SELECT id,payment_status FROM {$wpdb->prefix}pmp_assignments WHERE event_id=%d AND staff_id=%d",$event_id,$staff_id),ARRAY_A);
        if($existing){
            if ($existing['payment_status'] === 'paid' && $amount <= 0) {
                wp_send_json_error(array('message'=>'Ödenmiş hakediş tutarı sıfır olamaz.'),400);
            }
            $ok=$wpdb->update($wpdb->prefix.'pmp_assignments',array('agreed_payment'=>$amount,'notes'=>$notes),array('id'=>$existing['id']),array('%f','%s'),array('%d'));
            $id=(int)$existing['id'];
            if ($ok !== false && $existing['payment_status'] === 'paid') {
                $wpdb->update($wpdb->prefix.'pmp_finance',array('amount'=>$amount,'title'=>'Personel hakedişi - '.$wpdb->get_var($wpdb->prepare("SELECT full_name FROM {$wpdb->prefix}pmp_staff WHERE id=%d",$staff_id))),array('assignment_id'=>$id),array('%f','%s'),array('%d'));
                if ($wpdb->last_error) { wp_send_json_error(array('message'=>'Hakediş güncellendi ancak muhasebe gideri eşitlenemedi.'),500); }
            }
        }else{
            $ok=$wpdb->insert($wpdb->prefix.'pmp_assignments',array('event_id'=>$event_id,'staff_id'=>$staff_id,'agreed_payment'=>$amount,'payment_status'=>'pending','notes'=>$notes,'created_at'=>current_time('mysql')),array('%d','%d','%f','%s','%s','%s'));
            $id=(int)$wpdb->insert_id;
        }
        if($ok===false){wp_send_json_error(array('message'=>'Görevlendirme kaydedilemedi.'),500);}
        wp_send_json_success(array('id'=>$id,'message'=>'Personel görevlendirmesi kaydedildi.'));
    }
    public static function update_status() {
        self::verify_request();
        global $wpdb;
        $id=isset($_POST['id'])?absint($_POST['id']):0;
        $status=isset($_POST['status'])?sanitize_key(wp_unslash($_POST['status'])):'';
        if(!$id||!in_array($status,array('pending','paid'),true)){wp_send_json_error(array('message'=>'Geçersiz hakediş durumu.'),400);}
        $assignment = $wpdb->get_row($wpdb->prepare(
            "SELECT a.id,a.event_id,a.staff_id,a.agreed_payment,s.full_name,e.customer_id FROM {$wpdb->prefix}pmp_assignments a INNER JOIN {$wpdb->prefix}pmp_staff s ON s.id=a.staff_id INNER JOIN {$wpdb->prefix}pmp_events e ON e.id=a.event_id WHERE a.id=%d",
            $id
        ), ARRAY_A);
        if (!$assignment) { wp_send_json_error(array('message'=>'Hakediş kaydı bulunamadı.'),404); }
        if ($status === 'paid' && (float)$assignment['agreed_payment'] <= 0) {
            wp_send_json_error(array('message'=>'Ödeme kaydı oluşturmak için önce hakediş tutarı girilmelidir.'),400);
        }
        $ok=$wpdb->update($wpdb->prefix.'pmp_assignments',array('payment_status'=>$status),array('id'=>$id),array('%s'),array('%d'));
        if($ok===false){wp_send_json_error(array('message'=>'Hakediş durumu güncellenemedi.'),500);}
        $finance_table = $wpdb->prefix . 'pmp_finance';
        if ($status === 'paid') {
            $amount = (float) $assignment['agreed_payment'];
            $existing_finance = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$finance_table} WHERE assignment_id=%d LIMIT 1",$id));
            $finance_data = array(
                'customer_id'=>(int)$assignment['customer_id'],
                'event_id'=>(int)$assignment['event_id'],
                'assignment_id'=>$id,
                'direction'=>'expense',
                'category'=>'staff',
                'title'=>'Personel hakedişi - '.$assignment['full_name'],
                'amount'=>$amount,
                'transaction_date'=>current_time('Y-m-d'),
                'payment_method'=>'cash',
                'notes'=>'Personel hakediş durumundan otomatik oluşturuldu.',
                'created_by'=>get_current_user_id()
            );
            if ($existing_finance) {
                $wpdb->update($finance_table,$finance_data,array('id'=>(int)$existing_finance));
            } else {
                $finance_data['created_at']=current_time('mysql');
                $wpdb->insert($finance_table,$finance_data);
            }
            if ($wpdb->last_error) { wp_send_json_error(array('message'=>'Hakediş durumu değişti ancak muhasebe gider kaydı oluşturulamadı: '.$wpdb->last_error),500); }
        } else {
            $wpdb->delete($finance_table,array('assignment_id'=>$id),array('%d'));
            if ($wpdb->last_error) { wp_send_json_error(array('message'=>'Bekleyen hakedişin otomatik gider kaydı kaldırılamadı.'),500); }
        }
        wp_send_json_success(array('message'=>$status==='paid'?'Ödeme yapıldı; personel gideri Muhasebe kaydına işlendi.':'Ödeme bekliyor olarak güncellendi; otomatik personel gider kaydı geri alındı.'));
    }
}
