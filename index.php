<?php

// === AGREGA ESTAS LÍNEAS AL INICIO ===
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
// ===================================

/**
 * Punto de entrada principal del sistema
 * Arquitectura MVC - Sistema de Registro de Ingreso y Salida
 */

/**
 * Punto de entrada principal del sistema
 * Arquitectura MVC - Sistema de Registro de Ingreso y Salida
 */

// Iniciar sesión
session_start();

// Definir rutas base
define('ROOT', __DIR__);
define('CONTROLLER_PATH', ROOT . '/controllers/');
define('VIEW_PATH', ROOT . '/views/');

// Cargar la clase Database
require_once ROOT . '/models/Database.php';

// Función para cargar controladores
function loadController($controllerName) {
    $file = CONTROLLER_PATH . $controllerName . '.php';
    if (file_exists($file)) {
        require_once $file;
        return new $controllerName();
    } else {
        http_response_code(404);
        die("Controlador no encontrado: $controllerName");
    }
}

// Obtener acción desde URL o POST
$action = $_GET['action'] ?? $_POST['action'] ?? 'public';

try {
    switch ($action) {
        // === Rutas públicas (sin login) ===
        case 'public':
        case 'registrar':
            $controller = loadController('PublicController');
            if ($action === 'registrar' && $_POST['cedula'] ?? null) {
                $controller->registrar($_POST['cedula']);
            } else {
                $controller->mostrarFormulario();
            }
            break;

        // === Autenticación ===
        case 'login':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $controller = loadController('AuthController');
                $controller->login($_POST['usuario'], $_POST['contrasena']);
            } else {
                require_once VIEW_PATH . 'auth/login.php';
            }
            break;

        case 'logout':
            $controller = loadController('AuthController');
            $controller->logout();
            break;

        // === Rutas protegidas (requieren login) ===
        default:
            // Verificar si el usuario está autenticado
            if (!isset($_SESSION['admin_id'])) {
                header('Location: ?action=login');
                exit();
            }

            // Enrutar acciones del panel admin
            switch ($action) {
                case 'dashboard':
                    $controller = loadController('AdminController');
                    $controller->dashboard();
                    break;

                case 'empleados':
                    $controller = loadController('EmpleadoController');
                    if ($_POST['accion'] ?? null === 'importar_excel') {
                        $controller->importarExcel($_FILES['archivo_excel']);
                    } elseif ($_POST['accion'] ?? null === 'crear') {
                        $controller->crear($_POST);
                    } else {
                        $controller->listar();
                    }
                    break;

                case 'reportes':
                    $controller = loadController('ReporteController');
                    if ($_POST['generar'] ?? null) {
                        $controller->generar(
                            $_POST['fecha_inicio'],
                            $_POST['fecha_fin'],
                            $_POST['cedula'] ?? null
                        );
                    } else {
                        $controller->formulario();
                    }
                    break;

                case 'configuracion':
                    $controller = loadController('AdminController');
                    if ($_POST['guardar_config'] ?? null) {
                        $controller->guardarConfiguracion($_POST);
                    } else {
                        $controller->configuracion();
                    }
                    break;

                default:
                    // Si no hay acción específica, mostrar dashboard
                    $controller = loadController('AdminController');
                    $controller->dashboard();
                    break;
            }
            break;
    }
} catch (Exception $e) {
    // Manejo básico de errores (en producción, usar logger)
    error_log("Error en index.php: " . $e->getMessage());
    http_response_code(500);
    echo "<h1>Error del sistema</h1><p>Ha ocurrido un error inesperado.</p>";
}