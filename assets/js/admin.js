/**
 * Funcionalidad para el panel de administración
 * Sistema de Registro de Ingreso y Salida
 */

document.addEventListener('DOMContentLoaded', function() {
    // === Inicializar componentes según la página actual ===
    const bodyClasses = document.body.className;
    
    if (bodyClasses.includes('admin-dashboard')) {
        inicializarDashboard();
    }
    
    if (bodyClasses.includes('admin-empleados')) {
        inicializarEmpleados();
    }
    
    if (bodyClasses.includes('admin-configuracion')) {
        inicializarConfiguracion();
    }
    
    if (bodyClasses.includes('admin-reportes')) {
        inicializarReportes();
    }

    // === Funciones comunes ===
    inicializarMensajesFlash();
    inicializarConfirmaciones();
});

// === DASHBOARD ===
function inicializarDashboard() {
    // Actualización automática del monitor cada 30 segundos
    if (document.querySelector('.tabla-monitor')) {
        setInterval(function() {
            // Solo recargar si la pestaña está activa
            if (!document.hidden) {
                location.reload();
            }
        }, 30000);
    }
}

// === EMPLEADOS ===
function inicializarEmpleados() {
    // Manejo de pestañas
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabSections = document.querySelectorAll('.seccion-tab');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetSection = this.textContent.trim().toLowerCase();
            let sectionId = '';
            
            switch(targetSection) {
                case '📋 listado':
                    sectionId = 'listado';
                    break;
                case '➕ crear empleado':
                    sectionId = 'crear';
                    break;
                case '📤 carga masiva':
                    sectionId = 'carga-masiva';
                    break;
                default:
                    sectionId = 'listado';
            }
            
            // Ocultar todas las secciones
            tabSections.forEach(section => {
                section.classList.remove('activa');
            });
            
            // Mostrar sección seleccionada
            document.getElementById(sectionId).classList.add('activa');
            
            // Actualizar botones activos
            tabButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Validación del formulario de creación
    const formularioEmpleado = document.querySelector('.formulario-empleado');
    if (formularioEmpleado) {
        formularioEmpleado.addEventListener('submit', function(e) {
            const cedula = document.querySelector('[name="cedula"]').value.trim();
            const nombre = document.querySelector('[name="nombre"]').value.trim();
            const cargo = document.querySelector('[name="cargo"]').value.trim();
            
            if (cedula.length < 5 || cedula.length > 20 || !/^\d+$/.test(cedula)) {
                e.preventDefault();
                mostrarMensaje('La cédula debe contener entre 5 y 20 dígitos numéricos.', 'error');
                return false;
            }
            
            if (nombre.length < 2) {
                e.preventDefault();
                mostrarMensaje('El nombre debe tener al menos 2 caracteres.', 'error');
                return false;
            }
            
            if (cargo.length < 1) {
                e.preventDefault();
                mostrarMensaje('El cargo es requerido.', 'error');
                return false;
            }
        });
    }
    
    // Validación del archivo Excel
    const formularioCarga = document.querySelector('[enctype="multipart/form-data"]');
    if (formularioCarga) {
        formularioCarga.addEventListener('submit', function(e) {
            const fileInput = document.querySelector('[name="archivo_excel"]');
            if (fileInput && fileInput.files.length === 0) {
                e.preventDefault();
                mostrarMensaje('Por favor, selecciona un archivo Excel para cargar.', 'error');
                return false;
            }
            
            const file = fileInput.files[0];
            if (file && !file.name.endsWith('.xlsx')) {
                e.preventDefault();
                mostrarMensaje('Solo se permiten archivos con extensión .xlsx', 'error');
                return false;
            }
        });
    }
}

// === CONFIGURACIÓN ===
function inicializarConfiguracion() {
    // Actualizar etiqueta del switch en tiempo real
    const switchInput = document.querySelector('input[name="registro_fuera_horario"]');
    const switchLabel = document.querySelector('.switch-label');
    
    if (switchInput && switchLabel) {
        switchInput.addEventListener('change', function() {
            switchLabel.textContent = this.checked ? 'Habilitado' : 'Deshabilitado';
        });
    }
    
    // Validación del formulario de configuración
    const formularioConfig = document.querySelector('.formulario-config');
    if (formularioConfig) {
        formularioConfig.addEventListener('submit', function(e) {
            const tolerancia = parseInt(document.querySelector('[name="tolerancia_minutos"]').value);
            if (isNaN(tolerancia) || tolerancia < 0 || tolerancia > 60) {
                e.preventDefault();
                mostrarMensaje('La tolerancia debe estar entre 0 y 60 minutos.', 'error');
                return false;
            }
        });
    }
}

// === REPORTES ===
function inicializarReportes() {
    // Validación del formulario de reportes
    const formularioReportes = document.querySelector('.filtro-form');
    if (formularioReportes) {
        formularioReportes.addEventListener('submit', function(e) {
            const fechaInicio = document.querySelector('[name="fecha_inicio"]').value;
            const fechaFin = document.querySelector('[name="fecha_fin"]').value;
            
            if (!fechaInicio || !fechaFin) {
                e.preventDefault();
                mostrarMensaje('Ambas fechas son requeridas.', 'error');
                return false;
            }
            
            const inicio = new Date(fechaInicio);
            const fin = new Date(fechaFin);
            
            if (inicio > fin) {
                e.preventDefault();
                mostrarMensaje('La fecha de inicio no puede ser mayor que la fecha fin.', 'error');
                return false;
            }
            
            // Verificar rango máximo (90 días)
            const diffTime = Math.abs(fin - inicio);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            if (diffDays > 90) {
                e.preventDefault();
                mostrarMensaje('El rango de fechas no puede exceder los 90 días.', 'error');
                return false;
            }
        });
    }
}

// === FUNCIONES COMUNES ===

/**
 * Muestra mensajes flash temporales
 */
function inicializarMensajesFlash() {
    const mensajesTemporales = document.querySelectorAll('.mensaje-temporal');
    mensajesTemporales.forEach(mensaje => {
        setTimeout(() => {
            if (mensaje.parentNode) {
                mensaje.parentNode.removeChild(mensaje);
            }
        }, 5000);
    });
}

/**
 * Agrega confirmación a formularios de eliminación/desactivación
 */
function inicializarConfirmaciones() {
    const formulariosConfirmacion = document.querySelectorAll('form[onsubmit*="confirm"]');
    formulariosConfirmacion.forEach(form => {
        form.addEventListener('submit', function(e) {
            const mensaje = this.onsubmit.toString().match(/confirm\(['"](.*?)['"]\)/);
            if (mensaje && !confirm(mensaje[1])) {
                e.preventDefault();
                return false;
            }
        });
    });
}

/**
 * Muestra un mensaje temporal en la página
 */
function mostrarMensaje(mensaje, tipo) {
    // Eliminar mensajes anteriores
    const mensajesAnteriores = document.querySelectorAll('.mensaje-temporal');
    mensajesAnteriores.forEach(msg => msg.remove());
    
    // Crear nuevo mensaje
    const contenedor = document.querySelector('.admin-main') || document.body;
    const mensajeEl = document.createElement('div');
    mensajeEl.className = `mensaje ${tipo} mensaje-temporal`;
    mensajeEl.textContent = mensaje;
    mensajeEl.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 500;
        z-index: 1000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        max-width: 300px;
        text-align: center;
        animation: fadeInOut 5s ease-in-out;
    `;
    
    // Estilos por tipo
    if (tipo === 'exito') {
        mensajeEl.style.backgroundColor = '#d4edda';
        mensajeEl.style.color = '#155724';
        mensajeEl.style.border = '1px solid #c3e6cb';
    } else if (tipo === 'error') {
        mensajeEl.style.backgroundColor = '#f8d7da';
        mensajeEl.style.color = '#721c24';
        mensajeEl.style.border = '1px solid #f5c6cb';
    } else if (tipo === 'advertencia') {
        mensajeEl.style.backgroundColor = '#fff3cd';
        mensajeEl.style.color = '#856404';
        mensajeEl.style.border = '1px solid #ffeaa7';
    }
    
    contenedor.appendChild(mensajeEl);
    
    // Eliminar mensaje después de 5 segundos
    setTimeout(() => {
        if (mensajeEl.parentNode) {
            mensajeEl.parentNode.removeChild(mensajeEl);
        }
    }, 5000);
}

// === Animación CSS para mensajes ===
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeInOut {
        0% { opacity: 0; transform: translateX(10px); }
        10% { opacity: 1; transform: translateX(0); }
        90% { opacity: 1; transform: translateX(0); }
        100% { opacity: 0; transform: translateX(10px); }
    }
`;
document.head.appendChild(style);