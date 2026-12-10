<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$tipoComprobante = (string) ($recibo['tipo_comprobante'] ?? 'Boleta de Venta');
$tipoUpper = function_exists('mb_strtoupper')
    ? mb_strtoupper($tipoComprobante, 'UTF-8')
    : strtoupper($tipoComprobante);
$cliente = is_array($recibo['cliente'] ?? null) ? $recibo['cliente'] : [];
?>
<style>
    .sigi-recibo-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        background-color: #ffffff;
    }

    @media print {
        #page-topbar,
        .topnav,
        .footer,
        .no-print,
        #global-loader {
            display: none !important;
        }

        body,
        .main-content,
        .page-content,
        .container {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            max-width: 100% !important;
        }

        .sigi-recibo-card {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
    }
</style>

<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card p-4 sigi-recibo-card">
                <!-- Encabezado del comprobante -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center border-bottom pb-3 mb-4">
                    <div class="d-flex align-items-center mb-3 mb-md-0">
                        <img src="<?= BASE_URL ?>/img/logo_completo.png" alt="SIGI VENTAS" style="height: 46px; width: auto;" class="mr-3">
                        <div>
                            <h4 class="mb-0 font-weight-bold text-dark">SIGI VENTAS</h4>
                            <small class="text-muted">Comprobante electrónico de compra</small>
                        </div>
                    </div>
                    <div class="text-md-right">
                        <div class="font-weight-bold text-primary" style="font-size: 1.05rem;">
                            <?= htmlspecialchars($tipoUpper, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="h5 font-weight-bold text-dark mb-1">
                            N° <?= htmlspecialchars((string) ($recibo['numero_recibo'] ?? '000001'), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="small text-muted mb-2">
                            Fecha: <?= htmlspecialchars((string) ($recibo['fecha_hora'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <span class="badge badge-success px-3 py-2" style="font-size: 0.8rem;">PAGADO</span>
                    </div>
                </div>

                <!-- Datos del cliente y del pedido -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="p-3 rounded h-100" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                            <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-2">Datos del Cliente</h6>
                            <p class="mb-1 small">
                                <strong>Nombre:</strong> <?= htmlspecialchars((string) ($cliente['nombre_completo'] ?? 'Cliente'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mb-1 small">
                                <strong>Correo:</strong> <?= htmlspecialchars((string) ($cliente['correo'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mb-0 small">
                                <strong>Teléfono:</strong> <?= !empty($cliente['telefono']) ? htmlspecialchars((string) $cliente['telefono'], ENT_QUOTES, 'UTF-8') : '-' ?>
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded h-100" style="background-color: #f8fafc; border: 1px solid #e2e8f0;">
                            <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-2">Datos del Pedido</h6>
                            <p class="mb-1 small">
                                <strong>Método de pago:</strong> <?= htmlspecialchars((string) ($recibo['metodo_pago'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mb-1 small">
                                <strong>Entrega:</strong> <?= htmlspecialchars((string) ($recibo['modalidad_entrega'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <?php if (!empty($recibo['direccion_entrega'])): ?>
                                <p class="mb-1 small">
                                    <strong>Dirección:</strong> <?= htmlspecialchars((string) $recibo['direccion_entrega'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($recibo['nota_pedido'])): ?>
                                <p class="mb-0 small">
                                    <strong>Nota:</strong> <?= htmlspecialchars((string) $recibo['nota_pedido'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tabla de productos comprados -->
                <div class="table-responsive mb-3">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Cantidad</th>
                                <th class="text-right">Precio Unitario</th>
                                <th class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($recibo['items'] ?? []) as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($item['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center"><?= (int) ($item['cantidad'] ?? 0) ?></td>
                                    <td class="text-right">S/ <?= number_format((float) ($item['precio_unitario'] ?? 0), 2) ?></td>
                                    <td class="text-right font-weight-bold">S/ <?= number_format((float) ($item['subtotal'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Totales alineados a la derecha -->
                <div class="row justify-content-end mb-4">
                    <div class="col-md-5">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Subtotal:</span>
                            <strong>S/ <?= number_format((float) ($recibo['subtotal'] ?? 0), 2) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Envío:</span>
                            <span class="text-success font-weight-bold">Gratis</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="h6 mb-0 font-weight-bold">Total Pagado:</span>
                            <span class="h4 text-primary font-weight-bold mb-0">
                                S/ <?= number_format((float) ($recibo['total'] ?? 0), 2) ?>
                            </span>
                        </div>
                        <div class="text-right">
                            <small class="text-muted font-italic">(IGV incluido)</small>
                        </div>
                    </div>
                </div>

                <!-- Mensaje final de agradecimiento -->
                <div class="text-center border-top pt-3">
                    <p class="mb-0 font-weight-bold text-dark">Gracias por tu compra en SIGI VENTAS</p>
                    <small class="text-muted">Conserva este comprobante para cualquier consulta sobre tu pedido.</small>
                </div>
            </div>

            <!-- Botones de acción (ocultos al imprimir) -->
            <div class="text-center mt-4 no-print">
                <button type="button" class="btn btn-primary btn-lg mr-2 mb-2" onclick="window.print();">
                    <i class="fas fa-print"></i> Imprimir / Guardar PDF
                </button>
                <a href="<?= BASE_URL ?>/tienda" class="btn btn-outline-secondary btn-lg mb-2">
                    <i class="fas fa-store"></i> Seguir comprando
                </a>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
