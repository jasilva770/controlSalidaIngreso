<?php
/**
 * Controlador para autenticación de administradores
 * Sistema de Registro de Ingreso y Salida
 */

require_once ROOT . '/models/Database.php';
require_once ROOT . '/models/AuthModel.php';

class AuthController {
    private $authModel;

    public function __construct() {
        // Obtener conexión desde la sesión
        $database = new Database();
        $connection = $database->getConnection();
        $this->modelo = new Modelo($connection);
    }

    /**
     * Maneja el proceso de login
     */
    public function login($usuario, $contrasena) {
        try {
            // Validar que los campos no estén vacíos
            if (empty($usuario) || empty($contrasena)) {
                $_SESSION['mensaje'] = 'Por favor, ingresa usuario y contraseña.';
                $_SESSION['tipo_mensaje'] = 'error';
                header('Location: ?action=login');
                exit();
            }

            // Validar longitud de contraseña (mínimo 4 caracteres para evitar ataques)
            if (strlen($contrasena) < 4) {
                $_SESSION['mensaje'] = 'La contraseña debe tener al menos 4 caracteres.';
                $_SESSION['tipo_mensaje'] = 'error';
                header('Location: ?action=login');
                exit();
            }

            // Obtener IP del cliente
            $ip_origen = $this->obtenerIPCliente();

            // Validar credenciales
            $usuario_valido = $this->authModel->validarCredenciales($usuario, $contrasena);

            if ($usuario_valido) {
                // Regenerar ID de sesión para prevenir fijación de sesión
                session_regenerate_id(true);
                
                // Establecer variables de sesión
                $_SESSION['admin_id'] = $usuario_valido['id'];
                $_SESSION['admin_rol'] = $usuario_valido['rol'];
                $_SESSION['admin_nombre'] = $usuario_valido['usuario'];
                $_SESSION['admin_login_time'] = time();
                
                // Registrar en auditoría
                $this->authModel->registrarLoginAuditoria($usuario_valido['id'], $ip_origen);
                
                // Redirigir al dashboard
                $_SESSION['mensaje'] = '¡Bienvenido! Has iniciado sesión exitosamente.';
                $_SESSION['tipo_mensaje'] = 'exito';
                header('Location: ?action=dashboard');
                exit();
                
            } else {
                // Registrar intento fallido en auditoría
                $this->authModel->registrarLoginFallidoAuditoria($usuario, $ip_origen);
                
                // Mostrar mensaje de error
                $_SESSION['mensaje'] = 'Credenciales incorrectas. Por favor, inténtalo de nuevo.';
                $_SESSION['tipo_mensaje'] = 'error';
                header('Location: ?action=login');
                exit();
            }

        } catch (Exception $e) {
            error_log("Error en AuthController::login: " . $e->getMessage());
            $_SESSION['mensaje'] = 'Error del sistema. Por favor, contacta al administrador.';
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=login');
            exit();
        }
    }

    /**
     * Maneja el proceso de logout
     */
    public function logout() {
        try {
            // Registrar logout en auditoría si hay sesión activa
            if (isset($_SESSION['admin_id'])) {
                $ip_origen = $this->obtenerIPCliente();
                $this->authModel->registrarLogoutAuditoria($_SESSION['admin_id'], $ip_origen);
            }
            
            // Destruir todas las variables de sesión
            $_SESSION = array();
            
            // Si se usa cookie de sesión, eliminarla
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            
            // Destruir la sesión
            session_destroy();
            
            // Redirigir al login con mensaje de éxito
            $_SESSION['mensaje'] = 'Sesión cerrada correctamente.';
            $_SESSION['tipo_mensaje'] = 'exito';
            header('Location: ?action=login');
            exit();
            
        } catch (Exception $e) {
            error_log("Error en AuthController::logout: " . $e->getMessage());
            // Forzar destrucción de sesión incluso si hay error
            session_destroy();
            header('Location: ?action=login');
            exit();
        }
    }

    /**
     * Obtiene la dirección IP real del cliente
     * 
     * @return string
     */
    private function obtenerIPCliente() {
        $ip = '127.0.0.1'; // IP por defecto
        
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        // Validar que sea una IP válida
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        
        return '127.0.0.1';
    }

    /**
     * Verifica si un usuario tiene permiso para acceder a una acción
     * 
     * @param string $accion
     * @return bool
     */
    public function verificarPermiso($accion) {
        if (!isset($_SESSION['admin_rol'])) {
            return false;
        }
        
        return $this->authModel->verificarPermiso($_SESSION['admin_rol'], $accion);
    }
}