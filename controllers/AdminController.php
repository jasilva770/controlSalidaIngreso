<?php
/**
 * Controlador para el dashboard y configuración del sistema
 * Sistema de Registro de Ingreso y Salida
 */

require_once ROOT . '/models/Database.php';


class AdminController {
    private $db;

    public function __construct() {
        // Obtener conexión desde la sesión
        $database = new Database();
        $connection = $database->getConnection();
        $this->modelo = new Modelo($connection);
    }

    /**
     * Muestra el dashboard con KPIs y registros recientes
     */
    public function dashboard() {
        try {
            $kpi = $this->obtenerKPIs();
            $registros_recientes = $this->obtenerRegistrosRecientes();
            
            include 'views/admin/dashboard.php';
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al cargar el dashboard: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=login');
            exit();
        }
    }

    /**
     * Muestra el formulario de configuración
     */
    public function configuracion() {
        try {
            $configuracion = $this->obtenerConfiguracion();
            include 'views/admin/configuracion.php';
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al cargar la configuración: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=dashboard');
            exit();
        }
    }

    /**
     * Guarda la configuración del sistema
     */
    public function guardarConfiguracion($datos) {
        try {
            // Validar y sanitizar datos
            $config_valida = [
                'tolerancia_minutos' => max(0, min(60, (int)($datos['tolerancia_minutos'] ?? 15))),
                'hora_salida_forzada' => $this->validarHora($datos['hora_salida_forzada'] ?? '23:59'),
                'registro_fuera_horario' => isset($datos['registro_fuera_horario']) ? '1' : '0',
                'nombre_empresa' => substr(trim($datos['nombre_empresa'] ?? 'Empresa S.A.S.'), 0, 100)
            ];

            // Actualizar cada parámetro en la base de datos
            foreach ($config_valida as $parametro => $valor) {
                $sql = "UPDATE configuracion_sistema SET valor = ? WHERE parametro = ?";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(1, $valor, PDO::PARAM_STR);
                $stmt->bindValue(2, $parametro, PDO::PARAM_STR);
                $stmt->execute();
            }

            $_SESSION['mensaje'] = 'Configuración guardada exitosamente.';
            $_SESSION['tipo_mensaje'] = 'exito';
            header('Location: ?action=configuracion');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al guardar la configuración: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=configuracion');
            exit();
        }
    }

    /**
     * Obtiene los KPIs para el dashboard
     */
    private function obtenerKPIs() {
        $hoy = date('Y-m-d');
        
        // Empleados registrados
        $sql1 = "SELECT COUNT(*) FROM empleados WHERE activo = TRUE";
        $empleados_registrados = $this->db->query($sql1)->fetchColumn();
        
        // Empleados presentes hoy
        $sql2 = "SELECT COUNT(DISTINCT cedula) FROM registros WHERE fecha = ? AND hora_ingreso IS NOT NULL";
        $stmt2 = $this->db->prepare($sql2);
        $stmt2->bindValue(1, $hoy, PDO::PARAM_STR);
        $stmt2->execute();
        $empleados_presentes = $stmt2->fetchColumn();
        
        // Empleados con retraso hoy
        $sql3 = "SELECT COUNT(*) FROM reporte_diario_empleado WHERE fecha = ? AND minutos_retraso > 0";
        $stmt3 = $this->db->prepare($sql3);
        $stmt3->bindValue(1, $hoy, PDO::PARAM_STR);
        $stmt3->execute();
        $empleados_retraso = $stmt3->fetchColumn();
        
        // Jornadas incompletas (ingreso sin salida)
        $sql4 = "SELECT COUNT(*) FROM registros WHERE fecha = ? AND hora_ingreso IS NOT NULL AND hora_salida IS NULL";
        $stmt4 = $this->db->prepare($sql4);
        $stmt4->bindValue(1, $hoy, PDO::PARAM_STR);
        $stmt4->execute();
        $jornadas_incompletas = $stmt4->fetchColumn();
        
        return [
            'empleados_registrados' => (int)$empleados_registrados,
            'empleados_presentes' => (int)$empleados_presentes,
            'empleados_retraso' => (int)$empleados_retraso,
            'jornadas_incompletas' => (int)$jornadas_incompletas
        ];
    }

    /**
     * Obtiene los registros recientes para el monitor en vivo
     */
    private function obtenerRegistrosRecientes() {
        $sql = "
            SELECT 
                e.nombre_completo,
                r.cedula,
                r.hora_ingreso,
                r.hora_salida,
                r.fecha,
                CASE 
                    WHEN r.hora_salida IS NOT NULL THEN 'salida'
                    ELSE 'ingreso'
                END as tipo,
                CASE 
                    WHEN rd.minutos_retraso > 0 THEN 'retraso'
                    WHEN rd.estado = 'fuera_horario' THEN 'fuera_horario'
                    ELSE 'puntual'
                END as estado
            FROM registros r
            INNER JOIN empleados e ON r.cedula = e.cedula
            LEFT JOIN reporte_diario_empleado rd ON r.cedula = rd.cedula AND r.fecha = rd.fecha
            WHERE r.fecha = ?
            ORDER BY r.id DESC
            LIMIT 20
        ";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, date('Y-m-d'), PDO::PARAM_STR);
        $stmt->execute();
        
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Agregar hora_registro para mostrar en la vista
        foreach ($registros as &$registro) {
            $registro['hora_registro'] = $registro['hora_salida'] ?? $registro['hora_ingreso'];
        }
        
        return $registros;
    }

    /**
     * Obtiene la configuración actual del sistema
     */
    private function obtenerConfiguracion() {
        $sql = "SELECT parametro, valor FROM configuracion_sistema";
        $stmt = $this->db->query($sql);
        $config = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $config[$row['parametro']] = $row['valor'];
        }
        
        return $config;
    }

    /**
     * Valida una hora en formato HH:MM
     */
    private function validarHora($hora) {
        $d = DateTime::createFromFormat('H:i', $hora);
        return $d && $d->format('H:i') === $hora ? $hora : '23:59';
    }
}