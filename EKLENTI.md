# Tamio eklentileri

Tamio eklentileri `plugins/` klasöründe her eklenti için ayrı bir klasörde durur:

```
plugins/
  merhaba/
    plugin.json
    plugin.php
    (isteğe bağlı diğer dosyalar)
```

`plugin.json` içinde `name`, `version`, `description` ve `api_version` (`1`) alanları bulunur. `plugin.php` dosyası yönetim panelinden etkinleştirilir. Etkinleştirme ve devre dışı bırakma **Ayarlar → Eklentiler** sayfasından yapılır.

Eklentiler yalnızca yönetici tarafından sunucuya yüklenen güvenilir PHP kodudur; panelden eklenti yükleme yoktur.

## Kanca (hook) API'si

Eklenti dosyasında `App\Core\Plugin` sınıfı kullanılır:

```php
use App\Core\Plugin;

Plugin::addAction('footer', static function (): void {
    echo '<p>Merhaba!</p>';
});

Plugin::addFilter('content', static function (string $content, array $post): string {
    return $content . '<p>Yazı sonu notu</p>';
});
```

## Kancalar

### Görünüm kancaları

| Kanca | Tür | Ne zaman / bağımsız değişkenler |
| --- | --- | --- |
| `head` | action | Tüm ön yüz temalarında `</head>` öncesi. Parametre yok. |
| `before_content` | action | Yazı/sayfa içeriğinden önce; `$post` veya `$page` dizisi. |
| `after_content` | action | Yazı/sayfa içeriğinden sonra; `$post` veya `$page` dizisi. |
| `content` | filter | Yazı/sayfa gövdesi; `($html, $post)` döndürülür. |
| `footer` | action | Tüm ön yüz temalarında `</body>` öncesi. Parametre yok. |

Bu kancalar çekirdek görünümlerde ve tüm yerleşik tema şablonlarında (`dergi`, `atlas`, `gazete`, `gece`, `minimal`, `renkli`) çağrılır.

### İçerik ve yorum kancaları

| Kanca | Tür | Bağımsız değişkenler |
| --- | --- | --- |
| `post_save` | action | `($postId, $data, $isNew)` — yazı/sayfa kaydedildikten sonra. |
| `post_publish` | action | `($postId, $data)` — yazı yayına geçtiğinde. |
| `comment_created` | action | `($commentId, $commentData)` — yorum kaydedildikten sonra. |
| `comment_approved` | action | `($commentId, $commentRow)` — yorum onaylandığında. |

### Yönetim ve zamanlanmış görev kancaları

| Kanca | Tür | Açıklama |
| --- | --- | --- |
| `admin_menu` | filter | Panel kenar menüsüne madde ekler. `['title' => '...', 'path' => '/admin/...', 'icon' => '◆']` dizileri döndürün. |
| `plugin_settings` | action | **Eklentiler → Eklenti Ayarları** sayfasında ayar formunu basar. |
| `plugin_settings_save` | action | Ayar formu POST edilince `$_POST` dizisiyle çağrılır; CSRF denetimi çekirdek tarafından yapılır. |
| `cron` | action | Zamanlanmış görev (`bin/cron.php` veya web cron) çalışırken. Parametre yok. |

## Ayar saklama

Çekirdek ayar deposunu kullanın:

```php
\App\Core\Settings::set('ornek_ayar', 'deger');
$deger = setting('ornek_ayar', 'varsayilan');
```

Ayar formunda `csrf_field()` alanını ekleyin.

## Hata güvenliği

Bir eklenti yüklenirken veya bir kanca çalışırken ParseError, TypeError ya da herhangi bir `Throwable` oluşursa:

- Hata `error_log` ve `storage/php-error.log` dosyasına yazılır.
- Eklenti bu istekte ve sonraki isteklerde **otomatik devre dışı bırakılır**.
- Site çökmez; diğer eklentiler ve sayfa çalışmaya devam eder.
- **Ayarlar → Eklentiler** sayfasında kırmızı uyarı ve hata ayrıntısı görünür; uyarı kapatılabilir.

Hatalı eklentiyi düzelttikten sonra yeniden etkinleştirebilirsiniz. Eklenti ayarları ve hata kayıtları `storage/database.sqlite` içindeki `settings` tablosunda tutulur.

## Örnek eklenti

`plugins/hello/` klasöründeki **Merhaba Eklenti**; `head`, `footer`, `admin_menu`, `plugin_settings` ve `plugin_settings_save` kancalarını gösterir. Etkinleştirdiğinizde alt bilgide metin görünür ve panelde ayar sayfası açılır.
