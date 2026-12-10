<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0"><i class="fas fa-shopping-cart text-primary mr-2"></i>Carrito de Compras</h3>
        <?php if (!empty($items)): ?>
            <a href="<?= BASE_URL ?>/tienda" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-arrow-left"></i> Seguir comprando
            </a>
        <?php endif; ?>
    </div>

    <div id="carritoAvisoInline" class="alert alert-warning d-none" role="alert"></div>

    <?php if (empty($items)): ?>
        <div class="card p-5 text-center mb-4">
            <div class="py-4">
                <i class="fas fa-shopping-cart fa-4x text-muted mb-3"></i>
                <h4>Tu carrito está vacío</h4>
                <p class="text-muted mb-4">Explora nuestros productos disponibles y agrégalos a tu carrito para realizar tu compra.</p>
                <a href="<?= BASE_URL ?>/tienda" class="btn btn-primary">
                    <i class="fas fa-store"></i> Explorar productos
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="row">
            <!-- Columna izquierda: Lista de productos -->
            <div class="col-lg-8 mb-4">
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-2">
                        <h5 class="mb-0 font-weight-bold text-dark">
                            Productos seleccionados (<span id="header-total-productos"><?= (int) $totalItems ?></span>)
                        </h5>
                        <span class="text-muted small">Precios y stock validados en tiempo real</span>
                    </div>

                    <div id="listaCarritoItems">
                        <?php foreach ($items as $item): ?>
                            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between border-bottom py-3 js-carrito-row"
                                data-id="<?= (int) $item['producto_id'] ?>"
                                data-precio="<?= htmlspecialchars((string) $item['precio'], ENT_QUOTES, 'UTF-8') ?>"
                                data-stock="<?= (int) $item['stock'] ?>">
                                <div class="d-flex align-items-center mb-3 mb-md-0" style="min-width: 0; flex: 1;">
                                    <img src="<?= htmlspecialchars($item['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="mr-3"
                                        style="width: 76px; height: 76px; object-fit: cover; border-radius: 8px; border: 1px solid #e2e8f0; flex-shrink: 0;">
                                    <div style="min-width: 0;">
                                        <?php if (!empty($item['categoria_nombre'])): ?>
                                            <span class="badge mb-1"
                                                style="background-color: #e0f2fe; color: #1e3a5f; font-weight: 600; border-radius: 999px; padding: 0.25rem 0.6rem;">
                                                <?= htmlspecialchars($item['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        <?php endif; ?>
                                        <h6 class="mb-1 text-dark font-weight-bold"><?= htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8') ?></h6>
                                        <div class="text-primary font-weight-bold small">S/ <?= number_format((float) $item['precio'], 2) ?> c/u</div>
                                        <small class="text-muted">Stock disponible: <?= (int) $item['stock'] ?></small>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between justify-content-md-end">
                                    <div class="input-group input-group-sm mr-3" style="width: 120px;">
                                        <div class="input-group-prepend">
                                            <button type="button" class="btn btn-outline-secondary js-carrito-menos" title="Disminuir">-</button>
                                        </div>
                                        <input type="number"
                                            class="form-control text-center js-carrito-cantidad"
                                            value="<?= (int) $item['cantidad'] ?>"
                                            min="1"
                                            max="<?= (int) $item['stock'] ?>">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary js-carrito-mas" title="Aumentar">+</button>
                                        </div>
                                    </div>

                                    <div class="text-right mr-3" style="min-width: 95px;">
                                        <small class="text-muted d-block">Subtotal</small>
                                        <strong class="text-dark js-carrito-subtotal">S/ <?= number_format((float) $item['subtotal'], 2) ?></strong>
                                    </div>

                                    <a href="<?= BASE_URL ?>/tienda/carrito/eliminar/<?= (int) $item['producto_id'] ?>"
                                        class="btn btn-outline-danger btn-sm js-carrito-eliminar"
                                        title="Quitar producto">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Columna derecha: Resumen de compra y opciones del pedido -->
            <div class="col-lg-4">
                <div class="card p-3">
                    <h5 class="mb-3 font-weight-bold text-dark border-bottom pb-2">Resumen de compra</h5>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Cantidad de artículos:</span>
                        <strong id="resumen-total-productos"><?= (int) $totalItems ?></strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal de productos:</span>
                        <strong id="resumen-subtotal-productos">S/ <?= number_format((float) $totalPagar, 2) ?></strong>
                    </div>

                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Envío:</span>
                        <span class="text-success font-weight-bold">Gratis (S/ 0.00)</span>
                    </div>

                    <div class="text-right mb-2">
                        <small class="text-muted font-italic">(IGV incluido)</small>
                    </div>

                    <hr class="mt-2 mb-3">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="h6 mb-0 font-weight-bold">Total a pagar:</span>
                        <span class="h4 text-primary font-weight-bold mb-0" id="resumen-total-pagar">S/ <?= number_format((float) $totalPagar, 2) ?></span>
                    </div>

                    <form action="<?= BASE_URL ?>/tienda/carrito/finalizar" method="post">
                        <div class="form-group">
                            <label for="tipo_comprobante" class="font-weight-bold small">Tipo de Comprobante :</label>
                            <select name="tipo_comprobante" id="tipo_comprobante" class="form-control form-control-sm" required>
                                <?php foreach ($tiposComprobante as $tipo): ?>
                                    <option value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="modalidad_entrega" class="font-weight-bold small">Modalidad de Entrega :</label>
                            <select name="modalidad_entrega" id="modalidad_entrega" class="form-control form-control-sm" required>
                                <?php foreach ($modalidadesEntrega as $modalidad): ?>
                                    <option value="<?= htmlspecialchars($modalidad, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($modalidad, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group d-none" id="grupoDireccionEntrega">
                            <label for="direccion_entrega" class="font-weight-bold small">Dirección / Referencia de entrega :</label>
                            <input type="text"
                                name="direccion_entrega"
                                id="direccion_entrega"
                                class="form-control form-control-sm"
                                maxlength="250"
                                placeholder="Ej. Av. Principal 123, frente al parque...">
                        </div>

                        <div class="form-group">
                            <label for="metodo_pago" class="font-weight-bold small">Método de Pago :</label>
                            <select name="metodo_pago" id="metodo_pago" class="form-control form-control-sm" required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($metodosPago as $metodo): ?>
                                    <option value="<?= htmlspecialchars($metodo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($metodo, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="nota_pedido" class="font-weight-bold small">Nota del pedido <span class="text-muted font-weight-normal">(opcional)</span> :</label>
                            <textarea name="nota_pedido"
                                id="nota_pedido"
                                class="form-control form-control-sm"
                                rows="2"
                                maxlength="250"
                                placeholder="Indicaciones adicionales para tu pedido..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-success btn-block btn-lg mt-3">
                            <i class="fas fa-receipt"></i> Completar compra y emitir recibo
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="<?= BASE_URL ?>/tienda" class="d-block text-primary small mb-2">Seguir comprando</a>
                        <a href="<?= BASE_URL ?>/tienda/carrito/vaciar"
                            class="d-block text-danger small"
                            onclick="return confirm('¿Estás seguro de vaciar todo el carrito?');"
                            data-sigi-confirm>Vaciar carrito</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Sección: También te puede interesar -->
    <?php if (!empty($recomendados)): ?>
        <div class="mt-4">
            <h5 class="mb-3 font-weight-bold text-dark">También te puede interesar</h5>
            <div class="row">
                <?php foreach ($recomendados as $rec): ?>
                    <div class="col-6 col-md-3 mb-3">
                        <div class="card h-100">
                            <img src="<?= htmlspecialchars($rec['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($rec['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                class="card-img-top"
                                style="height: 120px; object-fit: cover;">
                            <div class="card-body p-3 d-flex flex-column">
                                <h6 class="card-title mb-1 text-dark" style="font-size: 0.9rem;">
                                    <?= htmlspecialchars($rec['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </h6>
                                <p class="text-primary font-weight-bold mb-2 mt-auto">
                                    S/ <?= number_format((float) $rec['precio_venta'], 2) ?>
                                </p>
                                <button type="button"
                                    class="btn btn-outline-primary btn-sm btn-block js-agregar-rapido"
                                    data-id="<?= (int) $rec['id'] ?>">
                                    <i class="fas fa-cart-plus"></i> Agregar
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    (function() {
        const aviso = document.getElementById('carritoAvisoInline');
        const selectModalidad = document.getElementById('modalidad_entrega');
        const grupoDireccion = document.getElementById('grupoDireccionEntrega');
        const inputDireccion = document.getElementById('direccion_entrega');

        function toggleDireccionEntrega() {
            if (!selectModalidad || !grupoDireccion || !inputDireccion) return;
            if (selectModalidad.value === 'Envío a domicilio') {
                grupoDireccion.classList.remove('d-none');
                inputDireccion.required = true;
            } else {
                grupoDireccion.classList.add('d-none');
                inputDireccion.required = false;
                inputDireccion.value = '';
            }
        }

        if (selectModalidad) {
            selectModalidad.addEventListener('change', toggleDireccionEntrega);
            toggleDireccionEntrega();
        }

        function mostrarAviso(msg) {
            if (!aviso) return;
            if (!msg) {
                aviso.classList.add('d-none');
                return;
            }
            aviso.textContent = msg;
            aviso.classList.remove('d-none');
        }

        function actualizarResumen(totalItems, totalPagarFmt) {
            const headerProdEl = document.getElementById('header-total-productos');
            const totalProdEl = document.getElementById('resumen-total-productos');
            const subtotalProdEl = document.getElementById('resumen-subtotal-productos');
            const totalPagarEl = document.getElementById('resumen-total-pagar');
            const badgeEl = document.getElementById('carrito-badge');

            if (headerProdEl && typeof totalItems !== 'undefined') headerProdEl.textContent = totalItems;
            if (totalProdEl && typeof totalItems !== 'undefined') totalProdEl.textContent = totalItems;
            if (subtotalProdEl && totalPagarFmt) subtotalProdEl.textContent = totalPagarFmt;
            if (totalPagarEl && totalPagarFmt) totalPagarEl.textContent = totalPagarFmt;
            if (badgeEl && typeof totalItems !== 'undefined') badgeEl.textContent = totalItems;
        }

        function sincronizarCantidad(row, nuevaCantidad) {
            const productoId = row.dataset.id;
            const maxStock = parseInt(row.dataset.stock || '1', 10) || 1;
            const input = row.querySelector('.js-carrito-cantidad');
            const subtotalEl = row.querySelector('.js-carrito-subtotal');

            if (nuevaCantidad < 1) nuevaCantidad = 1;
            if (nuevaCantidad > maxStock) {
                nuevaCantidad = maxStock;
                mostrarAviso('La cantidad máxima disponible para este producto es ' + maxStock + '.');
            } else {
                mostrarAviso('');
            }

            input.value = String(nuevaCantidad);

            const body = new URLSearchParams();
            body.append('producto_id', String(productoId));
            body.append('cantidad', String(nuevaCantidad));

            fetch('<?= BASE_URL ?>/tienda/carrito/actualizar', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body.toString()
            })
            .then(function(res) {
                return res.json();
            })
            .then(function(data) {
                if (data.removed) {
                    window.location.reload();
                    return;
                }
                if (typeof data.cantidad !== 'undefined') {
                    input.value = String(data.cantidad);
                }
                if (subtotalEl && data.subtotal_fmt) {
                    subtotalEl.textContent = data.subtotal_fmt;
                }
                actualizarResumen(data.total_items, data.total_pagar_fmt);
                if (data.message) {
                    mostrarAviso(data.message);
                }
            })
            .catch(function() {
                mostrarAviso('No se pudo actualizar la cantidad. Intenta nuevamente.');
            });
        }

        document.addEventListener('click', function(e) {
            const btnMenos = e.target.closest('.js-carrito-menos');
            if (btnMenos) {
                const row = btnMenos.closest('.js-carrito-row');
                const input = row ? row.querySelector('.js-carrito-cantidad') : null;
                if (row && input) {
                    const actual = parseInt(input.value || '1', 10) || 1;
                    sincronizarCantidad(row, Math.max(1, actual - 1));
                }
                return;
            }

            const btnMas = e.target.closest('.js-carrito-mas');
            if (btnMas) {
                const row = btnMas.closest('.js-carrito-row');
                const input = row ? row.querySelector('.js-carrito-cantidad') : null;
                if (row && input) {
                    const actual = parseInt(input.value || '1', 10) || 1;
                    sincronizarCantidad(row, actual + 1);
                }
                return;
            }

            const btnRapido = e.target.closest('.js-agregar-rapido');
            if (btnRapido) {
                const prodId = parseInt(btnRapido.dataset.id || '0', 10) || 0;
                if (prodId <= 0) return;

                btnRapido.disabled = true;
                const body = new URLSearchParams();
                body.append('producto_id', String(prodId));
                body.append('cantidad', '1');

                fetch('<?= BASE_URL ?>/tienda/carrito/agregar', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body.toString()
                })
                .then(function(res) {
                    return res.json();
                })
                .then(function(data) {
                    if (data.ok) {
                        window.location.reload();
                    } else {
                        btnRapido.disabled = false;
                        mostrarAviso(data.message || 'No se pudo agregar el producto.');
                    }
                })
                .catch(function() {
                    btnRapido.disabled = false;
                    mostrarAviso('Error al agregar el producto.');
                });
            }
        });

        document.addEventListener('change', function(e) {
            if (!e.target.classList.contains('js-carrito-cantidad')) return;
            const row = e.target.closest('.js-carrito-row');
            if (!row) return;
            const val = parseInt(e.target.value || '1', 10) || 1;
            sincronizarCantidad(row, val);
        });
    })();
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
