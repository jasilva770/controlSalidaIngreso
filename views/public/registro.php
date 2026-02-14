<?php
// Obtener resultado si existe (desde el controlador)
$resultado = $resultado ?? null;
$mensaje = $mensaje ?? '';
$tipo_mensaje = $tipo_mensaje ?? ''; // 'exito', 'error', 'advertencia'
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Asistencia - Empresa</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="public-body">
    <div class="registro-container">
        <header class="registro-header">
            <h1>🏢 Sistema de Asistencia</h1>
            <p>Digita tu número de cédula para registrar tu <?php echo date('d/m/Y'); ?></p>
        </header>

        <?php if ($mensaje): ?>
            <div class="mensaje <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form action="/?action=registrar" method="POST" class="registro-form">
            <div class="input-group">
                <label for="cedula">Cédula:</label>
                <input 
                    type="text" 
                    id="cedula" 
                    name="cedula" 
                    required 
                    autofocus
                    inputmode="numeric"
                    pattern="[0-9]*"
                    placeholder="Ej: 123456789"
                    autocomplete="off"
                >
            </div>
            <button type="submit" class="btn-registrar">Registrar Asistencia</button>
        </form>

        <footer class="registro-footer">
            <p>Sistema seguro • Solo se registra tu cédula</p>
        </footer>
    </div>

    <script src="/assets/js/public.js"></script>
</body>
</html>