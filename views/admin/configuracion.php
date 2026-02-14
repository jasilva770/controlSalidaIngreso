<?php
// Datos recibidos del controlador
$configuracion = $configuracion ?? [];
$mensaje = $mensaje ?? '';
$tipo_mensaje = $tipo_mensaje ?? '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración - Sistema de Asistencia</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-configuracion">
    <?php include '../layouts/header.php'; ?>
    
    <div class="admin-layout">
        <?php include '../layouts/admin_sidebar.php'; ?>
        
        <main class="admin-main">
            <header class="page-header">
                <h1>⚙️ Configuración del Sistema</h1>
                <p>Administra los parámetros globales del sistema de asistencia</p>
            </header>

            <?php if ($mensaje): ?>
                <div class="mensaje <?php echo htmlspecialchars($tipo_mensaje, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <section class="config-formulario">
                <form method="POST" action="/?action=configuracion" class="formulario-config">
                    <input type="hidden" name="guardar_config" value="1">
                    
                    <!-- Tolerancia de Retraso -->
                    <div class="config-item">
                        <div class="config-header">
                            <h3>⏱️ Tolerancia de Retraso</h3>
                            <p>Minutos permitidos después del horario de inicio sin considerarse retraso</p>
                        </div>
                        <div class="config-control">
                            <input 
                                type="number" 
                                name="tolerancia_minutos" 
                                value="<?php echo htmlspecialchars($configuracion['tolerancia_minutos'] ?? '15', ENT_QUOTES, 'UTF-8'); ?>"
                                min="0" 
                                max="60" 
                                required
                            >
                            <span class="unidad">minutos</span>
                        </div>
                    </div>

                    <!-- Hora de Salida Forzada -->
                    <div class="config-item">
                        <div class="config-header">
                            <h3>🌙 Hora de Salida Forzada</h3>
                            <p>Hora límite para cerrar automáticamente jornadas incompletas</p>
                        </div>
                        <div class="config-control">
                            <input 
                                type="time" 
                                name="hora_salida_forzada" 
                                value="<?php echo htmlspecialchars($configuracion['hora_salida_forzada'] ?? '23:59', ENT_QUOTES, 'UTF-8'); ?>"
                                required
                            >
                        </div>
                    </div>

                    <!-- Registro Fuera de Horario -->
                    <div class="config-item">
                        <div class="config-header">
                            <h3>📋 Registro Fuera de Horario</h3>
                            <p>Permitir que los empleados registren asistencia en días no laborables</p>
                        </div>
                        <div class="config-control">
                            <label class="switch">
                                <input 
                                    type="checkbox" 
                                    name="registro_fuera_horario" 
                                    value="1"
                                    <?php echo (isset($configuracion['registro_fuera_horario']) && $configuracion['registro_fuera_horario'] == '1') ? 'checked' : ''; ?>
                                >
                                <span class="slider round"></span>
                            </label>
                            <span class="switch-label">
                                <?php echo (isset($configuracion['registro_fuera_horario']) && $configuracion['registro_fuera_horario'] == '1') ? 'Habilitado' : 'Deshabilitado'; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Nombre de la Empresa -->
                    <div class="config-item">
                        <div class="config-header">
                            <h3>🏢 Nombre de la Empresa</h3>
                            <p>Nombre que aparecerá en los reportes y documentos</p>
                        </div>
                        <div class="config-control">
                            <input 
                                type="text" 
                                name="nombre_empresa" 
                                value="<?php echo htmlspecialchars($configuracion['nombre_empresa'] ?? 'Empresa S.A.S.', ENT_QUOTES, 'UTF-8'); ?>"
                                maxlength="100"
                                placeholder="Nombre de tu empresa"
                            >
                        </div>
                    </div>

                    <!-- Botón de Guardar -->
                    <div class="config-actions">
                        <button type="submit" class="btn-guardar">💾 Guardar Configuración</button>
                    </div>
                </form>
            </section>

            <section class="config-info">
                <h2>ℹ️ Información del Sistema</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <strong>Versión del Sistema:</strong>
                        <span>v1.0</span>
                    </div>
                    <div class="info-item">
                        <strong>Base de Datos:</strong>
                        <span>MySQL 8.0+</span>
                    </div>
                    <div class="info-item">
                        <strong>Última Actualización:</strong>
                        <span><?php echo date('d/m/Y H:i'); ?></span>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <?php include '../layouts/footer.php'; ?>

    <script>
        // Actualizar etiqueta del switch en tiempo real
        document.querySelector('input[name="registro_fuera_horario"]').addEventListener('change', function() {
            const label = document.querySelector('.switch-label');
            label.textContent = this.checked ? 'Habilitado' : 'Deshabilitado';
        });
    </script>
</body>
</html>