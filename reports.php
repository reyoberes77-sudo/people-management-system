<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';

/* TOTAL PEOPLE */
$totalPeople = $db->query("
    SELECT COUNT(*) FROM people
")->fetchColumn();

/* TOTAL RELEASES */
$totalReleases = $db->query("
    SELECT COUNT(*) FROM release_records
")->fetchColumn();

/* TOTAL AMOUNT */
$totalAmount = $db->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM release_records
")->fetchColumn();

/* RELEASE HISTORY */
$stmt = $db->query("
    SELECT
        release_records.id,
        release_records.amount,
        release_records.date_released,
        release_records.remarks,
        people.first_name,
        people.middle_name,
        people.last_name
    FROM release_records
    INNER JOIN people
        ON people.id = release_records.person_id
    ORDER BY release_records.date_released DESC,
             release_records.id DESC
");

$releases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Reports · Dashboard</title>
    <!-- Google Font & Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f4f7fc;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image: radial-gradient(circle at 10% 20%, rgba(37, 99, 235, 0.02) 0%, transparent 50%);
        }

        /* ----- modern header ----- */
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 18px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .header-left i {
            font-size: 28px;
            color: #94a3b8;
            background: rgba(255, 255, 255, 0.08);
            padding: 10px;
            border-radius: 14px;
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
            background: rgba(255, 255, 255, 0.08);
            padding: 8px 18px 8px 16px;
            border-radius: 40px;
            display: flex;
            align-items: center;
            gap: 10px;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.06);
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
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: scale(1.02);
            box-shadow: 0 4px 12px rgba(185, 28, 28, 0.4);
        }

        /* ----- container ----- */
        .container {
            max-width: 1360px;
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
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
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

        /* ----- summary cards (glassmorphism) ----- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 24px 28px;
            border-radius: 28px;
            border: 1px solid #edf2f7;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.03);
            transition: 0.25s ease;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .stat-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.06);
            transform: translateY(-2px);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            background: #f1f5f9;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #0f172a;
            flex-shrink: 0;
        }

        .stat-icon.blue {
            background: #eff6ff;
            color: #2563eb;
        }

        .stat-icon.green {
            background: #ecfdf5;
            color: #0b5e42;
        }

        .stat-icon.purple {
            background: #f5f3ff;
            color: #7c3aed;
        }

        .stat-content {
            display: flex;
            flex-direction: column;
        }

        .stat-label {
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            letter-spacing: 0.2px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.2;
        }

        .stat-number.positive {
            color: #0b5e42;
        }

        /* ----- table section ----- */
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
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.04);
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
            min-width: 700px;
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
            font-size: 13px;
        }

        .amount-badge {
            font-weight: 700;
            color: #0f172a;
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
            opacity: 0.3;
            display: block;
            margin-bottom: 10px;
        }

        /* responsive */
        @media (max-width: 700px) {
            .header {
                padding: 16px 20px;
            }
            .container {
                padding: 20px 16px;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .stat-card {
                padding: 18px 22px;
            }
            .top-bar h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="header-left">
        <i class="fas fa-chart-pie"></i>
        <h2>Reports</h2>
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
            <i class="fas fa-flag"></i> Complete Report
        </h2>
        <a href="dashboard.php" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Dashboard
        </a>
    </div>

    <!-- SUMMARY CARDS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total People</span>
                <span class="stat-number"><?= number_format($totalPeople) ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-hand-holding-usd"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total Releases</span>
                <span class="stat-number"><?= number_format($totalReleases) ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple"><i class="fas fa-coins"></i></div>
            <div class="stat-content">
                <span class="stat-label">Total Amount Released</span>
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
                        <th>Release No.</th>
                        <th>Person</th>
                        <th>Amount</th>
                        <th>Date Released</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($releases) > 0): ?>
                        <?php foreach ($releases as $release): ?>
                            <tr>
                                <td><span class="release-badge">REL-<?= str_pad($release['id'], 4, '0', STR_PAD_LEFT) ?></span></td>
                                <td>
                                    <?= htmlspecialchars(
                                        trim(
                                            ($release['first_name'] ?? '') . ' ' .
                                            ($release['middle_name'] ?? '') . ' ' .
                                            ($release['last_name'] ?? '')
                                        )
                                    ) ?>
                                </td>
                                <td class="amount-badge">₱<?= number_format((float)$release['amount'], 2) ?></td>
                                <td><?= htmlspecialchars($release['date_released'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($release['remarks'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="5">
                                <i class="fas fa-inbox"></i>
                                No release records found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- subtle footer -->
    <div style="margin-top: 24px; display: flex; justify-content: flex-end; font-size: 13px; color: #94a3b8; gap: 20px; padding: 0 6px;">
        <span><i class="far fa-clock"></i> live summary</span>
        <span><i class="fas fa-file-alt"></i> <?= count($releases) ?> release(s)</span>
    </div>
</div>

</body>
</html>