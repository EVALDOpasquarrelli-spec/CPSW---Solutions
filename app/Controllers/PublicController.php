<?php
declare(strict_types=1);
namespace Lirandzu\Controllers;

use Lirandzu\Core\View;

final class PublicController
{
    public function home(): void {
        View::render('public/home', ['pageTitle' => 'O seu evento, a nossa dedicação']);
    }
    public function services(): void {
        View::render('public/coming-soon', ['pageTitle' => 'Serviços', 'message' => 'Estamos a preparar o nosso catálogo de serviços.']);
    }
    public function request(): void {
        View::render('public/coming-soon', ['pageTitle' => 'Pedido de evento', 'message' => 'O formulário inteligente de pedidos será disponibilizado na próxima fase.']);
    }
}
