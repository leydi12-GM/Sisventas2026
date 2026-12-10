<?php require __DIR__ . '/../../layouts/header.php'; ?>

<?php if (!empty($categoriaActual)): ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Categoría: <?= htmlspecialchars($categoriaActual['nombre']) ?></h4>
        <a href="<?= BASE_URL ?>/tienda/categorias" class="btn btn-outline-secondary btn-sm">Todas las categorías</a>
    </div>

    <?php if (!empty($categoriaActual['descripcion'])): ?>
        <p class="text-muted mb-4"><?= htmlspecialchars($categoriaActual['descripcion']) ?></p>
    <?php endif; ?>

    <?php if (!empty($productos)): ?>
        <div class="row">
            <?php foreach ($productos as $producto): ?>
                <?php
                $imagenUrl = \App\Models\Tienda\Productos::resolverUrlImagen($producto['url_imagen'] ?? null);
                $precioFormateado = 'S/ ' . number_format((float) $producto['precio_venta'], 2);
                $stockActual = (int) ($producto['stock_actual'] ?? 0);
                $detalleUrl = BASE_URL . '/tienda/productos/ver/' . (int) $producto['id'];
                ?>
                <div class="col-md-3 mb-4">
                    <div class="card h-100 producto-card">
                        <div class="sigi-card-img-wrap">
                            <a href="<?= $detalleUrl ?>">
                                <img src="<?= htmlspecialchars($imagenUrl, ENT_QUOTES, 'UTF-8') ?>"
                                    class="card-img-top"
                                    alt="<?= htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </a>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2">
                                <span class="sigi-cat-pill">
                                    <?= htmlspecialchars($producto['categoria_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>

                            <h5 class="card-title">
                                <a href="<?= $detalleUrl ?>" class="text-dark text-decoration-none">
                                    <?= htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h5>
                            <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($producto['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>

                            <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
                                <span class="h5 text-primary font-weight-bold mb-0"><?= htmlspecialchars($precioFormateado, ENT_QUOTES, 'UTF-8') ?></span>
                                <small class="text-muted">Stock: <?= $stockActual ?></small>
                            </div>

                            <a href="<?= $detalleUrl ?>" class="btn btn-outline-primary btn-sm btn-block">
                                <i class="fas fa-eye"></i> Ver producto
                            </a>

                            <?php if ($stockActual > 0): ?>
                                <button type="button" class="btn btn-primary btn-sm btn-block mt-2 js-agregar-carrito" data-id="<?= (int) $producto['id'] ?>">
                                    <i class="fas fa-shopping-cart"></i> Agregar al carrito
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary btn-sm btn-block mt-2" disabled>
                                    <i class="fas fa-ban"></i> Sin stock
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">
            No hay productos disponibles en esta categoría.
        </div>
    <?php endif; ?>

    <hr class="my-4">
<?php endif; ?>

<h4 class="mb-3"><?= !empty($categoriaActual) ? 'Otras categorías' : 'Categorías' ?></h4>

<?php if (!empty($categorias)): ?>
    <div class="row">
        <?php foreach ($categorias as $categoria): ?>
            <?php $esActual = !empty($categoriaActual) && (int) $categoriaActual['id'] === (int) $categoria['id']; ?>
            <div class="col-md-3 mb-4">
                <a href="<?= BASE_URL ?>/tienda/categorias/ver/<?= $categoria['id'] ?>" class="text-decoration-none text-reset">
                    <div class="card h-100 sigi-categoria-card <?= $esActual ? 'border-primary' : '' ?>">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($categoria['nombre']) ?></h5>
                            <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($categoria['descripcion'] ?? '') ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="badge badge-info bg-info text-white"><?= (int) $categoria['total_productos'] ?> productos</span>
                                <span class="text-primary small">Ver productos &rarr;</span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-light text-center text-muted">
        No hay categorías disponibles en este momento.
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>

