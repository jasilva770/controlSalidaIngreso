<?php
/**
 * Modelo para autenticación de administradores
 * Sistema de Registro de Ingreso y Salida
 */

class AuthModel {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * Valida las credenciales de un administrador
     * 
     * @param string $usuario Nombre de usuario
     * @param string $contrasena Contraseña en texto plano
     * @return array|bool Datos del usuario si es válido, false si no
     */
    public function validarCredenciales($usuario, $contrasena) {
        try {
            // Validar entrada
            if (empty($usuario) || empty($contrasena)) {
                return false;
            }

            // Buscar usuario en la base de datos
            $sql = "SELECT id, usuario, contrasena_hash, rol, activo FROM usuarios_admin WHERE usuario = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $usuario, PDO::PARAM_STR);
            $stmt->execute();

            $usuario_db = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$usuario_db) {
                return false;
            }

            // Verificar si el usuario está activo
            if ($usuario_db['activo'] != 1) {
                return false;
            }

            // Verificar contraseña
            if (!password_verify($contrasena, $usuario_db['contrasena_hash'])) {
                return false;
            }

            // Devolver datos del usuario (sin la contraseña hash)
            return [
                'id' => $usuario_db['id'],
                'usuario' => $usuario_db['usuario'],
                'rol' => $usuario_db['rol']
            ];

        } catch (Exception $e) {
            error_log("Error en AuthModel::validarCredenciales: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Registra la acción de login en la auditoría
     * 
     * @param int $id_usuario ID del usuario que inició sesión
     * @param string $ip_origen Dirección IP del cliente
     */
    public function registrarLoginAuditoria($id_usuario, $ip_origen) {
        try {
            $sql = "INSERT INTO log_auditoria (accion, id_usuario_admin, ip_origen, detalles) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $detalles = json_encode(['evento' => 'login_exitoso']);
            
            $stmt->bindValue(1, 'login_exitoso', PDO::PARAM_STR);
            $stmt->bindValue(2, $id_usuario, PDO::PARAM_INT);
            $stmt->bindValue(3, $ip_origen, PDO::PARAM_STR);
            $stmt->bindValue(4, $detalles, PDO::PARAM_STR);
            $stmt->execute();
            
        } catch (Exception $e) {
            // No detener el login por error de auditoría
            error_log("Error al registrar login en auditoría: " . $e->getMessage());
        }
    }

    /**
     * Registra intento fallido de login en la auditoría
     * 
     * @param string $usuario Usuario que intentó iniciar sesión
     * @param string $ip_origen Dirección IP del cliente
     */
    public function registrarLoginFallidoAuditoria($usuario, $ip_origen) {
        try {
            $sql = "INSERT INTO log_auditoria (accion, cedula_afectada, ip_origen, detalles) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $detalles = json_encode(['usuario' => $usuario, 'evento' => 'login_fallido']);
            
            $stmt->bindValue(1, 'login_fallido', PDO::PARAM_STR);
            $stmt->bindValue(2, $usuario, PDO::PARAM_STR); // Usamos cedula_afectada como campo genérico
            $stmt->bindValue(3, $ip_origen, PDO::PARAM_STR);
            $stmt->bindValue(4, $detalles, PDO::PARAM_STR);
            $stmt->execute();
            
        } catch (Exception $ e) {
            // No hacer nada si falla la auditoría
        }
    }

    /**
     * Verifica si un usuario tiene permisos para una acción específica
     * 
     * @param string $rol Rol del usuario actual
     * @param string $accion Acción que se quiere realizar
     * @return bool
     */
    public function verificarPermiso($rol, $accion) {
        // Definir permisos por rol
        $permisos = [
            'superadmin' => ['dashboard', 'empleados', 'reportes', 'configuracion', 'usuarios'],
            'editor' => ['dashboard', 'empleados', 'reportes'],
            'lector' => ['dashboard', 'reportes']
        ];

        if (!isset($permisos[$rol])) {
            return false;
        }

        return in_array($accion, $permisos[$rol]);
    }

    /**
     * Crea un nuevo usuario administrador
     * 
     * @param string $usuario
     * @param string $contrasena
     * @param string $rol
     * @return array Resultado de la operación
     */
    public function crearUsuarioAdmin($usuario, $contrasena, $rol) {
        try {
            // Validar datos
            if (empty($usuario) || empty($contrasena) || empty($rol)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos son requeridos',
                    'tipo' => 'error'
                ];
            }

            // Validar rol
            $roles_validos = ['superadmin', 'editor', 'lector'];
            if (!in_array($rol, $roles_validos)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Rol inválido',
                    'tipo' => 'error'
                ];
            }

            // Validar longitud de contraseña
            if (strlen($contrasena) < 8) {
                return [
                    'exito' => false,
                    'mensaje' => 'La contraseña debe tener al menos 8 caracteres',
                    'tipo' => 'error'
                ];
            }

            // Hashear contraseña
            $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);

            // Llamar al procedimiento almacenado
            $sql = "CALL sp_crear_usuario_admin(?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $usuario, PDO::PARAM_STR);
            $stmt->bindValue(2, $contrasena_hash, PDO::PARAM_STR);
            $stmt->bindValue(3, $rol, PDO::PARAM_STR);

            if ($stmt->execute()) {
                return [
                    'exito' => true,
                    'mensaje' => 'Usuario administrador creado exitosamente',
                    'tipo' => 'exito'
                ];
            } else {
                throw new Exception("Error al crear usuario administrador");
            }

        } catch (PDOException $e) {
            error_log("Error PDO en AuthModel::crearUsuarioAdmin: " . $e->getMessage());
            
            if (strpos($e->getMessage(), 'Usuario administrador ya existe') !== false) {
                return [
                    'exito' => false,
                    'mensaje' => 'El nombre de usuario ya está en uso',
                    'tipo' => 'error'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al crear el usuario. Contacta al administrador.',
                    'tipo' => 'error'
                ];
            }
        } catch (Exception $e) {
            error_log("Error en AuthModel::crearUsuarioAdmin: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error inesperado. Contacta al administrador.',
                'tipo' => 'error'
            ];
        }
    }

    /**
     * Obtiene todos los usuarios administradores
     * 
     * @return array Lista de usuarios
     */
    public function obtenerUsuariosAdmin() {
        try {
            $sql = "SELECT id, usuario, rol, activo, fecha_creacion FROM usuarios_admin ORDER BY fecha_creacion DESC";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en AuthModel::obtenerUsuariosAdmin: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Registra la acción de logout en la auditoría
     * 
     * @param int $id_usuario ID del usuario que cerró sesión
     * @param string $ip_origen Dirección IP del cliente
     */
    public function registrarLogoutAuditoria($id_usuario, $ip_origen) {
        try {
            $sql = "INSERT INTO log_auditoria (accion, id_usuario_admin, ip_origen, detalles) VALUES (?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $detalles = json_encode(['evento' => 'logout']);
            
            $stmt->bindValue(1, 'logout', PDO::PARAM_STR);
            $stmt->bindValue(2, $id_usuario, PDO::PARAM_INT);
            $stmt->bindValue(3, $ip_origen, PDO::PARAM_STR);
            $stmt->bindValue(4, $detalles, PDO::PARAM_STR);
            $stmt->execute();
            
        } catch (Exception $e) {
            // No hacer nada si falla la auditoría
        }
    }
}