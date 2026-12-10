<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verificar código - SIGI</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <?php
    $datosSistema = isset($datosSistema) && is_array($datosSistema) ? $datosSistema : [];
    // Favicon
    $ruta_favicon = !empty($datosSistema['favicon'])
        ? BASE_URL . '/images/' . $datosSistema['favicon']
        : BASE_URL . '/img/favicon.ico';

    // Logo
    $ruta_logo = !empty($datosSistema['logo'])
        ? BASE_URL . '/images/' . $datosSistema['logo']
        : BASE_URL . '/img/logo_completo.png';

    // Color de fondo seguro
    $rawColor = trim((string) ($datosSistema['color_correo'] ?? ''));
    if ($rawColor === '' || !preg_match('/^#?[0-9A-Fa-f]{3,8}$/', $rawColor)) {
        $rawColor = '#062758'; // fallback
    }
    if ($rawColor[0] !== '#') {
        $rawColor = '#' . $rawColor;
    }
    ?>
    <link rel="icon" type="image/x-icon" href="<?= htmlspecialchars($ruta_favicon) ?>">
    <style>
        body {
            min-height: 100vh;
        }

        .login-container {
            min-height: 100vh;
        }

        .card {
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0, 0, 0, .15);
        }

        .logo {
            width: 200px;
            margin-bottom: 10px;
        }
    </style>
</head>

<body style="background-color: <?= htmlspecialchars($rawColor) ?>;">
    <div class="container d-flex align-items-center justify-content-center login-container">
        <div class="col-md-6 col-lg-6">
            <div class="card p-4">
                <div class="text-center">
                    <img src="<?= htmlspecialchars($ruta_logo) ?>" alt="Logo SIGI" class="logo">
                    <h4 class="mb-2"><?= htmlspecialchars($datosSistema['nombre_corto'] ?? 'SIGI') ?></h4>
                    <p class="text-muted mb-4">Sistema de Gestión Institucional</p>
                    <p class="mb-2">Verificar código de recuperación</p>
                    <?php if (!empty($email)): ?>
                        <p class="text-muted small mb-3">
                            Ingresa el código de 6 dígitos para <strong><?= htmlspecialchars((string) $email) ?></strong>
                        </p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($_SESSION['flash_success'])): ?>
                    <div class="alert alert-success alert-dismissible">
                        <?= $_SESSION['flash_success'] ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <?php unset($_SESSION['flash_success']); ?>
                <?php endif; ?>

                <?php if (!empty($_SESSION['flash_error'])): ?>
                    <div class="alert alert-danger alert-dismissible">
                        <?= $_SESSION['flash_error'] ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <?php unset($_SESSION['flash_error']); ?>
                <?php endif; ?>

                <?php if (!empty($codigoLocal)): ?>
                    <div class="alert alert-info small mb-3" role="alert">
                        Modo de prueba en localhost (SMTP sin configurar): tu código de verificación es
                        <strong class="ml-1"><?= htmlspecialchars((string) $codigoLocal) ?></strong>
                    </div>
                <?php endif; ?>

                <form id="formVerificarCodigo" action="<?= BASE_URL ?>/validarCodigo" method="POST">
                    <div class="form-group">
                        <label for="codigo">Código de verificación (6 dígitos)</label>
                        <input type="text"
                            name="codigo"
                            id="codigo"
                            class="form-control text-center"
                            placeholder="000000"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            autocomplete="one-time-code"
                            required
                            autofocus>
                        <small class="text-muted">El código tiene una validez de 10 minutos.</small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Verificar código</button>
                    <a href="<?= BASE_URL ?>/recuperar" class="btn btn-link btn-block">Volver a intentarlo</a>
                </form>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function() {
            const form = document.getElementById('formVerificarCodigo');
            form.addEventListener('submit', function() {
                const btn = form.querySelector('button[type="submit"]');
                btn.disabled = true;
                btn.textContent = 'Verificando...';
            });
        })();
    </script>
</body>

</html>
