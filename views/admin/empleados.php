<?php
// Datos recibidos del controlador
$empleados = $empleados ?? [];
$errores_importacion = $errores_importacion ?? [];
$mensaje = $mensaje ?? '';
$tipo_mensaje = $tipo_mensaje ?? '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empleados - Sistema de Asistencia</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-empleados">
    <?php include '../layouts/header.php'; ?>
    
    <div class="admin-layout">
        <?php include '../layouts/admin_sidebar.php'; ?>
        
        <main class="admin-main">
            <header class="page-header">
                <h1>👥 Gestión de Empleados</h1>
                <p>Administra el personal de la empresa: crea, edita y carga empleados en masa</p>
            </header>

            <?php if ($mensaje): ?>
                <div class="mensaje <?php echo htmlspecialchars($tipo_mensaje, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <!-- Pestañas de navegación -->
            <div class="tabs">
                <button class="tab-btn active" onclick="mostrarSeccion('listado')">📋 Listado</button>
                <button class="tab-btn" onclick="mostrarSeccion('crear')">➕ Crear Empleado</button>
                <button class="tab-btn" onclick="mostrarSeccion('carga-masiva')">📤 Carga Masiva</button>
            </div>

            <!-- Sección: Listado de Empleados -->
            <section id="listado" class="seccion-tab activa">
                <div class="acciones-listado">
                    <a href="/?action=empleados&descargar_plantilla=1" class="btn-descargar">
                        📥 Descargar Plantilla Excel
                    </a>
                </div>
                
                <?php if (!empty($empleados)): ?>
                    <div class="tabla-responsive">
                        <table class="tabla-empleados">
                            <thead>
                                <tr>
                                    <th>Cédula</th>
                                    <th>Nombre</th>
                                    <th>Teléfono</th>
                                    <th>Cargo</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($empleados as $emp): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($emp['cedula'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($emp['nombre_completo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($emp['telefono'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($emp['cargo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td>
                                            <span class="estado <?php echo $emp['activo'] ? 'activo' : 'inactivo'; ?>">
                                                <?php echo $emp['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn-accion editar" onclick="editarEmpleado('<?php echo $emp['cedula']; ?>')">
                                                ✏️ Editar
                                            </button>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('¿Desactivar este empleado?')">
                                                <input type="hidden" name="accion" value="desactivar">
                                                <input type="hidden" name="cedula" value="<?php echo $emp['cedula']; ?>">
                                                <button type="submit" class="btn-accion desactivar">❌ Desactivar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="mensaje advertencia">
                        No hay empleados registrados. Comienza creando uno o importando desde Excel.
                    </div>
                <?php endif; ?>
            </section>

            <!-- Sección: Crear Empleado -->
            <section id="crear" class="seccion-tab">
                <h2>Crear Nuevo Empleado</h2>
                <form method="POST" action="/?action=empleados" class="formulario-empleado">
                    <input type="hidden" name="accion" value="crear">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="cedula">Cédula *</label>
                            <input type="text" id="cedula" name="cedula" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="nombre">Nombre Completo *</label>
                            <input type="text" id="nombre" name="nombre" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input type="text" id="telefono" name="telefono">
                        </div>
                        
                        <div class="form-group">
                            <label for="cargo">Cargo *</label>
                            <input type="text" id="cargo" name="cargo" required>
                        </div>
                    </div>
                    
                    <h3>Horario Semanal</h3>
                    <div class="horario-semanal">
                        <?php
                        $dias = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];
                        foreach ($dias as $dia):
                        ?>
                            <div class="dia-horario">
                                <label><?php echo ucfirst($dia); ?>:</label>
                                <input type="text" name="horario[<?php echo $dia; ?>]" 
                                       placeholder="08:00-17:00 o dejar vacío"
                                       pattern="([0-1]?[0-9]|2[0-3]):[0-5][0-9]-([0-1]?[0-9]|2[0-3]):[0-5][0-9]">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button type="submit" class="btn-guardar">💾 Guardar Empleado</button>
                </form>
            </section>

            <!-- Sección: Carga Masiva -->
            <section id="carga-masiva" class="seccion-tab">
                <h2>Carga Masiva de Empleados</h2>
                <div class="instrucciones-carga">
                    <p>1. Descarga la <a href="/?action=empleados&descargar_plantilla=1">plantilla Excel</a></p>
                    <p>2. Llena los datos respetando el formato</p>
                    <p>3. Sube el archivo aquí</p>
                </div>
                
                <form method="POST" enctype="multipart/form-data" action="/?action=empleados">
                    <input type="hidden" name="accion" value="importar_excel">
                    <div class="form-group">
                        <label for="archivo_excel">Archivo Excel (.xlsx)</label>
                        <input type="file" id="archivo_excel" name="archivo_excel" accept=".xlsx" required>
                    </div>
                    <button type="submit" class="btn-cargar">📤 Cargar Empleados</button>
                </form>
                
                <?php if (!empty($errores_importacion)): ?>
                    <div class="errores-importacion">
                        <h3>Errores encontrados:</h3>
                        <ul>
                            <?php foreach ($errores_importacion as $error): ?>
                                <li>
                                    Cédula: <?php echo htmlspecialchars($error['cedula'], ENT_QUOTES, 'UTF-8'); ?> - 
                                    <?php echo htmlspecialchars($error['error'], ENT_QUOTES, 'UTF-8'); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <?php include '../layouts/footer.php'; ?>

    <script>
        function mostrarSeccion(seccion) {
            // Ocultar todas las secciones
            document.querySelectorAll('.seccion-tab').forEach(sec => {
                sec.classList.remove('activa');
            });
            // Quitar clase active de todos los botones
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            // Mostrar sección seleccionada
            document.getElementById(seccion).classList.add('activa');
            // Activar botón correspondiente
            event.target.classList.add('active');
        }
        
        function editarEmpleado(cedula) {
            alert('Funcionalidad de edición en desarrollo. Cédula: ' + cedula);
            // En implementación completa, abriría un modal o redirigiría a formulario de edición
        }
    </script>
</body>
</html>