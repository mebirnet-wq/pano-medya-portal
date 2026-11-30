<?php
if (!defined('ABSPATH')) { exit; }

final class PMP_Portal {
    public static function init() {
        add_action('init', array(__CLASS__, 'rewrite'));
        add_filter('query_vars', array(__CLASS__, 'query_vars'));
        add_action('template_redirect', array(__CLASS__, 'render_route'));
    }

    public static function rewrite() {
        add_rewrite_rule('^takip/?$', 'index.php?pmp_portal=1', 'top');
    }

    public static function query_vars($vars) {
        $vars[] = 'pmp_portal';
        return $vars;
    }

    public static function render_route() {
        if (!get_query_var('pmp_portal')) { return; }
        if (!is_user_logged_in() && isset($_POST['pmp_login'])) {
            self::login();
        }
        status_header(200);
        nocache_headers();
        self::render_app();
        exit;
    }

    private static function login() {
        if (!isset($_POST['pmp_login_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pmp_login_nonce'])), 'pmp_login')) {
            return;
        }
        $creds = array(
            'user_login' => isset($_POST['username']) ? sanitize_user(wp_unslash($_POST['username'])) : '',
            'user_password' => isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '',
            'remember' => !empty($_POST['remember'])
        );
        $user = wp_signon($creds, is_ssl());
        if (!is_wp_error($user)) {
            wp_safe_redirect(home_url('/takip/'));
            exit;
        }
        $GLOBALS['pmp_login_error'] = $user->get_error_message();
    }

    private static function render_app() {
        $settings = get_option('pmp_settings', array());
        $logo = !empty($settings['logo_url']) ? $settings['logo_url'] : '';
        ?><!doctype html>
        <html lang="tr"><head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#191817">
        <title>PANO MEDYA Portal</title>
        <link rel="manifest" href="<?php echo esc_url(PMP_URL . 'pwa/manifest.json'); ?>">
        <link rel="stylesheet" href="<?php echo esc_url(PMP_URL . 'assets/css/portal.css?ver=' . PMP_VERSION); ?>">
        </head><body class="pmp-body">
        <main class="pmp-shell">
        <?php if (!is_user_logged_in()) : ?>
            <section class="pmp-login">
                <?php if ($logo) : ?><img class="pmp-logo" src="<?php echo esc_url($logo); ?>" alt="PANO MEDYA"><?php else : ?><div class="pmp-wordmark">PANO <span>MEDYA</span></div><?php endif; ?>
                <p class="pmp-kicker">İŞLETME YÖNETİM PORTALI</p>
                <h1>Hoş geldiniz</h1>
                <?php if (!empty($GLOBALS['pmp_login_error'])) : ?><div class="pmp-error"><?php echo wp_kses_post($GLOBALS['pmp_login_error']); ?></div><?php endif; ?>
                <form method="post">
                    <?php wp_nonce_field('pmp_login', 'pmp_login_nonce'); ?>
                    <label>Kullanıcı adı<input name="username" autocomplete="username" required></label>
                    <label>Şifre<input type="password" name="password" autocomplete="current-password" required></label>
                    <label class="pmp-remember"><input type="checkbox" name="remember" value="1"> Beni hatırla</label>
                    <button type="submit" name="pmp_login" value="1">Giriş Yap</button>
                </form>
            </section>
        <?php else : ?>
            <header class="pmp-header">
                <div><?php if ($logo) : ?><img class="pmp-header-logo" src="<?php echo esc_url($logo); ?>" alt="PANO MEDYA"><?php else : ?><strong>PANO <span>MEDYA</span></strong><?php endif; ?><small>YÖNETİM PORTALI</small></div>
                <div class="pmp-user"><?php echo esc_html(wp_get_current_user()->display_name); ?> · <a href="<?php echo esc_url(wp_logout_url(home_url('/takip/'))); ?>">Çıkış</a></div>
            </header>
            <nav class="pmp-nav">
                <a class="active" href="#overview">Genel Bakış</a><a href="#calendar">Takvim</a><a href="#customers">Müşteriler</a><a href="#finance">Kasa</a><a href="#staff">Personel</a>
            </nav>
            <section id="overview" class="pmp-welcome"><p class="pmp-kicker">PANO MEDYA · YÖNETİM</p><h1>İşlerinizi tek merkezden yönetin.</h1><p>Takvim, müşteri, organizasyon ve finans modülleri bu portalda bir araya gelecek.</p></section>
            <section class="pmp-grid">
                <article class="pmp-card"><span>AKTİF MÜŞTERİ</span><strong>—</strong><small>Müşteri kayıt modülü sıradaki aşamada</small></article>
                <article class="pmp-card"><span>YAKLAŞAN ÇEKİMLER</span><strong>—</strong><small>Takvim modülü sıradaki aşamada</small></article>
                <article class="pmp-card"><span>TAHSİLAT</span><strong>₺ —</strong><small>Finans modülü sıradaki aşamada</small></article>
                <article class="pmp-card"><span>PERSONEL GÖREVLERİ</span><strong>—</strong><small>Görevlendirme modülü sıradaki aşamada</small></article>
            </section>
            <section class="pmp-card pmp-next"><h2>Portal altyapısı hazırlandı</h2><p>İlk sürümde güvenli giriş ve temel veri tabloları oluşturuldu. Sonraki geliştirme adımında takvim ekranı ve etkinlik kayıtları eklenecek.</p></section>
        <?php endif; ?>
        </main>
        <script src="<?php echo esc_url(PMP_URL . 'assets/js/portal.js?ver=' . PMP_VERSION); ?>" defer></script>
        </body></html><?php
    }
}
