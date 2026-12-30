<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Models\Widget;

final class WidgetAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/widgets/index', [
            'pageTitle' => 'Bileşenler',
            'sidebarWidgets' => Widget::all('sidebar'),
            'footerWidgets' => Widget::all('footer'),
            'sidebarCustom' => Widget::hasCustom('sidebar'),
            'footerCustom' => Widget::hasCustom('footer'),
        ]);
    }

    public function add(): void
    {
        verify_csrf();
        $area = $this->area();
        $type = (string) ($_POST['type'] ?? '');
        if (!isset(Widget::TYPES[$type])) {
            flash('error', 'Geçersiz bileşen türü.');
            redirect('/admin/bilesenler');
        }
        $title = trim(strip_tags((string) ($_POST['title'] ?? '')));
        if (mb_strlen($title, 'UTF-8') > 120) {
            flash('error', 'Bileşen başlığı en fazla 120 karakter olabilir.');
            redirect('/admin/bilesenler');
        }
        $text = trim((string) ($_POST['text'] ?? ''));
        if ($type === 'text') {
            if ($text === '') {
                flash('error', 'Metin bileşeni için içerik zorunludur.');
                redirect('/admin/bilesenler');
            }
            if (mb_strlen($text, 'UTF-8') > 5000) {
                flash('error', 'Metin bileşeni en fazla 5000 karakter olabilir.');
                redirect('/admin/bilesenler');
            }
            $text = Security::sanitizeHtml($text);
        } else {
            $text = '';
        }
        $items = Widget::all($area);
        if (count($items) >= Widget::MAX_ITEMS) {
            flash('error', 'Bir alanda en fazla ' . Widget::MAX_ITEMS . ' bileşen olabilir.');
            redirect('/admin/bilesenler');
        }
        $items[] = [
            'id' => bin2hex(random_bytes(4)),
            'type' => $type,
            'title' => $title,
            'text' => $text,
        ];
        Widget::save($area, $items);
        flash('success', 'Bileşen eklendi.');
        redirect('/admin/bilesenler#' . $area);
    }

    public function delete(): void
    {
        verify_csrf();
        $area = $this->area();
        $id = trim((string) ($_POST['id'] ?? ''));
        $items = array_values(array_filter(
            Widget::all($area),
            static fn (array $item): bool => $item['id'] !== $id
        ));
        Widget::save($area, $items);
        flash('success', 'Bileşen silindi.');
        redirect('/admin/bilesenler#' . $area);
    }

    public function move(): void
    {
        verify_csrf();
        $area = $this->area();
        $id = trim((string) ($_POST['id'] ?? ''));
        $direction = (string) ($_POST['direction'] ?? '');
        $items = Widget::all($area);
        $index = null;
        foreach ($items as $i => $item) {
            if ($item['id'] === $id) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            flash('error', 'Bileşen bulunamadı.');
            redirect('/admin/bilesenler#' . $area);
        }
        $target = $direction === 'up' ? $index - 1 : ($direction === 'down' ? $index + 1 : null);
        if ($target !== null && isset($items[$target])) {
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];
            Widget::save($area, $items);
            flash('success', 'Bileşen sırası güncellendi.');
        }
        redirect('/admin/bilesenler#' . $area);
    }

    private function area(): string
    {
        $area = (string) ($_POST['area'] ?? 'sidebar');
        return isset(Widget::AREAS[$area]) ? $area : 'sidebar';
    }
}
