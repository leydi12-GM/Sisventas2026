<?php
namespace App\Models\Admin;

use Core\Model;
use PDO;

class Usuarios extends Model{ 

    protected $table = 'usuarios'; 

    public function registrar($data){
        $sql = "INSERT INTO {$this->table} (nombre, apellidos, email, telefono, password_hash, rol_id) VALUES (:nombre, :apellidos, :email, :telefono, :password_hash, :rol_id)";
        $params = [
            ':nombre'        => trim($data['nombre']),
            ':apellidos'     => trim($data['apellidos']),
            ':email'         => trim($data['correo']),
            ':telefono'      => !empty($data['telefono']) ? trim($data['telefono']) : null,
            ':password_hash' => $data['password'], 
            ':rol_id'        => $data['rol'] 
        ];

        $preparado = self::$db->prepare($sql);
        return $preparado->execute($params);
    }

    public function buscar(){ 
        $sql = "SELECT u.id, u.nombre, u.apellidos, u.email AS correo, u.telefono, u.rol_id AS rol, r.nombre AS rol_nombre, u.activo 
                FROM {$this->table} u
                LEFT JOIN roles r ON u.rol_id = r.id 
                WHERE u.activo = 1
                ORDER BY u.id ASC";
        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarInactivos(){
        $sql = "SELECT u.id, u.nombre, u.apellidos, u.email AS correo, u.telefono, u.rol_id AS rol, r.nombre AS rol_nombre, u.activo 
                FROM {$this->table} u
                LEFT JOIN roles r ON u.rol_id = r.id 
                WHERE u.activo = 0
                ORDER BY u.id ASC";
        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return $preparado->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ver(Int $id){
        $params = [':id' => $id];
        $sql = "SELECT u.id, u.nombre, u.apellidos, u.email AS correo, u.telefono, u.rol_id AS rol, r.nombre AS rol_nombre, u.activo
                FROM {$this->table} u
                LEFT JOIN roles r ON u.rol_id = r.id
                WHERE u.id = :id
                LIMIT 1";
        $preparado = self::$db->prepare($sql);
        $preparado->execute($params);
        return $preparado->fetch(PDO::FETCH_ASSOC); 
    }

    public function actualizar($data){
        if(!empty($data['password'])){
            $sql = "UPDATE {$this->table} SET nombre=:nombre, apellidos=:apellidos, email=:email, telefono=:telefono, password_hash=:password_hash, rol_id=:rol_id, activo=:activo WHERE id=:id";
            $params = [
                ':nombre'        => trim($data['nombre']),
                ':apellidos'     => trim($data['apellidos']),
                ':email'         => trim($data['correo']),
                ':telefono'      => !empty($data['telefono']) ? trim($data['telefono']) : null,
                ':password_hash' => $data['password'],
                ':rol_id'        => $data['rol'],
                ':activo'        => $data['estado'],
                ':id'            => $data['id']
            ];
        } else {
            $sql = "UPDATE {$this->table} SET nombre=:nombre, apellidos=:apellidos, email=:email, telefono=:telefono, rol_id=:rol_id, activo=:activo WHERE id=:id";
            $params = [
                ':nombre'    => trim($data['nombre']),
                ':apellidos' => trim($data['apellidos']),
                ':email'     => trim($data['correo']),
                ':telefono'  => !empty($data['telefono']) ? trim($data['telefono']) : null,
                ':rol_id'    => $data['rol'],
                ':activo'    => $data['estado'],
                ':id'        => $data['id']
            ];
        }
        
        $preparado = self::$db->prepare($sql);
        return $preparado->execute($params);
    }

    public function eliminar($id){
        $sql = "UPDATE {$this->table} SET activo = 0 WHERE id = :id";
        $params = [':id' => (int) $id];
        $preparado = self::$db->prepare($sql);
        return $preparado->execute($params);
    }

    public function restaurar($id){
        $sql = "UPDATE {$this->table} SET activo = 1 WHERE id = :id";
        $params = [':id' => (int) $id];
        $preparado = self::$db->prepare($sql);
        return $preparado->execute($params);
    }

    public function existeEmailEnOtroUsuario(string $email, int $excludeId): bool
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE email = :email AND id != :id";
        $preparado = self::$db->prepare($sql);
        $preparado->execute([
            ':email' => $email,
            ':id'    => $excludeId
        ]);
        return (int) $preparado->fetchColumn() > 0;
    }

    public function actualizarPerfil(int $id, array $data): bool
    {
        $sql = "UPDATE {$this->table}
                SET nombre = :nombre, apellidos = :apellidos, telefono = :telefono, email = :email
                WHERE id = :id AND activo = 1";
        $preparado = self::$db->prepare($sql);
        return $preparado->execute([
            ':nombre'    => trim((string) $data['nombre']),
            ':apellidos' => trim((string) $data['apellidos']),
            ':telefono'  => !empty($data['telefono']) ? trim((string) $data['telefono']) : null,
            ':email'     => trim((string) $data['correo']),
            ':id'        => $id
        ]);
    }

    public function obtenerRoles(){
        try {
            $sql = "SELECT id, nombre FROM roles ORDER BY id ASC";
            $preparado = self::$db->prepare($sql);
            $preparado->execute();
            return $preparado->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function contarClientes(){
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE rol_id = 2 AND activo = 1";
        $preparado = self::$db->prepare($sql);
        $preparado->execute();
        return (int) $preparado->fetchColumn();
    }

    public function setResetToken(int $id, string $token){
        $sql = "UPDATE {$this->table} SET reset_password = 1, token_password = :token WHERE id = :id";
        $preparado = self::$db->prepare($sql);
        return $preparado->execute([
            ':token' => $token,
            ':id'    => $id
        ]);
    }

    public function findByResetToken(string $token, int $id){
        $sql = "SELECT id, nombre, apellidos, email AS correo, rol_id AS rol, activo
                FROM {$this->table}
                WHERE id = :id AND token_password = :token AND reset_password = 1 AND activo = 1
                LIMIT 1";
        $preparado = self::$db->prepare($sql);
        $preparado->execute([
            ':id'    => $id,
            ':token' => $token
        ]);
        return $preparado->fetch(PDO::FETCH_ASSOC);
    }

    public function findByEmail(string $email){
        $sql = "SELECT id, nombre, apellidos, email AS correo, rol_id AS rol, activo
                FROM {$this->table}
                WHERE email = :email AND activo = 1
                LIMIT 1";
        $preparado = self::$db->prepare($sql);
        $preparado->execute([':email' => $email]);
        return $preparado->fetch(PDO::FETCH_ASSOC);
    }

    public function updatePassword(int $id, string $hash){
        $sql = "UPDATE {$this->table}
                SET password_hash = :password_hash
                WHERE id = :id AND activo = 1";
        $preparado = self::$db->prepare($sql);
        return $preparado->execute([
            ':password_hash' => $hash,
            ':id'            => $id
        ]);
    }
}
