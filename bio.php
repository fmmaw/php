<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ======================= КОНФИГУРАЦИЯ =======================
define('SITE_NAME', 'Fmmaw');
define('ADMIN_PASS', 'admin123'); // СМЕНИ ПАРОЛЬ!
define('DATA_FILE', __DIR__ . '/data.json');

// ======================= ФУНКЦИИ =======================
function loadData() {
    if (!file_exists(DATA_FILE)) {
        $default = [
            'status' => 'coding',
            'phrases' => [
                'Что-то между протером и скрипт-кидди!',
                'Ломаю, но не строю',
                'sudo make me a sandwich',
                '404 Sleep Not Found',
                'Грею чайник, жду компиляцию',
                'В процессе создания багов',
                'Инициализирую кофеварку...',
                'Код работает? Не трогай!'
            ],
            'music' => [
                'track' => 'Unknown Track',
                'artist' => 'Unknown Artist',
                'album' => 'Unknown Album',
                'artwork' => 'https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?w=300&h=300&fit=crop',
                'playing' => false,
                'progress' => 45
            ],
            'profile' => [
                'name' => 'Script Kiddie',
                'bio' => 'Школьник, скрипт-кидди, манякодер.',
                'skills' => ['Python', 'Bash', 'HTML/CSS', 'PHP', 'JavaScript'],
                'projects' => [
                    ['name' => 'FoxUserbot', 'desc' => 'Telegram Userbot built with Kurigram'],
                    ['name' => 'MSWT', 'desc' => 'Manage Server With Telegram'],
                    ['name' => 'Roblox Offline', 'desc' => 'Антискам движение в Roblox']
                ]
            ],
            'settings' => [
                'theme' => 'dark',
                'auto_refresh' => true,
                'refresh_interval' => 30,
                'show_music' => true,
                'show_phrases' => true,
                'show_projects' => true,
                'show_skills' => true
            ],
            'last_updated' => time()
        ];
        file_put_contents(DATA_FILE, json_encode($default, JSON_PRETTY_PRINT));
        return $default;
    }
    $data = json_decode(file_get_contents(DATA_FILE), true);
    return $data ?: [];
}

function saveData($data) {
    $data['last_updated'] = time();
    return file_put_contents(DATA_FILE, json_encode($data, JSON_PRETTY_PRINT));
}

function getStatusConfig() {
    return [
        'online' => ['icon' => '🟢', 'label' => 'В сети', 'color' => '#4CAF50'],
        'coding' => ['icon' => '💻', 'label' => 'Кодинг', 'color' => '#2196F3'],
        'busy' => ['icon' => '⏳', 'label' => 'Занят', 'color' => '#FF9800'],
        'offline' => ['icon' => '⚫', 'label' => 'Не в сети', 'color' => '#9E9E9E']
    ];
}

function formatTime($timestamp) {
    $diff = time() - $timestamp;
    if ($diff < 60) return 'только что';
    if ($diff < 3600) return floor($diff / 60) . ' мин назад';
    if ($diff < 86400) return floor($diff / 3600) . ' ч назад';
    return date('d.m.Y H:i', $timestamp);
}

// ======================= ОБРАБОТКА =======================
$data = loadData();
$isAdmin = isset($_SESSION['admin']);
$showAdmin = isset($_GET['admin']);

// Вход в админку
if (isset($_POST['login'])) {
    if ($_POST['password'] === ADMIN_PASS) {
        $_SESSION['admin'] = true;
        header('Location: ?admin=1');
        exit;
    } else {
        $login_error = 'Неверный пароль!';
    }
}

// Выход
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ?');
    exit;
}

// API запрос для обновления данных
if (isset($_GET['action']) && $_GET['action'] === 'api') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'status' => $data['status'],
        'phrase' => $data['phrases'][array_rand($data['phrases'])],
        'music' => $data['music'],
        'profile' => $data['profile'],
        'settings' => $data['settings'],
        'last_updated' => $data['last_updated']
    ]);
    exit;
}

// Сохранение данных из админки
if ($isAdmin && isset($_POST['save_settings'])) {
    // Статус
    $data['status'] = $_POST['status'] ?? 'coding';
    
    // Фразы
    if (isset($_POST['phrases'])) {
        $phrases = explode("\n", $_POST['phrases']);
        $data['phrases'] = array_filter(array_map('trim', $phrases));
    }
    
    // Музыка
    $data['music']['track'] = $_POST['music_track'] ?? 'Unknown Track';
    $data['music']['artist'] = $_POST['music_artist'] ?? 'Unknown Artist';
    $data['music']['album'] = $_POST['music_album'] ?? 'Unknown Album';
    $data['music']['artwork'] = $_POST['music_artwork'] ?? '';
    $data['music']['playing'] = isset($_POST['music_playing']);
    
    // Профиль
    $data['profile']['name'] = $_POST['profile_name'] ?? 'Script Kiddie';
    $data['profile']['bio'] = $_POST['profile_bio'] ?? '';
    
    // Навыки
    if (isset($_POST['skills'])) {
        $skills = explode(',', $_POST['skills']);
        $data['profile']['skills'] = array_filter(array_map('trim', $skills));
    }
    
    // Проекты
    $data['profile']['projects'] = [];
    $project_names = $_POST['project_name'] ?? [];
    $project_descs = $_POST['project_desc'] ?? [];
    
    for ($i = 0; $i < count($project_names); $i++) {
        if (!empty(trim($project_names[$i]))) {
            $data['profile']['projects'][] = [
                'name' => trim($project_names[$i]),
                'desc' => trim($project_descs[$i] ?? '')
            ];
        }
    }
    
    // Настройки
    $data['settings']['theme'] = $_POST['theme'] ?? 'dark';
    $data['settings']['auto_refresh'] = isset($_POST['auto_refresh']);
    $data['settings']['refresh_interval'] = intval($_POST['refresh_interval'] ?? 30);
    $data['settings']['show_music'] = isset($_POST['show_music']);
    $data['settings']['show_phrases'] = isset($_POST['show_phrases']);
    $data['settings']['show_projects'] = isset($_POST['show_projects']);
    $data['settings']['show_skills'] = isset($_POST['show_skills']);
    
    saveData($data);
    header('Location: ?admin=1&saved=1');
    exit;
}

// Сброс данных
if ($isAdmin && isset($_GET['action']) && $_GET['action'] === 'reset') {
    unlink(DATA_FILE);
    session_destroy();
    header('Location: ?');
    exit;
}

// Загружаем обновленные данные
$data = loadData();
$statusConfig = getStatusConfig();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> | <?php echo $statusConfig[$data['status']]['label']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* ======================= ОСНОВНЫЕ СТИЛИ ======================= */
        :root {
            --bg-primary: #0a0a0a;
            --bg-secondary: #1a1a1a;
            --bg-card: #2a2a2a;
            --text-primary: #ffffff;
            --text-secondary: #aaaaaa;
            --accent: #ff3366;
            --accent-hover: #ff0044;
            --online: #4CAF50;
            --coding: #2196F3;
            --busy: #FF9800;
            --offline: #9E9E9E;
            --border: #333333;
            --success: #4CAF50;
            --error: #ff4444;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            line-height: 1.6;
        }
        
        .theme-dark {
            --bg-primary: #0a0a0a;
            --bg-secondary: #1a1a1a;
        }
        
        .theme-light {
            --bg-primary: #f5f5f5;
            --bg-secondary: #ffffff;
            --bg-card: #ffffff;
            --text-primary: #333333;
            --text-secondary: #666666;
            --border: #dddddd;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* ======================= ШАПКА ======================= */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--accent);
        }
        
        .logo h1 {
            font-size: 2.5rem;
            font-weight: 900;
            background: linear-gradient(45deg, var(--accent), #ff9966);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .blink {
            animation: blink 1s infinite;
        }
        
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0; }
        }
        
        .tagline {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .status-display {
            text-align: right;
        }
        
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: bold;
            background: <?php echo $statusConfig[$data['status']]['color']; ?>;
            color: white;
            margin-bottom: 10px;
        }
        
        .status-pulse {
            width: 10px;
            height: 10px;
            background: white;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(0.8); opacity: 1; }
            50% { transform: scale(1.2); opacity: 0.7; }
            100% { transform: scale(0.8); opacity: 1; }
        }
        
        .last-updated {
            color: var(--text-secondary);
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .admin-link {
            color: var(--accent);
            text-decoration: none;
            margin-left: 10px;
        }
        
        /* ======================= СЕТКА ======================= */
        .main-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        @media (max-width: 768px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .status-display {
                text-align: left;
            }
        }
        
        /* ======================= КАРТОЧКИ ======================= */
        .card {
            background: var(--bg-card);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .card-header h2 {
            font-size: 1.3rem;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .live-indicator {
            background: var(--error);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: bold;
        }
        
        /* ======================= МУЗЫКА ======================= */
        .music-player {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        .album-art {
            width: 120px;
            height: 120px;
            border-radius: 10px;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .album-art img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .track-info h3 {
            font-size: 1.4rem;
            margin-bottom: 5px;
        }
        
        .track-info p {
            color: var(--text-secondary);
            margin-bottom: 5px;
        }
        
        .progress-container {
            margin: 15px 0;
        }
        
        .progress-bar {
            height: 6px;
            background: var(--border);
            border-radius: 3px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: var(--accent);
            width: <?php echo $data['music']['progress']; ?>%;
            border-radius: 3px;
        }
        
        .player-controls {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .player-btn {
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            color: var(--text-primary);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .play-btn {
            background: var(--accent);
            border-color: var(--accent);
        }
        
        /* ======================= ФРАЗЫ ======================= */
        .phrase-content {
            padding: 20px;
            background: rgba(255,51,102,0.1);
            border-radius: 10px;
            margin: 15px 0;
            text-align: center;
        }
        
        .phrase-text {
            font-size: 1.3rem;
            font-style: italic;
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .phrase-footer {
            display: flex;
            justify-content: space-between;
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-top: 15px;
        }
        
        .refresh-btn {
            background: none;
            border: none;
            color: var(--accent);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 5px;
        }
        
        /* ======================= ПРОФИЛЬ ======================= */
        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--accent), #ff9966);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        
        .skills-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 15px 0;
        }
        
        .skill-tag {
            background: rgba(255,51,102,0.2);
            border: 1px solid var(--accent);
            padding: 8px 15px;
            border-radius: 20px;
            color: var(--accent);
        }
        
        .projects-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-top: 20px;
        }
        
        .project-item {
            background: var(--bg-secondary);
            padding: 15px;
            border-radius: 10px;
            border-left: 3px solid var(--accent);
        }
        
        /* ======================= ФУТЕР ======================= */
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .update-controls {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--border);
            transition: .4s;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background: var(--accent);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        .update-btn {
            background: var(--accent);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .update-btn:hover {
            background: var(--accent-hover);
        }
        
        /* ======================= АДМИН-ПАНЕЛЬ ======================= */
        .admin-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.95);
            z-index: 1000;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .admin-container {
            background: var(--bg-card);
            border-radius: 20px;
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            overflow-y: auto;
            border: 2px solid var(--accent);
        }
        
        .admin-header {
            background: var(--accent);
            color: white;
            padding: 25px 35px;
            border-radius: 20px 20px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .close-admin {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .admin-content {
            padding: 30px;
        }
        
        .admin-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .admin-tab {
            padding: 12px 25px;
            background: var(--bg-secondary);
            border: none;
            color: var(--text-secondary);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .admin-tab:hover {
            background: rgba(255,51,102,0.1);
            color: var(--accent);
        }
        
        .admin-tab.active {
            background: var(--accent);
            color: white;
        }
        
        .admin-section {
            display: none;
        }
        
        .admin-section.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--accent);
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border);
            color: var(--text-primary);
            border-radius: 8px;
            font-size: 14px;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .status-options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .status-option {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: var(--bg-secondary);
            border: 2px solid var(--border);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .status-option:hover {
            border-color: var(--accent);
        }
        
        .status-option.active {
            border-color: var(--accent);
            background: rgba(255,51,102,0.1);
        }
        
        .status-option input {
            display: none;
        }
        
        .project-row {
            display: grid;
            grid-template-columns: 1fr 2fr auto;
            gap: 15px;
            margin-bottom: 15px;
            align-items: center;
        }
        
        .remove-project {
            background: var(--error);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .add-project {
            background: var(--success);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }
        
        .admin-btn {
            padding: 15px 30px;
            border-radius: 10px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        
        .save-btn {
            background: var(--success);
            color: white;
        }
        
        .cancel-btn {
            background: var(--border);
            color: var(--text-primary);
        }
        
        /* ======================= ФОРМА ВХОДА ======================= */
        .login-container {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.98);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }
        
        .login-box {
            background: var(--bg-card);
            padding: 40px;
            border-radius: 20px;
            width: 90%;
            max-width: 400px;
            border: 2px solid var(--accent);
            text-align: center;
        }
        
        .login-box h2 {
            color: var(--accent);
            margin-bottom: 30px;
        }
        
        .login-box input {
            width: 100%;
            padding: 15px;
            margin-bottom: 20px;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border);
            color: var(--text-primary);
            border-radius: 10px;
        }
        
        .login-box button {
            width: 100%;
            padding: 15px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        /* ======================= УВЕДОМЛЕНИЯ ======================= */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--success);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            z-index: 1001;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</head>
<body class="theme-<?php echo $data['settings']['theme']; ?>">
    
    <?php if (!$isAdmin && $showAdmin): ?>
        <!-- ФОРМА ВХОДА -->
        <div class="login-container">
            <div class="login-box">
                <h2><i class="fas fa-lock"></i> Вход в админку</h2>
                
                <?php if (isset($login_error)): ?>
                    <div style="color: var(--error); margin-bottom: 20px;">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $login_error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="login" value="1">
                    <input type="password" name="password" placeholder="Пароль" required autofocus>
                    <button type="submit">
                        <i class="fas fa-sign-in-alt"></i> Войти
                    </button>
                </form>
                
                <p style="color: var(--text-secondary); margin-top: 20px; font-size: 0.9rem;">
                    <a href="?" style="color: var(--accent);">← Вернуться на сайт</a>
                </p>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- ОСНОВНОЙ САЙТ -->
    <div class="container">
        <!-- ШАПКА -->
        <header class="header">
            <div>
                <h1 class="logo">FMMAW<span class="blink">_</span></h1>
                <p class="tagline">статус в реальном времени</p>
            </div>
            
            <div class="status-display">
                <div class="status-badge">
                    <span class="status-icon"><?php echo $statusConfig[$data['status']]['icon']; ?></span>
                    <span class="status-text"><?php echo $statusConfig[$data['status']]['label']; ?></span>
                    <div class="status-pulse"></div>
                </div>
                <div class="last-updated">
                    <i class="fas fa-sync-alt"></i> Обновлено: <?php echo formatTime($data['last_updated']); ?>
                    <?php if ($isAdmin): ?>
                        <a href="?admin=1" class="admin-link"><i class="fas fa-cog"></i> Админка</a>
                    <?php else: ?>
                        <a href="?admin=1" class="admin-link"><i class="fas fa-key"></i> Вход</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- ОСНОВНОЙ КОНТЕНТ -->
        <main class="main-grid">
            <!-- Левая колонка -->
            <div class="left-column">
                <?php if ($data['settings']['show_music']): ?>
                <!-- МУЗЫКА -->
                <section class="card music-card">
                    <div class="card-header">
                        <h2><i class="fas fa-headphones"></i> Сейчас слушаю</h2>
                        <span class="live-indicator">LIVE</span>
                    </div>
                    
                    <div class="music-player">
                        <div class="album-art">
                            <img src="<?php echo htmlspecialchars($data['music']['artwork']); ?>" 
                                 alt="<?php echo htmlspecialchars($data['music']['album']); ?>"
                                 id="albumArt">
                        </div>
                        
                        <div class="track-info">
                            <h3 id="trackTitle"><?php echo htmlspecialchars($data['music']['track']); ?></h3>
                            <p class="artist" id="trackArtist"><?php echo htmlspecialchars($data['music']['artist']); ?></p>
                            <p class="album" id="trackAlbum"><?php echo htmlspecialchars($data['music']['album']); ?></p>
                            
                            <div class="progress-container">
                                <div class="progress-bar">
                                    <div class="progress-fill" id="progressFill"></div>
                                </div>
                            </div>
                            
                            <div class="player-controls">
                                <button class="player-btn" onclick="playerAction('prev')">
                                    <i class="fas fa-step-backward"></i>
                                </button>
                                <button class="player-btn play-btn" onclick="playerAction('play')" id="playBtn">
                                    <i class="fas fa-play"></i>
                                </button>
                                <button class="player-btn" onclick="playerAction('next')">
                                    <i class="fas fa-step-forward"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
                <?php endif; ?>
                
                <?php if ($data['settings']['show_phrases']): ?>
                <!-- ФРАЗЫ -->
                <section class="card phrase-card">
                    <div class="card-header">
                        <h2><i class="fas fa-comment-dots"></i> Сегодняшнее настроение</h2>
                        <button class="refresh-btn" onclick="refreshPhrase()" title="Новая фраза">
                            <i class="fas fa-redo-alt"></i>
                        </button>
                    </div>
                    
                    <div class="phrase-content">
                        <div class="phrase-text" id="phraseText">
                            <?php echo htmlspecialchars($data['phrases'][array_rand($data['phrases'])]); ?>
                        </div>
                    </div>
                    
                    <div class="phrase-footer">
                        <div class="phrase-timer">
                            <i class="fas fa-clock"></i> Следующая через: 
                            <span id="timerValue"><?php echo $data['settings']['refresh_interval']; ?></span>с
                        </div>
                        <div class="phrase-count">
                            <i class="fas fa-database"></i> Фраз: <?php echo count($data['phrases']); ?>
                        </div>
                    </div>
                </section>
                <?php endif; ?>
            </div>

            <!-- Правая колонка -->
            <div class="right-column">
                <!-- ПРОФИЛЬ -->
                <section class="card profile-card">
                    <div class="profile-header">
                        <div class="avatar">
                            <i class="fas fa-user-ninja"></i>
                        </div>
                        <div class="profile-info">
                            <h2><?php echo htmlspecialchars($data['profile']['name']); ?></h2>
                            <p class="profile-bio"><?php echo htmlspecialchars($data['profile']['bio']); ?></p>
                        </div>
                    </div>
                    
                    <?php if ($data['settings']['show_skills']): ?>
                    <div class="profile-section">
                        <h3><i class="fas fa-code"></i> Навыки</h3>
                        <div class="skills-list">
                            <?php foreach ($data['profile']['skills'] as $skill): ?>
                                <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($data['settings']['show_projects']): ?>
                    <div class="profile-section">
                        <h3><i class="fas fa-rocket"></i> Проекты</h3>
                        <div class="projects-list">
                            <?php foreach ($data['profile']['projects'] as $project): ?>
                                <div class="project-item">
                                    <h4><?php echo htmlspecialchars($project['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($project['desc']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>

        <!-- ФУТЕР -->
        <footer class="footer">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <p>FMMAW v2.0 | Всё в одном файле</p>
                    <p style="color: var(--accent); margin-top: 5px;">
                        <i class="fas fa-heart"></i> Сделано с кофе и скриптами
                    </p>
                </div>
                
                <div class="update-controls">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <label class="switch">
                            <input type="checkbox" id="autoRefresh" <?php echo $data['settings']['auto_refresh'] ? 'checked' : ''; ?>>
                            <span class="slider"></span>
                        </label>
                        <span>Автообновление</span>
                    </div>
                    
                    <button class="update-btn" onclick="forceUpdate()" id="updateBtn">
                        <i class="fas fa-sync-alt"></i> Обновить
                    </button>
                </div>
            </div>
        </footer>
    </div>
    
    <?php if ($showAdmin && $isAdmin): ?>
    <!-- АДМИН-ПАНЕЛЬ -->
    <div class="admin-overlay">
        <div class="admin-container">
            <div class="admin-header">
                <h2><i class="fas fa-cogs"></i> Админ-панель FMMAW</h2>
                <button class="close-admin" onclick="closeAdmin()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="admin-content">
                <?php if (isset($_GET['saved'])): ?>
                    <div style="background: rgba(76, 175, 80, 0.2); color: var(--success); padding: 15px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-check-circle"></i> Все изменения сохранены!
                    </div>
                <?php endif; ?>
                
                <div class="admin-tabs">
                    <button class="admin-tab active" onclick="switchTab('status')">Статус</button>
                    <button class="admin-tab" onclick="switchTab('phrases')">Фразы</button>
                    <button class="admin-tab" onclick="switchTab('music')">Музыка</button>
                    <button class="admin-tab" onclick="switchTab('profile')">Профиль</button>
                    <button class="admin-tab" onclick="switchTab('settings')">Настройки</button>
                </div>
                
                <form method="POST" id="adminForm">
                    <input type="hidden" name="save_settings" value="1">
                    
                    <!-- СТАТУС -->
                    <div id="status-tab" class="admin-section active">
                        <h3 style="margin-bottom: 20px; color: var(--accent);">
                            <i class="fas fa-satellite-dish"></i> Управление статусом
                        </h3>
                        
                        <div class="form-group">
                            <label>Текущий статус:</label>
                            <div class="status-options">
                                <?php foreach ($statusConfig as $key => $config): ?>
                                    <label class="status-option <?php echo $key === $data['status'] ? 'active' : ''; ?>">
                                        <input type="radio" name="status" value="<?php echo $key; ?>" 
                                               <?php echo $key === $data['status'] ? 'checked' : ''; ?>>
                                        <span style="font-size: 1.5rem;"><?php echo $config['icon']; ?></span>
                                        <span><?php echo $config['label']; ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- ФРАЗЫ -->
                    <div id="phrases-tab" class="admin-section">
                        <h3 style="margin-bottom: 20px; color: var(--accent);">
                            <i class="fas fa-comment-alt"></i> Управление фразами
                        </h3>
                        
                        <div class="form-group">
                            <label>Фразы (одна на строку):</label>
                            <textarea name="phrases" style="min-height: 200px;"><?php 
                                echo htmlspecialchars(implode("\n", $data['phrases'])); 
                            ?></textarea>
                        </div>
                    </div>
                    
                    <!-- МУЗЫКА -->
                    <div id="music-tab" class="admin-section">
                        <h3 style="margin-bottom: 20px; color: var(--accent);">
                            <i class="fas fa-music"></i> Управление музыкой
                        </h3>
                        
                        <div class="form-group">
                            <label>Трек:</label>
                            <input type="text" name="music_track" value="<?php echo htmlspecialchars($data['music']['track']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Исполнитель:</label>
                            <input type="text" name="music_artist" value="<?php echo htmlspecialchars($data['music']['artist']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Альбом:</label>
                            <input type="text" name="music_album" value="<?php echo htmlspecialchars($data['music']['album']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Ссылка на обложку:</label>
                            <input type="url" name="music_artwork" value="<?php echo htmlspecialchars($data['music']['artwork']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="music_playing" <?php echo $data['music']['playing'] ? 'checked' : ''; ?>>
                                Отображать как "Сейчас играет"
                            </label>
                        </div>
                    </div>
                    
                    <!-- ПРОФИЛЬ -->
                    <div id="profile-tab" class="admin-section">
                        <h3 style="margin-bottom: 20px; color: var(--accent);">
                            <i class="fas fa-user"></i> Редактирование профиля
                        </h3>
                        
                        <div class="form-group">
                            <label>Имя:</label>
                            <input type="text" name="profile_name" value="<?php echo htmlspecialchars($data['profile']['name']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Биография:</label>
                            <textarea name="profile_bio"><?php echo htmlspecialchars($data['profile']['bio']); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Навыки (через запятую):</label>
                            <input type="text" name="skills" value="<?php echo htmlspecialchars(implode(', ', $data['profile']['skills'])); ?>">
                        </div>
                        
                        <h4 style="margin: 25px 0 15px 0; color: var(--accent);">Проекты:</h4>
                        <div id="projects-container">
                            <?php foreach ($data['profile']['projects'] as $index => $project): ?>
                                <div class="project-row">
                                    <input type="text" name="project_name[]" 
                                           value="<?php echo htmlspecialchars($project['name']); ?>" 
                                           placeholder="Название проекта">
                                    <input type="text" name="project_desc[]" 
                                           value="<?php echo htmlspecialchars($project['desc']); ?>" 
                                           placeholder="Описание">
                                    <button type="button" class="remove-project" onclick="removeProject(this)">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="add-project" onclick="addProject()">
                            <i class="fas fa-plus"></i> Добавить проект
                        </button>
                    </div>
                    
                    <!-- НАСТРОЙКИ -->
                    <div id="settings-tab" class="admin-section">
                        <h3 style="margin-bottom: 20px; color: var(--accent);">
                            <i class="fas fa-sliders-h"></i> Настройки сайта
                        </h3>
                        
                        <div class="form-group">
                            <label>Тема оформления:</label>
                            <select name="theme">
                                <option value="dark" <?php echo $data['settings']['theme'] === 'dark' ? 'selected' : ''; ?>>Тёмная</option>
                                <option value="light" <?php echo $data['settings']['theme'] === 'light' ? 'selected' : ''; ?>>Светлая</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="auto_refresh" <?php echo $data['settings']['auto_refresh'] ? 'checked' : ''; ?>>
                                Автообновление
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>Интервал обновления (секунды):</label>
                            <input type="number" name="refresh_interval" 
                                   value="<?php echo $data['settings']['refresh_interval']; ?>" min="5" max="300">
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="show_music" <?php echo $data['settings']['show_music'] ? 'checked' : ''; ?>>
                                Показывать блок музыки
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="show_phrases" <?php echo $data['settings']['show_phrases'] ? 'checked' : ''; ?>>
                                Показывать блок фраз
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="show_skills" <?php echo $data['settings']['show_skills'] ? 'checked' : ''; ?>>
                                Показывать навыки
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label>
                                <input type="checkbox" name="show_projects" <?php echo $data['settings']['show_projects'] ? 'checked' : ''; ?>>
                                Показывать проекты
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="admin-btn save-btn">
                            <i class="fas fa-save"></i> Сохранить все изменения
                        </button>
                        <button type="button" class="admin-btn cancel-btn" onclick="closeAdmin()">
                            <i class="fas fa-times"></i> Закрыть
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- JavaScript -->
    <script>
        // ============ ГЛОБАЛЬНЫЕ ПЕРЕМЕННЫЕ ============
        let autoRefresh = <?php echo $data['settings']['auto_refresh'] ? 'true' : 'false'; ?>;
        let refreshTimer = null;
        let phraseCountdown = <?php echo $data['settings']['refresh_interval']; ?>;
        let phraseTimer = null;
        let musicProgress = <?php echo $data['music']['progress']; ?>;
        let musicInterval = null;
        let isPlaying = <?php echo $data['music']['playing'] ? 'true' : 'false'; ?>;
        
        // ============ ФУНКЦИИ ============
        
        // Переключение вкладок в админке
        function switchTab(tabName) {
            // Скрываем все вкладки
            document.querySelectorAll('.admin-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Убираем активность с кнопок
            document.querySelectorAll('.admin-tab').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Показываем выбранную вкладку
            const tabElement = document.getElementById(tabName + '-tab');
            if (tabElement) {
                tabElement.classList.add('active');
            }
            
            // Активируем кнопку
            document.querySelectorAll('.admin-tab').forEach(btn => {
                if (btn.onclick && btn.onclick.toString().includes("'" + tabName + "'")) {
                    btn.classList.add('active');
                }
            });
        }
        
        // Обновление фразы
        function refreshPhrase() {
            const phraseElement = document.getElementById('phraseText');
            if (!phraseElement) return;
            
            // Анимация
            phraseElement.style.opacity = '0.5';
            phraseElement.style.transform = 'translateY(10px)';
            
            // Сброс таймера
            phraseCountdown = <?php echo $data['settings']['refresh_interval']; ?>;
            document.getElementById('timerValue').textContent = phraseCountdown;
            
            // Получение новой фразы через API
            fetch('?action=api')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.phrase) {
                        phraseElement.textContent = data.phrase;
                    }
                    
                    // Возврат анимации
                    setTimeout(() => {
                        phraseElement.style.opacity = '1';
                        phraseElement.style.transform = 'translateY(0)';
                    }, 300);
                })
                .catch(error => {
                    console.error('Ошибка обновления фразы:', error);
                    phraseElement.style.opacity = '1';
                    phraseElement.style.transform = 'translateY(0)';
                });
        }
        
        // Обновление всех данных
        async function forceUpdate() {
            const btn = document.getElementById('updateBtn');
            if (btn.classList.contains('loading')) return;
            
            btn.classList.add('loading');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Обновление...';
            
            try {
                const response = await fetch('?action=api');
                const data = await response.json();
                
                if (data.success) {
                    // Обновляем статус
                    const statusConfig = {
                        'online': { icon: '🟢', label: 'В сети', color: '#4CAF50' },
                        'coding': { icon: '💻', label: 'Кодинг', color: '#2196F3' },
                        'busy': { icon: '⏳', label: 'Занят', color: '#FF9800' },
                        'offline': { icon: '⚫', label: 'Не в сети', color: '#9E9E9E' }
                    };
                    
                    if (data.status && statusConfig[data.status]) {
                        const status = statusConfig[data.status];
                        const statusBadge = document.querySelector('.status-badge');
                        
                        if (statusBadge) {
                            statusBadge.style.background = status.color;
                            statusBadge.innerHTML = `
                                <span class="status-icon">${status.icon}</span>
                                <span class="status-text">${status.label}</span>
                                <div class="status-pulse"></div>
                            `;
                        }
                    }
                    
                    // Обновляем музыку
                    if (data.music) {
                        document.getElementById('trackTitle').textContent = data.music.track;
                        document.getElementById('trackArtist').textContent = data.music.artist;
                        document.getElementById('trackAlbum').textContent = data.music.album;
                        
                        const albumArt = document.getElementById('albumArt');
                        if (albumArt) {
                            albumArt.src = data.music.artwork;
                            albumArt.alt = data.music.album;
                        }
                    }
                    
                    // Обновляем фразу
                    if (data.phrase) {
                        document.getElementById('phraseText').textContent = data.phrase;
                    }
                    
                    showNotification('Данные обновлены!', 'success');
                }
            } catch (error) {
                console.error('Ошибка обновления:', error);
            } finally {
                btn.classList.remove('loading');
                btn.innerHTML = '<i class="fas fa-sync-alt"></i> Обновить';
            }
        }
        
        // Действия плеера
        function playerAction(action) {
            const playBtn = document.getElementById('playBtn');
            
            switch(action) {
                case 'play':
                    isPlaying = !isPlaying;
                    
                    if (isPlaying) {
                        playBtn.innerHTML = '<i class="fas fa-pause"></i>';
                        startMusicProgress();
                    } else {
                        playBtn.innerHTML = '<i class="fas fa-play"></i>';
                        stopMusicProgress();
                    }
                    break;
                    
                case 'prev':
                case 'next':
                    musicProgress = 0;
                    document.getElementById('progressFill').style.width = '0%';
                    break;
            }
        }
        
        // Прогресс музыки
        function startMusicProgress() {
            if (musicInterval) clearInterval(musicInterval);
            
            musicInterval = setInterval(() => {
                if (musicProgress >= 100) {
                    musicProgress = 0;
                }
                musicProgress += 0.5;
                document.getElementById('progressFill').style.width = musicProgress + '%';
            }, 1000);
        }
        
        function stopMusicProgress() {
            if (musicInterval) {
                clearInterval(musicInterval);
                musicInterval = null;
            }
        }
        
        // Таймер фраз
        function startPhraseTimer() {
            if (phraseTimer) clearInterval(phraseTimer);
            
            phraseTimer = setInterval(() => {
                phraseCountdown--;
                document.getElementById('timerValue').textContent = phraseCountdown;
                
                if (phraseCountdown <= 0) {
                    refreshPhrase();
                    phraseCountdown = <?php echo $data['settings']['refresh_interval']; ?>;
                }
            }, 1000);
        }
        
        // Автообновление
        function startAutoRefresh() {
            if (refreshTimer) clearInterval(refreshTimer);
            
            refreshTimer = setInterval(() => {
                if (!document.hidden) {
                    forceUpdate();
                }
            }, <?php echo $data['settings']['refresh_interval'] * 1000; ?>);
        }
        
        function stopAutoRefresh() {
            if (refreshTimer) {
                clearInterval(refreshTimer);
                refreshTimer = null;
            }
        }
        
        // Уведомления
        function showNotification(message, type = 'success') {
            // Удаляем старые
            document.querySelectorAll('.notification').forEach(n => n.remove());
            
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.style.background = type === 'success' ? '#4CAF50' : '#ff4444';
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        // Закрытие админки
        function closeAdmin() {
            window.location.href = '?';
        }
        
        // Добавление проекта
        function addProject() {
            const container = document.getElementById('projects-container');
            const newRow = document.createElement('div');
            newRow.className = 'project-row';
            newRow.innerHTML = `
                <input type="text" name="project_name[]" placeholder="Название проекта">
                <input type="text" name="project_desc[]" placeholder="Описание">
                <button type="button" class="remove-project" onclick="removeProject(this)">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(newRow);
        }
        
        // Удаление проекта
        function removeProject(btn) {
            btn.closest('.project-row').remove();
        }
        
        // ============ ИНИЦИАЛИЗАЦИЯ ============
        document.addEventListener('DOMContentLoaded', function() {
            // Запуск таймеров
            startPhraseTimer();
            
            if (autoRefresh) {
                startAutoRefresh();
            }
            
            // Запуск музыки если играет
            if (isPlaying) {
                startMusicProgress();
            }
            
            // Настройка переключателей статуса
            document.querySelectorAll('.status-option').forEach(option => {
                option.addEventListener('click', function() {
                    // Убираем активность со всех
                    document.querySelectorAll('.status-option').forEach(opt => {
                        opt.classList.remove('active');
                    });
                    
                    // Добавляем активность текущему
                    this.classList.add('active');
                    
                    // Ставим checked на радио-кнопку
                    const radio = this.querySelector('input[type="radio"]');
                    if (radio) radio.checked = true;
                });
            });
            
            // Переключатель автообновления
            const autoRefreshCheckbox = document.getElementById('autoRefresh');
            if (autoRefreshCheckbox) {
                autoRefreshCheckbox.addEventListener('change', function() {
                    autoRefresh = this.checked;
                    
                    if (autoRefresh) {
                        startAutoRefresh();
                        showNotification('Автообновление включено');
                    } else {
                        stopAutoRefresh();
                        showNotification('Автообновление выключено');
                    }
                });
            }
            
            console.log('FMMAW System initialized');
        });
    </script>
</body>
</html>