<?php

namespace App\Controllers\Tienda;

include_once __DIR__ . '/../../models/Tienda/Productos.php';
include_once __DIR__ . '/../../models/Admin/Ventas.php';
include_once __DIR__ . '/../../models/Admin/Usuarios.php';

use Core\Auth;
use Core\Controller;
use App\Models\Tienda\Productos;
use App\Models\Admin\Ventas;
use App\Models\Admin\Usuarios;

class CarritoController extends Controller
{
    protected $productosModel;
    protected $ventasModel;
    protected $usuariosModel;

    private const METODOS_PAGO = ['Efectivo', 'Yape', 'Plin', 'Tarjeta', 'Transferencia'];
    private const TIPOS_COMPROBANTE = ['Boleta de Venta', 'Recibo Simple', 'Factura'];
    private const MODALIDADES_ENTREGA = ['Recojo en tienda', 'Envío a domicilio'];

    public function __construct()
    {
        parent::__construct();
        $this->productosModel = new Productos();
        $this->ventasModel    = new Ventas();
        $this->usuariosModel  = new Usuarios();
    }

    private function esPeticionJson(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $xhr    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return stripos($accept, 'application/json') !== false || strtolower($xhr) === 'xmlhttprequest';
    }

    private function responderJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function resolverImagenUrl(?string $urlImagen): string
    {
        $fallback = BASE_URL . '/assets/images/media/sm-1.jpg';
        if (empty($urlImagen)) {
            return $fallback;
        }
        $raw = trim($urlImagen);
        if (strpos($raw, 'http') === 0) {
            return $raw;
        }
        $rel = ltrim($raw, '/');
        if (is_file(__DIR__ . '/../../../public/' . $rel)) {
            return BASE_URL . '/' . $rel;
        }
        return $fallback;
    }

    private function totalItemsEnSesion(): int
    {
        $total = 0;
        foreach (($_SESSION['carrito'] ?? []) as $item) {
            $total += (int) ($item['cantidad'] ?? 0);
        }
        return $total;
    }

    private function sincronizarCarritoConBD(): array
    {
        $carrito = $_SESSION['carrito'] ?? [];
        if (!is_array($carrito) || empty($carrito)) {
            $_SESSION['carrito'] = [];
            return ['items' => [], 'total_items' => 0, 'total_pagar' => 0.0];
        }

        $productosBD = $this->productosModel->obtenerProductosPorIds(array_keys($carrito));
        $nuevoCarrito = [];
        $items        = [];
        $totalItems   = 0;
        $totalPagar   = 0.0;

        foreach ($carrito as $pid => $item) {
            $pid = (int) $pid;
            if (!isset($productosBD[$pid])) {
                continue;
            }

            $prod  = $productosBD[$pid];
            $stock = (int) $prod['stock_actual'];
            if ($stock <= 0) {
                continue;
            }

            $cantidad = max(1, (int) ($item['cantidad'] ?? 1));
            if ($cantidad > $stock) {
                $cantidad = $stock;
            }

            $precio    = (float) $prod['precio_venta'];
            $subtotal  = round($precio * $cantidad, 2);
            $imagenUrl = $this->resolverImagenUrl($prod['url_imagen'] ?? null);

            $nuevoCarrito[$pid] = [
                'producto_id' => $pid,
                'nombre'      => $prod['nombre'],
                'precio'      => $precio,
                'cantidad'    => $cantidad,
                'imagen'      => $imagenUrl,
                'stock'       => $stock,
            ];

            $items[] = [
                'producto_id'      => $pid,
                'nombre'           => $prod['nombre'],
                'categoria_nombre' => $prod['categoria_nombre'] ?? '',
                'precio'           => $precio,
                'cantidad'         => $cantidad,
                'stock'            => $stock,
                'subtotal'         => $subtotal,
                'imagen'           => $imagenUrl,
            ];

            $totalItems += $cantidad;
            $totalPagar += $subtotal;
        }

        $_SESSION['carrito'] = $nuevoCarrito;

        return [
            'items'       => $items,
            'total_items' => $totalItems,
            'total_pagar' => round($totalPagar, 2),
        ];
    }

    public function index()
    {
        $datos = $this->sincronizarCarritoConBD();
        $idsEnCarrito = array_keys($_SESSION['carrito'] ?? []);
        $recomendadosRaw = $this->productosModel->obtenerRecomendados($idsEnCarrito, 4);
        $recomendados = [];

        foreach ($recomendadosRaw as $rec) {
            $rec['imagen'] = $this->resolverImagenUrl($rec['url_imagen'] ?? null);
            $recomendados[] = $rec;
        }

        $this->view('tienda/carrito', [
            'items'              => $datos['items'],
            'totalItems'         => $datos['total_items'],
            'totalPagar'         => $datos['total_pagar'],
            'recomendados'       => $recomendados,
            'metodosPago'        => self::METODOS_PAGO,
            'tiposComprobante'   => self::TIPOS_COMPROBANTE,
            'modalidadesEntrega' => self::MODALIDADES_ENTREGA,
            'isTienda'           => true,
            'pageTitle'          => 'Carrito de Compras',
            'module'             => 'tienda',
        ]);
    }

    public function agregar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $productoId = (int) ($_POST['producto_id'] ?? 0);
        $cantidad   = max(1, (int) ($_POST['cantidad'] ?? 1));

        if ($productoId <= 0) {
            if ($this->esPeticionJson()) {
                $this->responderJson([
                    'ok'          => false,
                    'message'     => 'Producto inválido.',
                    'total_items' => $this->totalItemsEnSesion(),
                ], 400);
            }
            $_SESSION['flash_error'] = 'Producto inválido.';
            header('Location: ' . BASE_URL . '/tienda');
            exit;
        }

        $producto = $this->productosModel->obtenerProductoParaCarrito($productoId);
        if (!$producto) {
            if ($this->esPeticionJson()) {
                $this->responderJson([
                    'ok'          => false,
                    'message'     => 'El producto no está disponible.',
                    'total_items' => $this->totalItemsEnSesion(),
                ], 404);
            }
            $_SESSION['flash_error'] = 'El producto no está disponible.';
            header('Location: ' . BASE_URL . '/tienda');
            exit;
        }

        $stockActual = (int) $producto['stock_actual'];
        if ($stockActual <= 0) {
            if ($this->esPeticionJson()) {
                $this->responderJson([
                    'ok'          => false,
                    'message'     => 'Este producto no tiene stock disponible.',
                    'total_items' => $this->totalItemsEnSesion(),
                ], 400);
            }
            $_SESSION['flash_error'] = 'Este producto no tiene stock disponible.';
            header('Location: ' . BASE_URL . '/tienda');
            exit;
        }

        if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        $cantidadActual = (int) ($_SESSION['carrito'][$productoId]['cantidad'] ?? 0);
        $nuevaCantidad  = $cantidadActual + $cantidad;

        if ($nuevaCantidad > $stockActual) {
            $mensaje = 'Solo hay ' . $stockActual . ' unidades disponibles de "' . $producto['nombre'] . '".';
            if ($this->esPeticionJson()) {
                $this->responderJson([
                    'ok'          => false,
                    'message'     => $mensaje,
                    'total_items' => $this->totalItemsEnSesion(),
                ], 400);
            }
            $_SESSION['flash_error'] = $mensaje;
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $_SESSION['carrito'][$productoId] = [
            'producto_id' => $productoId,
            'nombre'      => $producto['nombre'],
            'precio'      => (float) $producto['precio_venta'],
            'cantidad'    => $nuevaCantidad,
            'imagen'      => $this->resolverImagenUrl($producto['url_imagen'] ?? null),
            'stock'       => $stockActual,
        ];

        $totalItems = $this->totalItemsEnSesion();

        if ($this->esPeticionJson()) {
            $this->responderJson([
                'ok'          => true,
                'message'     => 'Producto agregado al carrito',
                'total_items' => $totalItems,
            ]);
        }

        $_SESSION['flash_success'] = 'Producto agregado al carrito';
        header('Location: ' . BASE_URL . '/tienda/carrito');
        exit;
    }

    public function actualizar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $productoId = (int) ($_POST['producto_id'] ?? 0);
        $cantidad   = (int) ($_POST['cantidad'] ?? 1);

        if ($productoId <= 0 || empty($_SESSION['carrito'][$productoId])) {
            if ($this->esPeticionJson()) {
                $datos = $this->sincronizarCarritoConBD();
                $this->responderJson([
                    'ok'          => false,
                    'message'     => 'Producto no encontrado en el carrito.',
                    'total_items' => $datos['total_items'],
                ], 404);
            }
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        if ($cantidad <= 0) {
            unset($_SESSION['carrito'][$productoId]);
            $datos = $this->sincronizarCarritoConBD();
            if ($this->esPeticionJson()) {
                $this->responderJson([
                    'ok'              => true,
                    'removed'         => true,
                    'total_items'     => $datos['total_items'],
                    'total_pagar'     => $datos['total_pagar'],
                    'total_pagar_fmt' => 'S/ ' . number_format($datos['total_pagar'], 2),
                ]);
            }
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $producto = $this->productosModel->obtenerProductoParaCarrito($productoId);
        if (!$producto || (int) $producto['stock_actual'] <= 0) {
            unset($_SESSION['carrito'][$productoId]);
            $datos = $this->sincronizarCarritoConBD();
            if ($this->esPeticionJson()) {
                $this->responderJson([
                    'ok'              => false,
                    'removed'         => true,
                    'message'         => 'El producto ya no tiene stock disponible.',
                    'total_items'     => $datos['total_items'],
                    'total_pagar'     => $datos['total_pagar'],
                    'total_pagar_fmt' => 'S/ ' . number_format($datos['total_pagar'], 2),
                ], 400);
            }
            $_SESSION['flash_error'] = 'El producto ya no tiene stock disponible.';
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $stockActual = (int) $producto['stock_actual'];
        $mensaje     = null;
        if ($cantidad > $stockActual) {
            $cantidad = $stockActual;
            $mensaje  = 'Cantidad ajustada al stock disponible (' . $stockActual . ').';
        }

        $precio = (float) $producto['precio_venta'];
        $_SESSION['carrito'][$productoId]['cantidad'] = $cantidad;
        $_SESSION['carrito'][$productoId]['precio']   = $precio;
        $_SESSION['carrito'][$productoId]['stock']    = $stockActual;

        $datos    = $this->sincronizarCarritoConBD();
        $subtotal = round($precio * $cantidad, 2);

        if ($this->esPeticionJson()) {
            $this->responderJson([
                'ok'              => true,
                'message'         => $mensaje,
                'cantidad'        => $cantidad,
                'stock'           => $stockActual,
                'subtotal'        => $subtotal,
                'subtotal_fmt'    => 'S/ ' . number_format($subtotal, 2),
                'total_items'     => $datos['total_items'],
                'total_pagar'     => $datos['total_pagar'],
                'total_pagar_fmt' => 'S/ ' . number_format($datos['total_pagar'], 2),
            ]);
        }

        if ($mensaje !== null) {
            $_SESSION['flash_error'] = $mensaje;
        }
        header('Location: ' . BASE_URL . '/tienda/carrito');
        exit;
    }

    public function eliminar($id = null)
    {
        $productoId = $id !== null ? (int) $id : (int) ($_POST['producto_id'] ?? 0);
        if ($productoId > 0) {
            unset($_SESSION['carrito'][$productoId]);
        }

        $datos = $this->sincronizarCarritoConBD();

        if ($this->esPeticionJson()) {
            $this->responderJson([
                'ok'              => true,
                'total_items'     => $datos['total_items'],
                'total_pagar'     => $datos['total_pagar'],
                'total_pagar_fmt' => 'S/ ' . number_format($datos['total_pagar'], 2),
            ]);
        }

        $_SESSION['flash_success'] = 'Producto eliminado del carrito.';
        header('Location: ' . BASE_URL . '/tienda/carrito');
        exit;
    }

    public function vaciar()
    {
        unset($_SESSION['carrito']);
        $_SESSION['flash_success'] = 'Se vació tu carrito de compras.';
        header('Location: ' . BASE_URL . '/tienda/carrito');
        exit;
    }

    public function finalizar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        if (!Auth::user() || empty($_SESSION['user_id'])) {
            $_SESSION['flash_error'] = 'Inicia sesión para completar tu compra';
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $datos = $this->sincronizarCarritoConBD();
        if (empty($datos['items'])) {
            $_SESSION['flash_error'] = 'Tu carrito está vacío o los productos ya no tienen stock.';
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $tipoComprobante  = trim((string) ($_POST['tipo_comprobante'] ?? 'Boleta de Venta'));
        $modalidadEntrega = trim((string) ($_POST['modalidad_entrega'] ?? 'Recojo en tienda'));
        $direccionEntrega = trim((string) ($_POST['direccion_entrega'] ?? ''));
        $metodoPago       = trim((string) ($_POST['metodo_pago'] ?? ''));
        $notaPedido       = trim((string) ($_POST['nota_pedido'] ?? ''));

        if (!in_array($tipoComprobante, self::TIPOS_COMPROBANTE, true)) {
            $tipoComprobante = 'Boleta de Venta';
        }

        if (!in_array($modalidadEntrega, self::MODALIDADES_ENTREGA, true)) {
            $modalidadEntrega = 'Recojo en tienda';
        }

        if ($modalidadEntrega === 'Envío a domicilio' && $direccionEntrega === '') {
            $_SESSION['flash_error'] = 'Ingresa la dirección o referencia para el envío a domicilio.';
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        if (!in_array($metodoPago, self::METODOS_PAGO, true)) {
            $_SESSION['flash_error'] = 'Selecciona un método de pago válido.';
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $userId = (int) $_SESSION['user_id'];
        $resultado = $this->ventasModel->registrarDesdeCarrito(
            $userId,
            $metodoPago,
            $_SESSION['carrito']
        );

        if (empty($resultado['ok'])) {
            $_SESSION['flash_error'] = $resultado['error'] ?? 'No se pudo procesar tu compra.';
            header('Location: ' . BASE_URL . '/tienda/carrito');
            exit;
        }

        $cliente = $this->usuariosModel->ver($userId);
        $nombreCliente = trim((string) (($cliente['nombre'] ?? '') . ' ' . ($cliente['apellidos'] ?? '')));
        if ($nombreCliente === '') {
            $nombreCliente = (string) ($_SESSION['user_name'] ?? 'Cliente');
        }

        $_SESSION['ultimo_recibo'] = [
            'venta_id'          => (int) $resultado['venta_id'],
            'numero_recibo'     => str_pad((string) $resultado['venta_id'], 6, '0', STR_PAD_LEFT),
            'fecha_hora'        => date('d/m/Y H:i:s'),
            'tipo_comprobante'  => $tipoComprobante,
            'modalidad_entrega' => $modalidadEntrega,
            'direccion_entrega' => $modalidadEntrega === 'Envío a domicilio' ? $direccionEntrega : '',
            'metodo_pago'       => $metodoPago,
            'nota_pedido'       => $notaPedido,
            'cliente' => [
                'nombre_completo' => $nombreCliente,
                'correo'          => (string) ($cliente['correo'] ?? ($_SESSION['user_email'] ?? '')),
                'telefono'        => (string) ($cliente['telefono'] ?? ''),
            ],
            'items'    => $resultado['items'],
            'subtotal' => (float) $resultado['total'],
            'envio'    => 0.0,
            'total'    => (float) $resultado['total'],
        ];

        unset($_SESSION['carrito']);

        header('Location: ' . BASE_URL . '/tienda/recibo');
        exit;
    }

    public function exito()
    {
        header('Location: ' . BASE_URL . '/tienda/recibo');
        exit;
    }
}
