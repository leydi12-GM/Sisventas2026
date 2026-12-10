<?php

namespace App\Helpers;

class PerfilHelper
{
    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp'];

    public static function directorioPerfiles(): string
    {
        return __DIR__ . '/../../public/uploads/perfiles';
    }

    public static function obtenerUrlFoto(int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }

        $dir = self::directorioPerfiles();
        foreach (self::EXTENSIONES as $ext) {
            $archivo = "usuario_{$userId}.{$ext}";
            $ruta    = $dir . DIRECTORY_SEPARATOR . $archivo;
            if (is_file($ruta)) {
                return BASE_URL . '/uploads/perfiles/' . $archivo . '?v=' . filemtime($ruta);
            }
        }

        return null;
    }

    public static function eliminarFotosAnteriores(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $dir = self::directorioPerfiles();
        foreach (self::EXTENSIONES as $ext) {
            $ruta = $dir . DIRECTORY_SEPARATOR . "usuario_{$userId}.{$ext}";
            if (is_file($ruta)) {
                @unlink($ruta);
            }
        }
    }

    public static function obtenerIniciales(string $nombreCompleto): string
    {
        $partes = preg_split('/\s+/', trim($nombreCompleto));
        if (empty($partes) || $partes[0] === '') {
            return 'U';
        }

        $primera = function_exists('mb_substr')
            ? mb_substr($partes[0], 0, 1, 'UTF-8')
            : substr($partes[0], 0, 1);

        $segunda = '';
        if (isset($partes[1]) && $partes[1] !== '') {
            $segunda = function_exists('mb_substr')
                ? mb_substr($partes[1], 0, 1, 'UTF-8')
                : substr($partes[1], 0, 1);
        }

        $iniciales = $primera . $segunda;
        return function_exists('mb_strtoupper')
            ? mb_strtoupper($iniciales, 'UTF-8')
            : strtoupper($iniciales);
    }
}
