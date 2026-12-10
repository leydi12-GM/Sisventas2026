<?php

namespace App\Controllers\Tienda;

include_once __DIR__ . '/../../models/Tienda/Productos.php';

use Core\Controller;
use App\Models\Tienda\Productos;

class OfertasController extends Controller
{
    protected $productosModel;

    public function __construct()
    {
        parent::__construct();
        $this->productosModel = new Productos();
    }

    public function index()
    {
        $productos = $this->productosModel->obtenerOfertas();

        $this->view('tienda/ofertas/index', [
            'productos' => $productos,
            'isTienda'  => true,
            'pageTitle' => 'Ofertas',
            'module'    => 'tienda'
        ]);
    }
}

