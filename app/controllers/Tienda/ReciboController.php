<?php

namespace App\Controllers\Tienda;

use Core\Controller;

class ReciboController extends Controller
{
    public function index()
    {
        $recibo = $_SESSION['ultimo_recibo'] ?? null;
        if (!is_array($recibo) || empty($recibo['items'])) {
            $_SESSION['flash_error'] = 'No hay ningún recibo reciente para mostrar.';
            header('Location: ' . BASE_URL . '/tienda');
            exit;
        }

        $this->view('tienda/recibo', [
            'recibo'    => $recibo,
            'isTienda'  => true,
            'pageTitle' => 'Comprobante de Compra',
            'module'    => 'tienda',
        ]);
    }
}
