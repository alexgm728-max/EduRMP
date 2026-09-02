<?php
/**
 * Clase Database
 * * Se encarga de gestionar la conexión a la base de datos MySQL utilizando PDO.
 * Implementa el patrón Singleton o conexión directa para ser reutilizada en los modelos.
 */

class Database
{
    private $host = "localhost";
    private $db_name = "edu_rmp_db";
    private $username = "root";
    private $password = "";
    public $conn;

    /**
     * Obtiene la conexión a la base de datos.
     * * return PDO|null Retorna la instancia de conexión PDO o null si falla.
     */

    public function getConnection()
    {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );

            // Configuración de seguridad y errores
            $this->conn->exec("set names utf8mb4"); 
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); 
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); 

        } catch (PDOException $exception) {
            echo "Error de conexión: " . $exception->getMessage();
        }

        return $this->conn;
    }
}
