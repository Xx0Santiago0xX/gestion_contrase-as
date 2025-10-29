<?php
session_start();
include "conexion.php";

echo "<pre>";
echo "=== DEBUG ALUMNOS ===\n\n";

// 1. Verificar sesión
echo "1. Sesión admin: " . (isset($_SESSION['admin']) ? $_SESSION['admin'] : 'NO') . "\n";

// 2. Verificar tabla
$result = $conexion->query("SHOW TABLES LIKE 'alumnos'");
echo "2. Tabla alumnos: " . ($result->num_rows > 0 ? "EXISTE" : "NO EXISTE") . "\n";

// 3. Contar alumnos
if ($result->num_rows > 0) {
    $count = $conexion->query("SELECT COUNT(*) as c FROM alumnos WHERE activo = 1")->fetch_assoc();
    echo "3. Alumnos activos: " . $count['c'] . "\n";
    
    // 4. Mostrar alumnos
    $alumnos = $conexion->query("SELECT id, matricula, nombre, apellido, correo FROM alumnos WHERE activo = 1");
    echo "4. Lista de alumnos:\n";
    while ($alumno = $alumnos->fetch_assoc()) {
        echo "   - {$alumno['matricula']}: {$alumno['nombre']} {$alumno['apellido']} ({$alumno['correo']})\n";
    }
}

$conexion->close();
echo "\n=== FIN DEBUG ===";
?>