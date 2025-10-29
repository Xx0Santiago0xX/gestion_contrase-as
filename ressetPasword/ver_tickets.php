<?php
echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Ver Tickets - Universidad</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .table-responsive { margin-top: 20px; }
        .badge-pendiente { background-color: #ffc107; }
        .badge-proceso { background-color: #0dcaf0; }
        .badge-completado { background-color: #198754; }
        .badge-rechazado { background-color: #dc3545; }
    </style>
</head>
<body>
    <div class='container'>
        <h1 class='text-center mb-4'>📋 Verificación de Tickets</h1>";

include "php/conexion.php";

$result = $conexion->query("SELECT * FROM tickets ORDER BY id DESC");

if ($result->num_rows > 0) {
    echo "<div class='table-responsive'>
            <table class='table table-striped table-bordered'>
                <thead class='table-dark'>
                    <tr>
                        <th>ID</th>
                        <th>Matrícula</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Teléfono</th>
                        <th>Carrera</th>
                        <th>Semestre</th>
                        <th>Estado</th>
                        <th>Motivo</th>
                        <th>Fecha Creación</th>
                        <th>Última Actualización</th>
                    </tr>
                </thead>
                <tbody>";
    
    while ($ticket = $result->fetch_assoc()) {
        // Determinar clase del badge según el estado
        $badge_class = '';
        switch($ticket['estado']) {
            case 'pendiente': $badge_class = 'badge-pendiente'; break;
            case 'en_proceso': $badge_class = 'badge-proceso'; break;
            case 'completado': $badge_class = 'badge-completado'; break;
            case 'rechazado': $badge_class = 'badge-rechazado'; break;
        }
        
        echo "<tr>";
        echo "<td><strong>#{$ticket['id']}</strong></td>";
        echo "<td>{$ticket['matricula']}</td>";
        echo "<td>{$ticket['nombre']} {$ticket['apellido']}</td>";
        echo "<td>{$ticket['correo']}</td>";
        echo "<td>{$ticket['telefono']}</td>";
        echo "<td>{$ticket['carrera']}</td>";
        echo "<td>{$ticket['semestre']}</td>";
        echo "<td><span class='badge {$badge_class}'>{$ticket['estado']}</span></td>";
        echo "<td>" . (strlen($ticket['motivo']) > 50 ? substr($ticket['motivo'], 0, 50) . '...' : $ticket['motivo']) . "</td>";
        echo "<td>{$ticket['fecha_creacion']}</td>";
        echo "<td>{$ticket['fecha_actualizacion']}</td>";
        echo "</tr>";
    }
    echo "</tbody></table></div>";
    
    // Mostrar estadísticas
    $stats = $conexion->query("
        SELECT estado, COUNT(*) as total 
        FROM tickets 
        GROUP BY estado
    ");
    
    echo "<div class='row mt-4'>";
    echo "<div class='col-md-12'><h4>📊 Estadísticas de Tickets</h4></div>";
    
    while ($stat = $stats->fetch_assoc()) {
        $bg_color = '';
        switch($stat['estado']) {
            case 'pendiente': $bg_color = 'bg-warning'; break;
            case 'en_proceso': $bg_color = 'bg-info'; break;
            case 'completado': $bg_color = 'bg-success'; break;
            case 'rechazado': $bg_color = 'bg-danger'; break;
        }
        
        echo "<div class='col-md-3 mb-3'>
                <div class='card {$bg_color} text-white'>
                    <div class='card-body text-center'>
                        <h5 class='card-title'>{$stat['total']}</h5>
                        <p class='card-text'>" . ucfirst($stat['estado']) . "</p>
                    </div>
                </div>
              </div>";
    }
    echo "</div>";
    
} else {
    echo "<div class='alert alert-info text-center'>
            <h4>No hay tickets en la base de datos</h4>
            <p>Los tickets aparecerán aquí cuando los alumnos envíen solicitudes a través del formulario.</p>
          </div>";
}

$conexion->close();

echo "
    <div class='text-center mt-4'>
        <a href='http://localhost/ressetPasword/' class='btn btn-primary me-2'>Ir al Sistema</a>
        <a href='http://localhost/ressetPasword/sin_acceso.html' class='btn btn-success me-2'>Crear Ticket de Prueba</a>
        <a href='http://localhost/ressetPasword/tickets_admin.html' class='btn btn-warning'>Panel de Tickets</a>
    </div>
    </div>
</body>
</html>";
?>