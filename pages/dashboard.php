<?php
/**
 * Dashboard Page - Poultry Farm System
 */

$stats = [];

// Total Birds
$stmt = getDB()->query("SELECT COALESCE(SUM(current_count), 0) as total FROM flocks WHERE status = 'active'");
$stats['total_birds'] = $stmt->fetch()['total'] ?? 0;

// Active Flocks Count
$stmt = getDB()->query("SELECT COUNT(*) as cnt FROM flocks WHERE status = 'active'");
$stats['active_flocks'] = $stmt->fetch()['cnt'] ?? 0;

// Today's Egg Production
$stmt = getDB()->query("SELECT COALESCE(SUM(total_eggs), 0) as total FROM egg_production WHERE production_date = CURDATE()");
$stats['today_eggs'] = $stmt->fetch()['total'] ?? 0;

// Mortality Today
$stmt = getDB()->query("SELECT COALESCE(SUM(quantity), 0) as total FROM mortality WHERE death_date = CURDATE()");
$stats['mortality_today'] = $stmt->fetch()['total'] ?? 0;

// Month Revenue (from income table)
$stmt = getDB()->query("SELECT COALESCE(SUM(amount), 0) as total FROM income WHERE MONTH(income_date) = MONTH(CURDATE()) AND YEAR(income_date) = YEAR(CURDATE())");
$stats['month_revenue'] = $stmt->fetch()['total'] ?? 0;

// Month Expenses
$stmt = getDB()->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE())");
$stats['month_expenses'] = $stmt->fetch()['total'] ?? 0;

// Feed Stock
$stmt = getDB()->query("SELECT COALESCE(SUM(quantity_kg), 0) as total FROM feed_inventory");
$stats['feed_stock'] = $stmt->fetch()['total'] ?? 0;

// Active Flocks
$stmt = getDB()->query("SELECT * FROM flocks WHERE status = 'active' ORDER BY date_acquired DESC");
$flocks = $stmt->fetchAll();

// Vaccination Alerts (due within 7 days)
$stmt = getDB()->query("SELECT v.*, f.name as flock_name FROM vaccinations v JOIN flocks f ON v.flock_id = f.id WHERE v.next_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND v.next_due_date >= CURDATE()");
$vaccine_alerts = $stmt->fetchAll();

// Low Feed Alerts (< 50kg)
$low_feed_alerts = $stats['feed_stock'] < 50 ? true : false;

// Format KES
function kes($amount) {
    return 'KES ' . number_format($amount, 0);
}
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-farm-900">Dashboard</h1>
    <p class="text-farm-600">Overview of your poultry farm</p>
</div>

<!-- Stat Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="farm-card p-4">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-full flex items-center justify-center" style="background-color: rgba(22,163,74,0.1)">
                <i class="fas fa-crow text-xl" style="color: #16a34a"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-farm-600 font-medium">Total Birds</p>
                <p class="text-2xl font-bold text-farm-900"><?= number_format($stats['total_birds']) ?></p>
            </div>
        </div>
    </div>

    <div class="farm-card p-4">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-full flex items-center justify-center" style="background-color: rgba(251,191,36,0.1)">
                <i class="fas fa-egg text-xl" style="color: #fbbf24"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-farm-600 font-medium">Eggs Today</p>
                <p class="text-2xl font-bold text-farm-900"><?= number_format($stats['today_eggs']) ?></p>
            </div>
        </div>
    </div>

    <div class="farm-card p-4">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-full flex items-center justify-center" style="background-color: rgba(239,68,68,0.1)">
                <i class="fas fa-skull text-xl" style="color: #ef4444"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-farm-600 font-medium">Mortality Today</p>
                <p class="text-2xl font-bold <?= $stats['mortality_today'] > 0 ? 'text-red-500' : 'text-farm-900' ?>">
                    <?= $stats['mortality_today'] ?>
                </p>
            </div>
        </div>
    </div>

    <div class="farm-card p-4">
        <div class="flex items-center">
            <div class="w-12 h-12 rounded-full flex items-center justify-center" style="background-color: rgba(96,165,250,0.1)">
                <i class="fas fa-money-bill-wave text-xl" style="color: #60a5fa"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-farm-600 font-medium">Revenue (Month)</p>
                <p class="text-2xl font-bold text-farm-900"><?= kes($stats['month_revenue']) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Alerts Section -->
<?php if (!empty($vaccine_alerts) || $low_feed_alerts): ?>
<div class="mb-6">
    <h2 class="text-lg font-bold text-farm-900 mb-3">Alerts</h2>
    <div class="space-y-2">
        <?php foreach ($vaccine_alerts as $alert): ?>
        <div class="p-3 rounded-lg bg-yellow-50 border border-yellow-200 flex items-center">
            <i class="fas fa-syringe text-yellow-600 mr-3"></i>
            <span class="text-farm-900 text-sm">Vaccination due for <?= htmlspecialchars($alert['flock_name']) ?>: <?= htmlspecialchars($alert['vaccine_name']) ?> (Due: <?= date('M d', strtotime($alert['next_due_date'])) ?>)</span>
        </div>
        <?php endforeach; ?>
        <?php if ($low_feed_alerts): ?>
        <div class="p-3 rounded-lg bg-red-50 border border-red-200 flex items-center">
            <i class="fas fa-exclamation-triangle text-red-600 mr-3"></i>
            <span class="text-farm-900 text-sm">Low feed stock: <?= number_format($stats['feed_stock']) ?> kg - Order soon!</span>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Active Flocks Table -->
<div class="farm-card overflow-hidden">
    <div class="p-4 border-b border-farm-100">
        <h2 class="text-lg font-bold text-farm-900">Active Flocks</h2>
    </div>
    <table class="min-w-full divide-y divide-farm-100">
        <thead>
            <tr>
                <th class="px-4 py-3 text-left text-xs font-medium text-farm-600 uppercase">Name</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-farm-600 uppercase">Breed</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-farm-600 uppercase">Date</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-farm-600 uppercase">Initial</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-farm-600 uppercase">Current</th>
                <th class="px-4 py-3 text-left text-xs font-medium text-farm-600 uppercase">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($flocks as $flock): ?>
            <tr>
                <td class="px-4 py-3 text-farm-900 font-medium"><?= htmlspecialchars($flock['name']) ?></td>
                <td class="px-4 py-3 text-farm-600"><?= htmlspecialchars($flock['breed'] ?? '-') ?></td>
                <td class="px-4 py-3 text-farm-600"><?= date('M d, Y', strtotime($flock['date_acquired'])) ?></td>
                <td class="px-4 py-3 text-farm-600"><?= number_format($flock['initial_count']) ?></td>
                <td class="px-4 py-3 font-bold text-farm-900"><?= number_format($flock['current_count']) ?></td>
                <td class="px-4 py-3">
                    <span class="px-2 py-1 text-xs rounded-full" style="background-color: rgba(22,163,74,0.1); color: #16a34a">
                        <?= ucfirst($flock['status']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($flocks)): ?>
            <tr>
                <td colspan="6" class="px-4 py-4 text-center text-farm-500">No active flocks. Add your first flock!</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Quick Stats Footer -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
    <div class="farm-card p-4">
        <h3 class="text-sm font-bold text-farm-600 mb-3">Monthly Summary</h3>
        <div class="space-y-2">
            <div class="flex justify-between">
                <span class="text-farm-600">Expenses</span>
                <span class="text-red-600"><?= kes($stats['month_expenses']) ?></span>
            </div>
            <div class="flex justify-between">
                <span class="text-farm-600">Income</span>
                <span class="text-green-600"><?= kes($stats['month_revenue']) ?></span>
            </div>
            <div class="flex justify-between border-t border-farm-100 pt-2">
                <span class="text-farm-900 font-bold">Net Profit</span>
                <span class="font-bold text-farm-600"><?= kes($stats['month_revenue'] - $stats['month_expenses']) ?></span>
            </div>
        </div>
    </div>

    <div class="farm-card p-4">
        <h3 class="text-sm font-bold text-farm-600 mb-3">Feed Stock</h3>
        <div class="flex items-center justify-between">
            <span class="text-farm-900 text-2xl font-bold"><?= number_format($stats['feed_stock']) ?> <span class="text-sm text-farm-600">kg</span></span>
            <?php if ($stats['feed_stock'] < 50): ?>
            <span class="text-red-600 text-sm"><i class="fas fa-exclamation-circle"></i> Low Stock</span>
            <?php else: ?>
            <span class="text-green-600 text-sm"><i class="fas fa-check-circle"></i> Adequate</span>
            <?php endif; ?>
        </div>
    </div>
</div>
