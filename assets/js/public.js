/**
 * Funcionalidad para la interfaz pública de registro de asistencia
 * Sistema de Registro de Ingreso y Salida
 */

document.addEventListener('DOMContentLoaded', function() {
    // Obtener elementos
    const cedulaInput = document.getElementById('cedula');
    const form = document.querySelector('.registro-form');
    
    if (!cedulaInput || !form) {
        return; // Salir si no estamos en la página correcta
    }

    // === Validación en tiempo real ===
    cedulaInput.addEventListener('input', function() {
        // Permitir solo números
        this.value = this.value.replace(/[^0-9]/g, '');
        
        // Limitar longitud (máximo 20 dígitos)
        if (this.value.length > 20) {
            this.value = this.value.slice(0, 20);
        }
        
        // Mostrar feedback visual
        actualizarEstadoInput(this);
    });

    // === Validación al enviar ===
    form.addEventListener('submit', function(e) {
        const cedula = cedulaInput.value.trim();
        
        if (cedula.length < 5) {
            e.preventDefault();
            mostrarMensaje('La cédula debe tener al menos 5 dígitos.', 'error');
            cedulaInput.focus();
            return false;
        }
        
        if (cedula.length > 20) {
            e.preventDefault();
            mostrarMensaje('La cédula no puede tener más de 20 dígitos.', 'error');
            cedulaInput.focus();
            return false;
        }
        
        // Mostrar mensaje de carga
        const boton = form.querySelector('button[type="submit"]');
        const textoOriginal = boton.textContent;
        boton.textContent = 'Registrando...';
        boton.disabled = true;
        
        // Restaurar botón después de 3 segundos (en caso de error)
        setTimeout(() => {
            if (boton.disabled) {
                boton.textContent = textoOriginal;
                boton.disabled = false;
            }
        }, 3000);
    });

    // === Teclado numérico virtual (opcional) ===
    if (window.matchMedia('(max-width: 768px)').matches) {
        // En dispositivos móviles, forzar teclado numérico
        cedulaInput.setAttribute('inputmode', 'numeric');
        cedulaInput.setAttribute('pattern', '[0-9]*');
    }

    // === Funciones auxiliares ===
    
    /**
     * Actualiza el estado visual del campo de cédula
     */
    function actualizarEstadoInput(input) {
        const longitud = input.value.length;
        const parent = input.closest('.input-group');
        
        if (longitud === 0) {
            parent.style.borderColor = '';
        } else if (longitud < 5) {
            parent.style.borderColor = '#e74c3c'; // Rojo
        } else if (longitud <= 20) {
            parent.style.borderColor = '#2ecc71'; // Verde
        } else {
            parent.style.borderColor = '#e74c3c'; // Rojo
        }
    }
    
    /**
     * Muestra un mensaje temporal en la página
     */
    function mostrarMensaje(mensaje, tipo) {
        // Eliminar mensajes anteriores
        const mensajesAnteriores = document.querySelectorAll('.mensaje-temporal');
        mensajesAnteriores.forEach(msg => msg.remove());
        
        // Crear nuevo mensaje
        const contenedor = document.querySelector('.registro-container') || document.body;
        const mensajeEl = document.createElement('div');
        mensajeEl.className = `mensaje ${tipo} mensaje-temporal`;
        mensajeEl.textContent = mensaje;
        mensajeEl.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            max-width: 90%;
            text-align: center;
            animation: fadeInOut 3s ease-in-out;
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
        
        // Eliminar mensaje después de 3 segundos
        setTimeout(() => {
            if (mensajeEl.parentNode) {
                mensajeEl.parentNode.removeChild(mensajeEl);
            }
        }, 3000);
    }
    
    // === Animación CSS para mensajes ===
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeInOut {
            0% { opacity: 0; transform: translateX(-50%) translateY(-10px); }
            10% { opacity: 1; transform: translateX(-50%) translateY(0); }
            90% { opacity: 1; transform: translateX(-50%) translateY(0); }
            100% { opacity: 0; transform: translateX(-50%) translateY(-10px); }
        }
    `;
    document.head.appendChild(style);
    
    // === Auto-focus en dispositivos táctiles ===
    if ('ontouchstart' in window || navigator.maxTouchPoints) {
        cedulaInput.focus();
    }
    
    // === Prevención de doble envío ===
    let formularioEnviado = false;
    form.addEventListener('submit', function() {
        if (formularioEnviado) {
            return false;
        }
        formularioEnviado = true;
    });
});