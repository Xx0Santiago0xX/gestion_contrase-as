<?php
echo "<h3>🔧 Actualizando Base de Datos para Sistema de Tickets</h3>";

$host = "localhost";
$user = "root";
$pass = "mysql";
$db   = "universidad";

$conexion = new mysqli($host, $user, $pass, $db);

if ($conexion->connect_error) {
    die("❌ Error de conexión: " . $conexion->connect_error);
}

// Crear tabla de tickets
$sql = "CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricula VARCHAR(20) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    telefono VARCHAR(15) NOT NULL,
    carrera VARCHAR(100) NOT NULL,
    semestre VARCHAR(20) NOT NULL,
    motivo TEXT,
    estado ENUM('pendiente', 'en_proceso', 'completado', 'rechazado') DEFAULT 'pendiente',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    administrador_id INT NULL,
    observaciones TEXT,
    nueva_password VARCHAR(100) NULL
)";

if ($conexion->query($sql) === TRUE) {
    echo "✅ Tabla 'tickets' creada/existe<br>";
} else {
    echo "❌ Error creando tabla tickets: " . $conexion->error . "<br>";
}

echo "<h3 style='color: green;'>🎉 Base de datos actualizada correctamente</h3>";
echo "<p><strong>Próximo paso:</strong> Crear el formulario para alumnos sin acceso</p>";
echo "<p><a href='http://localhost/ressetPasword/'>Volver al sistema</a></p>";

$conexion->close();
?>