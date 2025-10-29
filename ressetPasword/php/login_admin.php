<?php
// Headers primero
header('Content-Type: application/json');

session_start();

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "mensaje" => "Método no permitido"]);
    exit;
}

$usuario = trim($_POST['usuario'] ?? '');
$password = trim($_POST['password'] ?? '');

// Credenciales
$admin_user = "admin";
$admin_pass = "admin123";

if (empty($usuario) || empty($password)) {
    echo json_encode(["status" => "error", "mensaje" => "Usuario y contraseña son obligatorios"]);
    exit;
}

try {
    if ($usuario === $admin_user && $password === $admin_pass) {
        $_SESSION['admin'] = $usuario;
        $_SESSION['login_time'] = time();
        echo json_encode(["status" => "ok", "mensaje" => "Bienvenido administrador"]);
    } else {
        echo json_encode(["status" => "error", "mensaje" => "Usuario o contraseña incorrectos"]);
    }
} catch (Exception $e) {
    error_log("Error en login_admin: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error del servidor"]);
}
?>