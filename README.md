# PANO MEDYA Portal

PANO MEDYA'nın çekim planlama ve işletme takibi için WordPress eklentisi.

## Mevcut sürüm: 0.7.0

- WordPress'ten bağımsız, tema arayüzünü kullanmayan `/takip/` portal ekranı
- WordPress kullanıcı hesabıyla giriş
- Portal erişimi için ayrı `pmp_access_portal` yetkisi; site yöneticileri için yönetici yetkisi üzerinden erişim
- Aylık takvim görünümü
- Düğün, dış çekim, anlaşmalı salon çekimi, klip, albüm/baskı teslimi, müşteri görüşmesi ve ödeme günü etkinlikleri
- Etkinlik ekleme, listeleme ve silme işlemleri
- Gelin/damat bilgileri, telefonlar, düğün tarihi ve yeri, paket ve sözleşme tutarı içeren müşteri kayıtları
- Müşteri kayıtlarını düzenleme ve silmeden arşivleme
- Gelir/gider hareketlerini müşteriyle ilişkilendirerek kaydetme
- Aylık tahsilat, gider ve net nakit akışı özeti
- Personel kartları, görev/ödeme tipi tanımları, düzenleme ve aktif-pasif yönetimi
- Etkinlik-personel görevlendirme ve personel saat çakışması kontrolü
- Personel başına anlaşılan hakediş tutarı ve ödendi/bekliyor takibi
- Finans hareketlerinde tarih, kategori, ödeme yöntemi ve açıklama takibi
- Takvim etkinliklerini aktif müşteri kayıtlarıyla veya bağımsız organizasyon olarak ilişkilendirme
- Organizasyon için şehir, ilçe, açık adres, mekân/salon ve irtibat kişisi/telefonu kaydı
- Şehir dışı çekim ve organizasyonların konum/iletişim bilgilerinin müşteri dosyası geçmişinde saklanması
- Müşteri dosyalarına PDF, JPG, PNG ve WebP belge yükleme (15 MB sınırı)
- Sözleşme, kimlik/evrak, fotoğraf ve teslim belgelerini müşteri bazında sınıflandırma
- Belgeleri herkese açık medya URL'si yerine korumalı klasörde saklama ve portal yetkisiyle indirme
- Belge silme ve açıklama ekleme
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

Bu sürüm portal erişim temelini, aylık takvimi ve temel müşteri kayıt modülünü içerir. Müşteri detay dosyası ve ödeme geçmişi, personel kayıtları ve aktif-pasif yönetimi eklendi; etkinlik-personel görevlendirme ve temel hakediş durumu takibi eklendi. Finans modülünün ilk sürümü gelir/gider kaydı ve aylık özet sunar. PWA çevrimdışı çalışma davranışı da henüz tam kapsamlı değildir.

Canlı sunucuya kurulmadan önce yedek alınmalı ve staging/test ortamında denenmelidir. Özellikle giriş, yetki, takvim ekleme/silme ve mobil görünüm test edilmelidir.
