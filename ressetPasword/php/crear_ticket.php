<?php
// Headers primero
header('Content-Type: application/json');

include "conexion.php";

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "mensaje" => "Método no permitido"]);
    exit;
}

// Obtener y limpiar datos
$matricula = trim($_POST['matricula'] ?? '');
$nombre = trim($_POST['nombre'] ?? '');
$apellido = trim($_POST['apellido'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$telefono = trim($_POST['telefono'] ?? '');
$carrera = trim($_POST['carrera'] ?? '');
$semestre = trim($_POST['semestre'] ?? '');
$motivo = trim($_POST['motivo'] ?? '');

// Validar campos obligatorios
$campos_requeridos = [
    'matricula' => $matricula,
    'nombre' => $nombre,
    'apellido' => $apellido,
    'correo' => $correo,
    'telefono' => $telefono,
    'carrera' => $carrera,
    'semestre' => $semestre,
    'motivo' => $motivo
];

foreach ($campos_requeridos as $campo => $valor) {
    if (empty($valor)) {
        echo json_encode(["status" => "error", "mensaje" => "El campo $campo es obligatorio"]);
        exit;
    }
}

try {
    // Verificar si ya existe un ticket pendiente para esta matrícula
    $stmt_check = $conexion->prepare("SELECT id FROM tickets WHERE matricula = ? AND estado IN ('pendiente', 'en_proceso')");
    $stmt_check->bind_param("s", $matricula);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        echo json_encode(["status" => "error", "mensaje" => "Ya tienes una solicitud en proceso. Espera a que sea atendida."]);
        exit;
    }

    // Insertar nuevo ticket
    $stmt = $conexion->prepare("INSERT INTO tickets (matricula, nombre, apellido, correo, telefono, carrera, semestre, motivo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    if (!$stmt) {
        throw new Exception("Error en preparación: " . $conexion->error);
    }
    
    $stmt->bind_param("ssssssss", $matricula, $nombre, $apellido, $correo, $telefono, $carrera, $semestre, $motivo);
    
    if ($stmt->execute()) {
        $ticket_id = $conexion->insert_id;
        echo json_encode([
            "status" => "ok", 
            "mensaje" => "✅ Solicitud enviada correctamente. Tu número de ticket es: #$ticket_id",
            "ticket_id" => $ticket_id
        ]);
    } else {
        throw new Exception("Error al crear ticket: " . $stmt->error);
    }
    
    $stmt->close();
    $stmt_check->close();
    
} catch (Exception $e) {
    error_log("Error en crear_ticket: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error del servidor al procesar tu solicitud"]);
}

$conexion->close();
?>