# Gece çalışması günlüğü

## Sabah özeti

Henüz tamamlanmadı; paketler ilerledikçe güncellenecek.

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
