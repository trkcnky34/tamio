# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Primary user is a content publisher or blog author who manages their own site. They write, edit, publish, and moderate content, often alone or in a small team.

## Product Purpose

Tamio is a lightweight, fast, and search-friendly blog/CMS built with PHP. It exists to provide a simpler alternative to WordPress for publishing content, with strong SEO and AI-search support.

## Positioning

A small, self-hosted PHP CMS with built-in SEO, LLM-friendly output, ad slots, media library, comments, tags, and themes, without a heavy framework.

## Operating Context

Content is managed through a web admin panel. The site runs on PHP with SQLite by default and can be deployed on shared hosting such as cPanel. Publishing workflows include drafts, categories, tags, featured images, comments, and theme editing.

## Capabilities and Constraints

- Content types: posts and pages.
- Taxonomies: categories and tags.
- Comments with moderation.
- Media library with upload and reuse checks.
- Ad slots with AdSense support.
- SEO metadata, sitemap, robots.txt, llms.txt, Markdown output.
- Theme system with folder-based templates, WordPress-style template hierarchy, functions.php, parts, child themes, 6 built-in themes, per-theme customizer (palette-based defaults, live preview), and ZIP import/export.
- Content bot (RSS + AI/template writer), contact form with admin inbox, custom menus, redirects, webhooks, REST API tokens, backups, 2FA, and role-based access (`admin`, `editor`, `author`).
- Plugin system with action/filter hooks.
- SMTP email settings from the admin panel (TLS/SSL, masked password, test email, error log) with PHP mail() fallback.
- Panel zip updater with GitHub release notification (no automatic install), pre-update database and code backups, maintenance mode, integrity checks and automatic rollback.
- Plugin API with hooks for head, content before/after, content filter, post save/publish, comments, admin menu, plugin settings page and cron; faulty plugins are isolated, deactivated and reported in the admin panel (see `EKLENTI.md`).
- WordPress WXR importer with preview, chunked processing, resume/cancel, duplicate skip on re-import, comment and author mapping, media import via HttpClient safety checks, 301 redirects for old paths, and DOCTYPE/ENTITY rejection.
- Sortable sidebar and footer widgets (latest/popular posts, categories, text, social links, ad) managed from the admin panel; the existing default markup is kept until custom widgets are saved.
- Custom content types with admin-defined fields (text, number, date, image, url, select), entry CRUD, archive/detail pages under `/tur/<type>` and entry slug, search, sitemap, authenticated API, and JSON export with field values.
- Publishing workflow: author submissions go to editor approval, editor approval action and editor note, scheduled publishing calendar, and a concurrent-editing warning when two users open the same post.
- Editor blocks: toolbar actions for gallery, button, info box and two-column layout; block markup is sanitized with an allowlist of tags and class names, and legacy post content is rendered unchanged.
- Browser-based installer wizard (requirements check, install key, strong admin password, theme and optional demo content) plus shared CLI installer; settings stored in `storage/config.php`.
- No heavy framework; PDO with prepared statements.

## Brand Commitments

No fixed brand assets or visual identity constraints are established yet.

## Evidence on Hand

- Existing codebase with seeded demo content, admin panel, and automated tests.
- README with installation and cPanel deployment instructions.

## Product Principles

- Keep the codebase small and understandable.
- Prefer security by default.
- Support search engines and AI assistants.
- Make common publishing tasks simple from the admin panel.

## Accessibility & Inclusion

Targets WCAG 2.2 AA across the public site and admin panel (semantic landmarks, skip links, accessible contrast, keyboard navigation, and labeled form controls).