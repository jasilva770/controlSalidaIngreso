<?php
/**
 * Controlador para gestión de empleados
 * Sistema de Registro de Ingreso y Salida
 */

require_once ROOT . '/models/Database.php';
require_once ROOT . '/models/EmpleadoModel.php';

class EmpleadoController {
    private $empleadoModel;

    public function __construct() {
        // Obtener conexión desde la sesión
        $database = new Database();
        $connection = $database->getConnection();
        $this->modelo = new Modelo($connection);
    }

    /**
     * Muestra el listado de empleados
     */
    public function listar() {
        try {
            $empleados = $this->empleadoModel->obtenerEmpleadosActivos();
            $errores_importacion = $this->empleadoModel->obtenerErroresImportacion();
            
            // Verificar si hay mensaje de resultado previo
            $mensaje = $_SESSION['mensaje'] ?? '';
            $tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
            
            // Limpiar mensajes de sesión
            unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);
            
            include 'views/admin/empleados.php';
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al cargar el listado de empleados: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=dashboard');
            exit();
        }
    }

    /**
     * Crea un nuevo empleado
     */
    public function crear($datos) {
        try {
            // Validar datos requeridos
            if (empty($datos['cedula']) || empty($datos['nombre']) || empty($datos['cargo'])) {
                throw new Exception("Todos los campos marcados con * son requeridos.");
            }

            $resultado = $this->empleadoModel->crearEmpleado($datos);
            
            if ($resultado['exito']) {
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = 'exito';
            } else {
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = 'error';
            }
            
            header('Location: ?action=empleados');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al crear el empleado: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=empleados');
            exit();
        }
    }

    /**
     * Importa empleados desde un archivo Excel
     */
    public function importarExcel($archivo) {
        try {
            // Validar que se haya subido un archivo
            if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("No se ha seleccionado ningún archivo o hubo un error en la subida.");
            }

            // Validar tipo de archivo
            $tipo_archivo = mime_content_type($archivo['tmp_name']);
            $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
            
            if ($extension !== 'xlsx') {
                throw new Exception("Solo se permiten archivos Excel (.xlsx).");
            }

            // Mover archivo a ubicación temporal segura
            $temp_dir = sys_get_temp_dir();
            $temp_file = $temp_dir . '/import_empleados_' . uniqid() . '.xlsx';
            
            if (!move_uploaded_file($archivo['tmp_name'], $temp_file)) {
                throw new Exception("Error al guardar el archivo temporal.");
            }

            // Procesar la importación
            $resultado = $this->empleadoModel->importarEmpleadosExcel($temp_file);
            
            // Eliminar archivo temporal
            if (file_exists($temp_file)) {
                unlink($temp_file);
            }

            if ($resultado['exito']) {
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = 'exito';
            } else {
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = 'error';
            }
            
            header('Location: ?action=empleados');
            exit();
            
        } catch (Exception $e) {
            // Limpiar archivo temporal si existe
            if (isset($temp_file) && file_exists($temp_file)) {
                unlink($temp_file);
            }
            
            $_SESSION['mensaje'] = 'Error al importar empleados: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=empleados');
            exit();
        }
    }

    /**
     * Descarga la plantilla Excel para empleados
     */
    public function descargarPlantilla() {
        try {
            $plantilla_path = $this->empleadoModel->generarPlantillaExcel();
            
            if (file_exists($plantilla_path)) {
                // Forzar descarga del archivo
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="plantilla_empleados.xlsx"');
                header('Content-Length: ' . filesize($plantilla_path));
                readfile($plantilla_path);
                
                // Eliminar archivo temporal
                unlink($plantilla_path);
                exit();
            } else {
                throw new Exception("Error al generar la plantilla.");
            }
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al descargar la plantilla: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=empleados');
            exit();
        }
    }

    /**
     * Desactiva un empleado
     */
    public function desactivar($cedula) {
        try {
            if (empty($cedula)) {
                throw new Exception("Cédula no especificada.");
            }

            $resultado = $this->empleadoModel->desactivarEmpleado($cedula);
            
            if ($resultado['exito']) {
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = 'exito';
            } else {
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = 'error';
            }
            
            header('Location: ?action=empleados');
            exit();
            
        } catch (Exception $e) {
            $_SESSION['mensaje'] = 'Error al desactivar el empleado: ' . $e->getMessage();
            $_SESSION['tipo_mensaje'] = 'error';
            header('Location: ?action=empleados');
            exit();
        }
    }
}