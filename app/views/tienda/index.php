<?php require __DIR__ . '/../layouts/header.php'; ?>

<?php if (empty($busqueda)): ?>
    <?php
    $bannersDir = __DIR__ . '/../../../public/assets/images/banners';
    $resolverBanner = function (int $numero, string $fallbackFile) use ($bannersDir): string {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $nombre = "banner{$numero}.{$ext}";
            if (is_file($bannersDir . DIRECTORY_SEPARATOR . $nombre)) {
                return BASE_URL . '/assets/images/banners/' . $nombre . '?v=' . filemtime($bannersDir . DIRECTORY_SEPARATOR . $nombre);
            }
        }
        return BASE_URL . '/assets/images/media/' . $fallbackFile;
    };

    $slides = [
        [
            'img'      => $resolverBanner(1, 'sm-1.jpg'),
            'titulo'   => 'Bienvenido a SIGI VENTAS',
            'subtitulo'=> 'Encuentra productos seleccionados con la mejor calidad y atención.',
        ],
        [
            'img'      => $resolverBanner(2, 'sm-2.jpg'),
            'titulo'   => 'Tecnología y accesorios seleccionados',
            'subtitulo'=> 'Equipos, periféricos y novedades pensadas para tu día a día.',
        ],
        [
            'img'      => $resolverBanner(3, 'sm-3.jpg'),
            'titulo'   => 'Ofertas destacadas de la semana',
            'subtitulo'=> 'Aprovecha precios especiales y compra de forma rápida y segura.',
        ],
    ];
    ?>
    <style>
        .sigi-banner-img {
            width: 100%;
            height: 360px;
            object-fit: cover;
        }
    </style>

    <div class="container mb-4">
        <div id="carouselExampleCaption" class="carousel slide sigi-banner-carousel" data-ride="carousel">
            <ol class="carousel-indicators">
                <?php foreach ($slides as $idx => $slide): ?>
                    <li data-target="#carouselExampleCaption" data-slide-to="<?= $idx ?>" class="<?= $idx === 0 ? 'active' : '' ?>"></li>
                <?php endforeach; ?>
            </ol>
            <div class="carousel-inner" role="listbox">
                <?php foreach ($slides as $idx => $slide): ?>
                    <div class="carousel-item <?= $idx === 0 ? 'active' : '' ?>">
                        <img src="<?= htmlspecialchars($slide['img'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($slide['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                            class="d-block sigi-banner-img">
                    </div>
                <?php endforeach; ?>
            </div>
            <a class="carousel-control-prev" href="#carouselExampleCaption" role="button" data-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="sr-only">Anterior</span>
            </a>
            <a class="carousel-control-next" href="#carouselExampleCaption" role="button" data-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="sr-only">Siguiente</span>
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Resultados de búsqueda para: "<?= htmlspecialchars($busqueda) ?>"</h4>
        <a href="<?= BASE_URL ?>/tienda" class="btn btn-outline-secondary btn-sm">Ver todos</a>
    </div>
<?php endif; ?>

<?php if (!empty($busqueda) && !empty($categorias)): ?>
    <div class="mb-4">
        <h5>Categorías encontradas</h5>
        <div class="row">
            <?php foreach ($categorias as $categoria): ?>
                <div class="col-md-3 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($categoria['nombre']) ?></h5>
                            <p class="card-text text-muted"><?= htmlspecialchars($categoria['descripcion'] ?? '') ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($productos)): ?>
    <?php if (!empty($busqueda)): ?>
        <h5>Productos encontrados</h5>
    <?php else: ?>
        <h4 class="mb-3">Productos</h4>
    <?php endif; ?>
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
<?php elseif (!empty($busqueda) && empty($categorias)): ?>
    <div class="alert alert-info text-center">
        No se encontraron productos ni categorías que coincidan con "<strong><?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?></strong>".
    </div>
<?php elseif (empty($productos)): ?>
    <div class="alert alert-light text-center text-muted">
        No hay productos disponibles en este momento.
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
