<?php
// Datos recibidos del controlador
$kpi = $kpi ?? [
    'empleados_registrados' => 0,
    'empleados_presentes' => 0,
    'empleados_retraso' => 0,
    'jornadas_incompletas' => 0
];
$registros_recientes = $registros_recientes ?? [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Asistencia</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-dashboard">
    <?php include '../layouts/header.php'; ?>
    
    <div class="admin-layout">
        <?php include '../layouts/admin_sidebar.php'; ?>
        
        <main class="admin-main">
            <header class="page-header">
                <h1>🏠 Dashboard</h1>
                <p>Resumen ejecutivo y monitoreo en tiempo real</p>
            </header>

            <!-- KPIs (Indicadores Clave) -->
            <section class="kpi-seccion">
                <div class="kpi-cards">
                    <div class="kpi-card card-empleados">
                        <div class="kpi-icon">👥</div>
                        <div class="kpi-info">
                            <span class="kpi-valor"><?php echo $kpi['empleados_registrados']; ?></span>
                            <span class="kpi-label">Empleados Registrados</span>
                        </div>
                    </div>
                    
                    <div class="kpi-card card-presentes">
                        <div class="kpi-icon">✅</div>
                        <div class="kpi-info">
                            <span class="kpi-valor"><?php echo $kpi['empleados_presentes']; ?></span>
                            <span class="kpi-label">Presentes Hoy</span>
                        </div>
                    </div>
                    
                    <div class="kpi-card card-retraso">
                        <div class="kpi-icon">⚠️</div>
                        <div class="kpi-info">
                            <span class="kpi-valor"><?php echo $kpi['empleados_retraso']; ?></span>
                            <span class="kpi-label">Con Retraso Hoy</span>
                        </div>
                    </div>
                    
                    <div class="kpi-card card-incompletas">
                        <div class="kpi-icon">🔄</div>
                        <div class="kpi-info">
                            <span class="kpi-valor"><?php echo $kpi['jornadas_incompletas']; ?></span>
                            <span class="kpi-label">Jornadas Incompletas</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Monitor en Vivo -->
            <section class="monitor-seccion">
                <div class="monitor-header">
                    <h2>👁️ Monitor en Vivo</h2>
                    <p>Últimos 20 registros de asistencia</p>
                </div>
                
                <?php if (!empty($registros_recientes)): ?>
                    <div class="tabla-responsive">
                        <table class="tabla-monitor">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Cédula</th>
                                    <th>Hora</th>
                                    <th>Tipo</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($registros_recientes as $registro): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($registro['nombre_completo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($registro['cedula'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo date('H:i:s', strtotime($registro['hora_registro'])); ?></td>
                                        <td>
                                            <span class="tipo <?php echo $registro['tipo']; ?>">
                                                <?php echo $registro['tipo'] === 'ingreso' ? 'Ingreso' : 'Salida'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="estado <?php echo $registro['estado']; ?>">
                                                <?php 
                                                switch($registro['estado']) {
                                                    case 'puntual': echo 'Puntual'; break;
                                                    case 'retraso': echo 'Retraso'; break;
                                                    case 'fuera_horario': echo 'Fuera Horario'; break;
                                                    default: echo ucfirst($registro['estado']);
                                                }
                                                ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="mensaje advertencia">
                        No hay registros recientes. Los empleados aún no han registrado su asistencia hoy.
                    </div>
                <?php endif; ?>
            </section>

            <!-- Acciones Rápidas -->
            <section class="acciones-rapidas">
                <h2>⚡ Acciones Rápidas</h2>
                <div class="botones-acciones">
                    <a href="/?action=empleados" class="btn-accion">👥 Gestionar Empleados</a>
                    <a href="/?action=reportes" class="btn-accion">📊 Generar Reportes</a>
                    <a href="/?action=configuracion" class="btn-accion">⚙️ Configuración</a>
                </div>
            </section>
        </main>
    </div>

    <?php include '../layouts/footer.php'; ?>

    <!-- Script para actualización automática cada 30 segundos -->
    <script>
        // Actualizar automáticamente el monitor cada 30 segundos
        setTimeout(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>