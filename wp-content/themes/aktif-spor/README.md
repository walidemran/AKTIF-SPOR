# AKTİF SPOR — Alt Tema

AKTİF SPOR spor kompleksi web sitesi için özel alt temadır.
Ana tema: **Twenty Twenty-Five** (blok tema). Türkçe arayüz ve erişilebilirlik hedeflenir.

## Yapı

WordPress, blok temalarda `templates/` ve `parts/` altındaki blok dosyalarını kullanır:

- `parts/header.html` — site başlığı + sayfa listesi (`wp:page-list`); Twenty Twenty-Five'in aynı adlı parçasını geçersiz kılar.
- `parts/footer.html` — alt bilgi metni; Twenty Twenty-Five'in aynı adlı parçasını geçersiz kılar.
- `style.css` — tema başlık bilgileri (v1.1.0) + `:focus-visible`, `prefers-reduced-motion`, göreli yazı ve satır yüksekliği.
- `functions.php` — başlık/küçük resim desteği, `primary`/`footer` menü konumları, ana+alt tema stillerinin yüklenmesi, `main` öğesine `#icerik` eklenmesi ve **erişilebilirlik araç çubuğunun** yüklenmesi (aşağıya bakın).

## Erişilebilirlik araç çubuğu (v1.1.0)

Her sayfanın sağ alt köşesinde sabit bir **Erişilebilirlik** düğmesi bulunur (`&#9855;` / ♿):

- **Gece/Gündüz modu** — `<html>` öğesine `a11y-dark` sınıfı ekler; temanın renk değişkenlerini (base/contrast/accent) tersine çevirir; eklentinin açık tonlarını da kapsar.
- **Yazı boyutu küçült/büyült** — `html` kök öğesinin font boyutunu %80–%150 aralığında (12.5 adımlarla) değiştirir; tüm göreli birimler buna uyar.
- **Seçili Metni Oku** — fare ya da klavyeyle (Shift + Oklar) seçilen metni Türkçe (`tr-TR`) **Web Speech API** ile sesli okur; **Durdur** ve Escape okumayı keser; ses çıkışı yoksa veya ses yoksa sessizce atlar.
- Seçim yoksa "Lütfen önce okunacak metni işaretleyin." bildirimi gösterilir; tercihler `localStorage`'da saklanır (`aktifspor_a11y_mode`, `aktifspor_a11y_font`).
- `wp_head` öncesinde küçük bir `script` tercihleri ilk boyamadan önce uygular (koyu mod flash'ı önlenir).
- Her şey klavye ile erişilebilir; Escape paneli kapatır; düğmeler ve panel `aria-label`/`role=dialog`/`role=switch`/`role=status` ile işaretlidir.
- Tüm metinler Türkçedir.

Alt temanın kendi `templates/` dosyası yoktur; şablonlar Twenty Twenty-Five üst temasından
miras alınır (örn. blog ana sayfası üst temanın `home.html`'i ile işlenir). Önceki sürümde
bulunan `templates/index.html` üst temanın daha özel şablonları (`home.html` vb.) tarafından
lağvedildiği için kaldırılmıştır.

Blok şablonlar tek uygulamadır; ayrı bir PHP şablonu yoktur. Blok temalarda `parts/` çıktıyı üretir;
şablon seçimi üst temaya devredilir.

## Notlar

- Ziyaretçi sayfaları (Ana Sayfa, PT, Paketler, Antrenörler, Salonlar, Üyelik, İletişim ve Erişilebilirlik) eklenmiştir; sıradaki adımlar için `delivery/AKTIF-SPOR-TESLIM.md` dosyasına bakın.
- `functions.php` içine yalnızca tema kurulumu konur; işlevsellik `aktif-spor-core` eklentisine aittir.
