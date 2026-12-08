<?php
declare(strict_types=1);
namespace Lirandzu\Core;

final class View
{
    public static function render(string $view, array $data = []): void
    {
        $file = BASE_PATH . '/resources/views/' . $view . '.php';
        if (!is_file($file)) {
            http_response_code(500);
            echo 'Vista não encontrada.';
            return;
        }
        $data['view'] = $view;
        extract($data, EXTR_SKIP);
        require BASE_PATH . '/resources/views/layouts/public.php';
    }
}
