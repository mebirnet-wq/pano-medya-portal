<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Settings {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_init', array(__CLASS__, 'register'));
    }

    public static function menu() {
        add_menu_page(
            'PANO MEDYA Portal',
            'PANO MEDYA',
            'manage_options',
            'pmp-settings',
            array(__CLASS__, 'render'),
            'dashicons-camera',
            58
        );
    }

    public static function register() {
        register_setting('pmp_settings_group', 'pmp_settings', array(
            'type' => 'array',
            'sanitize_callback' => array(__CLASS__, 'sanitize'),
            'default' => array('currency' => 'TRY', 'logo_url' => '')
        ));
    }

    public static function sanitize($input) {
        return array(
            'currency' => 'TRY',
            'logo_url' => isset($input['logo_url']) ? esc_url_raw($input['logo_url']) : '',
        );
    }

    public static function render() {
        if (!current_user_can('manage_options')) { return; }
        $settings = get_option('pmp_settings', array());
        ?>
        <div class="wrap">
            <h1>PANO MEDYA Portal Ayarları</h1>
            <p>Portal arayüzü <code>/takip/</code> adresinde çalışır. Bu bölüm yalnızca genel ayarlar içindir.</p>
            <form method="post" action="options.php">
                <?php settings_fields('pmp_settings_group'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="pmp-logo-url">Kurumsal logo URL</label></th>
                        <td>
                            <input id="pmp-logo-url" class="regular-text" type="url" name="pmp_settings[logo_url]" value="<?php echo esc_attr($settings['logo_url'] ?? ''); ?>">
                            <p class="description">Medya kütüphanesine yüklediğiniz şeffaf logo dosyasının adresini girin.</p>
                        </td>
                    </tr>
                    <tr><th scope="row">Para birimi</th><td><strong>Türk Lirası (TRY)</strong></td></tr>
                </table>
                <?php submit_button('Ayarları Kaydet'); ?>
            </form>
        </div>
        <?php
    }
}
