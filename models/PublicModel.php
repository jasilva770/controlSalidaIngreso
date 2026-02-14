<?php
/**
 * Modelo para registro público de asistencia
 * Sistema de Registro de Ingreso y Salida
 */

class PublicModel {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * Registra la asistencia de un empleado por cédula
     * 
     * @param string $cedula Número de cédula del empleado
     * @return array Resultado del registro con mensaje y tipo
     */
    public function registrarAsistencia($cedula) {
        try {
            // Validar cédula (solo números y longitud razonable)
            if (!$this->validarCedula($cedula)) {
                return [
                    'mensaje' => 'Cédula inválida. Solo se permiten números.',
                    'tipo' => 'error'
                ];
            }

            // Verificar si el empleado existe y está activo
            if (!$this->existeEmpleadoActivo($cedula)) {
                return [
                    'mensaje' => 'Empleado no encontrado o inactivo. Verifica la cédula.',
                    'tipo' => 'error'
                ];
            }

            // Llamar al procedimiento almacenado
            $sql = "CALL sp_registrar_asistencia(?)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $cedula, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                // Determinar si fue ingreso o salida para mensaje personalizado
                $tipo_registro = $this->determinarTipoRegistro($cedula);
                
                if ($tipo_registro === 'ingreso') {
                    return [
                        'mensaje' => '✅ ¡Ingreso registrado exitosamente! Bienvenido.',
                        'tipo' => 'exito'
                    ];
                } elseif ($tipo_registro === 'salida') {
                    return [
                        'mensaje' => '✅ ¡Salida registrada exitosamente! Gracias por tu jornada.',
                        'tipo' => 'exito'
                    ];
                } else {
                    return [
                        'mensaje' => 'ℹ️ Ya completaste tu jornada hoy.',
                        'tipo' => 'advertencia'
                    ];
                }
            } else {
                throw new Exception("Error al ejecutar el procedimiento almacenado");
            }

        } catch (PDOException $e) {
            error_log("Error PDO en PublicModel::registrarAsistencia: " . $e->getMessage());
            
            // Manejar errores específicos del SP
            if (strpos($e->getMessage(), 'Empleado no encontrado') !== false) {
                return [
                    'mensaje' => 'Empleado no encontrado o inactivo.',
                    'tipo' => 'error'
                ];
            } elseif (strpos($e->getMessage(), 'Jornada ya completada') !== false) {
                return [
                    'mensaje' => 'ℹ️ Ya completaste tu jornada hoy.',
                    'tipo' => 'advertencia'
                ];
            } else {
                return [
                    'mensaje' => 'Error del sistema. Por favor, intenta nuevamente.',
                    'tipo' => 'error'
                ];
            }
        } catch (Exception $e) {
            error_log("Error en PublicModel::registrarAsistencia: " . $e->getMessage());
            return [
                'mensaje' => 'Error inesperado. Contacta al administrador.',
                'tipo' => 'error'
            ];
        }
    }

    /**
     * Valida que la cédula contenga solo números y tenga longitud razonable
     * 
     * @param string $cedula
     * @return bool
     */
    private function validarCedula($cedula) {
        return preg_match('/^\d{5,20}$/', $cedula);
    }

    /**
     * Verifica si un empleado existe y está activo
     * 
     * @param string $cedula
     * @return bool
     */
    private function existeEmpleadoActivo($cedula) {
        $sql = "SELECT COUNT(*) FROM empleados WHERE cedula = ? AND activo = TRUE";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, $cedula, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Determina si el último registro fue ingreso o salida
     * 
     * @param string $cedula
     * @return string|null 'ingreso', 'salida', o null si ya completó jornada
     */
    private function determinarTipoRegistro($cedula) {
        $hoy = date('Y-m-d');
        
        $sql = "SELECT hora_ingreso, hora_salida FROM registros WHERE cedula = ? AND fecha = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, $cedula, PDO::PARAM_STR);
        $stmt->bindValue(2, $hoy, PDO::PARAM_STR);
        $stmt->execute();
        
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($registro) {
            if ($registro['hora_ingreso'] !== null && $registro['hora_salida'] === null) {
                return 'salida'; // Acaba de registrar salida
            } elseif ($registro['hora_ingreso'] !== null && $registro['hora_salida'] !== null) {
                return null; // Ya completó jornada
            } else {
                return 'ingreso'; // Acaba de registrar ingreso
            }
        }
        
        return 'ingreso'; // Primer registro del día
    }
}