# Tamio — PHP ile hafif içerik yönetim sistemi

WordPress’in temel özelliklerini (yönetici paneli, veritabanı, ana sayfa ve sayfalar) sade bir PHP kod tabanıyla sunan hafif bir CMS. AdSense uyumlu reklam alanları, teknik SEO ve LLM (yapay zekâ) aramaları için hazır yapı içerir.

Çerçeve ve harici bağımlılık yoktur. PHP 8.1+ ve SQLite (PDO) yeterlidir.

## Özellikler

**Ön yüz**
- Ana sayfa, kategori arşivleri, yazı ve sayfa görünümleri, arama, sayfalama
- Duyarlı (responsive) tasarım, tek H1, semantik HTML, erişilebilir odak stilleri
- Öne çıkan görsel, okuma süresi, ilgili yazılar, son yazılar ve kategori widget’ları

**Yönetim paneli** (`/admin`)
- Oturum açma, deneme sınırı (5 hatalı denemede 10 dk kilit)
- Panel: istatistikler ve son yazılar
- Yazılar ve sayfalar: oluştur, düzenle, sil; taslak/yayında durumu; slug; özet; SEO başlığı ve açıklaması; öne çıkan görsel yükleme (GD ile yeniden kodlama) veya URL
- Kategoriler: ekle, düzenle, sil
- Reklam alanları: AdSense yayıncı kimliği, alan bazlı açma/kapatma, reklam birimi kimliği, en az yükseklik, özel reklam kodu, geliştirme için yer tutucu modu
- Ayarlar: site adı, slogan, açıklama, ana sayfa SEO başlığı, sayfa başına yazı, alt bilgi, sosyal medya, paylaşım görseli, Search Console ve Bing doğrulama kodları
- Hesabım: şifre değiştirme

**Reklam alanları (AdSense uyumlu)**
- `header`, `home_infeed`, `article_inline`, `sidebar`, `footer` yerleşimleri
- Her reklam “Reklam” etiketiyle gösterilir; kutu için en az yükseklik ayrılır (düzen kaymasını önler)
- Yazı içi reklam ikinci paragraftan sonra eklenir
- AdSense betiği yalnızca yayıncı kimliği ve etkin bir reklam birimi varsa yüklenir
- `/ads.txt` yayıncı kimliğinden otomatik üretilir, ek satır eklenebilir

**SEO**
- Sayfa başına benzersiz başlık, meta açıklama, canonical, `prev`/`next`, Open Graph ve Twitter kartları
- JSON-LD: `Organization`, `WebSite` + `SearchAction`, `BlogPosting`, `WebPage`, `CollectionPage`, `BreadcrumbList`
- `/sitemap.xml`, `/feed.xml` (RSS 2.0), `/robots.txt`
- Arama ve 404 sayfaları `noindex`
- Statik dosyalarda sürüm damgası (`?v=`), harici betik yok, sayfada tek H1

**LLM (yapay zekâ) aramaları**
- `/llms.txt`: site özeti, sayfalar, kategoriler, yazılar ve kaynaklar
- `/llms-full.txt`: tüm yayındaki içerik Markdown olarak
- Her yazı ve sayfanın Markdown sürümü: `/{slug}.md` (sayfada `rel="alternate"` bağlantısıyla)
- `robots.txt`: GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, PerplexityBot, Google-Extended, Applebot-Extended, CCBot, Bingbot, Amazonbot, meta-externalagent için açık izin
- Temiz semantik HTML, tarih etiketleri (`<time datetime>`), yapılandırılmış veri

**Güvenlik**
- PDO hazırlanmış sorgular (SQL enjeksiyonu koruması)
- `password_hash` / `password_verify`; oturum çerezleri HttpOnly, SameSite=Lax, HTTPS’te Secure
- Tüm yönetim formlarında CSRF belirteci
- Çıktı kaçışı (`e()`), yönetici HTML içeriği için DOM tabanlı beyaz liste temizleyici
- Görsel yüklemede boyut, tür (gerçek MIME) ve çözünürlük denetimi; GD ile yeniden kodlama; rastgele dosya adı
- CSP (nonce’lu JSON-LD, AdSense alan adlarına izin), nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy
- `uploads/` klasöründe PHP çalıştırmayı engelleyen `.htaccess`

## Gereksinimler

- PHP 8.1 veya üzeri (geliştirmede PHP 8.4 ile denendi)
- Eklentiler: `pdo_sqlite`, `sqlite3`, `mbstring`, `dom`, `openssl`, `fileinfo`, `gd` (görsel yükleme için)
- Apache (`mod_rewrite`) veya PHP yerleşik sunucusu

## Kurulum

```bash
# 1) Yönetici, ayarlar, reklam alanları ve demo içeriği oluştur
php database/seed.php

# 2) Yerleşik sunucuyla çalıştır
php -S 127.0.0.1:8000 -t public public/router.php
```

- Site: http://127.0.0.1:8000
- Yönetim: http://127.0.0.1:8000/admin
- İlk giriş: `admin` ve kurulumun ekrana yazdığı geçici şifre — **hemen Hesabım sayfasından yeni bir şifre belirleyin.**

`ADMIN_PASSWORD` ortam değişkeni boşsa `seed.php` rastgele bir geçici şifre üretir ve ekrana yazar. Kendi ilk şifrenizi belirlemek için kurulumdan önce `ADMIN_PASSWORD` değişkenini ayarlayın. Veritabanı `storage/database.sqlite` dosyasında oluşur; şema ilk çalıştırmada `database/schema.sql` dosyasından kurulur.

### macOS kurulumu

macOS'ta PHP hazır gelmez. Homebrew ile kurun:

```bash
brew install php
php -m | grep -Ei 'pdo_sqlite|mbstring|dom|openssl|fileinfo|gd'
```

`gd` yoksa görsel yükleme çalışmaz; görsel URL alanını kullanabilirsiniz.

Dosyaları iki yolla alabilirsiniz:

- **Zip:** `unzip tamio-surum-214f71b.zip && cd tamio`
- **Git:** `git clone https://github.com/trkcnky34/tamio.git && cd tamio`

Zip'te mevcut veritabanı (`storage/database.sqlite`) ve `public/uploads/` hazır gelir. Git klonunda bu iki klasörü zip'ten kopyalayın; sıfırdan kurulum için `php database/seed.php` çalıştırın.

Yazma izni verin ve yerel sunucuyu başlatın:

```bash
chmod -R u+w storage public/uploads
php -S 127.0.0.1:8000 -t public public/router.php
```

- Site: http://127.0.0.1:8000
- Yönetim: http://127.0.0.1:8000/admin

### Apache / paylaşımlı hosting

Belge kökünü (document root) `public/` klasörüne yönlendirin. `public/.htaccess` temiz adresleri `index.php` dosyasına yönlendirir. `storage/` ve `src/` klasörleri web’den erişilebilir olmamalıdır. `storage/` ve `public/uploads/` klasörlerine yazma izni verin.

### Ortam değişkenleri

`.env.example` dosyasına bakın. Başlıcaları:

| Değişken | Açıklama |
| --- | --- |
| `APP_URL` | Sitenin tam adresi (canlıda `https://alanadiniz.com`) |
| `APP_ENV` | `production` veya `local` |
| `APP_DEBUG` | Canlıda `0` |
| `DB_PATH` | SQLite dosya yolu |
| `ADMIN_USERNAME`, `ADMIN_PASSWORD`, `ADMIN_EMAIL` | İlk kurulum yönetici bilgileri (`ADMIN_PASSWORD` boşsa rastgele geçici şifre üretilir) |

## cPanel hosting kurulumu (adım adım)

1. **PHP sürümü ve eklentiler**
   - cPanel’de **MultiPHP Manager** (veya “Select PHP Version”) ile alan adı için **PHP 8.1 veya üzeri** seçin.
   - Gerekli eklentileri etkinleştirin: `pdo_sqlite`, `sqlite3`, `mbstring`, `dom`, `openssl`, `fileinfo`, `gd`.
   - Değişiklikleri kaydedip “Apply” deyin.

2. **Dosyaları yükleme**
   - Proje dosyalarını (`.claude/` hariç tümü) FTP veya cPanel **File Manager** ile sunucuya yükleyin, örn. `public_html/tamio/` klasörüne.
   - `storage/` ve `public/uploads/` klasörlerinin yüklendiğinden emin olun.

3. **Belge kökünü (document root) `public/` yapma**
   - cPanel’de alan adının **Document Root** ayarını `public_html/tamio/public` (veya yüklediğiniz yola göre `.../public`) olarak değiştirin.
   - Böylece `src/`, `config/`, `storage/` web’den erişilemez; yalnızca `public/` sunulur.
   - Document root değiştiremiyorsanız, projeyi alan adının kök klasörüne koyup `public/` içindekileri köke taşımayın; hosting sağlayıcınızdan document root değişikliği isteyin.

4. **Yazma izinleri**
   - `storage/` klasörüne ve `public/uploads/` klasörüne yazma izni verin (genellikle `755` veya `775`).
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

Temel akışları doğrulamak için:

```bash
php tests/run.php
```

Test; geçici bir veritabanı ve PHP yerleşik sunucusu kullanır; giriş, yazı oluşturma/silme, CSRF reddi, sitemap, robots.txt, llms.txt ve Markdown çıktısını kontrol eder.

## AdSense kurulumu

1. **Ayarlar** sayfasından site adı, açıklama ve iletişim e-postasını doldurun; Hakkımızda, Gizlilik Politikası ve İletişim sayfalarını güncelleyin (AdSense onayı için önerilir).
2. **Reklam Alanları** sayfasına AdSense yayıncı kimliğinizi girin (`ca-pub-...`).
3. Açmak istediğiniz alanları etkinleştirin ve AdSense’teki reklam birimi kimliklerini (rakam) girin.
4. “Yer tutucu göster” seçeneğini kapatın. (Demo kurulumda açıktır; kutuların yerini görmek için.)
5. `https://alanadiniz.com/ads.txt` adresini AdSense kontrol panelinde doğrulayın.

Reklam alanları: üst alan (menü altı), ana sayfa akışı (2. karttan sonra), yazı içi (2. paragraftan sonra), kenar çubuğu, alt alan. Yerleşim adları `src/Models/AdSlot.php` dosyasındadır.

## SEO ve LLM kontrolü

Yayından sonra şu adresleri kontrol edin:

- `/robots.txt`, `/sitemap.xml`, `/feed.xml`
- `/llms.txt`, `/llms-full.txt`, örnek: `/php-ile-hafif-cms-nasil-kurulur.md`
- Yazı sayfası kaynak kodunda JSON-LD (`BlogPosting`, `BreadcrumbList`), canonical, Open Graph etiketleri
- Google Search Console’a `/sitemap.xml` adresini ekleyin

## Dizin yapısı

```text
config/           yapılandırma
database/         şema ve kurulum betiği (seed.php)
public/           web kökü (index.php, router.php, assets/, uploads/)
src/Core/         yönlendirici, veritabanı, oturum, CSRF, SEO, güvenlik, Markdown dönüştürücü
src/Controllers/  ön yüz ve yönetim denetleyicileri
src/Models/       Post, Category, User, AdSlot
views/            şablonlar (site/ ve admin/)
storage/          SQLite veritabanı ve hata günlüğü (git dışı)
.claude/          ECC agent ve skill kurulumu (bkz. aşağıda)
```

## ECC agent ve skill kullanımı

Proje, [affaan-m/ECC](https://github.com/affaan-m/ECC) deposundan proje içi kurulumla gelen skill ve agent’ları içerir (`.claude/`):

- Skill’ler: `seo`, `security-review`, `backend-patterns`, `frontend-patterns`, `coding-standards`, `accessibility`, `mysql-patterns` ve bağlı diğerleri
- Agent’lar: `seo-specialist`, `php-reviewer`, `security-reviewer`, `code-reviewer`, `a11y-architect` ve diğerleri

Bu projede uygulanan rehberler: ECC `seo` (tek H1, benzersiz başlık/açıklama, canonical, JSON-LD, sitemap/robots, Core Web Vitals için yükseklik ayırma), ECC `security-review` (hazırlanmış sorgular, CSRF, oturum çerezi, çıktı temizleme, güvenli dosya yükleme, güvenlik başlıkları) ve ECC `php-reviewer` (PSR-12 yaklaşımı, `declare(strict_types=1)`, tip ipuçları).

Yeniden kurmak veya farklı skill eklemek için:

```bash
npx ecc-universal@2.2.3 install --target claude-project --skills seo,security-review,backend-patterns,frontend-patterns,coding-standards,accessibility
```

## Notlar

- SQLite seçildi çünkü ek veritabanı sunucusu gerektirmez. Tüm sorgular PDO üzerinden hazırlanmış ifadelerle çalışır.
- Özel reklam kodu alanı yönetici tarafından girilen HTML’i olduğu gibi ekler; yalnızca güvendiğiniz kodu yapıştırın.
- Görsel yükleme için GD eklentisi gerekir; yoksa görsel URL alanını kullanın.
- Canlıya çıkmadan önce: `APP_DEBUG=0`, `APP_URL` ayarı, güçlü yönetici şifresi, HTTPS ve `storage/` klasörünün web’den kapalı olması.
