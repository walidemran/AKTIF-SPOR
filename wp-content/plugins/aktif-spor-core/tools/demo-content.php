<?php
/**
 * Demo içerik ekleyici (komut satırı).
 *
 * AKTİF SPOR spor kompleksi için örnek (demo) içerik üretir: antrenörler,
 * salonlar (2 basketbol + 1 voleybol + hakem hizmeti), tesis olanakları
 * sayfası ve kişisel antrenörlük paketleri.
 *
 * İçerik tamamen kurgusaldır; gerçek antrenör, müşteri veya salon verisi
 * içermez. Tüm metinler Türkçedir.
 *
 * Kullanım:
 *   php wordpress/wp-content/plugins/aktif-spor-core/tools/demo-content.php
 *   php wordpress/wp-content/plugins/aktif-spor-core/tools/demo-content.php --reset
 *
 * Betik "slug" eşleşmesiyle çalışır: içerik zaten varsa güncellenir, yoksa
 * oluşturulur. Aynı betiği tekrar çalıştırmak yinelenen kayıt oluşturmaz.
 *
 * Betik başka bir PHP dosyası tarafından "include" edildiğinde yalnızca
 * fonksiyonlar tanımlanır; hiçbir içerik değişikliği yapılmaz. İçerik
 * üretimi yalnızca aktif_spor_demo_seed_all() çağrısıyla yapılır. Bu sayede
 * regresyon testi (tests/test-demo-content.php) demo içeriğini kendi kurar.
 *
 * aktif_spor_demo_seed_all() kendi başına da yeterlidir: WordPress çalışma
 * zamanı yüklenmemişse betik wp-load.php dosyasını kendisi yükler.
 *
 * @package Aktif_Spor_Core
 */

$aktif_spor_demo_root = dirname( __DIR__, 4 ); // WordPress kök dizini.
$aktif_spor_demo_load = $aktif_spor_demo_root . '/wp-load.php';

/**
 * Demo içerik meta anahtarı.
 *
 * Üretilen içeriklerin işaretlendiği anahtardır; "--reset" seçeneği yalnızca
 * bu anahtarı taşıyan kayıtları siler.
 */
if ( ! defined( 'AKTIF_SPOR_DEMO_SEED_KEY' ) ) {
	define( 'AKTIF_SPOR_DEMO_SEED_KEY', 'aktif_spor_demo_seed' );
}

/**
 * Demo içerik sürümü.
 */
if ( ! defined( 'AKTIF_SPOR_DEMO_SEED_VERSION' ) ) {
	define( 'AKTIF_SPOR_DEMO_SEED_VERSION', 'v1' );
}

/**
 * Mesajı ekrana yazar.
 *
 * @param string $message Mesaj.
 */
function aktif_spor_demo_log( $message ) {
	echo $message . "\n";
}

/**
 * Hata mesajını standart hata akışına yazar.
 *
 * @param string $message Mesaj.
 */
function aktif_spor_demo_error( $message ) {
	if ( 'cli' === PHP_SAPI && defined( 'STDERR' ) ) {
		fwrite( STDERR, $message );

		return;
	}

	error_log( rtrim( $message ) );
}

/**
 * Betiğin doğrudan çalıştırıldığını belirler.
 *
 * "include" edildiğinde false döner; böylece başka betikler (örneğin
 * regresyon testi) bu dosyayı güvenle kullanabilir.
 *
 * @return bool Doğrudan çalıştırılıyorsa true.
 */
function aktif_spor_demo_is_direct_run() {
	if ( 'cli' === PHP_SAPI ) {
		global $argv;

		if ( ! is_array( $argv ) || ! isset( $argv[0] ) ) {
			return false;
		}

		$script = realpath( $argv[0] );
		$self   = realpath( __FILE__ );

		return $script && $self && $script === $self;
	}

	$script = isset( $_SERVER['SCRIPT_FILENAME'] ) ? realpath( $_SERVER['SCRIPT_FILENAME'] ) : false;
	$self   = realpath( __FILE__ );

	return $script && $self && $script === $self;
}

/**
 * WordPress çalışma zamanını ve eklentiyi hazırlar.
 *
 * WordPress zaten yüklüyse (örneğin regresyon testi bu betiği include
 * ettiğinde) yeniden yükleme yapılmaz.
 *
 * @return bool Hazırsa true, değilse false.
 */
function aktif_spor_demo_bootstrap() {
	global $aktif_spor_demo_root, $aktif_spor_demo_load;

	if ( ! function_exists( 'aktif_spor_core_meta_key' ) ) {
		if ( ! file_exists( $aktif_spor_demo_load ) ) {
			aktif_spor_demo_error( "wp-load.php bulunamadı: {$aktif_spor_demo_load}\n" );

			return false;
		}

		if ( ! defined( 'WP_USE_THEMES' ) ) {
			define( 'WP_USE_THEMES', false );
		}

		require_once $aktif_spor_demo_load;
	}

	if ( ! function_exists( 'aktif_spor_core_meta_key' ) ) {
		aktif_spor_demo_error( "AKTİF SPOR çekirdek eklentisi etkin değil; demo içerik eklenemiyor.\n" );

		return false;
	}

	require_once __DIR__ . '/lib/placeholder-image.php';

	return true;
}

/**
 * Demo içerik verisini döndürür.
 *
 * @return array<string,mixed> İçerik türü => kayıt listesi.
 */
function aktif_spor_demo_content() {
	$data = array(
		'trainer' => array(
			array(
				'slug'     => 'ayse-yilmaz',
				'title'    => 'Ayşe Yılmaz',
				'excerpt'  => 'Spor Bilimleri mezunu, 9 yıllık deneyimli kişisel antrenör; kilo verme, postpartum dönem ve sakatlık sonrası rehabilitasyon programlarını yürütüyor.',
				'initials' => 'AY',
				'image'    => 'AYŞE YILMAZ',
				'content'  => <<<'HTML'
<p><strong>Ayşe Yılmaz</strong>, kişisel antrenörlük (PT) alanında 9 yıllık deneyime sahip bir spor uzmanıdır. Spor Bilimleri bölümü mezunudur; üniversite yüzme takımında 4 sezon kondisyon antrenörü olarak görev almıştır.</p>

<h2>Uzmanlık Alanları</h2>
<ul>
<li>Kilo verme ve yağ yakımı programları</li>
<li>Postpartum (doğum sonrası) dönem antrenörlüğü</li>
<li>Sakatlık sonrası rehabilitasyon ve sporu dönüş hazırlığı</li>
<li>Masa başı çalışanlar için kilo kontrolü ve sırt sağlığı programları</li>
</ul>

<h2>Antrenörlük Yaklaşımı</h2>
<p>Her üyeyle ilk seansta vücut analizi, hareketsizlik değerlendirmesi ve sağlık geçmişi görüşmesi yapılır. Program 6 ila 12 haftalık dönemler hâlinde hazırlanır; dört haftada bir ölçüm (tartı, bel çevresi, vücut yağ oranı) tekrarlanır ve program gereksinime göre güncellenir.</p>

<h2>Çalışma Saatleri</h2>
<p>Pazartesi – Cuma: 09:00 – 13:00 ve 16:00 – 21:00<br />Cumartesi: 09:00 – 15:00</p>

<p><em>Not: Bu profil demo amaçlıdır; gerçek kişisel veri içermez.</em></p>
HTML,
				'meta'      => array(
					'expertise'    => 'Kişisel Antrenörlük (PT), Kilo Verme, Postpartum Antrenörlük, Sakatlık Sonrası Rehabilitasyon',
					'resume'       => <<<'TEXT'
Spor Bilimleri bölümü mezunu (4 yıl).
2016 – 2019: Üniversite yüzme takımında kondisyon antrenörü.
2019 – 2023: Fitness merkezinde bireysel ve grup antrenörlüğü; 600 üyeyi aşkın kişiyle çalıştı.
2023 – : AKTİF SPOR'da kişisel antrenörlük, kilo verme ve sakatlık sonrası rehabilitasyon programlarını yürütüyor.
TEXT,
					'certificates' => <<<'TEXT'
NASM CPT – Certified Personal Trainer Sertifikası
T.C. Sağlık Bakanlığı Beden Eğitimi ve Spor Öğretmenliği Sertifikası
Sakatlık Sonrası Rehabilitasyon Egzersiz Uzmanlığı Sertifikası
İlk Yardım ve Otomatik Defibrilatör (AED) Kullanım Sertifikası
TEXT,
				),
			),
			array(
				'slug'     => 'mehmet-demir',
				'title'    => 'Mehmet Demir',
				'excerpt'  => 'Beden Eğitimi ve Spor Yüksekokulu mezunu; kas kuvvetlendirme, hipertrofi ve voleybol kondisyonu alanında 7 yıllık deneyime sahip antrenör.',
				'initials' => 'MD',
				'image'    => 'MEHMET DEMIR',
				'content'  => <<<'HTML'
<p><strong>Mehmet Demir</strong>, ağırlık antrenmanı ve saha kondisyonu alanında 7 yıldır çalışmaktadır. Beden Eğitimi ve Spor Yüksekokulu mezunudur; profesyonel voleybol liginde 3 sezon takım kondisyon antrenörü görevinde bulunmuştur.</p>

<h2>Uzmanlık Alanları</h2>
<ul>
<li>Kas kuvvetlendirme ve hipertrofi programları</li>
<li>Özel kuvvet ve ağırlık antrenmanı teknikleri</li>
<li>Voleybol takımı kondisyonu ve sakatlık önleme</li>
<li>Genç erkek sporcular için performans geliştirme</li>
</ul>

<h2>Antrenörlük Yaklaşımı</h2>
<p>Antrenman programları hareket kalitesini önceleyen bir yaklaşımla hazırlanır. Her seansta ağırlık ve teknik kayıt tutulur; altı haftalık dönemlerde program yeniden değerlendirilir. Öğrenciler ve amatör sporcular için başlangıç teknik eğitimi ücretsiz olarak sunulur.</p>

<h2>Çalışma Saatleri</h2>
<p>Pazartesi – Cuma: 10:00 – 14:00 ve 17:00 – 22:00<br />Pazar: 10:00 – 14:00</p>

<p><em>Not: Bu profil demo amaçlıdır; gerçek kişisel veri içermez.</em></p>
HTML,
				'meta'      => array(
					'expertise'    => 'Kas Kuvvetlendirme, Hipertrofi, Ağırlık Antrenmanı, Voleybol Kondisyonu',
					'resume'       => <<<'TEXT'
Beden Eğitimi ve Spor Yüksekokulu mezunu (4 yıl).
2015 – 2018: Profesyonel voleybol ligi altyapısında kondisyon antrenörü.
2018 – 2022: Özel spor kulübünde güç ve kondisyon antrenörlüğü; milli takım seçmelerinde yardımcı antrenör.
2022 – : AKTİF SPOR'da kas kuvvetlendirme, hipertrofi ve voleybol kondisyonu programlarını yürütüyor.
TEXT,
					'certificates' => <<<'TEXT'
NASM CPT – Certified Personal Trainer Sertifikası
TSAKB Sakatlık Önleme ve Koruma Eğitmeni Sertifikası
ANTROPAC İnsan Performansı Uzmanlığı Eğitimi
Ağırlık Antrenmanı Teknik Gelişim Eğitimi
İlk Yardım ve Otomatik Defibrilatör (AED) Kullanım Sertifikası
TEXT,
				),
			),
			array(
				'slug'     => 'zeynep-kaya',
				'title'    => 'Zeynep Kaya',
				'excerpt'  => 'Pilates, hamile ve postpartum antrenörlük ile esneklik ve mobilite alanında uzman; 6 yıllık deneyime sahip kişisel antrenör.',
				'initials' => 'ZK',
				'image'    => 'ZEYNEP KAYA',
				'content'  => <<<'HTML'
<p><strong>Zeynep Kaya</strong>, mat pilates, hamile ve postpartum dönem antrenörlüğü ile esneklik ve mobilite çalışmalarında uzmanlaşmıştır. Spor Bilimleri bölümü mezunudur; 6 yıldır grup ve bireysel seanslar yürütmektedir.</p>

<h2>Uzmanlık Alanları</h2>
<ul>
<li>Mat pilates dersleri ve kişisel pilates seansları</li>
<li>Hamile (prenatal) ve postpartum dönem antrenörlüğü</li>
<li>Esneklik, mobilite ve postür düzeltme çalışmaları</li>
<li>Stres yönetimi ve nefes odaklı grup seansları</li>
</ul>

<h2>Antrenörlük Yaklaşımı</h2>
<p>Seanslar ısınma, nefes ve postür çalışması, ana egzersiz bloğu ve esneklik olmak üzere dört bölümden oluşur. Hamile ve postpartum programlarında doktor onayı zorunludur; seans planı haftalık olarak kişiye özel ilerlemeye göre güncellenir.</p>

<h2>Çalışma Saatleri</h2>
<p>Pazartesi – Cuma: 09:00 – 13:00 ve 16:00 – 20:00<br />Cumartesi: 10:00 – 14:00</p>

<p><em>Not: Bu profil demo amaçlıdır; gerçek kişisel veri içermez.</em></p>
HTML,
				'meta'      => array(
					'expertise'    => 'Pilates, Hamile ve Postpartum Antrenörlük, Esneklik ve Mobilite',
					'resume'       => <<<'TEXT'
Spor Bilimleri bölümü mezunu; pilates ve yoga alanında 6 yıllık deneyim.
2018 – 2021: Butik fitness stüdyosunda mat pilates ve hamile yoga eğitmeni.
2021 – 2023: Kadın sağlığı merkezinde postpartum rehabilitasyon programı yürütücüsü.
2023 – : AKTİF SPOR'da pilates, hamile ve postpartum antrenörlüğü ile esneklik ve mobilite seansları.
TEXT,
					'certificates' => <<<'TEXT'
Yoga Alliance RYT-200 Yoga Eğitimi Sertifikası
Prenatal (Hamile) Yoga Eğitimi
Balanced Body Mat Pilates Eğitimi
Anatomi ve Fizyoloji Temel Eğitimi
İlk Yardım ve Otomatik Defibrilatör (AED) Kullanım Sertifikası
TEXT,
				),
			),
			array(
				'slug'     => 'emre-sahin',
				'title'    => 'Emre Şahin',
				'excerpt'  => 'Basketbol kondisyonu ve genç sporcu gelişimi alanında uzman; sakatlık önleme eğitmenliği ve altyapı antrenörlüğü deneyimi.',
				'initials' => 'EŞ',
				'image'    => 'EMRE ŞAHIN',
				'content'  => <<<'HTML'
<p><strong>Emre Şahin</strong>, basketbol kondisyonu, genç sporcu gelişimi ve sakatlık önleme konularında çalışmaktadır. Beden Eğitimi ve Spor Yüksekokulu mezunudur; 6 yıllık basketbol antrenörlüğü deneyimi bulunmaktadır.</p>

<h2>Uzmanlık Alanları</h2>
<ul>
<li>Basketbol kondisyonu ve saha hazırlığı</li>
<li>Genç sporcu gelişimi (12–18 yaş) ve motorik beceri çalışmaları</li>
<li>Sakatlık önleme ve sakatlık sonrası dönüş programları</li>
<li>Okul ve kulüp takımlarına kondisyon desteği</li>
</ul>

<h2>Antrenörlük Yaklaşımı</h2>
<p>Genç sporcularda yaşa uygun hareket yükü, teknik gelişim ve oyun içi kondisyon birlikte ele alınır. Seanslarda oyuncu sağlığı ve sakatlık önleme kontrol listeleri kullanılır; velilere yönelik kısa bilgilendirme notları hazırlanır.</p>

<h2>Çalışma Saatleri</h2>
<p>Pazartesi – Cuma: 08:00 – 12:00 ve 15:00 – 20:00<br />Cumartesi – Pazar: 09:00 – 13:00</p>

<p><em>Not: Bu profil demo amaçlıdır; gerçek kişisel veri içermez.</em></p>
HTML,
				'meta'      => array(
					'expertise'    => 'Basketbol Kondisyonu, Genç Sporcu Gelişimi, Sakatlık Önleme',
					'resume'       => <<<'TEXT'
Beden Eğitimi ve Spor Yüksekokulu mezunu; basketbol oyuncusluğu ve kondisyon antrenörlüğü deneyimi.
2017 – 2020: Basketbol altyapısında antrenör yardımcılığı (U12 ve U14 takımları).
2020 – 2023: Genç basketbol takımlarında sakatlık önleme ve kondisyon programı hazırlığı.
2023 – : AKTİF SPOR'da genç sporcu kondisyon programları ve basketbol kondisyon seansları.
TEXT,
					'certificates' => <<<'TEXT'
Türkiye Basketbol Federasyonu Basketbol Antrenörlüğü Eğitimi
TSAKB Sakatlık Önleme ve Koruma Eğitmeni Sertifikası
Çocuklarda Sakatlığın Önlenmesi Eğitimi
Basketbol Kondisyon Programlama Uzmanlığı
İlk Yardım ve Otomatik Defibrilatör (AED) Kullanım Sertifikası
TEXT,
				),
			),
		),
		'hall'     => array(
			array(
				'slug'     => 'basketbol-salonu-1',
				'title'    => 'Basketbol Salonu 1',
				'excerpt'  => 'FIBA ölçülerinde parke zeminli, 12 kişilik kapasiteli ve 60 kişilik tribünlü ana basketbol salonu.',
				'capacity' => 12,
				'type'     => 'basketbol',
				'images'   => array(
					array(
						'label'  => 'BASKETBOL SALONU 1',
						'variant' => 1,
					),
					array(
						'label'  => 'BASKETBOL SALONU 1',
						'variant' => 2,
					),
				),
				'content'  => <<<'HTML'
<p>Birinci basketbol salonumuz, FIBA standartlarında 28 x 15 metre ölçüye sahip parke zeminle hizmet verir. Salon 12 kişilik kapasitesiyle (10 oyuncu, 2 hakem ve yedek oyuncular) resmi müsabaka, antrenman ve özel etkinlikler için uygundur.</p>

<h2>Salon Özellikleri</h2>
<ul>
<li>FIBA ölçülerinde parke (akrilik) zemin ve temperlen cam paneller</li>
<li>LED aydınlatma, havalandırma ve yaz aylarında klima</li>
<li>Elektronik skor tabelası ve hakem masası</li>
<li>60 kişilik seyir tribünü</li>
<li>Yanında soyunma odaları, sıcak duşlar ve kilitlenebilir numaralı dolaplar</li>
<li>Ücretsiz kapalı otopark ve kafe erişimi</li>
</ul>

<h2>Kullanım ve Rezervasyon</h2>
<p>Salon üyelik rezervasyonlarına ve saatlik kiralamaya açıktır. Rezervasyon sırasında hakem hizmeti ile ekipman kiralama seçenekleri sunulur. Salon kiralama ve hakem ücretleri rezervasyon onayı sırasında hesaplanır.</p>
HTML,
			),
			array(
				'slug'     => 'basketbol-salonu-2',
				'title'    => 'Basketbol Salonu 2 (Antrenman Sahası)',
				'excerpt'  => 'Kondisyon ve antrenman çalışmalarına ayrılmış, taşınabilir potalı ve video analiz imkânı sunan basketbol antrenman sahası.',
				'capacity' => 14,
				'type'     => 'basketbol',
				'images'   => array(
					array(
						'label'  => 'BASKETBOL SALONU 2',
						'variant' => 2,
					),
					array(
						'label'  => 'BASKETBOL SALONU 2',
						'variant' => 3,
					),
				),
				'content'  => <<<'HTML'
<p>İkinci basketbol salonumuz, kondisyon ve teknik antrenman çalışmalarına ayrılmıştır. Aynı ölçülerdeki sahada taşınabilir potalar kullanılır; bu sayede iki takım aynı anda farklı çalışmalar yapabilir.</p>

<h2>Salon Özellikleri</h2>
<ul>
<li>28 x 15 metre parke zemin, taşınabilir potalar</li>
<li>İki takım için eş zamanlı çalışma imkânı</li>
<li>Antrenman analizi için sabit kamera ve ekran sistemi</li>
<li>Dış hava görüntüsü sağlayan yüksek pencereler</li>
<li>14 kişilik kapasite (10 oyuncu, 2 hakem, 2 antrenör)</li>
</ul>

<h2>Kullanım ve Rezervasyon</h2>
<p>Salon; antrenman, prova ve kulüp etkinlikleri için kullanılır. Rezervasyonlar üye panelinden veya resepsiyondan yapılabilir; hakem hizmeti bu salonda da talep edilebilir.</p>
HTML,
			),
			array(
				'slug'     => 'voleybol-salonu',
				'title'    => 'Voleybol Salonu',
				'excerpt'  => '18 x 9 metre ölçülerinde, 6+6 formatında oyun için uygun 14 kişilik kapasiteli voleybol salonu.',
				'capacity' => 14,
				'type'     => 'voleybol',
				'images'   => array(
					array(
						'label'  => 'VOLEYBOL SALONU',
						'variant' => 3,
					),
					array(
						'label'  => 'VOLEYBOL SALONU',
						'variant' => 1,
					),
				),
				'content'  => <<<'HTML'
<p>Voleybol salonumuz, uluslararası ölçülerde 18 x 9 metre zemin alanına sahiptir. File sistemi, yükseklik ayarlı halka direği ve sıçrama koruma perdeleriyle donatılmıştır. Salon 14 kişilik kapasitelidir (12 voleybolcu, 2 hakem ve antrenör).</p>

<h2>Salon Özellikleri</h2>
<ul>
<li>18 x 9 metre parke zemin ve profesyonel file sistemi</li>
<li>LED aydınlatma ve akustik tavan kaplaması</li>
<li>80 kişilik seyir tribünü ve hakem masası</li>
<li>Top ve file ekipmanı kiralama imkânı</li>
<li>Soyunma odaları ve sıcak duşlara doğrudan erişim</li>
</ul>

<h2>Kullanım ve Rezervasyon</h2>
<p>Salon; okul ve kulüp maçları, lig müsabakaları ve özel organizasyonlar için kiralanabilir. Rezervasyon sırasında hakem hizmeti seçeneği sunulur.</p>
HTML,
			),
			array(
				'slug'     => 'hakem-hizmeti',
				'title'    => 'Hakem Hizmeti',
				'excerpt'  => 'Basketbol ve voleybol branşlarında lisanslı hakem desteği; salon rezervasyonlarına ek seçenek olarak sunulur.',
				'capacity' => 2,
				'type'     => 'diger',
				'images'   => array(
					array(
						'label'  => 'HAKEM HİZMETİ',
						'variant' => 2,
					),
				),
				'content'  => <<<'HTML'
<p>AKTİF SPOR bünyesinde basketbol ve voleybol branşlarında lisanslı, deneyimli hakemler bulunmaktadır. Hakem hizmeti, salon rezervasyonlarına isteğe bağlı bir ek seçenek olarak sunulur.</p>

<h2>Hizmet Kapsamı</h2>
<ul>
<li>Rezervasyon saatinde sahada hazır bulunma ve maç öncesi ısınma kontrolü</li>
<li>Maç kurallarına uygun oyun yönetimi ve ihlal bildirimi</li>
<li>Basketbol (2 ve 3 kişilik) ve voleybol (1 ve 2 kişilik) hakem kadroları</li>
<li>Aynı anda en fazla 2 hakem görevlendirilebilir</li>
</ul>

<h2>Ücretlendirme</h2>
<p>Saatlik hakem ücreti 600 TL'dir ve salon kiralama ücretine ek olarak rezervasyon onayı sırasında hesaplanır. Hakem hizmeti alınmayan rezervasyonlarda maçın yönetimi üyeye aittir.</p>

<p><em>Not: Bu sayfa demo amaçlıdır; gerçek hakem bilgisi içermez.</em></p>
HTML,
			),
		),
		'package'  => array(
			array(
				'slug'      => 'bireysel-pt-tek-seans',
				'title'     => 'Bireysel PT Tek Seans',
				'price'     => 750,
				'sessions'  => 1,
				'description' => '60 dakikalık bireysel kişisel antrenörlük seansı; vücut analizi ve kişiselleştirilmiş egzersiz programı dâhil.',
				'content'   => <<<'HTML'
<p>Kişisel antrenör eşliğinde gerçekleştirilen 60 dakikalık bireysel seans, hedefe göre hazırlanmış egzersiz programını içerir. Seanslar randevu sistemi üzerinden planlanır.</p>

<h2>Seans İçeriği</h2>
<ul>
<li>Isınma ve mobilizasyon: 10 dakika</li>
<li>Vücut analizi ve teknik değerlendirme: 10 dakika</li>
<li>Ana çalışma (ağırlık, fonksiyonel veya kondisyon): 30 dakika</li>
<li>Soğuma ve esneklik: 10 dakika</li>
</ul>

<h2>Kimler İçin Uygun?</h2>
<p>Başlangıç seviyesinden orta seviyeye kadar tüm üyeler için uygundur. Sağlık beyanı gerektiren özel durumlar ilk seansta değerlendirilir ve gerekirse hekim onayı istenir.</p>

<h2>Geçerlilik ve İptal</h2>
<p>Tek seans satın alındığı tarihten itibaren 30 gün içinde kullanılabilir. Seans en az 24 saat önceden iptal edilirse ödeme kredi üzerine geri yüklenir.</p>
HTML,
			),
			array(
				'slug'      => 'bireysel-pt-8-seans-paketi',
				'title'     => 'Bireysel PT 8 Seans Paketi',
				'price'     => 5400,
				'sessions'  => 8,
				'description' => '8 seanslık bireysel kişisel antrenörlük paketi; seans başına 675 TL.',
				'content'   => <<<'HTML'
<p>Sekiz haftalık bireysel antrenörlük paketi, düzenli ilerleme isteyen üyeler için hazırlanmıştır. Program, ilk seansta yapılan vücut analizi sonucuna göre antrenör tarafından oluşturulur.</p>

<h2>Paket İçeriği</h2>
<ul>
<li>60 dakikalık 8 bireysel seans</li>
<li>Başlangıçta vücut analizi ve hedef belirleme</li>
<li>Haftalık egzersiz programı ve ödev takibi</li>
<li>4. ve 8. seansta ölçüm ve program yenileme</li>
<li>Beslenme ve uyku önerileri desteği</li>
</ul>

<h2>Kullanım Süresi</h2>
<p>Paket, satın alındığı tarihten itibaren 10 hafta içinde kullanılmalıdır. Kullanılmayan seanslar ücret iadesi kapsamında değerlendirilmez; üyeler seans tarihlerini üye panelinden değiştirebilir.</p>
HTML,
			),
			array(
				'slug'      => 'bireysel-pt-12-seans-paketi',
				'title'     => 'Bireysel PT 12 Seans Paketi',
				'price'     => 7200,
				'sessions'  => 12,
				'description' => '12 seanslık bireysel kişisel antrenörlük paketi; seans başına 600 TL.',
				'content'   => <<<'HTML'
<p>On iki seanslık bireysel antrenörlük paketi, dönemsel hedefler için en çok tercih edilen pakettir. Seanslar haftada bir olarak planlanır ve üç aylık dönem boyunca ölçümlerle desteklenir.</p>

<h2>Paket İçeriği</h2>
<ul>
<li>60 dakikalık 12 bireysel seans</li>
<li>Başlangıçta detaylı vücut analizi ve program planı</li>
<li>Aylık ölçüm (tartı, bel çevresi, vücut yağ oranı)</li>
<li>Üç aylık ilerleme takibi ve program güncellemeleri</li>
<li>Antrenör ile haftalık kısa geri bildirim</li>
</ul>

<h2>Kullanım Süresi</h2>
<p>Paket 14 hafta içinde tamamlanmalıdır. Süresi dolan üyelerin kalan seanslarını ücret iadesiyle sonlandırma hakkı vardır.</p>
HTML,
			),
			array(
				'slug'      => 'grup-pt-tek-seans',
				'title'     => 'Grup PT Tek Seans (4 Kişilik)',
				'price'     => 350,
				'sessions'  => 1,
				'description' => 'En fazla 4 kişilik grupta 75 dakikalık kondisyon ve mobilite seansı.',
				'content'   => <<<'HTML'
<p>En fazla 4 kişilik grupla yapılan 75 dakikalık grup seansı, bireysel programa giremeyen üyeler için uygundur. Tüm üyeler aynı programı, kendi kondisyon seviyesine göre uygular.</p>

<h2>Seans İçeriği</h2>
<ul>
<li>Isınma ve eklem hareketliliği: 15 dakika</li>
<li>Grup egzersizleri (ağırlık, fonksiyonel, mobilite): 45 dakika</li>
<li>Soğuma ve nefes çalışması: 15 dakika</li>
</ul>

<h2>Grup ve Kontenjan</h2>
<p>Grup en fazla 4 üyeden oluşur ve seans günü sabit gruplara atanır. Kontenjan dolduğunda bir sonraki gruba yazılır. Kişisel antrenör eşliğinde yapılır.</p>
HTML,
			),
			array(
				'slug'      => 'grup-pt-10-seans-paketi',
				'title'     => 'Grup PT 10 Seans Paketi',
				'price'     => 3000,
				'sessions'  => 10,
				'description' => 'En fazla 4 kişilik grupta 10 seanslık paket; seans başına 300 TL.',
				'content'   => <<<'HTML'
<p>On seanslık grup paketi, düzenli grup çalışması arayan üyeler için hazırlanmıştır. Seanslar haftada iki gün, sabah ve akşam gruplarında yapılır.</p>

<h2>Paket İçeriği</h2>
<ul>
<li>75 dakikalık 10 grup seansı</li>
<li>Başlangıçta kondisyon değerlendirmesi ve grup hedefi belirleme</li>
<li>Periyodik ölçüm ve grup programının güncellenmesi</li>
<li>Seans iptalinde grup üyeleri arasında kolay devir imkânı</li>
</ul>

<h2>Kullanım Süresi</h2>
<p>Paket satın alındığı tarihten itibaren 12 hafta içinde kullanılmalıdır.</p>
HTML,
			),
			array(
				'slug'      => 'rehabilitasyon-paketi-6-seans',
				'title'     => 'Sakatlık Sonrası Rehabilitasyon Paketi (6 Seans)',
				'price'     => 4800,
				'sessions'  => 6,
				'description' => 'Hekim kontrolü sonrası 6 seanslık kişiselleştirilmiş sakatlık sonrası rehabilitasyon programı.',
				'content'   => <<<'HTML'
<p>Ameliyat veya yaralanma sonrası spora dönüş programı, hekim onayı ve fizyoterapist desteğiyle hazırlanır. Paket, kişinin iyileşme sürecine göre özel olarak planlanır.</p>

<h2>Paket İçeriği</h2>
<ul>
<li>45 dakikalık 6 bireysel rehabilitasyon seansı</li>
<li>Hareket açıklığı, kuvvet ve denge çalışmaları</li>
<li>Ağrı ve ölçüm takibi</li>
<li>Spora dönüş testi ve egzersiz önerileri</li>
</ul>

<h2>Kimler İçin Uygun?</h2>
<p>Operasyon, ortopedi veya nörolojik sorunlar sonrası rehabilitasyon sürecindeki üyeler için uygundur. Seans öncesi hekim onayı zorunludur; onay bulunmayan üyelerin seansı planlanmaz.</p>

<h2>Kullanım Süresi</h2>
<p>Paket 8 hafta içinde tamamlanmalıdır; iyileşme sürecine göre seans aralıkları ayarlanır.</p>
HTML,
			),
			array(
				'slug'      => 'kilo-verme-paketi-12-seans',
				'title'     => 'Kilo Verme ve Yağ Yakımı Paketi (12 Seans)',
				'price'     => 6600,
				'sessions'  => 12,
				'description' => '12 seanslık kilo verme programı; haftalık ölçüm ve beslenme desteği dâhil.',
				'content'   => <<<'HTML'
<p>Kilo verme ve yağ yakımı odaklı 12 seanslık program, beslenme ve uyku düzeni ile birlikte uygulanır. Hedef kilonun belirlenmesi için ilk seansta ölçüm ve görüşme yapılır.</p>

<h2>Paket İçeriği</h2>
<ul>
<li>60 dakikalık 12 bireysel seans</li>
<li>Haftalık tartı, bel çevresi ve vücut yağ oranı ölçümü</li>
<li>Temel beslenme önerileri ve örnek günlük menü</li>
<li>Direnç, kardiyo ve mobilite kombinasyonu programlar</li>
<li>Dönem sonu detaylı değerlendirme raporu</li>
</ul>

<h2>Kimler İçin Uygun?</h2>
<p>18 yaş üzeri, sağlık sorunu bulunmayan ve düzenli egzersiz yapabilecek üyeler için uygundur. tiroid ve kalp-damar hastalığı gibi özel durumlarda hekim onayı istenir.</p>

<h2>Kullanım Süresi</h2>
<p>Paket 14 hafta içinde tamamlanmalıdır.</p>
HTML,
			),
			array(
				'slug'      => 'genc-sporcu-kondisyon-paketi',
				'title'     => 'Genç Sporcu Kondisyon Paketi (8 Seans)',
				'price'     => 3200,
				'sessions'  => 8,
				'description' => '14-18 yaş genç sporcular için 8 seanslık kondisyon ve sakatlık önleme programı.',
				'content'   => <<<'HTML'
<p>Genç sporcular için hazırlanmış sekiz seanslık kondisyon programı, yaşa uygun yük yönetimi, teknik gelişim ve sakatlık önleme çalışmalarını bir araya getirir. Velilerin seanslara katılımı teşvik edilir.</p>

<h2>Paket İçeriği</h2>
<ul>
<li>45 dakikalık 8 bireysel seans</li>
<li>Yaşa uygun motorik beceri ve koordinasyon çalışmaları</li>
<li>Sakatlık önleme kontrol listesi ve egzersiz bilinci</li>
<li>Spor branşına özel kondisyon yönlendirmesi</li>
<li>Velilere yönelik sakatlık önleme bilgilendirmesi</li>
</ul>

<h2>Kimler İçin Uygun?</h2>
<p>14 – 18 yaş arası, düzenli spor yapan gençler için uygundur. Sağlık beyanı ve veli onayı zorunludur.</p>

<h2>Kullanım Süresi</h2>
<p>Paket 10 hafta içinde kullanılmalıdır.</p>
HTML,
			),
		),
	);

	// Tesis olanakları sayfası (Task 3: soyunma odaları, duşlar, otopark, kafe).
	$data['page'] = array(
		array(
			'slug'    => 'tesis-olanaklari',
			'title'   => 'Tesis Olanakları',
			'excerpt' => 'Soyunma odaları, sıcak duşlar, ücretsiz otopark ve spor sonrası kafe hizmeti dâhil AKTİF SPOR tesis olanakları.',
			'content' => <<<'HTML'
<p>AKTİF SPOR, sporcunun antrenman sonrası ihtiyaçlarını da karşılayan bir spor kompleksidir. Tüm alanlar zemin katta yer alan resepsiyondan kontrol edilir; engelli erişimi ve tekerlekli sandalye kullanımına uygundur.</p>

<h2>Soyunma Odaları</h2>
<p>Komplekste toplam 8 adet soyunma odası bulunmaktadır (4 bayan, 4 bay). Her odada duş, aynalı lavabo, oturma bankı, askılık ve numaralı dolaplar yer alır; dolaplar kilitlenebilir. Temiz çarşaf ve şampuan ücretsiz olarak sağlanır.</p>

<h2>Duşlar</h2>
<p>Her soyunma odasının hemen yanında 4 duş başlığı bulunur; sıcak su 24 saat boyunca kesintisiz kullanılabilir. Duşlarda şampuan, duş jeli, saç kurutma makinesi ve vücut ölçüm tartısı bulunur.</p>

<h2>Otopark</h2>
<p>Kompleksin 120 araçlık kapalı otoparkı üyelerimize ve salon kiralayan misafirlerimize ücretsizdir. 30 araçlık misafir otoparkı ziyaretçiler içindir. Elektrikli araç şarj ünitesi 6 istasyon mevcuttur.</p>

<h2>Kafe</h2>
<p>Spor alanlarının içinde yer alan kafe, antrenman öncesi ve sonrası için protein shake, enerji bar, meyve, sandviç, kahve ve meşrubat sunar. Tüm ürünlerde üye indirimi uygulanır.</p>

<h2>Diğer Olanaklar</h2>
<ul>
<li>Ücretsiz yüksek hızlı internet (Wi-Fi)</li>
<li>Çalışma saatleri: her gün 07:00 – 23:00</li>
<li>Vücut analizi için ölçüm noktası ve kilo tartısı</li>
<li>Ücretsiz su istasyonları</li>
<li>Kilitli dolap ve emanet kasası</li>
<li>Engelli erişimi, tekerlekli sandalye park alanı ve sesli yönlendirme</li>
</ul>
HTML,
		),
	);

	return $data;
}

/**
 * İçerik türü için mevcut kaydı bulur.
 *
 * @param string $post_type İçerik türü.
 * @param string $slug      Kalıcı bağlantı (slug).
 * @return WP_Post|null Bulunan kayıt ya da null.
 */
function aktif_spor_demo_find( $post_type, $slug ) {
	$found = get_page_by_path( $slug, OBJECT, $post_type );

	return $found ? $found : null;
}

/**
 * İçeriği oluşturur veya günceller.
 *
 * @param string $post_type İçerik türü.
 * @param array  $item      İçerik tanımı.
 * @param int    $author_id Yazar kimliği.
 * @return int Kayıt kimliği (0 ise başarısız).
 */
function aktif_spor_demo_upsert( $post_type, array $item, $author_id ) {
	$existing = aktif_spor_demo_find( $post_type, $item['slug'] );

	$postarr = array(
		'post_type'    => $post_type,
		'post_status'  => 'publish',
		'post_title'   => $item['title'],
		'post_name'    => $item['slug'],
		'post_content' => isset( $item['content'] ) ? $item['content'] : '',
		'post_excerpt' => isset( $item['excerpt'] ) ? $item['excerpt'] : '',
		'post_author'  => $author_id,
	);

	if ( $existing ) {
		$postarr['ID'] = $existing->ID;

		$result = wp_update_post( $postarr, true );
		$post_id = $existing->ID;
	} else {
		$result = wp_insert_post( $postarr, true );
		$post_id = is_wp_error( $result ) ? 0 : (int) $result;
	}

	if ( is_wp_error( $result ) ) {
		aktif_spor_demo_log( '  [HATA] ' . $item['title'] . ': ' . $result->get_error_message() );

		return 0;
	}

	update_post_meta( $post_id, AKTIF_SPOR_DEMO_SEED_KEY, AKTIF_SPOR_DEMO_SEED_VERSION );

	return $post_id;
}

/**
 * Meta alanlarını eklentinin kendi temizleyicileriyle yazar.
 *
 * @param int    $post_id   Kayıt kimliği.
 * @param string $post_type İçerik türü.
 * @param array  $meta      Alan adı => değer.
 */
function aktif_spor_demo_set_meta( $post_id, $post_type, array $meta ) {
	$fields = aktif_spor_core_get_meta_fields( $post_type );

	foreach ( $meta as $field => $value ) {
		if ( ! isset( $fields[ $field ] ) ) {
			aktif_spor_demo_log( '  [UYARI] Bilinmeyen meta alanı: ' . $post_type . '.' . $field );

			continue;
		}

		$key       = aktif_spor_core_meta_key( $post_type, $field );
		$sanitized = call_user_func( $fields[ $field ]['sanitize'], $value );

		if ( aktif_spor_core_is_empty_meta_value( $sanitized ) ) {
			delete_post_meta( $post_id, $key );

			continue;
		}

		update_post_meta( $post_id, $key, wp_slash( $sanitized ) );
	}
}

/**
 * Görselin alternatif metnini (alt text) yazar.
 *
 * WordPress'in "Alternatif Metin" alanı "_wp_attachment_image_alt" meta
 * anahtarında tutulur; wp_get_attachment_image() bu değeri kullanır.
 *
 * @param int    $attachment_id Görsel kimliği.
 * @param string $title         Alternatif metin.
 */
function aktif_spor_demo_set_attachment_alt( $attachment_id, $title ) {
	$alt = trim( (string) $title );

	if ( '' === $alt ) {
		return;
	}

	if ( $alt === (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) {
		return;
	}

	update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $alt ) );
}

/**
 * Demo görselini medya kitaplığına ekler (veya mevcut olanı yeniden kullanır).
 *
 * @param string $filename Dosya adı (uploads klasörü içinde benzersiz olmalı).
 * @param string $title    Görsel başlığı.
 * @param string $bytes    PNG baytları.
 * @return int Görsel kimliği (0 ise başarısız).
 */
function aktif_spor_demo_ensure_attachment( $filename, $title, $bytes, $author_id = 1 ) {
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_aktif_spor_demo_file', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- tek seferlik demo işlemi.
			'meta_value'     => $filename, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- tek seferlik demo işlemi.
		)
	);

	if ( $existing ) {
		$attachment_id = (int) $existing[0];
		$path          = get_attached_file( $attachment_id );

		if ( $path && file_exists( $path ) ) {
			aktif_spor_demo_set_attachment_alt( $attachment_id, $title );

			return $attachment_id;
		}

		wp_delete_attachment( $attachment_id, true );
	}

	$upload = wp_upload_bits( $filename, null, $bytes );

	if ( ! empty( $upload['error'] ) ) {
		aktif_spor_demo_log( '  [HATA] Görsel yüklenemedi: ' . $upload['error'] );

		return 0;
	}

	$filetype = wp_check_filetype( $upload['file'] );

	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => $filetype['type'],
			'post_title'     => $title,
			'post_content'   => 'Demo içerik için üretilmiş örnek görsel.',
			'post_status'    => 'inherit',
			'post_author'    => (int) $author_id,
		),
		$upload['file']
	);

	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		aktif_spor_demo_log( '  [HATA] Görsel eki oluşturulamadı: ' . $filename );

		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$metadata = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );

	if ( ! is_array( $metadata ) ) {
		$metadata = array();
	}

	wp_update_attachment_metadata( $attachment_id, $metadata );
	update_post_meta( $attachment_id, '_aktif_spor_demo_file', $filename );
	aktif_spor_demo_set_attachment_alt( $attachment_id, $title );

	return (int) $attachment_id;
}

/**
 * Tema varlıklarından gerçekçi stok fotoğraf baytlarını okur.
 *
 * @param string $file Dosya adı (assets/img altında).
 * @return string Baytlar veya boş dize.
 */
function aktif_spor_demo_photo_bytes( $file ) {
	$path = trailingslashit( get_theme_file_path() ) . 'assets/img/' . ltrim( (string) $file, '/' );
	if ( ! file_exists( $path ) ) {
		$path = dirname( __DIR__, 3 ) . '/themes/aktif-spor/assets/img/' . ltrim( (string) $file, '/' );
	}

	return file_exists( $path ) ? (string) file_get_contents( $path ) : '';
}

/**
 * Antrenör veya salon görsellerini hazırlar (gerçekçi stok fotoğraflar).
 *
 * @param array $item           İçerik tanımı.
 * @param array $meta           Yazılacak meta alanları (referansla).
 * @param bool  $is_trainer     Antrenör görseli mi.
 * @param int   $author_id      Görselin yazar kimliği.
 */
function aktif_spor_demo_prepare_images( array $item, array &$meta, $is_trainer, $author_id = 1 ) {
	$trainer_photos = array(
		'ayse-yilmaz'  => 'photo-trainer-ayse.jpg',
		'mehmet-demir' => 'photo-trainer-mehmet.jpg',
		'zeynep-kaya'  => 'photo-trainer-zeynep.jpg',
		'emre-sahin'   => 'photo-trainer-emre.jpg',
	);

	$hall_photos = array(
		'basketbol-salonu-1' => array( 'photo-basketball.jpg', 'photo-gym-wide.jpg' ),
		'basketbol-salonu-2' => array( 'photo-gym-wide.jpg', 'photo-hall.jpg' ),
		'voleybol-salonu'    => array( 'photo-volleyball-hall.jpg', 'photo-volleyball.jpg' ),
		'hakem-hizmeti'      => array( 'photo-hakem.jpg', 'photo-basketball.jpg' ),
	);

	if ( $is_trainer && isset( $item['image'] ) ) {
		$photo = isset( $trainer_photos[ $item['slug'] ] ) ? $trainer_photos[ $item['slug'] ] : 'photo-trainer-ayse.jpg';
		$bytes = aktif_spor_demo_photo_bytes( $photo );
		if ( '' === $bytes ) {
			$bytes = aktif_spor_demo_trainer_image( isset( $item['initials'] ) ? $item['initials'] : 'AK', $item['image'] );
			$photo = $item['slug'] . '.png';
		}

		$attachment_id = aktif_spor_demo_ensure_attachment(
			'aktif-spor-demo-' . $item['slug'] . '-' . basename( $photo ),
			$item['title'] . ' - Antrenör fotoğrafı',
			$bytes,
			$author_id
		);

		if ( $attachment_id ) {
			$meta['photo'] = $attachment_id;
		}

		return;
	}

	if ( ! empty( $item['images'] ) && is_array( $item['images'] ) ) {
		$ids    = array();
		$photos = isset( $hall_photos[ $item['slug'] ] ) ? $hall_photos[ $item['slug'] ] : array( 'photo-hall.jpg' );

		foreach ( $item['images'] as $index => $image ) {
			$photo = isset( $photos[ $index ] ) ? $photos[ $index ] : $photos[0];
			$bytes = aktif_spor_demo_photo_bytes( $photo );
			if ( '' === $bytes ) {
				$bytes = aktif_spor_demo_hall_image( $image['label'], isset( $image['variant'] ) ? (int) $image['variant'] : 1 );
				$photo = $item['slug'] . '-' . ( $index + 1 ) . '.png';
			}

			$attachment_id = aktif_spor_demo_ensure_attachment(
				'aktif-spor-demo-' . $item['slug'] . '-' . ( $index + 1 ) . '-' . basename( $photo ),
				$item['title'] . ' - ' . ( $index + 1 ) . '. Fotoğraf',
				$bytes,
				$author_id
			);

			if ( $attachment_id ) {
				$ids[] = $attachment_id;
			}
		}

		if ( $ids ) {
			$meta['photos'] = $ids;
		}
	}
}

/**
 * Demo içeriğine ait kayıtları siler.
 */
function aktif_spor_demo_reset() {
	$post_ids = get_posts(
		array(
			'post_type'      => array( 'trainer', 'hall', 'package', 'page' ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => AKTIF_SPOR_DEMO_SEED_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- tek seferlik demo işlemi.
		)
	);

	foreach ( $post_ids as $post_id ) {
		wp_delete_post( $post_id, true );
	}

	$attachment_ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_aktif_spor_demo_file', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- tek seferlik demo işlemi.
		)
	);

	foreach ( $attachment_ids as $attachment_id ) {
		wp_delete_attachment( $attachment_id, true );
	}

	aktif_spor_demo_log( 'Mevcut demo içerik silindi (' . count( $post_ids ) . ' kayıt, ' . count( $attachment_ids ) . ' görsel).' );
}

/**
 * WordPress'in varsayılan örnek içeriklerini çöp kutusuna taşır.
 *
 * Böylece sitede İngilizce "Hello world!" ve "Sample Page" metinleri kalmaz.
 */
function aktif_spor_demo_trash_default_content() {
	$defaults = array(
		array(
			'post_type' => 'post',
			'slug'      => 'hello-world',
			'title'     => 'Hello world!',
		),
		array(
			'post_type' => 'page',
			'slug'      => 'sample-page',
			'title'     => 'Sample Page',
		),
	);

	foreach ( $defaults as $default ) {
		$post = aktif_spor_demo_find( $default['post_type'], $default['slug'] );

		if ( ! $post || 'trash' === $post->post_status ) {
			continue;
		}

		if ( $post->post_title !== $default['title'] ) {
			continue; // Kullanıcı tarafından değiştirilmişse dokunma.
		}

		wp_trash_post( $post->ID );

		aktif_spor_demo_log( 'Varsayılan örnek içerik çöpe taşındı: ' . $default['title'] );
	}
}

/**
 * Demo içeriğini kurar.
 *
 * İşlem idempotenttir: kayıtlar slug üzerinden bulunur, varsa güncellenir,
 * yoksa oluşturulur. Aynı fonksiyon art arda çağrılabilir; yinelenen kayıt
 * oluşmaz.
 *
 * Fonksiyon kendi başına da yeterlidir: WordPress çalışma zamanı henüz
 * yüklenmemişse `aktif_spor_demo_bootstrap()` ile yüklenir. WordPress ya da
 * eklenti hazır değilse içerik kurulmaz; hata standart hata akışına yazılır
 * ve boş sayım dizisi döner.
 *
 * @param bool $reset Önce mevcut demo içeriği silinsin mi.
 * @return array<string,int> İçerik türü => yayımlanmış demo kayıt sayısı.
 *                          Hazırlık başarısızsa boş dizi.
 */
function aktif_spor_demo_seed_all( $reset = false ) {
	if ( ! aktif_spor_demo_bootstrap() ) {
		aktif_spor_demo_error( "Demo içeriği kurulamadı: WordPress çalışma zamanı hazır değil.\n" );

		return array();
	}

	require_once __DIR__ . '/lib/placeholder-image.php';

	$aktif_spor_demo_authors = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);

	$aktif_spor_demo_author = ! empty( $aktif_spor_demo_authors ) ? (int) $aktif_spor_demo_authors[0] : 1;

	if ( $reset ) {
		aktif_spor_demo_reset();
	}

	$aktif_spor_demo_data = aktif_spor_demo_content();

	$aktif_spor_demo_type_labels = array(
		'trainer' => 'Antrenör',
		'hall'    => 'Salon',
		'package' => 'Paket',
		'page'    => 'Sayfa',
	);

	foreach ( $aktif_spor_demo_data as $aktif_spor_demo_type => $aktif_spor_demo_items ) {
		$aktif_spor_demo_type_label = isset( $aktif_spor_demo_type_labels[ $aktif_spor_demo_type ] )
			? $aktif_spor_demo_type_labels[ $aktif_spor_demo_type ]
			: $aktif_spor_demo_type;

		foreach ( $aktif_spor_demo_items as $aktif_spor_demo_item ) {
			$aktif_spor_demo_meta = isset( $aktif_spor_demo_item['meta'] ) ? $aktif_spor_demo_item['meta'] : array();

			if ( 'trainer' === $aktif_spor_demo_type ) {
				aktif_spor_demo_prepare_images( $aktif_spor_demo_item, $aktif_spor_demo_meta, true, $aktif_spor_demo_author );
			} elseif ( 'hall' === $aktif_spor_demo_type ) {
				aktif_spor_demo_prepare_images( $aktif_spor_demo_item, $aktif_spor_demo_meta, false, $aktif_spor_demo_author );

				if ( isset( $aktif_spor_demo_item['type'] ) ) {
					$aktif_spor_demo_meta['type'] = $aktif_spor_demo_item['type'];
				}

				if ( isset( $aktif_spor_demo_item['capacity'] ) ) {
					$aktif_spor_demo_meta['capacity'] = $aktif_spor_demo_item['capacity'];
				}
			} elseif ( 'package' === $aktif_spor_demo_type ) {
				foreach ( array( 'price', 'sessions', 'description' ) as $aktif_spor_demo_field ) {
					if ( isset( $aktif_spor_demo_item[ $aktif_spor_demo_field ] ) ) {
						$aktif_spor_demo_meta[ $aktif_spor_demo_field ] = $aktif_spor_demo_item[ $aktif_spor_demo_field ];
					}
				}
			}

			$aktif_spor_demo_post_id = aktif_spor_demo_upsert( $aktif_spor_demo_type, $aktif_spor_demo_item, $aktif_spor_demo_author );

			if ( ! $aktif_spor_demo_post_id ) {
				continue;
			}

			aktif_spor_demo_set_meta( $aktif_spor_demo_post_id, $aktif_spor_demo_type, $aktif_spor_demo_meta );

			aktif_spor_demo_log(
				sprintf(
					'[+] %s: %s (ID %d)',
					$aktif_spor_demo_type_label,
					$aktif_spor_demo_item['title'],
					$aktif_spor_demo_post_id
				)
			);
		}
	}

	aktif_spor_demo_trash_default_content();

	$aktif_spor_demo_counts = array();

	foreach ( array_keys( $aktif_spor_demo_data ) as $aktif_spor_demo_type ) {
		$aktif_spor_demo_counts[ $aktif_spor_demo_type ] = count(
			get_posts(
				array(
					'post_type'      => $aktif_spor_demo_type,
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => AKTIF_SPOR_DEMO_SEED_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- tek seferlik demo işlemi.
				)
			)
		);
	}

	aktif_spor_demo_log( '' );
	aktif_spor_demo_log(
		sprintf(
			'Demo içerik tamamlandı: %d antrenör, %d salon, %d paket, %d sayfa.',
			$aktif_spor_demo_counts['trainer'],
			$aktif_spor_demo_counts['hall'],
			$aktif_spor_demo_counts['package'],
			$aktif_spor_demo_counts['page']
		)
	);

	return $aktif_spor_demo_counts;
}

// ---------------------------------------------------------------------------
// Çalıştırma — yalnızca betik doğrudan komut satırından çalıştırılır.
// ---------------------------------------------------------------------------

if ( aktif_spor_demo_is_direct_run() ) {
	if ( 'cli' !== PHP_SAPI ) {
		aktif_spor_demo_error( "Bu betik yalnızca komut satırından çalıştırılabilir.\n" );
		exit( 1 );
	}

	if ( ! aktif_spor_demo_bootstrap() ) {
		exit( 1 );
	}

	$aktif_spor_demo_args  = isset( $argv ) ? (array) $argv : array();
	$aktif_spor_demo_reset = in_array( '--reset', $aktif_spor_demo_args, true );

	aktif_spor_demo_seed_all( $aktif_spor_demo_reset );
}
