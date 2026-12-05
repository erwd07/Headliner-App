<?php
class Database {

    private $host;
    private $db;
    private $user;
    private $pass;

    public $conn;

    public function __construct() {
        $this->host = getenv('CH_DB_HOST') ?: 'localhost';
        $this->db = getenv('CH_DB_NAME') ?: 'headliner';
        $this->user = getenv('CH_DB_USER') ?: 'root';
        $this->pass = getenv('CH_DB_PASS') !== false ? getenv('CH_DB_PASS') : 'root';
        try {
            $this->conn = new PDO(
                "mysql:host=".$this->host.";dbname=".$this->db.";charset=utf8mb4",
                $this->user,
                $this->pass,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
            );

            $this->conn->exec("SET time_zone = '+08:00'");
            // Set PDO to throw exceptions on errors
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        } catch(PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(503);
            exit('The service is temporarily unavailable. Please try again later.');
        }
    }
}
    