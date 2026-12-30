# Gece çalışması günlüğü

## Gece 2 — Sabah özeti

### Tamamlanan
- Paket 0–7 sırayla uygulandı ve ayrı commit'lerle `feature/gece-2` dalına yazıldı (Paket 7 bu commit). Push yapılmadı; `main` değişmedi.
- Paket 4: kullanıcı askıya alma, silme + içerik devri, şifre sıfırlama bağlantısı, tüm oturumları kapatma, son yönetici koruması, profiller ve herkese açık yazar sayfası.
- Paket 5: bülten (KVKK onaylı kayıt, e-posta ile çift onay, tek tıkla ayrılma, parça parça gönderim, hata kaydı, CSV dışa aktarma, “Bülten kaydı” bileşeni, `/admin/bulten`).
- Paket 6: `plugins/anket` ve `plugins/test` eklentileri; tekrar oy sınırı, puanlama ve sonuç grafikleri; çekirdek kancaları (`routes`, `plugin_activated`, `plugin_deactivated`, `page_cache`) ve güncel `EKLENTI.md`.
- Paket 7: güvenlik incelemesi ve testli düzeltmeler; zip'ten yeni kullanıcı denemesi (görsel editörde HTML yazmadan görselli yazı yayınlama, menü ekleme, tema etkinleştirme + ek CSS); 1.1.0'dan 1.2.0'a panelden zip güncelleme denemesi; `VERSION` 1.2.0, güncel README/KURULUM, yeni `dist/tamio-1.2.0.zip` (eski 1.1.0 zip kaldırıldı).
- Tüm testler geçti: `php -l`, `tests/run.php` (358 PASS), `tests/bot.php`, `tests/installer.php`, `node tests/overflow.mjs` (79 PASS); Paket 7 yeni kullanıcı + 1.1.0 güncelleme denemesi 28 PASS.

### Yarım kalan
- Yok. Paket 0–7 kapsamı tamamlandı.

### Bilinen sorunlar / sınırlamalar
- Anket ve testlerde tekrar sınırı IP + tarayıcı bilgisi hash'ine dayanır; aynı IP'yi paylaşan farklı ziyaretçiler aynı sayılır.
- Bülten onay ve ayrılma bağlantıları e-postadan tek tıkla açılan GET adresleridir; bağlantı ön taraması yapan e-posta güvenlik ürünleri aboneliği onaylayabilir/bitirebilir.
- `tests/run.php` içindeki bilinen tek PHP 8.5 `Deprecated: imagedestroy()` uyarısı önceden vardı ve testi düşürmüyor.

### Beklenen kararlar
- 1.2.0 sürümünün yayınlanıp yayınlanmayacağı ve `feature/gece-2` dalının `main`e birleştirilip push edilmesi (yapılmadı, kullanıcı kararı bekliyor).
- Anket/test eklentilerinin varsayılan olarak etkin mi pasif mi gelmesi gerektiği (şu an pasif; panelden etkinleştiriliyor).

### Elle bakılacak en fazla 10 şey
1. 1.2.0 paketini gerçek sunucuda kurup `storage` ve `public/uploads` izinlerini doğrulayın.
2. Panelden bülten kampanyası gönderip gerçek e-posta teslimini (SMTP) kontrol edin.
3. Anket ve test sayfalarının 390/1280 px görünümüne ve sonuç grafiklerine tarayıcıda gözle bakın.
4. Bülten kayıt sayfası ve “Bülten kaydı” bileşeninin ön yüz görünümüne gözle bakın.
5. Kullanıcılar sayfası, profil formu ve `/yazar/<kullanici>` sayfasını tarayıcıda gözle kontrol edin.
6. 1.1.0'dan güncelleme sonrası kendi temanızın/eklentinizin korunduğunu doğrulayın (otomatik testte korundu).
7. `KURULUM.md` ve `README.md` 1.2.0 metinlerini son bir kez gözden geçirin.
8. Yayın öncesi `dist/tamio-1.2.0.zip` içinde yalnızca temiz dosyaların olduğunu (test/veritabanı/günlük yok) doğrulayın.
9. Gerçek e-posta ile şifre sıfırlama bağlantısını uçtan uca deneyin.
10. Yayınlanacaksa sürüm etiketi/Releases ve push adımlarını kullanıcı onayıyla yapın.

## Gece 2

### Paket 7 — Son kontrol, güvenlik ve 1.2.0 paketi

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l` tüm PHP dosyaları, `tests/run.php` (358 PASS), `tests/bot.php`, `tests/installer.php`, `node tests/overflow.mjs` geçti. Ayrıca paket 7 uçtan uca denemesi (28 PASS): `dist/tamio-1.2.0.zip` boş klasöre çıkarılıp sihirbazla kuruldu; yönetici girişi, medyaya PNG yükleme, Brave headless tarayıcıda görsel editörde HTML yazmadan iki paragraf yazıp öne çıkan görseli seçerek yayınlama ve ön yüzde başlık/metin/görsel kontrolü, menüye öğe ekleme, `minimal` temasını etkinleştirme ve ek CSS kaydetme. `dist/tamio-1.1.0.zip` ayrı klasöre kurulup yazı ve görsel eklendi, panelden 1.2.0 zip'i yüklendi; sürüm 1.1.0 → 1.2.0 oldu, eski yazı/görsel/veri korundu, bülten, kullanıcı yönetimi, anket/test eklentileri ve yeni profil kaydı çalıştı.
- **Kararlar:**
  - Güvenlik incelemesi sonuçları ve düzeltmeler (her biri testle doğrulandı):
    - Bülten CSV dışa aktarımında `=`, `+`, `-`, `@` ile başlayan hücrelerde tablo formülü enjeksiyonu engellendi (denetim günlüğü dışa aktarımındaki desen uygulandı); testte `=SUM(A1)` içeren abone eklendi.
    - Profil fotoğrafı adresinde yüzde kodlu dizin kaçışı (`/uploads/%2e%2e/...`) reddedildi; kontrol `rawurldecode` sonrası `..`, ters bölü ve boş karakteri de kapsar. Kaydetme ve yazar sayfası görünümü aynı kuralı kullanır; testle doğrulandı.
    - Kullanıcı oluşturmada aynı e-posta ile ikinci hesap engellendi (önce veritabanı hatası oluşuyordu) ve kullanıcı adı/e-posta uzunluk sınırı eklendi; testle doğrulandı. Silme devir alıcısının askıda olmaması zorunlu kılındı.
    - `Auth::user()` askıdaki kullanıcı için `null` döner (askıdaki oturum çereziyle ön yüzde oturum açık sayılmaz); `Auth::check()` zaten oturumu kapatıyordu.
    - Anket ve test eklentilerinin `return` dönüş adresi doğrulamasına denetim karakterleri (`0x00–0x1F`, `0x7F`) eklendi; testte anket dönüşü `\x01` içeren adresle denendi ve güvenli köke yönlendi.
    - Yetki: yeni yönetim denetleyicileri yönetici rolü istiyor; eklenti yönetim işleyicileri `Auth::requireRole('admin')` + `verify_csrf()`; ön yüz formları CSRF korumalı. Yeni kodda sunucu tarafında kullanıcı kontrollü dış adres isteği (SSRF) eklenmedi; profil fotoğrafı/sosyal bağlantılar yalnızca http/https ve tarayıcıda yüklenir. Yeni dosya yükleme uç noktası eklenmedi (avatar adresle çalışır); mevcut medya yükleme kuralları değişmedi. Yeni şablonlarda çıktılar `e()` ile kaçırılıyor, eklenti grafik stilleri sayısal değerlerden üretiliyor.
  - Belge ve paket: `VERSION` 1.2.0 yapıldı; `README.md` sürüm ve özellik listesi (kullanıcı yönetimi, profiller/yazar sayfası, bülten, anket/test eklentileri ve kancalar) güncellendi; `KURULUM.md` 1.2.0 yenilikleri ve güncelleme notlarıyla güncellendi. `php bin/build-release.php` ile `dist/tamio-1.2.0.zip` üretildi (290 dosya, ~646 KB); eski `dist/tamio-1.1.0.zip` kaldırıldı. Güncelleme denemesi için 1.1.0 zip'i geçici olarak `/tmp` altından kullanıldı.
- **Denenmeyenler:** Yeni özelliklerin görsel görünümü 390/1280 px ekran görüntüleriyle incelenmedi (panel sayfaları taşma testinden geçti); bülten e-postasının gerçek SMTP teslimi ve 1.1.0'dan güncellemede farklı veritabanı içeriğiyle kapsamlı veri göçü denenmedi (mevcut yazı, görsel, kullanıcı ve ayarlar korundu).

### Paket 6 — Anket ve Test eklentileri

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l` tüm PHP dosyaları (eklentiler dahil), `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Yeni regresyonlar: Anket ve Test eklentilerinin Eklentiler sayfasında listelenmesi ve etkinleştirilmesi, anket yönetim sayfası ve panel menüsü, anket oluşturma CSRF reddi, panelden anket oluşturma, `[anket=ID]` kısa kodunun yazıda oy formunu göstermesi, oy CSRF reddi, oy kaydı, oy sonrası sonuç grafiği (çubuk yüzdesi ve toplam oy), aynı ziyaretçinin ikinci oyunun reddedilmesi (tekrar oy sınırı), panelde anket sonuç grafiği; test yönetim sayfası, test oluşturma CSRF reddi, iki soruluk test oluşturma, `[test=ID]` kısa kodunun soruları göstermesi, çözme CSRF reddi, puanlama (1/2), soru bazlı sonuç grafiği ve doğru/sizin cevabınız işaretleri, aynı ziyaretçinin ikinci çözümünün reddedilmesi, panelde test sonuç grafiği; kısa kod içeren sayfanın önbelleğe yazılmaması; eklentilerin devre dışı bırakılması.
- **Kararlar:**
  - İki ayrı eklenti `plugins/anket/` ve `plugins/test/` altında yazıldı; çekirdek tablolara dokunulmadı. Her eklenti kendi tablolarını (`anket_polls`, `anket_votes`; `test_quizzes`, `test_results`) ilk kullanımda `CREATE TABLE IF NOT EXISTS` ile oluşturur.
  - Çekirdeğe eksik kancalar eklendi: `routes` (action, `$router`; `src/routes.php` içinde genel `/{slug}` öncesi çağrılır), `plugin_activated` ve `plugin_deactivated` (action; etkinleştirme sırasında eklenti dosyası yüklenip etkinleştirme kancası çalıştırılır), `page_cache` (filter; `$allow, $template, $data`; eklentiler önbelleği kapatabilir). `EKLENTI.md` yeni kancalar, eklenti rotaları ve iki örnek eklentiyle güncellendi.
  - Kısa kodlar: `[anket=ID]` ve `[test=ID]`; `content` filtresiyle işlenir. Kısa kod içeren yazı/sayfalar oturuma bağlı CSRF belirteci taşıdığı için `page_cache` filtresiyle önbellek dışı bırakılır.
  - Tekrar sınırı: aynı ziyaretçi (IP + tarayıcı bilgisi hash'i) bir ankette bir kez oy verir, bir testi bir kez çözer. Veritabanında `UNIQUE(poll_id, voter_hash)` / `UNIQUE(quiz_id, voter_hash)` kısıtı vardır; ikinci istekte mevcut kayıt kontrol edilir ve eşzamanlı istekte kısıt yakalanır. Paylaşımlı IP kullanan ziyaretçiler aynı sayılabilir; bu sınırlama GECE.md'ye yazıldı.
  - Sonuç grafiği: CSS tabanlı yatay çubuklar (harici kütüphane ve satır içi betik yok). Anket grafiği oy sonrası ön yüzde ve panelde; test grafiği her sorunun seçenek dağılımını, doğru cevabı ve ziyaretçinin cevabını gösterir. Stil kuralları eklentinin `head` kancasından basılır.
  - Yönetim: `/admin/anket` ve `/admin/test` sayfaları eklenti rotasıyla açılır (yalnızca yönetici, CSRF, `AuditLog`, panel menüsü). Anket: soru + satır satır seçenekler. Test: başlık + `Soru | Seçenek 1 | Seçenek 2 | Doğru seçenek numarası` satırları (en fazla 20 soru, 2–10 seçenek).
  - Ön yüz oylama/çözme uçları `/anket/oy` ve `/test/coz` CSRF korumalıdır; `return` alanı yalnızca site içi yol kabul eder.
- **Denenmeyenler:** Gerçek tarayıcıda anket/test formu ve grafiklerin 390/1280 px görünümü gözle incelenmedi; akış HTTP testleriyle doğrulandı. Paylaşımlı IP (NAT) arkasındaki farklı ziyaretçilerin aynı sayılması beklenen bir sınırlamadır.

### Paket 5 — Bülten

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l` tüm PHP dosyaları, `tests/run.php`, `tests/bot.php`, `tests/installer.php`, `tests/overflow.mjs` (79 PASS, `/admin/bulten` dahil) geçti. Yeni regresyonlar: bülten sayfası ve KVKK onaylı form, CSRF 419 reddi, onay olmadan kayıt oluşmaması, onay bekleyen abonenin KVKK metni ve kayıt zamanıyla saklanması, çift onay bağlantısının onaylaması, geçersiz onay bağlantısının 404 dönmesi, tek tıkla ayrılma, onay metninin panelden güncellenmesi, kampanya taslağının onaylı abone sayısıyla oluşması, kampanya CSRF reddi, 25 aboneye parça parça gönderim (20 + 5) ve tamamlanma durumu, başarısız gönderimin hata günlüğüne yazılması, abonelerin CSV dışa aktarımı, abone silme, bülten formunun bileşen olarak ön yüzde görünmesi ve bileşen varken sayfaların önbelleğe yazılmaması.
- **Kararlar:**
  - Şema sürümü 6: `newsletter_subscribers` (e-posta, durum: pending/confirmed/unsubscribed, tekil 64 haneli token, onay metni anlık görüntüsü, IP, kayıt/onay/ayrılma zamanları) ve `newsletter_campaigns` (konu, mesaj, durum, son gönderilen abone kimliği, toplam/başarılı/hatalı sayıları, tarihler) tabloları eklendi; `schema.sql` güncellendi.
  - Kayıt formu hem `/bulten` sayfasında hem de “Bülten kaydı” bileşeninde var. Form CSRF, honeypot, hız sınırı (IP başına 10 dakikada 5), e-posta doğrulaması ve zorunlu KVKK onay kutusu içerir.
  - Çift onay: kayıt `pending` olarak saklanır ve e-posta adresine `/bulten/onayla?token=...` bağlantısı gönderilir; bağlantıya tıklanınca `confirmed` olur. Zaten onaylı adres yeniden kayıt olunca yeni e-posta gönderilmez.
  - Tek tıkla ayrılma: her bülten e-postasının sonuna `/bulten/ayril?token=...` bağlantısı eklenir; tıklanınca abone `unsubscribed` olur. Token tahmin edilemez (32 bayt rastgele); onay ve ayrılma aynı token'ı kullanır.
  - KVKK onay metni `newsletter_consent_text` ayarında tutulur, panelden düzenlenir; her abonenin kaydında o anki metin kopyası saklanır. Varsayılan metin kullanılır.
  - Gönderim parça parçadır: her POST en fazla 20 onaylı aboneye e-posta yollar, `last_subscriber_id` ilerletilir; kalan yoksa kampanya `sent` olur. Gönderim `NewsletterSender` servisindedir; `Mailer::send` başarısız olursa `failed_count` artar ve hata `storage_dir/newsletter-error.log` dosyasına yazılır; panelde son 5 hata gösterilir. Kampanya iptal edilebilir.
  - Yönetim `/admin/bulten` (yalnızca yönetici, CSRF, `AuditLog`): özet, onay metni ayarı, kampanya oluşturma/gönderme/iptal, abone listesi (durum filtresi, silme), CSV dışa aktarma (`/admin/bulten/disa-aktar`, UTF-8 BOM, eposta/durum/onay_metni/kayıt/onay/ayrılma/ip). Panel menüsüne “Bülten” bağlantısı eklendi.
  - Bülten bileşeni oturuma bağlı CSRF belirteci içerdiği için bu bileşen bir alanda kullanıldığında ön yüz sayfa önbelleği devre dışı kalır (`Widget::hasType('newsletter')`).
- **Denenmeyenler:** Gerçek e-posta teslimi (yerel `mail()` ile gönderim başarısız olursa hata günlüğü doğrulandı; başarılı SMTP teslimi denenmedi); bülten sayfası ve bileşenin 390/1280 px görünümü tarayıcıda gözle incelenmedi, panel sayfaları taşma testinden geçti.

### Paket 4 — Kullanıcılar, profil ve yazar sayfası

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l` tüm PHP dosyaları, `tests/run.php`, `tests/bot.php`, `tests/installer.php`, `tests/overflow.mjs` (77 PASS) geçti. Yeni regresyonlar: kullanıcı yönetimi düğmeleri, askıya alma + CSRF 419, askıdaki kullanıcının eski oturumunun kapanması ve girişinin reddi, askıdaki yazar sayfasının 404 dönmesi, askının kaldırılmasıyla yeniden giriş, tüm oturumları kapatma, sıfırlama bağlantısı token'ı, son yöneticinin askıya alınamaması/silinememesi/rolünün düşürülememesi, devir alıcısı seçilmeden silmemenin reddi, silme ve yazı devri, profil alanlarının temizlenerek kaydı, `javascript:` sosyal bağlantısının reddi, yazar sayfasının profili güvenli göstermesi ve yazı sayfasındaki yazar bağlantısı. `run.php` içindeki medya tarih filtresi testi gece yarısı saat dilimi farkı yüzünden başarısız oluyordu; test sunucu uygulama saat dilimini kullanacak biçimde düzeltildi (gevşetilmedi).
- **Kararlar:**
  - Şema sürümü 5: `users` tablosuna `suspended_at`, `display_name`, `avatar`, `bio`, `social_links` sütunları eklendi; `schema.sql` ve idempotent `ALTER TABLE` göçü güncellendi.
  - Askıya alınan kullanıcı giriş yapamaz, mevcut oturumları `session_version` artışıyla kapanır ve herkese açık yazar sayfası 404 döner. Askı kaldırılınca giriş yeniden çalışır.
  - `Auth::attempt`, `Auth::check` ve 2FA doğrulaması askıdaki kullanıcıyı reddeder.
  - Yönetici işlemleri (`/admin/kullanicilar/askiya-al`, `geri-ac`, `sil`, `sifirla`, `oturumlari-kapat`) yalnızca yöneticiye açık, CSRF korumalı ve `AuditLog`'a yazılır. Son etkin yönetici askıya alınamaz, silinemez ve rolü düşürülemez; kendi hesabını askıya alma/silme engellenir.
  - Silmede yazılar (`posts.author_id`) seçilen başka bir kullanıcıya devredilir; alıcı zorunludur, kullanıcı ve `post_locks` izleri tek işlemde silinir, sayfa önbelleği temizlenir.
  - Yönetici sıfırlama bağlantısı mevcut `setResetToken` + `Mailer::send` akışını kullanır; e-posta gönderilemezse bağlantı oluşturulur ve uyarı gösterilir.
  - Profil (`/admin/hesap/profil`): görünen ad, fotoğraf adresi (`/uploads/...` veya http/https), kısa bilgi ve sosyal bağlantılar (web sitesi, X, GitHub, LinkedIn, Instagram, YouTube). Metinler etiketlerden arındırılır; bağlantılar `Security::isSafeUrl` ile yalnızca http/https kabul edilir. Fotoğraf yükleme akışı eklenmedi; var olan medya yolu veya dış adres kullanılır.
  - Ön yüz yazar sayfası `/yazar/{username}` ve `/yazar/{username}/sayfa/{n}`; yalnızca yayımlanmış yazılar, profil bilgileri, sosyal bağlantılar ve sayfalama gösterilir. Yazı sorgularına yazar alanları eklendi; yazar bağlantısı çekirdek yazı şablonuna ve 6 temanın yazı şablonuna eklendi.
- **Denenmeyenler:** Gerçek e-posta gönderimi (yerel `mail()` denenebilir, testlerde token ve yönlendirme doğrulandı); profil fotoğrafının gerçek görselle tarayıcıda görünümü; kullanıcı sayfası ve yazar sayfası 390/1280 px tarayıcıda ayrıca gözle incelenmedi (panel sayfaları `tests/overflow.mjs` ile taşma açısından denetlendi).

### Paket 3 — Medya

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l`, `node --check public/assets/js/admin.js`, `node --check public/assets/js/editor.js`, `tests/run.php`, `tests/bot.php`, `tests/installer.php`, `tests/overflow.mjs` geçti. Tarayıcıda (Brave headless) 15 adımlı medya senaryosu geçti: seçicide arama ve tür filtresi, 390 px taşma yok, öne çıkan görselin kütüphaneden seçilmesi, galeri için çoklu seçim ve sıralamayla ekleme, kırpma diyaloğunun sürükleyerek alan seçmesi ve kırpılmış kopyanın kütüphaneye eklenmesi; `/admin/medya` 390/1280 px taşmıyor. 390 px seçici ve kırpma diyaloğu ekran görüntülerine bakıldı.
- **Kararlar:**
  - `Media::crop`: Görselin 0-1 oranındaki `x,y,w,h` dikdörtgenini GD ile kırpıp aynı klasöre yeni kopya olarak yazar; özgün dosya silinmez (geri alınabilir). En az %5 alan zorunlu, alan dışına taşma ve 8 px altı kopya reddedilir. JPEG/PNG kopyası WebP'ye (GD destekliyorsa) çevrilir; diğer türler kendi türünde kalır. Duyarlı varyantlar yeni kopya için de üretilir.
  - `POST /admin/medya/kirp`: CSRF, düzenleyici yetkisi (mevcut denetleyici) ve `managedFilePath` yol doğrulaması; hata/başarı `flash` ile `/admin/medya` sayfasına döner.
  - Medya sayfası: karta “Kırp” düğmesi ve sürükleyerek alan seçilen `#crop-dialog`; alan %5'ten küçükse istemcide uyarı verilir. “Kullanılmayanlar” sekmesi (`?filtre=kullanilmayan`) yalnızca listeler; otomatik silme yoktur, silme yine kullanıcı onaylı mevcut düğmeyle yapılır.
  - `listJson`: `q` (ad veya alt metin, Türkçe duyarsız), `type` (jpg/jpeg→jpg, png, webp, gif), `from`/`to` (YYYY-MM-DD, `modified` tarihine göre) süzgeçleri; `Cache-Control: no-store`. JSON yanıtına artık `modified` ve `used` de eklenir (`fullPath`, `size`, `usedBy` çıkarılmaya devam eder).
  - Editör seçici: arama/tür/tarih alanları; her kartta onay kutusu ve görsele tıklayarak seçme; seçilenler listesi (`#media-selected`) sürükle-bırak ve Yukarı/Aşağı/Kaldır düğmeleriyle sıralanır. “Galeri” bloğundaki “Kütüphaneden seç” çoklu seçim ve sıralı aktarım yapar; öne çıkan görsel panelindeki “Kütüphaneden seç” tek seçimle alanı doldurur. İçeriğe ekleme modunda çoklu seçim tek seferde eklenir.
  - Galeri bloğu açılırken kütüphane diyaloğu üstte açılır; kapatınca galeri diyaloğu açık kalır.
  - Regresyon testleri: kullanılmayanlar listesi, kullanılmayanlar sayfasının silmediği, arama/tür/tarih süzgeçleri, kırpmanın 20×15 kopya üretip özgünü koruması, çok küçük alan ve klasör dışı yol reddi, kırpma CSRF reddi; `bot.php` kırpma red doğrulamaları.
- **Denenmeyenler:** Gerçek sürükle-bırak fare hareketiyle HTML5 `dragstart/drop` (sıralama düğmelerle tarayıcıda, sürükleme kodu incelemeyle doğrulandı); JPEG/GIF kırpma (PNG ile denendi, GD aynı yolu kullanır).

### Paket 2 — Görsel editör

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l`, `node --check public/assets/js/editor.js`, `node --check public/assets/js/admin.js`, `tests/run.php`, `tests/bot.php`, `tests/installer.php`, `tests/overflow.mjs` geçti. Tarayıcıda (Brave headless) 15 adımlı editör senaryosu geçti: varsayılan Görsel sekme, Kod sekmesine geçiş, eski yazıyı değiştirmeden kaydetme, yazma, kalın, bağlantı, tablo, video, Word/web yapıştırma temizliği, geri al, otomatik taslak, kaydetme ve sürüm geçmişi. Düzenleme ekranı 390 px'te taşmıyor; 390 ve 1280 px ekran görüntülerine bakıldı.
- **Kararlar:**
  - `views/admin/posts/form.php`: “Görsel” sekmesi varsayılan ve `contenteditable` düzenleyici (`#content-visual`); “Kod” sekmesi HTML metin alanını gösterir. Araç çubuğuna Numaralı liste, Video, Tablo, Geri al, Yinele düğmeleri eklendi; H2/H3, kalın, italik, bağlantı, listeler, alıntı, kod, görsel, galeri, düğme, bilgi kutusu ve sütun korunur.
  - `editor.js`: Görsel düzenleyici `document.execCommand` ile çalışır (harici kütüphane yok). Diyaloglar kapanmadan önce seçim saklanır; modal açıkken odaklanma engellendiği için ekleme diyalog kapandıktan sonra yapılır. Araç çubuğu tıklamasında seçim kaybolmaz.
  - Yapıştırmada `text/html` sunucudaki beyaz listenin istemci kopyasından geçirilir: script/style/svg gibi etiketler atılır, stil ve sınıf çöpü, Word `o:p` gibi bilinmeyen etiketler temizlenir; düz metin kaçırılır. Kayıt yine sunucuda `Security::sanitizeHtml` ile temizlenir.
  - Eski içerik bozulmaz: görsel alan yüklenirken metin alanına dokunulmaz; kullanıcı değişiklik yapmadıysa (`visualDirty` yanlışken) gönderimde HTML yeniden yazılmaz. Sunucu temizliği tablo, YouTube gömme ve `pre/code` için idempotenttir.
  - Otomatik taslak ve sürüm geçmişi mevcut akışla çalışmaya devam eder; görsel alandaki değişiklik gizli metin alanına yazılıp `input` olayı yayılır.
  - Regresyon testleri: görsel sekmenin varsayılan/düzenlenebilir olması, yeni araç çubuğu düğmeleri, eski yazının tablo/video/kodla açılması ve değiştirilmeden kaydedilince aynen kalması, `sanitizeHtml` idempotentliği.
- **Denenmeyenler:** Gerçek Microsoft Word/Chrome yapıştırması (ClipboardEvent ile üretilmiş Word benzeri HTML denendi); dokunmatik cihazda seçim davranışı.

### Paket 1 — Düzeltmeler

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l` tüm PHP dosyaları, `node --check public/assets/js/admin.js`, `tests/run.php`, `tests/bot.php`, `tests/installer.php`, yeni `node tests/overflow.mjs` geçti. Gerçek `storage/` dosyaları değişmedi.
- **Kararlar:**
  - Sayfa önbelleği (`PageCache`): anahtar artık yalnızca bilinen sorgu parametrelerini (`q`) sıralı/normalize biçimde kullanır; bilinmeyen parametreli istek (ör. `utm_source`, `bilinmeyen_parametre`) önbelleğe yazılmaz ve okunmaz. Toplam boyut sınırı 8 MB; sınır aşılınca en eski dosyalar, 1 saatten eski dosyalar da temizlenir.
  - WXR aktarımı: ekranda ilerleme çubuğu (`role=progressbar`), Duraklat/Devam et düğmesi ve otomatik ilerleme betiği var. Tek tıkla her parça `Accept: application/json` ile istenir, durum güncellenir, hata olursa “Devam et” gösterilir. Duraklat bilgisi sekme oturumunda tutulur. JavaScript kapalıyken mevcut form düğmesi eskisi gibi çalışır. Parça boyutu ilk 2 ile başlar; 1 sn altında biten parçada iki katına çıkar (en fazla 50), 6 sn üzerinde hedef 3 sn'ye göre küçülür. Görsel indirme sınırı 10 MB oldu; genel `HttpClient` istekleri 2 MB sınırında kaldı.
  - Mobil panel menüsü: ≤900 px'te menü bağlantıları varsayılan kapalı; üst çubuktaki “Menü” düğmesi tek başına açar/kapatır (`aria-expanded`, Escape ile kapanır).
  - `/admin/menuler` tablosu 390 px'te taşmıyor: `menus-table` sınıfı min genişliği kaldırır, adres hücreleri satır sonuna sığacak biçimde kırılır.
  - Otomatik taşma kontrolü `tests/overflow.mjs` olarak eklendi: geçici veritabanı/sunucu ve Chromium (Brave/Chrome) ile tüm panel GET sayfalarını 390 ve 1280 px'te gezer, `scrollWidth`/`innerWidth` taşmasını ve mobil menü aç/kapa davranışını denetler; tarayıcı yoksa SKIP döner.
  - Regresyon testleri: bilinmeyen parametre önbelleğe yazılmaz, bilinen `q` değere göre ayrılır, toplam boyut sınırı ve eski dosya temizliği, WXR parça boyutu büyümesi, WXR JSON yanıtı, 2 MB üzeri görselin 10 MB sınırıyla aktarılması, genel `HttpClient` 2 MB sınırı.
- **Tarayıcı kontrolü:** 38 panel sayfası 390 ve 1280 px'te Brave headless ile kontrol edildi; yatay taşma yok. Mobil menü kapalı/açık ve `/admin/menuler`, WXR ekranı 390/1280 px ekran görüntüleriyle bakıldı; WXR tek tıkla 6 kaydı tamamladı. Duraklat düğmesi tıklanarak ayrıca denenmedi (JS akışı ve düğme görünürlüğü kontrol edildi).

### Paket 0 — Test temizliği

- **Durum:** Tamamlandı; bu kayıtla aynı commit'te.
- **Test:** `php -l` tüm PHP dosyaları, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Test öncesi ve sonrası `storage/` altındaki dosyaların değişim zamanları karşılaştırıldı; hiçbir dosya değişmedi.
- **Kararlar:**
  - `PageCache` klasörü artık `config('storage_dir')/cache/pages` altındadır; gerçek `storage/cache` kullanılmaz.
  - `src/bootstrap.php` hata günlüğünü `config('storage_dir')/php-error.log` altına yazar.
  - Aynı sınıftan diğer gerçek `storage` yazımları da taşındı: tema geçmişi `storage_dir/theme-history`, taslak önizleme anahtarı `storage_dir/preview.key`.
  - `tests/bot.php` kendi geçici depolama klasörünü (`/tmp/tamio-bot-storage-*`) kullanır ve sonunda siler; `tests/run.php` geçici tema geçmişi/önbellek temizliğini `/tmp` üzerinden yapar.
  - Regresyon testleri: `tests/bot.php` hata günlüğü yolunun ve önbellek dosyasının geçici `storage_dir` altında olduğunu, gerçek `storage/cache` dosyası oluşmadığını doğrular.
- **Tarayıcı kontrolü:** Arayüz değişmedi.

# Gece 1

## Sabah özeti

- **Tamamlananlar:** Paket 0–9 sırayla bitti ve her paket `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` ile doğrulandı. Öne çıkanlar: WXR içe aktarma (medya tekrar atlama düzeltmesiyle), panelden yönetilen bileşenler, özel içerik türleri ve alanları, yayın akışı (yazar > editör onayı, editör notu, yayın takvimi, eşzamanlı düzenleme uyarısı), editör blokları (galeri, düğme, bilgi kutusu, sütun). Paket 9'da güvenlik regresyon testleri eklendi, 5.000 yazılı ölçümde arama 1,4 sn'den ~0,02–0,04 sn'ye indirildi (FTS JOIN + bm25), README/KURULUM/VERSION (`1.1.0`) güncellendi, `dist/tamio-1.1.0.zip` üretildi ve boş klasöre kurulum testi geçti. Tüm değişiklikler `feature/gece` dalında commit edildi; push yapılmadı.
- **Yarım kalanlar:** Yok. Paket 0–9 tamam.
- **Bilinen sorunlar / sınırlar:** Galeri bloğu adres listesiyle çalışır, medya kütüphanesinden çoklu seçim yoktur. Eşzamanlı düzenleme izleri 3 dakikada sorguda elenir ama eski satırlar otomatik silinmez. Gerçek iki tarayıcı oturumu ve gerçek dış WXR/görsel aktarımı denenmedi; iki kullanıcılı akış HTTP testleriyle, WXR ve görsel aktarımı yerel kaynaklarla denendi. `skills-lock.json` `.gitignore`'a eklendi (`.agents/` gibi git dışında; dağıtım paketine ve güncelleme yedeğine de girmiyor). Geçici UI test veritabanı `/tmp` altındaydı ve temizlendi.
- **Kararlar:** `VERSION` 1.1.0'a yükseltildi; eski zip kaldırıldı, yeni zip `dist/tamio-1.1.0.zip`. Yazar rolü doğrudan yayınlayamaz (`published` → `pending`), onay editör/yöneticide. `posts.editor_note` ve `post_locks` şema sürümü 4 ile geriye dönük (idempotent) göç eder. Blok HTML'i yalnızca `ALLOWED_CLASSES` listesindeki sınıflarla temizlenir; eski içerik değişmez. Güncelleme testi artık sürümü `VERSION` dosyasından türetir.
- **Elle bakılacak en fazla 10 şey:**
  1. Yeni bir yazıda araç çubuğundan galeri/düğme/bilgi kutusu/sütun ekleyip ön yüzde temanızla görünümünü kontrol edin.
  2. Galeri bloğuna gerçek `/uploads/...` görselleri koyup 390 px ve masaüstünde ızgara/sütun davranışına bakın.
  3. Yazar rolüyle yazı gönderip editör hesabıyla onaylayın; editör notunun yazarda göründüğünü doğrulayın.
  4. `/admin/posts/takvim` sayfasında zamanlanmış bir yazının doğru güne düştüğünü kontrol edin.
  5. Aynı yazıyı iki farklı tarayıcıda açıp 3 dakika içinde düzenleme uyarısının çıktığını deneyin.
  6. `storage/backups` ve `storage/php-error.log` içinde beklenmeyen kayıt olup olmadığına bakın.
  7. `dist/tamio-1.1.0.zip` dosyasını temiz bir hosting/klasörde kurup giriş, yazı yayınlama ve görsel yüklemeyi bir kez deneyin.
  8. Mevcut bir 1.0.0 sitesini yeni zip ile güncellemeyi (önce yedek alarak) deneyin; yazıların ve ayarların korunduğunu doğrulayın.
  9. Ön yüz aramasında Türkçe karakterli sorguları ve büyük yazı sayısında hızı kontrol edin.
  10. Değişiklikleri gözden geçirip uygun olduğunda `git push` ile uzak dala gönderin.

## Paket 4–9 inceleme düzeltmeleri

- **Durum:** Tamamlandı; `fa5dfd8` ile commit edildi, push yapılmadı.
- **Test:** `php -l` tüm PHP dosyaları, `node --check public/assets/js/editor.js`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti; `dist/tamio-1.1.0.zip` yeniden üretildi. Medya eklemenin editör notunu koruduğu, özel içerik doğrulama hatasının form değerlerini koruduğu ve slug değişiminin 301 yönlendirdiği, WXR eşzamanlı parça kilidi ve ters sıralı 4 yorumluk zincirin bağlandığı, form veri öznitelikleri ve takvim menüsünün tek etkin göründüğü regresyon testleriyle doğrulandı.
- **Kararlar:** `Post::select()` ile FTS JOIN kırılgan metin değişiminden kurtarıldı; `editor_note` verilmezse korunuyor. `WxrImporter` parça işleme dosya kilidi eklendi, yorum zinciri ilerleme olmayana kadar bağlanıyor ve kök `old_path` yönlendirmesi atlanıyor. Görsel önizleme izinli blok sınıflarını `data-allowed-classes` üzerinden koruyor; yayın özeti bekleyen durumu ve yazar akışını gösteriyor. Ölü `ContentType::validateAndSave`, tekrarlanan görsel kaydetme kodu ve gereksiz WXR `saveState` çağrısı kaldırıldı.
- **Tarayıcı kontrolü:** Editör önizlemesi, yayın özeti ve takvim menüsü 390 px ve 1280 px genişlikte Chromium'da kontrol edildi; yatay taşma ve üst üste binme yok. Önizleme galeri, bilgi kutusu, sütun ve düğme bloklarını izinli sınıflarla gösterdi; sütunlar 390 px'te tek, 1280 px'te iki sütun oldu. Yayın özeti yönetici için “Editör onayı bekliyor”, yazar için “Yayına gönder” seçiminde mavi `pending` stilini gösterdi. Takvim menüsünde yalnızca “Yayın takvimi” etkin göründü.
- **Denenmeyenler:** Tarayıcı kontrolü geçici veritabanı, geçici sunucu ve geçici yazar hesabıyla yapıldı; sonra bu geçici ortam silindi. Gerçek içerikle ayrıca denenmedi.

## Paket 9 — Son kontrol

- **Durum:** Tamamlandı.
- **Commit:** `4cd1bb5`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Yazarın yayın durumunu ve editör notunu değiştiremediği, onay ucunda 403, CSRF'siz onayda 419 test edildi. 5.000 yazılı geçici veritabanında (`/tmp/tamio-perf`) ana sayfa ~0,045 sn, sayfalama ~0,028 sn, yazı detayı ~0,015 sn, site haritası ~0,029 sn, arama `Yazi` ~0,037 sn ve `performans` ~0,023 sn ölçüldü (öncesinde arama ~1,3–1,4 sn idi). `bin/build-release.php` ile `dist/tamio-1.1.0.zip` üretildi (278 dosya, 603,5 KB); zip içinde `GECE.md`, testler, veritabanı ve yüklenen görseller yok. Boş klasöre kurulum, giriş, yazı yayınlama, görsel yükleme, zip güncelleme ve geri dönüş `tests/installer.php` ile baştan sona denendi.
- **Kararlar:**
  - Güvenlik incelemesi: yeni `onayla` ucu CSRF + editör rolü ile korunuyor; editör notu yalnızca editör girdisiyle güncelleniyor ve formda escape ediliyor; `PostLock` sorguları hazırlanmış ifade; yayın takvimi editöre sınırlı; blok sınıfları beyaz liste dışında temizleniyor. Bu davranışlar için `tests/run.php`'ye regresyon testleri eklendi.
  - Arama performansı: `Post::paginate` içinde FTS için korelasyonlu `bm25` alt sorgusu yerine `posts_fts` ile JOIN ve `bm25(f.posts_fts)` sıralaması kullanılıyor; sayım da aynı JOIN üzerinden yapılıyor.
  - `VERSION` 1.1.0; `README` sürüm ve özellikleri, `KURULUM` 1.1.0 yenilikleri ve güncelleme notları güncellendi. `tests/installer.php` güncelleme testi sürümü artık `VERSION` dosyasından türetiyor.
  - Eski `dist/tamio-1.0.0.zip` kaldırıldı; geçici ölçüm veritabanı ve sunucusu temizlendi.
- **Denenmeyenler:** Gerçek hosting üzerinde zip kurulumu ve gerçek GitHub sürüm denetimi; kategori/etiket arşivleri 5.000 yazıyla ayrıca ölçülmedi (boş arşivler 404 döndü).

## Paket 8 — Editör blokları

- **Durum:** Tamamlandı.
- **Commit:** `b302f0d`.
- **Test:** `php -l`, `node --check public/assets/js/editor.js`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Araç çubuğu düğmeleri ve blok diyaloğu, kaydedilen galeri/bilgi kutusu/sütun/düğme bloklarının ön yüzde güvenli sınıflarla çıkması, izin dışı sınıf ve `onclick` özniteliğinin temizlenmesi, eski biçimli içeriğin değişmeden kalması test edildi. Yazı formu 390/1280 px kontrol edildi; taşma yok, Sütun düğmesi içerik alanına şablon ekliyor.
- **Kararlar:**
  - Araç çubuğuna `Galeri`, `Düğme`, `Bilgi kutusu`, `Sütun` düğmeleri eklendi. Galeri, düğme ve bilgi kutusu erişilebilir bir `<dialog>` ile veri alır; sütun şablonu doğrudan eklenir ve ilk sütun metni seçilir.
  - Blok işaretlemesi: `.gallery` > `figure.gallery-item` > `img`; `.info-box`; `.columns` > `.column`; `p.button-block` > `a.button`.
  - `Security` beyaz listesine `div`, `p` ve `figure` için sınırlı `class` eklendi (`ALLOWED_CLASSES`: gallery, gallery-item, info-box, columns, column, button-block, button). `a` etiketine `class` eklendi. Diğer sınıflar ve tüm `onclick` gibi öznitelikler temizlenir. Mevcut etiket kuralları gevşetilmedi; bilinmeyen etiketler eskisi gibi içeriği korunarak kaldırılır.
  - Blok stilleri `site.css` ve `admin.css` içinde `.prose` / `.editor-preview` altında duyarlı ızgara olarak eklendi; dar ekranda sütunlar tek sütuna iner.
- **Denenmeyenler:** Gerçek görsel yükleyip galeri bloğunu tarayıcıda kaydetme (blok ekleme ve ön yüz çıktısı HTTP testiyle doğrulandı); galeri diyaloğu yalnızca adres listesi alır, medya kütüphanesinden çoklu seçim yoktur.

## Paket 7 — Yayın akışı

- **Durum:** Tamamlandı.
- **Commit:** `4154c76`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Yazarın `published` göndermesinin `pending`e dönüşmesi, editörün onay düğmesi ve not alanını görmesi, onayla yayınlama, editör notunun kaydı ve yazarın görmesi, iki kullanıcı aynı yazıyı açınca düzenleme uyarısı, zamanlanmış yazı ve yayın takvimi, yazarın takvime 403 alması test edildi. Yayın takvimi ve yazı formu 390/1280 px kontrol edildi; taşma yok.
- **Kararlar:**
  - Yazar (editor altı) `published` gönderirse durum `pending` olur ve `published_at` temizlenir; yayın yalnızca editör/yönetici onayıyla olur. Onay `POST /admin/posts/{id}/onayla` ile çalışır (CSRF + editör rolü), yazıyı yayınlar ve `published_at` boşsa şimdiki zamanı yazar.
  - `posts.editor_note` sütunu eklendi (şema sürümü 4, mevcut veritabanlarında idempotent `ALTER TABLE`). Editör formunda not yazabilir; yazar formunda not salt okunur uyarı olarak görünür. Notlar 1000 karakterle sınırlı.
  - Yayın takvimi `/admin/posts/takvim` sayfasıdır; yalnızca editör/yönetici erişir, zamanlanmış yazıları güne göre gruplar (mevcut `scheduled` altyapısı kullanılır).
  - Aynı yazıyı açan ikinci kişi uyarısı için yeni `post_locks` tablosu eklendi (`PostLock` modeli): form açıldığında kullanıcı+zaman izi yazılır, son 3 dakika içinde başka kullanıcı varsa formda uyarı gösterilir, kayıtta kendi izi silinir. Uyarı kaydı engellemez, bilgilendirir.
- **Denenmeyenler:** Gerçek iki tarayıcı oturumuyla eşzamanlı düzenleme (HTTP testinde iki farklı kullanıcı oturumuyla denendi); 3 dakikadan eski izlerin otomatik temizliği yoktur (sorguda süreyle filtrelenir, tablo küçük kalır).

## Paket 6 — Özel içerik

- **Durum:** Tamamlandı.
- **Commit:** `fe34d33`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. İçerik türü ekleme, yazar rolünün 403 alması, 6 alan türünün (metin, sayı, tarih, görsel, bağlantı, seçim) tanımlanması, kayıt formu, zorunlu/sayı/seçim doğrulaması, kayıt oluşturma ve alan değerlerinin saklanması, metin alanı XSS temizliği, `/tur/kitap` listesi, detay sayfası, site haritası, arama, alanlarla dışa aktarma, Bearer token ile API, kaydı olan türün silinememesi ve boşalan türün silinmesi test edildi. İçerik türleri, alanlar, kayıt formu, liste ve detay sayfaları 390/1280 px kontrol edildi; taşma yok.
- **Kararlar:**
  - `App\Models\ContentType` eklendi; türler `content_types`, alanlar `content_type_fields` ayarında JSON, değerler yeni `post_fields` tablosunda tutulur. En fazla 10 tür, 20 alan; tür slug’ı `post`/`page` olamaz.
  - `posts.type` üzerindeki `CHECK (type IN ('post','page'))` kısıtı kaldırıldı (şema sürümü 3); mevcut veritabanları `Database::init` içinde tablo yeniden oluşturularak geriye dönük (idempotent) göç ettirilir. Kayıtlar normal `posts` satırıdır; yorum/arama/FTS/sitemap altyapısı yeniden kullanılır.
  - Alan doğrulama: sayı `is_numeric`, tarih `Y-m-d`, görsel `isSafeUrl(allowLocal)`, bağlantı yalnızca http/https, seçim tanımlı seçeneklerden biri, metin `sanitizeHtml` + `strip_tags`; zorunlu alanlar boş bırakılamaz. Değerler `post_fields` tablosuna yorumlanmış sorgularla yazılır.
  - Yönetim: `/admin/icerik-turleri` (türler), `/alanlar?tur=...`, `/kayitlar?tur=...`, `/kayit?tur=...`; yalnızca yönetici, tüm POST’lar CSRF korumalı. Kaydı olan tür silinmez.
  - Ön yüz: `/tur/<tur>` liste sayfası (`site/content-type`), detay mevcut `/<slug>` rotasında `site/custom` görünümüyle; `SiteController::notFound` 301 yönlendirmeleri korunur. Arama özel tür sonuçlarını da birleştirir; sitemap detay ve liste adreslerini ekler; API `/api/icerik/<tur>` ve `/api/posts/<slug>` alan değerlerini döndürür; JSON dışa aktarımda her kayda `fields` eklenir.
- **Denenmeyenler:** Görsel alanı için dosya yükleme akışı yoktur (yol/URL girilir); JSON içe aktarımda özel tür ve alan değerlerinin geri yüklenmesi bu pakette eklenmedi (yalnızca dışa aktarma istendi).

## Paket 5 — Bileşenler

- **Durum:** Tamamlandı.
- **Commit:** `7a26367`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Bileşenler sayfası, varsayılan kenar çubuğunun korunması, metin bileşeni ekleme ve HTML temizliği, ikinci bileşen, yukarı taşıyınca sıranın ön yüze yansıması, alt alan bileşeni, CSRF reddi ve yazar rolünün 403 alması test edildi. Bileşenler sayfası 390/1280 px, özel bileşenli ön yüz 390/1280 px kontrol edildi; sayfa taşması yok. Yönetim tablosundaki `sr-only` başlık 390 px’te taşmaya yol açtığı için görünür “İşlemler” başlığına çevrildi.
- **Kararlar:**
  - `App\Models\Widget` eklendi; bileşenler `widgets_sidebar` / `widgets_footer` ayarlarında JSON olarak tutulur. Bu anahtar hiç kaydedilmediyse mevcut varsayılan kenar çubuğu/alt bilgi görünümü aynen kullanılır; ilk özel bileşen kaydedilince o alanda yalnızca özel liste gösterilir (boş liste de mümkün).
  - Türler: son yazılar, popüler yazılar, kategoriler, metin, sosyal bağlantılar, reklam. Metin içeriği `Security::sanitizeHtml` ile temizlenir; sosyal bağlantılar yalnızca kayıtlı `social_*` ayarlarından ve güvenli http/https adreslerden üretilir; reklam bileşeni alanın mevcut reklam yerleşimini kullanır.
  - Yönetim: `/admin/bilesenler` sayfasından ekleme, silme ve ↑/↓ ile sıralama; tüm POST’lar CSRF korumalı, yalnızca yönetici erişimli.
  - Kenar çubuğu özel bileşenleri `views/layouts/public.php`, `atlas` ve `gece` düzenlerinde; alt alan bileşenleri tüm 6 tema düzeninde ve çekirdek düzende `footer` içinde `.footer-widgets` kapsayıcısıyla gösterilir. Alt alan için koyu zemine uygun CSS eklendi.
- **Denenmeyenler:** Gerçek AdSense reklam koduyla reklam bileşeni (yer tutucu/boş reklam yeri denendi); tema bazlı özel bileşen stilleri ayrı ayrı görsel olarak incelenmedi, tüm temalarda ortak CSS kullanılır.

## Paket 4 — WordPress (WXR) aktarımı

- **Durum:** Tamamlandı.
- **Commit:** `fca1be6`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. 1 yazı, 1 sayfa ve 1 görsel içeren WXR dosyasıyla önizleme (veritabanına yazmadan), 2 parçalı aktarım, kaldığı yerden devam düğmesi, tamamlanınca 2 içerik/2 yorum/görsel/301 yönlendirme, aynı dosyanın yeniden yüklenmesinde kopya oluşmaması (Atlanan: 3), XXE/DOCTYPE reddi, `file://` görsel adresinin indirilmemesi ve eski çok parçalı adreslerden 301 yönlendirme test edildi. İçerik ve WXR önizleme sayfaları 390/1280 px kontrol edildi; tablolar `.table-wrap` içinde yatay kaydırılıyor, sayfa taşması yok.
- **Kararlar:**
  - `App\Services\WxrImporter` eklendi: WXR işi `storage_dir/imports/<32-hex>/` altında `state.json` + `data.json` olarak tutulur; `CHUNK_SIZE = 2`; önce yazı/sayfa sonra ek (görsel) görevleri işlenir; DOM ile namespace toleranslı ayrıştırma, `DOCTYPE`/`ENTITY` reddi, `LIBXML_NONET` ve varlık ikamesi kapalı.
  - Yazar WXR login/e-posta ile mevcut kullanıcıya eşlenir; yoksa rastgele şifreli `author` hesabı oluşturulur. Kategori yazı başına tek; etiketler en fazla 30; yorumlarda pingback/trackback atlanır, ebeveyn yanıtı 3 geçişte bağlanır, onay durumu ve tarih korunur.
  - Tarihler GMT alanından UTC olarak kaydedilir (yerel saat kayması giderildi). Eski adres yolu (`old_path`) sonda `/` olmadan saklanır ve farklıysa 301 yönlendirme eklenir; `SiteController::notFound` çok parçalı eski adreslerde de yönlendirmeyi dener.
  - Görseller `Media::importFromUrl` (`HttpClient::get` + `Security::isSafeExternalUrl`) ile indirilip yeniden kodlanır; aynı aktarım içinde aynı URL ikinci kez atlanan sayılmaz, önceki aktarımdaki medya `media_meta.source` ile atlanır.
  - Yönetim ekranı: `/admin/icerik` sayfasında WXR yükleme paneli ve yarım kalan işler listesi; `/admin/icerik/wxr` önizleme/ilerleme, `/isle` parça işleme, `/iptal` iptal; tüm POST’lar CSRF korumalı.
  - Test sunucusu için `public/router.php` `UPLOADS_DIR` public dışındaysa `/uploads/` isteklerini bu klasörden sunar; `tests/run.php` sunucusu 4 işçiyle çalışır.
- **Denenmeyenler:** Gerçek WordPress dışa aktarma dosyaları (büyük dosya, çok yazarlı, çeşitli eklenti post_type’ları), harici sitelerden gerçek görsel indirme; yerel üretilmiş WXR ve yerel görsel sunucusu denendi.

## Paket 3 — Eklenti altyapısı

- **Durum:** Tamamlandı.
- **Commit:** `53636f3`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Test eklentisiyle head, içerik öncesi/sonrası, içerik filtresi, footer, yazı kaydetme/yayınlama, yorum, cron, panel menüsü, ayar sayfası ve ayar kaydetme kancaları denendi. Kancalar dergi, atlas, gazete, gece, minimal ve renkli temalarında ayrı ayrı doğrulandı; sayfa şablonu da denendi. Yüklenirken ve çalışma anında hata veren eklentilerin siteyi çökertmediği, devre dışı kaldığı ve panelde uyarı gösterdiği test edildi. Eklenti ve ayar sayfaları 390/1280 px kontrol edildi.
- **Kararlar:**
  - `Plugin` kancaları eklenti adıyla ilişkilendirir; callback hatası `Throwable` ile yakalanır, tamponlanan çıktı atılır, eklenti devre dışı bırakılır ve `plugin_warnings` ayarına uyarı yazılır.
  - `head` tüm ön yüz düzenlerine; `before_content`, `after_content` ve `content` filtreleri yazı/sayfa çekirdek ve tema şablonlarına eklendi. `post_save`/`post_publish` `Post` modelinde, yorum kancaları `CommentController` içinde, `cron` `CronService` içinde çağrılır.
  - Yönetim menüsü `admin_menu` filtresiyle genişletilir; ayar sayfası `/admin/eklentiler/ayarlar` üzerinden `plugin_settings` ve `plugin_settings_save` kancalarını kullanır. Uyarılar panelden kapatılabilir.
  - Örnek `plugins/hello` eklentisi ayar sayfası ve menü kancalarını gösterecek şekilde genişletildi; `EKLENTI.md` yazıldı.
- **Denenmeyenler:** Üçüncü taraf gerçek eklenti paketleri ve çok büyük eklenti çıktılarında bellek kullanımı; yerel örnek ve test eklentileri denendi.

## Paket 2 — Güncelleme

- **Durum:** Tamamlandı.
- **Commit:** `f8776f4`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. İzole kurulum kopyasında zip güncellemesi, VERSION 1.0.0 → 1.0.1, storage/config.php + uploads + özel tema + eklenti koruma, veritabanı/kod yedeği, bozuk zip, yol kaçışı, etkin bakım modu 503 ve yarım kalmış güncellemenin otomatik geri alınması denendi. GitHub bildirimi sahte yerel yayın akışıyla test edildi. Güncelleme ekranı 390/1280 px kontrol edildi.
- **Kararlar:**
  - `UpdateManager` eklendi: zip doğrulama (CRC, yol, sembolik bağlantı, boyut, zorunlu dosyalar, sürüm artışı), önce DB + kod yedeği, bakım işareti, dosya günlüğü ve otomatik geri dönüş.
  - Korunanlar: `storage`, `public/uploads`, `.env`, mevcut eklenti dosyaları, yerleşik olmayan tema klasörleri, `tests`/geliştirme klasörleri.
  - Yarım kalan işlemde sonraki istek dosya kilidini alıp günlükten geri alır; etkin işlemde ziyaretçiler 503 bakım sayfası görür, yönetim erişimi açık kalır.
  - GitHub yalnızca bildirimdir; yeni sürüm kendiliğinden kurulmaz.
  - `BackupManager` yedek klasörü artık `storage_dir` ayarına uyar; testler yedekleri geçici klasörde tutar.
- **Denenmeyenler:** Gerçek GitHub API bağlantısı ve gerçek hostingde uzun süreli zip güncellemesi; yerel sahte akış ve izole kopya denendi.

## Paket 1 — E-posta

- **Durum:** Tamamlandı.
- **Commit:** `81a010f`.
- **Test:** `php -l`, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti. Yerel sahte SMTP sunucusuyla AUTH LOGIN, teslim, panelden test e-postası, maskeli şifre, hata kaydı ve başlık enjeksiyonu denendi. Ayarlar ekranı 390/1280 px kontrol edildi.
- **Kararlar:**
  - `App\Core\Mailer` eklendi: SMTP (STARTTLS/SSL/şifresiz, AUTH LOGIN) veya PHP `mail()` yedeği; hatalar `storage/mail-error.log` dosyasına yazılır, şifre yazılmaz.
  - Ayarlardaki şifre alanı maskeli; boş bırakılırsa kayıtlı şifre korunur, temizleme seçeneği vardır.
  - Şifre sıfırlama, yeni yorum bildirimi ve cron e-postası `Mailer` üzerinden gönderilir.
  - Test e-postası `POST /admin/ayarlar/test-mail` ile CSRF korumalı çalışır.
- **Denenmeyenler:** Gerçek SMTP sunucusu (Gmail/hosting), gerçek STARTTLS/SSL sertifikası ve gerçek `mail()` teslimi; sahte sunucu şifresiz yerel bağlantıyla denendi.

## Paket 0 — Birleştirme

- **Durum:** Tamamlandı.
- **Commit:** `decd9c6` (merge), `774ce22` (tema özelleştirme), ayrıca bu günlük/güncelleme commit'i.
- **Test:** `php -l` tüm dosyalar, `tests/run.php`, `tests/bot.php`, `tests/installer.php` geçti.
- **Kararlar:**
  - Bekleyen tema özelleştirme değişiklikleri ayrı commit yapıldı; `.agents/` ve `skills-lock.json` commit edilmedi.
  - `feature/phase-4` ile birleştirmede `.gitignore`, `config/config.php`, `README.md`, `PRODUCT.md`, `Theme.php`, `tests/bot.php` çakışmaları iki tarafı da koruyarak çözüldü.
  - `theme_head()` içinde kaybolan etkin tema değişkeni (`$slug`) düzeltildi; özelleştirme tüm temalarda çalışır.
  - Demo içerikte bir yazı `is_headline` ile manşet işaretlendi; mevcut eski veritabanlarında sütun yoksa demo ekleme sütunu atlar.
  - Atlas teması için özelleştirme varsayılanı ve kaydı teste eklendi.
  - `GECE.md` dağıtım paketinden dışlandı.
- **Denenmeyenler:** Gerçek tarayıcıda tüm temaların 390/1280 px görsel kontrolü bu pakette yapılmadı; arayüz değişikliği birleştirme düzeyinde.
