<?php
/**
 * Controlador para registro público de asistencia
 * Sistema de Registro de Ingreso y Salida
 */

require_once ROOT . '/models/PublicModel.php';

class PublicController {
    private $publicModel;

    public function __construct() {
        // ✅ Crear conexión directamente (sin guardar en sesión)
        $database = new Database();
        $connection = $database->getConnection();
        $this->publicModel = new PublicModel($connection);
    }

    public function mostrarFormulario() {
        try {
            $resultado = null;
            $mensaje = '';
            $tipo_mensaje = '';
            
            if (isset($_SESSION['resultado_registro'])) {
                $resultado = $_SESSION['resultado_registro'];
                $mensaje = $resultado['mensaje'];
                $tipo_mensaje = $resultado['tipo'];
                unset($_SESSION['resultado_registro']);
            }
            
            include VIEW_PATH . 'public/registro.php';
            
        } catch (Exception $e) {
            $mensaje = 'Error al cargar el sistema. Por favor, intenta nuevamente.';
            $tipo_mensaje = 'error';
            include VIEW_PATH . 'public/registro.php';
        }
    }

    public function registrar($cedula) {
        try {
            if (empty($cedula)) {
                $_SESSION['resultado_registro'] = [
                    'mensaje' => 'Por favor, ingresa tu número de cédula.',
                    'tipo' => 'error'
                ];
                header('Location: ?action=public');
                exit();
            }

            $resultado = $this->publicModel->registrarAsistencia($cedula);
            $_SESSION['resultado_registro'] = $resultado;
            header('Location: ?action=public');
            exit();
            
        } catch (Exception $e) {
            error_log("Error en PublicController::registrar: " . $e->getMessage());
            $_SESSION['resultado_registro'] = [
                'mensaje' => 'Error del sistema. Por favor, contacta al administrador.',
                'tipo' => 'error'
            ];
            header('Location: ?action=public');
            exit();
        }
    }
}