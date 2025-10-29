<?php
// Headers primero
header('Content-Type: application/json');

// Incluir conexión después de los headers
include "conexion.php";

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "mensaje" => "Método no permitido"]);
    exit;
}

// Obtener datos
$matricula = trim($_POST['matricula'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$nuevaPass = $_POST['nuevaPass'] ?? '';

// Validaciones básicas
if (empty($matricula) || empty($correo) || empty($nuevaPass)) {
    echo json_encode(["status" => "error", "mensaje" => "Todos los campos son obligatorios"]);
    exit;
}

try {
    // Buscar alumno
    $stmt = $conexion->prepare("SELECT id FROM alumnos WHERE matricula = ? AND correo = ?");
    if (!$stmt) {
        throw new Exception("Error en preparación: " . $conexion->error);
    }
    
    $stmt->bind_param("ss", $matricula, $correo);
    
    if (!$stmt->execute()) {
        throw new Exception("Error en ejecución: " . $stmt->error);
    }
    
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(["status" => "error", "mensaje" => "Alumno no encontrado"]);
        exit;
    }

    // Actualizar contraseña
    $alumno = $result->fetch_assoc();
    $hash = password_hash($nuevaPass, PASSWORD_BCRYPT);
    
    $stmt2 = $conexion->prepare("UPDATE alumnos SET password_hash = ? WHERE id = ?");
    if (!$stmt2) {
        throw new Exception("Error en preparación update: " . $conexion->error);
    }
    
    $stmt2->bind_param("si", $hash, $alumno['id']);
    
    if ($stmt2->execute()) {
        echo json_encode(["status" => "ok", "mensaje" => "Contraseña actualizada correctamente"]);
    } else {
        throw new Exception("Error al actualizar: " . $stmt2->error);
    }
    
    $stmt2->close();
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error en reset_password: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error del servidor"]);
}

$conexion->close();
?>