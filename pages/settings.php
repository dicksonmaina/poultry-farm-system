<?php
/**
 * Settings Page - Tabbed Settings Interface
 * Manages user profile, user management, system configuration, farm details, and backup/restore
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../includes/db.php';

// Determine active tab
$tab = $_GET['tab'] ?? 'profile';
$validTabs = ['profile', 'users', 'system', 'farm', 'backup'];

// Redirect to default tab if invalid
if (!in_array($tab, $validTabs)) {
    $tab = 'profile';
}

// Require auth for settings
require_auth();

$message = '';
$error = '';
$currentUser = getDB()->prepare("SELECT * FROM users WHERE id = ?")->execute([$_SESSION['user_id']])->fetch();

// Handle form submissions for profile and user management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $db = getDB();
    
    if ($_POST['action'] === 'update_profile') {
        $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$_POST['full_name'], $_POST['email'], $_POST['phone'], $_SESSION['user_id']]);
        $_SESSION['full_name'] = $_POST['full_name'];
        $message = "Profile updated successfully";
    } elseif ($_POST['action'] === 'add_user') {
        if ($_SESSION['role'] !== 'admin') {
            http_response_code(403);
            die('Admin access required');
        }
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (username, password, full_name, role, email, phone) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['username'], $hash, $_POST['full_name'], $_POST['role'], $_POST['email'], $_POST['phone']]);
        $message = "User added successfully";
    } elseif ($_POST['action'] === 'delete_user' && isset($_POST['user_id'])) {
        if ($_SESSION['role'] !== 'admin') {
            http_response_code(403);
            die('Admin access required');
        }
        if ((int)$_POST['user_id'] !== $_SESSION['user_id']) {
            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$_POST['user_id']]);
            $message = "User deleted successfully";
        } else {
            $error = "Cannot delete your own account";
        }
    } elseif ($_POST['action'] === 'toggle_user_status' && isset($_POST['user_id'])) {
        if ($_SESSION['role'] !== 'admin') {
            http_response_code(403);
            die('Admin access required');
        }
        $user = $db->prepare("SELECT status FROM users WHERE id = ?")->execute([$_POST['user_id']])->fetch();
        if ($user && (int)$_POST['user_id'] !== $_SESSION['user_id']) {
            $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
            $db->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $_POST['user_id']]);
            $message = "User status updated to " . $newStatus;
        }
    }
}

// Fetch users for user management tab
$users = [];
if ($tab === 'users' && $_SESSION['role'] === 'admin') {
    $users = getDB()->query("SELECT id, username, full_name, role, email, phone, status, last_login, created_at FROM users ORDER BY created_at DESC")->fetchAll();
}

// Include the appropriate settings tab
$tabFile = __DIR__ . '/../settings/' . $tab . '.php';
$tabExists = file_exists($tabFile);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Poultry Farm System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/heroicons@1.0.6/outline/index.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        farm: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            200: '#bbf7d0',
                            300: '#86efac',
                            400: '#4ade80',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            800: '#166534',
                            900: '#14532d',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Space Grotesk', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        :root {
            --farm-green: #16a34a;
            --farm-green-dark: #15803d;
            --farm-bg: #f0fdf4;
            --card-bg: #ffffff;
            --text-dark: #14532d;
            --text-muted: #6b7280;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--farm-bg);
            margin: 0;
            padding: 0;
        }
        .farm-gradient {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
        }
        .farm-card {
            background: var(--card-bg);
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border: 1px solid #dcfce7;
        }
        .btn-farm {
            background-color: var(--farm-green);
            color: white;
        }
        .btn-farm:hover {
            background-color: var(--farm-green-dark);
        }
        .text-farm { color: var(--farm-green); }
        .text-farm-dark { color: var(--text-dark); }
        .bg-farm { background-color: var(--farm-bg); }
    </style>
</head>
<body class="bg-farm text-text-dark min-h-screen">

    <!-- Navigation -->
    <nav class="bg-white border-b border-farm-100 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-farm-600 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.834 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <span class="font-display font-bold text-xl text-farm-dark tracking-tight">Poultry<span class="text-farm-600">Farm</span></span>
                </div>
                <div class="flex items-center gap-4">
                    <a href="?page=dashboard" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Dashboard</a>
                    <a href="?page=flocks" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Flocks</a>
                    <a href="?page=eggs" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Eggs</a>
                    <a href="?page=finance" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Finance</a>
                    <a href="?page=sales" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Sales</a>
                    <a href="?page=settings" class="px-4 py-2 text-sm font-medium text-farm-600 bg-farm-50 rounded-lg transition-colors">Settings</a>
                    <a href="?page=logout" class="px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg transition-colors">Sign Out</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Page Header -->
            <div class="mb-8">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-farm-100 rounded-lg flex items-center justify-center text-farm-600">
                        <i class="fas fa-cog text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-farm-900">Settings</h1>
                        <p class="text-farm-600">Manage your farm system configuration</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 mt-4">
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="px-3 py-1 rounded-full bg-farm-100 text-farm-700 text-xs font-medium flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-farm-500 animate-pulse"></span>
                        Logged in as <span class="font-semibold"><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></span>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="mb-6 p-4 rounded-lg bg-farm-50 border border-farm-200 text-farm-800 flex items-start gap-3">
                <i class="fas fa-check-circle text-farm-500 mt-0.5"></i>
                <span><?= htmlspecialchars($message) ?></span>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-800 flex items-start gap-3">
                <i class="fas fa-exclamation-circle text-red-500 mt-0.5"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>

            <!-- Settings Tabs -->
            <div class="farm-card">
                <div class="border-b border-farm-100">
                    <nav class="-mb-px flex" aria-label="Tabs">
                        <?php
                        $tabLabels = [
                            'profile' => ['My Profile', 'fas fa-user'],
                            'users' => ['User Management', 'fas fa-users'],
                            'system' => ['System Configuration', 'fas fa-server'],
                            'farm' => ['Farm Details', 'fas fa-hen'],
                            'backup' => ['Backup & Restore', 'fas fa-database'],
                        ];
                        foreach ($tabLabels as $tabKey => $tabInfo):
                            $isActive = $tab === $tabKey;
                            $canAccess = ($tabKey === 'users' && $_SESSION['role'] === 'admin') || $tabKey !== 'users';
                        ?>
                        <?php if ($canAccess): ?>
                        <a href="?page=settings&tab=<?= $tabKey ?>" class="<?=$isActive ? 'border-farm-600 text-farm-600' : 'border-transparent text-farm-500 hover:text-farm-700' ?> py-4 px-6 border-b-2 font-medium text-sm hover:bg-farm-50 transition-colors flex items-center gap-2">
                            <i class="<?= $tabInfo[1] ?>"></i> <?= $tabInfo[0] ?>
                        </a>
                        <?php else: ?>
                        <a href="#" class="text-farm-300 py-4 px-6 border-b-2 border-transparent font-medium text-sm cursor-not-allowed flex items-center gap-2 opacity-50">
                            <i class="<?= $tabInfo[1] ?>"></i> <?= $tabInfo[0] ?>
                        </a>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                </div>

                <div class="p-8">
                    <?php if ($tabExists): ?>
                    <?php include $tabFile; ?>
                    <?php else: ?>
                    <div class="text-center py-16">
                        <i class="fas fa-cog text-4xl text-farm-300 mb-4"></i>
                        <h3 class="text-xl font-semibold text-farm-900 mb-2">Settings Tab</h3>
                        <p class="text-farm-600">Configure your system settings here.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer class="border-t border-farm-100 bg-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 py-6 text-center">
            <p class="text-sm text-text-muted">
                &copy; 2026 Poultry Farm Management System. Built by Richard Dickson | NIBS Technical College
            </p>
        </div>
    </footer>

</body>
</html>
