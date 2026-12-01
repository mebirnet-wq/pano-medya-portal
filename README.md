# PANO MEDYA Portal

PANO MEDYA'nın çekim planlama ve işletme takibi için WordPress eklentisi.

## Mevcut sürüm: 0.9.2

**Geliştirme aşaması:** İşletme muhasebe panelinin ilk kapsamlı ekranı hazırlandı. Dönemsel gelir-gider özeti, müşteri cari alacakları ve bekleyen personel hakedişleri aynı ekranda gösterilir. Müşteri dosyasında sözleşme, tahsilat, kalan bakiye ve tahsilat geçmişi birlikte izlenebilir; müşteri üzerinden doğrudan yeni tahsilat girilebilir. Cari ekstre ve detaylı raporlar sıradaki aşamadadır.

- WordPress'ten bağımsız, tema arayüzünü kullanmayan `/takip/` portal ekranı
- WordPress kullanıcı hesabıyla giriş
- Portal erişimi için ayrı `pmp_access_portal` yetkisi; site yöneticileri için yönetici yetkisi üzerinden erişim
- Aylık takvim görünümü
- Düğün, dış çekim, anlaşmalı salon çekimi, klip, albüm/baskı teslimi, müşteri görüşmesi ve ödeme günü etkinlikleri
- Etkinlik ekleme, listeleme ve silme işlemleri
- Gelin/damat bilgileri, telefonlar, düğün tarihi ve yeri, paket ve sözleşme tutarı içeren müşteri kayıtları
- Müşteri kayıtlarını düzenleme ve silmeden arşivleme
- Gelir/gider hareketlerini müşteriyle ilişkilendirerek kaydetme
- Aylık / yıllık / tüm zamanlar dönem seçimiyle tahsilat, gider ve net nakit akışı özeti
- İşletme muhasebe panelinde dönemsel işlem adedi, müşteri cari alacak toplamı ve bekleyen personel hakedişi göstergeleri
- Sözleşme tutarlarından ve müşteri tahsilatlarından hesaplanan açık cari alacak listesi
- Organizasyon bazlı bekleyen personel hakedişlerinin toplam ve detay listesi
- Finans hareketlerini gelir, gider veya tüm hareketler olarak filtreleme
- Müşteri detayında doğrudan tahsilat girişi; tarih, tutar, ödeme yöntemi ve açıklama kaydı
- Müşteri tahsilatlarının cari bakiye hesabına otomatik yansıtılması
- Portal menüsünde **Muhasebe** adıyla sunulan gelir/gider yönetimi bölümü
- Personel hakedişinin ödenmesiyle organizasyona bağlı otomatik personel gideri oluşturulması
- Hakediş yeniden beklemeye alındığında ilgili otomatik personel giderinin geri alınması
- Ödenmiş hakediş tutarı değiştirildiğinde ilişkili muhasebe giderinin eşitlenmesi
- Organizasyon detayında gerçekleşen net nakit sonucu ve bekleyen hakedişler düşülerek hesaplanan tahmini sonuç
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

## Geliştirme aşaması ve yol haritası

### Tamamlananlar (0.9.2)
- Muhasebe ekranının işletme finans paneli olarak yeniden düzenlenmesi
- Aylık, yıllık ve tüm zamanlar için dönem seçimi
- Dönemsel gelir, gider, net nakit ve işlem adedi göstergeleri
- Sözleşme tutarı eksi müşteri tahsilatları üzerinden açık cari alacakların hesaplanması
- Bekleyen personel hakedişlerinin toplamı ve organizasyon/personel bazında listelenmesi
- Gelir ve gider hareketleri için tür filtresi

### Önceki sürümde tamamlananlar (0.9.0)
- Portal giriş ve yetkilendirme temeli
- Müşteri kayıtları, müşteri detayları ve korumalı müşteri dosyaları
- Organizasyon/takvim yönetimi; aylık, tablo ve günlük ajanda görünümleri
- Personel kayıtları, organizasyon görevlendirmeleri ve hakediş takibi
- Gelir/gider hareketleri ve organizasyonla ilişkilendirme
- Ödenen personel hakedişlerinin muhasebe gideriyle otomatik eşleştirilmesi
- Organizasyon detayında nakit sonucu ve bekleyen hakediş sonrası tahmini sonucun ayrı gösterilmesi
- Menü ve finans bölümünün **Muhasebe** olarak adlandırılması

### Sıradaki geliştirmeler
1. Müşteri cari hesap ekstresinin PDF çıktısı ve bakiye hareketlerinin daha ayrıntılı sunulması
2. Gelir/gider kayıtlarında düzenleme, silme ve denetim geçmişi
3. Aylık, yıllık ve organizasyon bazlı detaylı raporlar
4. Kasa/banka/kart ödeme kanallarının ayrı bakiye takibi ve mutabakatı
5. Personel hakedişlerinde ödeme geçmişi ve veri tutarlılığı kontrolleri
6. Yetki, mobil kullanım ve canlı ortam testleri

### Hesaplama notları
- **Net nakit sonucu**, kaydedilmiş gelirlerden kaydedilmiş giderlerin çıkarılmasıyla hesaplanır.
- **Tahmini sonuç**, net nakit sonucundan henüz ödenmemiş personel hakedişlerinin çıkarılmasıyla hesaplanır.
- Ödenen hakedişler otomatik muhasebe gideri olarak kaydedilir; aynı hakediş ayrıca manuel gider olarak girilmemelidir.
- Bu sürüm kapsamlı bir yasal muhasebe/ön muhasebe yazılımı değildir; işletme içi organizasyon ve finans takibi içindir.
- Eski dönemlere ait ödenmiş hakedişler bu geliştirmeyle otomatik olarak geriye dönük muhasebe hareketine dönüştürülmez.

PWA çevrimdışı çalışma davranışı henüz tam kapsamlı değildir. Canlı sunucuya kurulmadan önce yedek alınmalı ve staging/test ortamında denenmelidir. Bu sürümün muhasebe entegrasyonu henüz canlı WordPress ortamında doğrulanmamıştır.
