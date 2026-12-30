# Tamio Kurulum Kılavuzu

Bu kılavuz teknik bilgisi olmayan kullanıcılar içindir. Tamio'yu hostinginize zip dosyası olarak yükleyip tarayıcıdan kurabilirsiniz.

Kurulum yaklaşık 5 dakika sürer. Terminal veya komut bilgisi gerekmez. İsterseniz terminalden kurulum da yapabilirsiniz; son bölümde anlatılıyor.

## Gerekli olanlar

Hostinginizde şunlar bulunmalı:

- PHP 8.1 veya üzeri.
- `pdo_sqlite` eklentisi ve SQLite FTS5 tam metin arama desteği.
- `gd`, `mbstring`, `dom` ve `curl` PHP eklentileri.
- `storage` ve `public/uploads` klasörlerine yazma izni.
- Bir Apache veya Nginx hosting hesabı. Apache'de `.htaccess` desteği açık olmalı.

Sihirbaz ilk adımda bu maddeleri tek tek kontrol eder. Eksik olan varsa ne yapacağınızı sade Türkçe yazar.

## 1. Zip dosyasını yükleyin

1. Hosting panelinize (örneğin cPanel) girin.
2. **File Manager** (Dosya Yöneticisi) bölümünü açın.
3. Alan adınızın klasörüne gidin:
   - Tek site kullanıyorsanız genellikle `public_html` klasörüdür.
   - Alt klasörde çalışacaksa `public_html/tamio` gibi bir klasör oluşturun ve oraya gidin.
4. **Upload** (Yükle) düğmesiyle `tamio-surum.zip` dosyasını yükleyin.
5. Yüklenen zip dosyasına sağ tıklayıp **Extract** (Çıkar) deyin.
6. Zip içindeki dosyalar seçtiğiniz klasöre açılır. İçinde `app`, `public`, `storage` gibi klasörlerin bulunduğundan emin olun. Fazladan iç içe klasör oluştuysa dosyaları bir üst klasöre taşıyın.

Zip içinde yalnızca siteyi çalıştırmak için gerekli dosyalar vardır. Veritabanı, yedekler, günlükler, testler ve yüklenen görseller pakette yoktur.

## 2. Belge kökünü ayarlayın (önerilen)

En güvenli ve en kolay yol alan adının belge kökünü (Document Root) `public` klasörü yapmaktır.

1. cPanel'de **Domains** (Alan Adları) bölümünü açın.
2. Alan adınızın yanındaki **Manage** veya kalem simgesine tıklayın.
3. **Document Root** alanını, dosyaları yüklediğiniz klasörün içindeki `public` klasörü yapın. Örnekler:
   - `public_html` yerine `public_html/public`
   - Alt klasördeyse `public_html/tamio/public`
4. Kaydedin.

Belge kökünü değiştiremiyorsanız sorun değil. Proje kökündeki `.htaccess` dosyası (Apache hostinglerde) istekleri otomatik olarak `public` klasörüne yönlendirir. Nginx kullanıyorsanız hostinginizin ayarına `nginx.conf.example` dosyasındaki Nginx ayarını ekleyin. Nginx `.htaccess` dosyalarını okumaz.

Önemli: `storage`, `src`, `database` ve `config` klasörleri web'den doğrudan açılamamalıdır. Sihirbaz bunu kendisi dener. `storage` klasörü web'den açılabiliyorsa kurulumu başlatmaz ve nasıl düzelteceğinizi yazar.

## 3. Yazma izinlerini verin

1. File Manager'da proje klasörünü açın.
2. `storage` klasörüne sağ tıklayın, **Permissions** (İzinler) seçeneğini açın.
3. İzni `775` yapın ve **Recurse** seçeneği yoksa sadece klasörün kendisi için uygulayın.
4. Aynı işlemi `public/uploads` klasörü için de yapın.
5. Dosya izinleri çoğunlukla `644` olarak kalabilir.

İzin veremiyorsanız sihirbaz ilk ekranda "Eksik" uyarısı ve yapılacakları gösterir.

## 4. Sihirbazı açın

Tarayıcınızda sitenizin adresini açın. Örneğin:

- `https://ornek.com`
- Alt klasördeyse `https://ornek.com/tamio`

Kurulum yapılmadıysa tüm adresler sizi doğrudan kurulum sihirbazına (`install.php`) götürür.

Sihirbazda sırasıyla şu adımlar vardır:

1. **Gereksinimleri kontrol edin** — Sunucunuzdaki PHP sürümü ve eklentiler kontrol edilir. Eksik varsa açıklamayı okuyup düzeltin, sonra sayfayı yenileyin.
2. **Kurulum kodu** — Aynı ekranda `storage/install-key.txt` dosyasındaki kodu ister. Bu kod, siteyi sizden önce başkasının kurmasını engeller. Kodu şöyle bulursunuz:
   - File Manager'da `storage` klasörünü açın.
   - `install-key.txt` dosyasına sağ tıklayıp **View** (Görüntüle) veya **Edit** (Düzenle) deyin.
   - İçindeki `XXXX-XXXX-XXXX` biçimindeki kodu kopyalayın.
   - Sihirbazdaki alana yazıp **Devam et** düğmesine basın.
   - Kod yanlışsa birkaç denemeden sonra sihirbaz kısa süre yeni deneme kabul etmez. Doğru kodu yazınca devam eder.
3. **Site bilgileri** — Site adını, site adresini ve saat dilimini yazın. Site adresi, tarayıcıda açtığınız adresle aynı olmalı. Alt klasördeyseniz klasörü de ekleyin: `https://ornek.com/tamio`.
4. **Yönetici hesabı** — Yönetim paneline gireceğiniz kullanıcı adını, e-postayı ve şifreyi belirleyin.
   - Şifre en az 10 karakter olmalı.
   - En az bir büyük harf, bir küçük harf ve bir rakam içermeli.
   - Kullanıcı adınızı içermemeli.
   - Şifreniz ekranda gösterilmez ve günlüklere yazılmaz.
5. **Tema ve demo içerik** — Sitenizin görünümü için bir tema seçin. İsterseniz "Örnek yazılar ve sayfalar ekle" kutusunu işaretleyin. Demo içerik istemiyorsanız kutuyu kaldırın.
6. **Bitti** — **Kurulumu tamamla** düğmesine basın. Kısa bir bekleyişten sonra kurulum tamamlanır.

Kurulum bitince:

- `storage/install.lock` kilidi oluşturulur.
- `storage/install-key.txt` dosyası silinir.
- Ayarlar `storage/config.php` dosyasına yazılır.
- Veritabanı `storage/database.sqlite` dosyasına kaydedilir.

Kurulum yarıda kalırsa endişelenmeyin. Hiçbir veri yarım kalmaz. Sihirbazı baştan açıp aynı adımları tekrar yapabilirsiniz.

## 5. Yönetim paneline girin

Kurulum bitti ekranındaki **Yönetim paneline girin** bağlantısına tıklayın. Adres genellikle `https://ornek.com/admin/login` şeklindedir.

4. adımda belirlediğiniz kullanıcı adı ve şifreyle giriş yapın.

İlk yazınızı denemek için:

1. Sol menüden **Yazılar** bölümüne girin.
2. **Yeni yazı** düğmesine basın.
3. Başlık ve içerik yazın.
4. **Yayıncı** durumunu seçip kaydedin.
5. Sitenin ana sayfasında yazınızın göründüğünü kontrol edin.

Görsel yüklemek için:

1. Sol menüden **Medya** bölümüne girin.
2. **Görsel seç** veya sürükle-bırak alanını kullanın.
3. Yükleme tamamlanınca görsel `public/uploads` klasörüne kaydedilir.

## 6. Zamanlanmış görevler (terminal yoksa)

Tamio zamanlanmış yedekleme, zamanlanmış yazı yayını ve bağlantı denetimi için bir görevin düzenli çalışmasını ister.

Terminaliniz varsa hosting cron ayarına şu komutu ekleyebilirsiniz:

```bash
php /home/KULLANICI/public_html/tamio/bin/cron.php
```

Terminaliniz yoksa web adresi kullanabilirsiniz. Kurulum bitti ekranında ve `storage/config.php` içinde `cron_key` olarak bir gizli anahtar bulunur. Zamanlanmış görev adresi şöyledir:

```text
https://ornek.com/cron/GIZLI_ANAHTAR
```

Hosting panelinizin **Cron Jobs** (Zamanlanmış Görevler) bölümünde yeni bir görev oluşturup adres olarak bu satırı verin. Örneğin cPanel'de "URL" türünü seçip adresi yapıştırın. Sıklık için günde bir kez yeterlidir.

Bu adresi kimseyle paylaşmayın. Adresi bilen biri zamanlanmış görevi elle çalıştırabilir. Anahtarı değiştirmek için `storage/config.php` dosyasındaki `cron_key` değerini uzun rastgele bir metinle değiştirin ve cron adresini güncelleyin.

## 7. Mevcut Tamio sitesini güncelleme

**Sürüm 1.2.0 yenilikleri:** Kullanıcı yönetimi (askıya alma, silme + içerik devri, şifre sıfırlama bağlantısı, tüm oturumları kapatma, son yönetici koruması), profiller ve herkese açık yazar sayfaları, bülten (KVKK onaylı kayıt, e-posta ile çift onay, tek tıkla ayrılma, parça parça gönderim, CSV dışa aktarma, “Bülten kaydı” bileşeni), anket ve test eklentileri (tekrar oy sınırı ve sonuç grafiği) ile eklenti kancaları (`routes`, `plugin_activated`, `plugin_deactivated`, `page_cache`). Mevcut yazılarınız ve ayarlarınız güncellemede korunur; yeni veritabanı sütunları ve tablolar ilk açılışta otomatik eklenir. Güncellemeden önce yedek almanız önerilir.

Daha önce kurulmuş bir siteyi yeni sürümle güncellerken:

1. Yeni zip dosyasını ayrı bir klasöre açın.
2. Eski sitenizdeki şu dosyaları yedekleyin:
   - `storage/database.sqlite`
   - `storage/config.php` (varsa)
   - `public/uploads` klasörü
3. Yeni sürümdeki dosyaları sitenize yükleyin. Yeni pakette veritabanı ve yüklenen görseller olmadığı için mevcut verileriniz korunur.
4. Eski veritabanınızı `storage/database.sqlite` olarak yerine koyun. Görselleri `public/uploads` klasörüne geri kopyalayın.
5. Siteyi açın. Veritabanında kullanıcı varsa Tamio siteyi kurulu sayar, sihirbaza yönlendirmez ve verilerinizi korur. Veritabanı şeması gerekiyorsa otomatik güncellenir. Sürüm 1.2.0'a geçerken `storage/database.sqlite` yedeğini alın; mevcut yazılar, kategoriler, kullanıcılar ve ayarlar aynen kalır. Panelden zip ile güncelleme de kullanılabilir; `storage`, `public/uploads` ve özel temalar korunur.

`storage/config.php` yoksa eski ortam değişkenleriniz (örn. `APP_URL`) çalışmaya devam eder. İsterseniz yönetim panelinden ayarlarınızı kontrol edin.

## 8. Terminalden kurulum (isteğe bağlı)

Komut satırına erişiminiz varsa proje klasöründe şu komutu çalıştırın:

```bash
ADMIN_PASSWORD='GucluSifre!2026' php database/seed.php
```

İsteğe bağlı ortam değişkenleri:

- `ADMIN_USERNAME` (varsayılan: `admin`)
- `ADMIN_EMAIL` (varsayılan: `admin@example.com`)
- `APP_URL` (varsayılan: istek adresinden türetilir)
- `APP_TIMEZONE` (varsayılan: `Europe/Istanbul`)
- `ACTIVE_THEME` (varsayılan: `default`)
- `DEMO_CONTENT=0` (demo içerik eklemez)
- `SITE_TITLE` (varsayılan: `Tamio`)

Terminal kurulumu da web sihirbazıyla aynı kurulum sınıfını kullanır. Şifre en az 10 karakter olmalı ve büyük harf, küçük harf, rakam içermelidir. Şifre ekrana yazılmaz. Zaten kurulu bir sitede komutu tekrar çalıştırmak veritabanına dokunmaz.

## 9. Sorun giderme

**Sayfa açılmıyor veya "PHP sürümü yetersiz" yazıyor:** Hosting panelinden PHP sürümünü 8.1 veya üzerine yükseltin. Seçenek yoksa hosting sağlayıcınızdan isteyin.

**Sihirbaz "Eksik" diyor:** Hangi maddenin eksik olduğunu ve nasıl düzeltileceğini aynı satırda yazar. Eklentileri hosting panelinizin PHP Eklentileri bölümünden açın. İzinler için `storage` ve `public/uploads` klasörlerini `775` yapın. Düzeltince sayfayı yenileyin.

**"storage klasörü web'den açılabiliyor" uyarısı:** Belge kökünü `public` klasörü yapın. Değiştiremiyorsanız `.htaccess` dosyasının yüklendiğinden emin olun (Apache). Nginx kullanıyorsanız `nginx.conf.example` ayarını uygulayın.

**Kurulum kodu yanlış diyor:** `storage/install-key.txt` dosyasını File Manager'da açıp kodu büyük-küçük harfe dikkat ederek kopyalayın. Tireleri yazmasanız da kabul edilir.

**Kurulum kodunu bulamıyorum:** `storage` klasörüne yazma izni verilmemiş olabilir. İzni `775` yapıp `install.php` sayfasını yenileyin; dosya yeniden oluşturulur.

**Kurulum tamamlandı ama site açılmıyor:** `storage/config.php` içindeki `app_url` değerinin sitenizin adresiyle aynı olduğundan emin olun. Alt klasördeyseniz adres klasörü de içermelidir.

**Yönetim paneline giremiyorum:** Kullanıcı adınızı ve şifrenizi kontrol edin. Şifrenizi unuttuysanız giriş ekranındaki "Şifremi unuttum" bağlantısını kullanın. Bu bağlantı e-posta gönderiminin sunucuda açık olmasını gerektirir.

**Sitede "Tamio zaten kurulu" görüyorum:** Site daha önce kurulmuş demektir. Sihirbaz güvenlik için tekrar çalışmaz. Yönetim paneline giriş yapın. Yeni bir kurulum istiyorsanız önce veritabanını ve `storage/install.lock` dosyasını yedekleyip kaldırın.
