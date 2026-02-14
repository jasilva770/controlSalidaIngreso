<?php
/**
 * Configuración de conexión a la base de datos
 * Sistema de Registro de Ingreso y Salida
 */

// Evitar acceso directo al archivo
if (!defined('DIRECT_ACCESS')) {
    // Verificar si se está incluyendo desde index.php o modelo
    $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
    if (empty($backtrace) || 
        !isset($backtrace[1]['file']) || 
        basename($backtrace[1]['file']) !== 'index.php' && 
        strpos($backtrace[1]['file'], 'models') === false) {
        die('Acceso directo no permitido');
    }
}

// Cargar variables de entorno si existen (archivo .env)
if (file_exists(__DIR__ . '/.env')) {
    $env_lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env_lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

// Configuración de la base de datos
return [
    'host' => $_ENV['DB_HOST'] ?? 'localhost',
    'dbname' => $_ENV['DB_NAME'] ?? 'sistema_asistencia',
    'username' => $_ENV['DB_USER'] ?? 'webuser',
    'password' => $_ENV['DB_PASS'] ?? 'webpass123',
    'charset' => 'utf8mb4',
    'timezone' => $_ENV['DB_TIMEZONE'] ?? '-05:00' // Ajustar según tu zona horaria
];
