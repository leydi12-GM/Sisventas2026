<?php

namespace App\Controllers\Tienda;

include_once __DIR__ . '/../../models/Tienda/Productos.php';

use Core\Controller;
use App\Models\Tienda\Productos;

class HomeController extends Controller
{
    protected $productosModel;

    public function __construct()
    {
        parent::__construct();
        $this->productosModel = new Productos();
    }

    public function index()
    {
        $busqueda   = trim($_GET['buscar'] ?? '');
        $productos  = $this->productosModel->buscarProductos($busqueda);
        $categorias = ($busqueda !== '') ? $this->productosModel->buscarCategorias($busqueda) : [];

        $this->view('tienda/index', [
            'busqueda'   => $busqueda,
            'productos'  => $productos,
            'categorias' => $categorias,
            'isTienda'   => true,
            'pageTitle'  => 'Sistema de Tienda',
            'module'     => 'tienda'
        ]);
    }
}
