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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "mensaje" => "Método no permitido"]);
    exit;
}

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["status" => "error", "mensaje" => "ID no válido"]);
    exit;
}

try {
    // Usar UPDATE en lugar de DELETE para mantener integridad
    $stmt = $conexion->prepare("UPDATE alumnos SET activo = 0 WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Error en preparación: " . $conexion->error);
    }
    
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        echo json_encode(["status" => "ok", "mensaje" => "Alumno eliminado correctamente"]);
    } else {
        throw new Exception("Error al eliminar: " . $stmt->error);
    }
    
} catch (Exception $e) {
    error_log("Error en eliminar_alumno: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error del servidor"]);
}

$stmt->close();
$conexion->close();
?>
