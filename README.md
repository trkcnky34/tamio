# Tamio — PHP ile hafif içerik yönetim sistemi

WordPress’in temel özelliklerini (yönetici paneli, veritabanı, ana sayfa ve sayfalar) sade bir PHP kod tabanıyla sunan hafif bir CMS. AdSense uyumlu reklam alanları, teknik SEO ve LLM (yapay zekâ) aramaları için hazır yapı içerir.

Çerçeve ve harici bağımlılık yoktur. PHP 8.1+ ve SQLite (PDO) yeterlidir. Güncel sürüm: **1.2.0** (`VERSION`).

## Özellikler

**Ön yüz**
- Ana sayfa, kategori ve etiket arşivleri, yazı ve sayfa görünümleri, arama, sayfalama
- Duyarlı (responsive) tasarım, tek H1, semantik HTML, erişilebilir odak stilleri
- Öne çıkan görsel, okuma süresi, ilgili yazılar, son yazılar, popüler yazılar ve kategori widget’ları
- Okuma listesi (tarayıcıda saklanır), yazı boyutu seçimi (A- / A / A+)
- Paylaşım düğmeleri (X, Facebook, LinkedIn, WhatsApp, e-posta; harici betik yok)
- Yazılarda yorum ve yanıt akışı
- İletişim formu (honeypot, IP tabanlı hız sınırı, CSRF)
- Çerez bildirimi ve KVKK taslağı; onay verilmeden AdSense betiği yüklenmez
- 6 hazır tema: `dergi`, `gazete`, `gece`, `minimal`, `renkli`, `atlas` (klasör tabanlı şablonlar)
- WordPress tarzı tema sistemi: şablon hiyerarşisi, `functions.php`, `parts/` parçaları, üst tema (child theme) ve tema ekran görüntüsü

**Yönetim paneli** (`/admin`)
- Oturum açma, 5 hatalı denemede 10 dk kilit, oturum zaman aşımı, rol tabanlı erişim (`admin`, `editor`, `author`)
- Şifre sıfırlama bağlantısı (hash’li tek kullanımlık token) ve iki adımlı doğrulama (2FA, yedek kodlar)
- Panel: istatistikler, son yazılar, ziyaret özeti, uyarılar
- Yazılar ve sayfalar: oluştur, düzenle, sil/çöpe taşı, geri yükle, kalıcı sil, toplu işlem, taslak/yayında/zamanlanmış durumu, slug, özet, SEO başlığı ve açıklaması, revizyon geçmişi, otomatik taslak kaydı, taslak önizlemesi
- Editör: Markdown/HTML modu, araç çubuğu, bağlantı ve görsel ekleme, sürükle-bırak yükleme, kelime sayacı, içerik içi reklam yerleşimi
- Yapay zekâ yazım yardımcısı (OpenAI uyumlu veya Gemini)
- Medya kütüphanesi: tekil/toplu yükleme, GD ile yeniden kodlama ve WebP üretimi, alt metin, kaynak alanı, görsel değiştirme, kullanımda olanları silmeme, yazıya ekleme
- Kategoriler ve etiketler
- Yorum moderasyonu (onay, spam, çöp, yanıt)
- İletişim mesajları kutusu (`/admin/mesajlar`)
- Menüler: özel ana menü öğeleri
- Temalar: etkinleştir, kopyala, düzenle, functions.php / şablon / parça düzenle, dosya ekle, ZIP içe/dışa aktar, sürüm geçmişinden geri al, özelleştir (tema başına renk, yazı tipi, yarıçap, özel CSS; varsayılanlar temanın paletinden, canlı önizleme)
- Tema listesinde ekran görüntüsü (`screenshot.png/jpg/webp/svg`) ve üst tema bilgisi
- Reklam alanları: AdSense yayıncı kimliği, alan bazlı açma/kapatma, reklam birimi kimliği, en az yükseklik, özel reklam kodu, yer tutucu modu
- İçerik botu: kaynak yönetimi (RSS/HTML), yazar profilleri, şablon veya AI ile içerik üretimi, otomatik yayın seçeneği, çalışma geçmişi
- SEO ve sağlık: SEO denetimi ve analizi, içerik sağlığı, medya erişilebilirliği (alt metin), bağlantı denetimi, 301 yönlendirmeleri
- Ayarlar: site adı, slogan, açıklama, ana sayfa SEO başlığı, sayfa başına yazı, alt bilgi, sosyal medya, paylaşım görseli, Search Console ve Bing doğrulama kodları, SMTP e-posta ayarları (TLS/SSL, kullanıcı, maskeli şifre, test e-postası ve hata kaydı)
- İçe/dışa aktarım (JSON), WordPress (WXR) aktarımı (önizleme, parça parça işleme, kaldığı yerden devam, kopya/XXE/SSRF korumaları, eski adreslerden 301), denetim günlüğü, API token’ları, webhook’lar (kuyruk, test, yeniden deneme), eklentiler, yedek oluşturma/indirme/geri yükleme
- Güncelleme: panelden zip ile güncelleme, GitHub sürüm bildirimi (kendiliğinden kurulum yok), güncelleme öncesi veritabanı + kod yedeği, bakım modu, bütünlük denetimi ve hatalı güncellemede otomatik geri dönüş
- Eklenti altyapısı: head, içerik öncesi/sonrası, içerik filtresi, yazı kaydetme/yayınlama, yorum, panel menüsü, ayar sayfası ve zamanlanmış görev kancaları; hatalı eklenti otomatik devre dışı kalır ve panelde uyarı verir (bkz. `EKLENTI.md`)
- Bileşenler: kenar çubuğu ve alt alan için panelden eklenip sıralanabilen son/popüler yazılar, kategoriler, metin, sosyal bağlantılar ve reklam bileşenleri; özel bileşen yoksa mevcut görünüm korunur
- Özel içerik: panelden içerik türü ve alan (metin, sayı, tarih, görsel, bağlantı, seçim) tanımlama; `/tur/<tür>` liste sayfası, detay sayfası, arama, site haritası, API ve dışa aktarma desteği
- Yayın akışı: yazarın yayınlama isteği editör onayına düşer, editör onayı ve editör notu, yayın takvimi (`/admin/posts/takvim`), aynı yazıyı açan ikinci kişi için düzenleme uyarısı
- Editör blokları: araç çubuğundan galeri, düğme, bilgi kutusu ve iki sütunlu düzen ekleme; bloklar güvenli sınıf listesiyle temizlenir, eski yazıların içeriği değişmez
- Hesabım: şifre değiştirme, 2FA yönetimi
- Kullanıcı yönetimi: kullanıcı oluşturma ve rol değiştirme, askıya alma (giriş ve yazar sayfası kapalı, oturumlar kapanır), silme ve içerikleri seçilen kullanıcıya devretme, e-posta ile şifre sıfırlama bağlantısı, tüm oturumları kapatma, son yönetici koruması
- Profiller: görünen ad, fotoğraf (adres), kısa bilgi ve sosyal bağlantılar; her kullanıcı için herkese açık yazar sayfası (`/yazar/<kullanici>`) ve yazılarda yazar bağlantısı
- Bülten: `/bulten` kayıt formu ve panelden eklenebilen “Bülten kaydı” bileşeni; zorunlu KVKK onayı ve kayıt zamanı, e-posta ile çift onay, tek tıkla ayrılma, parça parça kampanya gönderimi ve hata kaydı, abone listesi ve CSV dışa aktarma (`/admin/bulten`)
- Eklentiler: `anket` (anket kısa kodu `[anket=ID]`, IP+tarayıcı başına tek oy, yatay çubuk sonuç grafiği, `/admin/anket`) ve `test` (`[test=ID]`, puanlama, soru bazlı sonuç grafiği, tek çözüm sınırı, `/admin/test`); kancalar: `routes`, `plugin_activated`, `plugin_deactivated`, `page_cache`
- Kenar çubuğu: grup başlıklarını aç/kapat ve simge moduna daraltma (tercih tarayıcıda saklanır)

**Reklam alanları (AdSense uyumlu)**
- `header`, `home_infeed`, `article_inline`, `sidebar`, `footer` yerleşimleri
- Her reklam “Reklam” etiketiyle gösterilir; kutu için en az yükseklik ayrılır (düzen kaymasını önler)
- Yazı içi reklam ikinci paragraftan sonra eklenir
- AdSense betiği yalnızca yayıncı kimliği ve etkin bir reklam birimi varsa yüklenir; ayrıca ziyaretçi çerez onayı gerekir
- `/ads.txt` yayıncı kimliğinden otomatik üretilir, ek satır eklenebilir

**SEO**
- Sayfa başına benzersiz başlık, meta açıklama, canonical, `prev`/`next`, Open Graph ve Twitter kartları
- JSON-LD: `Organization`, `WebSite` + `SearchAction`, `BlogPosting`, `WebPage`, `CollectionPage`, `BreadcrumbList`
- `/sitemap.xml`, `/feed.xml` (RSS 2.0), `/robots.txt`
- Arama ve 404 sayfaları `noindex`
- Statik dosyalarda sürüm damgası (`?v=`), harici betik yok, sayfada tek H1
- IndexNow anahtar dosyası ve 301 yönlendirme yönetimi

**LLM (yapay zekâ) aramaları**
- `/llms.txt`: site özeti, sayfalar, kategoriler, yazılar ve kaynaklar
- `/llms-full.txt`: tüm yayındaki içerik Markdown olarak
- Her yazı ve sayfanın Markdown sürümü: `/{slug}.md` (sayfada `rel="alternate"` bağlantısıyla)
- `robots.txt`: GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, PerplexityBot, Google-Extended, Applebot-Extended, CCBot, Bingbot, Amazonbot, meta-externalagent için açık izin
- Temiz semantik HTML, tarih etiketleri (`<time datetime>`), yapılandırılmış veri

**Güvenlik**
- PDO hazırlanmış sorgular (SQL enjeksiyonu koruması)
- `password_hash` / `password_verify`; oturum çerezleri HttpOnly, SameSite=Lax, HTTPS’te Secure
- Tüm yönetim formlarında CSRF belirteci (`verify_csrf()`)
- Çıktı kaçışı (`e()` / `json_encode` bayrakları), DOM tabanlı HTML beyaz listesi (`Security::sanitizeHtml()`)
- Görsel yüklemede boyut, gerçek MIME (`finfo`) ve çözünürlük denetimi; GD ile yeniden kodlama; rastgele dosya adı
- Gömme (iframe) alan adı ve `allow` izin listesi; CSP `frame-src` aynı listeyi kullanır
- Harici adreslerde SSRF koruması (`Security::isSafeExternalUrl()`) ve yanıt boyutu sınırı
- İletişim formunda IP tabanlı hız sınırı
- ZIP tema içe aktarmada dosya sayısı, açılmış boyut ve uzantı sınırları
- CSP (nonce’lu JSON-LD, onaylı AdSense alan adları), nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy
- `public/uploads/` ve `public/themes/` klasörlerinde PHP çalıştırmayı engelleyen `.htaccess`

## Gereksinimler

- PHP 8.1 veya üzeri (geliştirmede PHP 8.5 ile denendi)
- Eklentiler: `pdo_sqlite`, `sqlite3`, `mbstring`, `dom`, `openssl`, `fileinfo`, `gd` (görsel yükleme için)
- Apache (`mod_rewrite`) veya PHP yerleşik sunucusu

## Kurulum

Kurulum artık tarayıcıdan yapılır: proje dosyalarını hostinge yükleyip siteyi açın; kurulmamış sitede tüm adresler `install.php` sihirbazına yönlenir. Adımlar ve ekran ekran anlatım için [KURULUM.md](KURULUM.md) dosyasına bakın.

```bash
# Geliştirme için yerel sunucu
php -S 127.0.0.1:8000 -t public public/router.php
```

- Site: http://127.0.0.1:8000
- Yönetim: http://127.0.0.1:8000/admin
- Sihirbaz: http://127.0.0.1:8000/install.php (kurulum kodu `storage/install-key.txt` içinde)

### Terminalden kurulum

```bash
ADMIN_PASSWORD='GucluSifre!2026' php database/seed.php
```

`seed.php` web sihirbazıyla aynı `Installer` sınıfını kullanır. Yönetici şifresi en az 10 karakter olmalı; büyük harf, küçük harf ve rakam içermelidir. Şifre ekrana veya günlüğe yazılmaz. Ayarlar `storage/config.php` dosyasına yazılır; öncelik sırası ortam değişkeni > `storage/config.php` > varsayılan. Veritabanı `storage/database.sqlite` dosyasında oluşur; şema `database/schema.sql` dosyasından kurulur.

### macOS kurulumu

macOS’ta PHP hazır gelmez. Homebrew ile kurun:

```bash
brew install php
php -m | grep -Ei 'pdo_sqlite|mbstring|dom|openssl|fileinfo|gd'
```

`gd` yoksa görsel yükleme çalışmaz; görsel URL alanını kullanabilirsiniz.

Dosyaları iki yolla alabilirsiniz:

- **Zip:** `unzip tamio-surum.zip && cd tamio`
- **Git:** `git clone https://github.com/trkcnky34/tamio.git && cd tamio`

Git klonunda sıfırdan kurulum için `php database/seed.php` çalıştırın. Yazma izinlerini verin:

```bash
chmod -R u+w storage public/uploads
```

### Apache / paylaşımlı hosting

Belge kökünü (document root) `public/` klasörüne yönlendirin. `public/.htaccess` temiz adresleri `index.php` dosyasına yönlendirir. Belge kökü değiştirilemiyorsa kök `.htaccess` istekleri `public/` klasörüne yönlendirir ve `storage`, `src`, `database`, `config` klasörlerini web’den kapatır. Nginx için `nginx.conf.example` dosyasındaki ayarı kullanın. `storage/` ve `public/uploads/` klasörlerine yazma izni verin.

### Ortam değişkenleri

`.env.example` dosyasına bakın. Başlıcaları:

| Değişken | Açıklama |
| --- | --- |
| `APP_URL` | Sitenin tam adresi (canlıda `https://alanadiniz.com`) |
| `APP_ENV` | `production` veya `local` |
| `APP_DEBUG` | Canlıda `0` |
| `DB_PATH` | SQLite dosya yolu |
| `ADMIN_USERNAME`, `ADMIN_PASSWORD`, `ADMIN_EMAIL` | Terminalden kurulum yönetici bilgileri (`ADMIN_PASSWORD` zorunlu ve güçlü olmalı) |
| `CRON_KEY` | Web cron adresindeki gizli anahtar (yoksa `storage/config.php` içindeki `cron_key` kullanılır) |
| `AI_API_KEY`, `AI_PROVIDER`, `AI_MODEL`, `AI_BASE_URL` | İçerik botu ve AI yazım yardımcısı (boşsa şablon modu) |
| `TRUST_PROXY` | Ters vekil (Cloudflare/Nginx) arkasında `1` |

### Yapay zekâ ve bot ayarları

İçerik botu ve AI yazım yardımcısı için API anahtarı ortam değişkeniyle verilir: `AI_API_KEY`, `AI_PROVIDER` (`openai` veya `gemini`), `AI_MODEL` ve `AI_BASE_URL` (isteğe bağlı). Anahtar girilmemişse bot şablon modunda çalışır. Bot kaynakları, yazarlar ve çalışma geçmişi `/admin/bot` altındadır. Zamanlanmış çalıştırma için sunucu cron’una `php bin/cron.php` komutunu ekleyebilirsiniz. Terminal yoksa `/cron/{cron_key}` adresi aynı görevi gizli anahtarla çalıştırır; adres kurulum bitti ekranında ve `storage/config.php` içinde görünür.

## cPanel hosting kurulumu (adım adım)

> Tarayıcıdan kurulum için güncel adımlar [KURULUM.md](KURULUM.md) dosyasındadır. Aşağıdaki notlar manuel kurulum ve ortam değişkenleri içindir.

1. **PHP sürümü ve eklentiler**
   - cPanel’de **MultiPHP Manager** (veya “Select PHP Version”) ile alan adı için **PHP 8.1 veya üzeri** seçin.
   - Gerekli eklentileri etkinleştirin: `pdo_sqlite`, `sqlite3`, `mbstring`, `dom`, `openssl`, `fileinfo`, `gd`.
   - Değişiklikleri kaydedip “Apply” deyin.

2. **Dosyaları yükleme**
   - Proje dosyalarını FTP veya cPanel **File Manager** ile sunucuya yükleyin, örn. `public_html/tamio/` klasörüne.
   - `storage/` ve `public/uploads/` klasörlerinin yüklendiğinden emin olun.

3. **Belge kökünü (document root) `public/` yapma**
   - cPanel’de alan adının **Document Root** ayarını `public_html/tamio/public` (veya yüklediğiniz yola göre `.../public`) olarak değiştirin.
   - Böylece `src/`, `config/`, `storage/` web’den erişilemez; yalnızca `public/` sunulur.
   - Document root değiştiremiyorsanız, hosting sağlayıcınızdan document root değişikliği isteyin.

4. **Yazma izinleri**
   - `storage/` ve `public/uploads/` klasörlerine yazma izni verin (genellikle `755` veya `775`).
   - Dosyalar `644` izniyle kalabilir.
   - İlk çalıştırmada `storage/database.sqlite` otomatik oluşturulur; `storage/php-error.log` da buraya yazılır.

5. **İlk kurulum (veritabanı ve demo içerik)**
   - cPanel **Terminal** varsa proje kökünde çalıştırın:
     ```bash
     php database/seed.php
     ```
   - Terminal yoksa aynı komutu tek seferlik **Cron Job** olarak ekleyip çalıştırın, sonra cron’u silin.
   - Kurulum çıktısında yazılı geçici şifreyi not edin (`ADMIN_PASSWORD` ayarlıysa o şifre kullanılır). Kurulumdan sonra yönetici şifresini **Hesabım** sayfasından değiştirin.

6. **APP_URL, HTTPS ve ortam değişkenleri**
   - cPanel’de **Environment Variables** (veya `.htaccess` içinde `SetEnv`) ile şu değişkenleri tanımlayın:
     ```text
     APP_URL=https://alanadiniz.com
     APP_ENV=production
     APP_DEBUG=0
     ```
   - Site için SSL sertifikası (Let’s Encrypt) kurun ve alan adını `https://` ile açın.
   - HTTP’den HTTPS’ye yönlendirme için `public/.htaccess` dosyasına (uygun yere) şu satırları ekleyebilirsiniz:
     ```apache
     RewriteCond %{HTTPS} off
     RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
     ```
   - `APP_URL` değerini canlı adrese ayarlamazsanız canonical, sitemap ve llms.txt adresleri yanlış üretilir.

7. **Kontrol**
   - `/admin` adresinden `admin` ve kurulumda belirlediğiniz veya ekrana yazılan geçici şifreyle giriş yapın.
   - `/sitemap.xml`, `/robots.txt`, `/llms.txt` adreslerini kontrol edin.
   - Görsel yükleme ve yazı oluşturma akışını test edin.

## Otomatik testler

```bash
find src views public database tests bin config plugins -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/run.php
php tests/bot.php
```

- `tests/run.php`: geçici bir veritabanı ve PHP yerleşik sunucusu kullanır; giriş, 2FA, yazı oluşturma/silme, CSRF reddi, medya, yorum, içe/dışa aktarım, reklam ayarları, güvenlik ve erişim denetimlerini kontrol eder.
- `tests/bot.php`: güvenlik yardımcıları (iframe, HTML temizleme, SSRF, CSP), bot ve AI davranışı, sayfa önbelleği gibi birim testlerini çalıştırır.

Testler gerçek veritabanına dokunmaz; test verisi ayrı veritabanında ve geçici klasörlerde tutulur.

## Güncelleme

Yönetim → **Güncelleme** sayfası GitHub sürümlerini yalnızca denetler ve yeni sürüm varsa bildirir; kendiliğinden indirme veya kurulum yapmaz. Güncelleme paketini GitHub Releases sayfasından indirip aynı sayfadan zip olarak yükleyin. Güncelleme öncesi veritabanı yedeği (`tamio-pre-update-*.sqlite`) ve kod yedeği (`tamio-code-pre-update-*.zip`) `storage/backups` klasörüne alınır. İşlem sırasında site bakım modundadır; zip yolu ve bütünlük denetlenir, hata olursa değişiklikler otomatik geri alınır. `storage`, `public/uploads`, `.env`, yapılandırma, mevcut eklenti dosyaları ve kullanıcının eklediği temalar korunur.

## E-posta (SMTP)

Yönetim → Ayarlar → **E-posta (SMTP)** bölümünden sunucu, port (587/465), şifreleme (STARTTLS, SSL/TLS veya yalnız yerel test için şifresiz), kullanıcı ve şifre girilir. Sunucu alanı boşsa e-postalar PHP `mail()` ile gönderilir. Şifre panelde gösterilmez; değiştirmek için yeni şifre yazılır. **Test e-postası gönder** düğmesi kayıtlı ayarları dener. Hatalar `storage/mail-error.log` dosyasına ve Ayarlar sayfasındaki son hata listesine yazılır; şifre günlüğe yazılmaz.

## AdSense kurulumu

1. **Ayarlar** sayfasından site adı, açıklama ve iletişim e-postasını doldurun; Hakkımızda, Gizlilik Politikası ve İletişim sayfalarını güncelleyin (AdSense onayı için önerilir).
2. **Reklam Alanları** sayfasına AdSense yayıncı kimliğinizi girin (`ca-pub-...`).
3. Açmak istediğiniz alanları etkinleştirin ve AdSense’teki reklam birimi kimliklerini (rakam) girin.
4. “Yer tutucu göster” seçeneğini kapatın. (Demo kurulumda açıktır; kutuların yerini görmek için.)
5. `https://alanadiniz.com/ads.txt` adresini AdSense kontrol panelinde doğrulayın.

Reklam alanları: üst alan (menü altı), ana sayfa akışı (2. karttan sonra), yazı içi (2. paragraftan sonra), kenar çubuğu, alt alan. Yerleşim adları `src/Models/AdSlot.php` dosyasındadır. AdSense betiği yalnızca ziyaretçi çerez onayı verdikten sonra yüklenir.

## KVKK ve çerez onayı

- `/kvkk` sayfası taslak metin içerir. Şirket adı, adres, e-posta ve telefon alanlarını **kendiniz doldurmanız gerekir**; metni hukuki danışmanınıza kontrol ettirin.
- Çerez bildirimi yalnızca zorunlu çerezleri anlatır. Onay `cookie_consent` çereziyle (1 yıl) saklanır; reklam veya analiz kodu bu onay olmadan yüklenmez.
- `/iletisim` formundan gelen mesajlar **Yönetim → Mesajlar** ekranında görünür.

## SEO ve LLM kontrolü

Yayından sonra şu adresleri kontrol edin:

- `/robots.txt`, `/sitemap.xml`, `/feed.xml`
- `/llms.txt`, `/llms-full.txt`, örnek: `/php-ile-hafif-cms-nasil-kurulur.md`
- Yazı sayfası kaynak kodunda JSON-LD (`BlogPosting`, `BreadcrumbList`), canonical, Open Graph etiketleri
- Google Search Console’a `/sitemap.xml` adresini ekleyin

## Temalar

Temalar `public/themes/<slug>/` klasörleridir. WordPress düzeni örnek alınır:

```text
public/themes/atlas/
  style.css          zorunlu: WordPress tarzı başlık (Theme Name, Description, Version, Author, Tags, Template) + stiller
  theme.json         tema bilgileri; "template": "ust-tema" alanı üst tema belirtir
  functions.php      tema işlevleri; ön yüzde otomatik yüklenir (önce üst temanınki)
  layout.php         sayfa iskeleti (header/footer); üst temada yoksa oradan gelir
  templates/         front-page.php, home.php, index.php, single.php, single-{slug}.php,
                     page.php, page-{slug}.php, category.php, category-{slug}.php,
                     tag.php, tag-{slug}.php, archive.php, search.php, 404.php,
                     contact.php, kvkk.php
  parts/             theme_part('kart') / get_template_part('parts/kart') ile çağrılan parçalar
  screenshot.svg     yönetim panelindeki tema önizlemesi (png, jpg, jpeg, webp de olur)
```

Şablon hiyerarşisi her görünüm için sırayla denenir; bulunan ilk dosya kullanılır, hiçbiri yoksa çekirdek görünüm (`views/site/`) devreye girer. Alt tema (child theme) kendi dosyalarıyla üst temayı geçersiz kılar; eksik dosyalar üst temadan alınır. Eski tip tek dosya CSS temaları (`public/themes/<slug>.css`) çalışmaya devam eder.

## WordPress (WXR) aktarımı

Yönetim → **İçe Aktar / Dışa Aktar** sayfasından WordPress dışa aktarma dosyası (`.xml` / `.wxr`, en fazla 10 MB) yüklenir. Önce yazı, sayfa, kategori, etiket, yazar, yorum ve görsel sayıları ile örnek başlıklar gösterilir; veritabanına yazılmaz. Onaydan sonra iş parça parça işlenir, yarıda kalan aktarım aynı sayfadaki bağlantıdan kaldığı yerden sürdürülebilir veya iptal edilebilir. Aynı dosya yeniden yüklenince kaynak adresi eşleşen yazı/sayfa ve görseller atlanır. HTML temizlenir, uzak görseller HttpClient güvenlik denetiminden geçirilip medyaya kaydedilir, eski adreslerden yeni slug’a 301 yönlendirme eklenir. `DOCTYPE` ve `ENTITY` tanımları reddedilir.

## Eklentiler

`plugins/` altındaki her klasör bir eklentidir (`plugin.json` + `plugin.php`). Yönetim panelindeki **Eklentiler** sayfasından etkinleştirilip devre dışı bırakılır. `plugins/hello/` sayfa altına kısa bir not ekleyen örnek eklentidir; canlıda kullanmak istemezseniz devre dışı bırakabilir veya klasörü kaldırabilirsiniz.

## Dizin yapısı

```text
bin/              komut satırı betikleri (cron vb.)
config/           yapılandırma
database/         şema ve kurulum betiği (seed.php)
plugins/          eklentiler (örnek: hello)
public/           web kökü (index.php, router.php, assets/, themes/, uploads/)
src/Core/         yönlendirici, veritabanı, oturum, CSRF, SEO, güvenlik, tema, önbellek
src/Controllers/  ön yüz ve yönetim denetleyicileri
src/Models/       Post, Category, User, Media, AdSlot, Menu, PageView, vb.
src/Services/     içerik botu, AI istemcisi, makale çıkarıcı, yayın servisi
views/            şablonlar (site/ ve admin/)
tests/            otomatik testler (run.php, bot.php)
storage/          SQLite veritabanı, yedekler, önbellek ve hata günlüğü (git dışı)
```

## Notlar

- SQLite seçildi çünkü ek veritabanı sunucusu gerektirmez. Tüm sorgular PDO üzerinden hazırlanmış ifadelerle çalışır.
- Özel reklam kodu alanı yönetici tarafından girilen HTML’i olduğu gibi ekler; yalnızca güvendiğiniz kodu yapıştırın.
- Görsel yükleme için GD eklentisi gerekir; yoksa görsel URL alanını kullanın.
- Canlıya çıkmadan önce: `APP_DEBUG=0`, `APP_URL` ayarı, güçlü yönetici şifresi, 2FA, HTTPS ve `storage/` klasörünün web’den kapalı olması.
- Bülten (e-posta aboneliği) ve çoklu dil desteği henüz yoktur.

## Dağıtım paketi

```bash
php bin/build-release.php
```

Temiz paket `dist/tamio-<surum>.zip` olarak oluşur. Veritabanı, yedekler, günlükler, yüklenen görseller, testler ve geliştirme klasörleri pakete girmez. Sürüm `VERSION` dosyasındadır.
