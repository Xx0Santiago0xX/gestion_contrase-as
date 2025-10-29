<?php
// Headers primero
header('Content-Type: application/json');

session_start();
include "conexion.php";

// Verificar si es administrador
if (!isset($_SESSION['admin'])) {
    echo json_encode(["status" => "error", "mensaje" => "Acceso no autorizado"]);
    exit;
}

try {
    // Obtener todos los tickets ordenados por fecha (más recientes primero)
    $query = "SELECT id, matricula, nombre, apellido, correo, telefono, carrera, semestre, motivo, estado, fecha_creacion 
              FROM tickets 
              ORDER BY 
                CASE estado 
                    WHEN 'pendiente' THEN 1
                    WHEN 'en_proceso' THEN 2
                    WHEN 'completado' THEN 3
                    WHEN 'rechazado' THEN 4
                END, 
                fecha_creacion DESC";
    
    $result = $conexion->query($query);

    if (!$result) {
        throw new Exception("Error en consulta: " . $conexion->error);
    }

    $tickets = [];
    while ($row = $result->fetch_assoc()) {
        $tickets[] = $row;
    }

    // Siempre devolver un array, incluso si está vacío
    echo json_encode($tickets);
    
} catch (Exception $e) {
    error_log("Error en obtener_tickets: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error al obtener tickets"]);
}

$conexion->close();
?>