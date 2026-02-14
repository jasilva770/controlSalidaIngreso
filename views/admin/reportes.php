<?php
// Datos recibidos del controlador
$datos_reporte = $datos_reporte ?? [];
$resumen_general = $resumen_general ?? [];
$fecha_inicio = $fecha_inicio ?? date('Y-m-d', strtotime('-30 days'));
$fecha_fin = $fecha_fin ?? date('Y-m-d');
$cedula_filtro = $cedula_filtro ?? '';
$empleados = $empleados ?? [];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Sistema de Asistencia</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-reportes">
    <?php include '../layouts/header.php'; ?>
    
    <div class="admin-layout">
        <?php include '../layouts/admin_sidebar.php'; ?>
        
        <main class="admin-main">
            <header class="page-header">
                <h1>📊 Reportes de Asistencia</h1>
                <p>Genera reportes detallados por rango de fechas y empleado</p>
            </header>

            <!-- Formulario de filtros -->
            <section class="filtro-seccion">
                <form method="POST" action="/?action=reportes" class="filtro-form">
                    <div class="filtro-grupo">
                        <label for="fecha_inicio">Fecha Inicio:</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" 
                               value="<?php echo htmlspecialchars($fecha_inicio, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="fecha_fin">Fecha Fin:</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" 
                               value="<?php echo htmlspecialchars($fecha_fin, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="cedula">Empleado (opcional):</label>
                        <select id="cedula" name="cedula">
                            <option value="">Todos los empleados</option>
                            <?php foreach ($empleados as $emp): ?>
                                <option value="<?php echo htmlspecialchars($emp['cedula'], ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo ($cedula_filtro === $emp['cedula']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($emp['nombre_completo'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="generar" value="1" class="btn-filtrar">Generar Reporte</button>
                    <?php if (!empty($datos_reporte)): ?>
                        <button type="submit" name="exportar_pdf" value="1" class="btn-exportar">📄 Exportar PDF</button>
                        <button type="submit" name="exportar_csv" value="1" class="btn-exportar">📊 Exportar CSV</button>
                    <?php endif; ?>
                </form>
            </section>

            <?php if (!empty($datos_reporte)): ?>
                <!-- Resumen General -->
                <section class="resumen-general">
                    <h2>Resumen General</h2>
                    <div class="kpi-cards">
                        <div class="kpi-card">
                            <span class="kpi-valor"><?php echo count($resumen_general); ?></span>
                            <span class="kpi-label">Empleados Evaluados</span>
                        </div>
                        <div class="kpi-card">
                            <span class="kpi-valor"><?php echo $resumen_general['promedio_horas'] ?? '0'; ?>h</span>
                            <span class="kpi-label">Promedio Horas/Día</span>
                        </div>
                        <div class="kpi-card">
                            <span class="kpi-valor"><?php echo $resumen_general['puntualidad'] ?? '0'; ?>%</span>
                            <span class="kpi-label">Puntualidad Global</span>
                        </div>
                        <div class="kpi-card">
                            <span class="kpi-valor"><?php echo $resumen_general['total_retrasos'] ?? '0'; ?> min</span>
                            <span class="kpi-label">Retrasos Acumulados</span>
                        </div>
                    </div>
                </section>

                <!-- Gráficos -->
                <section class="graficos-seccion">
                    <div class="grafico-container">
                        <h3>Horas Trabajadas por Empleado</h3>
                        <canvas id="graficoHoras"></canvas>
                    </div>
                    <div class="grafico-container">
                        <h3>Evolución de Retrasos (Últimos 15 días)</h3>
                        <canvas id="graficoRetrasos"></canvas>
                    </div>
                    <div class="grafico-container">
                        <h3>Distribución de Estados</h3>
                        <canvas id="graficoEstados"></canvas>
                    </div>
                </section>

                <!-- Tabla Detallada -->
                <section class="tabla-seccion">
                    <h2>Desglose por Empleado</h2>
                    <div class="tabla-responsive">
                        <table class="tabla-reportes">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Días Trab.</th>
                                    <th>Horas Totales</th>
                                    <th>Retraso Total</th>
                                    <th>Ausencias</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($datos_reporte as $fila): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($fila['nombre_completo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo $fila['dias_trabajados'] ?? '0'; ?></td>
                                        <td><?php echo $fila['horas_totales'] ?? '0:00'; ?></td>
                                        <td><?php echo $fila['retraso_total'] ?? '0 min'; ?></td>
                                        <td><?php echo $fila['ausencias'] ?? '0'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php else: ?>
                <div class="mensaje advertencia">
                    <?php echo !empty($_POST) ? 'No se encontraron registros para el período seleccionado.' : 'Selecciona un rango de fechas para generar el reporte.'; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <?php include '../layouts/footer.php'; ?>

    <?php if (!empty($datos_reporte)): ?>
    <script>
        // Datos para gráficos
        const datosReporte = <?php echo json_encode($datos_reporte); ?>;
        
        // Gráfico de Horas Trabajadas
        const ctxHoras = document.getElementById('graficoHoras').getContext('2d');
        new Chart(ctxHoras, {
            type: 'bar',
            data: {
                labels: datosReporte.map(item => item.nombre_completo),
                datasets: [{
                    label: 'Horas Trabajadas',
                    data: datosReporte.map(item => {
                        const horas = item.horas_totales || '0:00';
                        const [h, m] = horas.split(':').map(Number);
                        return h + (m / 60);
                    }),
                    backgroundColor: '#3498db'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Horas' }
                    }
                }
            }
        });

        // Gráfico de Evolución de Retrasos (simulado con datos aleatorios para ejemplo)
        const ctxRetrasos = document.getElementById('graficoRetrasos').getContext('2d');
        const fechas = Array.from({length: 15}, (_, i) => {
            const d = new Date();
            d.setDate(d.getDate() - 14 + i);
            return d.toLocaleDateString('es-ES', { day: 'numeric', month: 'short' });
        });
        new Chart(ctxRetrasos, {
            type: 'line',
            data: {
                labels: fechas,
                datasets: [{
                    label: 'Minutos de Retraso',
                    data: Array.from({length: 15}, () => Math.floor(Math.random() * 30)),
                    borderColor: '#e74c3c',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Gráfico de Distribución de Estados
        const ctxEstados = document.getElementById('graficoEstados').getContext('2d');
        new Chart(ctxEstados, {
            type: 'pie',
            data: {
                labels: ['Puntual', 'Retraso', 'Ausente', 'Fuera de Horario'],
                datasets: [{
                    data: [45, 30, 15, 10], // Valores simulados
                    backgroundColor: ['#2ecc71', '#e74c3c', '#9b59b6', '#f39c12']
                }]
            },
            options: { responsive: true }
        });
    </script>
    <?php endif; ?>
</body>
</html>