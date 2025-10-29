// Archivo: funciones.js

// ==================== FUNCIÓN MEJORADA PARA FETCH ====================
async function fetchJSON(url, data) {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: data
        });

        // Verificar si la respuesta es JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Respuesta no JSON:', text.substring(0, 200));
            throw new Error('El servidor respondió con HTML en lugar de JSON. Verifica los archivos PHP.');
        }

        return await response.json();
    } catch (error) {
        console.error('Error en fetchJSON:', error);
        throw error;
    }
}

// ==================== FUNCIONES PARA ALUMNOS ====================
async function restablecerPassword(event) {
    event.preventDefault();
    
    const matricula = document.getElementById("matricula").value.trim();
    const correo = document.getElementById("correo").value.trim();
    const nuevaPass = document.getElementById("nuevaPass").value;
    const confirmarPass = document.getElementById("confirmarPass").value;

    // Validaciones
    if (nuevaPass !== confirmarPass) {
        alert("❌ Las contraseñas no coinciden.");
        return false;
    }

    if (nuevaPass.length < 6) {
        alert("❌ La contraseña debe tener al menos 6 caracteres.");
        return false;
    }

    try {
        const data = `matricula=${encodeURIComponent(matricula)}&correo=${encodeURIComponent(correo)}&nuevaPass=${encodeURIComponent(nuevaPass)}`;
        const result = await fetchJSON('php/reset_password.php', data);
        
        if (result.status === 'ok') {
            alert('✅ ' + result.mensaje);
            document.getElementById("formReset").reset();
        } else {
            alert('❌ ' + result.mensaje);
        }
    } catch (error) {
        console.error('Error completo:', error);
        alert('❌ Error de conexión. Verifica la consola para más detalles.');
    }

    return false;
}

// ==================== FUNCIONES PARA ADMINISTRADOR ====================
async function loginAdmin(event) {
    event.preventDefault();
    
    const usuario = document.getElementById("usuario").value.trim();
    const password = document.getElementById("password").value.trim();

    try {
        const data = `usuario=${encodeURIComponent(usuario)}&password=${encodeURIComponent(password)}`;
        const result = await fetchJSON('php/login_admin.php', data);
        
        if (result.status === 'ok') {
            alert('✅ ' + result.mensaje);
            window.location.href = 'admin.html';
        } else {
            alert('❌ ' + result.mensaje);
        }
    } catch (error) {
        console.error('Error completo:', error);
        alert('❌ Error de conexión. Verifica la consola para más detalles.');
    }

    return false;
}

async function agregarAlumno(event) {
    event.preventDefault();
    
    const matricula = document.getElementById("matriculaAdmin").value.trim();
    const nombre = document.getElementById("nombreAdmin").value.trim();
    const apellido = document.getElementById("apellidoAdmin").value.trim();
    const correo = document.getElementById("correoAdmin").value.trim();
    const password = document.getElementById("passwordAdmin").value;

    if (password.length < 6) {
        alert("❌ La contraseña debe tener al menos 6 caracteres.");
        return false;
    }

    try {
        const data = `matricula=${encodeURIComponent(matricula)}&nombre=${encodeURIComponent(nombre)}&apellido=${encodeURIComponent(apellido)}&correo=${encodeURIComponent(correo)}&password=${encodeURIComponent(password)}`;
        const result = await fetchJSON('php/agregar_alumno.php', data);
        
        if (result.status === 'ok') {
            alert('✅ ' + result.mensaje);
            mostrarAlumnos();
            document.getElementById("formAgregar").reset();
        } else {
            alert('❌ ' + result.mensaje);
        }
    } catch (error) {
        console.error('Error completo:', error);
        alert('❌ Error de conexión. Verifica la consola para más detalles.');
    }

    return false;
}

async function mostrarAlumnos() {
    try {
        console.log('🔍 Cargando alumnos...');
        
        const response = await fetch('php/obtener_alumnos.php');
        console.log('📡 Respuesta recibida:', response);
        
        // Verificar si la respuesta es OK
        if (!response.ok) {
            throw new Error(`Error HTTP: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('📊 Datos recibidos:', data);
        
        const tbody = document.querySelector("#tablaAlumnos tbody");
        if (!tbody) {
            console.error('❌ No se encontró tbody en la tabla');
            return;
        }
        
        tbody.innerHTML = "";
        
        // Verificar si data es un array
        if (!Array.isArray(data)) {
            console.error('❌ Los datos no son un array:', data);
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error: Formato de datos incorrecto</td></tr>';
            return;
        }
        
        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center">No hay alumnos registrados</td></tr>';
            return;
        }

        console.log(`✅ Mostrando ${data.length} alumnos`);
        
        data.forEach(alumno => {
            tbody.innerHTML += `
                <tr>
                    <td>${alumno.matricula || 'N/A'}</td>
                    <td>${(alumno.nombre || '')} ${(alumno.apellido || '')}</td>
                    <td>${alumno.correo || 'N/A'}</td>
                    <td>
                        <button class="btn btn-danger btn-sm" onclick="eliminarAlumno(${alumno.id})">
                            Eliminar
                        </button>
                    </td>
                </tr>`;
        });
        
    } catch (error) {
        console.error('❌ Error al cargar alumnos:', error);
        const tbody = document.querySelector("#tablaAlumnos tbody");
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error al cargar los alumnos</td></tr>';
        }
        alert('❌ Error al cargar los alumnos. Revisa la consola para más detalles.');
    }
}

async function eliminarAlumno(id) {
    if (!confirm("¿Estás seguro de que deseas eliminar este alumno?")) {
        return;
    }

    try {
        const data = `id=${id}`;
        const result = await fetchJSON('php/eliminar_alumno.php', data);
        
        if (result.status === 'ok') {
            alert('✅ ' + result.mensaje);
            mostrarAlumnos();
        } else {
            alert('❌ ' + result.mensaje);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error al eliminar el alumno');
    }
}

// ==================== FUNCIONES PARA TICKETS ====================
async function crearTicket(event) {
    event.preventDefault();
    
    const matricula = document.getElementById("matricula").value.trim();
    const nombre = document.getElementById("nombre").value.trim();
    const apellido = document.getElementById("apellido").value.trim();
    const correo = document.getElementById("correo").value.trim();
    const telefono = document.getElementById("telefono").value.trim();
    const carrera = document.getElementById("carrera").value;
    const semestre = document.getElementById("semestre").value;
    const motivo = document.getElementById("motivo").value.trim();

    // Validación básica
    if (!matricula || !nombre || !apellido || !correo || !telefono || !carrera || !semestre || !motivo) {
        alert("❌ Todos los campos marcados con * son obligatorios.");
        return false;
    }

    try {
        const data = `matricula=${encodeURIComponent(matricula)}&nombre=${encodeURIComponent(nombre)}&apellido=${encodeURIComponent(apellido)}&correo=${encodeURIComponent(correo)}&telefono=${encodeURIComponent(telefono)}&carrera=${encodeURIComponent(carrera)}&semestre=${encodeURIComponent(semestre)}&motivo=${encodeURIComponent(motivo)}`;
        
        const result = await fetchJSON('php/crear_ticket.php', data);
        
        if (result.status === 'ok') {
            alert('✅ ' + result.mensaje);
            document.getElementById("formTicket").reset();
            
            // Mostrar número de ticket
            const ticketInfo = document.getElementById("ticketInfo") || (function() {
                const div = document.createElement('div');
                div.className = 'alert alert-info mt-3';
                div.id = 'ticketInfo';
                document.querySelector('#formTicket').appendChild(div);
                return div;
            })();
            
            ticketInfo.innerHTML = `
                <h5>📋 Información de tu solicitud:</h5>
                <p><strong>Número de Ticket:</strong> #${result.ticket_id}</p>
                <p><strong>Estado:</strong> Pendiente de revisión</p>
                <p><strong>Tiempo estimado:</strong> 24 horas</p>
                <small>Guarda este número para cualquier consulta.</small>
            `;
        } else {
            alert('❌ ' + result.mensaje);
        }
    } catch (error) {
        console.error('Error completo:', error);
        alert('❌ Error al enviar la solicitud. Verifica la consola para más detalles.');
    }

    return false;
}

async function mostrarTickets() {
    try {
        console.log('🔍 Cargando tickets...');
        
        const response = await fetch('php/obtener_tickets.php');
        console.log('📡 Respuesta recibida:', response);
        
        if (!response.ok) {
            throw new Error(`Error HTTP: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('📊 Tickets recibidos:', data);
        
        const tbody = document.querySelector("#tablaTickets tbody");
        if (!tbody) {
            console.error('❌ No se encontró tbody en la tabla de tickets');
            return;
        }
        
        tbody.innerHTML = "";
        
        if (!Array.isArray(data)) {
            console.error('❌ Los datos de tickets no son un array:', data);
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger">Error: Formato de datos incorrecto</td></tr>';
            return;
        }
        
        if (data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center">No hay tickets pendientes</td></tr>';
            return;
        }

        console.log(`✅ Mostrando ${data.length} tickets`);
        
        data.forEach(ticket => {
            const fecha = new Date(ticket.fecha_creacion).toLocaleString('es-MX');
            const estadoBadge = getEstadoBadge(ticket.estado);
            
            tbody.innerHTML += `
                <tr>
                    <td>#${ticket.id}</td>
                    <td>${ticket.matricula}</td>
                    <td>${ticket.nombre} ${ticket.apellido}</td>
                    <td>${ticket.correo}</td>
                    <td>${ticket.telefono}</td>
                    <td>${ticket.carrera}</td>
                    <td>${ticket.semestre}</td>
                    <td>${estadoBadge}</td>
                    <td>${fecha}</td>
                    <td>
                        <button class="btn btn-info btn-sm me-1" onclick="verDetallesTicket(${ticket.id})" title="Ver detalles">
                            👁️
                        </button>
                        <button class="btn btn-success btn-sm me-1" onclick="procesarTicket(${ticket.id}, 'completado')" title="Completar">
                            ✅
                        </button>
                        <button class="btn btn-warning btn-sm me-1" onclick="procesarTicket(${ticket.id}, 'en_proceso')" title="En proceso">
                            ⏳
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="procesarTicket(${ticket.id}, 'rechazado')" title="Rechazar">
                            ❌
                        </button>
                    </td>
                </tr>`;
        });
        
    } catch (error) {
        console.error('❌ Error al cargar tickets:', error);
        const tbody = document.querySelector("#tablaTickets tbody");
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger">Error al cargar los tickets</td></tr>';
        }
        alert('❌ Error al cargar los tickets. Revisa la consola para más detalles.');
    }
}

function getEstadoBadge(estado) {
    const estados = {
        'pendiente': '<span class="badge bg-warning">Pendiente</span>',
        'en_proceso': '<span class="badge bg-info">En Proceso</span>',
        'completado': '<span class="badge bg-success">Completado</span>',
        'rechazado': '<span class="badge bg-danger">Rechazado</span>'
    };
    return estados[estado] || '<span class="badge bg-secondary">Desconocido</span>';
}

async function verDetallesTicket(ticketId) {
    try {
        const response = await fetch(`php/obtener_ticket.php?id=${ticketId}`);
        const ticket = await response.json();
        
        const modalHTML = `
            <div class="modal fade" id="detallesTicketModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">📋 Detalles del Ticket #${ticket.id}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Matrícula:</strong> ${ticket.matricula}</p>
                                    <p><strong>Nombre:</strong> ${ticket.nombre} ${ticket.apellido}</p>
                                    <p><strong>Correo:</strong> ${ticket.correo}</p>
                                    <p><strong>Teléfono:</strong> ${ticket.telefono}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Carrera:</strong> ${ticket.carrera}</p>
                                    <p><strong>Semestre:</strong> ${ticket.semestre}</p>
                                    <p><strong>Estado:</strong> ${getEstadoBadge(ticket.estado)}</p>
                                    <p><strong>Fecha:</strong> ${new Date(ticket.fecha_creacion).toLocaleString('es-MX')}</p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <p><strong>Motivo:</strong></p>
                                <div class="border p-3 bg-light">${ticket.motivo || 'No especificado'}</div>
                            </div>
                            ${ticket.observaciones ? `
                            <div class="mt-3">
                                <p><strong>Observaciones:</strong></p>
                                <div class="border p-3 bg-light">${ticket.observaciones}</div>
                            </div>
                            ` : ''}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Remover modal existente si hay
        const existingModal = document.getElementById('detallesTicketModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        // Agregar nuevo modal al body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        // Mostrar modal
        const modal = new bootstrap.Modal(document.getElementById('detallesTicketModal'));
        modal.show();
        
    } catch (error) {
        console.error('Error al cargar detalles del ticket:', error);
        alert('❌ Error al cargar los detalles del ticket');
    }
}

// ==================== FUNCIONES DE WHATSAPP ====================

// 📱 Función para abrir WhatsApp
function abrirWhatsApp(whatsappLink) {
    if (whatsappLink && whatsappLink.startsWith('https://wa.me/')) {
        // Abrir en nueva pestaña
        window.open(whatsappLink, '_blank');
        
        // También mostrar el enlace en consola por si acaso
        console.log('🔗 Enlace WhatsApp:', whatsappLink);
        
        return true;
    } else {
        console.error('❌ Enlace de WhatsApp no válido:', whatsappLink);
        return false;
    }
}

// 📱 Función para copiar mensaje al portapapeles
function copiarMensajeWhatsApp(mensaje) {
    // Extraer solo el mensaje de texto (sin el enlace)
    const lineas = mensaje.split('\n');
    let mensajeTexto = '';
    
    // Encontrar donde empieza la parte del mensaje (después de "WHATSAPP:")
    let empezarCopiar = false;
    for (let linea of lineas) {
        if (linea.includes('WHATSAPP:')) {
            empezarCopiar = true;
            continue;
        }
        if (empezarCopiar && linea.startsWith('https://wa.me/')) {
            break;
        }
        if (empezarCopiar) {
            mensajeTexto += linea + '\n';
        }
    }
    
    // Si no encontró la sección WHATSAPP, usar todo el mensaje menos la última línea
    if (!mensajeTexto) {
        mensajeTexto = lineas.slice(0, -1).join('\n');
    }
    
    navigator.clipboard.writeText(mensajeTexto.trim()).then(function() {
        alert('✅ Mensaje copiado al portapapeles. Ahora puedes pegarlo en WhatsApp.');
    }).catch(function(err) {
        console.error('Error al copiar: ', err);
        // Fallback para navegadores antiguos
        const textarea = document.createElement('textarea');
        textarea.value = mensajeTexto.trim();
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        alert('✅ Mensaje copiado al portapapeles. Ahora puedes pegarlo en WhatsApp.');
    });
}

// 📱 Función para mostrar diálogo de WhatsApp mejorado
function mostrarDialogoWhatsApp(resultado) {
    const mensajeLineas = resultado.mensaje.split('\n');
    const mensajeLimpio = mensajeLineas.filter(linea => !linea.includes('WHATSAPP:') && !linea.startsWith('https://wa.me/')).join('\n');
    
    // Crear modal personalizado para WhatsApp
    const modalHTML = `
        <div class="modal fade" id="whatsappModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">📱 Enviar contraseña por WhatsApp</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>${mensajeLimpio.replace(/\n/g, '<br>')}</p>
                        <div class="alert alert-info">
                            <small>
                                <strong>📝 Nota:</strong> El mensaje incluye:<br>
                                • Saludo personalizado<br>
                                • Nueva contraseña generada<br>
                                • Datos de la cuenta<br>
                                • Instrucciones de uso
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <button type="button" class="btn btn-warning" onclick="copiarMensajeWhatsApp('${resultado.mensaje.replace(/'/g, "\\'")}')">
                            📋 Copiar Mensaje
                        </button>
                        <button type="button" class="btn btn-success" onclick="abrirWhatsApp('${resultado.whatsapp_link}')">
                            📱 Abrir WhatsApp
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remover modal existente si hay
    const existingModal = document.getElementById('whatsappModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Agregar nuevo modal al body
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('whatsappModal'));
    modal.show();
    
    // Cuando se cierre el modal, recargar tickets
    document.getElementById('whatsappModal').addEventListener('hidden.bs.modal', function() {
        mostrarTickets();
    });
}

async function procesarTicket(ticketId, accion) {
    const acciones = {
        'completado': 'completar',
        'en_proceso': 'marcar como en proceso',
        'rechazado': 'rechazar'
    };
    
    if (!confirm(`¿Estás seguro de que deseas ${acciones[accion]} el ticket #${ticketId}?`)) {
        return;
    }

    try {
        const data = `id=${ticketId}&accion=${accion}`;
        const result = await fetchJSON('php/procesar_ticket.php', data);
        
        if (result.status === 'ok') {
            // ✅ Si se completó el ticket y hay enlace de WhatsApp
            if (result.whatsapp_link && accion === 'completado') {
                mostrarDialogoWhatsApp(result);
            } else {
                alert('✅ ' + result.mensaje);
                mostrarTickets(); // Recargar la lista
            }
        } else {
            alert('❌ ' + result.mensaje);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error al procesar el ticket');
    }
}

// ==================== INICIALIZACIÓN ====================

document.addEventListener('DOMContentLoaded', function() {
    // Asignar event listeners a los formularios
    const formReset = document.getElementById('formReset');
    if (formReset) {
        formReset.addEventListener('submit', restablecerPassword);
    }

    const formLoginAdmin = document.getElementById('formLoginAdmin');
    if (formLoginAdmin) {
        formLoginAdmin.addEventListener('submit', loginAdmin);
    }

    const formAgregar = document.getElementById('formAgregar');
    if (formAgregar) {
        formAgregar.addEventListener('submit', agregarAlumno);
    }

    // ✅ Formulario de tickets
    const formTicket = document.getElementById('formTicket');
    if (formTicket) {
        formTicket.addEventListener('submit', crearTicket);
    }

    // Login para alumnos
    const formLoginAlumno = document.getElementById('formLoginAlumno');
    if (formLoginAlumno) {
        formLoginAlumno.addEventListener('submit', loginAlumno);
    }

    // Cargar alumnos si estamos en admin.html
    if (window.location.pathname.includes('admin.html')) {
        mostrarAlumnos();
    }

    // Cargar tickets si estamos en tickets_admin.html
    if (window.location.pathname.includes('tickets_admin.html')) {
        mostrarTickets();
    }

    // Verificar sesión si estamos en portal_alumno.html
    if (window.location.pathname.includes('portal_alumno.html')) {
        if (!verificarSesionAlumno()) {
            alert('❌ Debes iniciar sesión primero');
            window.location.href = 'login_alumno.html';
        }
    }
});

console.log("✅ Sistema de restablecimiento cargado correctamente");
// ==================== LOGIN PARA ALUMNOS ====================
async function loginAlumno(event) {
    event.preventDefault();
    
    const matricula = document.getElementById("matriculaLogin").value.trim();
    const password = document.getElementById("passwordLogin").value.trim();

    if (!matricula || !password) {
        alert("❌ Por favor ingresa matrícula y contraseña.");
        return false;
    }

    // Mostrar loading
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Verificando...';
    submitBtn.disabled = true;

    try {
        const formData = new FormData();
        formData.append('matricula', matricula);
        formData.append('password', password);

        const response = await fetch('php/login_alumno.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.text();
        
        if (result.startsWith('success:')) {
            alert('✅ ' + result.replace('success:', ''));
            // Redirigir al portal del alumno
            setTimeout(() => {
                window.location.href = 'portal_alumno.html';
            }, 1000);
        } else if (result.startsWith('error:')) {
            alert('❌ ' + result.replace('error:', ''));
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        } else {
            alert('❌ Respuesta inesperada del servidor');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error de conexión con el servidor');
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }

    return false;
}

// ==================== VERIFICAR SESIÓN ALUMNO ====================
function verificarSesionAlumno() {
    // En un sistema real, verificaríamos la sesión PHP
    // Por ahora es un placeholder
    return true;
}