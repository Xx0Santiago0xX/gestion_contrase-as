<?php
session_start();
include "../conexion.php";

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Método no permitido");
}

$matricula = trim($_POST['matricula'] ?? '');
$password = $_POST['password'] ?? '';

// Validaciones
if (empty($matricula) || empty($password)) {
    die("Matrícula y contraseña son obligatorios");
}

try {
    // Buscar alumno - AJUSTA SEGÚN TU TABLA
    $stmt = $conexion->prepare("SELECT id, matricula, nombre, apellido, correo, password FROM alumnos WHERE matricula = ?");
    $stmt->bind_param("s", $matricula);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        die("error: Matrícula no encontrada");
    }

    $alumno = $result->fetch_assoc();
    
    // Verificar contraseña en texto plano
    if ($password === $alumno['password']) {
        // Contraseña correcta - Crear sesión
        $_SESSION['alumno_id'] = $alumno['id'];
        $_SESSION['alumno_matricula'] = $alumno['matricula'];
        $_SESSION['alumno_nombre'] = $alumno['nombre'] . ' ' . ($alumno['apellido'] ?? '');
        $_SESSION['alumno_correo'] = $alumno['correo'];
        $_SESSION['alumno_login_time'] = time();
        
        echo "success: ¡Bienvenido " . $alumno['nombre'] . "!";
    } else {
        echo "error: Contraseña incorrecta";
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error en login_alumno: " . $e->getMessage());
    echo "error: Error del servidor";
}

$conexion->close();
?>