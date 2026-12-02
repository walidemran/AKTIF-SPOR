# AKTİF SPOR — Çekirdek Eklentisi

Spor kompleksi web sitesi için özel içerik türleri, meta alanları ve ileride
üyelik / rezervasyon / kredi / bildirim işlevlerinin barınacağı eklentidir.

## Yapı

```
aktif-spor-core/
├── aktif-spor-core.php      # Eklenti başlığı, sabitler, etkinleştirme, metin alanı
├── includes/
│   ├── post-types.php       # Özel içerik türleri (trainer, hall, package)
│   ├── meta-fields.php      # Meta alanı tanımları, kaydı, temizleyiciler, okuma yardımcıları
│   ├── meta-boxes.php       # Yönetim arayüzü (meta kutuları) ve kaydetme işlemi
│   └── admin-assets.php     # Medya kitaplığı seçici betiği/stili yükleme
├── tools/
│   ├── demo-content.php     # Demo içerik ekleyici (komut satırı)
│   └── lib/
│       └── placeholder-image.php  # GD'siz (saf PHP) demo görsel üretici
└── assets/
    ├── js/admin-meta.js     # wp.media tabanlı tekli/çoklu görsel seçici
    └── css/admin-meta.css   # Meta kutusu stilleri
```

## Özel İçerik Türleri

| Tür       | Yönetim menüsü | Arşiv adresi  | REST yolu      |
|-----------|-----------------|---------------|----------------|
| `trainer` | Antrenörler     | `/antrenorler/`| `/wp/v2/trainers` |
| `hall`    | Salonlar        | `/salonlar/`  | `/wp/v2/halls`    |
| `package` | Paketler        | `/paketler/`  | `/wp/v2/packages` |

Tüm türler `public` ve `show_in_rest` etkindir; arşiv sayfaları açıktır.

## Meta Alanları

Meta anahtarları `aktif_spor_{tür}_{alan}` biçimindedir. Tüm alanlar tek
değerlidir (`single = true`) ve REST API üzerinden okunup yazılabilir.

### `trainer`

| Alan         | Meta anahtarı                     | Tip      | Not |
|--------------|-----------------------------------|----------|-----|
| Fotoğraf     | `aktif_spor_trainer_photo`        | integer  | Görsel eki kimliği |
| Uzmanlık     | `aktif_spor_trainer_expertise`    | string   | Virgülle ayrılmış |
| Özgeçmiş     | `aktif_spor_trainer_resume`       | string   | Serbest metin |
| Sertifikalar | `aktif_spor_trainer_certificates` | string   | Her satıra bir sertifika |

### `hall`

| Alan         | Meta anahtarı                 | Tip            | Not |
|--------------|-------------------------------|----------------|-----|
| Salon Türü   | `aktif_spor_hall_type`        | string         | `basketbol`, `voleybol`, `cok_amacli`, `diger` |
| Kapasite     | `aktif_spor_hall_capacity`    | integer        | Kişi sayısı |
| Fotoğraflar  | `aktif_spor_hall_photos`      | array/integer  | Görsel eki kimlikleri |

### `package`

| Alan         | Meta anahtarı                    | Tip     | Not |
|--------------|----------------------------------|---------|-----|
| Fiyat        | `aktif_spor_package_price`       | number  | TL cinsinden |
| Seans Sayısı | `aktif_spor_package_sessions`    | integer | Seans adedi |
| Açıklama     | `aktif_spor_package_description` | string  | Kısa tanım |

## Okuma Yardımcıları

Şablonlarda doğrudan `get_post_meta()` yerine şu yardımcılar kullanılmalıdır:

- `aktif_spor_core_get_trainer_photo_id( $post_id )`
- `aktif_spor_core_get_trainer_expertise( $post_id )` — dizi döner
- `aktif_spor_core_get_trainer_resume( $post_id )`
- `aktif_spor_core_get_trainer_certificates( $post_id )` — dizi döner
- `aktif_spor_core_get_hall_type_label( $post_id )` — Türkçe etiket döner
- `aktif_spor_core_get_hall_capacity( $post_id )`
- `aktif_spor_core_get_hall_photos( $post_id )` — dizi döner
- `aktif_spor_core_get_package_price( $post_id )`
- `aktif_spor_core_get_package_sessions( $post_id )`
- `aktif_spor_core_get_package_description( $post_id )`

## Demo İçerik

Demo (örnek) içerik, hazır bir veritabanına tek komutla eklenebilir:

```
php wordpress/wp-content/plugins/aktif-spor-core/tools/demo-content.php
```

Betik, `wp-load.php` dosyasını bulup WordPress'i yükler ve aşağıdaki
Türkçe içeriği oluşturur:

| Tür     | İçerik |
|---------|--------|
| `trainer` | 4 antrenör (uzmanlık, özgeçmiş, sertifikalar ve demo fotoğrafı) |
| `hall`    | Basketbol Salonu 1, Basketbol Salonu 2 (Antrenman Sahası), Voleybol Salonu, Hakem Hizmeti |
| `package` | 8 kişisel antrenörlük paketi (fiyat, seans sayısı ve açıklama) |
| `page`    | Tesis Olanakları (soyunma odaları, duşlar, otopark, kafe) |

Ayrıntılar:

- İçerik **kurgusaldır**; gerçek antrenör, müşteri veya salon verisi içermez.
- Betik **slug** eşleşmesiyle çalışır: içerik varsa güncellenir, yoksa oluşturulur.
  Aynı betik tekrar çalıştırılırsa yinelenen kayıt oluşmaz.
- `--reset` seçeneği, daha önce eklenen demo içeriklerini silip sıfırdan kurar:
  `php wordpress/wp-content/plugins/aktif-spor-core/tools/demo-content.php --reset`
- Demo görselleri GD eklentisi gerektirmez; `tools/lib/placeholder-image.php`
  saf PHP ile PNG üretir ve medya kitaplığına ekler.
- Üretilen görsellere "Alternatif metin" (alt text) yazılır; `wp_get_attachment_image()`
  bu metni `alt` özniteliği olarak kullanır.
- WordPress'in varsayılan İngilizce örnek içeriği ("Hello world!", "Sample Page")
  çöp kutusuna taşınır.
- Eklenen kayıtlar `aktif_spor_demo_seed` meta anahtarı ile işaretlenir.
- Betik başka bir PHP dosyası tarafından "include" edildiğinde yalnızca
  fonksiyonlar tanımlanır; içerik üretimi `aktif_spor_demo_seed_all( $reset )`
  çağrısıyla yapılır. Bu fonksiyon **kendi başına da yeterlidir**: WordPress
  çalışma zamanı henüz yüklenmemişse `wp-load.php` dosyasını kendisi yükler;
  hazırlık başarısız olursa hata standart hata akışına yazılır ve boş sayım
  dizisi döner.
- **Betik veritabanına yazar.** Üretim (production) ya da hazırlık (staging)
  ortamında çalıştırılmamalıdır; canlı bir sitede demo içeriği oluşturur.

## Filtreler

| Filtre | Amaç |
|--------|------|
| `aktif_spor_core_post_types` | İçerik türü tanımlarını değiştirir |
| `aktif_spor_core_meta_fields` | Meta alanı tanımlarını değiştirir |
| `aktif_spor_core_hall_types` | Salon türü seçeneklerini değiştirir |

## Notlar

- Yönetim arayüzündeki tüm metinler Türkçedir.
- Görsel alanları medya kitaplığından seçilir; yalnızca `image/*` ekleri kabul edilir.
- Yeni içerik türü eklendiğinde yeniden yazma kuralları eklenti sürümü değiştiğinde otomatik yenilenir.
- Yönetim betik/stil adresleri `plugins_url()` ile üretilir; dosya sistemi yolu
  (`AKTIF_SPOR_CORE_PLUGIN_DIR`) adres olarak kullanılmaz.
- Salon türü seçenekleri tek kaynaktan (`aktif_spor_core_hall_types()`) gelir.

## Regresyon Testleri

Yönetim varlıklarının (betik/stil) gerçek bir URL olarak yüklendiğini ve salon
türü seçeneklerinin tek kaynaktan geldiğini doğrular:

```
php tests/test-admin-assets.php
```

Demo içeriğinin (antrenör, salon, paket, tesis olanakları) eksiksiz ve doğru
meta değerleriyle oluştuğunu doğrular:

```
php tests/test-demo-content.php
```

Bu test, çalışma zamanı denetimlerinden önce demo içeriğini **kendisi kurar**
(`aktif_spor_demo_seed_all()`; işlem idempotenttir). Böylece test temiz bir
veritabanında da çalışır ve üreticinin çıktısını doğrulayabilir; demo içeriğine
yapılan elle değişiklikler test sırasında üretici tarafından geri yazılır.

Demo içeriğinin **canlı veritabanı durumunu** (salt okunur) doğrular:

```
php tests/test-demo-content-state.php
```

Bu iki testin kapsamı bilinçli olarak ayrılmıştır:

| Test | Kapsam | Veritabanı |
|------|--------|------------|
| `test-demo-content.php` | **Üretici**: demo içeriğini kurar ve ürettiği kayıtları doğrular | yazar |
| `test-demo-content-state.php` | **Durum**: sitede kurulu içeriğin şu anki halini doğrular | yalnızca okur |

Üretici testi kendi yazdığı durumu yeniden denetlediği için "veritabanı bozuldu"
anlamına gelmez; bu yüzden canlı durum denetimleri ayrı dosyada tutulur.
Durum testi, demo içeriği kurulmamış bir veritabanında başarısız olur
(beklenen davranış); önce demo içeriğinin kurulmuş olması gerekir.

### Veritabanı koruması (üretici testi)

`tests/test-demo-content.php` demo içeriğini kurduğu için veritabanına **yazar**.
Bu yüzden çalıştırmadan önce ortam denetlenir. Koruma **kapalı varsayar**
(fail-closed): ortam türü açıkça güvenli değilse test çalıştırılmaz.

| Durum | Davranış |
|-------|----------|
| WordPress ortam türü `local` veya `development` | izin verilir |
| WordPress ortam türü `production` veya `staging` | test çalışmaz (çıkış kodu `1`) |
| Ortam türü **hiç tanımlı değilse** (WordPress varsayılanı `production`) | test çalışmaz (çıkış kodu `1`) |
| Veritabanı sunucusu yerel değil (`localhost`/`127.0.0.1` dışında) | test çalışmaz (çıkış kodu `1`) |
| `AKTIF_SPOR_TEST_ALLOW_DB_WRITE=1` | yukarıdaki kısıtlar atlanır (uyarı yazdırılır) |
| `AKTIF_SPOR_TEST_SKIP_DB=1` | veritabanı denetimleri atlanır, **hiçbir yazma yapılmaz** |

Ortam türü iki kez denetlenir: WordPress yüklenmeden önce `wp-config.php`
okunarak (tanım bulunamazsa WordPress'in varsayılanı `production` kabul
edilir) ve WordPress yüklendikten sonra `wp_get_environment_type()` ile. İkinci
denetim **hiçbir yazma yapılmadan** önce çalışır; reddedilirse test durur.

Örnekler:

```
php tests/test-demo-content.php                                  # yerel ortam
AKTIF_SPOR_TEST_SKIP_DB=1 php tests/test-demo-content.php        # yalnızca kaynak denetimleri
```

Testler, depodaki `tests/` klasöründeki dosyalardır. WordPress çalışma zamanı
gerektiren denetimler, veritabanı erişilebilir değilse atlanır; kaynak denetimleri
her koşulda çalışır. Çıkış kodu: hata varsa `1`, aksi hâlde `0`.
