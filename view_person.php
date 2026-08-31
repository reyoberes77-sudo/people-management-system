<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: people.php');
    exit;
}

/* GET PERSON */
$stmt = $db->prepare("
    SELECT *
    FROM people
    WHERE id = :id
");

$stmt->execute([
    ':id' => $id
]);

$person = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$person) {
    die("Person not found.");
}

/* GET RELEASE HISTORY */
$stmt = $db->prepare("
    SELECT *
    FROM release_records
    WHERE person_id = :person_id
    ORDER BY date_released DESC, id DESC
");

$stmt->execute([
    ':person_id' => $id
]);

$releases = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* SUMMARY */
$totalReleases = count($releases);

$totalAmount = 0;

foreach ($releases as $release) {
    $totalAmount += (float)$release['amount'];
}

/* ADDRESS */
$fullAddress = implode(', ', array_filter([
    $person['purok'] ?? '',
    $person['barangay'] ?? '',
    $person['municipality'] ?? '',
    $person['province'] ?? ''
]));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Person · View</title>
    <!-- Font & icon libraries for a polished look -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f5f7fb;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ----- modern header with glassmorphism ----- */
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            border-bottom: 1px solid rgba(255,255,255,0.06);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .header-left i {
            font-size: 28px;
            color: #94a3b8;
            background: rgba(255,255,255,0.08);
            padding: 10px;
            border-radius: 14px;
            transition: 0.2s;
        }

        .header-left h2 {
            font-weight: 600;
            font-size: 24px;
            letter-spacing: -0.3px;
            background: linear-gradient(to right, #f0f9ff, #b8d4f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .user-badge {
            background: rgba(255,255,255,0.08);
            padding: 8px 18px 8px 16px;
            border-radius: 40px;
            display: flex;
            align-items: center;
            gap: 10px;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255,255,255,0.06);
        }

        .user-badge i {
            font-size: 16px;
            color: #94a3b8;
        }

        .user-badge span {
            font-weight: 500;
            font-size: 14px;
            color: #e2e8f0;
        }

        .logout-btn {
            background: #b91c1c;
            color: white;
            text-decoration: none;
            padding: 8px 18px;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(185, 28, 28, 0.4);
        }

        /* ----- container ----- */
        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 32px 40px;
            width: 100%;
            flex: 1;
        }

        /* ----- top bar ----- */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 28px;
        }

        .top-bar h2 {
            font-size: 26px;
            font-weight: 600;
            letter-spacing: -0.4px;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .top-bar h2 i {
            color: #3b82f6;
            font-size: 28px;
        }

        .action-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background: white;
            border-radius: 60px;
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            transition: all 0.2s;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
        }

        .btn i {
            font-size: 16px;
        }

        .btn-primary {
            background: #0f172a;
            color: white;
            border: none;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.15);
        }

        .btn-primary:hover {
            background: #1e293b;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.2);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #cbd5e1;
        }

        .btn-outline:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }

        .btn-edit {
            background: #1e3a8a;
            color: white;
            border: none;
        }

        .btn-edit:hover {
            background: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(30, 58, 138, 0.25);
        }

        /* ----- person card (glass) ----- */
        .person-card {
            background: white;
            border-radius: 28px;
            padding: 28px 32px;
            margin-bottom: 28px;
            box-shadow: 0 12px 40px rgba(0,0,0,0.04);
            border: 1px solid #edf2f7;
        }

        .person-card h3 {
            font-size: 18px;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .person-card h3 i {
            color: #3b82f6;
        }

        .person-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 22px 28px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .info-item .label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
        }

        .info-item .value {
            font-size: 16px;
            font-weight: 500;
            color: #0f172a;
            padding: 4px 0 2px 0;
            border-bottom: 1px dashed #e9edf2;
        }

        .info-item .value i {
            color: #94a3b8;
            margin-right: 8px;
            font-size: 14px;
        }

        .full-address {
            grid-column: 1 / -1;
        }

        /* ----- summary stats (cards) ----- */
        .summary-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            padding: 20px 28px;
            border-radius: 24px;
            flex: 1 1 180px;
            border: 1px solid #edf2f7;
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
            transition: 0.2s;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .stat-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            background: #f1f5f9;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f172a;
            font-size: 22px;
        }

        .stat-content {
            display: flex;
            flex-direction: column;
        }

        .stat-content .stat-label {
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            letter-spacing: 0.2px;
        }

        .stat-content .stat-number {
            font-size: 26px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }

        .stat-number.positive {
            color: #0b5e42;
        }

        /* ----- table (history) ----- */
        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #0f172a;
        }

        .section-title i {
            color: #3b82f6;
        }

        .table-wrapper {
            background: white;
            border-radius: 28px;
            padding: 4px 0 0 0;
            box-shadow: 0 12px 40px rgba(0,0,0,0.04);
            border: 1px solid #edf2f7;
            overflow: hidden;
        }

        .table-scroll {
            overflow-x: auto;
            padding: 0 8px 8px 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            min-width: 600px;
        }

        th {
            text-align: left;
            padding: 18px 16px;
            background: #f8fafc;
            font-weight: 600;
            color: #334155;
            border-bottom: 1px solid #e9edf2;
            font-size: 13px;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #f0f4f8;
            vertical-align: middle;
            color: #1e293b;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: #fafcff;
        }

        .release-badge {
            background: #e6f7ef;
            color: #0b5e42;
            font-weight: 600;
            padding: 4px 14px;
            border-radius: 40px;
            display: inline-block;
            font-size: 14px;
        }

        .empty-row td {
            padding: 50px 20px;
            text-align: center;
            color: #64748b;
            font-size: 16px;
            background: #fafcff;
        }

        .empty-row i {
            font-size: 32px;
            opacity: 0.4;
            display: block;
            margin-bottom: 10px;
        }

        /* responsive */
        @media (max-width: 700px) {
            .header { padding: 16px 20px; }
            .container { padding: 20px 16px; }
            .person-card { padding: 20px; }
            .person-grid { grid-template-columns: 1fr; }
            .stat-card { flex: 1 1 100%; }
        }
    </style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="header-left">
        <i class="fas fa-id-card"></i>
        <h2>Person Details</h2>
    </div>
    <div class="header-right">
        <div class="user-badge">
            <i class="fas fa-user-circle"></i>
            <span><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></span>
        </div>
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="container">

    <!-- TOP BAR -->
    <div class="top-bar">
        <h2>
            <i class="fas fa-user"></i> 
            <?= htmlspecialchars(
                trim(
                    ($person['first_name'] ?? '') . ' ' .
                    ($person['middle_name'] ?? '') . ' ' .
                    ($person['last_name'] ?? '')
                )
            ) ?>
        </h2>
        <div class="action-group">
            <a href="people.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <a href="edit_person.php?id=<?= $person['id'] ?>" class="btn btn-edit">
                <i class="fas fa-pen"></i> Edit
            </a>
        </div>
    </div>

    <!-- PERSON INFORMATION CARD -->
    <div class="person-card">
        <h3><i class="fas fa-address-card"></i> Personal Information</h3>
        <div class="person-grid">
            <div class="info-item">
                <span class="label"><i class="fas fa-user-tag"></i> First name</span>
                <span class="value"><?= htmlspecialchars($person['first_name'] ?? '—') ?></span>
            </div>
            <div class="info-item">
                <span class="label"><i class="fas fa-user-tag"></i> Middle name</span>
                <span class="value"><?= htmlspecialchars($person['middle_name'] ?? '—') ?></span>
            </div>
            <div class="info-item">
                <span class="label"><i class="fas fa-user-tag"></i> Last name</span>
                <span class="value"><?= htmlspecialchars($person['last_name'] ?? '—') ?></span>
            </div>
          <div class="info-item">
    <span class="label"><i class="fas fa-calendar-alt"></i> Birthdate</span>
    <span class="value">
        <?= htmlspecialchars($person['birthdate'] ?? '—') ?>
    </span>
</div>
            <div class="info-item">
                <span class="label"><i class="fas fa-venus-mars"></i> Gender</span>
                <span class="value"><?= htmlspecialchars($person['gender'] ?? '—') ?></span>
            </div>
            <div class="info-item">
                <span class="label"><i class="fas fa-phone-alt"></i> Contact</span>
                <span class="value"><?= htmlspecialchars($person['contact_number'] ?? '—') ?></span>
            </div>
            <div class="info-item full-address">
                <span class="label"><i class="fas fa-map-pin"></i> Complete address</span>
                <span class="value"><?= htmlspecialchars($fullAddress ?: '—') ?></span>
            </div>
        </div>
    </div>

    <!-- SUMMARY STATS -->
    <div class="summary-stats">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-coins"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total releases</span>
                <span class="stat-number"><?= number_format($totalReleases) ?>x</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total amount released</span>
                <span class="stat-number positive">₱<?= number_format($totalAmount, 2) ?></span>
            </div>
        </div>
    </div>

    <!-- RELEASE HISTORY -->
    <div class="section-title">
        <i class="fas fa-history"></i> Release History
    </div>

    <div class="table-wrapper">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Release no.</th>
                        <th>Amount</th>
                        <th>Date released</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($totalReleases > 0): ?>
                        <?php foreach ($releases as $release): ?>
                            <tr>
                                <td><span class="release-badge">REL-<?= str_pad($release['id'], 4, '0', STR_PAD_LEFT) ?></span></td>
                                <td><strong>₱<?= number_format((float)$release['amount'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($release['date_released'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($release['remarks'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="4">
                                <i class="fas fa-inbox"></i>
                                No release records yet
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- subtle footer note -->
    <div style="margin-top: 24px; display: flex; justify-content: flex-end; font-size: 13px; color: #94a3b8; gap: 20px; padding: 0 6px;">
        <span><i class="far fa-clock"></i> record updated in real-time</span>
        <span><i class="fas fa-file-alt"></i> <?= $totalReleases ?> release(s)</span>
    </div>
</div>

</body>
</html>