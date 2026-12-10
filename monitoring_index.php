<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/i18n.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/ticket_lib.php';
$currentUser = auth_require();   // login required (IT staff / Super IT)

$assets = loadAssets();
$editAsset = null;
$equipmentChecklist = [];
$statusOptions = ['Active', 'Inactive', 'Damaged', 'In Repair', 'Retired'];
if (isset($_GET['edit']) && (int)$_GET['edit'] > 0) {
    $editAsset = loadAsset((int)$_GET['edit']);
    $equipmentChecklist = parseEquipmentChecklist($editAsset['notes'] ?? '');
}

$assetFieldLabels = [
    'asset_id' => 'Asset ID',
    'category' => 'Category',
    'type' => 'Type',
    'brand' => 'Brand',
    'model' => 'Model',
    'serial' => 'Serial Number',
    'asset_tag' => 'Asset Tag',
    'purchase_date' => 'Purchase Date',
    'purchase_cost' => 'Purchase Cost',
    'warranty_expiration' => 'Warranty Expiration',
    'supplier' => 'Supplier',
    'status' => 'Status',
    'assigned_employee' => 'Assigned Employee',
    'department' => 'Department',
    'location' => 'Location',
    'ip_address' => 'IP Address',
    'mac_address' => 'MAC Address',
    'os' => 'Operating System',
    'specifications' => 'Specifications',
    'notes' => 'Notes',
    'maintenance_due' => 'Maintenance Due',
    'last_seen' => 'Last Seen'
];
$assetOptions = loadAssets();
$selectedDeviceType = 'desktop';
if (!empty($editAsset['type'])) {
    $normalizedType = strtolower(trim((string)$editAsset['type']));
    if (in_array($normalizedType, ['desktop', 'laptop', 'phone'], true)) {
        $selectedDeviceType = $normalizedType;
    }
}

function columnLetterToIndex(string $letter): int {
    $letter = strtoupper($letter);
    $length = strlen($letter);
    $index = 0;
    for ($i = 0; $i < $length; $i++) {
        $index = $index * 26 + (ord($letter[$i]) - ord('A') + 1);
    }
    return $index - 1;
}

function deleteDirectoryRecursive(string $path): void {
    if (!is_dir($path)) {
        return;
    }
    $items = scandir($path);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $full = $path . DIRECTORY_SEPARATOR . $item;
        if (is_dir($full)) {
            deleteDirectoryRecursive($full);
        } else {
            @unlink($full);
        }
    }
    @rmdir($path);
}


// Prefill embedded accountability form when transferring from an existing form
$prefill = [
    'form_type' => '',
    'employee_name' => '',
    'employee_position' => '',
    'department_project' => '',
    'company' => '',
    'items' => [],
    'additional_info' => '',
    'note' => ''
];
$transmittalEditId = 0;
$transmittalPrefill = [
    'company' => '',
    'transmittal_no' => '',
    'date_sent' => date('Y-m-d'),
    'from_office' => '',
    'to_office' => '',
    'subject' => '',
    'purpose' => '',
    'items' => [],
    'remarks' => '',
    'prepared_by' => '',
    'checked_by' => '',
    'approved_by' => '',
];
if (isset($_GET['from']) && (int)$_GET['from'] > 0) {
    $fromId = (int)$_GET['from'];
    try {
        $pdo = pdo();
        $stmt = $pdo->prepare('SELECT * FROM accountability_forms WHERE id = :id');
        $stmt->execute([':id' => $fromId]);
        $src = $stmt->fetch();
        if ($src) {
            $prefill['form_type'] = $src['form_type'] ?? 'Transfer';
            $prefill['employee_name'] = $src['employee_name'] ?? '';
            $prefill['department_project'] = $src['department_project'] ?? '';
            $prefill['company'] = $src['company'] ?? '';
            $decoded = json_decode($src['items'] ?? '[]', true);
            if (is_array($decoded)) $prefill['items'] = $decoded;
            $prefill['additional_info'] = $src['additional_info'] ?? '';
            $prefill['note'] = $src['note'] ?? '';
        }
    } catch (Exception $e) {
        // ignore
    }
}

if (isset($_GET['transmittal_edit']) && (int)$_GET['transmittal_edit'] > 0) {
    $transmittalEditId = (int)$_GET['transmittal_edit'];
    $existingTransmittal = loadTransmittalSlip($transmittalEditId);
    if ($existingTransmittal) {
        $transmittalPrefill = [
            'company' => $existingTransmittal['company'] ?? '',
            'transmittal_no' => $existingTransmittal['transmittal_no'] ?? '',
            'date_sent' => $existingTransmittal['date_sent'] ?? date('Y-m-d'),
            'from_office' => $existingTransmittal['from_office'] ?? '',
            'to_office' => $existingTransmittal['to_office'] ?? '',
            'subject' => $existingTransmittal['subject'] ?? '',
            'purpose' => $existingTransmittal['purpose'] ?? '',
            'items' => json_decode($existingTransmittal['items'] ?? '[]', true) ?: [],
            'remarks' => $existingTransmittal['remarks'] ?? '',
            'prepared_by' => $existingTransmittal['prepared_by'] ?? '',
            'checked_by' => $existingTransmittal['checked_by'] ?? '',
            'approved_by' => $existingTransmittal['approved_by'] ?? '',
        ];
    }
}



function parseEquipmentChecklist($notes) {
    $checklist = [];
    if (strpos($notes, 'EQUIPMENT CHECKLIST:') !== false) {
        $lines = explode("\n", $notes);
        foreach ($lines as $line) {
            $trimmedLine = trim($line);
            if ($trimmedLine === '' || stripos($trimmedLine, 'EQUIPMENT CHECKLIST') === 0) {
                continue;
            }
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $trimmedKey = trim($key);
                if ($trimmedKey === '' || strcasecmp($trimmedKey, 'EQUIPMENT CHECKLIST') === 0) {
                    continue;
                }
                $checklist[$trimmedKey] = trim($value);
            }
        }
    }
    return $checklist;
}

function resolveMaintenanceOwner(array $asset, array $accountForms): string {
    $assetTag = trim((string)($asset['asset_tag'] ?? ''));
    $serial = trim((string)($asset['serial'] ?? ''));
    $assetId = trim((string)($asset['asset_id'] ?? ''));

    foreach (array_reverse($accountForms) as $form) {
        $items = json_decode($form['items'] ?? '[]', true);
        if (!is_array($items)) {
            continue;
        }

        foreach ($items as $item) {
            $itemAssetTag = trim((string)($item['asset_tag'] ?? ''));
            $itemSerial = trim((string)($item['serial'] ?? ''));
            $itemDescription = trim((string)($item['description'] ?? ''));
            $owner = trim((string)($form['employee_name'] ?? ''));

            if ($owner === '') {
                continue;
            }

            if (($assetTag !== '' && $itemAssetTag !== '' && $assetTag === $itemAssetTag)
                || ($serial !== '' && $itemSerial !== '' && $serial === $itemSerial)
                || ($assetId !== '' && $itemDescription !== '' && stripos($itemDescription, $assetId) !== false)) {
                return $owner;
            }
        }
    }

    return trim((string)($asset['assigned_employee'] ?? ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_asset_status']) && !empty($_POST['asset_status_id'])) {
    $assetId = (int)$_POST['asset_status_id'];
    $existingAsset = loadAsset($assetId);
    if ($existingAsset) {
        $existingAsset['status'] = sanitize($_POST['status'] ?? $existingAsset['status']);
        $existingAsset['last_seen'] = date('Y-m-d H:i:s');
        updateAsset($assetId, $existingAsset);
        syncAssetToAccountabilityForms($existingAsset, $assetId);
    }
    header('Location: monitoring_index.php#assets');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_asset'])) {
    // Build equipment checklist
    $deviceType = strtolower(trim((string)($_POST['device_type'] ?? 'desktop')));
    if (!in_array($deviceType, ['desktop', 'laptop', 'phone'], true)) {
        $deviceType = 'desktop';
    }

    $equipmentItems = [
        'device_type' => $deviceType,
        'monitor' => sanitize($_POST['monitor'] ?? ''),
        'keyboard' => sanitize($_POST['keyboard'] ?? ''),
        'mouse' => sanitize($_POST['mouse'] ?? ''),
        'company_phone' => sanitize($_POST['company_phone'] ?? '✗'),
        'headset' => sanitize($_POST['headset'] ?? '✗'),
        'camera' => sanitize($_POST['camera'] ?? '✗'),
        'ups_avr' => sanitize($_POST['ups_avr'] ?? '✗'),
        'cpu_rack' => sanitize($_POST['cpu_rack'] ?? '✗'),
        'wifi_dongle' => sanitize($_POST['wifi_dongle'] ?? '✗')
    ];
    
    // Build notes with equipment checklist
    $equipmentNotes = "EQUIPMENT CHECKLIST:\n";
    $equipmentNotes .= "Device Type: " . ucfirst($deviceType) . "\n";
    if ($deviceType === 'desktop') {
        $equipmentNotes .= "Monitor: " . $equipmentItems['monitor'] . "\n";
        $equipmentNotes .= "Keyboard: " . $equipmentItems['keyboard'] . "\n";
        $equipmentNotes .= "Mouse: " . $equipmentItems['mouse'] . "\n";
    }
    $equipmentNotes .= "Company Phone: " . $equipmentItems['company_phone'] . "\n";
    $equipmentNotes .= "Headset: " . $equipmentItems['headset'] . "\n";
    $equipmentNotes .= "Camera: " . $equipmentItems['camera'] . "\n";
    $equipmentNotes .= "UPS/AVR: " . $equipmentItems['ups_avr'] . "\n";
    $equipmentNotes .= "CPU Rack: " . $equipmentItems['cpu_rack'] . "\n";
    $equipmentNotes .= "WiFi Dongle: " . $equipmentItems['wifi_dongle'];

    $existingAsset = null;
    if (!empty($_POST['edit_asset_id'])) {
        $existingAsset = loadAsset((int)$_POST['edit_asset_id']);
    }

    $newAsset = [
        'asset_id' => sanitize($_POST['asset_id'] ?? ($existingAsset['asset_id'] ?? 'IT-' . time())),
        'category' => $existingAsset['category'] ?? 'IT Equipment',
        'type' => $existingAsset['type'] ?? ucfirst($deviceType),
        'brand' => sanitize($_POST['brand'] ?? ($existingAsset['brand'] ?? 'Unknown')),
        'model' => sanitize($_POST['model'] ?? ($existingAsset['model'] ?? 'Equipment')),
        'serial' => sanitize($_POST['serial'] ?? ($existingAsset['serial'] ?? 'N/A')),
        'asset_tag' => $existingAsset['asset_tag'] ?? 'TAG-' . strtoupper(substr(md5($_POST['employee_name'] ?? time()), 0, 8)),
        'purchase_date' => $existingAsset['purchase_date'] ?? date('Y-m-d'),
        'purchase_cost' => $existingAsset['purchase_cost'] ?? 0,
        'warranty_expiration' => $existingAsset['warranty_expiration'] ?? date('Y-m-d', strtotime('+2 years')),
        'supplier' => sanitize($_POST['company'] ?? ($existingAsset['supplier'] ?? 'TBD')),
        'status' => $existingAsset['status'] ?? 'Active',
        'assigned_employee' => sanitize($_POST['employee_name'] ?? ($existingAsset['assigned_employee'] ?? 'Unassigned')),
        'department' => sanitize($_POST['department'] ?? ($existingAsset['department'] ?? 'IT')),
        'location' => $existingAsset['location'] ?? 'HQ',
        'ip_address' => $existingAsset['ip_address'] ?? 'N/A',
        'mac_address' => $existingAsset['mac_address'] ?? 'N/A',
        'os' => $existingAsset['os'] ?? 'N/A',
        'specifications' => sanitize($_POST['specs'] ?? ($existingAsset['specifications'] ?? 'Standard')),
        'notes' => $equipmentNotes,
        'maintenance_due' => $existingAsset['maintenance_due'] ?? date('Y-m-d', strtotime('+90 days')),
        'last_seen' => date('Y-m-d H:i:s')
    ];
    if (!empty($_POST['edit_asset_id'])) {
        $assetIdToEdit = (int)$_POST['edit_asset_id'];
        updateAsset($assetIdToEdit, $newAsset);
        syncAssetToAccountabilityForms($newAsset, $assetIdToEdit);
    } else {
        $newAssetId = saveAsset($newAsset);
        $newAsset['id'] = $newAssetId;
        syncAssetToAccountabilityForms($newAsset, $newAssetId);
    }
    header('Location: monitoring_index.php#assets');
    exit;
}

if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    deleteAsset($deleteId);
    header('Location: monitoring_index.php#assets');
    exit;
}

// Import assets from a CSV file in the same layout as the Export CSV file.
// Rows whose Asset ID already exists are skipped, so re-importing the same file is safe.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['import_csv'])) {
    csrf_verify();
    $file = $_FILES['csv_file'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        header('Location: monitoring_index.php?import=error&reason=upload#assets');
        exit;
    }
    if ($file['size'] > 2 * 1024 * 1024 || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        header('Location: monitoring_index.php?import=error&reason=type#assets');
        exit;
    }

    $content = (string)file_get_contents($file['tmp_name']);
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $mem = fopen('php://temp', 'r+');
    fwrite($mem, $content);
    rewind($mem);

    $headerRow = fgetcsv($mem);
    if (!$headerRow) {
        fclose($mem);
        header('Location: monitoring_index.php?import=error&reason=empty#assets');
        exit;
    }
    $map = [];
    foreach ($headerRow as $i => $name) {
        $map[strtolower(trim((string)$name))] = $i;
    }
    $findCol = function (array $names) use ($map) {
        foreach ($names as $n) {
            if (isset($map[$n])) {
                return $map[$n];
            }
        }
        return null;
    };
    $iAssetId = $findCol(['asset id', 'asset_id']);
    if ($iAssetId === null) {
        fclose($mem);
        header('Location: monitoring_index.php?import=error&reason=noid#assets');
        exit;
    }
    $iSpecs = $findCol(['specs', 'specifications']);
    $iBrand = $findCol(['brand']);
    $iDept = $findCol(['department']);
    $iStatus = $findCol(['status']);
    $checkCols = [
        'Company Phone' => $findCol(['equipment company phone', 'company phone']),
        'Headset' => $findCol(['headset']),
        'Camera' => $findCol(['camera']),
        'UPS/AVR' => $findCol(['ups/avr']),
        'CPU Rack' => $findCol(['cpu rack']),
        'WiFi Dongle' => $findCol(['wifi dongle']),
    ];
    $hasChecklist = count(array_filter($checkCols, fn($c) => $c !== null)) > 0;

    $existingIds = [];
    foreach (loadAssets() as $existing) {
        $existingIds[strtoupper(trim((string)$existing['asset_id']))] = true;
    }
    $validStatuses = ['Active', 'Inactive', 'Damaged', 'In Repair', 'Retired'];

    $imported = 0;
    $skipped = 0;
    while (($row = fgetcsv($mem)) !== false) {
        if (count($row) === 1 && trim((string)$row[0]) === '') {
            continue;
        }
        $get = function ($i) use ($row) {
            return $i === null ? '' : trim((string)($row[$i] ?? ''));
        };
        $assetId = $get($iAssetId);
        if ($assetId === '' || isset($existingIds[strtoupper($assetId)])) {
            $skipped++;
            continue;
        }

        $status = 'Active';
        foreach ($validStatuses as $valid) {
            if (strcasecmp($get($iStatus), $valid) === 0) {
                $status = $valid;
            }
        }

        $notes = '';
        if ($hasChecklist) {
            $lines = ['EQUIPMENT CHECKLIST:'];
            foreach ($checkCols as $label => $ci) {
                if ($ci === null) {
                    continue;
                }
                $yes = in_array(strtolower($get($ci)), ['✓', 'yes', 'y', 'true', '1'], true);
                $lines[] = $label . ': ' . ($yes ? '✓' : '✗');
            }
            $notes = implode("\n", $lines);
        }

        saveAsset([
            'asset_id' => $assetId,
            'category' => 'IT Equipment',
            'type' => 'Equipment',
            'device_type' => 'Equipment',
            'brand' => $get($iBrand) ?: 'N/A',
            'model' => 'N/A',
            'serial' => 'N/A',
            'asset_tag' => 'TAG-' . strtoupper(bin2hex(random_bytes(4))),
            'purchase_date' => date('Y-m-d'),
            'purchase_cost' => 0,
            'warranty_expiration' => null,
            'supplier' => $get($iBrand) ?: 'N/A',
            'status' => $status,
            'assigned_employee' => 'Unassigned',
            'department' => $get($iDept) ?: 'N/A',
            'location' => 'HQ',
            'ip_address' => 'N/A',
            'mac_address' => 'N/A',
            'os' => 'N/A',
            'specifications' => $get($iSpecs),
            'notes' => $notes,
            'maintenance_due' => null,
            'last_seen' => null,
        ]);
        $existingIds[strtoupper($assetId)] = true;
        $imported++;
    }
    fclose($mem);

    header('Location: monitoring_index.php?import=done&imported=' . $imported . '&skipped=' . $skipped . '#assets');
    exit;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="assets-export.csv"');
    $out = fopen('php://output', 'w');
    // Write UTF-8 BOM so Excel on Windows shows Unicode characters (✓/✗)
    fwrite($out, "\xEF\xBB\xBF");
    // Export columns: Asset ID, Specs, Brand, Department, Status, and equipment checklist items
    fputcsv($out, ['Asset ID', 'Specs', 'Brand', 'Department', 'Status', 'Equipment Company Phone', 'Headset', 'Camera', 'UPS/AVR', 'CPU Rack', 'WiFi Dongle']);
    $all = loadAssets();
    foreach ($all as $asset) {
        $check = parseEquipmentChecklist($asset['notes'] ?? '');
        fputcsv($out, [
            $asset['asset_id'] ?? '',
            $asset['specifications'] ?? '',
            $asset['brand'] ?? '',
            $asset['department'] ?? '',
            $asset['status'] ?? '',
            // parseEquipmentChecklist produces keys like 'Company Phone', 'Headset', etc.
            $check['Company Phone'] ?? '✗',
            $check['Headset'] ?? '✗',
            $check['Camera'] ?? '✗',
            $check['UPS/AVR'] ?? '✗',
            $check['CPU Rack'] ?? '✗',
            $check['WiFi Dongle'] ?? '✗'
        ]);
    }
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_transmittal'])) {
    $items = [];
    $descriptions = $_POST['item_description'] ?? [];
    $qtys = $_POST['item_qty'] ?? [];
    $remarks = $_POST['item_remarks'] ?? [];

    foreach ($descriptions as $index => $description) {
        $trimmed = trim($description);
        if ($trimmed === '' && trim($qtys[$index] ?? '') === '' && trim($remarks[$index] ?? '') === '') {
            continue;
        }

        $items[] = [
            'description' => sanitize($description),
            'quantity' => sanitize($qtys[$index] ?? ''),
            'remarks' => sanitize($remarks[$index] ?? ''),
        ];
    }

    $formData = [
        'company' => sanitize($_POST['company'] ?? ''),
        'transmittal_no' => sanitize($_POST['transmittal_no'] ?? ''),
        'date_sent' => sanitize($_POST['date_sent'] ?? ''),
        'from_office' => sanitize($_POST['from_office'] ?? ''),
        'to_office' => sanitize($_POST['to_office'] ?? ''),
        'subject' => sanitize($_POST['subject'] ?? ''),
        'purpose' => sanitize($_POST['purpose'] ?? ''),
        'items' => json_encode($items, JSON_UNESCAPED_UNICODE),
        'remarks' => sanitize($_POST['remarks'] ?? ''),
        'prepared_by' => sanitize($_POST['prepared_by'] ?? ''),
        'checked_by' => sanitize($_POST['checked_by'] ?? ''),
        'approved_by' => sanitize($_POST['approved_by'] ?? ''),
    ];

    try {
        $editingId = isset($_POST['editing_id']) ? (int)$_POST['editing_id'] : 0;
        if ($editingId > 0) {
            updateTransmittalSlip($editingId, $formData);
        } else {
            saveTransmittalSlip($formData);
        }
        header('Location: monitoring_index.php#transmittal');
        exit;
    } catch (Exception $e) {
        // ignore here; would show an error if needed
    }
}

// Handle accountability form submission when embedded on this page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_accountability'])) {
    $items = [];
    $descriptions = $_POST['items_description'] ?? [];
    $serials = $_POST['items_serial'] ?? [];
    $assetTags = $_POST['items_asset_tag'] ?? [];
    $issuedDates = $_POST['items_issued'] ?? [];
    $returnedDates = $_POST['items_returned'] ?? [];
    $remarks = $_POST['items_remarks'] ?? [];

    foreach ($descriptions as $index => $description) {
        $trimmed = trim($description);
        if ($trimmed === '' && trim($serials[$index] ?? '') === '' && trim($assetTags[$index] ?? '') === '' && trim($issuedDates[$index] ?? '') === '' && trim($returnedDates[$index] ?? '') === '' && trim($remarks[$index] ?? '') === '') {
            continue;
        }

        $items[] = [
            'description' => sanitize($description),
            'serial' => sanitize($serials[$index] ?? ''),
            'asset_tag' => sanitize($assetTags[$index] ?? ''),
            'issued' => sanitize($issuedDates[$index] ?? ''),
            'returned' => sanitize($returnedDates[$index] ?? ''),
            'remarks' => sanitize($remarks[$index] ?? ''),
        ];
    }

    $formData = [
        'form_type' => sanitize($_POST['form_type'] ?? ''),
        'employee_name' => sanitize($_POST['employee_name'] ?? ''),
        'employee_position' => sanitize($_POST['employee_position'] ?? ''),
        'department_project' => sanitize($_POST['department_project'] ?? ''),
        'company' => sanitize($_POST['company'] ?? ''),
        'items' => json_encode($items, JSON_UNESCAPED_UNICODE),
        'additional_info' => sanitize($_POST['additional_info'] ?? ''),
        'note' => sanitize($_POST['note'] ?? ''),
        'employee_signature' => sanitize($_POST['employee_signature'] ?? ''),
        'checked_by' => 'CHERRY BUNDALIAN',
        'noted_by' => 'MARK JAVIER',
    ];

    try {
        saveAccountabilityForm($formData);
        // If this was a transfer from another form, clear that source
        if (isset($_GET['from']) && (int)$_GET['from'] > 0) {
            try {
                $employeeName = is_array($formData['employee_name']) ? ($formData['employee_name'][0] ?? '') : (string)$formData['employee_name'];
                if (!empty($employeeName)) {
                    markAccountabilityTransferred((int)$_GET['from'], $employeeName);
                }
            } catch (Exception $e) {
                // ignore
            }
        }
        header('Location: monitoring_index.php#accountability');
        exit;
    } catch (Exception $e) {
        // ignore here; would show an error if needed
    }
}



$search = sanitize($_GET['search'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');
$deptFilter = sanitize($_GET['department'] ?? '');

$filteredAssets = array_values(array_filter($assets, function ($asset) use ($search, $statusFilter, $deptFilter) {
    $matchesSearch = $search === '' || stripos($asset['asset_id'] ?? '', $search) !== false
        || stripos($asset['brand'] ?? '', $search) !== false
        || stripos($asset['assigned_employee'] ?? '', $search) !== false
        || stripos($asset['department'] ?? '', $search) !== false;
    $matchesStatus = $statusFilter === '' || ($asset['status'] ?? '') === $statusFilter;
    $matchesDept = $deptFilter === '' || ($asset['department'] ?? '') === $deptFilter;
    return $matchesSearch && $matchesStatus && $matchesDept;
}));

$availablePcsCount = countAvailablePcs($assets);
$stats = computeStats($assets);
$stats['available_pcs'] = $availablePcsCount;
$stats['damaged'] = count(array_filter($assets, fn($a) => normalizeStatus($a['status'] ?? '') === 'DAMAGED'));
$stats['maintenance_reminders'] = 0;
$reportStats = [
    'available_assets' => count(array_filter($assets, fn($asset) => normalizeStatus($asset['status'] ?? '') === 'ACTIVE')),
    'damaged_assets' => count(array_filter($assets, fn($asset) => normalizeStatus($asset['status'] ?? '') === 'DAMAGED')),
    'available_pcs' => $availablePcsCount,
];
$departments = array_keys($stats['departments']);
$departmentColors = ['#2563eb', '#0f766e', '#7c3aed', '#ea580c', '#dc2626', '#0369a1'];
$topDepartments = array_slice($departments, 0, 4);

$now = new DateTime('now');
$liveOps = computeLiveOps($assets);

$trendMonths = 6;
$trendStart = (clone $now)->modify('-' . ($trendMonths - 1) . ' months')->modify('first day of this month');
$trendData = [];
$currentMonth = clone $trendStart;
for ($i = 0; $i < $trendMonths; $i++) {
    $monthKey = $currentMonth->format('Y-m');
    $trendData[$monthKey] = 0;
    $currentMonth->modify('+1 month');
}
foreach ($assets as $asset) {
    if (empty($asset['purchase_date'])) {
        continue;
    }
    try {
        $purchaseDate = new DateTime($asset['purchase_date']);
    } catch (Exception $e) {
        continue;
    }
    $monthKey = $purchaseDate->format('Y-m');
    if (isset($trendData[$monthKey])) {
        $trendData[$monthKey]++;
    }
}
$trendLabels = array_map(fn($month) => (new DateTime($month . '-01'))->format('M'), array_keys($trendData));
$trendValues = array_values($trendData);
if (array_sum($trendValues) === 0) {
    $trendValues = [2, 4, 7, 11, 15, max(3, $stats['total'])];
}
$trendTotal = end($trendValues);
$trendPrev = count($trendValues) > 1 ? $trendValues[count($trendValues) - 2] : $trendTotal;
$trendDelta = $trendPrev > 0 ? (int) round((($trendTotal - $trendPrev) / $trendPrev) * 100) : 0;
$trendDeltaText = ($trendDelta >= 0 ? '+' : '') . $trendDelta . '%';
$onlinePct = $liveOps['online_pct'] ?? 0;
$liveAssetCount = (int) round(($onlinePct / 100) * max(1, $stats['total']));

// Accountability submissions for dashboard overview
$accountForms = loadAccountabilityForms();
$accountFormsCount = count($accountForms);
$recentAccountForms = array_slice($accountForms, 0, 5);
$transmittalForms = loadTransmittalSlips();
$transmittalFormsCount = count($transmittalForms);
$maintenanceStatusSet = ['DAMAGED', 'IN REPAIR'];
$maintenanceAssets = [];
foreach ($assets as $asset) {
    $status = normalizeStatus($asset['status'] ?? '');
    if (!in_array($status, $maintenanceStatusSet, true)) {
        continue;
    }

    $assetKey = (string)($asset['id'] ?? $asset['asset_id'] ?? '');
    $owner = resolveMaintenanceOwner($asset, $accountForms);
    $department = trim((string)($asset['department'] ?? ''));
    if ($department === '') {
        foreach (array_reverse($accountForms) as $form) {
            $dept = trim((string)($form['department_project'] ?? ''));
            if ($dept !== '') {
                $department = $dept;
                break;
            }
        }
    }

    $updatedAt = trim((string)($asset['last_seen'] ?? ''));
    if ($updatedAt === '') {
        $updatedAt = trim((string)($asset['maintenance_due'] ?? ''));
    }
    if ($updatedAt === '') {
        $updatedAt = trim((string)($asset['purchase_date'] ?? ''));
    }

    $maintenanceAssets[$assetKey] = [
        'id' => (int)($asset['id'] ?? 0),
        'asset_id' => $asset['asset_id'] ?? '',
        'status' => $asset['status'] ?? '',
        'assigned_employee' => $owner,
        'department' => $department,
        'updated_at' => $updatedAt,
    ];
}
$maintenanceAssets = array_values($maintenanceAssets);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Equipment Monitoring System</title>
    <style>
        :root {
            color-scheme: dark;
            --bg: #060c16;
            --surface: rgba(11, 24, 42, 0.95);
            --surface-2: rgba(15, 33, 68, 0.88);
            --text: #eaf4ff;
            --muted: #9bb3d6;
            --accent: #3ddcff;
            --accent-strong: #1edafe;
            --border: rgba(98, 193, 255, 0.16);
            --shadow: 0 40px 120px rgba(3, 29, 55, 0.45);
        }
        [data-theme="light"] {
            color-scheme: light;
            --bg: #f4fbff;
            --surface: #ffffff;
            --surface-2: #eaf6ff;
            --text: #10233c;
            --muted: #56728e;
            --accent: #1d7ed6;
            --accent-strong: #125ea3;
            --border: rgba(29, 126, 214, 0.16);
            --shadow: 0 20px 60px rgba(29, 126, 214, 0.12);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: radial-gradient(circle at top, rgba(61,220,255,0.20), transparent 28%), radial-gradient(circle at 20% 20%, rgba(15,125,255,0.22), transparent 24%), linear-gradient(180deg, #041426 0%, #020613 100%);
            color: var(--text);
            transition: background-color .2s ease, color .2s ease;
        }
        [data-theme="light"] body {
            background: linear-gradient(180deg, #f4fbff 0%, #eaf6ff 100%);
        }
        a { color: inherit; text-decoration: none; }
        .app-shell { display: grid; grid-template-columns: 96px 1fr; min-height: 100vh; transition: grid-template-columns 0.3s ease; }
        .app-shell.expanded { grid-template-columns: 280px 1fr; }
        .sidebar {
            background: linear-gradient(180deg, rgba(14,54,104,0.98), rgba(5,24,58,0.96));
            color: white;
            padding: 24px 14px;
            position: sticky;
            top: 0;
            height: 100vh;
            min-height: 100vh;
            align-self: start;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 20;
            transition: width 0.3s ease, padding 0.3s ease, background 0.3s ease;
        }
        [data-theme="light"] .sidebar {
            background: linear-gradient(180deg, #dfefff 0%, #cfe4ff 100%);
            color: #10233c;
        }
        .app-shell:not(.expanded) .sidebar { padding: 24px 12px; }
        .app-shell:not(.expanded) .brand-text,
        .app-shell:not(.expanded) .nav-item span.nav-text,
        .app-shell:not(.expanded) .brand-subtitle,
        .app-shell:not(.expanded) .sidebar .card { display:none; }
        .app-shell:not(.expanded) .nav-item { justify-content:center; }
        .app-shell:not(.expanded) .sidebar-toggle { justify-content:center; margin-bottom: 18px; }
        .app-shell:not(.expanded) .nav-list { opacity: 0; max-height: 0; overflow: hidden; transition: opacity .3s ease, max-height .3s ease; }
        .app-shell.expanded .nav-list { opacity: 1; max-height: 1000px; transition: opacity .3s ease .05s, max-height .3s ease .05s; }
        .brand { display:flex; align-items:center; gap:14px; font-size: 1rem; font-weight: 700; margin-bottom: 28px; padding:10px 14px; border-radius:20px; background: rgba(255,255,255,0.06); box-shadow: 0 24px 70px rgba(0, 0, 0, 0.18); border: 1px solid rgba(61,220,255,0.16); }
        .brand-text { display:flex; flex-direction:column; align-items:flex-start; gap:2px; overflow:hidden; }
        .brand-text .title { letter-spacing:0.24em; text-transform: uppercase; font-size:1.25rem; font-weight:900; color: transparent; background: linear-gradient(135deg, #8ae7ff, #d0f3ff 46%, #8ac5ff); -webkit-background-clip: text; background-clip: text; -webkit-text-stroke: 0.9px rgba(255,255,255,0.18); text-shadow: 0 0 10px rgba(120, 214, 255, 0.32), 0 6px 18px rgba(0,0,0,0.16); }
        .brand-text .subtitle { font-size:0.82rem; opacity:0.92; margin-top:4px; color:#a6c9ff; }
        .brand-logo { width:110px; height:110px; border-radius:28px; overflow:hidden; background: rgba(255,255,255,0.05); display:grid; place-items:center; border:1px solid rgba(255,255,255,0.22); box-shadow: 0 18px 34px rgba(0, 0, 0, 0.28), inset 0 0 26px rgba(61,220,255,0.16); }
        .brand-logo img { width:90%; height:90%; object-fit:contain; filter: drop-shadow(0 0 22px rgba(61,220,255,0.4)); }
        .brand-subtitle { font-size:0.82rem; color: #9bb3d6; margin-top:10px; }
        .sidebar-toggle { margin-left:auto; background: rgba(255,255,255,0.08); border:1px solid rgba(61,220,255,0.18); color: #d9f3ff; width:44px; height:44px; border-radius:16px; display:inline-flex; align-items:center; justify-content:center; cursor:pointer; transition: transform 0.2s ease, background 0.2s ease; }
        .sidebar-toggle:hover { background: rgba(61,220,255,0.16); transform: translateY(-1px); }
        .nav-list { display:flex; flex-direction:column; gap:10px; margin-top: 10px; }
        .nav-item { padding:14px 16px; border-radius:16px; color:#dcecff; display:flex; align-items:center; gap:12px; transition: transform .22s ease, background .22s ease, box-shadow .22s ease; }
        .nav-item:hover { background: rgba(61,220,255,0.12); color:white; transform: translateY(-1px); }
        .nav-item.active { background: rgba(61,220,255,0.20); color:white; box-shadow: 0 14px 30px rgba(23, 148, 255, 0.16); }
        .nav-icon { font-size:1.2rem; width:24px; text-align:center; }
        .nav-text { display:inline-flex; align-items:center; }
        .main { padding: 24px 28px; width: auto; max-width: none; margin: 0; min-width: 0; }
        .topbar { display:flex; justify-content:space-between; align-items:center; gap:16px; margin-bottom: 22px; }
        .topbar h1 { margin:0; font-size:1.55rem; }
        .topbar small { color:var(--muted); display:block; line-height:1.5; }
        .topbar-actions { display:flex; gap:12px; align-items:center; flex-wrap:wrap; }
        .pill, .btn, .ghost-btn, .danger-btn { border:none; border-radius:16px; padding:12px 20px; font-weight:700; cursor:pointer; min-height:44px; display:inline-flex; align-items:center; justify-content:center; transition: transform .18s ease, box-shadow .18s ease, background .18s ease, color .18s ease; }
        .btn { background: linear-gradient(135deg, rgba(61,220,255,0.95), rgba(15,125,255,0.96)); color:#020617; }
        .btn:hover, .ghost-btn:hover, .danger-btn:hover { transform: translateY(-1px); }
        .ghost-btn { background: rgba(255,255,255,0.08); color: var(--text); border:1px solid rgba(61,220,255,0.14); }
        .danger-btn { background: rgba(255, 55, 100, 0.16); color:white; border:1px solid rgba(255, 55, 100, 0.28); }
        .hero {
            background: linear-gradient(135deg, rgba(16,76,183,0.96), rgba(11,35,102,0.92));
            color:white; padding: 28px; border-radius: 28px; display:grid; grid-template-columns: 1.1fr 0.9fr; gap:24px; box-shadow: var(--shadow); }
        .hero h2 { margin:0 0 12px; font-size:2rem; line-height:1.1; }
        .hero p { margin:0; color:#c8e7ff; }
        .hero-stats { display:grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap:18px; margin-top:24px; }
        .mini-card { background: rgba(11, 30, 72, 0.88); border:1px solid rgba(61,220,255,0.14); padding:20px; border-radius:24px; min-width:120px; }
        .mini-card strong { display:block; font-size:1.75rem; margin-bottom:8px; }
        .mini-card span { color: var(--muted); font-size:0.95rem; line-height:1.7; }
        .grid { display:grid; gap:18px; margin-top:18px; }
        .stats-grid { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        .page-section { display:none; margin-top:18px; }
        .page-section.active { display:block; }
        .section-block { margin-top: 22px; }
        .card { background: rgba(12, 29, 65, 0.92); border:1px solid rgba(61,220,255,0.12); border-radius:24px; padding:24px; box-shadow: var(--shadow); backdrop-filter: blur(14px); margin-bottom:22px; }
        @media (max-width: 980px) {
            .app-shell { grid-template-columns: 1fr; }
            .sidebar {
                position: sticky;
                top: 0;
                height: auto;
                min-height: auto;
                max-height: none;
                z-index: 30;
            }
            .app-shell:not(.expanded) .nav-list,
            .app-shell.expanded .nav-list {
                opacity: 1;
                max-height: none;
                overflow: visible;
            }
            .nav-list { flex-direction: row; flex-wrap: wrap; }
            .nav-item { flex: 1 1 180px; justify-content: center; }
        }

        [data-theme="light"] .card {
            background: rgba(255,255,255,0.96);
            border-color: rgba(29,126,214,0.14);
            color: #10233c;
        }
        [data-theme="light"] .sidebar-toggle {
            background: rgba(29,126,214,0.08);
            border-color: rgba(29,126,214,0.28);
            color: #10233c;
        }
        [data-theme="light"] .nav-item {
            color: #10233c;
            background: rgba(255,255,255,0.76);
            border: 1px solid rgba(29,126,214,0.14);
        }
        [data-theme="light"] .nav-item:hover,
        [data-theme="light"] .nav-item.active {
            background: rgba(29,126,214,0.14);
            color: #10233c;
        }
        [data-theme="light"] .btn {
            color: #ffffff;
        }
        [data-theme="light"] .ghost-btn {
            background: #f8fbff;
            color: #10233c;
            border-color: rgba(29,126,214,0.16);
        }
        [data-theme="light"] .danger-btn {
            background: rgba(199,61,77,0.10);
            color: #a3263c;
            border-color: rgba(199,61,77,0.16);
        }
        [data-theme="light"] .mini-card,
        [data-theme="light"] .line-chart,
        [data-theme="light"] .list-item,
        [data-theme="light"] .maintenance-item,
        [data-theme="light"] .report-card,
        [data-theme="light"] .accountability-section,
        [data-theme="light"] .accountability-certification,
        [data-theme="light"] .details-content {
            background: #f8fbff;
            border-color: rgba(29,126,214,0.14);
            color: #10233c;
        }
        [data-theme="light"] .section-title h3,
        [data-theme="light"] .field-label,
        [data-theme="light"] .details-summary,
        [data-theme="light"] .subheading,
        [data-theme="light"] .sidebar-card-title,
        [data-theme="light"] .brand-text .title,
        [data-theme="light"] .brand-text .subtitle,
        [data-theme="light"] .topbar h1,
        [data-theme="light"] .topbar small,
        [data-theme="light"] .muted,
        [data-theme="light"] .label,
        [data-theme="light"] .small,
        [data-theme="light"] .metric .label,
        [data-theme="light"] .line-chart-subtitle {
            color: #10233c;
        }
        [data-theme="light"] table {
            background: #ffffff;
            border-color: rgba(29,126,214,0.14);
        }
        [data-theme="light"] th,
        [data-theme="light"] td {
            color: #10233c;
            border-bottom-color: rgba(29,126,214,0.12);
        }
        [data-theme="light"] thead th {
            background: #eef7ff;
            color: #1d7ed6;
        }
        [data-theme="light"] .badge {
            color: #10233c;
        }
        .metric { display:flex; justify-content:space-between; align-items:center; gap:14px; }
        .metric .value { font-size: 1.45rem; font-weight:700; }
        .metric .label { color:var(--muted); font-size:0.95rem; }
        .metric .icon { width:44px; height:44px; border-radius:50%; display:grid; place-items:center; background: var(--surface-2); }
        .dashboard-grid { grid-template-columns: 1.45fr 0.85fr; }
        .line-chart { background: rgba(255,255,255,0.05); border:1px solid rgba(61,220,255,0.16); border-radius:28px; padding:24px; min-height:320px; position:relative; overflow:hidden; }
        .form-section { margin-bottom:18px; }
        .form-group { display:grid; gap:10px; }
        .form-row { display:grid; gap:16px; }
        .form-row-6 { grid-template-columns: 2.8fr 1fr 1fr 1fr 1fr 1.2fr; }
        .form-row-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .form-row-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .form-full { grid-column: 1 / -1; }
        .form-buttons { display:flex; gap:12px; flex-wrap:wrap; margin-top:12px; }
        .table-actions { display:flex; gap:10px; flex-wrap:wrap; }
        .details-box { margin-top:10px; padding:14px 16px; background:rgba(255,255,255,0.05); border-radius:16px; font-size:0.88rem; }
        .asset-details-modal { position: fixed; inset: 0; z-index: 1200; display:none; align-items:center; justify-content:center; padding:24px; }
        .asset-details-modal.open { display:flex; }
        .asset-details-backdrop { position:absolute; inset:0; background:rgba(2,8,23,0.78); backdrop-filter:blur(6px); }
        .asset-details-panel { position:relative; width:min(760px, 100%); max-height:85vh; overflow:auto; background:var(--surface-2); border:1px solid rgba(255,255,255,0.12); border-radius:24px; padding:24px; box-shadow:0 24px 80px rgba(0,0,0,0.35); }
        .asset-details-header { display:flex; justify-content:space-between; gap:16px; align-items:flex-start; margin-bottom:20px; }
        .asset-details-actions { display:flex; gap:10px; flex-wrap:wrap; }
        .asset-details-content { display:grid; gap:14px; }
        .asset-details-grid { display:grid; gap:10px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .asset-detail-item { padding:12px 14px; border:1px solid rgba(255,255,255,0.08); border-radius:16px; background:rgba(255,255,255,0.04); }
        .asset-detail-item strong { display:block; color:var(--muted); font-size:0.78rem; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:6px; }
        .asset-details-list { display:grid; gap:8px; padding:0; margin:0; list-style:none; }
        body.modal-open { overflow:hidden; }
        .table-wrap { overflow:auto; margin-top:16px; }
        table { width:100%; border-collapse: separate; border-spacing: 0; background: rgba(8,18,34,0.95); border:1px solid rgba(255,255,255,0.08); border-radius:20px; }
        .section-gap { margin-top:18px; }
        .form-grid { display:grid; gap:16px; }
        .form-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .form-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .form-grid-6 { grid-template-columns: 2.8fr 1fr 1fr 1fr 1fr 1.2fr; }
        .form-divider { border-top:1px solid rgba(255,255,255,0.1); padding-top:16px; margin-top:18px; grid-column: 1 / -1; }
        .device-specific-field[hidden] { display:none !important; }
        .full-width { grid-column: 1 / -1; width:100%; }
        .input-field, .select-field, textarea { width:100%; padding:14px 16px; border:1px solid rgba(61,220,255,0.14); border-radius:16px; background: rgba(11, 29, 68, 0.88); color:var(--text); font: inherit; }
        [data-theme="light"] .input-field, [data-theme="light"] .select-field, [data-theme="light"] textarea {
            background: #f8fbff;
            border-color: rgba(29,126,214,0.16);
        }
        .status-update-form { margin: 0; }
        .status-update-form select.status-select { min-width: 180px; max-width: 220px; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0; }
        textarea { min-height:100px; resize: vertical; }
        .note { margin-top:6px; color: var(--muted); font-size:0.95rem; line-height:1.5; }
        .accountability-form { display:grid; gap:26px; }
        .accountability-section { border:1px solid rgba(255,255,255,0.14); border-radius:24px; padding:24px; background: rgba(255,255,255,0.04); }
        .accountability-row { display:grid; grid-template-columns: 1.6fr 1.6fr 1fr; gap:22px; align-items:end; }
        .accountability-row.full-width { grid-template-columns: 1fr; }
        .accountability-items-table { display:grid; gap:10px; }
        .accountability-item-row { display:grid; grid-template-columns: 2.1fr 1.1fr 1.1fr 1.1fr 1.1fr 1fr; gap:12px; align-items:center; padding:12px 0; border-bottom:1px solid rgba(255,255,255,0.08); }
        .accountability-item-row:last-child { border-bottom:none; }
        .accountability-item-row.header { font-size:0.86rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.02em; }
        .accountability-item-row.header > div { padding-bottom:8px; border-bottom:1px solid rgba(255,255,255,0.14); }
        .accountability-signatures .accountability-row { align-items:flex-start; }
        .accountability-signatures .accountability-row > div { display:flex; flex-direction:column; gap:8px; }
        .accountability-form .field-label { margin-bottom:8px; }
        .accountability-asset-picker { display:grid; gap:8px; }
        .accountability-asset-picker select, .accountability-asset-picker input { min-height:44px; }
        .accountability-asset-helper { font-size:0.8rem; color: var(--muted); }
        .accountability-certification { background: rgba(255,255,255,0.05); border:1px solid rgba(61,220,255,0.12); border-radius:18px; padding:18px; margin-top:10px; }
        .accountability-certification h4 { margin:0 0 10px; font-size:1rem; color:#61dcff; }
        .accountability-certification p { margin:0; line-height:1.7; font-size:0.92rem; color:var(--text); }
        .accountability-actions { display:flex; gap:12px; flex-wrap:wrap; margin-top:12px; }
        .accountability-section .section-title { margin-bottom:18px; }
        .accountability-section .section-title h4 { margin:0; font-size:1rem; }
        .transmittal-section { border:1px solid rgba(255,255,255,0.14); border-radius:24px; padding:24px; background: rgba(255,255,255,0.04); }
        .transmittal-grid { display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:18px; }
        .transmittal-grid .full-width { grid-column:1 / -1; }
        .transmittal-table { display:grid; gap:10px; }
        .transmittal-row { display:grid; grid-template-columns: 2.1fr 0.8fr 1.2fr; gap:12px; align-items:center; }
        .transmittal-row.header { font-size:0.86rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.02em; }
        .transmittal-list { display:grid; gap:12px; }
        .transmittal-list-item { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:16px 18px; background: rgba(11, 29, 68, 0.86); border-radius:18px; border:1px solid rgba(61,220,255,0.10); }
        .transmittal-actions { display:flex; gap:8px; flex-wrap:wrap; }
        @media (max-width: 1060px) {
            .accountability-row,
            .accountability-item-row { grid-template-columns: 1fr; }
            .accountability-item-row.header > div { border-bottom:none; }
            .accountability-signatures .accountability-row { gap:16px; }
        }
        .sidebar-card { margin-top:18px; background:rgba(255,255,255,0.16); border:1px solid rgba(255,255,255,0.22); color:white; }
        .details-panel { cursor:pointer; }
        .details-summary { cursor:pointer; color:#61dcff; }
        .details-content { margin-top:12px; padding:12px; background:rgba(255,255,255,0.05); border-radius:14px; font-size:0.88rem; }
        .form-actions { display:flex; gap:12px; flex-wrap:wrap; align-items:center; margin-top:16px; }
        .report-card { background: rgba(255,255,255,0.05); border:1px solid rgba(61,220,255,0.12); }
        .field-label { display:block; margin-bottom:8px; font-weight:600; color: var(--text); font-size:0.95rem; }
        .report-actions { display:flex; gap:12px; flex-wrap:wrap; margin-top:20px; }
        .details-panel { cursor:pointer; }
        .details-summary { cursor:pointer; color:#61dcff; }
        .details-content { margin-top:12px; padding:12px; background:rgba(255,255,255,0.05); border-radius:14px; font-size:0.88rem; }
        .subheading { font-size:1rem; margin:0; }
        th, td { text-align:left; padding:14px 16px; border-bottom:1px solid rgba(255,255,255,0.08); font-size:0.94rem; }
        thead th { background: rgba(18,47,83,0.95); }
        tr:last-child td { border-bottom:none; }
        th { color: #a7bbd8; font-weight:700; }
        .badge { padding:6px 12px; border-radius:999px; font-size:0.78rem; display:inline-block; font-weight:700; }
        .badge.active { background: rgba(22,163,74,0.16); color: #a8ffce; }
        .badge.damaged { background: rgba(220,38,38,0.14); color: #ffb0b0; }
        .badge.inactive { background: rgba(245,158,11,0.16); color: #ffd68f; }
        .inline-form { display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); margin-top:18px; }
        .inline-form input, .inline-form select, .inline-form textarea { width:100%; padding:14px 16px; border:1px solid rgba(61,220,255,0.14); border-radius:16px; background: rgba(11, 29, 68, 0.88); color:var(--text); min-height:44px; }
        .inline-form textarea { grid-column: 1 / -1; min-height:120px; }
        .inline-form label { display:block; margin-bottom:6px; color: var(--text); font-weight: 600; font-size: 0.95rem; }
        .section-title { display:flex; justify-content:space-between; align-items:flex-end; gap:18px; margin-bottom:18px; }
        .section-title h3 { margin:0; font-size:1.15rem; line-height:1.2; }
        .section-title span { color: var(--muted); font-size:0.95rem; }
        .muted { color:var(--muted); }
        .tab-bar { display:flex; gap:12px; margin-bottom:18px; flex-wrap:wrap; }
        .tab-btn { border:1px solid var(--border); background: var(--surface-2); color:var(--text); border-radius:999px; padding:10px 16px; cursor:pointer; font-weight:600; min-height:44px; }
        .tab-btn.active { background: var(--accent); color:#020617; border-color: transparent; }
        .tab-panel { display:none; }
        .tab-panel.active { display:block; }
        .list { display:flex; flex-direction:column; gap:14px; }
        .list-item { display:flex; justify-content:space-between; align-items:center; padding:16px 18px; background: rgba(11, 29, 68, 0.86); border-radius:18px; border:1px solid rgba(61,220,255,0.10); gap:12px; }
        .two-col { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .footer-note { color: var(--muted); font-size:0.92rem; margin-top:12px; }
        .line-chart::before { content:''; position:absolute; inset:0; background: radial-gradient(circle at top left, rgba(61,220,255,0.08), transparent 42%); pointer-events:none; }
        .line-chart-header { display:flex; justify-content:space-between; gap:16px; align-items:flex-start; margin-bottom:18px; }
        .line-chart-title { margin:0; font-size:1.05rem; font-weight:700; }
        .line-chart-subtitle { margin-top:6px; color: var(--muted); font-size:0.92rem; line-height:1.5; }
        .line-chart-stats { text-align:right; }
        .line-chart-stats strong { display:block; font-size:2.05rem; line-height:1; }
        .line-chart-svg { width:100%; height:240px; }
        .line-chart-grid { stroke: rgba(255,255,255,0.1); stroke-dasharray:4 6; }
        .line-chart-path { fill:none; stroke:#58d6ff; stroke-width:3.5; stroke-linecap:round; stroke-linejoin:round; }
        .line-chart-area { fill: rgba(61,220,255,0.16); }
        .line-chart-dot { fill:#d8f3ff; stroke:#3ddcff; stroke-width:2; }
        .line-chart-label { font-size:0.78rem; fill: rgba(255,255,255,0.62); }
        .trend-pill { display:inline-flex; align-items:center; gap:8px; padding:8px 14px; border-radius:999px; background: rgba(255,255,255,0.08); border:1px solid rgba(255,255,255,0.12); color:#d8f3ff; font-size:0.88rem; font-weight:700; }
        .trend-pill strong { color:#eaf4ff; }

        /* Light mode: chart text, grid, and pill must be dark to be readable */
        [data-theme="light"] .trend-pill { background: rgba(29,126,214,0.1); border-color: rgba(29,126,214,0.3); color:#0b5394; }
        [data-theme="light"] .trend-pill strong { color:#10233c; }
        [data-theme="light"] .line-chart-label { fill: #334e68; font-weight:700; }
        [data-theme="light"] .line-chart-grid { stroke: rgba(16,35,60,0.14); }
        [data-theme="light"] .line-chart-path { stroke:#1d7ed6; }
        [data-theme="light"] .line-chart-area { fill: rgba(29,126,214,0.14); }
        [data-theme="light"] .line-chart-dot { fill:#ffffff; stroke:#1d7ed6; }
        [data-theme="light"] .line-chart-stats strong { color:#10233c; }
        .info-card { display:grid; gap:18px; min-height:320px; }
        .info-card .metric { flex-direction:column; align-items:flex-start; gap:4px; }
        .info-card .metric .value { font-size:1.95rem; }
        .info-card .metric .label { font-size:0.92rem; }
        .chart-card .bars { display:flex; align-items:flex-end; gap:10px; min-height:220px; margin-top:10px; }
        .bar { flex:1; background: linear-gradient(180deg, rgba(47,138,31,0.9), rgba(47,138,31,0.2)); border-radius: 10px 10px 0 0; position: relative; min-height: 30px; }
        .bar span { position:absolute; bottom:-26px; left:50%; transform:translateX(-50%); font-size:0.8rem; color: var(--muted); }
        .table-wrap { overflow:auto; margin-top:16px; }
        table { width:100%; border-collapse: separate; border-spacing: 0; background: rgba(8,18,34,0.95); border:1px solid rgba(255,255,255,0.08); border-radius:20px; }
        th, td { text-align:left; padding:14px 16px; border-bottom:1px solid rgba(255,255,255,0.08); font-size:0.94rem; }
        thead th { background: rgba(18,47,83,0.95); }
        tr:last-child td { border-bottom:none; }
        th { color: #a7bbd8; font-weight:700; }
        .badge { padding:6px 12px; border-radius:999px; font-size:0.78rem; display:inline-block; font-weight:700; }
        .badge.active { background: rgba(22,163,74,0.16); color: #a8ffce; }
        .badge.damaged { background: rgba(220,38,38,0.14); color: #ffb0b0; }
        .badge.inactive { background: rgba(245,158,11,0.16); color: #ffd68f; }
        .inline-form { display:grid; gap:16px; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); margin-top:18px; }
        .maintenance-item { display:grid; grid-template-columns: 1.3fr 1fr; gap:16px; align-items:start; padding:16px 18px; background: rgba(11, 29, 68, 0.86); border-radius:18px; border:1px solid rgba(61,220,255,0.10); }
        .maintenance-item .meta-grid { display:grid; gap:8px; }
        .maintenance-item .meta-row { display:flex; justify-content:space-between; gap:12px; align-items:center; }
        .maintenance-item .meta-label { color: var(--muted); font-size:0.8rem; text-transform:uppercase; letter-spacing:0.04em; }
        .inline-form input, .inline-form select, .inline-form textarea { width:100%; padding:14px 16px; border:1px solid rgba(61,220,255,0.14); border-radius:16px; background: rgba(11, 29, 68, 0.88); color:var(--text); min-height:44px; }
        .inline-form textarea { grid-column: 1 / -1; min-height:120px; }
        .inline-form label { display:block; margin-bottom:6px; color: var(--text); font-weight: 600; font-size: 0.95rem; }
        .section-title { display:flex; justify-content:space-between; align-items:flex-end; gap:18px; margin-bottom:18px; }
        .section-title h3 { margin:0; font-size:1.15rem; line-height:1.2rem; }
        .section-title span { color: var(--muted); font-size:0.95rem; }
        .muted { color:var(--muted); }
        .tab-bar { display:flex; gap:12px; margin-bottom:18px; flex-wrap:wrap; }
        .tab-btn { border:1px solid var(--border); background: var(--surface-2); color:var(--text); border-radius:999px; padding:10px 16px; cursor:pointer; font-weight:600; min-height:44px; }
        .tab-btn.active { background: var(--accent); color:#020617; border-color: transparent; }
        .tab-panel { display:none; }
        .tab-panel.active { display:block; }
        .list { display:flex; flex-direction:column; gap:14px; }
        .list-item { display:flex; justify-content:space-between; align-items:center; padding:16px 18px; background: rgba(11, 29, 68, 0.86); border-radius:18px; border:1px solid rgba(61,220,255,0.10); gap:12px; }
        .two-col { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .footer-note { color: var(--muted); font-size:0.92rem; margin-top:12px; }
        @media (max-width: 1000px) {
            .app-shell { grid-template-columns: 1fr; }
            .sidebar { height:auto; position:relative; }
            .stats-grid, .dashboard-grid, .two-col { grid-template-columns: 1fr; }
            .hero { grid-template-columns: 1fr; }
            .hero, .card, .line-chart { padding: 20px; }
            .main { padding: 20px; }
        }
        @media (max-width: 680px) {
            .brand { flex-wrap: wrap; gap:12px; }
            .brand-logo { width:80px; height:80px; }
            .brand-text .title { font-size:1.05rem; }
            .sidebar { padding:18px; }
            .main { padding: 18px; }
            .topbar { flex-direction:column; align-items:flex-start; }
            .tab-btn { width:100%; justify-content:center; }
            .form-row-6 { grid-template-columns: 1fr; }
        }
    </style>
    <script>
    (function () {
        const isLandingPage = /\/landing\.php$/i.test(window.location.pathname);
        const fromAppNavigation = sessionStorage.getItem('app_nav_next') === '1';
        if (fromAppNavigation) {
            sessionStorage.removeItem('app_nav_next');
            return;
        }
        if (isLandingPage) {
            return;
        }
        const navEntries = performance.getEntriesByType('navigation');
        const navType = navEntries.length ? navEntries[0].type : '';
        if (navType === 'navigate' || navType === 'reload') {
            window.location.replace('landing.php');
        }
    })();
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (form && form.tagName === 'FORM') {
            sessionStorage.setItem('app_nav_next', '1');
        }
    }, true);

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('http://') || href.startsWith('https://') || href.startsWith('mailto:') || href.startsWith('#')) {
            return;
        }
        if (href.includes('javascript:')) return;
        sessionStorage.setItem('app_nav_next', '1');
    }, true);
    </script>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <?php $logoFile = file_exists(__DIR__ . '/images/BCP_transparent.png') ? 'images/BCP_transparent.png' : 'images/BCP.png'; ?>
            <div class="brand-logo"><img src="<?= $logoFile ?>" alt="AIX logo"></div>
                <div class="brand-text">
                    <div class="title">AIX</div>
                    <div class="subtitle">Asset Information eXplorer</div>
                </div>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">☰</button>
        <nav class="nav-list">
            <a class="nav-item active" href="#dashboard"><span class="nav-icon">📊</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_dashboard')) ?></span></a>
            <a class="nav-item" href="#assets"><span class="nav-icon">🖥️</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_assets')) ?></span></a>
            <a class="nav-item" href="#maintenance"><span class="nav-icon">🛠️</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_maintenance')) ?></span></a>
            <a class="nav-item" href="#reports"><span class="nav-icon">📈</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_reports')) ?></span></a>
            <a class="nav-item" href="#accountability"><span class="nav-icon">📝</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_accountability')) ?></span></a>
            <a class="nav-item" href="#transmittal"><span class="nav-icon">📄</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_transmittal')) ?></span></a>
            <a class="nav-item" href="tickets.php"><span class="nav-icon">🎫</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_tickets')) ?></span></a>
            <a class="nav-item" href="account_settings.php"><span class="nav-icon">⚙️</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_account')) ?></span></a>
            <?php if (auth_is_super($currentUser)): ?><a class="nav-item" href="manage_users.php"><span class="nav-icon">👥</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_it_accounts')) ?></span></a><?php endif; ?>
            <a href="index.php" style="display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; background: rgba(61, 220, 255, 0.15); border: 1px solid rgba(61, 220, 255, 0.3); color: #3ddcff; margin-top: 12px; cursor: pointer; transition: all 0.2s ease;"><span style="font-size: 1.2rem;">🔄</span><span><?= htmlspecialchars(i18n_t('nav_itarp')) ?></span></a>
            <a class="nav-item" href="logout.php" style="margin-top: 18px; color: #f87171; border: 1px solid rgba(248, 113, 113, 0.4);"><span class="nav-icon">🚪</span><span class="nav-text"><?= htmlspecialchars(i18n_t('nav_logout')) ?></span></a>
        </nav>
        <div class="card sidebar-card">
            <div class="sidebar-card-title"><?= htmlspecialchars(i18n_t('nav_security')) ?></div>
            <div class="muted">Admin-only access · Local-host deployment · Protected configuration</div>
        </div>
    </aside>
    <main class="main" id="main">
        <div class="topbar">
            <div>
                <h1>IT Equipment Monitoring System</h1>
                <small>Monitor, manage, and optimize every IT asset from a centralized platform.</small>
            </div>
            <div class="topbar-actions">
                <?= i18n_selector() ?>
                <button class="ghost-btn" id="themeToggle">🌙 Dark mode</button>
                <div class="assets-only-actions" style="display:none;gap:10px;align-items:center;">
                    <form method="post" enctype="multipart/form-data" id="importForm" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="import_csv" value="1">
                        <input type="file" id="importFile" name="csv_file" accept=".csv,text/csv" hidden>
                        <button class="btn" type="button" id="importBtn">⬆️ Import CSV</button>
                    </form>
                    <a class="btn" href="?export=csv">⬇️ Export CSV</a>
                </div>
                <div style="margin-left: auto; font-size: 0.9rem; color: #999;">
                    <?php echo avatar_block(); ?>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['import'])): ?>
        <div class="card section-gap" style="border-left:4px solid <?= $_GET['import'] === 'done' ? '#34d399' : '#f87171' ?>;">
            <?php if ($_GET['import'] === 'done'): ?>
                Import finished: <strong><?= (int)($_GET['imported'] ?? 0) ?></strong> asset(s) added, <strong><?= (int)($_GET['skipped'] ?? 0) ?></strong> skipped (empty or already existing Asset ID).
            <?php else:
                $reasons = ['upload' => 'The file could not be uploaded.', 'type' => 'Please choose a .csv file under 2 MB.', 'empty' => 'The file is empty.', 'noid' => 'The file needs an "Asset ID" column.'];
                echo htmlspecialchars($reasons[$_GET['reason'] ?? ''] ?? 'Import failed.');
            endif; ?>
        </div>
        <?php endif; ?>

        <section class="card page-section active section-gap" id="dashboard">
            <div class="grid stats-grid">
                <div class="card">
                    <div class="section-title">
                        <h3>Total Equipment</h3>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $stats['total'] ?></div>
                        <div class="label">All registered assets</div>
                    </div>
                </div>
                <div class="card">
                    <div class="section-title">
                        <h3>Damaged Assets</h3>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $stats['damaged'] ?></div>
                        <div class="label">Assets marked damaged</div>
                    </div>
                </div>
                <div class="card">
                    <div class="section-title">
                        <h3>Active Equipment</h3>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $stats['active'] ?></div>
                        <div class="label">Assets currently active</div>
                    </div>
                </div>
                <div class="card">
                    <div class="section-title">
                        <h3>Available PCs</h3>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $stats['available_pcs'] ?></div>
                        <div class="label">Active PCs ready for use</div>
                    </div>
                </div>
                <div class="card">
                    <div class="section-title">
                        <h3>Accountability Records</h3>
                    </div>
                    <div class="metric">
                        <div class="value"><?php echo $accountFormsCount; ?></div>
                        <div class="label">Submitted accountability forms</div>
                    </div>
                </div>
            </div>
            <div class="grid dashboard-grid">
                <div class="line-chart card">
                    <div class="line-chart-header">
                        <div>
                            <h3 class="line-chart-title">Total Assets</h3>
                            <p class="line-chart-subtitle">Monthly asset trend and volume growth.</p>
                        </div>
                        <div class="line-chart-stats">
                            <strong><?= $trendTotal ?></strong>
                            <span class="trend-pill"><?= $trendDeltaText ?> this month</span>
                        </div>
                    </div>
                    <svg class="line-chart-svg" viewBox="0 0 560 240" preserveAspectRatio="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="assetTrendGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="rgba(61,220,255,0.88)" />
                                <stop offset="100%" stop-color="rgba(61,220,255,0.08)" />
                            </linearGradient>
                        </defs>
                        <g class="line-chart-grid">
                            <line x1="0" y1="40" x2="560" y2="40" />
                            <line x1="0" y1="90" x2="560" y2="90" />
                            <line x1="0" y1="140" x2="560" y2="140" />
                            <line x1="0" y1="190" x2="560" y2="190" />
                        </g>
                        <?php
                            $maxValue = max(1, max($trendValues));
                            $points = [];
                            foreach ($trendValues as $index => $value) {
                                $x = 30 + ($index * 100);
                                $y = 200 - (($value / $maxValue) * 150);
                                $points[] = compact('x', 'y', 'value');
                            }
                            $path = '';
                            foreach ($points as $index => $point) {
                                $path .= ($index === 0 ? "M {$point['x']} {$point['y']}" : " L {$point['x']} {$point['y']}");
                            }
                            $areaPath = $path . ' L 530 200 L 30 200 Z';
                        ?>
                        <path class="line-chart-area" d="<?= $areaPath ?>" />
                        <path class="line-chart-path" d="<?= $path ?>" />
                        <?php foreach ($points as $point): ?>
                            <circle class="line-chart-dot" cx="<?= $point['x'] ?>" cy="<?= $point['y'] ?>" r="6" />
                        <?php endforeach; ?>
                        <?php foreach ($trendLabels as $index => $label):
                            $x = 30 + ($index * 100);
                        ?>
                            <text class="line-chart-label" x="<?= $x ?>" y="220" text-anchor="middle"><?= htmlspecialchars($label) ?></text>
                        <?php endforeach; ?>
                    </svg>
                </div>
                <div class="info-card card">
                    <div class="section-title">
                        <h3>Realtime Monitoring</h3>
                        <span class="muted">Current asset availability and live status.</span>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $liveAssetCount ?></div>
                        <div class="label">Assets last seen in 7 days</div>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $liveOps['online_pct'] ?? 0 ?>%</div>
                        <div class="label">Online asset ratio</div>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $stats['inactive'] ?></div>
                        <div class="label">Inactive inventory</div>
                    </div>
                    <div class="metric">
                        <div class="value"><?= $stats['maintenance_reminders'] ?></div>
                        <div class="label">Upcoming maintenance alerts</div>
                    </div>
                </div>
            </div>
        </section>
        <section class="card page-section section-gap" id="accountability">
            <div class="section-title">
                <h3>Accountability Property Form</h3>
                <span class="muted">Fill equipment assigned to employees</span>
            </div>

            <div class="form-section">
                <strong>Required fields</strong>
                <div class="note">Form Type, Employee Name, Department/Project, Item details, Signatures.</div>
            </div>

            <form method="post" class="accountability-form">
                <div class="accountability-section">
                    <div class="accountability-row">
                        <div>
                            <label class="field-label" for="form_type">Form Type</label>
                            <select class="select-field" name="form_type" id="form_type" required>
                                <option value="">Form Type</option>
                                <option value="New Issue" <?= ($prefill['form_type'] === 'New Issue') ? 'selected' : '' ?>>New Issue</option>
                                <option value="Transfer" <?= ($prefill['form_type'] === 'Transfer') ? 'selected' : '' ?>>Transfer</option>
                                <option value="Office Movements/Relocation" <?= ($prefill['form_type'] === 'Office Movements/Relocation') ? 'selected' : '' ?>>Office Movements/Relocation</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label" for="employee_name">Employee Name</label>
                            <input class="input-field" type="text" id="employee_name" name="employee_name" placeholder="Employee name" required value="<?= htmlspecialchars($prefill['employee_name']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="employee_position">Position</label>
                            <input class="input-field" type="text" id="employee_position" name="employee_position" placeholder="e.g. Accounting Staff" required value="<?= htmlspecialchars($prefill['employee_position']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="department_project">Department / Project</label>
                            <select class="select-field" name="department_project" id="department_project" required>
                                <option value="">Select Department</option>
                                <option <?= ($prefill['department_project'] === 'IT DEPARTMENT') ? 'selected' : '' ?>>IT DEPARTMENT</option>
                                <option <?= ($prefill['department_project'] === 'HR DEPARTMENT') ? 'selected' : '' ?>>HR DEPARTMENT</option>
                                <option <?= ($prefill['department_project'] === 'SALES DEPARTMENT') ? 'selected' : '' ?>>SALES DEPARTMENT</option>
                                <option <?= ($prefill['department_project'] === 'MARKETING DEPARTMENT') ? 'selected' : '' ?>>MARKETING DEPARTMENT</option>
                                <option <?= ($prefill['department_project'] === 'PURCHASING DEPARTMENT') ? 'selected' : '' ?>>PURCHASING DEPARTMENT</option>
                                <option <?= ($prefill['department_project'] === 'ACCOUNTING DEPARTMENT') ? 'selected' : '' ?>>ACCOUNTING DEPARTMENT</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label" for="company">Company</label>
                            <select class="select-field" name="company" id="company">
                                <option value="">Select Company</option>
                                <option value="HBP" <?= ($prefill['company'] === 'HBP') ? 'selected' : '' ?>>HBP</option>
                                <option value="CMI" <?= ($prefill['company'] === 'CMI') ? 'selected' : '' ?>>CMI</option>
                                <option value="BCP" <?= ($prefill['company'] === 'BCP') ? 'selected' : '' ?>>BCP</option>
                                <option value="HPC" <?= ($prefill['company'] === 'HPC') ? 'selected' : '' ?>>HPC</option>
                                <option value="BBAKE" <?= ($prefill['company'] === 'BBAKE') ? 'selected' : '' ?>>BBAKE</option>
                                <option value="JFS" <?= ($prefill['company'] === 'JFS') ? 'selected' : '' ?>>JFS</option>
                                <option value="PC" <?= ($prefill['company'] === 'PC') ? 'selected' : '' ?>>PC</option>
                                <option value="SC" <?= ($prefill['company'] === 'SC') ? 'selected' : '' ?>>SC</option>
                                <option value="GC" <?= ($prefill['company'] === 'GC') ? 'selected' : '' ?>>GC</option>
                                <option value="CMI-HASE" <?= ($prefill['company'] === 'CMI-HASE') ? 'selected' : '' ?>>CMI-HASE</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="accountability-section">
                    <div class="section-title">
                        <h4>Property Items</h4>
                        <span class="muted">Enter model and specifications manually. New items are saved automatically to the Asset List.</span>
                    </div>
                    <div class="accountability-items-table">
                        <div class="accountability-item-row header">
                            <div>ITEM/DESCRIPTION</div>
                            <div>SERIAL NUMBER</div>
                            <div>ASSET TAG</div>
                            <div>DATE ISSUED</div>
                            <div>DATE RETURNED</div>
                            <div>REMARKS</div>
                        </div>
                        <?php for ($r = 0; $r < 5; $r++):
                            $it = $prefill['items'][$r] ?? [];
                        ?>
                            <div class="accountability-item-row" data-row="<?= $r ?>">
                                <input class="input-field" type="text" name="items_description[]" placeholder="Enter model and specifications" value="<?= htmlspecialchars($it['description'] ?? '') ?>">
                                <input class="input-field serial-input" type="text" name="items_serial[]" placeholder="Serial number" value="<?= htmlspecialchars($it['serial'] ?? '') ?>">
                                <input class="input-field tag-input" type="text" name="items_asset_tag[]" placeholder="Asset tag" value="<?= htmlspecialchars($it['asset_tag'] ?? '') ?>">
                                <input class="input-field" type="date" name="items_issued[]" value="<?= htmlspecialchars($it['issued'] ?? '') ?>">
                                <input class="input-field" type="date" name="items_returned[]" value="<?= htmlspecialchars($it['returned'] ?? '') ?>">
                                <input class="input-field" type="text" name="items_remarks[]" placeholder="Remarks" value="<?= htmlspecialchars($it['remarks'] ?? '') ?>">
                            </div>
                        <?php endfor; ?>
                        <div style="display:flex; justify-content:flex-end; margin-top:8px;">
                            <button class="ghost-btn" type="button" id="add-accountability-row">Add Row</button>
                        </div>
                    </div>
                </div>

                <div class="accountability-section">
                    <div class="field-label">Additional Information</div>
                    <textarea class="input-field" id="additional_info" name="additional_info" placeholder="Additional information (software, accessories)"><?= htmlspecialchars($prefill['additional_info']) ?></textarea>
                </div>

                <div class="accountability-section accountability-certification">
                    <h4>EMPLOYEE CERTIFICATION: READ BEFORE SIGNING!</h4>
                    <p>I CERTIFY THAT ALL ITEMS LISTED ABOVE ARE MY RESPONSIBILITY AND I UNDERSTAND THAT I WILL BE SUBJECT TO DISCIPLINARY ACTION TO THE FULLEST EXTENT OF THE COMPANY EMPLOYEE POLICY AND/OR BY LAW IF THE EQUIPMENT LISTED IS NOT RETURNED UPON REQUEST OR END OF ASSIGNMENT. I UNDERSTAND THAT I WILL PAY OR REPLACE THE SAME UNIT IN CASE OF LOSS OR DAMAGE DUE TO MY FAULT OR NEGLIGENCE. IN CASE OF RESIGNATION, SEPARATION, OR TRANSFER, I WILL TURN OVER THESE ITEMS BEFORE ISSUANCE OF MY CLEARANCE. I ALSO UNDERSTAND THAT THE PERSONNEL ADMINISTRATIVE PROCESS WILL NOT BE CLEARED UNTIL ALL EQUIPMENT HAS BEEN RECEIVED. I ALSO UNDERSTAND THAT ALL PROPERTY MUST BE RETURNED ONLY TO THE IT DEPARTMENT.</p>
                </div>

                <div class="accountability-section accountability-signatures">
                    <div class="accountability-row">
                        <div>
                            <label class="field-label" for="employee_signature">Employee Signature</label>
                            <input class="input-field" type="text" id="employee_signature" name="employee_signature" placeholder="Employee signature" required value="">
                        </div>
                        <div>
                            <label class="field-label" for="checked_by">Checked By</label>
                            <input class="input-field" type="text" id="checked_by" name="checked_by" value="CHERRY BUNDALIAN" readonly>
                        </div>
                        <div>
                            <label class="field-label" for="noted_by">Noted By</label>
                            <input class="input-field" type="text" id="noted_by" name="noted_by" value="MARK JAVIER" readonly>
                        </div>
                    </div>
                </div>

                <div class="form-actions accountability-actions">
                    <button class="btn" type="submit" name="submit_accountability">Save Form</button>
                    <button class="ghost-btn" type="reset">Clear</button>
                    <a class="ghost-btn" href="accountability_list.php">View Submissions</a>
                </div>
            </form>
        </section>

        <section class="card page-section section-gap" id="transmittal">
            <div class="section-title">
                <h3>Transmittal Slip Form</h3>
                <span class="muted">Create, edit, print, and manage transmittal slips</span>
            </div>

            <form method="post">
                <input type="hidden" name="editing_id" value="<?= (int)$transmittalEditId ?>">
                <input type="hidden" name="submit_transmittal" value="1">
                <div class="transmittal-section">
                    <div class="transmittal-grid">
                        <div>
                            <label class="field-label" for="transmittal_company">Company</label>
                            <select class="select-field" id="transmittal_company" name="company" required>
                                <option value="">Select Company</option>
                                <option value="HBP" <?= ($transmittalPrefill['company'] === 'HBP') ? 'selected' : '' ?>>HBP</option>
                                <option value="CMI" <?= ($transmittalPrefill['company'] === 'CMI') ? 'selected' : '' ?>>CMI</option>
                                <option value="BCP" <?= ($transmittalPrefill['company'] === 'BCP') ? 'selected' : '' ?>>BCP</option>
                                <option value="HPC" <?= ($transmittalPrefill['company'] === 'HPC') ? 'selected' : '' ?>>HPC</option>
                                <option value="BBAKE" <?= ($transmittalPrefill['company'] === 'BBAKE') ? 'selected' : '' ?>>BBAKE</option>
                                <option value="JFS" <?= ($transmittalPrefill['company'] === 'JFS') ? 'selected' : '' ?>>JFS</option>
                                <option value="PC" <?= ($transmittalPrefill['company'] === 'PC') ? 'selected' : '' ?>>PC</option>
                                <option value="SC" <?= ($transmittalPrefill['company'] === 'SC') ? 'selected' : '' ?>>SC</option>
                                <option value="GC" <?= ($transmittalPrefill['company'] === 'GC') ? 'selected' : '' ?>>GC</option>
                                <option value="CMI-HASE" <?= ($transmittalPrefill['company'] === 'CMI-HASE') ? 'selected' : '' ?>>CMI-HASE</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label" for="transmittal_no">Transmittal No.</label>
                            <input class="input-field" type="text" id="transmittal_no" name="transmittal_no" value="<?= htmlspecialchars($transmittalPrefill['transmittal_no']) ?>" placeholder="e.g. TS-001">
                        </div>
                        <div>
                            <label class="field-label" for="transmittal_date_sent">Date Sent</label>
                            <input class="input-field" type="date" id="transmittal_date_sent" name="date_sent" value="<?= htmlspecialchars($transmittalPrefill['date_sent']) ?>">
                        </div>
                        <div>
                            <label class="field-label" for="from_office">From</label>
                            <input class="input-field" type="text" id="from_office" name="from_office" value="<?= htmlspecialchars($transmittalPrefill['from_office']) ?>" placeholder="Office / Person">
                        </div>
                        <div>
                            <label class="field-label" for="to_office">To</label>
                            <input class="input-field" type="text" id="to_office" name="to_office" value="<?= htmlspecialchars($transmittalPrefill['to_office']) ?>" placeholder="Office / Person">
                        </div>
                        <div class="full-width">
                            <label class="field-label" for="transmittal_subject">Subject</label>
                            <input class="input-field" type="text" id="transmittal_subject" name="subject" value="<?= htmlspecialchars($transmittalPrefill['subject']) ?>" placeholder="Subject / Title">
                        </div>
                        <div class="full-width">
                            <label class="field-label" for="transmittal_purpose">Purpose</label>
                            <textarea class="input-field" id="transmittal_purpose" name="purpose" placeholder="Purpose of the transmittal"><?= htmlspecialchars($transmittalPrefill['purpose']) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="transmittal-section" style="margin-top:16px;">
                    <div class="section-title">
                        <h4>Items / Documents</h4>
                        <span class="muted">Use this table to list the items attached or being transmitted.</span>
                    </div>
                    <div class="transmittal-table">
                        <div class="transmittal-row header">
                            <div>Description</div>
                            <div>Quantity</div>
                            <div>Remarks</div>
                        </div>
                        <?php for ($row = 0; $row < 5; $row++): $item = $transmittalPrefill['items'][$row] ?? []; ?>
                            <div class="transmittal-row">
                                <input class="input-field" type="text" name="item_description[]" value="<?= htmlspecialchars($item['description'] ?? '') ?>" placeholder="Description">
                                <input class="input-field" type="text" name="item_qty[]" value="<?= htmlspecialchars($item['quantity'] ?? '') ?>" placeholder="Qty">
                                <input class="input-field" type="text" name="item_remarks[]" value="<?= htmlspecialchars($item['remarks'] ?? '') ?>" placeholder="Remarks">
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="transmittal-section" style="margin-top:16px;">
                    <label class="field-label" for="transmittal_remarks">Remarks</label>
                    <textarea class="input-field" id="transmittal_remarks" name="remarks" placeholder="Additional remarks"><?= htmlspecialchars($transmittalPrefill['remarks']) ?></textarea>
                </div>

                <div class="transmittal-section" style="margin-top:16px;">
                    <div class="transmittal-grid">
                        <div><label class="field-label" for="prepared_by">Prepared By</label><input class="input-field" type="text" id="prepared_by" name="prepared_by" value="<?= htmlspecialchars($transmittalPrefill['prepared_by']) ?>" placeholder="Prepared by"></div>
                        <div><label class="field-label" for="checked_by">Checked By</label><input class="input-field" type="text" id="checked_by" name="checked_by" value="<?= htmlspecialchars($transmittalPrefill['checked_by']) ?>" placeholder="Checked by"></div>
                        <div><label class="field-label" for="approved_by">Approved By</label><input class="input-field" type="text" id="approved_by" name="approved_by" value="<?= htmlspecialchars($transmittalPrefill['approved_by']) ?>" placeholder="Approved by"></div>
                    </div>
                </div>

                <div class="form-actions accountability-actions">
                    <button class="btn" type="submit">Save Form</button>
                    <button class="ghost-btn" type="reset">Clear</button>
                    <a class="ghost-btn" href="transmittal_list.php">View Submissions</a>
                </div>
            </form>

        </section>

        <section class="card page-section section-gap" id="assets">
            <div class="section-title">
                <h3>Asset Operations</h3>
                <span class="muted">Overview first, equipment form in a separate tab</span>
            </div>
            <div class="tab-bar" role="tablist" aria-label="Asset views">
                <button class="tab-btn active" type="button" data-tab="overview-panel">Overview</button>
                <button class="tab-btn" type="button" data-tab="equipment-form-panel">Add Equipment</button>
            </div>
            <div id="overview-panel" class="tab-panel active">
                <div class="section-title">
                    <h3>Asset List</h3>
                    <span class="muted">Registered equipment and current status</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Specs</th>
                                <th>Company</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($filteredAssets)): ?>
                                <tr>
                                    <td colspan="7" class="muted">No assets found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($filteredAssets as $asset): ?>
                                    <?php $equipment = parseEquipmentChecklist($asset['notes'] ?? ''); ?>
                                    <?php $assetPayload = json_encode([
                                        'id' => (int)($asset['id'] ?? 0),
                                        'name' => trim((string)($asset['assigned_employee'] ?? $asset['asset_id'] ?? '')),
                                        'asset_id' => trim((string)($asset['asset_id'] ?? '')),
                                        'specs' => trim((string)($asset['specifications'] ?? '')),
                                        'brand' => trim((string)($asset['brand'] ?? '')),
                                        'serial' => trim((string)($asset['serial'] ?? '')),
                                        'model' => trim((string)($asset['model'] ?? '')),
                                        'company' => trim((string)($asset['brand'] ?? $asset['location'] ?? '')),
                                        'department' => trim((string)($asset['department'] ?? '')),
                                        'status' => trim((string)($asset['status'] ?? '')),
                                        'device_type' => trim((string)($asset['device_type'] ?? '')),
                                        'notes' => $equipment,
                                    ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($asset['assigned_employee'] ?? $asset['asset_id'] ?? '') ?></strong></td>
                                        <td><?= htmlspecialchars($asset['specifications'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($asset['brand'] ?? $asset['location'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($asset['department'] ?? '') ?></td>
                                        <td>
                                            <form method="post" class="status-update-form">
                                                <input type="hidden" name="update_asset_status" value="1">
                                                <input type="hidden" name="asset_status_id" value="<?= (int)$asset['id'] ?>">
                                                <label class="sr-only" for="status_select_<?= (int)$asset['id'] ?>">Status</label>
                                                <select id="status_select_<?= (int)$asset['id'] ?>" class="select-field status-select" name="status" onchange="this.form.submit()">
                                                    <?php foreach ($statusOptions as $statusOption): ?>
                                                        <option value="<?= htmlspecialchars($statusOption) ?>" <?= ($asset['status'] ?? '') === $statusOption ? 'selected' : '' ?>><?= htmlspecialchars($statusOption) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </td>
                                        <td class="table-actions">
                                            <button class="ghost-btn view-asset-btn" type="button" data-asset="<?= htmlspecialchars($assetPayload, ENT_QUOTES, 'UTF-8') ?>">View</button>
                                            <a class="danger-btn" href="?delete=<?= (int)$asset['id'] ?>" onclick="return confirm('Are you sure you want to delete this equipment?');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="equipment-form-panel" class="tab-panel">
                <div class="section-title section-gap">
                    <h3><?= $editAsset ? 'Edit Equipment' : 'Add Equipment' ?></h3>
                    <span class="muted"><?= $editAsset ? 'Update the selected asset and checklist values' : 'Enter equipment details and select accessories' ?></span>
                </div>
                <form method="post" class="form-grid form-grid-2">
                    <input type="hidden" name="add_asset" value="1">
                    <input type="hidden" name="edit_asset_id" value="<?= htmlspecialchars($editAsset['id'] ?? '') ?>">

                    <div class="form-full">
                        <label class="field-label">EMPLOYEE NAME *</label>
                        <input class="input-field" type="text" name="employee_name" placeholder="Employee name" required value="<?= htmlspecialchars($editAsset['assigned_employee'] ?? '') ?>">
                    </div>

                    <div class="form-full">
                        <label class="field-label">SPECS *</label>
                        <input class="input-field" type="text" name="specs" placeholder="Equipment specifications" required value="<?= htmlspecialchars($editAsset['specifications'] ?? '') ?>">
                    </div>

                    <div class="form-full">
                        <label class="field-label">DEVICE TYPE *</label>
                        <select class="select-field" name="device_type" id="device_type" required>
                            <option value="desktop" <?= ($selectedDeviceType === 'desktop') ? 'selected' : '' ?>>DESKTOP</option>
                            <option value="laptop" <?= ($selectedDeviceType === 'laptop') ? 'selected' : '' ?>>LAPTOP</option>
                            <option value="phone" <?= ($selectedDeviceType === 'phone') ? 'selected' : '' ?>>PHONE</option>
                        </select>
                    </div>

                    <div class="device-specific-field" <?= $selectedDeviceType === 'desktop' ? '' : 'hidden' ?>>
                        <label class="field-label">MONITOR *</label>
                        <input class="input-field" type="text" name="monitor" placeholder="Monitor details" <?= $selectedDeviceType === 'desktop' ? 'required' : '' ?> value="<?= htmlspecialchars($equipmentChecklist['Monitor'] ?? '') ?>">
                    </div>

                    <div class="device-specific-field" <?= $selectedDeviceType === 'desktop' ? '' : 'hidden' ?>>
                        <label class="field-label">KEYBOARD *</label>
                        <input class="input-field" type="text" name="keyboard" placeholder="Keyboard details" <?= $selectedDeviceType === 'desktop' ? 'required' : '' ?> value="<?= htmlspecialchars($equipmentChecklist['Keyboard'] ?? '') ?>">
                    </div>

                    <div class="device-specific-field" <?= $selectedDeviceType === 'desktop' ? '' : 'hidden' ?>>
                        <label class="field-label">MOUSE *</label>
                        <input class="input-field" type="text" name="mouse" placeholder="Mouse details" <?= $selectedDeviceType === 'desktop' ? 'required' : '' ?> value="<?= htmlspecialchars($equipmentChecklist['Mouse'] ?? '') ?>">
                    </div>

                    <div>
                        <label class="field-label">BRAND *</label>
                        <input class="input-field" type="text" name="brand" placeholder="Brand" required value="<?= htmlspecialchars($editAsset['brand'] ?? '') ?>">
                    </div>

                    <div>
                        <label class="field-label">SERIAL NUMBER *</label>
                        <input class="input-field" type="text" name="serial" placeholder="Serial number" required value="<?= htmlspecialchars($editAsset['serial'] ?? '') ?>">
                    </div>

                    <div>
                        <label class="field-label">MODEL *</label>
                        <input class="input-field" type="text" name="model" placeholder="Model" required value="<?= htmlspecialchars($editAsset['model'] ?? '') ?>">
                    </div>

                    <div>
                        <label class="field-label">COMPANY *</label>
                        <select class="select-field" name="company" required>
                            <option value="">-- Select Company --</option>
                            <option value="HBP" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'HBP') ? 'selected' : '' ?>>HBP</option>
                            <option value="CMI" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'CMI') ? 'selected' : '' ?>>CMI</option>
                            <option value="BCP" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'BCP') ? 'selected' : '' ?>>BCP</option>
                            <option value="HPC" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'HPC') ? 'selected' : '' ?>>HPC</option>
                            <option value="BBAKE" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'BBAKE') ? 'selected' : '' ?>>BBAKE</option>
                            <option value="JFS" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'JFS') ? 'selected' : '' ?>>JFS</option>
                            <option value="PC" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'PC') ? 'selected' : '' ?>>PC</option>
                            <option value="SC" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'SC') ? 'selected' : '' ?>>SC</option>
                            <option value="GC" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'GC') ? 'selected' : '' ?>>GC</option>
                            <option value="CMI-HASE" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'CMI-HASE') ? 'selected' : '' ?>>CMI-HASE</option>
                            <option value="SPM" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'SPM') ? 'selected' : '' ?>>SPM</option>
                            <option value="JDS" <?= (isset($editAsset['brand']) && $editAsset['brand'] === 'JDS') ? 'selected' : '' ?>>JDS</option>
                        </select>
                    </div>

                    <div>
                        <label class="field-label">DEPARTMENT *</label>
                        <select class="select-field" name="department" required>
                            <option value="">-- Select Department --</option>
                            <option value="SALES" <?= (isset($editAsset['department']) && $editAsset['department'] === 'SALES') ? 'selected' : '' ?>>SALES</option>
                            <option value="PURCHASING" <?= (isset($editAsset['department']) && $editAsset['department'] === 'PURCHASING') ? 'selected' : '' ?>>PURCHASING</option>
                            <option value="INVENTORY" <?= (isset($editAsset['department']) && $editAsset['department'] === 'INVENTORY') ? 'selected' : '' ?>>INVENTORY</option>
                            <option value="IT" <?= (isset($editAsset['department']) && $editAsset['department'] === 'IT') ? 'selected' : '' ?>>IT</option>
                            <option value="HR" <?= (isset($editAsset['department']) && $editAsset['department'] === 'HR') ? 'selected' : '' ?>>HR</option>
                            <option value="ENGINEERING" <?= (isset($editAsset['department']) && $editAsset['department'] === 'ENGINEERING') ? 'selected' : '' ?>>ENGINEERING</option>
                            <option value="MARKETING" <?= (isset($editAsset['department']) && $editAsset['department'] === 'MARKETING') ? 'selected' : '' ?>>MARKETING</option>
                            <option value="ACCOUNTING" <?= (isset($editAsset['department']) && $editAsset['department'] === 'ACCOUNTING') ? 'selected' : '' ?>>ACCOUNTING</option>
                            <option value="CONSULTANT" <?= (isset($editAsset['department']) && $editAsset['department'] === 'CONSULTANT') ? 'selected' : '' ?>>CONSULTANT</option>
                            <option value="GA" <?= (isset($editAsset['department']) && $editAsset['department'] === 'GA') ? 'selected' : '' ?>>GA</option>
                        </select>
                    </div>

                    <div class="form-full form-divider">
                        <div class="section-label">Equipment Availability</div>
                    </div>

                    <div>
                        <label class="field-label">HEADSET</label>
                        <select class="select-field" name="headset">
                            <option value="✗" <?= (isset($equipmentChecklist['Headset']) && $equipmentChecklist['Headset'] === '✗') ? 'selected' : '' ?>>✗ Not Available</option>
                            <option value="✓" <?= (isset($equipmentChecklist['Headset']) && $equipmentChecklist['Headset'] === '✓') ? 'selected' : '' ?>>✓ Available</option>
                        </select>
                    </div>

                    <div>
                        <label class="field-label">CAMERA</label>
                        <select class="select-field" name="camera">
                            <option value="✗" <?= (isset($equipmentChecklist['Camera']) && $equipmentChecklist['Camera'] === '✗') ? 'selected' : '' ?>>✗ Not Available</option>
                            <option value="✓" <?= (isset($equipmentChecklist['Camera']) && $equipmentChecklist['Camera'] === '✓') ? 'selected' : '' ?>>✓ Available</option>
                        </select>
                    </div>

                    <div>
                        <label class="field-label">UPS / AVR</label>
                        <select class="select-field" name="ups_avr">
                            <option value="✗" <?= (isset($equipmentChecklist['UPS/AVR']) && $equipmentChecklist['UPS/AVR'] === '✗') ? 'selected' : '' ?>>✗ Not Available</option>
                            <option value="✓" <?= (isset($equipmentChecklist['UPS/AVR']) && $equipmentChecklist['UPS/AVR'] === '✓') ? 'selected' : '' ?>>✓ Available</option>
                        </select>
                    </div>

                    <div>
                        <label class="field-label">CPU RACK</label>
                        <select class="select-field" name="cpu_rack">
                            <option value="✗" <?= (isset($equipmentChecklist['CPU Rack']) && $equipmentChecklist['CPU Rack'] === '✗') ? 'selected' : '' ?>>✗ Not Available</option>
                            <option value="✓" <?= (isset($equipmentChecklist['CPU Rack']) && $equipmentChecklist['CPU Rack'] === '✓') ? 'selected' : '' ?>>✓ Available</option>
                        </select>
                    </div>

                    <div>
                        <label class="field-label">WIFI DONGLE</label>
                        <select class="select-field" name="wifi_dongle">
                            <option value="✗" <?= (isset($equipmentChecklist['WiFi Dongle']) && $equipmentChecklist['WiFi Dongle'] === '✗') ? 'selected' : '' ?>>✗ Not Available</option>
                            <option value="✓" <?= (isset($equipmentChecklist['WiFi Dongle']) && $equipmentChecklist['WiFi Dongle'] === '✓') ? 'selected' : '' ?>>✓ Available</option>
                        </select>
                    </div>

                    <div class="form-actions form-full">
                        <button class="btn" type="submit"><?= $editAsset ? 'Update Equipment' : 'Add Equipment' ?></button>
                        <button class="ghost-btn" type="reset">Clear Form</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card page-section section-gap" id="maintenance">
            <div class="section-title">
                <h3>Maintenance & Warranty</h3>
                <span class="muted">Complaints / tickets and assets currently reported for repair or damage</span>
            </div>
            <?php
            $openTickets = [];
            $ticketActive = 0;
            try {
                [$openTickets] = tk_search(['status' => 'active'], 1, 10);
                $tc = tk_counts();
                $ticketActive = $tc['Open'] + $tc['In Progress'] + $tc['On Hold'];
            } catch (Throwable $e) {}
            ?>
            <div class="card section-block" style="margin-bottom:16px">
                <div class="section-title" style="margin-bottom:12px">
                    <h3 class="subheading">Open complaints / tickets (<?= (int)$ticketActive ?>)</h3>
                    <span class="muted"><a href="tickets.php">View all</a> · <a href="ticket_new.php">+ New ticket</a> · <a href="ticket_track.php">Track</a></span>
                </div>
                <div class="list">
                    <?php if (!$openTickets): ?>
                        <div class="list-item"><span class="muted">No open tickets.</span></div>
                    <?php else: foreach ($openTickets as $tk): ?>
                        <div class="list-item">
                            <div>
                                <strong><a href="ticket_view.php?id=<?= (int)$tk['id'] ?>"><?= h($tk['ticket_no']) ?></a></strong> — <?= h($tk['title']) ?><br>
                                <span class="muted"><?= h($tk['requester_name']) ?><?= $tk['asset_label'] ? ' · ' . h($tk['asset_label']) : '' ?> · <?= h(tk_name($tk['assigned_to'])) ?></span>
                            </div>
                            <strong><?= h($tk['priority']) ?> · <?= h($tk['status']) ?></strong>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <?php
            // Tickets linked to each maintenance asset (by asset id or by asset name in the ticket)
            $assetTickets = [];
            try {
                $recentLinked = get_db()->query("SELECT id, ticket_no, title, status, priority, asset_row_id, asset_label FROM tickets WHERE asset_row_id IS NOT NULL OR asset_label IS NOT NULL ORDER BY created_at DESC LIMIT 300")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($maintenanceAssets as $k => $ma) {
                    foreach ($recentLinked as $t) {
                        $byId = (int)$t['asset_row_id'] > 0 && (int)$t['asset_row_id'] === (int)$ma['id'];
                        $byName = strlen((string)$ma['asset_id']) >= 3 && stripos((string)$t['asset_label'], (string)$ma['asset_id']) !== false;
                        if ($byId || $byName) $assetTickets[$k][] = $t;
                    }
                }
            } catch (Throwable $e) {}
            ?>
            <div class="list">
                <?php if (empty($maintenanceAssets)): ?>
                    <div class="list-item">
                        <span class="muted">No damaged or in-repair assets currently require action.</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($maintenanceAssets as $k => $asset): ?>
                        <div class="maintenance-item">
                            <div>
                                <strong><?= htmlspecialchars($asset['asset_id'] ?? '') ?></strong><br>
                                <span class="muted">Status: <?= htmlspecialchars($asset['status'] ?? '') ?></span>
                            </div>
                            <div class="meta-grid">
                                <div class="meta-row">
                                    <span class="meta-label">Responsible</span>
                                    <strong><?= htmlspecialchars($asset['assigned_employee'] ?: 'Unassigned') ?></strong>
                                </div>
                                <div class="meta-row">
                                    <span class="meta-label">Department</span>
                                    <strong><?= htmlspecialchars($asset['department'] ?: 'N/A') ?></strong>
                                </div>
                                <div class="meta-row">
                                    <span class="meta-label">Reported / Updated</span>
                                    <strong><?= htmlspecialchars($asset['updated_at'] ?: 'N/A') ?></strong>
                                </div>
                            </div>
                            <div class="asset-tickets" style="flex-basis:100%;width:100%;margin-top:12px;">
                                <?php if (!empty($assetTickets[$k])): foreach ($assetTickets[$k] as $t): ?>
                                    <div class="list-item" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                                        <div>
                                            <strong><?= htmlspecialchars($t['ticket_no']) ?></strong> — <?= htmlspecialchars($t['title']) ?><br>
                                            <span class="muted">Ticket status: <?= htmlspecialchars($t['status']) ?> · Priority: <?= htmlspecialchars($t['priority']) ?></span>
                                        </div>
                                        <a class="btn" href="ticket_view.php?id=<?= (int)$t['id'] ?>">Edit ticket / update progress</a>
                                    </div>
                                <?php endforeach; else: ?>
                                    <div class="list-item">
                                        <span class="muted">No ticket linked to this asset yet.</span>
                                        <a class="btn" href="ticket_new.php">+ Create ticket</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="card page-section section-gap" id="reports">
            <div class="section-title">
                <h3>Reports & Insights</h3>
                <span class="muted">Inventory status summary</span>
            </div>
            <div class="stats-grid">
                <div class="mini-card">
                    <strong><?= number_format($reportStats['available_assets']) ?></strong>
                    <span>Total Available Assets</span>
                </div>
                <div class="mini-card">
                    <strong><?= number_format($reportStats['damaged_assets']) ?></strong>
                    <span>Total Damaged Assets</span>
                </div>
                <div class="mini-card">
                    <strong><?= number_format($reportStats['available_pcs']) ?></strong>
                    <span>Available PCs</span>
                </div>
            </div>
            <div class="card section-block report-card">
                <div class="section-title" style="margin-bottom:14px;">
                    <h3 class="subheading">Inventory snapshot</h3>
                    <span class="muted">Counts update automatically from current asset records</span>
                </div>
                <div class="list">
                    <div class="list-item"><span>Assets currently active</span><strong><?= number_format($reportStats['available_assets']) ?></strong></div>
                    <div class="list-item"><span>Assets currently damaged</span><strong><?= number_format($reportStats['damaged_assets']) ?></strong></div>
                    <div class="list-item"><span>Available PCs</span><strong><?= number_format($reportStats['available_pcs']) ?></strong></div>
                </div>
            </div>
            <div class="form-buttons">
                <a class="ghost-btn" href="dashboard_print.php" target="_blank" rel="noopener">Open Printable Report</a>
            </div>
        </section>

    </main>
</div>
<div class="asset-details-modal" id="assetDetailsModal" hidden>
    <div class="asset-details-backdrop" data-close-modal="true"></div>
    <div class="asset-details-panel" role="dialog" aria-modal="true" aria-labelledby="assetDetailsTitle">
        <div class="asset-details-header">
            <div>
                <p class="muted">Asset details</p>
                <h3 id="assetDetailsTitle">Asset Details</h3>
            </div>
            <div class="asset-details-actions">
                <a id="assetDetailsEditLink" class="btn" href="#">Edit</a>
                <button class="ghost-btn" type="button" data-close-modal="true">Close</button>
            </div>
        </div>
        <div id="assetDetailsContent" class="asset-details-content"></div>
    </div>
</div>
<script>
    const themeToggle = document.getElementById('themeToggle');
    const root = document.documentElement;
    const assetDetailsModal = document.getElementById('assetDetailsModal');
    const assetDetailsTitle = document.getElementById('assetDetailsTitle');
    const assetDetailsContent = document.getElementById('assetDetailsContent');
    const assetDetailsEditLink = document.getElementById('assetDetailsEditLink');

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));

    const closeAssetDetailsModal = () => {
        if (!assetDetailsModal) return;
        assetDetailsModal.classList.remove('open');
        assetDetailsModal.hidden = true;
        document.body.classList.remove('modal-open');
    };

    const openAssetDetailsModal = (asset) => {
        if (!assetDetailsModal || !assetDetailsTitle || !assetDetailsContent || !assetDetailsEditLink) return;

        assetDetailsTitle.textContent = asset.name || asset.asset_id || 'Asset Details';
        assetDetailsEditLink.href = `?edit=${asset.id || 0}#equipment-form-panel`;

        const details = [];
        const addDetail = (label, value) => {
            if (value === '' || value === null || value === undefined) {
                return;
            }
            details.push(`<div class="asset-detail-item"><strong>${escapeHtml(label)}</strong><div>${escapeHtml(value)}</div></div>`);
        };

        addDetail('Asset ID', asset.asset_id);
        addDetail('Employee', asset.name);
        addDetail('Specs', asset.specs);
        addDetail('Brand', asset.brand);
        addDetail('Serial Number', asset.serial);
        addDetail('Model', asset.model);
        addDetail('Company', asset.company);
        addDetail('Department', asset.department);
        addDetail('Status', asset.status);
        addDetail('Device Type', asset.device_type ? asset.device_type.charAt(0).toUpperCase() + asset.device_type.slice(1) : '');

        const notes = asset.notes && typeof asset.notes === 'object' ? asset.notes : {};
        const noteItems = Object.entries(notes).map(([label, value]) => `<li><strong>${escapeHtml(label)}:</strong> ${escapeHtml(value)}</li>`).join('');

        assetDetailsContent.innerHTML = `
            <div class="asset-details-grid">
                ${details.join('')}
            </div>
            <div class="asset-detail-item">
                <strong>Equipment Checklist</strong>
                ${noteItems ? `<ul class="asset-details-list">${noteItems}</ul>` : '<div class="muted">No checklist details available.</div>'}
            </div>
        `;

        assetDetailsModal.hidden = false;
        assetDetailsModal.classList.add('open');
        document.body.classList.add('modal-open');
    };

    document.querySelectorAll('.view-asset-btn').forEach((button) => {
        button.addEventListener('click', () => {
            try {
                const asset = JSON.parse(button.dataset.asset || '{}');
                openAssetDetailsModal(asset);
            } catch (e) {
                console.error('Unable to open asset details', e);
            }
        });
    });

    assetDetailsModal?.addEventListener('click', (event) => {
        if (event.target instanceof HTMLElement && event.target.dataset.closeModal === 'true') {
            closeAssetDetailsModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAssetDetailsModal();
        }
    });
    const sidebarToggle = document.getElementById('sidebarToggle');
    const brandToggle = document.querySelector('.brand-logo');
    const appShell = document.querySelector('.app-shell');

    const applyTheme = (theme) => {
        root.setAttribute('data-theme', theme);
        if (themeToggle) {
            themeToggle.textContent = theme === 'dark' ? '☀️ ' + (window.t ? window.t('Light mode') : 'Light mode') : '🌙 ' + (window.t ? window.t('Dark mode') : 'Dark mode');
        }
    };

    const storedTheme = localStorage.getItem('app-theme');
    const initialTheme = storedTheme || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    applyTheme(initialTheme);

    themeToggle?.addEventListener('click', () => {
        const current = root.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        applyTheme(next);
        localStorage.setItem('app-theme', next);
    });

    const updateSidebarToggle = () => {
        if (!sidebarToggle || !appShell) return;
        sidebarToggle.textContent = appShell.classList.contains('expanded') ? '⟨' : '☰';
    };

    const toggleSidebar = () => {
        appShell?.classList.toggle('expanded');
        updateSidebarToggle();
    };

    sidebarToggle?.addEventListener('click', toggleSidebar);

    updateSidebarToggle();

    const navItems = Array.from(document.querySelectorAll('.nav-item'));
    const sections = ['dashboard', 'assets', 'maintenance', 'reports', 'accountability', 'transmittal'];

    const setActiveNavItem = (id) => {
        navItems.forEach((item) => {
            item.classList.toggle('active', item.getAttribute('href') === `#${id}`);
        });
    };

    const showSection = (id) => {
        document.querySelectorAll('.page-section').forEach((section) => {
            section.classList.toggle('active', section.id === id);
        });
        // Import/Export CSV buttons only show on the Assets page.
        document.querySelectorAll('.assets-only-actions').forEach((el) => {
            el.style.display = id === 'assets' ? 'flex' : 'none';
        });
    };

    const importBtn = document.getElementById('importBtn');
    const importFile = document.getElementById('importFile');
    importBtn?.addEventListener('click', () => importFile?.click());
    importFile?.addEventListener('change', () => {
        if (importFile.files.length) {
            document.getElementById('importForm')?.submit();
        }
    });

    const activateAssetOverview = () => {
        const overviewButton = document.querySelector('.tab-btn[data-tab="overview-panel"]');
        const formButton = document.querySelector('.tab-btn[data-tab="equipment-form-panel"]');
        const overviewPanel = document.getElementById('overview-panel');
        const formPanel = document.getElementById('equipment-form-panel');

        if (overviewButton && formButton && overviewPanel && formPanel) {
            overviewButton.classList.add('active');
            formButton.classList.remove('active');
            overviewPanel.classList.add('active');
            formPanel.classList.remove('active');
        }
    };

    const activateEquipmentForm = () => {
        const overviewButton = document.querySelector('.tab-btn[data-tab="overview-panel"]');
        const formButton = document.querySelector('.tab-btn[data-tab="equipment-form-panel"]');
        const overviewPanel = document.getElementById('overview-panel');
        const formPanel = document.getElementById('equipment-form-panel');

        if (overviewButton && formButton && overviewPanel && formPanel) {
            overviewButton.classList.remove('active');
            formButton.classList.add('active');
            overviewPanel.classList.remove('active');
            formPanel.classList.add('active');
        }
    };

    const toggleDeviceSpecificFields = () => {
        const deviceTypeSelect = document.getElementById('device_type');
        const deviceFields = document.querySelectorAll('.device-specific-field');
        if (!deviceTypeSelect) return;

        const isDesktop = deviceTypeSelect.value === 'desktop';
        deviceFields.forEach((field) => {
            field.hidden = !isDesktop;
            field.querySelectorAll('input, select').forEach((el) => {
                if (el.name === 'monitor' || el.name === 'keyboard' || el.name === 'mouse') {
                    el.required = isDesktop;
                }
            });
        });
    };

    const clearEquipmentForm = () => {
        const form = document.querySelector('#equipment-form-panel form');
        if (!form) return;

        form.querySelectorAll('input, select, textarea').forEach((el) => {
            if (el.name === 'add_asset') {
                return;
            }
            if (el.name === 'edit_asset_id') {
                el.value = '';
                return;
            }
            if (el.tagName === 'INPUT') {
                if (el.type === 'checkbox' || el.type === 'radio') {
                    el.checked = false;
                } else {
                    el.value = '';
                }
            }
            if (el.tagName === 'SELECT') {
                el.selectedIndex = 0;
            }
            if (el.tagName === 'TEXTAREA') {
                el.value = '';
            }
        });

        const heading = document.querySelector('#equipment-form-panel .section-title h3');
        const subtitle = document.querySelector('#equipment-form-panel .section-title span');
        const submitButton = document.querySelector('#equipment-form-panel button[type="submit"]');
        if (heading) heading.textContent = 'Add Equipment';
        if (subtitle) subtitle.textContent = 'Enter equipment details and select accessories';
        if (submitButton) submitButton.textContent = 'Add Equipment';

        toggleDeviceSpecificFields();

        if (window.history.replaceState) {
            const url = new URL(window.location);
            url.searchParams.delete('edit');
            window.history.replaceState(null, '', url.pathname + url.search + url.hash);
        }
    };

    document.getElementById('device_type')?.addEventListener('change', toggleDeviceSpecificFields);
    toggleDeviceSpecificFields();

    const initializePage = () => {
        const params = new URLSearchParams(window.location.search);
        const hash = window.location.hash;

        if (params.has('edit')) {
            showSection('assets');
            setActiveNavItem('assets');
            activateEquipmentForm();
            return;
        }

        if (params.has('transmittal_edit')) {
            showSection('transmittal');
            setActiveNavItem('transmittal');
            return;
        }

        if (hash && sections.includes(hash.substring(1))) {
            showSection(hash.substring(1));
            setActiveNavItem(hash.substring(1));
            if (hash.substring(1) === 'assets') {
                activateAssetOverview();
            }
            return;
        }

        activateAssetOverview();
        setActiveNavItem('dashboard');
        showSection('dashboard');
    };

    initializePage();

    navItems.forEach((item) => {
        item.addEventListener('click', (event) => {
            const href = item.getAttribute('href') || '';
            // Links to other pages (Tickets, Account, IT Accounts, ITARP) must load normally.
            // Only the in-page links (#dashboard, #maintenance, ...) switch sections here.
            if (!href.startsWith('#')) {
                return;
            }
            const targetId = href.substring(1);
            if (!targetId) {
                return;
            }

            event.preventDefault();
            setActiveNavItem(targetId);
            showSection(targetId);

            if (targetId === 'assets') {
                activateAssetOverview();
            }
        });
    });

    document.querySelectorAll('.tab-btn').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach((tab) => tab.classList.remove('active'));
            document.querySelectorAll('.tab-panel').forEach((panel) => panel.classList.remove('active'));
            button.classList.add('active');
            const target = document.getElementById(button.dataset.tab);
            if (target) {
                target.classList.add('active');
            }

            if (button.dataset.tab === 'equipment-form-panel') {
                clearEquipmentForm();
            }
        });
    });

    document.getElementById('add-accountability-row')?.addEventListener('click', () => {
        const table = document.querySelector('.accountability-items-table');
        if (!table) {
            return;
        }
        const lastRow = table.querySelector('.accountability-item-row:last-child');
        if (!lastRow) {
            return;
        }
        const clone = lastRow.cloneNode(true);
        clone.querySelectorAll('input, select').forEach((field) => {
            if (field.tagName === 'SELECT') {
                field.selectedIndex = 0;
                field.value = '';
            } else {
                field.value = '';
            }
        });
        lastRow.insertAdjacentElement('afterend', clone);
    });
</script>
<?php require_once __DIR__ . '/i18n.php'; echo i18n_apply(); ?>
</body>
</html>
