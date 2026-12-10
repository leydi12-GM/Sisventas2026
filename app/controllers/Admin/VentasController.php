<?php
namespace App\Controllers\Admin;

include_once __DIR__ . '/../../models/Admin/Ventas.php';
include_once __DIR__ . '/../../models/Admin/Usuarios.php';
include_once __DIR__ . '/../../models/Admin/Productos.php';

use Core\Controller;
use App\Models\Admin\Ventas;
use App\Models\Admin\Usuarios;
use App\Models\Admin\Productos;

class VentasController extends Controller
{
    protected $ventasModel;
    protected $usuariosModel;
    protected $productosModel;

    public function __construct()
    {
        parent::__construct();
        $this->ventasModel    = new Ventas();
        $this->usuariosModel  = new Usuarios();
        $this->productosModel = new Productos();
    }

    public function index()
    {
        $ventas = $this->ventasModel->buscar();

        $this->view('admin/ventas/index', [
            'isAdmin'   => true,
            'ventas'    => $ventas,
            'module'    => 'admin',
            'pageTitle' => 'Ventas'
        ]);
        exit;
    }

    public function nuevo()
    {
        $usuarios  = $this->usuariosModel->buscar();
        $productos = $this->productosModel->buscar();

        $this->view('admin/ventas/nuevo', [
            'isAdmin'   => true,
            'module'    => 'admin',
            'pageTitle' => 'Nueva Venta',
            'usuarios'  => $usuarios,
            'productos' => $productos
        ]);
        exit;
    }

    public function guardar()
    {
        $data = $_POST;

        if (!empty($data['usuario_id']) && !empty($data['metodo_pago']) && !empty($data['estado']) && (isset($data['total_venta']) && $data['total_venta'] !== '' || !empty($data['producto_id']))) {
            $resultado = $this->ventasModel->registrar($data);

            if ($resultado) {
                $_SESSION['flash_success'] = "Venta registrada correctamente.";
                header('Location: ' . BASE_URL . '/admin/ventas');
            } else {
                $_SESSION['flash_error'] = "Error al registrar la venta.";
                header('Location: ' . BASE_URL . '/admin/ventas/nuevo');
            }
        } else {
            $_SESSION['flash_error'] = "Todos los campos obligatorios deben ser completados.";
            header('Location: ' . BASE_URL . '/admin/ventas/nuevo');
        }
        exit;
    }

    public function editar($id)
    {
        $venta = $this->ventasModel->ver((int) $id);
        if (!$venta) {
            $_SESSION['flash_error'] = "Venta no encontrada.";
            header('Location: ' . BASE_URL . '/admin/ventas');
            exit;
        }

        $usuarios = $this->usuariosModel->buscar();
        $detalles = $this->ventasModel->verDetalle((int) $id);

        $this->view('admin/ventas/editar', [
            'isAdmin'   => true,
            'module'    => 'admin',
            'pageTitle' => 'Editar Venta',
            'venta'     => $venta,
            'usuarios'  => $usuarios,
            'detalles'  => $detalles
        ]);
        exit;
    }

    public function actualizar()
    {
        $data = $_POST;

        if (!empty($data['id']) && !empty($data['usuario_id']) && !empty($data['metodo_pago']) && !empty($data['estado']) && isset($data['total_venta']) && $data['total_venta'] !== '') {
            $respuesta = $this->ventasModel->actualizar($data);

            if ($respuesta) {
                $_SESSION['flash_success'] = "Venta actualizada correctamente";
                header('Location: ' . BASE_URL . '/admin/ventas');
                exit;
            } else {
                $_SESSION['flash_error'] = "Error al actualizar la venta";

                $datos_venta = [
                    'id'          => $data['id'],
                    'usuario_id'  => $data['usuario_id'],
                    'total_venta' => $data['total_venta'],
                    'estado'      => $data['estado'],
                    'metodo_pago' => $data['metodo_pago']
                ];
                $usuarios = $this->usuariosModel->buscar();
                $detalles = $this->ventasModel->verDetalle((int) $data['id']);

                $this->view('admin/ventas/editar', [
                    'isAdmin'   => true,
                    'module'    => 'admin',
                    'pageTitle' => 'Editar Venta',
                    'venta'     => $datos_venta,
                    'usuarios'  => $usuarios,
                    'detalles'  => $detalles
                ]);
                exit;
            }
        } else {
            $_SESSION['flash_error'] = "Error: Campos vacíos";

            $datos_venta = [
                'id'          => $data['id'] ?? '',
                'usuario_id'  => $data['usuario_id'] ?? '',
                'total_venta' => $data['total_venta'] ?? '',
                'estado'      => $data['estado'] ?? 'Pendiente',
                'metodo_pago' => $data['metodo_pago'] ?? ''
            ];
            $usuarios = $this->usuariosModel->buscar();
            $detalles = !empty($data['id']) ? $this->ventasModel->verDetalle((int) $data['id']) : [];

            $this->view('admin/ventas/editar', [
                'isAdmin'   => true,
                'module'    => 'admin',
                'pageTitle' => 'Editar Venta',
                'venta'     => $datos_venta,
                'usuarios'  => $usuarios,
                'detalles'  => $detalles
            ]);
            exit;
        }
    }

    public function eliminar($id)
    {
        try {
            $eliminar = $this->ventasModel->eliminar((int) $id);

            if ($eliminar) {
                $_SESSION['flash_success'] = "Venta eliminada correctamente";
            } else {
                $_SESSION['flash_error'] = "Error al eliminar la venta";
            }
        } catch (\PDOException $e) {
            if ($e->getCode() == '23000') {
                $_SESSION['flash_error'] = "No se puede eliminar esta venta porque tiene registros asociados en el sistema.";
            } else {
                $_SESSION['flash_error'] = "Error de base de datos al intentar eliminar la venta.";
            }
        }

        header('Location: ' . BASE_URL . '/admin/ventas');
        exit;
    }
}
