<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';


$stmt = $db->query("
    SELECT
        people.id AS person_id,
        people.first_name,
        people.middle_name,
        people.last_name,
        COUNT(release_records.id) AS release_count,
        SUM(release_records.amount) AS total_amount,
        MAX(release_records.date_released) AS last_release
    FROM people
    INNER JOIN release_records
        ON people.id = release_records.person_id
    GROUP BY people.id
    ORDER BY last_release DESC
");

$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Release Records</title>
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

        .btn-success {
            background: #166534;
            color: white;
            border: none;
        }

        .btn-success:hover {
            background: #15803d;
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(22, 101, 52, 0.25);
        }

        /* ----- table ----- */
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
            min-width: 680px;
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

        .person-name {
            font-weight: 600;
            color: #0f172a;
        }

        .count-badge {
            background: #e6f7ef;
            color: #0b5e42;
            font-weight: 600;
            padding: 4px 14px;
            border-radius: 40px;
            display: inline-block;
            font-size: 13px;
        }

        .amount-highlight {
            font-weight: 700;
            color: #0b5e42;
        }

        .btn-view {
            background: #eff6ff;
            color: #2563eb;
            border: none;
            padding: 6px 16px;
            border-radius: 40px;
            font-weight: 500;
            font-size: 13px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.15s;
        }

        .btn-view:hover {
            background: #dbeafe;
        }

        .btn-view i {
            font-size: 13px;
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
            .top-bar h2 {
                font-size: 22px;
            }
            .action-group {
                width: 100%;
            }
            .btn {
                flex: 1;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="header-left">
        <i class="fas fa-hand-holding-usd"></i>
        <h2>Release Records</h2>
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
            <i class="fas fa-flag"></i> Money Release History
        </h2>
        <div class="action-group">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <a href="add_release.php" class="btn btn-success">
                <i class="fas fa-plus"></i> Add Release
            </a>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-wrapper">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Person</th>
                        <th>Release Count</th>
                        <th>Total Released</th>
                        <th>Last Release</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($records) > 0): ?>
                        <?php foreach ($records as $record): ?>
                            <tr>
                                <td>
                                    <span class="person-name">
                                        <?= htmlspecialchars(
                                            trim(
                                                ($record['first_name'] ?? '') . ' ' .
                                                ($record['middle_name'] ?? '') . ' ' .
                                                ($record['last_name'] ?? '')
                                            )
                                        ) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="count-badge">
                                        <?= (int)$record['release_count'] ?>x
                                    </span>
                                </td>
                                <td class="amount-highlight">
                                    ₱<?= number_format((float)$record['total_amount'], 2) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($record['last_release'] ?? '—') ?>
                                </td>
                                <td style="text-align: right;">
                                    <a href="view_releases.php?id=<?= $record['person_id'] ?>" class="btn-view">
                                        <i class="fas fa-eye"></i> View History
                                    </a>
                                </td>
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
        <span><i class="fas fa-file-alt"></i> <?= count($records) ?> record(s)</span>
    </div>
</div>

</body>
</html>