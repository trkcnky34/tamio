<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use App\Core\Settings;

/**
 * Özel içerik türleri ve alan tanımları. Türler `content_types`, alanlar
 * `content_type_fields` ayarında JSON olarak tutulur; kayıtlar `posts`
 * tablosunda type = tür slug'ı ile, alan değerleri `post_fields` tablosunda saklanır.
 */
final class ContentType
{
    public const FIELD_TYPES = [
        'text' => 'Metin',
        'number' => 'Sayı',
        'date' => 'Tarih',
        'image' => 'Görsel',
        'url' => 'Bağlantı',
        'select' => 'Seçim',
    ];
    public const MAX_TYPES = 10;
    public const MAX_FIELDS = 20;
    private const RESERVED = ['post', 'page'];

    /** @return list<array{slug:string, name:string, singular:string}> */
    public static function all(): array
    {
        $decoded = json_decode(setting('content_types', '[]'), true);
        if (!is_array($decoded)) {
            return [];
        }
        $types = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $slug = (string) ($item['slug'] ?? '');
            $name = (string) ($item['name'] ?? '');
            if ($slug === '' || $name === '' || in_array($slug, self::RESERVED, true)) {
                continue;
            }
            $types[] = [
                'slug' => $slug,
                'name' => mb_substr($name, 0, 80, 'UTF-8'),
                'singular' => mb_substr((string) ($item['singular'] ?? $name), 0, 80, 'UTF-8'),
            ];
        }
        return $types;
    }

    /** @return array{slug:string, name:string, singular:string}|null */
    public static function find(string $slug): ?array
    {
        foreach (self::all() as $type) {
            if ($type['slug'] === $slug) {
                return $type;
            }
        }
        return null;
    }

    public static function isCustom(string $slug): bool
    {
        return !in_array($slug, self::RESERVED, true) && self::find($slug) !== null;
    }

    /** @return list<array{key:string, label:string, type:string, options:list<string>, required:bool}> */
    public static function fields(string $slug): array
    {
        $map = json_decode(setting('content_type_fields', '{}'), true);
        $list = is_array($map) ? ($map[$slug] ?? []) : [];
        if (!is_array($list)) {
            return [];
        }
        $fields = [];
        foreach ($list as $field) {
            if (!is_array($field)) {
                continue;
            }
            $key = (string) ($field['key'] ?? '');
            $type = (string) ($field['type'] ?? '');
            if ($key === '' || !isset(self::FIELD_TYPES[$type])) {
                continue;
            }
            $options = [];
            foreach ((array) ($field['options'] ?? []) as $option) {
                $option = trim((string) $option);
                if ($option !== '') {
                    $options[] = $option;
                }
            }
            $fields[] = [
                'key' => $key,
                'label' => mb_substr((string) ($field['label'] ?? $key), 0, 100, 'UTF-8'),
                'type' => $type,
                'options' => array_values(array_unique($options)),
                'required' => !empty($field['required']),
            ];
        }
        return $fields;
    }

    /** @return array{ok:bool, error?:string} */
    public static function add(string $slug, string $name, string $singular): array
    {
        $slug = slugify($slug !== '' ? $slug : $name);
        $name = trim($name);
        $singular = trim($singular) !== '' ? trim($singular) : $name;
        if ($slug === '' || $name === '') {
            return ['ok' => false, 'error' => 'Tür adı zorunludur.'];
        }
        if (in_array($slug, self::RESERVED, true)) {
            return ['ok' => false, 'error' => 'Bu tür adı ayrılmıştır.'];
        }
        $types = self::all();
        if (count($types) >= self::MAX_TYPES) {
            return ['ok' => false, 'error' => 'En fazla ' . self::MAX_TYPES . ' özel içerik türü tanımlanabilir.'];
        }
        foreach ($types as $type) {
            if ($type['slug'] === $slug) {
                return ['ok' => false, 'error' => 'Bu adres adıyla bir tür zaten var.'];
            }
        }
        $types[] = ['slug' => $slug, 'name' => mb_substr($name, 0, 80, 'UTF-8'), 'singular' => mb_substr($singular, 0, 80, 'UTF-8')];
        Settings::set('content_types', (string) json_encode($types, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return ['ok' => true];
    }

    /** @return array{ok:bool, error?:string} */
    public static function delete(string $slug): array
    {
        if (self::find($slug) === null) {
            return ['ok' => false, 'error' => 'İçerik türü bulunamadı.'];
        }
        $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM posts WHERE type = :type');
        $stmt->execute([':type' => $slug]);
        if ((int) $stmt->fetchColumn() > 0) {
            return ['ok' => false, 'error' => 'Bu türe ait kayıtlar var; önce kayıtları silin.'];
        }
        $types = array_values(array_filter(self::all(), static fn (array $t): bool => $t['slug'] !== $slug));
        Settings::set('content_types', (string) json_encode($types, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        self::saveFieldsMap($slug, []);
        return ['ok' => true];
    }

    /** @return array{ok:bool, error?:string} */
    public static function addField(string $slug, string $key, string $label, string $type, array $options, bool $required): array
    {
        if (self::find($slug) === null) {
            return ['ok' => false, 'error' => 'İçerik türü bulunamadı.'];
        }
        $key = strtolower(trim($key));
        if (preg_match('/^[a-z][a-z0-9_]{1,39}$/', $key) !== 1) {
            return ['ok' => false, 'error' => 'Alan anahtarı küçük harf, rakam ve alt çizgi içermeli (2-40 karakter).'];
        }
        if (!isset(self::FIELD_TYPES[$type])) {
            return ['ok' => false, 'error' => 'Geçersiz alan türü.'];
        }
        $label = trim($label) !== '' ? trim($label) : $key;
        $fields = self::fields($slug);
        if (count($fields) >= self::MAX_FIELDS) {
            return ['ok' => false, 'error' => 'En fazla ' . self::MAX_FIELDS . ' alan tanımlanabilir.'];
        }
        foreach ($fields as $field) {
            if ($field['key'] === $key) {
                return ['ok' => false, 'error' => 'Bu anahtarla bir alan zaten var.'];
            }
        }
        if ($key === 'title' || $key === 'content') {
            return ['ok' => false, 'error' => 'Bu alan anahtarı ayrılmıştır.'];
        }
        $cleanOptions = [];
        if ($type === 'select') {
            foreach ($options as $option) {
                $option = trim(strip_tags((string) $option));
                if ($option !== '') {
                    $cleanOptions[] = mb_substr($option, 0, 80, 'UTF-8');
                }
            }
            $cleanOptions = array_values(array_unique(array_slice($cleanOptions, 0, 20)));
            if ($cleanOptions === []) {
                return ['ok' => false, 'error' => 'Seçim alanı için en az bir seçenek girin.'];
            }
        }
        $fields[] = [
            'key' => $key,
            'label' => mb_substr(strip_tags($label), 0, 100, 'UTF-8'),
            'type' => $type,
            'options' => $cleanOptions,
            'required' => $required,
        ];
        self::saveFieldsMap($slug, $fields);
        return ['ok' => true];
    }

    /** @return array{ok:bool, error?:string} */
    public static function deleteField(string $slug, string $key): array
    {
        if (self::find($slug) === null) {
            return ['ok' => false, 'error' => 'İçerik türü bulunamadı.'];
        }
        $fields = array_values(array_filter(self::fields($slug), static fn (array $f): bool => $f['key'] !== $key));
        self::saveFieldsMap($slug, $fields);
        $stmt = Database::pdo()->prepare('DELETE FROM post_fields WHERE field_key = :key AND post_id IN (SELECT id FROM posts WHERE type = :type)');
        $stmt->execute([':key' => $key, ':type' => $slug]);
        return ['ok' => true];
    }

    /** @param list<array<string, mixed>> $fields */
    private static function saveFieldsMap(string $slug, array $fields): void
    {
        $map = json_decode(setting('content_type_fields', '{}'), true);
        if (!is_array($map)) {
            $map = [];
        }
        if ($fields === []) {
            unset($map[$slug]);
        } else {
            $map[$slug] = $fields;
        }
        Settings::set('content_type_fields', (string) json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** @return array<string, string> */
    public static function values(int $postId): array
    {
        try {
            $stmt = Database::pdo()->prepare('SELECT field_key, value FROM post_fields WHERE post_id = :post_id');
            $stmt->execute([':post_id' => $postId]);
            $values = [];
            foreach ($stmt->fetchAll() as $row) {
                $values[(string) $row['field_key']] = (string) $row['value'];
            }
            return $values;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Formdan gelen alan değerlerini doğrular ve kaydeder.
     *
     * @param array<string, mixed> $input
     * @param list<array{key:string, label:string, type:string, options:list<string>, required:bool}> $fields
     * @return array{values: array<string,string>, errors: array<string,string>}
     */
    public static function validateAndSave(int $postId, array $input, array $fields): array
    {
        $checked = self::validate($input, $fields);
        if ($checked['errors'] !== []) {
            return $checked;
        }
        self::saveValues($postId, $checked['values']);
        return $checked;
    }

    /**
     * @param array<string, mixed> $input
     * @param list<array{key:string, label:string, type:string, options:list<string>, required:bool}> $fields
     * @return array{values: array<string,string>, errors: array<string,string>}
     */
    public static function validate(array $input, array $fields): array
    {
        $values = [];
        $errors = [];
        foreach ($fields as $field) {
            $key = $field['key'];
            $raw = $input[$key] ?? '';
            $value = is_string($raw) ? trim($raw) : '';
            if ($field['type'] === 'text') {
                $value = mb_substr(trim(strip_tags(Security::sanitizeHtml($value))), 0, 2000, 'UTF-8');
            } elseif ($field['type'] === 'number') {
                if ($value !== '' && !is_numeric(str_replace(',', '.', $value))) {
                    $errors[$key] = $field['label'] . ' sayı olmalı.';
                    $value = '';
                } else {
                    $value = str_replace(',', '.', $value);
                }
            } elseif ($field['type'] === 'date') {
                if ($value !== '') {
                    $ts = strtotime($value);
                    if ($ts === false) {
                        $errors[$key] = $field['label'] . ' için geçersiz tarih.';
                        $value = '';
                    } else {
                        $value = date('Y-m-d', $ts);
                    }
                }
            } elseif ($field['type'] === 'image') {
                if ($value !== '' && !Security::isSafeUrl($value, ['http', 'https'], true)) {
                    $errors[$key] = $field['label'] . ' için geçersiz görsel adresi.';
                    $value = '';
                }
            } elseif ($field['type'] === 'url') {
                if ($value !== '' && !Security::isSafeUrl($value, ['http', 'https'])) {
                    $errors[$key] = $field['label'] . ' http:// veya https:// ile başlamalı.';
                    $value = '';
                }
            } elseif ($field['type'] === 'select') {
                if ($value !== '' && !in_array($value, $field['options'], true)) {
                    $errors[$key] = $field['label'] . ' için geçersiz seçim.';
                    $value = '';
                }
            }
            if ($value === '' && $field['required'] && !isset($errors[$key])) {
                $errors[$key] = $field['label'] . ' zorunludur.';
            }
            $values[$key] = $value;
        }
        return ['values' => $values, 'errors' => $errors];
    }

    /** @param array<string, string> $values */
    public static function saveValues(int $postId, array $values): void
    {
        $pdo = Database::pdo();
        $delete = $pdo->prepare('DELETE FROM post_fields WHERE post_id = :post_id');
        $delete->execute([':post_id' => $postId]);
        $insert = $pdo->prepare('INSERT INTO post_fields (post_id, field_key, value) VALUES (:post_id, :key, :value)');
        foreach ($values as $key => $value) {
            $insert->execute([':post_id' => $postId, ':key' => $key, ':value' => $value]);
        }
    }

    public static function renderValue(array $field, string $value): string
    {
        if ($value === '') {
            return '';
        }
        return match ($field['type']) {
            'image' => preg_match('#^https?://#i', $value) === 1
                ? '<img class="entry-field-image" src="' . e($value) . '" alt="' . e($field['label']) . '" loading="lazy">'
                : '<img class="entry-field-image" src="' . e(url($value)) . '" alt="' . e($field['label']) . '" loading="lazy">',
            'url' => Security::isSafeUrl($value, ['http', 'https'])
                ? '<a href="' . e($value) . '" rel="noopener noreferrer">' . e($value) . '</a>'
                : e($value),
            'date' => e(format_date($value)),
            'text' => nl2br(e($value)),
            default => e($value),
        };
    }
}
