<?php
namespace App\Models\Admin;

use Core\Model;
use PDO;

class Ventas extends Model{
    protected $table = 'ventas';
    protected $table_detalle = 'detalle_ventas';

    public function ver_detalle_ventas_Id_producto(Int $id){
        $sql = "SELECT * FROM {$this->table_detalle} WHERE producto_id = :id";
        $params = [':id' => $id];
        $preparado = self::$db->prepare($sql);
        $preparado->execute($params);
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contar(){
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return (int) $preparado->fetchColumn();
    }

    public function buscar(){
        $sql = "SELECT v.*, CONCAT(u.nombre, ' ', COALESCE(u.apellidos, '')) AS cliente_nombre
                FROM {$this->table} v
                LEFT JOIN usuarios u ON v.usuario_id = u.id
                ORDER BY v.id ASC";
        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ver(Int $id){
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        $params = [':id' => $id];
        $preparado = self::$db->prepare($sql);
        $preparado->execute($params);
        return $preparado->fetch(PDO::FETCH_ASSOC);
    }

    public function verDetalle(Int $ventaId){
        $sql = "SELECT dv.*, p.nombre AS producto_nombre, p.codigo_sku
                FROM {$this->table_detalle} dv
                LEFT JOIN productos p ON dv.producto_id = p.id
                WHERE dv.venta_id = :venta_id
                ORDER BY dv.id ASC";
        $params = [':venta_id' => $ventaId];
        $preparado = self::$db->prepare($sql);
        $preparado->execute($params);
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registrar($data){
        try {
            self::$db->beginTransaction();

            $totalVenta = (float) ($data['total_venta'] ?? 0);
            $productoId = !empty($data['producto_id']) ? (int) $data['producto_id'] : null;
            $cantidad   = !empty($data['cantidad']) ? max(1, (int) $data['cantidad']) : 1;
            $precioUnitario = 0;

            if ($productoId !== null) {
                $stmtProd = self::$db->prepare("SELECT precio_venta FROM productos WHERE id = :id");
                $stmtProd->execute([':id' => $productoId]);
                $producto = $stmtProd->fetch(PDO::FETCH_ASSOC);
                if ($producto) {
                    $precioUnitario = (float) $producto['precio_venta'];
                    if ($totalVenta <= 0) {
                        $totalVenta = $precioUnitario * $cantidad;
                    }
                } else {
                    $productoId = null;
                }
            }

            $sql = "INSERT INTO {$this->table} (usuario_id, total_venta, estado, metodo_pago)
                    VALUES (:usuario_id, :total_venta, :estado, :metodo_pago)";
            $params = [
                ':usuario_id'  => (int) $data['usuario_id'],
                ':total_venta' => $totalVenta,
                ':estado'      => $data['estado'],
                ':metodo_pago' => trim($data['metodo_pago'])
            ];
            $preparado = self::$db->prepare($sql);
            $preparado->execute($params);

            $ventaId = (int) self::$db->lastInsertId();

            if ($productoId !== null) {
                $subtotal = $precioUnitario * $cantidad;
                $sqlDetalle = "INSERT INTO {$this->table_detalle} (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                               VALUES (:venta_id, :producto_id, :cantidad, :precio_unitario, :subtotal)";
                $stmtDetalle = self::$db->prepare($sqlDetalle);
                $stmtDetalle->execute([
                    ':venta_id'        => $ventaId,
                    ':producto_id'     => $productoId,
                    ':cantidad'        => $cantidad,
                    ':precio_unitario' => $precioUnitario,
                    ':subtotal'        => $subtotal
                ]);
            }

            self::$db->commit();
            return true;
        } catch (\PDOException $e) {
            if (self::$db->inTransaction()) {
                self::$db->rollBack();
            }
            return false;
        }
    }

    public function actualizar($data){
        $sql = "UPDATE {$this->table}
                SET usuario_id = :usuario_id,
                    total_venta = :total_venta,
                    estado = :estado,
                    metodo_pago = :metodo_pago
                WHERE id = :id";
        $params = [
            ':usuario_id'  => (int) $data['usuario_id'],
            ':total_venta' => (float) $data['total_venta'],
            ':estado'      => $data['estado'],
            ':metodo_pago' => trim($data['metodo_pago']),
            ':id'          => (int) $data['id']
        ];

        $preparado = self::$db->prepare($sql);
        return $preparado->execute($params);
    }

    public function eliminar($id){
        try {
            self::$db->beginTransaction();

            $stmtDetalle = self::$db->prepare("DELETE FROM {$this->table_detalle} WHERE venta_id = :id");
            $stmtDetalle->execute([':id' => $id]);

            $stmtVenta = self::$db->prepare("DELETE FROM {$this->table} WHERE id = :id");
            $stmtVenta->execute([':id' => $id]);

            self::$db->commit();
            return true;
        } catch (\PDOException $e) {
            if (self::$db->inTransaction()) {
                self::$db->rollBack();
            }
            throw $e;
        }
    }

    public function registrarDesdeCarrito(int $usuarioId, string $metodoPago, array $carritoItems): array
    {
        if (empty($carritoItems)) {
            return ['ok' => false, 'error' => 'Tu carrito está vacío.'];
        }

        try {
            self::$db->beginTransaction();

            $stmtLock = self::$db->prepare(
                "SELECT id, nombre, precio_venta, stock_actual, activo
                 FROM productos
                 WHERE id = :id
                 FOR UPDATE"
            );

            $totalVenta   = 0.0;
            $resumenItems = [];

            foreach ($carritoItems as $item) {
                $productoId = (int) ($item['producto_id'] ?? 0);
                $cantidad   = (int) ($item['cantidad'] ?? 0);

                if ($productoId <= 0 || $cantidad <= 0) {
                    continue;
                }

                $stmtLock->execute([':id' => $productoId]);
                $prod = $stmtLock->fetch(PDO::FETCH_ASSOC);

                if (!$prod || (int) $prod['activo'] !== 1) {
                    self::$db->rollBack();
                    return ['ok' => false, 'error' => 'Uno de los productos ya no está disponible en la tienda.'];
                }

                $stockDisponible = (int) $prod['stock_actual'];
                if ($stockDisponible < $cantidad) {
                    self::$db->rollBack();
                    return [
                        'ok'    => false,
                        'error' => 'Stock insuficiente para "' . $prod['nombre'] . '" (disponible: ' . $stockDisponible . ').'
                    ];
                }

                $precioUnitario = (float) $prod['precio_venta'];
                $subtotal       = round($precioUnitario * $cantidad, 2);
                $totalVenta    += $subtotal;

                $resumenItems[] = [
                    'producto_id'     => $productoId,
                    'nombre'          => $prod['nombre'],
                    'cantidad'        => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'subtotal'        => $subtotal,
                ];
            }

            if (empty($resumenItems)) {
                self::$db->rollBack();
                return ['ok' => false, 'error' => 'No hay productos válidos en tu carrito.'];
            }

            $totalVenta = round($totalVenta, 2);

            $sqlVenta = "INSERT INTO {$this->table} (usuario_id, total_venta, estado, metodo_pago, fecha_venta)
                         VALUES (:usuario_id, :total_venta, :estado, :metodo_pago, NOW())";
            $stmtVenta = self::$db->prepare($sqlVenta);
            $stmtVenta->execute([
                ':usuario_id'  => $usuarioId,
                ':total_venta' => $totalVenta,
                ':estado'      => 'Pendiente',
                ':metodo_pago' => $metodoPago,
            ]);

            $ventaId = (int) self::$db->lastInsertId();

            $sqlDetalle = "INSERT INTO {$this->table_detalle} (venta_id, producto_id, cantidad, precio_unitario, subtotal)
                           VALUES (:venta_id, :producto_id, :cantidad, :precio_unitario, :subtotal)";
            $stmtDetalle = self::$db->prepare($sqlDetalle);

            $sqlStock = "UPDATE productos
                         SET stock_actual = stock_actual - :cantidad
                         WHERE id = :id AND stock_actual >= :cantidad_check";
            $stmtStock = self::$db->prepare($sqlStock);

            foreach ($resumenItems as $linea) {
                $stmtDetalle->execute([
                    ':venta_id'        => $ventaId,
                    ':producto_id'     => $linea['producto_id'],
                    ':cantidad'        => $linea['cantidad'],
                    ':precio_unitario' => $linea['precio_unitario'],
                    ':subtotal'        => $linea['subtotal'],
                ]);

                $stmtStock->execute([
                    ':cantidad'       => $linea['cantidad'],
                    ':id'             => $linea['producto_id'],
                    ':cantidad_check' => $linea['cantidad'],
                ]);

                if ($stmtStock->rowCount() !== 1) {
                    self::$db->rollBack();
                    return ['ok' => false, 'error' => 'No se pudo actualizar el stock de "' . $linea['nombre'] . '".'];
                }
            }

            self::$db->commit();
            return [
                'ok'          => true,
                'venta_id'    => $ventaId,
                'total'       => $totalVenta,
                'metodo_pago' => $metodoPago,
                'items'       => $resumenItems,
            ];
        } catch (\PDOException $e) {
            if (self::$db->inTransaction()) {
                self::$db->rollBack();
            }
            return ['ok' => false, 'error' => 'Ocurrió un error al registrar tu compra. Intenta nuevamente.'];
        }
    }
}
