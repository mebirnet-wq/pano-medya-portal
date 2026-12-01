<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Files {
    public static function init() {
        add_action('wp_ajax_pmp_customer_file_upload', array(__CLASS__, 'upload'));
        add_action('wp_ajax_pmp_customer_file_delete', array(__CLASS__, 'delete'));
        add_action('wp_ajax_pmp_customer_file_download', array(__CLASS__, 'download'));
    }

    private static function verify_request() {
        if (!is_user_logged_in() || (!current_user_can('pmp_access_portal') && !current_user_can('manage_options'))) {
            wp_die('Bu işlem için yetkiniz bulunmuyor.', '', array('response' => 403));
        }
        check_ajax_referer('pmp_calendar', 'nonce');
    }

    private static function private_dir($create = false) {
        $uploads = wp_upload_dir();
        if (!empty($uploads['error'])) { return new WP_Error('pmp_upload_dir', 'Dosya alanı hazırlanamadı.'); }
        $dir = trailingslashit($uploads['basedir']) . 'pmp-private';
        if ($create && !wp_mkdir_p($dir)) { return new WP_Error('pmp_mkdir', 'Güvenli dosya klasörü oluşturulamadı.'); }
        if ($create) {
            $rules = "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n";
            if (false === file_put_contents($dir . '/.htaccess', $rules, LOCK_EX)) {
                return new WP_Error('pmp_protect', 'Dosya klasörü web erişimine karşı korunamadı; yükleme durduruldu.');
            }
            if (!file_exists($dir . '/index.php')) {
                file_put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n", LOCK_EX);
            }
            file_put_contents($dir . '/web.config', "<?xml version=\"1.0\"?><configuration><system.webServer><security><authorization><remove users=\"*\" roles=\"\" verbs=\"\"/><add accessType=\"Deny\" users=\"*\" /></authorization></security></system.webServer></configuration>", LOCK_EX);
        }
        return $dir;
    }

    public static function upload() {
        self::verify_request();
        global $wpdb;
        $customer_id = isset($_POST['customer_id']) ? absint($_POST['customer_id']) : 0;
        $category = isset($_POST['category']) ? sanitize_key(wp_unslash($_POST['category'])) : 'other';
        $notes = isset($_POST['notes']) ? sanitize_textarea_field(wp_unslash($_POST['notes'])) : '';
        $allowed_categories = array('contract','identity','photo','delivery','other');
        if (!$customer_id || !in_array($category, $allowed_categories, true)) {
            wp_send_json_error(array('message' => 'Müşteri ve belge türü seçilmelidir.'), 400);
        }
        $customer = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}pmp_customers WHERE id=%d", $customer_id));
        if (!$customer) { wp_send_json_error(array('message' => 'Müşteri kaydı bulunamadı.'), 404); }
        if (empty($_FILES['file']) || !is_array($_FILES['file'])) { wp_send_json_error(array('message' => 'Yüklenecek dosya seçilmedi.'), 400); }
        $file = $_FILES['file'];
        if (!empty($file['error']) || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            wp_send_json_error(array('message' => 'Dosya yüklemesi tamamlanamadı.'), 400);
        }
        if ((int)$file['size'] < 1 || (int)$file['size'] > 15 * 1024 * 1024) {
            wp_send_json_error(array('message' => 'Dosya en fazla 15 MB olabilir.'), 400);
        }
        $extension = strtolower(pathinfo(sanitize_file_name($file['name']), PATHINFO_EXTENSION));
        $types = array('pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp');
        if (!isset($types[$extension]) || !function_exists('finfo_open')) {
            wp_send_json_error(array('message' => 'Yalnızca PDF, JPG, PNG ve WebP dosyaları yüklenebilir.'), 415);
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) { finfo_close($finfo); }
        if ($mime !== $types[$extension]) {
            wp_send_json_error(array('message' => 'Dosya uzantısı ile gerçek dosya türü uyuşmuyor.'), 415);
        }
        $dir = self::private_dir(true);
        if (is_wp_error($dir)) { wp_send_json_error(array('message' => $dir->get_error_message()), 500); }
        $stored = wp_unique_filename($dir, wp_generate_password(24, false, false) . '.' . $extension);
        $target = trailingslashit($dir) . $stored;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            wp_send_json_error(array('message' => 'Dosya güvenli alana taşınamadı.'), 500);
        }
        @chmod($target, 0640);
        $ok = $wpdb->insert($wpdb->prefix . 'pmp_customer_files', array(
            'customer_id'=>$customer_id,
            'original_name'=>sanitize_file_name($file['name']),
            'stored_name'=>$stored,
            'mime_type'=>$mime,
            'file_size'=>(int)$file['size'],
            'category'=>$category,
            'notes'=>$notes,
            'uploaded_by'=>get_current_user_id(),
            'created_at'=>current_time('mysql')
        ), array('%d','%s','%s','%s','%d','%s','%s','%d','%s'));
        if (!$ok) {
            @unlink($target);
            wp_send_json_error(array('message'=>'Dosya kaydı veritabanına yazılamadı.'), 500);
        }
        wp_send_json_success(array('id'=>(int)$wpdb->insert_id,'message'=>'Belge güvenli şekilde kaydedildi.'));
    }

    public static function delete() {
        self::verify_request();
        global $wpdb;
        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        $row = $wpdb->get_row($wpdb->prepare("SELECT id,stored_name FROM {$wpdb->prefix}pmp_customer_files WHERE id=%d", $id), ARRAY_A);
        if (!$row) { wp_send_json_error(array('message'=>'Belge bulunamadı.'),404); }
        $dir = self::private_dir(false);
        if (!is_wp_error($dir)) {
            $path = trailingslashit($dir) . basename($row['stored_name']);
            if (is_file($path)) { @unlink($path); }
        }
        $wpdb->delete($wpdb->prefix . 'pmp_customer_files', array('id'=>$id), array('%d'));
        wp_send_json_success(array('message'=>'Belge silindi.'));
    }

    public static function download() {
        self::verify_request();
        global $wpdb;
        $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
        $row = $wpdb->get_row($wpdb->prepare("SELECT id,customer_id,original_name,stored_name,mime_type,file_size FROM {$wpdb->prefix}pmp_customer_files WHERE id=%d", $id), ARRAY_A);
        if (!$row) { wp_die('Belge bulunamadı.', '', array('response'=>404)); }
        $dir = self::private_dir(false);
        if (is_wp_error($dir)) { wp_die('Dosya alanı kullanılamıyor.', '', array('response'=>500)); }
        $path = trailingslashit($dir) . basename($row['stored_name']);
        if (!is_file($path)) { wp_die('Dosya sunucuda bulunamadı.', '', array('response'=>404)); }
        nocache_headers();
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $row['mime_type']);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="' . rawurlencode($row['original_name']) . '"');
        readfile($path);
        exit;
    }
}
