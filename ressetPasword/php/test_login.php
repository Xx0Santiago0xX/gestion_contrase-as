<?php
echo "<h3>🧪 Prueba de Login para Alumnos</h3>";

include "conexion.php";

// Listar alumnos disponibles para prueba
$result = $conexion->query("SELECT matricula, nombre, apellido FROM alumnos LIMIT 5");

echo "<h4>Alumnos en la base de datos:</h4>";
if ($result->num_rows > 0) {
    echo "<table border='1' style='width:100%'>";
    echo "<tr><th>Matrícula</th><th>Nombre</th><th>Contraseña de Prueba</th></tr>";
    while ($alumno = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$alumno['matricula']}</td>";
        echo "<td>{$alumno['nombre']} {$alumno['apellido']}</td>";
        echo "<td>abc123</td>"; // Contraseña por defecto
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No hay alumnos en la base de datos.</p>";
}

// Probar conexión directa
echo "<h4>Probar login directamente:</h4>";
echo "<form action='php/login_alumno.php' method='POST'>";
echo "Matrícula: <input type='text' name='matricula' value='A01234567'><br>";
echo "Contraseña: <input type='password' name='password' value='abc123'><br>";
echo "<input type='submit' value='Probar Login'>";
echo "</form>";

$conexion->close();
?>