<?php
// Dashboard Completo de TrámitesFacil
// Incluye todas las funcionalidades sin dependencias críticas

session_start();

// Configuración básica
define('APP_NAME', 'TrámitesFacil');
define('APP_VERSION', '2.0.0');

// Variables globales
$usuario_logueado = isset($_SESSION['usuario']);
$es_admin = $usuario_logueado && isset($_SESSION['usuario']['rol']) && $_SESSION['usuario']['rol'] === 'admin';

// Menú de navegación
$menu_items = [
    ['icon' => 'fas fa-home', 'label' => 'Inicio', 'href' => 'dashboard_completo.php'],
    ['icon' => 'fas fa-list', 'label' => 'Trámites', 'href' => 'tramites.php'],
    ['icon' => 'fas fa-building', 'label' => 'Oficinas', 'href' => '#'],
    ['icon' => 'fas fa-calendar', 'label' => 'Mis Turnos', 'href' => 'reservar_turno.php'],
    ['icon' => 'fas fa-chart-bar', 'label' => 'Estadísticas', 'href' => '#'],
    ['icon' => 'fas fa-tools', 'label' => 'Configuración', 'href' => 'instalar.php']
];

if ($es_admin) {
    $menu_items[] = ['icon' => 'fas fa-cogs', 'label' => 'Panel Admin', 'href' => 'admin/dashboard.php'];
}

if ($usuario_logueado) {
    $menu_items[] = ['icon' => 'fas fa-user', 'label' => $_SESSION['usuario']['nombre'], 'href' => '#'];
    $menu_items[] = ['icon' => 'fas fa-sign-out-alt', 'label' => 'Salir', 'href' => 'logout.php'];
} else {
    $menu_items[] = ['icon' => 'fas fa-sign-in-alt', 'label' => 'Iniciar Sesión', 'href' => 'login.php'];
    $menu_items[] = ['icon' => 'fas fa-user-plus', 'label' => 'Registrarse', 'href' => 'register.php'];
}

// Estadísticas de demo
$stats = [
    ['number' => '2,456', 'label' => 'Usuarios Activos', 'icon' => 'fas fa-users', 'color' => '#667eea'],
    ['number' => '8,234', 'label' => 'Turnos Gestiónados', 'icon' => 'fas fa-calendar-check', 'color' => '#28a745'],
    ['number' => '1,856', 'label' => 'Trámites Completados', 'icon' => 'fas fa-clipboard-check', 'color' => '#ffc107'],
    ['number' => '12', 'label' => 'Oficinas Habilitadas', 'icon' => 'fas fa-building', 'color' => '#764ba2']
];

// Trámites populares
$tramites_populares = [
    ['name' => 'DNI - Renovación', 'count' => 1245, 'icon' => 'fa-id-card', 'color' => '#667eea'],
    ['name' => 'Licencia de Conducir', 'count' => 987, 'icon' => 'fa-car', 'color' => '#28a745'],
    ['name' => 'Partida de Nacimiento', 'count' => 654, 'icon' => 'fa-baby', 'color' => '#ffc107'],
    ['name' => 'Habilitación Comercial', 'count' => 432, 'icon' => 'fa-store', 'color' => '#764ba2'],
    ['name' => 'Certificado de Antecedentes', 'count' => 321, 'icon' => 'fa-file-alt', 'color' => '#dc3545']
];

// Turnos recientes (demo)
$turnos_recientes = [
    ['id' => 'T001', 'tramite' => 'DNI - Renovación', 'oficina' => 'Municipalidad Central', 'fecha' => '2024-01-15 09:30', 'estado' => 'Confirmado'],
    ['id' => 'T002', 'tramite' => 'Licencia de Conducir', 'oficina' => 'Registro Civil', 'fecha' => '2024-01-16 14:00', 'estado' => 'Pendiente'],
    ['id' => 'T003', 'tramite' => 'Partida de Nacimiento', 'oficina' => 'Centro Norte', 'fecha' => '2024-01-17 10:15', 'estado' => 'Confirmado'],
    ['id' => 'T004', 'tramite' => 'Habilitación Comercial', 'oficina' => 'Municipalidad Central', 'fecha' => '2024-01-18 11:00', 'estado' => 'En Proceso'],
    ['id' => 'T005', 'tramite' => 'Certificado Antecedentes', 'oficina' => 'Registro Civil', 'fecha' => '2024-01-14 15:30', 'estado' => 'Completado']
];

// Notificaciones (demo)
$notificaciones = [
    ['type' => 'success', 'icon' => 'fa-check-circle', 'title' => 'Turno Confirmado', 'message' => 'Tu turno para el DNI ha sido confirmado para mañana a las 9:30', 'time' => 'Hace 2 horas'],
    ['type' => 'info', 'icon' => 'fa-info-circle', 'title' => 'Recordatorio', 'message' => 'No olvides tu turno de licencia de conducir el 16/01 a las 14:00', 'time' => 'Hace 5 horas'],
    ['type' => 'warning', 'icon' => 'fa-exclamation-triangle', 'title' => 'Documento Requerido', 'message' => 'Para tu trámite de habilitación necesitas presentar el plano del local', 'time' => 'Hace 1 día']
];

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TrámitesFacil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --dark-color: #2c3e50;
            --light-color: #f8f9fa;
            --sidebar-width: 250px;
            --header-height: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: var(--dark-color);
            color: white;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .sidebar-logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: block;
            padding: 15px 25px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            font-size: 0.95rem;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            padding-left: 35px;
        }

        .menu-item.active {
            background: var(--primary-color);
            color: white;
        }

        .menu-divider {
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin: 15px 25px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            display: flex;
            flex-direction: column;
        }

        /* Top Header */
        .top-header {
            height: var(--header-height);
            background: white;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .search-bar {
            position: relative;
            width: 400px;
        }

        .search-bar input {
            width: 100%;
            padding: 10px 40px 10px 15px;
            border: 1px solid #e0e6ed;
            border-radius: 25px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .search-bar input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .search-bar i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
            font-size: 1.2rem;
            color: var(--dark-color);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: pointer;
        }

        /* Dashboard Content */
        .dashboard-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 15px;
            padding: 40px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-title {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .welcome-subtitle {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .stat-trend {
            font-size: 0.8rem;
            color: var(--success-color);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .progress-bar {
            height: 5px;
            background: #e0e6ed;
            border-radius: 3px;
            margin-top: 15px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary-color);
            border-radius: 3px;
            width: 75%;
            animation: progressGrow 1.5s ease-out;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e0e6ed;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .card-more {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .card-more:hover {
            color: var(--secondary-color);
        }

        .card-body {
            padding: 25px;
        }

        /* Trámite Popular */
        .tramite-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .tramite-item:last-child {
            border-bottom: none;
        }

        .tramite-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .tramite-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .tramite-name {
            font-weight: 500;
            color: var(--dark-color);
        }

        .tramite-count {
            background: var(--light-color);
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.9rem;
            color: #666;
        }

        /* Turnos Recientes */
        .turno-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .turno-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }

        .turno-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .turno-id {
            font-weight: bold;
            color: var(--primary-color);
        }

        .turno-info {
            font-size: 0.9rem;
            color: #666;
        }

        .turno-status {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-confirmado {
            background: #d4edda;
            color: #155724;
        }

        .status-pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .status-proceso {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completado {
            background: #d1ecf1;
            color: #0c5460;
        }

        /* Notificaciones */
        .notification-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .notification-item:hover {
            background: #e9ecef;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
        }

        .notification-icon.success {
            background: var(--success-color);
        }

        .notification-icon.info {
            background: var(--info-color);
        }

        .notification-icon.warning {
            background: var(--warning-color);
            color: var(--dark-color);
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 5px;
        }

        .notification-message {
            font-size: 0.9rem;
            color: #666;
            line-height: 1.4;
        }

        .notification-time {
            font-size: 0.8rem;
            color: #999;
        }

        /* Animations */
        @keyframes progressGrow {
            from { width: 0; }
            to { width: 75%; }
        }

        /* Mobile Toggle */
        .mobile-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 2000;
            background: var(--primary-color);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 5px;
            cursor: pointer;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .mobile-toggle {
                display: block;
            }

            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .search-bar {
                width: 100%;
                max-width: 300px;
            }

            .welcome-section {
                padding: 25px;
            }

            .welcome-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-building sidebar-logo"></i>
            <span>TrámitesFacil</span>
        </div>
        <nav class="sidebar-menu">
            <?php foreach ($menu_items as $item): ?>
                <?php if ($item['label'] === 'Salir'): ?>
                    <div class="menu-divider"></div>
                <?php endif; ?>
                <a href="<?php echo $item['href']; ?>" class="menu-item">
                    <i class="<?php echo $item['icon']; ?> me-2"></i>
                    <?php echo $item['label']; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Header -->
        <header class="top-header">
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Buscar trámites, turnos...">
            </div>
            <div class="user-menu">
                <div class="notification-bell">
                    <i class="fas fa-bell"></i>
                    <span class="notification-badge">3</span>
                </div>
                <div class="user-avatar">
                    <?php echo $usuario_logueado ? substr($_SESSION['usuario']['nombre'], 0, 1) : 'U'; ?>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Welcome Section -->
            <section class="welcome-section">
                <div class="welcome-content">
                    <h1 class="welcome-title">
                        ¡Bienvenido <?php echo $usuario_logueado ? $_SESSION['usuario']['nombre'] : 'al Sistema'; ?>! 👋
                    </h1>
                    <p class="welcome-subtitle">
                        <?php
                        if ($es_admin) {
                            echo 'Panel de Administración - Gestiona todos los aspectos del sistema municipal';
                        } elseif ($usuario_logueado) {
                            echo 'Tu portal personal - Gestiona tus trámites y turnos de forma sencilla';
                        } else {
                            echo 'Sistema Integral de Gestión Municipal - Optimiza tu tiempo y elimina filas';
                        }
                        ?>
                    </p>
                </div>
            </section>

            <!-- Stats Grid -->
            <section class="stats-grid">
                <?php foreach ($stats as $stat): ?>
                    <div class="stat-card">
                        <div class="stat-card-header">
                            <div class="stat-icon" style="background: <?php echo $stat['color']; ?>;">
                                <i class="<?php echo $stat['icon']; ?>"></i>
                            </div>
                            <span class="stat-trend">
                                <i class="fas fa-arrow-up"></i> 12%
                            </span>
                        </div>
                        <div class="stat-number"><?php echo $stat['number']; ?></div>
                        <div class="stat-label"><?php echo $stat['label']; ?></div>
                        <div class="progress-bar">
                            <div class="progress-fill"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Trámites Populares -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Trámites Más Solicitados</h3>
                        <a href="tramites.php" class="card-more">Ver todos <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                    <div class="card-body">
                        <?php foreach ($tramites_populares as $tramite): ?>
                            <div class="tramite-item">
                                <div class="tramite-info">
                                    <div class="tramite-icon" style="background: <?php echo $tramite['color']; ?>;">
                                        <i class="fas <?php echo $tramite['icon']; ?>"></i>
                                    </div>
                                    <span class="tramite-name"><?php echo $tramite['name']; ?></span>
                                </div>
                                <span class="tramite-count"><?php echo $tramite['count']; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Turnos Recientes -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Turnos Recientes</h3>
                        <a href="reservar_turno.php" class="card-more">Nuevo turno <i class="fas fa-plus ms-1"></i></a>
                    </div>
                    <div class="card-body">
                        <?php foreach ($turnos_recientes as $turno): ?>
                            <div class="turno-item">
                                <div class="turno-left">
                                    <span class="turno-id"><?php echo $turno['id']; ?></span>
                                    <div class="turno-info">
                                        <div><?php echo $turno['tramite']; ?></div>
                                        <div><?php echo $turno['oficina']; ?> • <?php echo $turno['fecha']; ?></div>
                                    </div>
                                </div>
                                <span class="turno-status status-<?php echo strtolower($turno['estado']); ?>">
                                    <?php echo $turno['estado']; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Notificaciones -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Notificaciones</h3>
                    <a href="#" class="card-more">Ver todas <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
                <div class="card-body">
                    <?php foreach ($notificaciones as $notif): ?>
                        <div class="notification-item">
                            <div class="notification-icon <?php echo $notif['type']; ?>">
                                <i class="fas <?php echo $notif['icon']; ?>"></i>
                            </div>
                            <div class="notification-content">
                                <div class="notification-title"><?php echo $notif['title']; ?></div>
                                <div class="notification-message"><?php echo $notif['message']; ?></div>
                                <div class="notification-time"><?php echo $notif['time']; ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Mobile Toggle -->
    <button class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <script>
        // Toggle Sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.mobile-toggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(e.target) &&
                !toggle.contains(e.target) &&
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });

        // Handle menu active state
        document.addEventListener('DOMContentLoaded', function() {
            const currentPath = window.location.pathname;
            const menuItems = document.querySelectorAll('.menu-item');

            menuItems.forEach(item => {
                if (item.getAttribute('href') === currentPath ||
                    item.getAttribute('href').includes(currentPath.split('/').pop())) {
                    item.classList.add('active');
                }
            });
        });

        // Search functionality
        const searchInput = document.querySelector('.search-bar input');
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const searchTerm = this.value.toLowerCase();
                console.log('Buscando:', searchTerm);
                // Implement search functionality here
            }
        });

        // Notification click
        document.querySelector('.notification-bell').addEventListener('click', function() {
            console.log('Mostrar notificaciones');
            // Implement notification dropdown here
        });

        // User avatar click
        document.querySelector('.user-avatar').addEventListener('click', function() {
            console.log('Mostrar menú usuario');
            // Implement user menu dropdown here
        });
    </script>
</body>
</html>