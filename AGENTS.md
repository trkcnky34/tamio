# Tamio CMS — Agent Hierarchy

Bu dosya, Tamio PHP CMS projesinde kullanılacak ajan hiyerarşisini tanımlar. ECC ajan listesinden bu projeye uygun olanlar seçildi.

## 1. Temel geliştirme ajanları (öncelikli)
1. planner — yeni özellik veya büyük değişiklik öncesi plan
2. architect — veri modeli ve mimari kararlar
3. php-reviewer — PHP/PSR-12, güvenlik ve kalite incelemesi
4. tdd-guide — test odaklı geliştirme
5. code-reviewer — kod kalitesi ve sürdürülebilirlik
6. security-reviewer — güvenlik açığı taraması

## 2. Kalite ve dayanıklılık ajanları
7. silent-failure-hunter — sessiz hatalar ve eksik hata yayılımı
8. performance-optimizer — performans darboğazları
9. a11y-architect — erişilebilirlik (WCAG 2.2)
10. seo-specialist — teknik SEO ve yapılandırılmış veri
11. doc-updater — dokümantasyon ve kod haritası

## 3. Uzmanlaşma ajanları
12. database-reviewer — SQLite şema ve sorgu optimizasyonu
13. code-simplifier — davranış değiştirmeden sadeleştirme
14. comment-analyzer — yorum doğruluğu ve güncellemesi
15. pr-test-analyzer — PR test kapsamı kalitesi

## Çalışma sırası
1. Planla (planner)
2. Tasarla (architect)
3. Uygula (php-reviewer + tdd-guide)
4. İncele (code-reviewer)
5. Güvenlik kontrolü (security-reviewer)
6. Dokümante et (doc-updater)

## Proje bağlamı
- Dil: PHP 8.x
- Veritabanı: SQLite (PDO)
- Çerçeve: yok
- Önemli alanlar: tema yönetimi, içerik botu, okuma listesi, yazı boyutu
- Güvenlik: CSRF, çıktı kaçışı, path doğrulama zorunlu
