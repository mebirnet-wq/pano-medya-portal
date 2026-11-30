<?php
/**
 * Plugin Name: PANO MEDYA Portal
 * Description: Takvim, müşteri, organizasyon, personel ve finans yönetim portalı.
 * Version: 0.1.0
 * Author: PANO MEDYA
 * Text Domain: pano-medya-portal
 */
if (!defined('ABSPATH')) { exit; }

define('PMP_VERSION', '0.1.0');
define('PMP_FILE', __FILE__);
define('PMP_PATH', plugin_dir_path(__FILE__));
define('PMP_URL', plugin_dir_url(__FILE__));

require_once PMP_PATH . 'includes/class-pmp-database.php';
require_once PMP_PATH . 'includes/class-pmp-settings.php';
require_once PMP_PATH . 'includes/class-pmp-portal.php';

register_activation_hook(__FILE__, function () {\n    PMP_Database::activate();\n    PMP_Portal::rewrite();\n    flush_rewrite_rules();\n});\n\nregister_deactivation_hook(__FILE__, function () {\n    flush_rewrite_rules();\n});

add_action('plugins_loaded', function () {
    PMP_Settings::init();
    PMP_Portal::init();
});
