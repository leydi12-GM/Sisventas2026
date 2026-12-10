<?php
namespace App\Controllers\Admin;


include_once __DIR__ . '/../../models/Admin/Categorias.php';
include_once __DIR__ . '/../../models/Admin/Productos.php';
include_once __DIR__ . '/../../models/Admin/Ventas.php';

use Core\Controller;
use App\Models\Admin\Categorias;
use App\Models\Admin\Productos;
use App\Models\Admin\Ventas;

class ProductosController extends Controller
{
    protected $categoriasModel;//atributo de la clase controller para manejar el modelo Categorias
    protected $productosModel; //atributo de la clase controller para manejar el modelo Productos
    protected $ventasModel; //atributo de la clase controller para manejar el modelo Ventas

    public function __construct(){
        //Inicializar el modelo Categorias y productos para poder usarlo en los metodos de la clase controller
        $this->categoriasModel = new Categorias();
        $this->productosModel = new Productos();
        $this->ventasModel = new Ventas();
    }

    public function index()
    {
        $productos = $this->productosModel->buscar(); //llama al metodo buscar del modelo productos para obtener la lista de productos
        // envia a la vista el modulo actual y el titulo de la pagina
        $this->view('admin/productos/index', [
            'isAdmin'   => true,
            'productos' => $productos,
            'module'    => 'admin',
            'pageTitle' => 'Productos'
        ]);
        exit;
    }
    public function nuevo(){
        // Estas categorias se utilizan  para llenar el select de categorias en la vista de nuevo producto
        $categorias = $this->categoriasModel->categorias_select();
        $this->view('admin/productos/nuevo', [
            'isAdmin'   => true,
            'module'    => 'admin',
            'pageTitle' => 'Nuevo Producto',
            'categorias' => $categorias
        ]);
        exit;
    }

    private function directorioImagenesProductos(): string
    {
        return __DIR__ . '/../../../public/assets/images/productos';
    }

    private function eliminarArchivoImagenProducto(?string $urlRelativa): void
    {
        if (empty($urlRelativa)) {
            return;
        }
        $limpia = ltrim($urlRelativa, '/');
        if (strpos($limpia, 'assets/images/productos/') !== 0) {
            return;
        }
        $rutaFisica = __DIR__ . '/../../../public/' . $limpia;
        if (is_file($rutaFisica)) {
            @unlink($rutaFisica);
        }
    }

    private function validarImagenSubida(): array
    {
        if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'tiene_archivo' => false];
        }

        $archivo = $_FILES['imagen'];
        if ((int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'No se pudo subir la imagen. Verifica que pese máximo 2 MB.'];
        }

        if ((int) ($archivo['size'] ?? 0) > 2 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'La imagen del producto no debe superar los 2 MB.'];
        }

        $tmpPath = (string) ($archivo['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'El archivo de imagen seleccionado no es válido.'];
        }

        $info = @getimagesize($tmpPath);
        if ($info === false || empty($info[2])) {
            return ['ok' => false, 'error' => 'El archivo seleccionado no es una imagen válida.'];
        }

        $mapa = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];

        $tipo = (int) $info[2];
        if (!isset($mapa[$tipo])) {
            return ['ok' => false, 'error' => 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.'];
        }

        return [
            'ok'            => true,
            'tiene_archivo' => true,
            'tmp_name'      => $tmpPath,
            'ext'           => $mapa[$tipo],
        ];
    }

    private function guardarImagenSubida(int $productoId, array $validacion): ?string
    {
        if (empty($validacion['tiene_archivo'])) {
            return null;
        }

        $directorio = $this->directorioImagenesProductos();
        if (!is_dir($directorio) && !@mkdir($directorio, 0755, true)) {
            return 'No se pudo crear la carpeta para guardar la imagen.';
        }

        $nombreArchivo = 'prod_' . $productoId . '_' . time() . '.' . $validacion['ext'];
        $destino       = $directorio . DIRECTORY_SEPARATOR . $nombreArchivo;

        if (!@move_uploaded_file($validacion['tmp_name'], $destino)) {
            return 'Error al guardar la imagen del producto en el servidor.';
        }

        $urlRelativa = 'assets/images/productos/' . $nombreArchivo;
        $anterior    = $this->productosModel->obtenerImagenPrincipal($productoId);
        $guardadoBD  = $this->productosModel->guardarImagenPrincipal($productoId, $urlRelativa);

        if (!$guardadoBD) {
            @unlink($destino);
            return 'No se pudo registrar la imagen en la base de datos.';
        }

        if ($anterior && !empty($anterior['url_imagen']) && $anterior['url_imagen'] !== $urlRelativa) {
            $this->eliminarArchivoImagenProducto($anterior['url_imagen']);
        }

        return null;
    }

    public function guardar(){
       $data = $_POST; //la variable $data contiene los datos enviados desde el formulario
       //Validar los datos recibidos
       if(!empty($data['categoria']) && !empty($data['codigo']) && !empty($data['nombre']) && !empty($data['descripcion']) && isset($data['precio']) && $data['precio'] !== '' && isset($data['stock']) && $data['stock'] !== ''){
        $validacionImagen = $this->validarImagenSubida();
        if (!$validacionImagen['ok']) {
            $_SESSION['flash_error'] = $validacionImagen['error'];
            header('Location: ' . BASE_URL . '/admin/productos/nuevo');
            exit;
        }

        // GUARDAR EL PRODUCTO EN LA BASE DE DATOS
        // LLAMAR AL MODELO DE PRODUCTOS PARA GUARDAR EL PRODUCTO
        $productoId = $this->productosModel->registrar($data);
        if($productoId){
            $errorImagen = $this->guardarImagenSubida((int) $productoId, $validacionImagen);
            if ($errorImagen !== null) {
                $_SESSION['flash_error'] = $errorImagen;
            } else {
                // notificar al usuario que el producto se guardo correctamente
                $_SESSION['flash_success'] = "Producto registrado correctamente.";
            }
            // redireccion a la lista de productos
            header('Location: ' . BASE_URL . '/admin/productos');
        }else{
            // Notificar al usuario que hubo un error al guardar el producto
            $_SESSION['flash_error'] = "Error al registrar el producto.";
            // redireccion a la lista de nuevo producto
            header('Location: ' . BASE_URL . '/admin/productos/nuevo');
        }

       }else {
            $_SESSION['flash_error'] = "Todos los campos obligatorios deben ser completados.";
            header('Location: ' . BASE_URL . '/admin/productos/nuevo');
       }
       exit;
    }

  //metodo editar
    public function editar($id){
        // Estas categorías se utilizan para llenar el selector del formulario.
        $categorias = $this->categoriasModel->categorias_select();
        //buscar un producto por id
        $producto = $this->productosModel->ver($id);
        //var_dump($producto); 
        // Envía a la vista los datos necesarios para renderizar el formulario.
        $this->view('admin/productos/editar', [
            'isAdmin'   => true,
            'module'    => 'admin',
            'pageTitle' => 'editar Producto',
            'categorias' => $categorias,
            'producto' => $producto
        ]);
        exit;
    }

    //metodo actualizar
    public function actualizar(){
        $data = $_POST;
        $productoActual = !empty($data['id']) ? $this->productosModel->ver((int) $data['id']) : null;
        $imagenActual   = $productoActual['url_imagen'] ?? null;

        if(!empty($data['categoria']) && !empty($data['codigo']) && !empty($data['nombre']) && !empty($data['descripcion']) && isset($data['precio']) && $data['precio'] !== '' && isset($data['stock']) && $data['stock'] !== ''){
            $validacionImagen = $this->validarImagenSubida();
            if (!$validacionImagen['ok']) {
                $_SESSION['flash_error'] = $validacionImagen['error'];
                $datos_producto = [
                    'id'=> $data['id'],
                    'categoria_id'=> $data['categoria'],
                    'codigo_sku'=> $data['codigo'],
                    'nombre'=> $data['nombre'],
                    'descripcion'=> $data['descripcion'],
                    'precio_venta'=> $data['precio'],
                    'stock_actual'=> $data['stock'],
                    'activo'=> $data['estado'],
                    'url_imagen'=> $imagenActual
                ];
                $categorias = $this->categoriasModel->categorias_select();
                $this->view('admin/productos/editar', [
                    'isAdmin'   => true,
                    'module'    => 'admin',
                    'pageTitle' => 'Editar Producto',
                    'categorias' => $categorias,
                    'producto' => $datos_producto
                ]);
                exit;
            }

            // actualizar el producto
            $respuesta = $this->productosModel->actualizar($data);
            if($respuesta){
                $errorImagen = $this->guardarImagenSubida((int) $data['id'], $validacionImagen);
                if ($errorImagen !== null) {
                    $_SESSION['flash_error'] = $errorImagen;
                } else {
                    //notificar al usuario que el producto se guardo correctamente
                    $_SESSION['flash_success'] = "Producto actualizado correctamente";
                }
                //redireccion a la lista de productos
                header('Location: ' . BASE_URL . '/admin/productos');
                exit;
            }else{
                //notificar al usuario que hubo un error al guardar el producto
                $_SESSION['flash_error'] = "Error al actualizar el producto";
                //redireccion al formulario de editar con los datos modificados
                $datos_producto = [
                    'id'=> $data['id'],
                    'categoria_id'=> $data['categoria'],
                    'codigo_sku'=> $data['codigo'],
                    'nombre'=> $data['nombre'],
                    'descripcion'=> $data['descripcion'],
                    'precio_venta'=> $data['precio'],
                    'stock_actual'=> $data['stock'],
                    'activo'=> $data['estado'],
                    'url_imagen'=> $imagenActual
                ];
                $categorias = $this->categoriasModel->categorias_select();
                $this->view('admin/productos/editar', [
                    'isAdmin'   => true,
                    'module'    => 'admin',
                    'pageTitle' => 'Editar Producto',
                    'categorias' => $categorias,
                    'producto' => $datos_producto
                ]);
                exit;
            }
        }else{
            $_SESSION['flash_error'] ="Error: Campos vacíos";
            $datos_producto = [
                    'id'=> $data['id'] ?? '',
                    'categoria_id'=> $data['categoria'] ?? '',
                    'codigo_sku'=> $data['codigo'] ?? '',
                    'nombre'=> $data['nombre'] ?? '',
                    'descripcion'=> $data['descripcion'] ?? '',
                    'precio_venta'=> $data['precio'] ?? '',
                    'stock_actual'=> $data['stock'] ?? '',
                    'activo'=> $data['estado'] ?? 1,
                    'url_imagen'=> $imagenActual
                ];
                $categorias = $this->categoriasModel->categorias_select();
                $this->view('admin/productos/editar', [
                    'isAdmin'   => true,
                    'module'    => 'admin',
                    'pageTitle' => 'Editar Producto',
                    'categorias' => $categorias,
                    'producto' => $datos_producto
                ]);
                exit;
        }
    }
    public function eliminar($id){
        $detalle_ventas = $this->ventasModel->ver_detalle_ventas_Id_producto($id);
        if($detalle_ventas){
            $_SESSION['flash_error'] = "No se puede eliminar el producto porque tiene ventas asociadas";
            header('Location: ' . BASE_URL . '/admin/productos');
        }else{
            $imagenes = $this->productosModel->obtenerImagenesProducto((int) $id);
            $eliminar = $this->productosModel->eliminar($id);
            if($eliminar){
                foreach ($imagenes as $img) {
                    $this->eliminarArchivoImagenProducto($img['url_imagen'] ?? null);
                }
                $_SESSION['flash_success'] = "Producto eliminado correctamente";
                header('Location: ' . BASE_URL . '/admin/productos');
            }else{
                $_SESSION['flash_error'] = "Error al eliminar el producto";
                header('Location: ' . BASE_URL . '/admin/productos');
            }
        }
        exit;
    }

}