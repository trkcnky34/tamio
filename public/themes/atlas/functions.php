<?php

declare(strict_types=1);

// Atlas teması işlevleri. Ön yüz görünümlerinde otomatik yüklenir.

/** Kartlarda kullanılan okuma süresi etiketi. */
function atlas_reading_label(array $post): string
{
    return reading_time((string) ($post['content'] ?? '')) . ' dk okuma';
}

/** Yazının kategori rozetini güvenli biçimde döndürür. */
function atlas_category_badge(array $post): string
{
    if (empty($post['category_slug'])) {
        return '';
    }
    return '<a class="badge" href="' . e(url('/kategori/' . $post['category_slug'])) . '">' . e((string) ($post['category_name'] ?? '')) . '</a>';
}
