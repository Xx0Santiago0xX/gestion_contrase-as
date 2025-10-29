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

// Obtener ID del ticket
$ticket_id = intval($_GET['id'] ?? 0);

if ($ticket_id <= 0) {
    echo json_encode(["status" => "error", "mensaje" => "ID de ticket no válido"]);
    exit;
}

try {
    $stmt = $conexion->prepare("SELECT * FROM tickets WHERE id = ?");
    $stmt->bind_param("i", $ticket_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(["status" => "error", "mensaje" => "Ticket no encontrado"]);
        exit;
    }

    $ticket = $result->fetch_assoc();
    echo json_encode($ticket);
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error en obtener_ticket: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error al obtener el ticket"]);
}

$conexion->close();
?>