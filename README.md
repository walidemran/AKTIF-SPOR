# AKTİF SPOR — WordPress İskeleti

Spor kompleksi tanıtım sitesi (mezuniyet projesi). WordPress 7.1.4 iskeleti +
AKTİF SPOR alt teması + `aktif-spor-core` eklentisi.

## Repo'da neler izlenir

Yalnızca projeye özgü dosyalar izlenir:

- `wordpress/wp-content/themes/aktif-spor/` — alt tema (blok şablonlar)
- `wordpress/wp-content/plugins/aktif-spor-core/` — özel eklenti
- `wordpress/wp-config-sample.php` — örnek yapılandırma (canlı `wp-config.php` izlenmez)
- `wordpress/.htaccess` — path-agnostic kalıcı bağlantı kuralları
- Bu dosya ve kök `README.md`

**WordPress çekirdeği (core) git'e gönderilmez** (~105 MB). Yereldeki tam kurulum
`.gitignore` ile hariç tutulur; teslimat paketine Task 9'da kopyalanır.

## Yerel kurulum (XAMPP)

1. MySQL/MariaDB ve Apache'yi başlat.
2. WordPress 7.1.4 çekirdeğini bu klasöre aç (wordpress.org'dan indir veya yerel bir kopyadan kopyala).
   Türkçe dil paketi gerekir: `wp-content/languages/` (yoksa `wp language core install tr_TR`).
3. `wp-config-sample.php` → `wp-config.php` kopyala; DB bilgilerini ve salt değerlerini gir
   (salt üretimi: https://api.wordpress.org/secret-key/1.1/salt/).
4. Veritabanı: `CREATE DATABASE `aktif spor` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
5. Junction: `cmd /c mklink /J "C:\xampp\htdocs\wordpress" "<repo>\wordpress"`
   (htdocs `AllowOverride All` olmalı; ağaç taşınırsa junction'ı aynı komutla yeniden oluştur)
6. Tarayıcı: http://localhost/wordpress/ (ilk açılışta `wp-admin/install.php` ile kurulum yapılır)

## Kalıcı bağlantılar (permalink)

- Gönderilen `.htaccess` bilinçli olarak path-agnostic'tir (RewriteBase yok, göreli hedef);
  kök veya alt dizin kurulumunda çalışır.
- **wp-admin → Ayarlar → Kalıcı Bağlantılar → Kaydet** yapılırsa WordPress bu dosyayı
  geçerli site adresine göre mutlak `RewriteBase` ile yeniden yazar. Site taşınırsa veya
  junction yeniden oluşturulursa bu adımı tekrarla.

## Notlar

- `wp-config.php` yerel XAMPP değerleri içerir (root / boş parola) — olduğu gibi canlıya gönderilmez.
- **Tuzlar (salts):** Git geçmişindeki `23e4f5c` commit'i, o tarihte kullanılan canlı salt
  değerlerini içerir; bu değerler **ifşa olmuş kabul edilmelidir**. 2026-11-11'de
  `wordpress/wp-config.php` içindeki tuzlar api.wordpress.org üzerinden yenilenmiştir.
  Eski (23e4f5c'teki) tuzlarla imzalanmış oturumlar güvenilmezdir; canlı bir dağıtıma
  geçilirse tuzlar yeniden üretilmelidir. Geçmiş yeniden yazılmamıştır; not burada tutulur.
- Demo içeriği (antrenör, salon, kişisel antrenörlük paketleri ve tesis olanakları)
  hazır bir veritabanına şu komutla eklenir:
  `php wordpress/wp-content/plugins/aktif-spor-core/tools/demo-content.php`
  Ana Sayfa, Üyelik ve rezervasyon sayfaları sonraki görevlerde hazırlanır.
