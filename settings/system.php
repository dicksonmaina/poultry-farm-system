<?php
/**
 * System Settings - System Configuration
 * Manages application-wide settings: app name, timezone, currency, date format, email, etc.
 */

$db = getDB();

// Handle form submission
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_system_settings') {
        $settings = [
            'app_name' => $_POST['app_name'] ?? 'Poultry Farm Management System',
            'app_timezone' => $_POST['app_timezone'] ?? 'Africa/Nairobi',
            'app_currency' => $_POST['app_currency'] ?? 'KES',
            'app_date_format' => $_POST['app_date_format'] ?? 'Y-m-d',
            'app_email_notifications' => isset($_POST['app_email_notifications']) ? '1' : '0',
            'app_email_address' => $_POST['app_email_address'] ?? '',
            'app_maintenance_mode' => isset($_POST['app_maintenance_mode']) ? '1' : '0',
        ];

        foreach ($settings as $key => $value) {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, description) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
            $descriptions = [
                'app_name' => 'Application display name',
                'app_timezone' => 'System timezone',
                'app_currency' => 'Default currency code',
                'app_date_format' => 'Date display format',
                'app_email_notifications' => 'Enable email notifications',
                'app_email_address' => 'Notification email address',
                'app_maintenance_mode' => 'Maintenance mode enabled',
            ];
            $stmt->execute([$key, $value, $descriptions[$key] ?? '']);
        }

        $message = "System settings saved successfully";
    }
}

// Fetch current settings
$settings = [];
$rows = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'app_%'")->fetchAll();
foreach ($rows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$timezones = [
    'Africa/Nairobi' => 'Africa/Nairobi (EAT)',
    'Africa/Lagos' => 'Africa/Lagos (WAT)',
    'Africa/Johannesburg' => 'Africa/Johannesburg (SAST)',
    'Europe/London' => 'Europe/London (GMT/BST)',
    'Europe/Paris' => 'Europe/Paris (CET/CEST)',
    'America/New_York' => 'America/New_York (ET)',
    'Asia/Kolkata' => 'Asia/Kolkata (IST)',
    'Asia/Dubai' => 'Asia/Dubai (GST)',
    'UTC' => 'UTC',
];

$currencies = [
    'KES' => 'Kenyan Shilling (KES)',
    'USD' => 'US Dollar (USD)',
    'GBP' => 'British Pound (GBP)',
    'EUR' => 'Euro (EUR)',
    'NGN' => 'Nigerian Naira (NGN)',
    'ZAR' => 'South African Rand (ZAR)',
];

$dateFormats = [
    'Y-m-d' => 'YYYY-MM-DD (2026-01-15)',
    'd/m/Y' => 'DD/MM/YYYY (15/01/2026)',
    'm/d/Y' => 'MM/DD/YYYY (01/15/2026)',
    'd-M-Y' => 'DD-Mon-YYYY (15-Jan-2026)',
];

?>

<div class="space-y-6">
    <!-- System Configuration Header -->
    <div class="mb-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-farm-100 rounded-lg flex items-center justify-center text-farm-600">
                <i class="fas fa-cog text-xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-farm-900">System Configuration</h1>
                <p class="text-farm-600">Configure application-wide settings and preferences</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="p-4 rounded-lg bg-farm-50 border border-farm-200 text-farm-800">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="p-4 rounded-lg bg-red-50 border border-red-200 text-red-800">
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- System Settings Form -->
    <form method="POST" class="farm-card p-6">
        <input type="hidden" name="action" value="save_system_settings">

        <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
            <i class="fas fa-server text-farm-600"></i> Application Settings
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

            <!-- App Name -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Application Name</label>
                <input type="text" name="app_name"
                    value="<?= htmlspecialchars($settings['app_name'] ?? 'Poultry Farm Management System') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="Poultry Farm Management System">
            </div>

            <!-- Timezone -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Timezone</label>
                <select name="app_timezone" class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none">
                    <?php foreach ($timezones as $tz => $label): ?>
                        <option value="<?= $tz ?>" <?= ($settings['app_timezone'] ?? 'Africa/Nairobi') === $tz ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Currency -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Default Currency</label>
                <select name="app_currency" class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none">
                    <?php foreach ($currencies as $code => $label): ?>
                        <option value="<?= $code ?>" <?= ($settings['app_currency'] ?? 'KES') === $code ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Date Format -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Date Format</label>
                <select name="app_date_format" class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none">
                    <?php foreach ($dateFormats as $format => $label): ?>
                        <option value="<?= $format ?>" <?= ($settings['app_date_format'] ?? 'Y-m-d') === $format ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Email Notifications -->
            <div class="flex items-end">
                <div class="flex items-center">
                    <input type="checkbox" name="app_email_notifications" id="app_email_notifications"
                        class="w-4 h-4 text-farm-600 border-farm-300 rounded focus:ring-farm-500"
                        <?= ($settings['app_email_notifications'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <label for="app_email_notifications" class="ml-2 text-sm font-medium text-farm-700">Enable Email Notifications</label>
                </div>
            </div>

            <!-- Email Address -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Notification Email</label>
                <input type="email" name="app_email_address"
                    value="<?= htmlspecialchars($settings['app_email_address'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="admin@farm.com">
            </div>

            <!-- Maintenance Mode -->
            <div class="flex items-end">
                <div class="flex items-center">
                    <input type="checkbox" name="app_maintenance_mode" id="app_maintenance_mode"
                        class="w-4 h-4 text-farm-600 border-farm-300 rounded focus:ring-farm-500"
                        <?= ($settings['app_maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <label for="app_maintenance_mode" class="ml-2 text-sm font-medium text-farm-700">Maintenance Mode</label>
                </div>
            </div>

        </div>

        <div class="mt-8 pt-6 border-t border-farm-100">
            <button type="submit" class="btn-farm px-6 py-3 rounded-lg font-semibold text-white hover:bg-farm-700 transition-colors">
                Save System Settings
            </button>
        </div>
    </form>

    <!-- Current Settings Summary -->
    <div class="farm-card p-6">
        <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
            <i class="fas fa-info-circle text-farm-600"></i> Current Configuration
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">App Name</p>
                <p class="text-sm text-farm-900 font-medium"><?= htmlspecialchars($settings['app_name'] ?? 'Poultry Farm Management System') ?></p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Timezone</p>
                <p class="text-sm text-farm-900 font-medium"><?= htmlspecialchars($settings['app_timezone'] ?? 'Africa/Nairobi') ?></p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Currency</p>
                <p class="text-sm text-farm-900 font-medium"><?= htmlspecialchars($settings['app_currency'] ?? 'KES') ?></p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Date Format</p>
                <p class="text-sm text-farm-900 font-medium"><?= htmlspecialchars($settings['app_date_format'] ?? 'Y-m-d') ?></p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Email Notifications</p>
                <p class="text-sm text-farm-900 font-medium"><?= ($settings['app_email_notifications'] ?? '0') === '1' ? 'Enabled' : 'Disabled' ?></p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Maintenance Mode</p>
                <p class="text-sm text-farm-900 font-medium"><?= ($settings['app_maintenance_mode'] ?? '0') === '1' ? 'Enabled' : 'Disabled' ?></p>
            </div>
        </div>
    </div>
</div>
