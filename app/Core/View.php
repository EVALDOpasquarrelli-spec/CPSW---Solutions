<?php

declare(strict_types=1);

namespace Lirandzu\Core;

use RuntimeException;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        $root = dirname(__DIR__, 2) . '/resources/views/';
        $viewFile = $root . $view . '.php';
        $layoutFile = $root . $layout . '.php';
        if (!is_file($viewFile) || !is_file($layoutFile)) {
            throw new RuntimeException('Vista não encontrada.');
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();
        require $layoutFile;
    }
}
