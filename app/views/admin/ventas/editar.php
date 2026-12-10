<?php require __DIR__ . '/../../layouts/header.php'; ?>
<div class="card p-3">
    <h3>Editar Venta</h3>
    <form action="<?= BASE_URL ?>/admin/ventas/actualizar" method="post">
        <input type="hidden" name="id" value="<?= htmlspecialchars($venta['id']) ?>">
        <div class="row">
            <div class="col-md-3 form-group">
                <label for="usuario_id">Cliente :</label>
                <select name="usuario_id" id="usuario_id" class="form-control" required>
                    <?php foreach ($usuarios as $usuario): ?>
                        <option value="<?= $usuario['id'] ?>" <?= ($usuario['id'] == $venta['usuario_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(trim($usuario['nombre'] . ' ' . ($usuario['apellidos'] ?? ''))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="metodo_pago">Método de Pago :</label>
                <?php
                $metodos = ['Efectivo', 'Tarjeta', 'Transferencia', 'Yape', 'Plin'];
                $metodoActual = $venta['metodo_pago'] ?? '';
                if ($metodoActual !== '' && !in_array($metodoActual, $metodos, true)) {
                    $metodos[] = $metodoActual;
                }
                ?>
                <select name="metodo_pago" id="metodo_pago" class="form-control" required>
                    <?php foreach ($metodos as $metodo): ?>
                        <option value="<?= htmlspecialchars($metodo) ?>" <?= ($metodoActual === $metodo) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($metodo) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="total_venta">Total Venta :</label>
                <input type="number" class="form-control" name="total_venta" id="total_venta" min="0" step="0.01" value="<?= htmlspecialchars($venta['total_venta']) ?>" required>
            </div>
            <div class="col-md-3 form-group">
                <label for="estado">Estado :</label>
                <?php $estados = ['Pendiente', 'Pagado', 'Enviado', 'Entregado', 'Cancelado']; ?>
                <select name="estado" id="estado" class="form-control" required>
                    <?php foreach ($estados as $estado): ?>
                        <option value="<?= $estado ?>" <?= (($venta['estado'] ?? '') === $estado) ? 'selected' : '' ?>>
                            <?= $estado ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php if (!empty($detalles)): ?>
            <h5 class="mt-4 mb-2 font-weight-bold text-dark">Detalle de Productos</h5>
            <div class="table-responsive mt-2 mb-4">
                <table class="table table-bordered table-hover align-middle mb-0 w-100">
                    <thead class="thead-light">
                        <tr>
                            <th class="text-left font-weight-bold">Código</th>
                            <th class="text-left font-weight-bold">Producto</th>
                            <th class="text-center font-weight-bold">Cantidad</th>
                            <th class="text-right font-weight-bold">Precio Unitario</th>
                            <th class="text-right font-weight-bold">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detalles as $detalle): ?>
                            <tr>
                                <td class="text-left"><?= htmlspecialchars($detalle['codigo_sku'] ?? '-') ?></td>
                                <td class="text-left"><?= htmlspecialchars($detalle['producto_nombre'] ?? 'Producto #' . $detalle['producto_id']) ?></td>
                                <td class="text-center"><?= (int) $detalle['cantidad'] ?></td>
                                <td class="text-right">S/ <?= number_format((float) $detalle['precio_unitario'], 2) ?></td>
                                <td class="text-right font-weight-bold">S/ <?= number_format((float) $detalle['subtotal'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="4" class="text-right font-weight-bold">Total de la venta:</th>
                            <th class="text-right font-weight-bold text-primary">S/ <?= number_format((float) ($venta['total_venta'] ?? 0), 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>

        <div class="form-group mt-3 text-center">
            <a class="btn btn-danger" href="<?= BASE_URL ?>/admin/ventas"><i class="fas fa-times"></i> Cancelar</a>
            <button class="btn btn-info" type="reset"><i class="fas fa-trash"></i> Limpiar</button>
            <button class="btn btn-success" type="submit"><i class="fas fa-save"></i> Actualizar</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
