<?php

namespace App\Controllers\Tienda;

include_once __DIR__ . '/../../models/Tienda/Productos.php';

use Core\Controller;
use App\Models\Tienda\Productos;

class CategoriasController extends Controller
{
    protected $productosModel;

    public function __construct()
    {
        parent::__construct();
        $this->productosModel = new Productos();
    }

    public function index()
    {
        $categoriaId     = !empty($_GET['id']) ? (int) $_GET['id'] : null;
        $categorias      = $this->productosModel->obtenerCategoriasConConteo();
        $categoriaActual = null;
        $productos       = [];

        if ($categoriaId !== null) {
            $categoriaActual = $this->productosModel->obtenerCategoria($categoriaId);
            if ($categoriaActual) {
                $productos = $this->productosModel->obtenerProductosPorCategoria($categoriaId);
            }
        }

        $this->view('tienda/categorias/index', [
            'categorias'      => $categorias,
            'categoriaActual' => $categoriaActual,
            'productos'       => $productos,
            'isTienda'        => true,
            'pageTitle'       => 'Categorías',
            'module'          => 'tienda'
        ]);
    }

    public function ver($id = null)
    {
        if (empty($id)) {
            header('Location: ' . BASE_URL . '/tienda/categorias');
            exit;
        }

        $categoriaId     = (int) $id;
        $categorias      = $this->productosModel->obtenerCategoriasConConteo();
        $categoriaActual = $this->productosModel->obtenerCategoria($categoriaId);

        if (!$categoriaActual) {
            $_SESSION['flash_error'] = 'Categoría no encontrada.';
            header('Location: ' . BASE_URL . '/tienda/categorias');
            exit;
        }

        $productos = $this->productosModel->obtenerProductosPorCategoria($categoriaId);

        $this->view('tienda/categorias/index', [
            'categorias'      => $categorias,
            'categoriaActual' => $categoriaActual,
            'productos'       => $productos,
            'isTienda'        => true,
            'pageTitle'       => $categoriaActual['nombre'],
            'module'          => 'tienda'
        ]);
    }
}

