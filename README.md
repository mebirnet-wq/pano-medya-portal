# PANO MEDYA Portal

PANO MEDYA'nın çekim planlama ve işletme takibi için WordPress eklentisi.

## Mevcut sürüm: 0.3.0

- WordPress'ten bağımsız, tema arayüzünü kullanmayan `/takip/` portal ekranı
- WordPress kullanıcı hesabıyla giriş
- Portal erişimi için ayrı `pmp_access_portal` yetkisi; site yöneticileri için yönetici yetkisi üzerinden erişim
- Aylık takvim görünümü
- Düğün, dış çekim, anlaşmalı salon çekimi, klip, albüm/baskı teslimi, müşteri görüşmesi ve ödeme günü etkinlikleri
- Etkinlik ekleme, listeleme ve silme işlemleri
- Gelin/damat bilgileri, telefonlar, düğün tarihi ve yeri, paket ve sözleşme tutarı içeren müşteri kayıtları
- Müşteri kayıtlarını düzenleme ve silmeden arşivleme
- Takvim etkinliklerini aktif müşteri kayıtlarıyla ilişkilendirme
- Eklenti sürümü değiştiğinde veritabanı şemasını otomatik güncelleme
- AJAX isteklerinde nonce doğrulaması ve sunucu tarafı yetki kontrolü
- Mobil uyumlu koyu kahve / şampanya altın arayüz
- PWA manifest ve service worker başlangıç altyapısı

## Kurulum

1. Depodaki eklenti dosyalarını `wp-content/plugins/pano-medya-portal/` klasörüne yerleştirin.
2. WordPress yönetim panelinden **PANO MEDYA Portal** eklentisini etkinleştirin.
3. Kalıcı bağlantı kuralları etkinleştirme sırasında yenilenir. Gerekirse Ayarlar → Kalıcı Bağlantılar sayfasını bir kez kaydedin.
4. Portalı `https://alanadiniz.com/takip/` adresinden açın.
5. Yönetim panelindeki **PANO MEDYA** ayarından kurumsal logo URL'sini girin.

## Geliştirme notları

Bu sürüm portal erişim temelini, aylık takvimi ve temel müşteri kayıt modülünü içerir. Müşteri detay dosyası, müşteri ödeme geçmişi, finans/kasa, personel kayıtları ve görevlendirme ekranları henüz tamamlanmamıştır. PWA çevrimdışı çalışma davranışı da henüz tam kapsamlı değildir.

Canlı sunucuya kurulmadan önce yedek alınmalı ve staging/test ortamında denenmelidir. Özellikle giriş, yetki, takvim ekleme/silme ve mobil görünüm test edilmelidir.
