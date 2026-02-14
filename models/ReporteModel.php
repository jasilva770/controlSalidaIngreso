<?php
/**
 * Modelo para gestión de reportes de asistencia
 * Sistema de Registro de Ingreso y Salida
 */

class ReporteModel {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * Genera un reporte de asistencia basado en filtros
     * 
     * @param string $fecha_inicio (formato: YYYY-MM-DD)
     * @param string $fecha_fin (formato: YYYY-MM-DD)
     * @param string|null $cedula (opcional)
     * @return array Datos del reporte y resumen
     */
    public function generarReporte($fecha_inicio, $fecha_fin, $cedula = null) {
        try {
            // Validar fechas
            if (!$this->validarFecha($fecha_inicio) || !$this->validarFecha($fecha_fin)) {
                throw new Exception("Fechas inválidas");
            }
            
            if (strtotime($fecha_inicio) > strtotime($fecha_fin)) {
                throw new Exception("La fecha de inicio no puede ser mayor que la fecha fin");
            }

            // Llamar al procedimiento almacenado
            $sql = "CALL sp_generar_reporte_asistencia(?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $fecha_inicio, PDO::PARAM_STR);
            $stmt->bindValue(2, $fecha_fin, PDO::PARAM_STR);
            $stmt->bindValue(3, $cedula, PDO::PARAM_STR);
            $stmt->execute();

            $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $stmt->closeCursor();

            if (empty($resultados)) {
                return [
                    'datos' => [],
                    'resumen' => []
                ];
            }

            // Procesar datos para la vista
            $datos_procesados = $this->procesarDatosReporte($resultados);
            $resumen_general = $this->calcularResumenGeneral($datos_procesados);

            return [
                'datos' => $datos_procesados,
                'resumen' => $resumen_general
            ];

        } catch (Exception $e) {
            error_log("Error en ReporteModel::generarReporte: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Obtiene lista de empleados activos para el filtro
     * 
     * @return array Lista de empleados
     */
    public function obtenerEmpleadosActivos() {
        try {
            $sql = "SELECT cedula, nombre_completo FROM empleados WHERE activo = TRUE ORDER BY nombre_completo";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en ReporteModel::obtenerEmpleadosActivos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Valida si una cadena es una fecha válida en formato YYYY-MM-DD
     * 
     * @param string $fecha
     * @return bool
     */
    private function validarFecha($fecha) {
        $d = DateTime::createFromFormat('Y-m-d', $fecha);
        return $d && $d->format('Y-m-d') === $fecha;
    }

    /**
     * Procesa los resultados del SP para la vista
     * 
     * @param array $resultados
     * @return array
     */
    private function procesarDatosReporte($resultados) {
        $datos_agrupados = [];
        
        foreach ($resultados as $fila) {
            $cedula = $fila['cedula'] ?? $fila['nombre_completo']; // Ajustar según tu SP
            
            if (!isset($datos_agrupados[$cedula])) {
                $datos_agrupados[$cedula] = [
                    'nombre_completo' => $fila['nombre_completo'],
                    'cedula' => $fila['cedula'] ?? '',
                    'dias_trabajados' => 0,
                    'horas_totales' => 0, // En minutos
                    'retraso_total' => 0, // En minutos
                    'ausencias' => 0
                ];
            }
            
            // Contar días trabajados
            if ($fila['estado'] === 'completo' || $fila['estado'] === 'incompleto') {
                $datos_agrupados[$cedula]['dias_trabajados']++;
            }
            
            // Sumar horas trabajadas (convertir TIME a minutos)
            if (!empty($fila['horas_trabajadas'])) {
                $horas_minutos = $this->timeToMinutes($fila['horas_trabajadas']);
                $datos_agrupados[$cedula]['horas_totales'] += $horas_minutos;
            }
            
            // Sumar retraso
            $datos_agrupados[$cedula]['retraso_total'] += (int)$fila['minutos_retraso'];
        }
        
        // Convertir horas totales a formato HH:MM y retraso a "X min"
        foreach ($datos_agrupados as &$empleado) {
            $empleado['horas_totales'] = $this->minutesToTime($empleado['horas_totales']);
            $empleado['retraso_total'] = $empleado['retraso_total'] . ' min';
        }
        
        return array_values($datos_agrupados);
    }

    /**
     * Calcula el resumen general del reporte
     * 
     * @param array $datos_procesados
     * @return array
     */
    private function calcularResumenGeneral($datos_procesados) {
        $total_empleados = count($datos_procesados);
        $total_horas = 0;
        $total_retrasos = 0;
        $empleados_puntuales = 0;
        
        foreach ($datos_procesados as $empleado) {
            // Extraer horas totales en minutos
            $horas_minutos = $this->timeToMinutes($empleado['horas_totales']);
            $total_horas += $horas_minutos;
            
            // Extraer minutos de retraso
            $retraso_min = (int)str_replace(' min', '', $empleado['retraso_total']);
            $total_retrasos += $retraso_min;
            
            // Contar empleados puntuales (sin retraso)
            if ($retraso_min === 0) {
                $empleados_puntuales++;
            }
        }
        
        $promedio_horas_diarias = $total_empleados > 0 ? round($total_horas / $total_empleados / 60, 1) : 0;
        $puntualidad_global = $total_empleados > 0 ? round(($empleados_puntuales / $total_empleados) * 100, 1) : 0;
        
        return [
            'empleados_evaluados' => $total_empleados,
            'promedio_horas' => $promedio_horas_diarias,
            'puntualidad' => $puntualidad_global,
            'total_retrasos' => $total_retrasos
        ];
    }

    /**
     * Convierte TIME (HH:MM:SS) a minutos
     * 
     * @param string $time
     * @return int
     */
    private function timeToMinutes($time) {
        if (empty($time) || $time === '00:00:00') {
            return 0;
        }
        
        $parts = explode(':', $time);
        if (count($parts) >= 2) {
            return (int)$parts[0] * 60 + (int)$parts[1];
        }
        return 0;
    }

    /**
     * Convierte minutos a formato HH:MM
     * 
     * @param int $minutes
     * @return string
     */
    private function minutesToTime($minutes) {
        if ($minutes <= 0) {
            return '0:00';
        }
        
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        return $hours . ':' . str_pad($mins, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Genera un reporte en PDF (requiere TCPDF)
     * 
     * @param array $datos_reporte
     * @param array $resumen_general
     * @param string $fecha_inicio
     * @param string $fecha_fin
     * @param string $nombre_empresa
     * @return string Ruta del archivo PDF generado
     */
    public function generarPDF($datos_reporte, $resumen_general, $fecha_inicio, $fecha_fin, $nombre_empresa) {
        // Esta función se implementará cuando se integre TCPDF
        // Por ahora, lanzamos una excepción informativa
        throw new Exception("Funcionalidad de PDF no implementada aún. Requiere integración con TCPDF.");
    }

    /**
     * Genera un reporte en CSV
     * 
     * @param array $datos_reporte
     * @param string $filename
     * @return string Ruta del archivo CSV generado
     */
    public function generarCSV($datos_reporte, $filename = 'reporte_asistencia.csv') {
        $filepath = sys_get_temp_dir() . '/' . $filename;
        
        $fp = fopen($filepath, 'w');
        
        // Cabeceras
        fputcsv($fp, ['Nombre', 'Cédula', 'Días Trabajados', 'Horas Totales', 'Retraso Total', 'Ausencias']);
        
        // Datos
        foreach ($datos_reporte as $empleado) {
            fputcsv($fp, [
                $empleado['nombre_completo'],
                $empleado['cedula'],
                $empleado['dias_trabajados'],
                $empleado['horas_totales'],
                $empleado['retraso_total'],
                $empleado['ausencias']
            ]);
        }
        
        fclose($fp);
        return $filepath;
    }
}