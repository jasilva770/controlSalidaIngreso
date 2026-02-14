<?php
/**
 * Modelo para gestión de empleados
 * Sistema de Registro de Ingreso y Salida
 */

class EmpleadoModel {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    /**
     * Crea un nuevo empleado
     * 
     * @param array $datos Datos del empleado
     * @return array Resultado de la operación
     */
    public function crearEmpleado($datos) {
        try {
            // Validar datos requeridos
            $errores = $this->validarDatosEmpleado($datos);
            if (!empty($errores)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Datos inválidos: ' . implode(', ', $errores),
                    'tipo' => 'error'
                ];
            }

            // Construir horario semanal en formato JSON
            $horario_semanal = $this->construirHorarioSemanal($datos['horario'] ?? []);

            // Llamar al procedimiento almacenado
            $sql = "CALL sp_crear_empleado(?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $datos['cedula'], PDO::PARAM_STR);
            $stmt->bindValue(2, $datos['nombre'], PDO::PARAM_STR);
            $stmt->bindValue(3, $datos['telefono'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(4, $datos['cargo'], PDO::PARAM_STR);
            $stmt->bindValue(5, json_encode($horario_semanal), PDO::PARAM_STR);

            if ($stmt->execute()) {
                return [
                    'exito' => true,
                    'mensaje' => 'Empleado creado exitosamente.',
                    'tipo' => 'exito'
                ];
            } else {
                throw new Exception("Error al ejecutar el procedimiento almacenado");
            }

        } catch (PDOException $e) {
            error_log("Error PDO en EmpleadoModel::crearEmpleado: " . $e->getMessage());
            
            if (strpos($e->getMessage(), 'Empleado con esta cédula ya existe') !== false) {
                return [
                    'exito' => false,
                    'mensaje' => 'La cédula ya está registrada.',
                    'tipo' => 'error'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al crear el empleado. Contacta al administrador.',
                    'tipo' => 'error'
                ];
            }
        } catch (Exception $e) {
            error_log("Error en EmpleadoModel::crearEmpleado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error inesperado. Contacta al administrador.',
                'tipo' => 'error'
            ];
        }
    }

    /**
     * Importa empleados desde un archivo Excel
     * 
     * @param string $archivo_ruta Ruta del archivo Excel
     * @return array Resultado de la importación
     */
    public function importarEmpleadosExcel($archivo_ruta) {
        try {
            // Verificar que el archivo exista
            if (!file_exists($archivo_ruta)) {
                throw new Exception("Archivo no encontrado");
            }

            // Verificar extensión
            $extension = pathinfo($archivo_ruta, PATHINFO_EXTENSION);
            if (strtolower($extension) !== 'xlsx') {
                throw new Exception("Formato de archivo no válido. Solo se aceptan archivos .xlsx");
            }

            // Cargar hoja de cálculo (requiere PhpSpreadsheet)
            if (!class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
                throw new Exception("Librería PhpSpreadsheet no instalada");
            }

            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
            $spreadsheet = $reader->load($archivo_ruta);
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            if (count($rows) < 2) {
                throw new Exception("El archivo está vacío o no tiene datos");
            }

            // Eliminar errores previos de importación
            $this->limpiarErroresImportacion();

            $importados = 0;
            $errores = [];

            // Procesar cada fila (omitir encabezado)
            for ($i = 1; $i < count($rows); $i++) {
                $fila = $rows[$i];
                
                // Saltar filas vacías
                if (empty(array_filter($fila))) {
                    continue;
                }

                // Validar que tenga al menos cédula y nombre
                if (empty($fila[0]) || empty($fila[1])) {
                    $this->registrarErrorImportacion($fila[0] ?? 'FILA_' . ($i + 1), 'Faltan campos obligatorios (cédula o nombre)');
                    continue;
                }

                $datos_empleado = [
                    'cedula' => trim($fila[0]),
                    'nombre' => trim($fila[1]),
                    'telefono' => !empty($fila[2]) ? trim($fila[2]) : null,
                    'cargo' => !empty($fila[3]) ? trim($fila[3]) : 'Sin cargo',
                    'horario' => $this->parsearHorarioDesdeExcel($fila[4] ?? null)
                ];

                // Validar datos
                $errores_validacion = $this->validarDatosEmpleado($datos_empleado);
                if (!empty($errores_validacion)) {
                    $this->registrarErrorImportacion($datos_empleado['cedula'], implode(', ', $errores_validacion));
                    continue;
                }

                // Llamar al SP de importación
                $horario_json = json_encode($this->construirHorarioSemanal($datos_empleado['horario']));
                $sql = "CALL sp_importar_empleado(?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(1, $datos_empleado['cedula'], PDO::PARAM_STR);
                $stmt->bindValue(2, $datos_empleado['nombre'], PDO::PARAM_STR);
                $stmt->bindValue(3, $datos_empleado['telefono'], PDO::PARAM_STR);
                $stmt->bindValue(4, $datos_empleado['cargo'], PDO::PARAM_STR);
                $stmt->bindValue(5, $horario_json, PDO::PARAM_STR);
                
                if ($stmt->execute()) {
                    $importados++;
                } else {
                    $this->registrarErrorImportacion($datos_empleado['cedula'], 'Error al importar empleado');
                }
            }

            return [
                'exito' => true,
                'mensaje' => "Importación completada. {$importados} empleados procesados.",
                'tipo' => 'exito',
                'importados' => $importados
            ];

        } catch (Exception $e) {
            error_log("Error en EmpleadoModel::importarEmpleadosExcel: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar el archivo Excel: ' . $e->getMessage(),
                'tipo' => 'error'
            ];
        }
    }

    /**
     * Obtiene todos los empleados activos
     * 
     * @return array Lista de empleados
     */
    public function obtenerEmpleadosActivos() {
        try {
            $sql = "SELECT cedula, nombre_completo, telefono, cargo, activo FROM empleados ORDER BY nombre_completo";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en EmpleadoModel::obtenerEmpleadosActivos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Desactiva un empleado
     * 
     * @param string $cedula
     * @return array Resultado de la operación
     */
    public function desactivarEmpleado($cedula) {
        try {
            $sql = "CALL sp_desactivar_empleado(?)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $cedula, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                return [
                    'exito' => true,
                    'mensaje' => 'Empleado desactivado exitosamente.',
                    'tipo' => 'exito'
                ];
            } else {
                throw new Exception("Error al desactivar empleado");
            }
        } catch (Exception $e) {
            error_log("Error en EmpleadoModel::desactivarEmpleado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al desactivar el empleado.',
                'tipo' => 'error'
            ];
        }
    }

    /**
     * Genera la plantilla Excel para descarga
     * 
     * @return string Ruta del archivo generado
     */
    public function generarPlantillaExcel() {
        try {
            if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
                throw new Exception("Librería PhpSpreadsheet no instalada");
            }

            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Encabezados
            $sheet->setCellValue('A1', 'Cédula');
            $sheet->setCellValue('B1', 'Nombre Completo');
            $sheet->setCellValue('C1', 'Teléfono');
            $sheet->setCellValue('D1', 'Cargo');
            $sheet->setCellValue('E1', 'Horario Semanal (JSON)');

            // Ejemplo de fila
            $ejemplo_horario = '{"lunes":"08:00-17:00","martes":"08:00-17:00","miercoles":"08:00-17:00","jueves":"08:00-17:00","viernes":"08:00-17:00","sabado":null,"domingo":null}';
            $sheet->setCellValue('A2', '123456789');
            $sheet->setCellValue('B2', 'Juan Pérez');
            $sheet->setCellValue('C2', '3001234567');
            $sheet->setCellValue('D2', 'Desarrollador');
            $sheet->setCellValue('E2', $ejemplo_horario);

            // Estilo básico
            $sheet->getStyle('A1:E1')->getFont()->setBold(true);
            $sheet->getColumnDimension('A')->setWidth(15);
            $sheet->getColumnDimension('B')->setWidth(25);
            $sheet->getColumnDimension('C')->setWidth(15);
            $sheet->getColumnDimension('D')->setWidth(20);
            $sheet->getColumnDimension('E')->setWidth(50);

            // Guardar archivo temporal
            $filename = 'plantilla_empleados_' . date('Ymd_His') . '.xlsx';
            $filepath = sys_get_temp_dir() . '/' . $filename;
            
            $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save($filepath);

            return $filepath;

        } catch (Exception $e) {
            error_log("Error en EmpleadoModel::generarPlantillaExcel: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Valida los datos de un empleado
     * 
     * @param array $datos
     * @return array Errores de validación
     */
    private function validarDatosEmpleado($datos) {
        $errores = [];

        if (empty($datos['cedula']) || !preg_match('/^\d{5,20}$/', $datos['cedula'])) {
            $errores[] = 'Cédula inválida';
        }

        if (empty($datos['nombre']) || strlen($datos['nombre']) < 2) {
            $errores[] = 'Nombre inválido';
        }

        if (empty($datos['cargo'])) {
            $errores[] = 'Cargo es requerido';
        }

        return $errores;
    }

    /**
     * Construye el horario semanal en formato correcto
     * 
     * @param array $horario_dias
     * @return array
     */
    private function construirHorarioSemanal($horario_dias) {
        $dias_semana = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];
        $horario = [];

        foreach ($dias_semana as $dia) {
            $valor = $horario_dias[$dia] ?? null;
            if (!empty($valor) && $this->validarRangoHorario($valor)) {
                $horario[$dia] = $valor;
            } else {
                $horario[$dia] = null;
            }
        }

        return $horario;
    }

    /**
     * Valida un rango horario en formato HH:MM-HH:MM
     * 
     * @param string $rango
     * @return bool
     */
    private function validarRangoHorario($rango) {
        if (empty($rango)) {
            return false;
        }
        
        $partes = explode('-', $rango);
        if (count($partes) !== 2) {
            return false;
        }
        
        return $this->validarHora($partes[0]) && $this->validarHora($partes[1]);
    }

    /**
     * Valida una hora en formato HH:MM
     * 
     * @param string $hora
     * @return bool
     */
    private function validarHora($hora) {
        $d = DateTime::createFromFormat('H:i', $hora);
        return $d && $d->format('H:i') === $hora;
    }

    /**
     * Parsea el horario desde el formato Excel
     * 
     * @param string|null $horario_excel
     * @return array
     */
    private function parsearHorarioDesdeExcel($horario_excel) {
        if (empty($horario_excel)) {
            return [];
        }
        
        // Intentar decodificar como JSON
        $horario = json_decode($horario_excel, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $horario;
        }
        
        // Si no es JSON válido, tratar como string simple
        return ['lunes' => $horario_excel];
    }

    /**
     * Registra un error de importación
     * 
     * @param string $cedula
     * @param string $error
     */
    private function registrarErrorImportacion($cedula, $error) {
        try {
            $sql = "INSERT INTO errores_importacion (cedula, error) VALUES (?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(1, $cedula, PDO::PARAM_STR);
            $stmt->bindValue(2, $error, PDO::PARAM_STR);
            $stmt->execute();
        } catch (Exception $e) {
            // No hacer nada si falla el registro de errores
        }
    }

    /**
     * Limpia los errores de importación previos
     */
    private function limpiarErroresImportacion() {
        try {
            $sql = "DELETE FROM errores_importacion";
            $this->db->exec($sql);
        } catch (Exception $e) {
            // No hacer nada si falla
        }
    }

    /**
     * Obtiene los errores de importación recientes
     * 
     * @return array
     */
    public function obtenerErroresImportacion() {
        try {
            $sql = "SELECT cedula, error FROM errores_importacion ORDER BY fecha_proceso DESC";
            $stmt = $this->db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
}