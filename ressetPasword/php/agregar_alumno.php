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

$matricula = trim($_POST['matricula'] ?? '');
$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$password = $_POST['password'] ?? '';

// Validar campos
if (empty($matricula) || empty($nombre) || empty($apellido) || empty($correo) || empty($password)) {
    echo json_encode(["status" => "error", "mensaje" => "Todos los campos son obligatorios"]);
    exit;
}

if (strlen($password) < 6) {
    echo json_encode(["status" => "error", "mensaje" => "La contraseña debe tener al menos 6 caracteres"]);
    exit;
}

try {
    // Verificar si ya existe la matrícula o correo
    $stmt = $conexion->prepare("SELECT id FROM alumnos WHERE matricula = ? OR correo = ?");
    if (!$stmt) {
        throw new Exception("Error en preparación: " . $conexion->error);
    }
    
    $stmt->bind_param("ss", $matricula, $correo);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(["status" => "error", "mensaje" => "Ya existe un alumno con esa matrícula o correo"]);
        exit;
    }

    // Insertar nuevo alumno
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt2 = $conexion->prepare("INSERT INTO alumnos (matricula, nombre, apellido, correo, password_hash) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt2) {
        throw new Exception("Error en preparación: " . $conexion->error);
    }
    
    $stmt2->bind_param("sssss", $matricula, $nombre, $apellido, $correo, $hash);
    
    if ($stmt2->execute()) {
        echo json_encode(["status" => "ok", "mensaje" => "Alumno agregado correctamente"]);
    } else {
        throw new Exception("Error al agregar: " . $stmt2->error);
    }
    
    $stmt2->close();
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error en agregar_alumno: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error del servidor"]);
}

$conexion->close();
?>