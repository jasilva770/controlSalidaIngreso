<?php
/**
 * Clase de conexión a la base de datos MySQL
 * Sistema de Registro de Ingreso y Salida
 */

class Database {
    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;

    /**
     * Constructor - inicializa los parámetros de conexión
     */
    public function __construct() {
        // Cargar configuración desde archivo o variables de entorno
        $this->host = $_ENV['DB_HOST'] ?? 'localhost';
        $this->db_name = $_ENV['DB_NAME'] ?? 'sistema_asistencia';
        $this->username = $_ENV['DB_USER'] ?? 'webuser';
        $this->password = $_ENV['DB_PASS'] ?? 'webpass123';
    }

    /**
     * Establece la conexión a la base de datos
     * 
     * @return PDO|null Objeto de conexión o null si falla
     */
    public function getConnection() {
        if ($this->conn === null) {
            try {
                // Cadena de conexión DSN
                $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
                
                // Opciones de conexión
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ];
                
                // Crear conexión
                $this->conn = new PDO($dsn, $this->username, $this->password, $options);
                
                // Configurar zona horaria (importante para triggers y fechas)
                $this->conn->exec("SET time_zone = '-05:00'"); // Ajustar según tu zona horaria
                
            } catch (PDOException $e) {
                error_log("Error de conexión a la base de datos: " . $e->getMessage());
                throw new Exception("Error al conectar con la base de datos. Contacta al administrador.");
            }
        }
        
        return $this->conn;
    }

    /**
     * Cierra la conexión a la base de datos
     */
    public function closeConnection() {
        $this->conn = null;
    }

    /**
     * Ejecuta un procedimiento almacenado con parámetros
     * 
     * @param string $procedure Nombre del procedimiento
     * @param array $params Parámetros para el procedimiento
     * @return PDOStatement|bool Resultado de la ejecución
     */
    public function callProcedure($procedure, $params = []) {
        try {
            $connection = $this->getConnection();
            
            // Construir placeholders para los parámetros
            $placeholders = str_repeat('?,', count($params) - 1) . '?';
            $sql = "CALL {$procedure}({$placeholders})";
            
            $stmt = $connection->prepare($sql);
            
            // Enlazar parámetros
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, $this->getPDOType($value));
            }
            
            $stmt->execute();
            return $stmt;
            
        } catch (PDOException $e) {
            error_log("Error al llamar al procedimiento {$procedure}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Determina el tipo PDO apropiado para un valor
     * 
     * @param mixed $value
     * @return int Constante PDO::PARAM_*
     */
    private function getPDOType($value) {
        if (is_int($value)) {
            return PDO::PARAM_INT;
        } elseif (is_bool($value)) {
            return PDO::PARAM_BOOL;
        } elseif (is_null($value)) {
            return PDO::PARAM_NULL;
        } else {
            return PDO::PARAM_STR;
        }
    }

    /**
     * Inicia una transacción
     */
    public function beginTransaction() {
        $connection = $this->getConnection();
        $connection->beginTransaction();
    }

    /**
     * Confirma una transacción
     */
    public function commit() {
        $connection = $this->getConnection();
        $connection->commit();
    }

    /**
     * Revierte una transacción
     */
    public function rollback() {
        $connection = $this->getConnection();
        $connection->rollback();
    }

    /**
     * Verifica si hay una transacción activa
     * 
     * @return bool
     */
    public function inTransaction() {
        $connection = $this->getConnection();
        return $connection->inTransaction();
    }
}