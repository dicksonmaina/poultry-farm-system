<?php
/**
 * Common Layout Template - Poultry Farm Management System
 * Provides consistent header, navigation, and footer for all pages
 * Usage: 
 *   require_once 'includes/layout.php';
 *   echo $layoutHeader;
 *   // page content
 *   echo $layoutFooter;
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security.php';

session_start();

$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$pageTitle = ucfirst(str_replace('_', ' ', $currentPage)) . ' - Poultry Farm System';

$layoutHeader = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($pageTitle) . '</title>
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
                            50: "#f0fdf4",
                            100: "#dcfce7",
                            200: "#bbf7d0",
                            300: "#86efac",
                            400: "#4ade80",
                            500: "#22c55e",
                            600: "#16a34a",
                            700: "#15803d",
                            800: "#166534",
                            900: "#14532d",
                        }
                    },
                    fontFamily: {
                        sans: ["Inter", "sans-serif"],
                        display: ["Space Grotesk", "sans-serif"],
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
            font-family: "Inter", sans-serif;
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
        .csrf-field {
            display: none;
        }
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
                    <a href="index.php?page=dashboard" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Dashboard</a>
                    <a href="index.php?page=flocks" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Flocks</a>
                    <a href="index.php?page=eggs" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Eggs</a>
                    <a href="index.php?page=feed" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Feed</a>
                    <a href="index.php?page=vaccines" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Vaccines</a>
                    <a href="index.php?page=finance" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Finance</a>
                    <a href="index.php?page=sales" class="px-4 py-2 text-sm font-medium text-farm-dark hover:text-farm-600 transition-colors">Sales</a>
                    <a href="index.php?page=settings" class="px-4 py-2 text-sm font-medium text-farm-600 bg-farm-50 rounded-lg transition-colors">Settings</a>
                    <a href="index.php?page=logout" class="px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg transition-colors">Sign Out</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
';

$layoutFooter = '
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
</html>';

$csrfField = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';

function csrf_field() {
    global $csrfField;
    return $csrfField;
}

function require_auth_layout() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php?page=login');
        exit;
    }
}
