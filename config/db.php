<?php
require_once __DIR__ . '/seguridad.php';
// MODO MANTENIMIENTO: casi todo el sistema (login, páginas, AJAX) carga este archivo.
// Si config/MANTENIMIENTO existe, aquí se corta con el letrero (salvo el equipo de pruebas).
require_once __DIR__ . '/mantenimiento.php';
bloquearSiMantenimiento();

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

    public function __construct()
    {
        // Credenciales propias del servidor: config/db_credenciales.php (NO va a GitHub).
        // Si ese archivo no existe, se usan los valores de arriba (desarrollo local).
        $archivo = __DIR__ . '/db_credenciales.php';
        if (is_file($archivo)) {
            $c = include $archivo;
            if (is_array($c)) {
                $this->host     = $c['host']     ?? $this->host;
                $this->db_name  = $c['db_name']  ?? $this->db_name;
                $this->username = $c['username'] ?? $this->username;
                $this->password = $c['password'] ?? $this->password;
            }
        }
    }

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
            // El detalle (usuario, host) va solo al log del servidor, nunca a la pantalla.
            error_log('EduRMP BD: ' . $exception->getMessage());
            http_response_code(503);
            exit('El sistema no está disponible en este momento. Intenta más tarde.');
        }

        return $this->conn;
    }
}