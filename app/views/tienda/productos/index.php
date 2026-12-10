<?php require __DIR__ . '/../../layouts/header.php'; ?>
<?php use App\Models\Tienda\Productos; ?>

<div class="container my-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <?php if (!empty($busqueda)): ?>
            <div>
                <h3 class="mb-1">Resultados de búsqueda: "<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"</h3>
                <p class="text-muted mb-0 small">Mostrando productos que coinciden con tu búsqueda.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/tienda/productos" class="btn btn-outline-secondary btn-sm mr-2">Ver todos</a>
                <a href="<?= BASE_URL ?>/tienda" class="btn btn-outline-primary btn-sm"><i class="fas fa-arrow-left"></i> Volver a la tienda</a>
            </div>
        <?php else: ?>
            <div>
                <h3 class="mb-1">Catálogo de Productos</h3>
                <p class="text-muted mb-0 small">Explora todos los productos disponibles en SIGI VENTAS.</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>/tienda/productos/nuevo" class="btn btn-outline-primary btn-sm mr-2">
                    <i class="fas fa-star"></i> Nuevos productos
                </a>
                <a href="<?= BASE_URL ?>/tienda" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver a la tienda
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($productos)): ?>
        <div class="row">
            <?php foreach ($productos as $producto): ?>
                <?php
                $imagenUrl = Productos::resolverUrlImagen($producto['url_imagen'] ?? null);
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
                            <p class="card-text text-muted small flex-grow-1">
                                <?= htmlspecialchars($producto['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </p>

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
        <div class="alert alert-light text-center text-muted py-4">
            No se encontraron productos disponibles.
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>
