<?php
// Headers primero
header('Content-Type: application/json');

session_start();

// Verificar si es administrador
if (!isset($_SESSION['admin'])) {
    echo json_encode(["status" => "error", "mensaje" => "Acceso no autorizado"]);
    exit;
}

include "conexion.php";

try {
    $query = "SELECT id, matricula, nombre, apellido, correo FROM alumnos WHERE activo = 1 ORDER BY matricula ASC";
    $result = $conexion->query($query);

    if (!$result) {
        throw new Exception("Error en consulta: " . $conexion->error);
    }

    $alumnos = [];
    while ($row = $result->fetch_assoc()) {
        $alumnos[] = $row;
    }

    // Siempre devolver un array, incluso si está vacío
    echo json_encode($alumnos);
    
} catch (Exception $e) {
    error_log("Error en obtener_alumnos: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error al obtener alumnos"]);
}

$conexion->close();
?>