<?php
// config/database.php

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "db_point_pelanggaran";
    public $conn;
    
    public function __construct() {
        $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
        
        if ($this->conn->connect_error) {
            die("Koneksi database gagal: " . $this->conn->connect_error);
        }
        
        $this->conn->set_charset("utf8");
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public function escape($data) {
        return $this->conn->real_escape_string($data);
    }
    
    public function query($sql) {
        return $this->conn->query($sql);
    }
}