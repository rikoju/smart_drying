<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * SHARED LAYOUT HEADER (LIGHT MINIMALIST RESPONSIVE)
 * =========================================================
 */

require_once __DIR__ . '/../core/db.php';

// Initial fetch for database counts
$sensorCount = 0;
$bmkgCount = 0;
$fusionCount = 0;

try {
    $sensorCount = $pdo->query("SELECT COUNT(*) FROM sensor_data")->fetchColumn();
    $bmkgCount = $pdo->query("SELECT COUNT(*) FROM bmkg_data")->fetchColumn();
    $fusionCount = $pdo->query("SELECT COUNT(*) FROM fusion_data")->fetchColumn();
} catch (Exception $e) {
    // Fail silently
}

// Helper to determine active navigation item
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Drying Monitoring Hub</title>
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-color: #fafafa;
            --sidebar-bg: #ffffff;
            --card-bg: #ffffff;
            --card-border: #e4e4e7;
            --primary: #09090b;
            --primary-glow: rgba(0, 0, 0, 0.03);
            --success: #10b981;
            --success-glow: rgba(16, 185, 129, 0.08);
            --warning: #f59e0b;
            --danger: #ef4444;
            --text-main: #09090b;
            --text-muted: #71717a;
            --font-main: 'Plus Jakarta Sans', sans-serif;
            --font-mono: 'Space Grotesk', sans-serif;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--font-main);
            background-color: var(--bg-color);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        /* Sidebar Styling (Desktop Default) */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--card-border);
            display: flex;
            flex-direction: column;
            padding: 40px 20px;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 45px;
            padding-left: 10px;
        }

        .logo-section i {
            font-size: 22px;
            color: var(--primary);
        }

        .logo-section h2 {
            font-family: var(--font-mono);
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .nav-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            border-radius: 8px;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 500;
            font-size: 13.5px;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .nav-item:hover, .nav-item.active {
            color: var(--primary);
            background: #f4f4f5;
            border-color: var(--card-border);
        }

        .nav-item i {
            font-size: 16px;
            width: 20px;
            text-align: center;
        }

        .nav-text {
            display: inline-block;
        }

        /* Main Workspace (Desktop Default) */
        .workspace {
            margin-left: 260px;
            flex: 1;
            padding: 50px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top Bar */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 45px;
            border-bottom: 1px solid var(--card-border);
            padding-bottom: 25px;
        }

        .page-title h1 {
            font-family: var(--font-mono);
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .page-title p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 6px;
        }

        .status-indicators {
            display: flex;
            gap: 14px;
        }

        .status-pill {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-online { background-color: var(--success); }
        .status-offline { background-color: var(--danger); }
        .status-checking { background-color: var(--warning); }

        /* Minimalist Card Container */
        .glass-container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        /* Grid Layouts (Desktop Default) */
        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 25px;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 25px;
        }

        .col-span-2 { grid-column: span 2; }
        .col-span-3 { grid-column: span 3; }

        /* Stat Card */
        .stat-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 10px;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        .stat-card:hover {
            border-color: #a1a1aa;
        }

        .stat-info h3 {
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 6px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-info p {
            font-size: 24px;
            font-weight: 700;
            font-family: var(--font-mono);
            color: var(--primary);
        }

        .stat-icon {
            font-size: 18px;
            width: 40px;
            height: 40px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f4f5;
            border: 1px solid var(--card-border);
            color: var(--primary);
        }

        /* Tables */
        .table-wrapper {
            overflow-x: auto;
            width: 100%;
            margin-top: 15px;
            border: 1px solid var(--card-border);
            border-radius: 8px;
            background: #ffffff;
        }

        .app-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .app-table th {
            padding: 12px 16px;
            border-bottom: 1px solid var(--card-border);
            color: var(--text-muted);
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: #f4f4f5;
        }

        .app-table td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--card-border);
            color: var(--text-main);
        }

        .app-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Badges Minimalist */
        .badge {
            padding: 4px 10px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 10px;
            letter-spacing: 0.5px;
            display: inline-block;
            text-transform: uppercase;
            border: 1px solid var(--card-border);
            background: #f4f4f5;
            color: var(--text-muted);
        }

        .badge-normal { 
            border-color: #e4e4e7; 
            color: #09090b;
        }
        .badge-warning { 
            border-color: var(--warning); 
            color: var(--warning);
        }
        .badge-highrisk { 
            border-color: #f97316; 
            color: #f97316;
        }
        .badge-danger { 
            border-color: var(--danger); 
            color: #ffffff;
            background: var(--danger);
        }

        /* =========================================================
         * MOBILE RESPONSIVE MEDIA QUERIES (MOBILE FIRST APPROACH)
         * =========================================================
         */
        @media screen and (max-width: 768px) {
            body {
                flex-direction: column;
            }

            /* Responsive Sidebar to Bottom Tab Bar */
            .sidebar {
                width: 100%;
                height: 65px;
                background: var(--sidebar-bg);
                border-right: none;
                border-top: 1px solid var(--card-border);
                position: fixed;
                top: auto;
                bottom: 0;
                left: 0;
                right: 0;
                padding: 0 10px;
                flex-direction: row;
                justify-content: space-around;
                align-items: center;
                box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.03);
                z-index: 1000;
            }

            .logo-section {
                display: none; /* Hide logo on mobile tab bar */
            }

            .nav-menu {
                flex-direction: row;
                width: 100%;
                justify-content: space-between;
                gap: 0;
            }

            .nav-item {
                flex-direction: column;
                gap: 3px;
                padding: 8px 6px;
                font-size: 10px;
                flex: 1;
                text-align: center;
                border-radius: 0;
                background: transparent;
                border: none;
            }

            .nav-item:hover, .nav-item.active {
                background: transparent;
                color: var(--primary);
            }

            .nav-item i {
                font-size: 18px;
                width: auto;
            }

            .nav-text {
                font-size: 8.5px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.3px;
            }

            /* Workspace Adjustments */
            .workspace {
                margin-left: 0;
                padding: 20px 16px 85px 16px; /* Extra bottom padding for tab bar safety */
            }

            /* Top bar mobile layout */
            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
                margin-bottom: 25px;
                padding-bottom: 20px;
            }

            .status-indicators {
                flex-direction: column;
                width: 100%;
                gap: 8px;
            }

            .status-pill {
                width: 100%;
                justify-content: space-between;
                padding: 10px 14px;
            }

            /* Main grids collapsing */
            .grid-3, .grid-2 {
                grid-template-columns: 1fr;
                gap: 16px;
                margin-bottom: 16px;
            }

            .glass-container {
                padding: 20px 16px;
                margin-bottom: 16px;
            }

            /* Mini blocks mapping */
            .sensor-grid {
                grid-template-columns: repeat(2, 1fr) !important;
            }

            .sensor-mini-grid {
                grid-template-columns: repeat(2, 1fr) !important;
            }

            .col-span-2 { grid-column: span 1; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR / BOTTOM MOBILE TAB BAR -->
    <div class="sidebar">
        <div class="logo-section">
            <i class="fa-solid fa-wind"></i>
            <h2>Smart Drying</h2>
        </div>
        
        <ul class="nav-menu">
            <li><a href="index.php" class="nav-item <?php echo ($current_page === 'index.php') ? 'active' : ''; ?>"><i class="fa-solid fa-house"></i><span class="nav-text">Utama</span></a></li>
            <li><a href="esp.php" class="nav-item <?php echo ($current_page === 'esp.php') ? 'active' : ''; ?>"><i class="fa-solid fa-microchip"></i><span class="nav-text">Log ESP</span></a></li>
            <li><a href="bmkg.php" class="nav-item <?php echo ($current_page === 'bmkg.php') ? 'active' : ''; ?>"><i class="fa-solid fa-cloud-sun"></i><span class="nav-text">BMKG</span></a></li>
            <li><a href="metode.php" class="nav-item <?php echo ($current_page === 'metode.php') ? 'active' : ''; ?>"><i class="fa-solid fa-code-branch"></i><span class="nav-text">Metode</span></a></li>
            <li><a href="fusion.php" class="nav-item <?php echo ($current_page === 'fusion.php') ? 'active' : ''; ?>"><i class="fa-solid fa-link"></i><span class="nav-text">Fusion</span></a></li>
            <li><a href="rf.php" class="nav-item <?php echo ($current_page === 'rf.php') ? 'active' : ''; ?>"><i class="fa-solid fa-tree"></i><span class="nav-text">Detail RF</span></a></li>
            <li><a href="cm.php" class="nav-item <?php echo ($current_page === 'cm.php') ? 'active' : ''; ?>"><i class="fa-solid fa-chart-pie"></i><span class="nav-text">CM</span></a></li>
        </ul>
    </div>

    <!-- MAIN WORKSPACE -->
    <div class="workspace">
        
        <!-- TOP STATUS BAR -->
        <div class="topbar">
            <div class="page-title">
                <h1 id="workspace-title">Dasbor Pemantauan</h1>
                <p id="workspace-subtitle">Smart Drying Monitoring Hub</p>
            </div>
            
            <div class="status-indicators">
                <!-- Python Server Status -->
                <div class="status-pill">
                    <span>Model Server (Python):</span>
                    <span id="server-status-dot" class="status-dot status-checking"></span>
                    <span id="server-status-text">Memeriksa...</span>
                </div>
                
                <!-- ESP32 Device Status -->
                <div class="status-pill">
                    <span>Device (ESP32):</span>
                    <span id="device-status-dot" class="status-dot status-checking"></span>
                    <span id="device-status-text">Memeriksa...</span>
                </div>
            </div>
        </div>
        
        <script>
            // Calculate base path dynamically
            <?php
            $basePath = '';
            if (isset($_SERVER['DOCUMENT_ROOT']) && isset($_SERVER['SCRIPT_FILENAME'])) {
                $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
                $scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
                if (strpos($scriptFile, $docRoot) === 0) {
                    $relativeScript = substr($scriptFile, strlen($docRoot));
                    $basePath = dirname($relativeScript);
                    $basePath = str_replace('\\', '/', $basePath);
                    if ($basePath === '/' || $basePath === '\\') {
                        $basePath = '';
                    }
                }
            }
            ?>
            const PYTHON_API_URL = '<?php echo $basePath; ?>/api/rf';
            
            // Health checking for Python Model Server
            async function checkPythonHealth() {
                const statusDot = document.getElementById('server-status-dot');
                const statusText = document.getElementById('server-status-text');
                try {
                    const response = await fetch(`${PYTHON_API_URL}/health`);
                    if (response.ok) {
                        const health = await response.json();
                        if (health.model_loaded) {
                            statusDot.className = "status-dot status-online";
                            statusText.innerText = "Online";
                            return true;
                        } else {
                            statusDot.className = "status-dot status-checking";
                            statusText.innerText = "Model Missing";
                        }
                    } else {
                        statusDot.className = "status-dot status-offline";
                        statusText.innerText = "Error";
                    }
                } catch (e) {
                    statusDot.className = "status-dot status-offline";
                    statusText.innerText = "Offline";
                }
                return false;
            }

            // Real-time device connection heartbeat check
            async function checkDeviceHeartbeat() {
                const espDot = document.getElementById('device-status-dot');
                const espText = document.getElementById('device-status-text');
                try {
                    const res = await fetch('api/device-status');
                    if (res.ok) {
                        const status = await res.json();
                        if (status.success) {
                            if (status.online) {
                                espDot.className = "status-dot status-online";
                                espText.innerText = "Online";
                                return status;
                            } else {
                                espDot.className = "status-dot status-offline";
                                espText.innerText = "Offline";
                            }
                        }
                    }
                } catch (e) {
                    espDot.className = "status-dot status-offline";
                    espText.innerText = "Offline";
                }
                return null;
            }

            // Setup polling at window level
            window.addEventListener('DOMContentLoaded', () => {
                checkPythonHealth();
                checkDeviceHeartbeat();
                setInterval(checkPythonHealth, 10000);
                setInterval(checkDeviceHeartbeat, 3000);
            });
        </script>
