<?php
// Habilitar reporte de errores para desarrollo
error_reporting(E_ALL);
ini_set('display_errors', 0); // No mostrar en pantalla
ini_set('log_errors', 1);

$host = "localhost";
$user = "root";
$pass = "mysql";
$db   = "universidad";

// Headers para JSON
header('Content-Type: application/json');

try {
    $conexion = new mysqli($host, $user, $pass, $db);
    
    if ($conexion->connect_error) {
        throw new Exception("Error de conexión: " . $conexion->connect_error);
    }
    
    $conexion->set_charset("utf8");
    
} catch (Exception $e) {
    echo json_encode([
        "status" => "error", 
        "mensaje" => "Error de base de datos: " . $e->getMessage()
    ]);
    exit;
}
?>