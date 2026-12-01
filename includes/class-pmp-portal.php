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
        if (!is_user_logged_in() && isset($_POST['pmp_login'])) { self::login(); }
        status_header(200);
        nocache_headers();
        self::render_app();
        exit;
    }

    private static function login() {
        if (!isset($_POST['pmp_login_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['pmp_login_nonce'])), 'pmp_login')) {
            $GLOBALS['pmp_login_error'] = 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.';
            return;
        }
        $creds = array(
            'user_login' => isset($_POST['username']) ? sanitize_user(wp_unslash($_POST['username'])) : '',
            'user_password' => isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '',
            'remember' => !empty($_POST['remember'])
        );
        $user = wp_signon($creds, is_ssl());
        if (!is_wp_error($user)) {
            if (!user_can($user, 'pmp_access_portal') && !user_can($user, 'manage_options')) {
                wp_logout();
                $GLOBALS['pmp_login_error'] = 'Bu kullanıcıya PANO MEDYA Portal erişim yetkisi verilmemiş.';
                return;
            }
            wp_safe_redirect(home_url('/takip/'));
            exit;
        }
        $GLOBALS['pmp_login_error'] = 'Kullanıcı adı veya şifre hatalı.';
    }

    private static function render_app() {
        $settings = get_option('pmp_settings', array());
        $logo = !empty($settings['logo_url']) ? $settings['logo_url'] : PMP_URL . 'assets/images/logo.png';
        $logged_in = is_user_logged_in() && (current_user_can('pmp_access_portal') || current_user_can('manage_options'));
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
        <?php if (!$logged_in) : ?>
            <section class="pmp-login">
                <?php if ($logo) : ?><img class="pmp-logo" src="<?php echo esc_url($logo); ?>" alt="PANO MEDYA"><?php else : ?><div class="pmp-wordmark">PANO <span>MEDYA</span></div><?php endif; ?>
                <p class="pmp-kicker">İŞLETME YÖNETİM PORTALI</p><h1>Hoş geldiniz</h1>
                <?php if (!empty($GLOBALS['pmp_login_error'])) : ?><div class="pmp-error"><?php echo esc_html($GLOBALS['pmp_login_error']); ?></div><?php elseif (is_user_logged_in()) : ?><div class="pmp-error">Bu kullanıcı portal erişim yetkisine sahip değil.</div><?php endif; ?>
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
                <a class="pmp-home-link" href="#overview" aria-label="Ana sayfa"><span aria-hidden="true">⌂</span></a>
                <div class="pmp-brand-center"><?php if ($logo) : ?><img class="pmp-header-logo" src="<?php echo esc_url($logo); ?>" alt="PANO MEDYA"><?php else : ?><strong>PANO <span>MEDYA</span></strong><?php endif; ?><small>YÖNETİM PORTALI</small></div>
                <div class="pmp-user"><span class="pmp-user-name"><?php echo esc_html(wp_get_current_user()->display_name); ?></span><a href="<?php echo esc_url(wp_logout_url(home_url('/takip/'))); ?>">Çıkış</a></div>
                <button type="button" class="pmp-menu-toggle" id="pmp-menu-toggle" aria-label="Menüyü aç" aria-expanded="false"><span></span><span></span><span></span></button>
            </header>
            <nav class="pmp-nav" id="pmp-main-nav" aria-label="Ana menü"><a class="active" href="#overview"><span>⌂</span> Genel Bakış</a><a href="#calendar"><span>▦</span> Birleşik Takvim</a><a href="#salons"><span>🏛</span> Salonlar ve Programlar</a><a href="#customers"><span>♙</span> Müşteriler</a><a href="#assignments"><span>✓</span> Görevlendirme</a><a href="#finance"><span>₺</span> Muhasebe</a><a href="#staff"><span>♧</span> Personel</a></nav>
            <section id="salons" class="pmp-page pmp-card pmp-customers"><div class="pmp-section-head"><div><p class="pmp-kicker">SALON YÖNETİMİ</p><h2>Salonlar ve Programlar</h2><p class="pmp-muted">Her salonun iletişim bilgilerini ve varsayılan gündüz / akşam saatlerini ayrı yönetin.</p></div><button type="button" class="pmp-primary" id="pmp-add-salon">+ Salon Ekle</button></div><div id="pmp-salon-list" class="pmp-customer-list"><p class="pmp-muted">Salonlar yükleniyor…</p></div><div id="pmp-salon-message" class="pmp-message" aria-live="polite"></div></section>
            <div class="pmp-modal" id="pmp-salon-modal" aria-hidden="true"><div class="pmp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-salon-title"><div class="pmp-section-head"><h2 id="pmp-salon-title">Yeni Salon</h2><button type="button" class="pmp-close" id="pmp-close-salon">×</button></div><form id="pmp-salon-form"><input type="hidden" name="id" value="0"><label>Salon adı<input name="name" maxlength="190" required></label><div class="pmp-form-row"><label>Yetkili kişi<input name="contact_name" maxlength="190"></label><label>Telefon<input name="phone" type="tel" maxlength="40"></label></div><div class="pmp-form-row"><label>Şehir<input name="city" maxlength="100"></label><label>İlçe<input name="district" maxlength="100"></label></div><label>Açık adres<textarea name="address" rows="2"></textarea></label><div class="pmp-form-row"><label>Gündüz başlangıç<input type="time" name="day_start" value="13:00" required></label><label>Gündüz bitiş<input type="time" name="day_end" value="17:00" required></label></div><div class="pmp-form-row"><label>Akşam başlangıç<input type="time" name="evening_start" value="17:00" required></label><label>Akşam bitiş<input type="time" name="evening_end" value="23:00" required></label></div><button type="submit" class="pmp-primary">Salon Bilgilerini Kaydet</button></form></div></div>
            <div id="pmp-home-page" class="pmp-page pmp-home-page"><section id="overview" class="pmp-welcome"><p class="pmp-kicker">PANO MEDYA · YÖNETİM</p><h1>İşlerinizi tek merkezden yönetin.</h1><p>Çekim planları ve organizasyonlarınızı takvim üzerinden takip edin.</p></section>
            <section class="pmp-grid">
                <article class="pmp-card"><span>AKTİF MÜŞTERİ</span><strong>—</strong><small>Müşteri modülü geliştirme aşamasında</small></article>
                <article class="pmp-card"><span>YAKLAŞAN ÇEKİMLER</span><strong id="pmp-upcoming-count">—</strong><small>Takvim kayıtlarından hesaplanır</small></article>
                <article class="pmp-card"><span>TAHSİLAT</span><strong>₺ —</strong><small>Finans modülü sıradaki aşamada</small></article>
                <article class="pmp-card"><span>PERSONEL GÖREVLERİ</span><strong>—</strong><small>Görevlendirme modülü sıradaki aşamada</small></article>
            </section>
            </div><section id="customers" class="pmp-page pmp-card pmp-customers"><div class="pmp-section-head"><div><p class="pmp-kicker">MÜŞTERİ YÖNETİMİ</p><h2>Müşteri Kayıtları</h2></div><button type="button" class="pmp-primary" id="pmp-add-customer">+ Müşteri Ekle</button></div><div class="pmp-customer-list" id="pmp-customer-list"><p class="pmp-muted">Müşteriler yükleniyor…</p></div><div id="pmp-customer-message" class="pmp-message" aria-live="polite"></div></section>
            <div class="pmp-modal pmp-detail-modal" id="pmp-customer-detail-modal" aria-hidden="true"><div class="pmp-modal-panel pmp-detail-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-customer-detail-title"><div class="pmp-section-head"><h2 id="pmp-customer-detail-title">Müşteri Dosyası</h2><button type="button" class="pmp-close" id="pmp-close-customer-detail" aria-label="Kapat">×</button></div><div id="pmp-customer-detail-content"><p class="pmp-muted">Müşteri bilgileri yükleniyor…</p></div></div></div>
            <section id="staff" class="pmp-page pmp-card pmp-staff"><div class="pmp-section-head"><div><p class="pmp-kicker">EKİP YÖNETİMİ</p><h2>Personel ve Çalışanlar</h2></div><button type="button" class="pmp-primary" id="pmp-add-staff">+ Personel Ekle</button></div><div id="pmp-staff-list" class="pmp-staff-list"><p class="pmp-muted">Personel kayıtları yükleniyor…</p></div><div id="pmp-staff-message" class="pmp-message" aria-live="polite"></div></section>
            <div class="pmp-modal" id="pmp-staff-modal" aria-hidden="true"><div class="pmp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-staff-title"><div class="pmp-section-head"><h2 id="pmp-staff-title">Yeni Personel</h2><button type="button" class="pmp-close" id="pmp-close-staff" aria-label="Kapat">×</button></div><form id="pmp-staff-form"><input type="hidden" name="id" value="0"><label>Adı soyadı<input name="full_name" maxlength="190" required></label><label>Telefon<input name="phone" type="tel" maxlength="40"></label><div class="pmp-form-row"><label>Görev<select name="staff_role"><option value="photographer">Fotoğrafçı</option><option value="cameraman">Kameraman</option><option value="sales">Satış</option><option value="office">Ofis</option><option value="accounting">Muhasebe</option><option value="editor">Kurgu / Montaj</option><option value="external">Dış personel</option><option value="other">Diğer</option></select></label><label>Ödeme tipi<select name="payment_type"><option value="per_job">İş başı</option><option value="daily">Günlük</option><option value="monthly">Aylık</option><option value="commission">Prim / Komisyon</option></select></label></div><label>Notlar<textarea name="notes" rows="2"></textarea></label><button type="submit" class="pmp-primary">Personeli Kaydet</button></form></div></div>
            <section id="assignments" class="pmp-page pmp-card pmp-assignments"><div class="pmp-section-head"><div><p class="pmp-kicker">ÇEKİM EKİBİ</p><h2>Personel ve Ödemeleri</h2></div><button type="button" class="pmp-primary" id="pmp-add-assignment">+ Görev Ata</button></div><div id="pmp-assignment-list" class="pmp-assignment-list"><p class="pmp-muted">Görevlendirmeler yükleniyor…</p></div><div id="pmp-assignment-message" class="pmp-message" aria-live="polite"></div></section><div class="pmp-modal" id="pmp-assignment-modal" aria-hidden="true"><div class="pmp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-assignment-title"><div class="pmp-section-head"><h2 id="pmp-assignment-title">Personel Görevlendir</h2><button type="button" class="pmp-close" id="pmp-close-assignment">×</button></div><form id="pmp-assignment-form"><label>Etkinlik / Çekim<select name="event_id" required><option value="">Etkinlik seçin</option></select></label><label>Personel<select name="staff_id" required><option value="">Personel seçin</option></select></label><div class="pmp-form-row"><label>Anlaşılan ödeme (₺)<input type="number" name="agreed_payment" min="0" step="0.01" value="0"></label><label>Notlar<input name="notes" maxlength="500"></label></div><button type="submit" class="pmp-primary">Görevlendirmeyi Kaydet</button></form></div></div>
            <section id="finance" class="pmp-page pmp-card pmp-finance"><div class="pmp-section-head"><div><p class="pmp-kicker">İŞLETME FİNANS MERKEZİ</p><h2>Finans Hareketleri</h2><p class="pmp-muted">Eski finans kayıtları korunur; organizasyon tahsilat ve personel ödemeleri organizasyon dosyasından takip edilir.</p></div><button type="button" class="pmp-primary" id="pmp-add-finance">+ Yeni İşlem</button></div><div class="pmp-finance-toolbar"><label>Rapor dönemi<select id="pmp-finance-period"><option value="current">Bu ay</option><option value="<?php echo esc_attr(current_time('Y')); ?>">Bu yıl</option><option value="all">Tüm zamanlar</option></select></label><label>Hareket türü<select id="pmp-finance-direction"><option value="all">Tüm hareketler</option><option value="income">Gelirler</option><option value="expense">Giderler</option></select></label></div><div class="pmp-finance-totals pmp-finance-kpis"><article><small>DÖNEM TAHSİLATI</small><strong id="pmp-finance-income">₺ 0,00</strong></article><article><small>DÖNEM GİDERİ</small><strong id="pmp-finance-expense">₺ 0,00</strong></article><article><small>DÖNEM NET NAKİT</small><strong id="pmp-finance-net">₺ 0,00</strong></article><article><small>MÜŞTERİLERDEN ALACAK</small><strong id="pmp-finance-receivable">₺ 0,00</strong><small id="pmp-finance-receivable-count">0 müşteri</small></article><article><small>BEKLEYEN PERSONEL HAKEDİŞİ</small><strong id="pmp-finance-pending">₺ 0,00</strong><small id="pmp-finance-pending-count">0 ödeme</small></article><article><small>İŞLEM ADEDİ</small><strong id="pmp-finance-count">0</strong><small>Seçilen dönem</small></article></div><div class="pmp-finance-columns"><section class="pmp-finance-subpanel"><h3>Müşteri Cari Alacakları</h3><div id="pmp-finance-receivables" class="pmp-finance-list"><p class="pmp-muted">Cari hesaplar yükleniyor…</p></div></section><section class="pmp-finance-subpanel"><h3>Bekleyen Personel Ödemeleri</h3><div id="pmp-finance-pending-list" class="pmp-finance-list"><p class="pmp-muted">Hakedişler yükleniyor…</p></div></section></div><section class="pmp-finance-subpanel pmp-finance-transactions"><h3>Finans Hareketleri</h3><div id="pmp-finance-list" class="pmp-finance-list"><p class="pmp-muted">Finans hareketleri yükleniyor…</p></div></section><div id="pmp-finance-message" class="pmp-message" aria-live="polite"></div></section>
            <div class="pmp-modal" id="pmp-finance-modal" aria-hidden="true"><div class="pmp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-finance-title"><div class="pmp-section-head"><h2 id="pmp-finance-title">Yeni Finans İşlemi</h2><button type="button" class="pmp-close" id="pmp-close-finance" aria-label="Kapat">×</button></div><form id="pmp-finance-form"><div class="pmp-form-row"><label>İşlem türü<select name="direction"><option value="income">Gelir / Tahsilat</option><option value="expense">Gider</option></select></label><label>Kategori<select name="category"><option value="customer_payment">Müşteri tahsilatı</option><option value="print">Baskı / Albüm</option><option value="staff">Personel ödemesi</option><option value="travel">Ulaşım / Yol</option><option value="accommodation">Konaklama</option><option value="food">Yemek</option><option value="salon">Salon</option><option value="equipment">Ekipman</option><option value="rent">Kira</option><option value="marketing">Pazarlama</option><option value="other">Diğer</option></select></label></div><label>Açıklama<input name="title" maxlength="190" required></label><div class="pmp-form-row"><label>Tutar (₺)<input name="amount" type="number" min="0.01" step="0.01" required></label><label>İşlem tarihi<input name="transaction_date" type="date" required></label></div><div class="pmp-form-row"><label>Ödeme yöntemi<select name="payment_method"><option value="cash">Nakit</option><option value="bank">Banka</option><option value="card">Kart</option><option value="transfer">Havale / EFT</option><option value="other">Diğer</option></select></label><label>İlişkili müşteri<select name="customer_id" id="pmp-finance-customer"><option value="0">Müşteri seçilmedi</option></select></label><label>İlişkili organizasyon / çekim<select name="event_id" id="pmp-finance-event"><option value="0">Organizasyon seçilmedi</option></select></label></div><label>Notlar<textarea name="notes" rows="2"></textarea></label><button type="submit" class="pmp-primary">İşlemi Kaydet</button></form></div></div>
            <section id="calendar" class="pmp-calendar pmp-card">
                <div class="pmp-section-head"><div><p class="pmp-kicker">PLANLAMA</p><h2>Etkinlik Takvimi</h2></div><button type="button" class="pmp-primary" id="pmp-add-event">+ Etkinlik Ekle</button></div>
                <div class="pmp-calendar-views" role="group" aria-label="Takvim görünümü"><button type="button" class="is-active" data-calendar-view="month">Aylık</button><button type="button" data-calendar-view="table">Tablo</button><button type="button" data-calendar-view="agenda">Günlük Ajanda</button></div>
                <div class="pmp-calendar-toolbar"><button type="button" id="pmp-prev-month" aria-label="Önceki ay">‹</button><strong id="pmp-month-label">Takvim yükleniyor</strong><button type="button" id="pmp-next-month" aria-label="Sonraki ay">›</button><button type="button" class="pmp-today" id="pmp-today">Bugün</button></div>
                <div class="pmp-calendar-grid" id="pmp-calendar-grid"></div>
                <div class="pmp-event-list"><h3>Seçili Ayın Etkinlikleri</h3><div id="pmp-event-list"><p class="pmp-muted">Etkinlikler yükleniyor…</p></div></div>
                <div id="pmp-calendar-message" class="pmp-message" aria-live="polite"></div>
            </section>
            <section class="pmp-card pmp-coming" hidden><h2>Sonraki geliştirme adımları</h2><p>Müşteri dosyaları, tahsilat-gider kayıtları ve personel görevlendirmeleri takvim kayıtlarıyla ilişkilendirilecek.</p></section>
            <div class="pmp-modal" id="pmp-event-modal" aria-hidden="true">
                <div class="pmp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-modal-title">
                    <div class="pmp-section-head"><h2 id="pmp-modal-title">Yeni Etkinlik</h2><button type="button" class="pmp-close" id="pmp-close-modal" aria-label="Kapat">×</button></div>
                    <form id="pmp-event-form"><input type="hidden" name="id" value="0">
                        <label>İlişkili müşteri<select name="customer_id" id="pmp-event-customer"><option value="0">Müşteri seçilmedi</option></select></label>
                        <label>Etkinlik başlığı<input name="title" required maxlength="190" placeholder="Örn. Dış çekim - Ayşe & Mehmet"></label>
                        <div class="pmp-form-row"><label>Etkinlik türü<select name="event_type"><option value="wedding">Düğün</option><option value="salon_org">Salon Organizasyonu</option><option value="shoot">PANO MEDYA Çekimi</option><option value="outdoor">Dış çekim</option><option value="salon">Anlaşmalı salon çekimi</option><option value="clip">Klip çekimi</option><option value="delivery">Albüm / baskı teslimi</option><option value="meeting">Müşteri görüşmesi</option><option value="payment">Ödeme günü</option><option value="other">Diğer</option></select></label><label>Salon<select name="salon_id" id="pmp-event-salon"><option value="0">Salon seçilmedi</option></select></label><label>Başlangıç<input type="datetime-local" name="starts_at" required></label></div>
                        <label>Bitiş (isteğe bağlı)<input type="datetime-local" name="ends_at"></label>
                        <div class="pmp-form-row"><label>Anlaşılan toplam ücret (₺)<input type="number" name="contract_total" min="0" step="0.01" value="0" placeholder="Sonradan da girebilirsiniz"></label><label>İlk alınan kapora (₺)<input type="number" name="initial_deposit" min="0" step="0.01" value="0" placeholder="İsteğe bağlı"></label></div>
                        <label>Salon Dijital Ücreti (₺)<input type="number" name="salon_digital_fee" min="0" step="0.01" placeholder="Satış tutarından bağımsız, elle giriniz"></label>
                        <p class="pmp-muted">Satış tutarını girdiğinizde bu alan otomatik dolmaz. Salon dijital ücretini satışın altında ayrıca elle girebilirsiniz.</p>
                        <p class="pmp-muted">Bu tutar fotoğraf satış tutarına eklenmez ve personel hakedişini otomatik değiştirmez. Muhasebe kaydı yöntemi ayrıca belirlenecektir.</p>
                        <label>Konum / salon<input name="venue" maxlength="190" placeholder="Çekim yeri veya salon"></label>
                        <div class="pmp-form-row"><label>Şehir<input name="city" maxlength="100" placeholder="Örn. Ankara"></label><label>İlçe<input name="district" maxlength="100" placeholder="Örn. Çankaya"></label></div>
                        <label>Açık adres<textarea name="address" rows="2" placeholder="Organizasyonun açık adresi"></textarea></label>
                        <div class="pmp-form-row"><label>Organizasyon irtibat kişisi<input name="contact_name" maxlength="190"></label><label>İrtibat telefonu<input name="contact_phone" type="tel" maxlength="40"></label></div>
                        <label>Notlar<textarea name="notes" rows="3"></textarea></label>
                        <button type="submit" class="pmp-primary">Etkinliği Kaydet</button>
                    </form>
                </div>
            </div>
            <div class="pmp-modal" id="pmp-event-detail-modal" aria-hidden="true"><div class="pmp-modal-panel pmp-detail-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-event-detail-title"><div class="pmp-section-head"><h2 id="pmp-event-detail-title">Organizasyon Dosyası</h2><button type="button" class="pmp-close" id="pmp-close-event-detail" aria-label="Kapat">×</button></div><div id="pmp-event-detail-content"><p class="pmp-muted">Organizasyon bilgileri yükleniyor…</p></div></div></div>
            <div class="pmp-modal" id="pmp-customer-modal" aria-hidden="true"><div class="pmp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="pmp-customer-modal-title"><div class="pmp-section-head"><h2 id="pmp-customer-modal-title">Yeni Müşteri</h2><button type="button" class="pmp-close" id="pmp-close-customer-modal" aria-label="Kapat">×</button></div><form id="pmp-customer-form"><input type="hidden" name="id" value="0">
<div class="pmp-form-row"><label>Müşteri türü<select name="customer_type" id="pmp-customer-type"><option value="individual">Bireysel Müşteri</option><option value="corporate">Kurumsal / Firma</option></select></label><label>Telefon<input name="phone" type="tel" maxlength="40"></label></div>
<div id="pmp-individual-fields"><label>Adı Soyadı<input name="full_name" maxlength="190" placeholder="Müşteri adı soyadı"></label><div class="pmp-form-row"><label>Gelin adı (isteğe bağlı)<input name="bride_name" maxlength="100"></label><label>Damat adı (isteğe bağlı)<input name="groom_name" maxlength="100"></label></div><label>Diğer telefon<input name="partner_phone" type="tel" maxlength="40"></label></div>
<div id="pmp-corporate-fields" hidden><label>Firma adı<input name="company_name" maxlength="190"></label><div class="pmp-form-row"><label>Vergi dairesi<input name="tax_office" maxlength="120"></label><label>Vergi numarası<input name="tax_number" maxlength="40"></label></div><label>Firma yetkilisi / İlgili kişi<input name="contact_person" data-corporate-contact="1" maxlength="190" placeholder="İrtibat kişisi"></label></div>
<label>E-posta<input name="email" type="email" maxlength="190"></label><label>Notlar<textarea name="notes" rows="3"></textarea></label><button type="submit" class="pmp-primary">Müşteriyi Kaydet</button></form></div></div>
        <?php endif; ?>
        </main>
        <?php if ($logged_in) : ?><script>window.PMP_PORTAL = <?php echo wp_json_encode(array('ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('pmp_calendar'), 'month' => current_time('Y-m'), 'pluginUrl' => PMP_URL)); ?>;</script><?php endif; ?>
        <script src="<?php echo esc_url(PMP_URL . 'assets/js/portal.js?ver=' . PMP_VERSION); ?>" defer></script>
        </body></html><?php
    }
}
