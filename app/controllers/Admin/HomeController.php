<?php

namespace App\Controllers\Admin;

include_once __DIR__ . '/../../models/Admin/Productos.php';
include_once __DIR__ . '/../../models/Admin/Usuarios.php';
include_once __DIR__ . '/../../models/Admin/Ventas.php';

use Core\Controller;
use App\Models\Admin\Productos;
use App\Models\Admin\Usuarios;
use App\Models\Admin\Ventas;

class HomeController extends Controller
{
    protected $productosModel;
    protected $usuariosModel;
    protected $ventasModel;

    public function __construct()
    {
        parent::__construct();
        $this->productosModel = new Productos();
        $this->usuariosModel  = new Usuarios();
        $this->ventasModel    = new Ventas();
    }

    public function index()
    {
        $totalProductos = $this->productosModel->contar();
        $totalClientes  = $this->usuariosModel->contarClientes();
        $totalVentas    = $this->ventasModel->contar();

        $this->view('admin/index', [
            'totalProductos' => $totalProductos,
            'totalClientes'  => $totalClientes,
            'totalVentas'    => $totalVentas,
            'isAdmin'        => true,
            'pageTitle'      => 'Sistema de Administración',
            'module'         => 'admin'
        ]);
    }
}
