# Tamio CMS — Geliştirme Ekibi (Agent & Skill Sözleşmesi)

ECC paketi (`.claude/agents` 68 ajan, `.claude/skills` 80+ skill, `.claude/commands` 94 komut, `.claude/.agents/skills` eski akışlar) içinden **Tamio'nun gerçek yığınına** (PHP 8.x, SQLite/PDO, framework yok, vanilla HTML/CSS/JS, SEO + içerik botu) uyan roller seçildi. Amaç: her iş için doğru rolü, doğru skill'i ve doğru kapıyı eşleştirmek; yığın dışı ajanlarla gürültüyü azaltmak.

## 1. Ekip kadrosu

| # | Rol | Ajan (`.claude/agents`) | Eşleşen skiller (`.claude/skills`) | Sorumluluk | Tetikleyici |
|---|-----|------------------------|-----------------------------------|------------|-------------|
| 1 | Planlamacı | `planner` | `coding-standards`, `backend-patterns` | Adımlı uygulama planı, bağımlılık ve risk çıkarımı | Yeni özellik, büyük refactor |
| 2 | Mimari / Keşif | `architect`, `code-explorer` | `backend-patterns`, `api-design`, `hexagonal-architecture` | Veri modeli, rota/etki analizi, yürütme yolu haritası | Şema, rota veya katman kararı |
| 3 | Test Rehberi | `tdd-guide` | `coding-standards`, (`tdd-workflow`*) | Önce test (RED→GREEN), `tests/run.php` / `tests/bot.php` genişletme | Her hata düzeltmesi ve yeni özellik |
| 4 | PHP Geliştirici / İnceleyici | `php-reviewer` | `coding-standards`, `backend-patterns`, `api-design` | PSR-12, PHP 8 tip güvenliği, PDO kullanımı | Her PHP değişikliği (zorunlu) |
| 5 | Kod İnceleyici | `code-reviewer`, `code-simplifier`, `comment-analyzer` | `coding-standards` | Kalite, sürdürülebilirlik, davranışı bozmadan sadeleştirme, yorum doğruluğu | Her kod değişikliğinden sonra |
| 6 | Güvenlik Denetçisi | `security-reviewer`, `silent-failure-hunter` | — (`security-review`*) | CSRF, çıktı kaçışı, HTML temizleme, path doğrulama, SSRF, gizli bilgi, sessiz hatalar | **Her commit öncesi (zorunlu kapı)** |
| 7 | Arayüz & Erişilebilirlik | `a11y-architect`, `impeccable-*` | `accessibility`, `frontend-a11y`, `impeccable`, `make-interfaces-feel-better`, `design-system` | WCAG 2.2 AA, klavye/focus, görsel tutarlılık, editör/panel UX | View, CSS, JS veya form değişikliği |
| 8 | SEO & Bot Uzmanı | `seo-specialist` | `seo` | JSON-LD, canonical, sitemap/robots/llms.txt, meta ve anahtar kelime analizi, RSS/AI içerik kalitesi | SEO, `SiteController`, `Seo`, `BotRunner` |
| 9 | Veri / Şema Danışmanı | `database-reviewer` | — | SQLite şema, indeks, FTS ve sorgu optimizasyonu (ajan PostgreSQL odaklıdır; **SQLite/PDO'ya uyarlanır**) | `database/schema.sql`, model sorguları |
| 10 | Test & Performans | `pr-test-analyzer`, `performance-optimizer`, `e2e-runner` | `frontend-patterns` | Test kapsamı kalitesi, darboğaz, kritik akış doğrulaması | PR öncesi, yavaş sorgu/sayfa |
| 11 | Dokümantasyon | `doc-updater` | — | `README.md`, `PRODUCT.md`, `SECURITY.md`, kod haritası ve agent sözleşmesi | Özellik veya mimari değişikliği |

`*` İşaretli akışlar `.claude/.agents/skills/` altındaki eski (legacy) tanımlardır; birincil workflow yüzeyi `.claude/skills/`'tır (bkz. `.claude/AGENTS.md`).

## 2. Çalışma akışı ve kapılar

1. **Keşif** → `code-explorer`: ilgili rota, model, view ve testleri haritala.
2. **Plan** → `planner` + `architect`: adımlar, etkilenen dosyalar, riskler ve geri alma planı.
3. **Uygulama** → `tdd-guide` (önce regresyon testi) + `php-reviewer` (PHP tarafı) / `a11y-architect` (UI tarafı).
4. **Kod inceleme** → `code-reviewer` + `silent-failure-hunter` **paralel**.
5. **Güvenlik kapısı** → `security-reviewer`: CRITICAL/HIGH bulgu varsa **commit durdurulur**.
6. **Alan kapıları** (değişiklik ilgiliyse) → `a11y-architect` (UI), `seo-specialist` (SEO/bot), `database-reviewer` (şema/sorgu), `performance-optimizer` (performans).
7. **Doğrulama** → `php -l` (tüm dosyalar), `php tests/run.php`, `php tests/bot.php`; ardından `pr-test-analyzer`.
8. **Temizlik & doküman** → `code-simplifier`, `comment-analyzer`, `doc-updater`.
9. **Commit** → conventional commit (`feat:`, `fix:`, `test:`, `docs:`, `chore:`). Push öncesi gizli bilgi taraması zorunlu.

**Paralelleştirme:** Aynı dosyaya yazmayan inceleme rollerini (güvenlik + a11y + kod inceleme) eşzamanlı çalıştır; uygulama ve test düzeltmelerini seri tut.

## 3. Yığın dışı (bilinçli olarak kadroya alınmadı)

React/Next/Vue/Nuxt/Angular, Laravel/Django/FastAPI/Spring/Quarkus/Rails, Go/Rust/Kotlin/Swift/C#/Flutter/Perl, PostgreSQL/Supabase, ağ/altyapı, healthcare, GAN, pazarlama ve MCP sunucu ajan/skill'leri Tamio'da kullanılmaz. Yalnızca dil-agnostik ilkeler (`coding-standards`, `api-design`, `accessibility`) referans alınır. `database-reviewer` hariç tutulmadı; SQLite'a uyarlanarak görevlendirilir.

## 4. Yerel doğrulama komutları

macOS / Linux:

```bash
find src views public database tests bin config plugins -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/run.php
php tests/bot.php
```

Windows (yerel PHP kurulumunda `pdo_sqlite`, `mbstring`, `gd` için geçici ini gerekirse):

```powershell
$env:PHP_INI_SCAN_DIR="$env:TEMP\tamio-php-ini"
php tests/run.php
php tests/bot.php
```

## 5. Güvenlik notu (proje bağlamı)

- `git remote get-url origin` token'sız HTTPS/SSH adresi olarak kalmalıdır. Commit/push öncesi `@` (gömülü token) içerip içermediği kontrol edilir.
- Zorunlu güvenlik tabanı: CSRF (`verify_csrf()`), çıktı kaçışı (`e()` / `json_encode` bayrakları), HTML beyaz listesi (`Security::sanitizeHtml()`), path doğrulama, SSRF koruması (`Security::isSafeExternalUrl()`).
- Önemli alanlar: tema yönetimi, içerik botu, okuma listesi, yazı boyutu, SEO/LLM çıktıları, iletişim mesajları ve 2FA.
