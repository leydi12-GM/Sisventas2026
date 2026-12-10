<?php require __DIR__ . '/../layouts/header.php'; ?>

<div class="container my-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card p-4">
                <div class="text-center mb-4">
                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white"
                            style="width: 72px; height: 72px; font-size: 2rem;">
                            <i class="fas fa-check"></i>
                        </span>
                    </div>
                    <h3 class="text-success font-weight-bold mb-2">¡Compra realizada con éxito!</h3>
                    <p class="text-muted mb-1">
                        Tu pedido <strong>#<?= (int) ($compra['venta_id'] ?? 0) ?></strong> ha sido registrado correctamente.
                    </p>
                    <span class="badge badge-info px-3 py-2">
                        Método de pago: <?= htmlspecialchars((string) ($compra['metodo_pago'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <h5 class="mb-3">Resumen de lo comprado</h5>
                <div class="table-responsive">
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
                            <?php foreach (($compra['items'] ?? []) as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($item['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center"><?= (int) ($item['cantidad'] ?? 0) ?></td>
                                    <td class="text-right">S/ <?= number_format((float) ($item['precio_unitario'] ?? 0), 2) ?></td>
                                    <td class="text-right font-weight-bold">S/ <?= number_format((float) ($item['subtotal'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-right">Total pagado:</th>
                                <th class="text-right text-primary h5 mb-0">S/ <?= number_format((float) ($compra['total'] ?? 0), 2) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="text-center mt-4">
                    <a href="<?= BASE_URL ?>/tienda" class="btn btn-primary btn-lg">
                        <i class="fas fa-store"></i> Volver a la tienda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
