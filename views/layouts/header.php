<?php
// Obtener título de la página (por defecto)
$titulo = $titulo ?? 'Sistema de Asistencia';
// Obtener mensajes de sesión si existen
$mensaje = $_SESSION['mensaje'] ?? null;
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? null;

// Limpiar mensajes después de mostrarlos
if (isset($_SESSION['mensaje'])) {
    unset($_SESSION['mensaje']);
    unset($_SESSION['tipo_mensaje']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistema de registro de ingreso y salida para empresas">
    <title><?php echo htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8'); ?> - Sistema de Asistencia</title>
    
    <!-- Favicon (opcional) -->
    <link rel="icon" href="/assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Estilos principales -->
    <link rel="stylesheet" href="/assets/css/style.css">
    
    <!-- Chart.js para gráficos en reportes (solo en páginas admin) -->
    <?php if (strpos($_SERVER['REQUEST_URI'], 'admin') !== false || strpos($_SERVER['REQUEST_URI'], 'reportes') !== false): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php endif; ?>
    
    <!-- Estilos específicos por página (opcional) -->
    <?php if (isset($css_extra)): ?>
        <?php foreach ($css_extra as $css): ?>
            <link rel="stylesheet" href="<?php echo htmlspecialchars($css, ENT_QUOTES, 'UTF-8'); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="<?php echo isset($body_class) ? htmlspecialchars($body_class, ENT_QUOTES, 'UTF-8') : ''; ?>">
    
    <!-- Mensaje flash global (éxito/error/advertencia) -->
    <?php if ($mensaje): ?>
        <div class="alerta-global <?php echo htmlspecialchars($tipo_mensaje, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>