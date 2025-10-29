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

$ticket_id = intval($_POST['id'] ?? 0);
$accion = trim($_POST['accion'] ?? '');

// Validaciones
if ($ticket_id <= 0) {
    echo json_encode(["status" => "error", "mensaje" => "ID de ticket no válido"]);
    exit;
}

$acciones_permitidas = ['completado', 'en_proceso', 'rechazado'];
if (!in_array($accion, $acciones_permitidas)) {
    echo json_encode(["status" => "error", "mensaje" => "Acción no permitida"]);
    exit;
}

try {
    // Verificar que el ticket existe y obtener sus datos
    $stmt_check = $conexion->prepare("SELECT id, matricula, correo, nombre, apellido, telefono FROM tickets WHERE id = ?");
    $stmt_check->bind_param("i", $ticket_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows === 0) {
        echo json_encode(["status" => "error", "mensaje" => "Ticket no encontrado"]);
        exit;
    }

    $ticket = $result_check->fetch_assoc();
    $admin_id = 1;

    // Si se completa el ticket, VERIFICAR SI EL ALUMNO EXISTE
    $nueva_password = null;
    $mensaje_respuesta = "";
    $whatsapp_link = "";
    
    if ($accion === 'completado') {
        
        // VERIFICACIÓN ROBUSTA: Buscar alumno por matrícula Y correo
        $stmt_alumno = $conexion->prepare("SELECT id, matricula, correo, nombre, apellido FROM alumnos WHERE matricula = ? OR correo = ?");
        $stmt_alumno->bind_param("ss", $ticket['matricula'], $ticket['correo']);
        $stmt_alumno->execute();
        $result_alumno = $stmt_alumno->get_result();
        
        if ($result_alumno->num_rows > 0) {
            // ✅ ALUMNO EXISTE - Proceder con cambio de contraseña
            $alumno = $result_alumno->fetch_assoc();
            
            // Verificar coincidencia de datos para mayor seguridad
            $coincidencias = verificarCoincidencias($alumno, $ticket);
            
            if ($coincidencias['coincide']) {
                $nueva_password = generarPasswordTemporal();
                $hash = password_hash($nueva_password, PASSWORD_BCRYPT);
                
                $stmt_update = $conexion->prepare("UPDATE alumnos SET password_hash = ? WHERE id = ?");
                $stmt_update->bind_param("si", $hash, $alumno['id']);
                
                if ($stmt_update->execute()) {
                    
                    // 📱 GENERAR ENLACE DE WHATSAPP
                    $whatsapp_link = generarEnlaceWhatsApp($ticket, $nueva_password);
                    
                    $mensaje_respuesta = "✅ CONTRASEÑA ACTUALIZADA\n";
                    $mensaje_respuesta .= "Alumno: {$alumno['nombre']} {$alumno['apellido']}\n";
                    $mensaje_respuesta .= "Matrícula: {$alumno['matricula']}\n";
                    $mensaje_respuesta .= "Teléfono: {$ticket['telefono']}\n";
                    $mensaje_respuesta .= "Nueva contraseña: $nueva_password\n\n";
                    $mensaje_respuesta .= "📱 WHATSAPP: Copia y pega el mensaje o haz clic en el enlace:\n";
                    $mensaje_respuesta .= $whatsapp_link;
                    $mensaje_respuesta .= $coincidencias['advertencia'];
                    
                } else {
                    throw new Exception("Error al actualizar contraseña");
                }
                $stmt_update->close();
            } else {
                // ❌ DATOS NO COINCIDEN - No proceder
                echo json_encode([
                    "status" => "error", 
                    "mensaje" => "❌ VERIFICACIÓN FALLIDA\nLos datos del ticket no coinciden con el alumno registrado.\n\n" . 
                                $coincidencias['advertencia'] . 
                                "\n\nContacta al alumno para verificar su información."
                ]);
                exit;
            }
            
        } else {
            // ❌ ALUMNO NO EXISTE en la base de datos
            echo json_encode([
                "status" => "error", 
                "mensaje" => "❌ ALUMNO NO REGISTRADO\n\n" .
                            "Matrícula: {$ticket['matricula']}\n" .
                            "Nombre: {$ticket['nombre']} {$ticket['apellido']}\n" .
                            "Correo: {$ticket['correo']}\n\n" .
                            "Este alumno no está registrado en el sistema.\n" .
                            "Primero debe ser dado de alta en la pestaña 'Gestión Alumnos'."
            ]);
            exit;
        }
        $stmt_alumno->close();
        
    } else {
        // Para otras acciones (en_proceso, rechazado)
        $mensajes = [
            'en_proceso' => "✅ Ticket marcado como en proceso",
            'rechazado' => "✅ Ticket rechazado"
        ];
        $mensaje_respuesta = $mensajes[$accion];
    }

    // Actualizar el ticket solo si todo salió bien
    if ($accion === 'completado' && $nueva_password) {
        $stmt = $conexion->prepare("UPDATE tickets SET estado = ?, administrador_id = ?, nueva_password = ?, fecha_actualizacion = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->bind_param("sisi", $accion, $admin_id, $nueva_password, $ticket_id);
    } else {
        $stmt = $conexion->prepare("UPDATE tickets SET estado = ?, administrador_id = ?, fecha_actualizacion = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->bind_param("sii", $accion, $admin_id, $ticket_id);
    }

    if ($stmt->execute()) {
        echo json_encode([
            "status" => "ok", 
            "mensaje" => $mensaje_respuesta,
            "whatsapp_link" => $whatsapp_link
        ]);
    } else {
        throw new Exception("Error al actualizar ticket: " . $stmt->error);
    }
    
    $stmt->close();
    $stmt_check->close();
    
} catch (Exception $e) {
    error_log("Error en procesar_ticket: " . $e->getMessage());
    echo json_encode(["status" => "error", "mensaje" => "Error al procesar el ticket"]);
}

$conexion->close();

// Función para verificar coincidencias entre alumno registrado y ticket
function verificarCoincidencias($alumno, $ticket) {
    $advertencias = [];
    $coincide = true;
    
    // Verificar nombre (ignorar mayúsculas/minúsculas y espacios)
    $nombre_alumno = strtolower(trim($alumno['nombre'] . ' ' . $alumno['apellido']));
    $nombre_ticket = strtolower(trim($ticket['nombre'] . ' ' . $ticket['apellido']));
    
    if ($nombre_alumno !== $nombre_ticket) {
        $advertencias[] = "⚠️ NOMBRE: Registrado: '{$alumno['nombre']} {$alumno['apellido']}' | Ticket: '{$ticket['nombre']} {$ticket['apellido']}'";
        $coincide = false;
    }
    
    // Verificar matrícula
    if ($alumno['matricula'] !== $ticket['matricula']) {
        $advertencias[] = "⚠️ MATRÍCULA: Registrada: '{$alumno['matricula']}' | Ticket: '{$ticket['matricula']}'";
        $coincide = false;
    }
    
    // Verificar correo
    if (strtolower($alumno['correo']) !== strtolower($ticket['correo'])) {
        $advertencias[] = "⚠️ CORREO: Registrado: '{$alumno['correo']}' | Ticket: '{$ticket['correo']}'";
        $coincide = false;
    }
    
    return [
        'coincide' => $coincide,
        'advertencia' => implode("\n", $advertencias)
    ];
}

// Función para generar contraseña temporal
function generarPasswordTemporal() {
    $caracteres = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $longitud = 8;
    $password = '';
    
    for ($i = 0; $i < $longitud; $i++) {
        $password .= $caracteres[rand(0, strlen($caracteres) - 1)];
    }
    
    return $password;
}

// 📱 Función para generar enlace de WhatsApp
function generarEnlaceWhatsApp($ticket, $nueva_password) {
    // Limpiar y formatear el número de teléfono
    $telefono = limpiarTelefono($ticket['telefono']);
    
    if (empty($telefono)) {
        return "❌ No se pudo generar enlace de WhatsApp - Número inválido";
    }
    
    // Mensaje personalizado para el alumno
    $mensaje = rawurlencode(
        "¡Hola {$ticket['nombre']}! 👋\n\n" .
        "Tu solicitud de restablecimiento de contraseña ha sido procesada.\n\n" .
        "🔐 *Tu nueva contraseña es:* {$nueva_password}\n\n" .
        "📝 *Datos de tu cuenta:*\n" .
        "• Matrícula: {$ticket['matricula']}\n" .
        "• Correo: {$ticket['correo']}\n\n" .
        "¡Ya puedes acceder al sistema!\n" .
        "Recuerda cambiar tu contraseña después de ingresar.\n\n" .
        "Saludos,\nUniversidad 🎓"
    );
    
    // Generar enlace de WhatsApp
    $enlace = "https://wa.me/{$telefono}?text={$mensaje}";
    
    return $enlace;
}

// Función para limpiar y formatear número de teléfono
function limpiarTelefono($telefono) {
    // Remover todo excepto números
    $telefono_limpio = preg_replace('/[^0-9]/', '', $telefono);
    
    // Si empieza con 52 (México) y tiene 12 dígitos, está bien
    if (strlen($telefono_limpio) === 12 && substr($telefono_limpio, 0, 2) === '52') {
        return $telefono_limpio;
    }
    
    // Si empieza con 1 (sin código país) y tiene 10 dígitos, agregar 52
    if (strlen($telefono_limpio) === 10) {
        return '52' . $telefono_limpio;
    }
    
    // Si tiene 10 dígitos y no empieza con 1, también agregar 52
    if (strlen($telefono_limpio) === 10) {
        return '52' . $telefono_limpio;
    }
    
    return $telefono_limpio; // Devolver tal cual si no cumple formatos comunes
}
?>