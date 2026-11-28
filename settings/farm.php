<?php
/**
 * Farm Settings - Farm Details Management
 * Manages farm information: name, location, contact, capacity, bird types, etc.
 */

$db = getDB();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_farm_settings') {
        $settings = [
            'farm_name' => $_POST['farm_name'] ?? '',
            'farm_location' => $_POST['farm_location'] ?? '',
            'farm_county' => $_POST['farm_county'] ?? '',
            'farm_country' => $_POST['farm_country'] ?? 'Kenya',
            'farm_contact_person' => $_POST['farm_contact_person'] ?? '',
            'farm_phone' => $_POST['farm_phone'] ?? '',
            'farm_email' => $_POST['farm_email'] ?? '',
            'farm_capacity' => $_POST['farm_capacity'] ?? '',
            'farm_bird_types' => $_POST['farm_bird_types'] ?? '',
            'farm_registration' => $_POST['farm_registration'] ?? '',
        ];

        foreach ($settings as $key => $value) {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, description) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
            $descriptions = [
                'farm_name' => 'Farm display name',
                'farm_location' => 'Farm physical location',
                'farm_county' => 'County/State',
                'farm_country' => 'Country',
                'farm_contact_person' => 'Primary contact person',
                'farm_phone' => 'Contact phone number',
                'farm_email' => 'Contact email address',
                'farm_capacity' => 'Bird capacity',
                'farm_bird_types' => 'Types of birds kept',
                'farm_registration' => 'Business registration number',
            ];
            $stmt->execute([$key, $value, $descriptions[$key] ?? '']);
        }

        $message = "Farm settings saved successfully";
    }
}

// Fetch current farm settings
$farmSettings = [];
$rows = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'farm_%'")->fetchAll();
foreach ($rows as $row) {
    $farmSettings[$row['setting_key']] = $row['setting_value'];
}

$counties = [
    'Nairobi' => 'Nairobi',
    'Kiambu' => 'Kiambu',
    'Nakuru' => 'Nakuru',
    'Kajiado' => 'Kajiado',
    'Machakos' => 'Machakos',
    'Uasin Gishu' => 'Uasin Gishu',
    'Meru' => 'Meru',
    'Nyeri' => 'Nyeri',
    'Kisumu' => 'Kisumu',
    'Mombasa' => 'Mombasa',
    'Other' => 'Other',
];

$birdTypes = [
    'Layers' => 'Layers (Egg Production)',
    'Broilers' => 'Broilers (Meat Production)',
    'Kienyeji' => 'Kienyeji (Indigenous)',
    'Dual Purpose' => 'Dual Purpose (Eggs & Meat)',
    'Turkeys' => 'Turkeys',
    'Ducks' => 'Ducks',
    'Geese' => 'Geese',
    'Other' => 'Other',
];

?>

<div class="space-y-6">
    <!-- Farm Settings Header -->
    <div class="mb-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-farm-100 rounded-lg flex items-center justify-center text-farm-600">
                <i class="fas fa-building text-xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold text-farm-900">Farm Details</h1>
                <p class="text-farm-600">Manage your farm's profile and contact information</p>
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

    <!-- Farm Details Form -->
    <form method="POST" class="farm-card p-6">
        <input type="hidden" name="action" value="save_farm_settings">

        <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
            <i class="fas fa-hen text-farm-600"></i> Farm Information
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            <!-- Farm Name -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Farm Name <span class="text-red-500">*</span></label>
                <input type="text" name="farm_name"
                    value="<?= htmlspecialchars($farmSettings['farm_name'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="e.g., Kiambo Poultry Farm" required>
            </div>

            <!-- Location -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Location / Address</label>
                <input type="text" name="farm_location"
                    value="<?= htmlspecialchars($farmSettings['farm_location'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="e.g., Kiambu County">
            </div>

            <!-- County -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">County / State</label>
                <select name="farm_county" class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none">
                    <?php foreach ($counties as $county => $label): ?>
                        <option value="<?= $county ?>" <?= ($farmSettings['farm_county'] ?? '') === $county ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Country -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Country</label>
                <input type="text" name="farm_country"
                    value="<?= htmlspecialchars($farmSettings['farm_country'] ?? 'Kenya') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none">
            </div>

            <!-- Contact Person -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Contact Person</label>
                <input type="text" name="farm_contact_person"
                    value="<?= htmlspecialchars($farmSettings['farm_contact_person'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="Farm owner or manager name">
            </div>

            <!-- Phone -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Phone Number</label>
                <input type="tel" name="farm_phone"
                    value="<?= htmlspecialchars($farmSettings['farm_phone'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="+254 700 000 000">
            </div>

            <!-- Email -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Email Address</label>
                <input type="email" name="farm_email"
                    value="<?= htmlspecialchars($farmSettings['farm_email'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="info@farm.com">
            </div>

            <!-- Capacity -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Bird Capacity</label>
                <input type="number" name="farm_capacity"
                    value="<?= htmlspecialchars($farmSettings['farm_capacity'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="e.g., 5000">
            </div>

            <!-- Bird Types -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Bird Types</label>
                <select name="farm_bird_types" class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none">
                    <?php foreach ($birdTypes as $type => $label): ?>
                        <option value="<?= $type ?>" <?= ($farmSettings['farm_bird_types'] ?? '') === $type ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Registration Number -->
            <div>
                <label class="block text-sm font-medium text-farm-700 mb-2">Business Registration No.</label>
                <input type="text" name="farm_registration"
                    value="<?= htmlspecialchars($farmSettings['farm_registration'] ?? '') ?>"
                    class="w-full px-4 py-3 rounded-lg border border-farm-200 bg-white text-farm-900 focus:ring-2 focus:ring-farm-500 focus:border-farm-500 outline-none"
                    placeholder="e.g., PVT/12345/2024">
            </div>

        </div>

        <div class="mt-8 pt-6 border-t border-farm-100">
            <button type="submit" class="btn-farm px-6 py-3 rounded-lg font-semibold text-white hover:bg-farm-700 transition-colors">
                Save Farm Settings
            </button>
        </div>
    </form>

    <!-- Farm Summary -->
    <div class="farm-card p-6">
        <h2 class="text-lg font-semibold text-farm-900 mb-6 flex items-center gap-2">
            <i class="fas fa-info-circle text-farm-600"></i> Farm Profile
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Farm Name</p>
                <p class="text-sm text-farm-900 font-medium"><?= htmlspecialchars($farmSettings['farm_name'] ?? 'Not set') ?></p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Location</p>
                <p class="text-sm text-farm-900 font-medium">
                    <?= htmlspecialchars($farmSettings['farm_location'] ?? 'Not set') ?>
                    <?= $farmSettings['farm_county'] ? ', ' . htmlspecialchars($farmSettings['farm_county']) : '' ?>
                </p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Contact</p>
                <p class="text-sm text-farm-900 font-medium">
                    <?= htmlspecialchars($farmSettings['farm_contact_person'] ?? 'Not set') ?><br>
                    <?= htmlspecialchars($farmSettings['farm_phone'] ?? 'Not set') ?><br>
                    <?= htmlspecialchars($farmSettings['farm_email'] ?? 'Not set') ?>
                </p>
            </div>
            <div class="p-4 bg-farm-50 rounded-lg border border-farm-100">
                <p class="text-xs text-farm-500 uppercase font-semibold mb-1">Capacity & Type</p>
                <p class="text-sm text-farm-900 font-medium">
                    <?= htmlspecialchars($farmSettings['farm_capacity'] ?? 'Not set') ?> birds<br>
                    <?= htmlspecialchars($farmSettings['farm_bird_types'] ?? 'Not set') ?>
                </p>
            </div>
        </div>
    </div>
</div>
