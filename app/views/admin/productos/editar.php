<?php require  __DIR__ . '/../../layouts/header.php'; ?>
<div class="card p-3">
    <h3>Editar Producto</h3>
    <form action="<?= BASE_URL ?>/admin/productos/actualizar" method="post" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $producto['id'] ?>">
        <div class="row">
            <div class="col-md-4 form-group">
                <label for="categoria">Categoría :</label>
                <select name="categoria" id="categoria" class="form-control">
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= $categoria['id'] ?>" <?php if ($categoria['id'] == $producto['categoria_id']) {
                                                                    echo "selected";
                                                                } ?>><?= $categoria['nombre'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 form-group">
                <label for="codigo">Código :</label>
                <input type="text" class="form-control" name="codigo" id="codigo" maxlength="50" value="<?= htmlspecialchars($producto['codigo_sku']) ?>" required>
            </div>
            <div class="col-md-5 form-group">
                <label for="nombre">Nombre :</label>
                <input type="text" class="form-control" name="nombre" id="nombre" maxlength="150" value="<?= $producto['nombre'] ?>" required>
            </div>
            <div class="col-md-8 form-group">
                <label for="descripcion">Descripción :</label>
                <textarea name="descripcion" id="descripcion" required class="form-control" maxlength="500" rows="3"><?= htmlspecialchars ($producto['descripcion']) ?></textarea>
            </div>
            <div class="col-md-2 form-group">
                <label for="precio">Precio :</label>
                <input type="number" class="form-control" name="precio" id="precio" min="0" step="0.01" value="<?= htmlspecialchars($producto['precio_venta']) ?>" required>
            </div>
            <div class="col-md-2 form-group">
                <label for="stock">Stock :</label>
                <input type="number" class="form-control" name="stock" id="stock" min="1" value="<?= htmlspecialchars($producto['stock_actual']) ?>" required value="1">
            </div>
            <div class="col-md-2 form-group">
                <label for="estado">Estado :</label>
                <select name="estado" id="estado" class="form-control">
                    <option value="1" <?php if ($producto['activo'] == 1) {
                                            echo "selected";
                                        } ?>>Activo</option>
                    <option value="0" <?php if ($producto['activo'] == 0) {
                                            echo "selected";
                                        } ?>>Inactivo</option>
                </select>
            </div>
            <?php
            $imagenActualUrl = '';
            if (!empty($producto['url_imagen'])) {
                $rawUrl = (string) $producto['url_imagen'];
                if (strpos($rawUrl, 'http') === 0) {
                    $imagenActualUrl = $rawUrl;
                } else {
                    $relPath = ltrim($rawUrl, '/');
                    if (is_file(__DIR__ . '/../../../../public/' . $relPath)) {
                        $imagenActualUrl = BASE_URL . '/' . $relPath;
                    }
                }
            }
            ?>
            <div class="col-md-4 form-group">
                <label for="imagen">Imagen Principal :</label>
                <input type="file" name="imagen" id="imagen" class="form-control-file" accept="image/jpeg,image/png,image/webp">
                <small class="text-muted d-block mt-1">Deja vacío para conservar la imagen actual (JPG, PNG o WEBP, máx. 2 MB).</small>
                <div class="mt-2">
                    <img id="previewImagenProducto"
                        src="<?= htmlspecialchars($imagenActualUrl, ENT_QUOTES, 'UTF-8') ?>"
                        alt="Imagen del producto"
                        class="img-thumbnail <?= $imagenActualUrl === '' ? 'd-none' : '' ?>"
                        style="width: 96px; height: 96px; object-fit: cover;">
                    <?php if ($imagenActualUrl === ''): ?>
                        <small id="textoSinImagen" class="text-muted">Sin imagen registrada</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div>
            <a class="btn btn-danger" href="<?= BASE_URL ?>/admin/productos"><i class="fas fa-times"></i> Cancelar</a>
            <button class="btn btn-info" type="reset"><i class="fas fa-trash"></i> Limpiar</button>
            <button class="btn btn-success" type="submit"><i class="fas fa-save"></i> Actualizar</button>
        </div>
    </form>
</div>
<script>
    (function() {
        const input = document.getElementById('imagen');
        const preview = document.getElementById('previewImagenProducto');
        const sinImagen = document.getElementById('textoSinImagen');
        if (!input || !preview) return;

        input.addEventListener('change', function() {
            const archivo = this.files && this.files[0] ? this.files[0] : null;
            if (!archivo) return;

            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
                if (sinImagen) sinImagen.classList.add('d-none');
            };
            reader.readAsDataURL(archivo);
        });
    })();
</script>
<?php require  __DIR__ . '/../../layouts/footer.php'; ?>