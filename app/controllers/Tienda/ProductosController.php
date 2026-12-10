<?php

namespace App\Controllers\Tienda;

include_once __DIR__ . '/../../models/Tienda/Productos.php';

use Core\Controller;
use App\Models\Tienda\Productos;

class ProductosController extends Controller
{
    protected $productosModel;

    public function __construct()
    {
        parent::__construct();
        $this->productosModel = new Productos();
    }

    public function index()
    {
        $busqueda  = trim((string) ($_GET['buscar'] ?? ''));
        $productos = $this->productosModel->buscarProductos($busqueda);

        $this->view('tienda/productos/index', [
            'busqueda'  => $busqueda,
            'productos' => $productos,
            'isTienda'  => true,
            'module'    => 'tienda',
            'pageTitle' => 'Catálogo de Productos',
        ]);
        exit;
    }

    public function ver($id = null)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            header('Location: ' . BASE_URL . '/tienda');
            exit;
        }

        $producto = $this->productosModel->obtenerProductoPorId((int) $id);
        if (!$producto) {
            $_SESSION['flash_error'] = 'El producto solicitado no está disponible.';
            header('Location: ' . BASE_URL . '/tienda');
            exit;
        }

        $this->view('tienda/productos/ver', [
            'producto'  => $producto,
            'isTienda'  => true,
            'module'    => 'tienda',
            'pageTitle' => $producto['nombre'] ?? 'Detalle del Producto',
        ]);
        exit;
    }

    public function nuevo()
    {
        $productos = $this->productosModel->obtenerNuevosProductos(12);

        $this->view('tienda/productos/nuevo', [
            'productos' => $productos,
            'isTienda'  => true,
            'module'    => 'tienda',
            'pageTitle' => 'Nuevos Productos',
        ]);
        exit;
    }
}
