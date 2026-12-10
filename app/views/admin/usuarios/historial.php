<?php require __DIR__ . '/../../layouts/header.php'; ?>
<div class="card p-2">
    <h3>Historial de Usuarios</h3>
    <br>
    <div class="d-flex flex-wrap align-items-center mb-2 ml-3">
        <a href="<?= BASE_URL ?>/admin/usuarios" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Volver a Usuarios
        </a>
    </div>
    <table class="table-bordered m-3">
        <thead>
            <tr>
                <th>Nro</th>
                <th>Nombres</th>
                <th>Apellidos</th>
                <th>Correo</th>
                <th>Teléfono</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $contador = 0;
            foreach ($usuarios as $usuario) {
                $contador += 1;
                $rolDisplay = $usuario['rol_nombre'] ?? ($usuario['rol'] == 1 ? 'Administrador' : ($usuario['rol'] == 2 ? 'Vendedor' : 'Rol ' . $usuario['rol']));
            ?>
            <tr>
                <td><?php echo $contador; ?></td>
                <td><?php echo htmlspecialchars($usuario['nombre'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($usuario['apellidos'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($usuario['correo'] ?? ''); ?></td>
                <td><?php echo !empty($usuario['telefono']) ? htmlspecialchars($usuario['telefono']) : '-'; ?></td>
                <td><?php echo htmlspecialchars($rolDisplay); ?></td>
                <td>
                    <span class="badge badge-danger bg-danger text-white">Eliminado</span>
                </td>
                <td>
                    <a class="btn btn-outline-success btn-sm" title="Restaurar" href="<?= BASE_URL ?>/admin/usuarios/restaurar/<?= (int) $usuario['id'] ?>" onclick="return confirm('¿Estás seguro de restaurar este usuario?');" data-sigi-confirm><i class="fas fa-undo"></i> Restaurar</a>
                </td>
            </tr>
            <?php } ?>
            <?php if (empty($usuarios)): ?>
            <tr>
                <td colspan="8" class="text-center text-muted">No hay usuarios eliminados en el historial.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>
