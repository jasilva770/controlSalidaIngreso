<?php
/**
 * Controlador para gestión de reportes de asistencia
 * Sistema de Registro de Ingreso y Salida
 */

require_once ROOT . '/models/Database.php';
require_once ROOT . '/models/ReporteModel.php';
require_once ROOT . '/models/EmpleadoModel.php';

class ReporteController {
    private $reporteModel;
    private $empleadoModel;

    public function __construct() {
        // Obtener conexión desde la sesión
        $database = new Database();
        $connection = $database->getConnection();
        $this->modelo = new Modelo($connection);
    }

    /**
     * Muestra el formulario de reportes
     */
    public function formulario() {
        try {
            $empleados = $this->empleadoModel->obtenerEmpleadosActivos();
            
            // Fechas por defecto (últimos 30 días)
            $fecha_inicio = date('Y-m-d', strtotime('-30 days'));
            $fecha_fin = date('Y-m-d');
            
            include 'views/admin/reportes.php';
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al cargar el formulario de reportes: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=dashboard');
            exit();
        }
    }

    /**
     * Genera y muestra un reporte basado en los filtros
     */
    public function generar($fecha_inicio, $fecha_fin, $cedula = null) {
        try {
            // Validar fechas
            if (!$this->validarFecha($fecha_inicio) || !$this->validarFecha($fecha_fin)) {
                throw new Exception("Fechas inválidas. Use el formato AAAA-MM-DD.");
            }
            
            if (strtotime($fecha_inicio) > strtotime($fecha_fin)) {
                throw new Exception("La fecha de inicio no puede ser mayor que la fecha fin.");
            }

            // Validar cédula si se proporciona
            if ($cedula !== null && $cedula !== '' && !preg_match('/^\d{5,20}$/', $cedula)) {
                throw new Exception("Cédula inválida.");
            }

            // Obtener datos del reporte
            $resultado = $this->reporteModel->generarReporte($fecha_inicio, $fecha_fin, $cedula);
            $empleados = $this->empleadoModel->obtenerEmpleadosActivos();
            
            // Pasar datos a la vista
            $datos_reporte = $resultado['datos'];
            $resumen_general = $resultado['resumen'];
            
            include 'views/admin/reportes.php';
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al generar el reporte: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=reportes');
            exit();
        }
    }

    /**
     * Exporta el reporte a PDF
     */
    public function exportarPDF($fecha_inicio, $fecha_fin, $cedula = null) {
        try {
            // Validar parámetros
            if (!$this->validarFecha($fecha_inicio) || !$this->validarFecha($fecha_fin)) {
                throw new Exception("Fechas inválidas para exportación.");
            }

            // Obtener datos del reporte
            $resultado = $this->reporteModel->generarReporte($fecha_inicio, $fecha_fin, $cedula);
            
            if (empty($resultado['datos'])) {
                throw new Exception("No hay datos para exportar en el rango seleccionado.");
            }

            // Obtener nombre de la empresa desde configuración
            $nombre_empresa = $this->obtenerNombreEmpresa();

            // Generar PDF
            $pdf_path = $this->reporteModel->generarPDF(
                $resultado['datos'], 
                $resultado['resumen'], 
                $fecha_inicio, 
                $fecha_fin, 
                $nombre_empresa
            );

            // Forzar descarga del archivo
            if (file_exists($pdf_path)) {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="reporte_asistencia_' . date('Ymd') . '.pdf"');
                header('Content-Length: ' . filesize($pdf_path));
                readfile($pdf_path);
                unlink($pdf_path); // Eliminar archivo temporal
                exit();
            } else {
                throw new Exception("Error al generar el archivo PDF.");
            }

        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al exportar PDF: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=reportes');
            exit();
        }
    }

    /**
     * Exporta el reporte a CSV
     */
    public function exportarCSV($fecha_inicio, $fecha_fin, $cedula = null) {
        try {
            // Validar parámetros
            if (!$this->validarFecha($fecha_inicio) || !$this->validarFecha($fecha_fin)) {
                throw new Exception("Fechas inválidas para exportación.");
            }

            // Obtener datos del reporte
            $resultado = $this->reporteModel->generarReporte($fecha_inicio, $fecha_fin, $cedula);
            
            if (empty($resultado['datos'])) {
                throw new Exception("No hay datos para exportar en el rango seleccionado.");
            }

            // Generar CSV
            $csv_filename = 'reporte_asistencia_' . date('Ymd_His') . '.csv';
            $csv_path = $this->reporteModel->generarCSV($resultado['datos'], $csv_filename);

            // Forzar descarga del archivo
            if (file_exists($csv_path)) {
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="' . $csv_filename . '"');
                header('Content-Length: ' . filesize($csv_path));
                readfile($csv_path);
                unlink($csv_path); // Eliminar archivo temporal
                exit();
            } else {
                throw new Exception("Error al generar el archivo CSV.");
            }

        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al exportar CSV: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=reportes');
            exit();
        }
    }

    /**
     * Valida si una cadena es una fecha válida en formato YYYY-MM-DD
     */
    private function validarFecha($fecha) {
        $d = DateTime::createFromFormat('Y-m-d', $fecha);
        return $d && $d->format('Y-m-d') === $fecha;
    }

    /**
     * Obtiene el nombre de la empresa desde la configuración
     */
    private function obtenerNombreEmpresa() {
        try {
            $sql = "SELECT valor FROM configuracion_sistema WHERE parametro = 'nombre_empresa'";
            $stmt = $_SESSION['db_connection']->prepare($sql);
            $stmt->execute();
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            return $resultado ? $resultado['valor'] : 'Empresa S.A.S.';
        } catch (Exception $e) {
            return 'Empresa S.A.S.';
        }
    }
}