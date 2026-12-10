<?php require __DIR__ . '/../layouts/header.php'; ?>
<?php
$rolNombre = $usuario['rol_nombre'] ?? (($usuario['rol'] ?? 0) == 1 ? 'Administrador' : (($usuario['rol'] ?? 0) == 2 ? 'Cliente' : 'Usuario'));
$estadoTexto = ((int) ($usuario['activo'] ?? 0) === 1) ? 'Activo' : 'Inactivo';
$volverUrl = !empty($isAdmin) ? BASE_URL . '/admin' : BASE_URL . '/tienda';
?>
<style>
    .perfil-avatar-circulo {
        width: 190px;
        height: 190px;
        border-radius: 50%;
        border: 4px solid #e2e8f0;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.10);
        overflow: hidden;
        margin: 0 auto;
        cursor: pointer;
        background-color: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .perfil-avatar-circulo:hover {
        transform: scale(1.03);
        box-shadow: 0 10px 24px rgba(37, 99, 235, 0.18);
        border-color: #93c5fd;
    }

    .perfil-avatar-img {
        width: 190px;
        height: 190px;
        border-radius: 50%;
        object-fit: cover;
        display: block;
    }

    @media (min-width: 768px) {
        .perfil-col-izquierda {
            border-right: 1px solid #e2e8f0;
        }
    }
</style>

<div class="row justify-content-center my-3">
    <div class="col-md-11 col-lg-10">
        <div class="card p-4">
            <form action="<?= BASE_URL ?>/perfil/actualizar" method="post" enctype="multipart/form-data">
                <div class="row align-items-center">
                    <!-- Columna izquierda: Foto de perfil -->
                    <div class="col-md-4 text-center perfil-col-izquierda mb-4 mb-md-0 pr-md-4">
                        <div id="avatarWrapperPerfil"
                            class="perfil-avatar-circulo"
                            title="Clic para ver foto"
                            data-toggle="tooltip"
                            data-placement="top">
                            <img id="previewFotoPerfil"
                                src="<?= !empty($fotoPerfilUrl) ? htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8') : '' ?>"
                                alt="Foto de perfil"
                                class="perfil-avatar-img <?= empty($fotoPerfilUrl) ? 'd-none' : '' ?>">
                            <div id="avatarDefaultPerfil"
                                class="<?= !empty($fotoPerfilUrl) ? 'd-none' : '' ?>"
                                style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #1e3a5f;">
                                <?php if (!empty($iniciales)): ?>
                                    <span style="font-size: 3.2rem; font-weight: 700; line-height: 1;"><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php else: ?>
                                    <i class="fas fa-user fa-4x text-muted"></i>
                                <?php endif; ?>
                            </div>
                        </div>

                        <input type="file"
                            name="foto_perfil"
                            id="foto_perfil"
                            class="d-none"
                            accept="image/jpeg,image/png,image/webp">

                        <div class="d-flex justify-content-center flex-wrap mt-3">
                            <button type="button" id="btnSubirFoto" class="btn btn-outline-primary btn-sm mr-2 mb-1">
                                <i class="fas fa-camera"></i> Cambiar foto
                            </button>
                            <button type="button" id="btnVerFoto" class="btn btn-outline-secondary btn-sm mb-1">
                                <i class="fas fa-eye"></i> Ver foto
                            </button>
                        </div>
                    </div>

                    <!-- Columna derecha: Datos del perfil -->
                    <div class="col-md-8 pl-md-4">
                        <h3 class="mb-3">Mi Perfil</h3>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="nombre">Nombres :</label>
                                <input type="text" class="form-control" name="nombre" id="nombre" maxlength="40" value="<?= htmlspecialchars($usuario['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="apellidos">Apellidos :</label>
                                <input type="text" class="form-control" name="apellidos" id="apellidos" maxlength="80" value="<?= htmlspecialchars($usuario['apellidos'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="telefono">Teléfono :</label>
                                <input type="text" class="form-control" name="telefono" id="telefono" maxlength="20" value="<?= htmlspecialchars($usuario['telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="correo">Correo Electrónico :</label>
                                <input type="email" class="form-control" name="correo" id="correo" maxlength="150" value="<?= htmlspecialchars($usuario['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="rol">Rol :</label>
                                <input type="text" class="form-control" id="rol" value="<?= htmlspecialchars($rolNombre, ENT_QUOTES, 'UTF-8') ?>" readonly disabled>
                            </div>
                            <div class="col-md-6 form-group">
                                <label for="estado">Estado :</label>
                                <input type="text" class="form-control" id="estado" value="<?= htmlspecialchars($estadoTexto, ENT_QUOTES, 'UTF-8') ?>" readonly disabled>
                            </div>
                        </div>

                        <div class="form-group mt-3 mb-0 d-flex justify-content-end">
                            <a class="btn btn-danger mr-2" href="<?= $volverUrl ?>"><i class="fas fa-times"></i> Volver</a>
                            <button class="btn btn-success" type="submit"><i class="fas fa-save"></i> Guardar cambios</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ver Foto en Grande -->
<div class="modal fade" id="modalVerFotoPerfil" tabindex="-1" role="dialog" aria-labelledby="modalVerFotoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalVerFotoLabel">Foto de perfil</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <img id="modalFotoPerfilGrande"
                    src="<?= !empty($fotoPerfilUrl) ? htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8') : '' ?>"
                    alt="Foto de perfil"
                    class="img-fluid rounded <?= empty($fotoPerfilUrl) ? 'd-none' : '' ?>"
                    style="max-height: 70vh; object-fit: contain;">
                <div id="modalAvatarDefault" class="py-4 <?= !empty($fotoPerfilUrl) ? 'd-none' : '' ?>">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                        style="width: 140px; height: 140px; background-color: #f1f5f9; border: 3px solid #e2e8f0; color: #1e3a5f;">
                        <?php if (!empty($iniciales)): ?>
                            <span style="font-size: 2.8rem; font-weight: 700;"><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php else: ?>
                            <i class="fas fa-user fa-4x text-muted"></i>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted mb-0">Aún no has subido una foto de perfil.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        const inputFoto = document.getElementById('foto_perfil');
        const btnSubir = document.getElementById('btnSubirFoto');
        const btnVer = document.getElementById('btnVerFoto');
        const wrapper = document.getElementById('avatarWrapperPerfil');
        const preview = document.getElementById('previewFotoPerfil');
        const fallback = document.getElementById('avatarDefaultPerfil');
        const modalImg = document.getElementById('modalFotoPerfilGrande');
        const modalFallback = document.getElementById('modalAvatarDefault');

        if (!inputFoto || !btnSubir || !wrapper) return;

        function abrirModalFoto() {
            if (window.jQuery) {
                window.jQuery('#modalVerFotoPerfil').modal('show');
            }
        }

        btnSubir.addEventListener('click', function() {
            inputFoto.click();
        });

        wrapper.addEventListener('click', abrirModalFoto);
        if (btnVer) {
            btnVer.addEventListener('click', abrirModalFoto);
        }

        inputFoto.addEventListener('change', function() {
            const archivo = this.files && this.files[0] ? this.files[0] : null;
            if (!archivo) return;

            const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
            if (!tiposPermitidos.includes(archivo.type)) {
                alert('Formato no permitido. Selecciona una imagen JPG, PNG o WEBP.');
                this.value = '';
                return;
            }

            if (archivo.size > 2 * 1024 * 1024) {
                alert('La imagen no debe superar los 2 MB.');
                this.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
                if (fallback) fallback.classList.add('d-none');

                if (modalImg) {
                    modalImg.src = e.target.result;
                    modalImg.classList.remove('d-none');
                }
                if (modalFallback) modalFallback.classList.add('d-none');
            };
            reader.readAsDataURL(archivo);
        });
    })();
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
