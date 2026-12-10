<?php require __DIR__ . '/../../layouts/header.php'; ?>
<div class="card p-2">
    <h3>Lista de Ventas</h3>
    <br>
    <a href="<?= BASE_URL ?>/admin/ventas/nuevo" class="btn btn-success col-2"> + Nuevo </a>
    <table class="table-bordered m-3">
        <thead>
            <tr>
                <th>Nro</th>
                <th>Cliente</th>
                <th>Método de Pago</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Fecha</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $contador = 0;
            foreach ($ventas as $venta) {
                $contador += 1;
                $badgeClass = 'bg-secondary text-white';
                if ($venta['estado'] === 'Pendiente') {
                    $badgeClass = 'bg-warning text-dark';
                } elseif ($venta['estado'] === 'Pagado' || $venta['estado'] === 'Entregado') {
                    $badgeClass = 'bg-success text-white';
                } elseif ($venta['estado'] === 'Enviado') {
                    $badgeClass = 'bg-info text-white';
                } elseif ($venta['estado'] === 'Cancelado') {
                    $badgeClass = 'bg-danger text-white';
                }
            ?>
            <tr>
                <td><?php echo $contador; ?></td>
                <td><?php echo htmlspecialchars(trim($venta['cliente_nombre'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars($venta['metodo_pago']); ?></td>
                <td>S/ <?php echo number_format((float) $venta['total_venta'], 2); ?></td>
                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($venta['estado']); ?></span></td>
                <td><?php echo htmlspecialchars($venta['fecha_venta']); ?></td>
                <td>
                    <a class="btn btn-outline-primary" title="Editar" href="<?= BASE_URL ?>/admin/ventas/editar/<?= $venta['id'] ?>" onclick="return confirm('¿Estás seguro de editar esta venta?');" data-sigi-confirm ><i class="fa fa-edit"></i></a>
                    <a class="btn btn-outline-danger" title="Eliminar" href="<?= BASE_URL ?>/admin/ventas/eliminar/<?= $venta['id'] ?>" onclick="return confirm('¿Estás seguro de eliminar esta venta?');" data-sigi-confirm ><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            <?php } ?>
            <?php if (empty($ventas)): ?>
            <tr>
                <td colspan="7" class="text-center text-muted">No hay ventas registradas.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
