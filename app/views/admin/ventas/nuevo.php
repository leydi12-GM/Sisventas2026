<?php require __DIR__ . '/../../layouts/header.php'; ?>
<div class="card p-3">
    <h3>Registrar Nueva Venta</h3>
    <form action="<?= BASE_URL ?>/admin/ventas/guardar" method="post">
        <div class="row">
            <div class="col-md-3 form-group">
                <label for="usuario_id">Usuario/Cliente :</label>
                <select name="usuario_id" id="usuario_id" class="form-control" required>
                    <option value="">Seleccione...</option>
                    <?php foreach ($usuarios as $usuario): ?>
                        <option value="<?= $usuario['id'] ?>">
                            <?= htmlspecialchars(trim($usuario['nombre'] . ' ' . ($usuario['apellidos'] ?? ''))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="producto_id">Producto :</label>
                <select name="producto_id" id="producto_id" class="form-control">
                    <option value="" data-precio="0">Seleccione (opcional)...</option>
                    <?php foreach ($productos as $producto): ?>
                        <option value="<?= $producto['id'] ?>" data-precio="<?= htmlspecialchars($producto['precio_venta']) ?>">
                            <?= htmlspecialchars($producto['nombre']) ?> (S/ <?= number_format((float) $producto['precio_venta'], 2) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="cantidad">Cantidad :</label>
                <input type="number" name="cantidad" id="cantidad" class="form-control" min="1" value="1">
            </div>
            <div class="col-md-3 form-group">
                <label for="total_venta">Total Venta :</label>
                <input type="number" name="total_venta" id="total_venta" class="form-control" min="0" step="0.01" required>
            </div>
            <div class="col-md-3 form-group">
                <label for="metodo_pago">Método de Pago :</label>
                <select name="metodo_pago" id="metodo_pago" class="form-control" required>
                    <option value="">Seleccione...</option>
                    <option value="Efectivo">Efectivo</option>
                    <option value="Tarjeta">Tarjeta</option>
                    <option value="Transferencia">Transferencia</option>
                    <option value="Yape">Yape</option>
                    <option value="Plin">Plin</option>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="estado">Estado :</label>
                <select name="estado" id="estado" class="form-control" required>
                    <option value="Pendiente">Pendiente</option>
                    <option value="Pagado">Pagado</option>
                    <option value="Enviado">Enviado</option>
                    <option value="Entregado">Entregado</option>
                    <option value="Cancelado">Cancelado</option>
                </select>
            </div>
        </div>
        <div class="form-group mt-3 text-center">
            <a class="btn btn-danger" href="<?= BASE_URL ?>/admin/ventas"><i class="fas fa-times"></i> Cancelar</a>
            <button class="btn btn-info" type="reset"><i class="fas fa-trash"></i> Limpiar</button>
            <button class="btn btn-success" type="submit"><i class="fas fa-save"></i> Guardar</button>
        </div>
    </form>
</div>

<script>
    (function() {
        const productoSelect = document.getElementById('producto_id');
        const cantidadInput = document.getElementById('cantidad');
        const totalInput = document.getElementById('total_venta');

        function calcularTotal() {
            const option = productoSelect.options[productoSelect.selectedIndex];
            const precio = parseFloat(option ? option.getAttribute('data-precio') : 0) || 0;
            const cantidad = parseInt(cantidadInput.value, 10) || 1;
            if (precio > 0) {
                totalInput.value = (precio * cantidad).toFixed(2);
            }
        }

        productoSelect.addEventListener('change', calcularTotal);
        cantidadInput.addEventListener('input', calcularTotal);
    })();
</script>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
