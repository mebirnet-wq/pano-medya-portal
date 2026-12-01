<?php
/**
 * Plugin Name: PANO MEDYA Portal
 * Description: Takvim, müşteri, organizasyon, personel ve finans yönetim portalı.
 * Version: 0.10.2
 * Author: PANO MEDYA
 * Text Domain: pano-medya-portal
 */
if (!defined('ABSPATH')) { exit; }

define('PMP_VERSION', '0.10.2');
define('PMP_FILE', __FILE__);
define('PMP_PATH', plugin_dir_path(__FILE__));
define('PMP_URL', plugin_dir_url(__FILE__));

require_once PMP_PATH . 'includes/class-pmp-database.php';
require_once PMP_PATH . 'includes/class-pmp-settings.php';
require_once PMP_PATH . 'includes/class-pmp-portal.php';
require_once PMP_PATH . 'includes/class-pmp-calendar.php';
require_once PMP_PATH . 'includes/class-pmp-salons.php';
require_once PMP_PATH . 'includes/class-pmp-customers.php';
require_once PMP_PATH . 'includes/class-pmp-finance.php';
require_once PMP_PATH . 'includes/class-pmp-staff.php';
require_once PMP_PATH . 'includes/class-pmp-assignments.php';
require_once PMP_PATH . 'includes/class-pmp-files.php';

register_activation_hook(__FILE__, function () {
    PMP_Database::activate();
    $admin = get_role('administrator');
    if ($admin && !$admin->has_cap('pmp_access_portal')) {
        $admin->add_cap('pmp_access_portal');
    }
    PMP_Portal::rewrite();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
    flush_rewrite_rules();
});

add_action('plugins_loaded', function () {
    PMP_Settings::init();
    PMP_Portal::init();
    if (get_option('pmp_db_version') !== PMP_VERSION) { PMP_Database::activate(); }
    PMP_Calendar::init();
    PMP_Salons::init();
    PMP_Customers::init();
    PMP_Finance::init();
    PMP_Staff::init();
    PMP_Assignments::init();
    PMP_Files::init();
});
