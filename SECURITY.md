# Security Policy

Tamio CMS güvenlik açıklarını sorumlu şekilde bildirin.

## Desteklenen sürümler
En güncel `main` dalı desteklenir.

## Bildirim
Güvenlik sorunlarını herkese açık issue açmadan önce proje sahibine özel olarak bildirin.

## Güvenlik önlemleri
- CSRF belirteçleri tüm POST formlarında zorunludur.
- Çıktılar `e()` ile kaçırılır.
- Dosya yolları doğrulanır.
- SQL sorguları hazırlanmış ifadelerle çalıştırılır.
- Yedekler yerel `storage/backups/` içinde üretilir. Felaket kurtarma için yedekleri şifreleyip uzak depoya (S3 vb.) kopyalayın; anahtarları repoda veya yedekle birlikte saklamayın.
