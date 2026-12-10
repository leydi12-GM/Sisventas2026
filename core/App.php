<?php

namespace Core;

class App
{
    protected  $module     = 'Tienda';
    protected $controller = 'HomeController';  // controlador por defecto dentro del módulo
    protected  $method     = 'index'; // método por defecto
    protected  $params     = []; //aqui se guardan los parametros que se pasen en la url

    public function __construct()
    {
        date_default_timezone_set('America/Lima');

        // =================================================================
        $segments = $this->parseUrl();   // ej: ['tienda','productos','edit',5]
        
        $authRoutes = [
            'logout'               => 'salir',
            'recuperar'            => 'recuperar',
            'enviarrecuperacion'   => 'enviarRecuperacion',
            'verificarcodigo'      => 'verificarCodigo',
            'validarcodigo'        => 'validarCodigo',
            'restablecer'          => 'restablecer',
            'reestablecer'         => 'restablecer',
            'guardarnuevapassword' => 'guardarNuevaPassword',
            'resetpassword'        => 'resetPassword',
        ];
        if (!empty($segments[0])) {
            $firstSegment = strtolower($segments[0]);
            if (isset($authRoutes[$firstSegment])) {
                $this->module     = 'Auth';
                $this->controller = 'LoginController';
                $this->method     = $authRoutes[$firstSegment];
                require_once __DIR__ . "/../app/controllers/Auth/LoginController.php";
                $class = "App\\Controllers\\Auth\\LoginController";
                $controller = new $class();
                $controller->{$this->method}();
                exit;
            }
        }





        //==================== segmentos automaticos ========================
        if (!empty($segments[0])) {
            // para poder hacer el logo dinamico segun el modulo donde se encuentre
            \Core\Auth::start();
            $_SESSION['modulo_vista'] = $segments[0];
            /* ➊ excepción para login / logout */
            if (in_array(strtolower($segments[0]), ['login', 'logout'])) {
                $this->module     = 'Auth';                // módulo Auth
                $segments[0]      = 'login';               // controlador LoginController
            }
            // resto igual ─ si el nombre es carpeta de módulo, cámbialo
            elseif (is_dir(__DIR__ . '/../app/controllers/' . ucfirst(strtolower($segments[0])))) {
                $this->module = ucfirst(strtolower(array_shift($segments)));
            }
        }
        /* ---------- 1. Módulo ---------- */
        if (
            !empty($segments[0]) &&
            is_dir(__DIR__ . '/../app/controllers/' . ucfirst(strtolower($segments[0])))
        ) {
            $this->module = ucfirst(strtolower(array_shift($segments)));
        }

        /* ---------- 2. Controlador ---------- */
        $useRootController = false;
        if (!empty($segments[0])) {
            $ctrlName = ucfirst($segments[0]) . 'Controller';
            //$ctrlName = ucfirst(strtolower($segments[0])) . 'Controller';
            $ctrlFile = __DIR__ . "/../app/controllers/{$this->module}/{$ctrlName}.php";
            $rootCtrlFile = __DIR__ . "/../app/controllers/{$ctrlName}.php";
            if (file_exists($ctrlFile)) {
                $this->controller = $ctrlName;
                require_once $ctrlFile;
                array_shift($segments);
            } elseif (file_exists($rootCtrlFile)) {
                $this->controller = $ctrlName;
                $useRootController = true;
                require_once $rootCtrlFile;
                array_shift($segments);
            } else {
                return $this->render404("Controlador no encontrado");
            }
        } else {
            // controlador por defecto dentro del módulo
            $ctrlFile = __DIR__ . "/../app/controllers/{$this->module}/HomeController.php";
            require_once $ctrlFile;
        }

        /* ---------- 3. Instancia ---------- */
        $class = $useRootController
            ? "App\\Controllers\\{$this->controller}"
            : "App\\Controllers\\{$this->module}\\{$this->controller}";
        if (!class_exists($class)) {
            return $this->render404("Clase {$class} no existe");
        }
        $this->controller = new $class();

        /* ---------- 4. Método ---------- */
        if (!empty($segments[0]) && method_exists($this->controller, $segments[0])) {
            $this->method = array_shift($segments);
        } elseif (!empty($segments[0])) {
            return $this->render404("Método {$segments[0]} no encontrado");
        }

        /* ---------- 5. Parámetros ---------- */
        $this->params = $segments;

        set_error_handler(function ($severity, $message, $file, $line) {
            error_log("[Error $severity] $message in $file on line $line");
        });
        /* ---------- 6. Ejecutar ---------- */
        return call_user_func_array([$this->controller, $this->method], $this->params);
    }

    /* ------------------------------------ */
    /* Parseo de URL (sin /public)          */
    /* ------------------------------------ */
    private function parseUrl(): array
    {
        if (!empty($_GET['url'])) {
            $route = rtrim($_GET['url'], '/');
        } else {
            $base  = '/'; // ajusta si cambias folder
            $uri   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
            $route = trim(substr($uri, strlen($base)), '/');
        }
        $route = filter_var($route, FILTER_SANITIZE_URL);
        // Aquí agregas la redirección a tienda si está vacío
        if ($route === '' || $route === false) {
            header('Location: ' . BASE_URL . '/tienda');
            exit;
        }
        return $route === '' ? [] : explode('/', $route);
    }

    /* ------------------------------------ */
    private function render404(string $msg)
    {
        http_response_code(404);
        echo "<h1>404</h1><p>{$msg}</p>";
        exit;
    }
}
