<?php
declare(strict_types=1);

/**
 * CONEXIÓN PDO A MARIADB (base smistms)
 *
 * Si la base no existe, la crea; si existe pero le faltan las tablas del
 * sistema de inscripción (usuarios, solicitudes, ficha...), las agrega.
 * Para ello ejecuta database/smistms.sql una sola vez.
 */

require_once __DIR__ . '/config.php';

const VERSION_ESQUEMA = '5';

function conexion(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opciones);
    } catch (PDOException $e) {
        // 1049 = la base de datos no existe: se crea
        if ((int) ($e->errorInfo[1] ?? 0) !== 1049 && !str_contains($e->getMessage(), '1049')) {
            errorConexion($e);
        }
        try {
            $srv = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opciones);
            $srv->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e2) {
            errorConexion($e2);
        }
    }

    $pdo->exec("SET time_zone = '-05:00'");
    asegurarEsquema($pdo);

    return $pdo;
}

/** Ejecuta database/smistms.sql si la versión instalada no es la actual. */
function asegurarEsquema(PDO $pdo): void
{
    try {
        $v = $pdo->query("SELECT valor FROM configuracion WHERE clave = 'version_esquema'")->fetchColumn();
        if ($v === VERSION_ESQUEMA) {
            return;
        }
    } catch (PDOException) {
        // La tabla configuracion no existe todavía: hay que instalar
    }

    $archivo = dirname(__DIR__) . '/database/smistms.sql';
    $sql = (string) file_get_contents($archivo);

    // Se ejecuta sobre la base configurada (se omiten CREATE DATABASE / USE del archivo)
    $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;\s*$/mi', '', $sql);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);

    try {
        foreach (preg_split('/;\s*\n/', $sql) as $sentencia) {
            if (trim($sentencia) !== '') {
                $pdo->exec($sentencia);
            }
        }
    } catch (PDOException $e) {
        error_log('[ISTMS] Error al instalar la base: ' . $e->getMessage());
        http_response_code(503);
        exit('No se pudo preparar la base de datos: ' . htmlspecialchars($e->getMessage()));
    }
}

function errorConexion(PDOException $e): never
{
    error_log('[ISTMS] Error de conexión MariaDB: ' . $e->getMessage());
    http_response_code(503);
    exit('Error de conexión con la base de datos. Revise los datos en config/config.php.');
}
