<?php
// Obtener mensaje de error si existe (desde URL o sesión)
$mensaje_error = '';
if (isset($_GET['error'])) {
    $mensaje_error = 'Credenciales incorrectas. Inténtalo de nuevo.';
} elseif (isset($_GET['mensaje']) && $_GET['tipo'] === 'exito') {
    $mensaje_exito = urldecode($_GET['mensaje']);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema de Asistencia</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-header">
            <h1>🔐 Inicio de Sesión</h1>
            <p>Acceso exclusivo para administradores</p>
        </div>

        <?php if (!empty($mensaje_error)): ?>
            <div class="mensaje error">
                <?php echo htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($mensaje_exito)): ?>
            <div class="mensaje exito">
                <?php echo htmlspecialchars($mensaje_exito, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form action="/?action=login" method="POST" class="login-form">
            <div class="input-group">
                <label for="usuario">Usuario:</label>
                <input 
                    type="text" 
                    id="usuario" 
                    name="usuario" 
                    required 
                    autofocus
                    placeholder="Tu nombre de usuario"
                >
            </div>
            
            <div class="input-group">
                <label for="contrasena">Contraseña:</label>
                <input 
                    type="password" 
                    id="contrasena" 
                    name="contrasena" 
                    required 
                    placeholder="Tu contraseña"
                >
            </div>
            
            <button type="submit" class="btn-login">Iniciar Sesión</button>
        </form>

        <div class="login-footer">
            <p>Sistema de Registro de Ingreso y Salida v1.0</p>
        </div>
    </div>
</body>
</html>