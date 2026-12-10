<?php require __DIR__ . '/../../layouts/header.php'; ?>
<div class = "card p-3">
    <h3>Registrar Nuevo Producto</h3>
    <form action="<?= BASE_URL ?>/admin/productos/guardar" method="post" enctype="multipart/form-data">
        <div class="row">
            <div class="col-md-4 form-group">
                <label for="">Categoría :</label>
                <select name="categoria" id="categoria" class="form-control" required>
                    <?php foreach($categorias as $categoria): ?>
                        <option value="<?= $categoria['id'] ?>"><?= htmlspecialchars($categoria['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 form-group">
                <label for="codigo">Código :</label>
                <input type="text" name="codigo" id="codigo" class="form-control" maxlength="50" required>
            </div>
            <div class="col-md-3 form-group">
                <label for="nombre">Nombre :</label>
                <input type="text" name="nombre" id="nombre" class="form-control" maxlength="150" required>
            </div>
            <div class="col-md-8 form-group">
                <label for="descripcion">Descripción :</label>
                <textarea name="descripcion" id="descripcion" class="form-control" maxlength="500" rows="3" required></textarea>
            </div>
            <div class="col-md-2 form-group">
                <label for="precio">Precio :</label>
                <input type="number" name="precio" id="precio" class="form-control" min="0" step="0.01" required>
            </div>
            <div class="col-md-2 form-group">
                <label for="stock">Stock :</label>
                <input type="number" name="stock" id="stock" class="form-control" value="1" required>
            </div>
            <div class="col-md-4 form-group">
                <label for="imagen">Imagen del Producto :</label>
                <input type="file" name="imagen" id="imagen" class="form-control-file" accept="image/jpeg,image/png,image/webp">
                <small class="text-muted d-block mt-1">JPG, PNG o WEBP (máx. 2 MB)</small>
                <div class="mt-2">
                    <img id="previewImagenProducto" src="" alt="Vista previa" class="img-thumbnail d-none" style="width: 96px; height: 96px; object-fit: cover;">
                </div>
            </div>
        </div>
        <div class="form-group mt-3 text-center">
            <button class="btn btn-danger" type="button"><i class="fas fa-times"></i> Cancelar</button>
            <button class="btn btn-info" type="reset"><i class="fas fa-trash"></i> Limpiar</button>
            <button class="btn btn-success" type="submit"><i class="fas fa-save"></i> Guardar</button>
        </div>
    </form>
</div>
<script>
    (function() {
        const input = document.getElementById('imagen');
        const preview = document.getElementById('previewImagenProducto');
        if (!input || !preview) return;

        input.addEventListener('change', function() {
            const archivo = this.files && this.files[0] ? this.files[0] : null;
            if (!archivo) {
                preview.src = '';
                preview.classList.add('d-none');
                return;
            }
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
            };
            reader.readAsDataURL(archivo);
        });
    })();
</script>
<?php require __DIR__ . '/../../layouts/footer.php'; ?>