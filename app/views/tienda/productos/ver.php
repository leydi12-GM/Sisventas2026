<?php require __DIR__ . '/../../layouts/header.php'; ?>
<?php
use App\Models\Tienda\Productos;

$imagenUrl = Productos::resolverUrlImagen($producto['url_imagen'] ?? null);
$stockActual = (int) ($producto['stock_actual'] ?? 0);
$precioFormateado = 'S/ ' . number_format((float) ($producto['precio_venta'] ?? 0), 2);
$descripcion = !empty($producto['descripcion']) ? (string) $producto['descripcion'] : 'Sin descripción disponible.';
?>

<div class="container my-4">
    <div class="card p-4 sigi-producto-detalle-card">
        <div class="row align-items-center">
            <!-- Columna izquierda: Imagen grande y nítida -->
            <div class="col-md-5 mb-4 mb-md-0 text-center">
                <div class="sigi-detalle-img-wrap">
                    <img src="<?= htmlspecialchars($imagenUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        class="img-fluid">
                </div>
            </div>

            <!-- Columna derecha: Información y acciones -->
            <div class="col-md-7 pl-md-4">
                <div class="mb-2">
                    <span class="sigi-cat-pill">
                        <?= htmlspecialchars($producto['categoria_nombre'] ?? 'General', ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <h2 class="font-weight-bold text-dark mb-1">
                    <?= htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </h2>
                <p class="text-muted small mb-3">
                    Código: <strong><?= htmlspecialchars($producto['codigo_sku'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                </p>

                <p class="text-muted mb-4" style="white-space: pre-line;">
                    <?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="d-flex align-items-center justify-content-between p-3 rounded mb-3" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                    <div>
                        <small class="text-muted d-block">Precio unitario</small>
                        <span class="h3 text-primary font-weight-bold mb-0"><?= htmlspecialchars($precioFormateado, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="text-right">
                        <small class="text-muted d-block">Disponibilidad</small>
                        <?php if ($stockActual > 0): ?>
                            <span class="badge badge-success px-2 py-1">Stock: <?= $stockActual ?> unidades</span>
                        <?php else: ?>
                            <span class="badge badge-danger px-2 py-1">Agotado</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($stockActual > 0): ?>
                    <div class="form-group mb-4">
                        <label for="detalleCantidad" class="font-weight-bold small text-muted d-block mb-1">Cantidad:</label>
                        <div class="input-group" style="max-width: 160px;">
                            <div class="input-group-prepend">
                                <button class="btn btn-outline-secondary" type="button" id="btnDetalleMenos">-</button>
                            </div>
                            <input type="number"
                                id="detalleCantidad"
                                class="form-control text-center"
                                value="1"
                                min="1"
                                max="<?= $stockActual ?>">
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button" id="btnDetalleMas">+</button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-wrap align-items-center">
                    <?php if ($stockActual > 0): ?>
                        <button type="button"
                            id="btnDetalleAgregarCarrito"
                            class="btn btn-primary btn-lg mr-2 mb-2"
                            data-id="<?= (int) $producto['id'] ?>"
                            data-max="<?= $stockActual ?>">
                            <i class="fas fa-shopping-cart"></i> Agregar al carrito
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary btn-lg mr-2 mb-2" disabled>
                            <i class="fas fa-ban"></i> Sin stock
                        </button>
                    <?php endif; ?>

                    <a href="<?= BASE_URL ?>/tienda" class="btn btn-outline-secondary btn-lg mb-2">
                        <i class="fas fa-arrow-left"></i> Volver a la tienda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($stockActual > 0): ?>
<script>
    (function() {
        const inputCant = document.getElementById('detalleCantidad');
        const btnMenos = document.getElementById('btnDetalleMenos');
        const btnMas = document.getElementById('btnDetalleMas');
        const btnAgregar = document.getElementById('btnDetalleAgregarCarrito');
        const maxStock = <?= $stockActual ?>;

        if (!inputCant || !btnAgregar) return;

        function clampCantidad(val) {
            let num = parseInt(val || '1', 10) || 1;
            if (num < 1) num = 1;
            if (num > maxStock) num = maxStock;
            return num;
        }

        if (btnMenos) {
            btnMenos.addEventListener('click', function() {
                inputCant.value = String(clampCantidad(parseInt(inputCant.value, 10) - 1));
            });
        }

        if (btnMas) {
            btnMas.addEventListener('click', function() {
                inputCant.value = String(clampCantidad(parseInt(inputCant.value, 10) + 1));
            });
        }

        inputCant.addEventListener('change', function() {
            inputCant.value = String(clampCantidad(inputCant.value));
        });

        btnAgregar.addEventListener('click', function() {
            const productoId = parseInt(btnAgregar.dataset.id || '0', 10) || 0;
            const cantidad = clampCantidad(inputCant.value);
            inputCant.value = String(cantidad);

            if (productoId > 0 && window.SIGI_CARRITO) {
                window.SIGI_CARRITO.agregar(productoId, cantidad);
            }
        });
    })();
</script>
<?php endif; ?>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>
