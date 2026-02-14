<?php
// Determinar la página actual para resaltar el enlace activo
$pagina_actual = basename($_SERVER['REQUEST_URI']);
$pagina_actual = explode('?', $pagina_actual)[0]; // Eliminar parámetros GET
?>

<aside class="admin-sidebar">
    <div class="sidebar-header">
        <h2>📊 Admin Panel</h2>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="/?action=dashboard" 
                   class="<?php echo ($pagina_actual === '' || strpos($pagina_actual, 'dashboard') !== false) ? 'activo' : ''; ?>">
                    🏠 Dashboard
                </a>
            </li>
            <li>
                <a href="/?action=empleados" 
                   class="<?php echo (strpos($pagina_actual, 'empleados') !== false) ? 'activo' : ''; ?>">
                    👥 Empleados
                </a>
            </li>
            <li>
                <a href="/?action=reportes" 
                   class="<?php echo (strpos($pagina_actual, 'reportes') !== false) ? 'activo' : ''; ?>">
                    📈 Reportes
                </a>
            </li>
            <li>
                <a href="/?action=configuracion" 
                   class="<?php echo (strpos($pagina_actual, 'configuracion') !== false) ? 'activo' : ''; ?>">
                    ⚙️ Configuración
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <form action="/?action=logout" method="POST" style="display: inline;">
            <button type="submit" class="btn-logout">🚪 Cerrar Sesión</button>
        </form>
        <div class="usuario-info">
            <?php echo isset($_SESSION['admin_nombre']) ? 'Hola, ' . htmlspecialchars($_SESSION['admin_nombre'], ENT_QUOTES, 'UTF-8') : ''; ?>
        </div>
    </div>
</aside>