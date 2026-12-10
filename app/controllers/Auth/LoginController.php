<?php

namespace App\Controllers\Auth;

include_once __DIR__ . '/../../models/Admin/Usuarios.php';
include_once __DIR__ . '/../../utils/Mailer.php';

use Core\Controller;
use App\Models\Admin\Usuarios;
use App\Utils\Mailer;
use PDO;

class LoginController extends Controller
{
    protected $usuariosModel;

    public function __construct()
    {
        parent::__construct();
        $this->usuariosModel = new Usuarios();
    }

    private function sanitizeBackUrl(?string $back): string
    {
        $back = trim((string) $back);
        if ($back === '' || $back[0] !== '/' || strpos($back, '//') === 0) {
            return \Core\Auth::esAdmin() ? '/admin' : '/tienda';
        }
        return $back;
    }

    /* Formulario */
    public function index()
    {
        $this->view('auth/login', [
            'datosSistema' => [],
            'pageTitle'    => 'Iniciar Sesión',
            'module'       => 'auth'
        ]);
    }

    /* POST credenciales */
    public function acceder()
    {
        $correo = $_POST['correo'] ?? '';
        $pass   = $_POST['password'] ?? '';

        $db = (new \Core\Model())->getDB();

        $sql = "SELECT * FROM usuarios WHERE email = :correo LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([':correo' => $correo]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($pass, $user['password_hash'])) {
            if ((int) ($user['activo'] ?? 0) !== 1) {
                $_SESSION['flash_error'] = 'Tu cuenta se encuentra eliminada o inactiva';
                header('Location: ' . BASE_URL . '/login');
                exit;
            }

            $llave = bin2hex(random_bytes(5));
            $token = password_hash($llave, PASSWORD_DEFAULT);

            $sql = "INSERT INTO sesiones (usuario_id, token, ip_address, user_agent, fecha_expiracion) VALUES (?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $user['id'],
                $llave,
                $_SERVER['REMOTE_ADDR'],
                $_SERVER['HTTP_USER_AGENT'],
                date('Y-m-d H:i:s', strtotime('+4 hour'))
            ]);

            $user['id_session'] = $db->lastInsertId();
            $user['token']      = $token;

            \Core\Auth::login($user);
            $_SESSION['sigi_user_name'] = trim(($user['nombre'] ?? '') . ' ' . ($user['apellidos'] ?? ''));
            $_SESSION['user_email']     = $user['email'] ?? '';

            $sql = "SELECT rol_id FROM usuarios WHERE id = ? ORDER BY rol_id DESC";
            $stmt = $db->prepare($sql);
            $stmt->execute([$user['id']]);
            $_SESSION['permisos_usuario'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($user['rol_id'] == 1) {
                header('Location: ' . BASE_URL . '/admin');
            } elseif ($user['rol_id'] == 2) {
                header('Location: ' . BASE_URL . '/tienda');
            }

            exit;
        }

        header('Location: ' . BASE_URL . '/login?error=1');
        exit;
    }

    public function salir()
    {
        \Core\Auth::logout();
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    private function limpiarSesionRecuperar(): void
    {
        unset($_SESSION['recuperar']);
    }

    private function isLocalhost(): bool
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
        return stripos(BASE_URL, 'localhost') !== false
            || stripos(BASE_URL, '127.0.0.1') !== false
            || strpos($host, 'localhost') !== false
            || strpos($host, '127.0.0.1') !== false;
    }

    private function validarEstadoRecuperacion(bool $requerirVerificado = false): array
    {
        $rec = $_SESSION['recuperar'] ?? null;
        if (!is_array($rec) || empty($rec['user_id']) || empty($rec['expira_en'])) {
            $this->limpiarSesionRecuperar();
            $_SESSION['flash_error'] = $requerirVerificado
                ? 'Debes verificar el código de recuperación antes de restablecer tu contraseña.'
                : 'No hay una solicitud de recuperación activa. Ingresa tu correo.';
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        if (time() > (int) $rec['expira_en']) {
            $this->limpiarSesionRecuperar();
            $_SESSION['flash_error'] = 'El código de verificación ha expirado (máximo 10 minutos). Solicita uno nuevo.';
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        if ($requerirVerificado && (($rec['verificado'] ?? false) !== true)) {
            $this->limpiarSesionRecuperar();
            $_SESSION['flash_error'] = 'Debes validar el código de recuperación antes de cambiar tu contraseña.';
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        return $rec;
    }

    public function recuperar()
    {
        $this->view('auth/recuperar', [
            'datosSistema' => [],
            'pageTitle'    => 'Recuperar contraseña'
        ]);
    }

    public function resetPassword()
    {
        if (!\Core\Auth::user()) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $back    = $this->sanitizeBackUrl($_GET['back'] ?? '');
        $dataRaw = trim((string) ($_GET['data'] ?? ''));
        $id_user = base64_decode($dataRaw, true);

        if ($id_user === false || !is_numeric($id_user)) {
            $_SESSION['flash_error'] = 'Error, usuario inválido.';
            header('Location: ' . BASE_URL . $back);
            exit;
        }

        $user = $this->usuariosModel->ver((int) $id_user);
        if (!$user) {
            $_SESSION['flash_error'] = 'Error, fallo al buscar usuario.';
            header('Location: ' . BASE_URL . $back);
            exit;
        }

        // Token de 24 caracteres (cabe en VARCHAR(30))
        $token = bin2hex(random_bytes(12));
        $okTok = $this->usuariosModel->setResetToken((int) $user['id'], $token);
        if (!$okTok) {
            $_SESSION['flash_error'] = 'No se pudo generar el token de recuperación.';
            header('Location: ' . BASE_URL . $back);
            exit;
        }

        $this->view('auth/restablecer', [
            'datosSistema' => [],
            'token'        => $token,
            'data'         => base64_encode((string) $user['id']),
            'back'         => $back,
            'usuario'      => $user,
            'pageTitle'    => 'Cambiar contraseña'
        ]);
    }

    public function enviarRecuperacion()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Ingrese un correo electrónico válido.';
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        $user = $this->usuariosModel->findByEmail($email);
        if (!$user) {
            $_SESSION['flash_error'] = 'No se encontró ninguna cuenta registrada con ese correo';
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        $codigo = (string) random_int(100000, 999999);
        $nombre = trim((string) (($user['nombre'] ?? '') . ' ' . ($user['apellidos'] ?? '')));
        $nombreEsc = htmlspecialchars($nombre !== '' ? $nombre : 'Usuario', ENT_QUOTES, 'UTF-8');

        $html = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;color:#222;">'
              . '<h2 style="color:#062758;margin-bottom:12px;">Recuperación de contraseña - SIGI VENTAS</h2>'
              . '<p>Hola <strong>' . $nombreEsc . '</strong>,</p>'
              . '<p>Tu código de verificación de 6 dígitos es:</p>'
              . '<div style="font-size:28px;font-weight:bold;letter-spacing:6px;background:#f4f6f9;padding:14px 20px;text-align:center;border-radius:8px;margin:16px 0;color:#062758;">'
              . htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8')
              . '</div>'
              . '<p>Este código expirará en <strong>10 minutos</strong>. Si no solicitaste este cambio, ignora este mensaje.</p>'
              . '</div>';

        $envio = Mailer::send(
            (string) $user['correo'],
            $nombre !== '' ? $nombre : (string) $user['correo'],
            'Código de recuperación de contraseña - SIGI VENTAS',
            $html
        );

        $_SESSION['recuperar'] = [
            'user_id'    => (int) $user['id'],
            'email'      => (string) $user['correo'],
            'codigo'     => $codigo,
            'expira_en'  => time() + 600,
            'verificado' => false,
            'modo_local' => false,
        ];

        if (!empty($envio['ok'])) {
            $_SESSION['flash_success'] = 'Te enviamos un código de verificación de 6 dígitos a tu correo.';
        } elseif ($this->isLocalhost()) {
            $_SESSION['recuperar']['modo_local'] = true;
        } else {
            $this->limpiarSesionRecuperar();
            $_SESSION['flash_error'] = 'No se pudo enviar el correo de verificación. Intenta nuevamente más tarde.';
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        header('Location: ' . BASE_URL . '/verificarCodigo');
        exit;
    }

    public function verificarCodigo()
    {
        $rec = $this->validarEstadoRecuperacion(false);

        $this->view('auth/verificar_codigo', [
            'datosSistema' => [],
            'email'        => (string) ($rec['email'] ?? ''),
            'codigoLocal'  => !empty($rec['modo_local']) ? (string) ($rec['codigo'] ?? '') : '',
            'pageTitle'    => 'Verificar código'
        ]);
    }

    public function validarCodigo()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/verificarCodigo');
            exit;
        }

        $rec = $this->validarEstadoRecuperacion(false);
        $codigoIngresado = trim((string) ($_POST['codigo'] ?? ''));
        $codigoGuardado  = (string) ($rec['codigo'] ?? '');

        if ($codigoIngresado === '' || $codigoGuardado === '' || !hash_equals($codigoGuardado, $codigoIngresado)) {
            $_SESSION['flash_error'] = 'El código ingresado es incorrecto. Verifica e intenta nuevamente.';
            header('Location: ' . BASE_URL . '/verificarCodigo');
            exit;
        }

        $_SESSION['recuperar']['verificado'] = true;
        unset($_SESSION['recuperar']['codigo'], $_SESSION['recuperar']['modo_local']);

        $_SESSION['flash_success'] = 'Código verificado correctamente. Ingresa tu nueva contraseña.';
        header('Location: ' . BASE_URL . '/restablecer');
        exit;
    }

    public function restablecer()
    {
        $rec = $this->validarEstadoRecuperacion(true);

        $user = $this->usuariosModel->ver((int) $rec['user_id']);
        if (!$user || (int) ($user['activo'] ?? 0) !== 1) {
            $this->limpiarSesionRecuperar();
            $_SESSION['flash_error'] = 'No se encontró una cuenta activa para restablecer la contraseña.';
            header('Location: ' . BASE_URL . '/recuperar');
            exit;
        }

        $this->view('auth/restablecer', [
            'datosSistema' => [],
            'usuario'      => $user,
            'pageTitle'    => 'Nueva contraseña'
        ]);
    }

    public function guardarNuevaPassword()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/restablecer');
            exit;
        }

        $rec = $this->validarEstadoRecuperacion(true);

        $pass1 = (string) ($_POST['password'] ?? '');
        $pass2 = (string) ($_POST['password_confirm'] ?? '');

        if (trim($pass1) === '' || trim($pass2) === '') {
            $_SESSION['flash_error'] = 'Ingresa y confirma tu nueva contraseña.';
            header('Location: ' . BASE_URL . '/restablecer');
            exit;
        }

        if ($pass1 !== $pass2) {
            $_SESSION['flash_error'] = 'Las contraseñas no coinciden.';
            header('Location: ' . BASE_URL . '/restablecer');
            exit;
        }

        $hash = password_hash($pass1, PASSWORD_DEFAULT);
        $actualizado = $this->usuariosModel->updatePassword((int) $rec['user_id'], $hash);

        if (!$actualizado) {
            $_SESSION['flash_error'] = 'Error al actualizar la contraseña.';
            header('Location: ' . BASE_URL . '/restablecer');
            exit;
        }

        $this->limpiarSesionRecuperar();
        $_SESSION['flash_success'] = 'Contraseña actualizada correctamente. Ya puedes iniciar sesión';
        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}
