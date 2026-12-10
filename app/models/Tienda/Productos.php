<?php

namespace App\Models\Tienda;

use Core\Model;
use PDO;

class Productos extends Model
{
    protected $table = 'productos';

    public function buscarProductos(string $termino = '')
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                INNER JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.activo = 1";

        $params = [];
        if ($termino !== '') {
            $sql .= " AND (p.nombre LIKE :t1 OR p.descripcion LIKE :t2 OR p.codigo_sku LIKE :t3 OR c.nombre LIKE :t4)";
            $like = '%' . $termino . '%';
            $params = [
                ':t1' => $like,
                ':t2' => $like,
                ':t3' => $like,
                ':t4' => $like
            ];
        }

        $sql .= " ORDER BY p.id DESC";

        $preparado = self::$db->prepare($sql);
        $preparado->execute($params);
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarCategorias(string $termino = '')
    {
        $sql = "SELECT id, nombre, descripcion
                FROM categorias
                WHERE activo = 1";

        $params = [];
        if ($termino !== '') {
            $sql .= " AND (nombre LIKE :t1 OR descripcion LIKE :t2)";
            $like = '%' . $termino . '%';
            $params = [
                ':t1' => $like,
                ':t2' => $like
            ];
        }

        $sql .= " ORDER BY nombre ASC";

        $preparado = self::$db->prepare($sql);
        $preparado->execute($params);
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCategoriasConConteo()
    {
        $sql = "SELECT c.id, c.nombre, c.descripcion, COUNT(p.id) AS total_productos
                FROM categorias c
                LEFT JOIN {$this->table} p ON p.categoria_id = c.id AND p.activo = 1
                WHERE c.activo = 1
                GROUP BY c.id, c.nombre, c.descripcion
                ORDER BY c.nombre ASC";

        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerCategoria(int $id)
    {
        $sql = "SELECT id, nombre, descripcion
                FROM categorias
                WHERE id = :id AND activo = 1";

        $preparado = self::$db->prepare($sql);
        $preparado->execute([':id' => $id]);
        return $preparado->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerProductosPorCategoria(int $categoriaId)
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                INNER JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.activo = 1 AND p.categoria_id = :categoria_id
                ORDER BY p.id DESC";

        $preparado = self::$db->prepare($sql);
        $preparado->execute([':categoria_id' => $categoriaId]);
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerOfertas()
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                INNER JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.activo = 1
                ORDER BY p.precio_venta ASC, p.id DESC";

        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerProductoParaCarrito(int $id)
    {
        $sql = "SELECT p.id, p.nombre, p.codigo_sku, p.precio_venta, p.stock_actual, p.activo,
                       c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                LEFT JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.id = :id AND p.activo = 1
                LIMIT 1";

        $preparado = self::$db->prepare($sql);
        $preparado->execute([':id' => $id]);
        return $preparado->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerProductosPorIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) {
            return $v > 0;
        })));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT p.id, p.nombre, p.codigo_sku, p.precio_venta, p.stock_actual, p.activo,
                       c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                LEFT JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.id IN ({$placeholders}) AND p.activo = 1";

        $preparado = self::$db->prepare($sql);
        $preparado->execute($ids);
        $rows = $preparado->fetchAll(PDO::FETCH_ASSOC);

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int) $row['id']] = $row;
        }
        return $indexed;
    }

    public function obtenerRecomendados(array $excluirIds = [], int $limite = 4): array
    {
        $excluirIds = array_values(array_unique(array_filter(array_map('intval', $excluirIds), function ($v) {
            return $v > 0;
        })));

        $sql = "SELECT p.id, p.nombre, p.precio_venta, p.stock_actual,
                       c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                INNER JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.activo = 1 AND p.stock_actual > 0";

        $params = [];
        if (!empty($excluirIds)) {
            $placeholders = implode(',', array_fill(0, count($excluirIds), '?'));
            $sql .= " AND p.id NOT IN ({$placeholders})";
            $params = $excluirIds;
        }

        $sql .= " ORDER BY p.id DESC LIMIT " . max(1, (int) $limite);

        $preparado = self::$db->prepare($sql);
        $preparado->execute($params);
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerProductoPorId(int $id)
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                INNER JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.id = :id AND p.activo = 1
                LIMIT 1";

        $preparado = self::$db->prepare($sql);
        $preparado->execute([':id' => $id]);
        return $preparado->fetch(PDO::FETCH_ASSOC);
    }

    public function obtenerNuevosProductos(int $limite = 12): array
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre, ip.url_imagen
                FROM {$this->table} p
                INNER JOIN categorias c ON p.categoria_id = c.id
                LEFT JOIN imagenes_producto ip ON p.id = ip.producto_id AND ip.es_principal = 1
                WHERE p.activo = 1
                ORDER BY p.id DESC
                LIMIT " . max(1, (int) $limite);

        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function resolverUrlImagen(?string $urlImagen): string
    {
        $fallback = BASE_URL . '/assets/images/media/sm-1.jpg';
        if (empty($urlImagen)) {
            return $fallback;
        }
        $raw = trim($urlImagen);
        if (strpos($raw, 'http') === 0) {
            return $raw;
        }
        $rel = ltrim($raw, '/');
        if (is_file(__DIR__ . '/../../../public/' . $rel)) {
            return BASE_URL . '/' . $rel;
        }
        return $fallback;
    }
}
