<?php

namespace App\Controllers;

include_once __DIR__ . '/../models/Admin/Usuarios.php';
include_once __DIR__ . '/../helpers/PerfilHelper.php';

use Core\Auth;
use Core\Controller;
use App\Models\Admin\Usuarios;
use App\Helpers\PerfilHelper;

class PerfilController extends Controller
{
    protected $usuariosModel;

    public function __construct()
    {
        parent::__construct();
        $this->usuariosModel = new Usuarios();
    }

    private function obtenerUsuarioSesion(): array
    {
        if (!Auth::user() || empty($_SESSION['user_id'])) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $userId = (int) $_SESSION['user_id'];
        $usuario = $this->usuariosModel->ver($userId);

        if (!$usuario || (int) ($usuario['activo'] ?? 0) !== 1) {
            Auth::logout();
            Auth::start();
            $_SESSION['flash_error'] = 'Tu cuenta se encuentra eliminada o inactiva';
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        return $usuario;
    }

    public function index()
    {
        $usuario = $this->obtenerUsuarioSesion();
        $esAdmin = Auth::esAdmin();
        $userId  = (int) $_SESSION['user_id'];
        $nombreCompleto = trim(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellidos'] ?? ''));

        $this->view('perfil/index', [
            'isAdmin'       => $esAdmin,
            'isTienda'      => !$esAdmin,
            'module'        => $esAdmin ? 'admin' : 'tienda',
            'pageTitle'     => 'Mi Perfil',
            'usuario'       => $usuario,
            'fotoPerfilUrl' => PerfilHelper::obtenerUrlFoto($userId),
            'iniciales'     => PerfilHelper::obtenerIniciales($nombreCompleto),
        ]);
    }

    private function procesarFotoPerfil(int $userId): ?string
    {
        if (!isset($_FILES['foto_perfil']) || $_FILES['foto_perfil']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $archivo = $_FILES['foto_perfil'];

        if ((int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return 'No se pudo subir la foto. Verifica que pese máximo 2 MB.';
        }

        if ((int) ($archivo['size'] ?? 0) > 2 * 1024 * 1024) {
            return 'La foto de perfil no debe superar los 2 MB.';
        }

        $tmpPath = (string) ($archivo['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return 'El archivo de imagen no es válido.';
        }

        $infoImagen = @getimagesize($tmpPath);
        if ($infoImagen === false || empty($infoImagen[2])) {
            return 'El archivo seleccionado no es una imagen válida.';
        }

        $mapaTipos = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];

        $tipo = (int) $infoImagen[2];
        if (!isset($mapaTipos[$tipo])) {
            return 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.';
        }

        $ext = $mapaTipos[$tipo];
        $directorio = PerfilHelper::directorioPerfiles();

        if (!is_dir($directorio) && !@mkdir($directorio, 0755, true)) {
            return 'No se pudo preparar la carpeta para guardar la foto.';
        }

        PerfilHelper::eliminarFotosAnteriores($userId);

        $destino = $directorio . DIRECTORY_SEPARATOR . "usuario_{$userId}.{$ext}";
        if (!@move_uploaded_file($tmpPath, $destino)) {
            return 'Error al guardar la foto de perfil en el servidor.';
        }

        return null;
    }

    public function actualizar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/perfil');
            exit;
        }

        $usuario = $this->obtenerUsuarioSesion();
        $userId  = (int) $_SESSION['user_id'];

        $nombre    = trim((string) ($_POST['nombre'] ?? ''));
        $apellidos = trim((string) ($_POST['apellidos'] ?? ''));
        $telefono  = trim((string) ($_POST['telefono'] ?? ''));
        $correo    = trim((string) ($_POST['correo'] ?? ''));

        if ($nombre === '' || $apellidos === '' || $correo === '') {
            $_SESSION['flash_error'] = 'Los campos Nombres, Apellidos y Correo Electrónico son obligatorios.';
            header('Location: ' . BASE_URL . '/perfil');
            exit;
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Ingresa un correo electrónico válido.';
            header('Location: ' . BASE_URL . '/perfil');
            exit;
        }

        if ($this->usuariosModel->existeEmailEnOtroUsuario($correo, $userId)) {
            $_SESSION['flash_error'] = 'El correo electrónico ingresado ya está registrado por otro usuario.';
            header('Location: ' . BASE_URL . '/perfil');
            exit;
        }

        $errorFoto = $this->procesarFotoPerfil($userId);
        if ($errorFoto !== null) {
            $_SESSION['flash_error'] = $errorFoto;
            header('Location: ' . BASE_URL . '/perfil');
            exit;
        }

        $actualizado = $this->usuariosModel->actualizarPerfil($userId, [
            'nombre'    => $nombre,
            'apellidos' => $apellidos,
            'telefono'  => $telefono,
            'correo'    => $correo,
        ]);

        if (!$actualizado) {
            $_SESSION['flash_error'] = 'No se pudo actualizar tu perfil. Intenta nuevamente.';
            header('Location: ' . BASE_URL . '/perfil');
            exit;
        }

        $nombreCompleto = trim($nombre . ' ' . $apellidos);
        $_SESSION['user_name']      = $nombreCompleto;
        $_SESSION['sigi_user_name'] = $nombreCompleto;
        $_SESSION['user_email']     = $correo;

        $_SESSION['flash_success'] = 'Tu perfil ha sido actualizado correctamente.';
        header('Location: ' . BASE_URL . '/perfil');
        exit;
    }
}
