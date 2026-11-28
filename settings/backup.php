<?php
/**
 * Backup Settings - Database Backup & Restore
 * Provides database backup, restore, and system maintenance functionality.
 */

$db = getDB();

$message = '';
$error = '';
$backups = [];

// Handle backup creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_backup') {
        try {
            $backupDir = __DIR__ . '/../backups';
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }

            $timestamp = date('Y-m-d_H-i-s');
            $backupFile = $backupDir . '/poultry_farm_backup_' . $timestamp . '.sql';

            // Get all tables
            $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

            $sql = "-- Poultry Farm Database Backup\n";
            $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
            $sql .= "-- Database: " . DB_NAME . "\n\n";
            $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                // Get table structure
                $createTable = $db->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
                $sql .= "-- Table structure for `$table`\n";
                $sql .= "DROP TABLE IF EXISTS `$table`;\n";
                $sql .= $createTable[1] . ";\n\n";

                // Get table data
                $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($rows)) {
                    $sql .= "-- Data for `$table`\n";
                    $columns = array_keys($rows[0]);
                    $sql .= "INSERT INTO `$table` (" . implode(', ', array_map(fn($c) => "`$c`", $columns)) . ") VALUES\n";
                    $values = [];
                    foreach ($rows as $row) {
                        $escaped = array_map(fn($v) => is_null($v) ? 'NULL' : ("'" . $db->quote($v) . "'"), $row);
                        $values[] = '(' . implode(', ', $escaped) . ')';
                    }
                    $sql .= implode(",\n", $values) . ";\n\n";
                }
            }

            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

            file_put_contents($backupFile, $sql);
            $message = "Backup created successfully: " . basename($backupFile);
        } catch (Exception $e) {
            $error = "Backup failed: " . $e->getMessage();
        }
    }

    // Handle restore
    if ($_POST['action'] === 'restore_backup' && isset($_POST['backup_file'])) {
        try {
            $backupFile = __DIR__ . '/../backups/' . basename($_POST['backup_file']);
            if (!file_exists($backupFile)) {
                throw new Exception("Backup file not found");
            }

            $sql = file_get_contents($backupFile);
            // Split by semicolons and execute each statement
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            foreach ($statements as $stmt) {
                if (!empty($stmt) && strpos($stmt, '--') !== 0) {
                    $db->exec($stmt);
                }
            }

            $message = "Database restored successfully from " . basename($backupFile);
        } catch (Exception $e) {
            $error = "Restore failed: " . $e->getMessage();
        }
    }

    // Handle delete backup
    if ($_POST['action'] === 'delete_backup' && isset($_POST['backup_file'])) {
        try {
            $backupFile = __DIR__ . '/../backups/' . basename($_POST['backup_file']);
            if (file_exists($backupFile)) {
                unlink($backupFile);
                $message = "Backup deleted successfully";
            }
        } catch (Exception $e) {
            $error = "Delete failed: " . $e->getMessage();
        }
    }
}

// List available backups
$backupDir = __DIR__ . '/../backups';
if (is_dir($backupDir)) {
    $files = glob($backupDir . '/*.sql');
    if ($files) {
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
        foreach ($files as $file) {
            $backups[] = [
                'name' => basename($file),
                'size' => round(filesize($file) / 1024, 2) . ' KB',
                'date' => date('Y-m-d H:i:s', filemtime($file)),
            ];
        }
    }
}

?>

<div class="space-y-6">
    <!-- Backup Settings Header -->
    <div class="mb-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-farm-100 rounded-lg flex items-center justify-center text-farm-600">
                <i class="fas fa-database text-xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-farm-900">Backup & Restore</h1>
                <p class="text-farm-600">Database backup, restore, and system maintenance</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Create Backup -->
        <div class="farm-card p-6">
            <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
                <i class="fas fa-save text-farm-600"></i> Create Backup
            </h2>
            <p class="text-farm-600 text-sm mb-4">Create a full backup of your poultry farm database including all flocks, birds, egg production, feed, sales, and finance records.</p>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="create_backup">
                <button type="submit" class="btn-farm w-full py-3 rounded-lg font-semibold text-white hover:bg-farm-700 transition-colors">
                    <i class="fas fa-save mr-2"></i> Create Full Backup
                </button>
            </form>

            <div class="mt-6 pt-6 border-t border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-2">Backup Location</p>
                <p class="text-sm text-farm-900 font-mono text-farm-700"><?= __DIR__ ?>/../backups/</p>
            </div>
        </div>

        <!-- Restore Backup -->
        <div class="farm-card p-6">
            <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
                <i class="fas fa-upload text-farm-600"></i> Restore from Backup
            </h2>
            <p class="text-farm-600 text-sm mb-4">Restore your database from a previously created backup file. <span class="text-red-600 font-bold">Warning:</span> This will overwrite current data.</p>

            <?php if (empty($backups)): ?>
            <div class="p-4 rounded-lg bg-farm-50 border border-farm-200 text-farm-800 text-sm">
                <i class="fas fa-info-circle mr-2"></i> No backup files available. Create a backup first.
            </div>
            <?php else: ?>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="action" value="restore_backup">
                <label class="block text-sm font-medium text-farm-700 mb-2">Select Backup File</label>
                <select name="backup_file" class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none">
                    <?php foreach ($backups as $backup): ?>
                        <option value="<?= htmlspecialchars($backup['name']) ?>">
                            <?= htmlspecialchars($backup['name']) ?> (<?= $backup['date'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 py-3 rounded-lg font-semibold text-white transition-colors">
                    <i class="fas fa-rotate-left mr-2"></i> Restore Backup
                </button>
            </form>
            <?php endif; ?>
        </div>

    </div>

    <!-- Backup History -->
    <div class="farm-card p-6">
        <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
            <i class="fas fa-history text-farm-600"></i> Backup History
        </h2>

        <?php if (empty($backups)): ?>
        <div class="text-center py-8 text-farm-500">
            <i class="fas fa-folder-open text-4xl mb-3 opacity-50"></i>
            <p>No backups found</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead style="background-color:#f0fdf4">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-farm-700 uppercase">File Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-farm-700 uppercase">Size</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-farm-700 uppercase">Created</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-farm-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-farm-100">
                    <?php foreach ($backups as $backup): ?>
                    <tr>
                        <td class="px-4 py-3 text-farm-900 font-medium">
                            <i class="fas fa-file-alt mr-2 text-farm-400"></i><?= htmlspecialchars($backup['name']) ?>
                        </td>
                        <td class="px-4 py-3 text-farm-600"><?= $backup['size'] ?></td>
                        <td class="px-4 py-3 text-farm-600"><?= $backup['date'] ?></td>
                        <td class="px-4 py-3">
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this backup?')">
                                <input type="hidden" name="action" value="delete_backup">
                                <input type="hidden" name="backup_file" value="<?= htmlspecialchars($backup['name']) ?>">
                                <button type="submit" class="text-red-500 hover:text-red-700 text-sm font-medium">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- System Health -->
    <div class="farm-card p-6">
        <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
            <i class="fas fa-heartbeat text-farm-600"></i> System Health
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100 text-center">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Database</p>
                <p class="text-2xl font-bold text-farm-600">Online</p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100 text-center">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">PHP Version</p>
                <p class="text-2xl font-bold text-farm-600"><?= phpversion() ?></p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100 text-center">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Backups</p>
                <p class="text-2xl font-bold text-farm-600"><?= count($backups) ?></p>
            </div>
        </div>
    </div>
</div>
