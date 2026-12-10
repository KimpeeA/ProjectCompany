<?php
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$form = null;
if ($id > 0) {
    $pdo = pdo();
    $stmt = $pdo->prepare('SELECT id, company, return_date, employee_name, department_project, asset_tag, serial_number, item_description, model, category, asset_condition AS `condition`, return_reason, remarks, returned_by, received_by, created_at FROM asset_return_forms WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $form = $stmt->fetch();
}

if (!$form) {
    echo '<p>Asset return form not found.</p>';
    exit;
}

$companyCode = strtoupper(trim((string)($form['company'] ?? '')));
$companyProfiles = [
    'HBP' => ['logo' => 'images/HBP.png', 'name' => 'HBP'],
    'CMI' => ['logo' => 'images/CMI.png', 'name' => 'CMI'],
    'BCP' => ['logo' => 'images/BCP.png', 'name' => 'BCP'],
    'HPC' => ['logo' => 'images/HPC.png', 'name' => 'HPC'],
    'BDP' => ['logo' => 'images/BDP.png', 'name' => 'BDP'],
    'JDS' => ['logo' => 'images/JDS.png', 'name' => 'JDS'],
    'PC' => ['logo' => 'images/PC.png', 'name' => 'PC'],
    'GC' => ['logo' => 'images/GC.png', 'name' => 'GC'],
    'SPM' => ['logo' => 'images/SPM.png', 'name' => "ST. PAULINA'S MARKETING, INC."],
    'CMI-HASE' => ['logo' => 'images/CMI-HASE.png', 'name' => 'CMI-HASE'],
];
$companyProfile = $companyProfiles[$companyCode] ?? ['logo' => 'images/BCP.png', 'name' => ($companyCode !== '' ? $companyCode : 'BESTCHOICE PACKAGING INC.')];
$logoFile = file_exists(__DIR__ . '/' . $companyProfile['logo']) ? $companyProfile['logo'] : (file_exists(__DIR__ . '/images/BCP_transparent.png') ? 'images/BCP_transparent.png' : 'images/BCP.png');
$watermarkFile = file_exists(__DIR__ . '/' . $companyProfile['logo']) ? $companyProfile['logo'] : (file_exists(__DIR__ . '/images/BCP_transparent.png') ? 'images/BCP_transparent.png' : 'images/BCP.png');
$companyName = $companyProfile['name'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>AIX – Asset Return Form – IT Asset Monitoring Management</title>
    <style>
        :root {
            color-scheme: dark;
            --paper-bg: #ffffff;
            --paper-text: #111111;
            --paper-muted: #444444;
            --paper-border: #111111;
            --paper-accent: #2f8a1f;
            --paper-shadow: 0 14px 36px rgba(0,0,0,0.10);
        }
        [data-theme="light"] {
            color-scheme: light;
            --paper-bg: #f7fbff;
            --paper-text: #10233c;
            --paper-muted: #56728e;
            --paper-border: #cfe2f4;
            --paper-accent: #1d7ed6;
            --paper-shadow: 0 16px 44px rgba(29,126,214,0.12);
        }
        @page { size: A4; margin: 18mm; }
        body { font-family: "Times New Roman", Georgia, serif; margin:0; background: linear-gradient(180deg, #07111f 0%, #0d1a2c 100%); color: var(--paper-text); font-size:13px; }
        [data-theme="light"] body { background: linear-gradient(180deg, #f4fbff 0%, #eaf6ff 100%); }
        .paper { width:210mm; max-width:190mm; min-height:297mm; padding:12mm; box-sizing:border-box; position:relative; margin:0 auto; background: var(--paper-bg); color: var(--paper-text); box-shadow: var(--paper-shadow); border:1px solid var(--paper-border); }
        .logo { display:flex; flex-direction:row; flex-wrap:wrap; align-items:center; gap:14px; justify-content:center; margin-bottom:2px; margin-top:-4px; margin-left:0; max-width:100%; text-align:left; }
        .logo img { height:130px; width:auto; background:transparent; display:block; }
        .logo-text { font-weight:800; font-size:20px; line-height:1.2; color: var(--paper-text); max-width:70%; text-align:left; }
        h1 { text-align:center; font-size:22px; margin:4px 0 8px; letter-spacing:1px; }
        .header-right { position:absolute; right:12mm; top:12mm; text-align:right; font-size:12px; font-weight:700; }
        .subtitle { text-align:center; font-size:12px; margin-bottom:8px; }
        .meta { display:flex; gap:12px; justify-content:space-between; margin-bottom:10px; font-size:13px; }
        .meta .left, .meta .right { width:48%; }
        .form-table { width:100%; border-collapse:collapse; margin-bottom:10px; font-size:13px; table-layout:fixed; }
        .form-table th, .form-table td { border:1px solid #111; padding:10px 12px; vertical-align:top; overflow-wrap:anywhere; word-break:break-word; }
        .form-table th { background:#f3f6e8; font-weight:700; }
        .form-table tbody tr td { min-height:38px; height:auto; }
        .notes { margin-top:6px; font-size:12px; }
        .sign-row { display:flex; gap:12px; margin-top:18px; }
        .sign { flex:1; text-align:center; }
        .sign .line { border-bottom:1px solid #111; margin:34px 12px 6px; height:1px; }
        .small { font-size:11px; color:#444; }
        .watermark { position:absolute; left:50%; top:46%; width:84%; transform:translate(-50%,-50%); opacity:0.08; pointer-events:none; }
        .print-bar { display:flex; justify-content:center; gap:12px; margin:24px auto 36px; max-width:210mm; }
        .print-bar a, .print-bar button { padding:10px 20px; border-radius:999px; border:0; font:700 14px Arial, sans-serif; text-decoration:none; cursor:pointer; }
        .print-back { background:#e8edf5; color:#1f2d3d; }
        .print-go { background:#2f8a1f; color:#fff; }
        @media print { .print-bar { display:none !important; } }
    </style>
</head>
<body>
    <div class="paper">
        <img src="<?= htmlspecialchars($watermarkFile) ?>" class="watermark" alt="watermark">
        <div class="header-right">AIX – Asset Return Form – IT Asset Monitoring Management</div>
        <div class="logo">
            <img src="<?= htmlspecialchars($logoFile) ?>" alt="<?= htmlspecialchars($companyName) ?>">
            <div class="logo-text"><?= htmlspecialchars($companyName) ?></div>
        </div>
        <h1>ASSET RETURN FORM</h1>
        <div class="subtitle">This form records equipment returned by an employee or end user.</div>

        <div class="meta">
            <div class="left">
                <div><strong>Employee:</strong> <?= htmlspecialchars((string)($form['employee_name'] ?? '')) ?></div>
                <div><strong>Department/Project:</strong> <?= htmlspecialchars((string)($form['department_project'] ?? '')) ?></div>
            </div>
            <div class="right">
                <div><strong>Company:</strong> <?= htmlspecialchars((string)($form['company'] ?? '')) ?></div>
                <div><strong>Date Returned:</strong> <?= htmlspecialchars((string)($form['return_date'] ?? '')) ?></div>
            </div>
        </div>

        <table class="form-table">
            <thead>
                <tr>
                    <th style="width:24%">ITEM DESCRIPTION</th>
                    <th style="width:16%">ASSET TAG</th>
                    <th style="width:16%">SERIAL NUMBER</th>
                    <th style="width:16%">MODEL</th>
                    <th style="width:12%">CATEGORY</th>
                    <th style="width:16%">CONDITION</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= htmlspecialchars((string)($form['item_description'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($form['asset_tag'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($form['serial_number'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($form['model'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($form['category'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($form['condition'] ?? '')) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="notes">
            <strong>Reason for Return:</strong>
            <div><?= nl2br(htmlspecialchars((string)($form['return_reason'] ?? ''))) ?></div>
        </div>

        <div class="notes" style="margin-top:8px;">
            <strong>Remarks:</strong>
            <div><?= nl2br(htmlspecialchars((string)($form['remarks'] ?? ''))) ?></div>
        </div>

        <div class="notes" style="margin-top:10px; border-top:1px solid #ddd; padding-top:8px;">
            <strong>RETURN CERTIFICATION</strong>
            <div style="margin-top:6px;">This form confirms the return of the listed equipment and the transfer of responsibility from the employee to the receiving department or representative. All returned items are to be verified and recorded accordingly.</div>
        </div>

        <div class="sign-row">
            <div class="sign">
                <div class="line"></div>
                <div><strong>Returned By</strong></div>
                <div class="small"><?= htmlspecialchars((string)($form['returned_by'] ?? '')) ?></div>
            </div>
            <div class="sign">
                <div class="line"></div>
                <div><strong>Received By</strong></div>
                <div class="small"><?= htmlspecialchars((string)($form['received_by'] ?? '')) ?></div>
            </div>
        </div>
    </div>
<div class="print-bar">
    <a class="print-back" href="asset_return_list.php">← Back to list</a>
    <?= i18n_selector() ?>
    <button type="button" class="print-go" onclick="window.print()">Print</button>
</div>
<?php require_once __DIR__ . '/i18n.php'; echo i18n_apply(); ?>
</body>
</html>
