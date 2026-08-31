<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    if ($id > 0) {
        $stmt = $db->prepare("DELETE FROM people WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    header('Location: people.php');
    exit;
}
/* SEARCH */
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    $stmt = $db->prepare("
        SELECT
            p.*,
            COALESCE(SUM(r.amount), 0) AS total_released
        FROM people p
        LEFT JOIN release_records r
            ON p.id = r.person_id
        WHERE
            (
                TRIM(
                    COALESCE(p.first_name, '') || ' ' ||
                    COALESCE(p.middle_name, '') || ' ' ||
                    COALESCE(p.last_name, '')
                ) LIKE :search
            )
            OR p.first_name LIKE :search
            OR p.middle_name LIKE :search
            OR p.last_name LIKE :search
            OR p.contact_number LIKE :search
            OR p.purok LIKE :search
            OR p.barangay LIKE :search
            OR p.municipality LIKE :search
            OR p.province LIKE :search
        GROUP BY p.id
        ORDER BY p.id DESC
    ");

    $stmt->execute([
        ':search' => '%' . $search . '%'
    ]);

} else {

    $stmt = $db->query("
        SELECT
            p.*,
            COALESCE(SUM(r.amount), 0) AS total_released
        FROM people p
        LEFT JOIN release_records r
            ON p.id = r.person_id
        GROUP BY p.id
        ORDER BY p.id DESC
    ");
}

$people = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>People · Management</title>
    <!-- Font & icon libraries for a professional look -->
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
            padding: 0;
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
            max-width: 1440px;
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



/* ----- search autocomplete ----- */

.search-input-wrapper {
    position: relative;
    flex: 1;
    min-width: 200px;
}

.search-input-wrapper input {
    width: 100%;
    min-width: 0;
}

.suggestions {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.10);
    overflow: hidden;
    z-index: 9999;
    display: none;
}

.suggestion-item {
    padding: 12px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s ease;
}

.suggestion-item:last-child {
    border-bottom: none;
}

.suggestion-item:hover {
    background: #f1f5f9;
}

.suggestion-name {
    font-weight: 600;
    color: #0f172a;
    font-size: 14px;
}

.suggestion-details {
    margin-top: 3px;
    color: #64748b;
    font-size: 12px;
}

.no-suggestion {
    padding: 13px 16px;
    color: #94a3b8;
    font-size: 13px;
}



        /* ----- search card ----- */
        .search-card {
            background: white;
            padding: 18px 24px;
            border-radius: 60px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.04);
            border: 1px solid #eef2f6;
        }

        .search-card input {
            flex: 1;
            min-width: 200px;
            padding: 12px 18px;
            border: none;
            background: #f8fafc;
            border-radius: 40px;
            font-size: 15px;
            color: #0f172a;
            outline: 2px solid transparent;
            transition: 0.2s;
        }

        .search-card input:focus {
            outline: 2px solid #3b82f6;
            background: white;
        }

        .search-card input::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .search-card .btn {
            padding: 11px 24px;
            border-radius: 40px;
            background: #0f172a;
            color: white;
            border: none;
            font-weight: 500;
        }

        .search-card .btn:hover {
            background: #1e293b;
        }

        .search-card .btn-reset {
            background: transparent;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }

        .search-card .btn-reset:hover {
            background: #f1f5f9;
        }

        /* ----- table wrapper (glass effect) ----- */
        .table-wrapper {
            background: white;
            border-radius: 28px;
            padding: 4px 0 0 0;
            box-shadow: 0 12px 40px rgba(0,0,0,0.05);
            border: 1px solid #edf2f7;
            overflow: hidden;
            backdrop-filter: blur(2px);
        }

        .table-scroll {
            overflow-x: auto;
            padding: 0 8px 8px 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            min-width: 1000px;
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

        .badge-amount {
            font-weight: 700;
            color: #0b5e42;
            background: #e6f7ef;
            padding: 4px 14px;
            border-radius: 40px;
            display: inline-block;
            font-size: 14px;
            letter-spacing: 0.2px;
        }

        .action-links {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .action-links a {
            text-decoration: none;
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 40px;
            font-size: 13px;
            transition: 0.15s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .action-view {
            color: #2563eb;
            background: #eff6ff;
        }

        .action-view:hover {
            background: #dbeafe;
        }

        .action-edit {
            color: #7c3aed;
            background: #f5f3ff;
        }

        .action-edit:hover {
            background: #ede9fe;
        }

        .action-delete {
            color: #b91c1c;
            background: #fef2f2;
        }

        .action-delete:hover {
            background: #fee2e2;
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
            .search-card { border-radius: 24px; padding: 16px; }
            .top-bar h2 { font-size: 22px; }
        }
    </style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div class="header-left">
        <i class="fas fa-users-cog"></i>
        <h2>People Management</h2>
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
            <i class="fas fa-address-book"></i> People records
        </h2>
        <div class="action-group">
            <a href="dashboard.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <a href="export_excel.php" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Export
            </a>
        </div>
    </div>

    <!-- SEARCH -->
   <form class="search-card" method="GET" autocomplete="off">
    <i class="fas fa-search" style="color: #94a3b8; font-size: 18px;"></i>

    <div class="search-input-wrapper">
        <input 
            type="text" 
            id="searchInput"
            name="search" 
            placeholder="Search by name, contact, address..." 
            value="<?= htmlspecialchars($search ?? '') ?>"
        >

        <div id="suggestions" class="suggestions"></div>
    </div>

    <button type="submit" class="btn">
        <i class="fas fa-search"></i> Search
    </button>

    <a href="people.php" class="btn btn-reset">
        <i class="fas fa-undo-alt"></i> Reset
    </a>
</form>

    <!-- TABLE -->
    <div class="table-wrapper">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full name</th>
                        <th>Birthdate</th>
                        <th>Gender</th>
                        <th>Address</th>
                        <th>Contact</th>
                        <th>Total released</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (isset($people) && count($people) > 0): ?>
                        <?php foreach ($people as $person): ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($person['id']) ?></strong></td>
                                <td>
                                    <?= htmlspecialchars(
                                        trim(
                                            ($person['first_name'] ?? '') . ' ' .
                                            ($person['middle_name'] ?? '') . ' ' .
                                            ($person['last_name'] ?? '')
                                        )
                                    ) ?>
                                </td>
                             <td>
    <?= !empty($person['birthdate'])
        ? htmlspecialchars(date('F d, Y', strtotime($person['birthdate'])))
        : '—'
    ?>
</td>
                                <td><?= htmlspecialchars($person['gender'] ?? '—') ?></td>
                                <td style="max-width: 180px;">
                                    <?= htmlspecialchars(
                                        trim(
                                            ($person['purok'] ?? '') . ', ' .
                                            ($person['barangay'] ?? '') . ', ' .
                                            ($person['municipality'] ?? '') . ', ' .
                                            ($person['province'] ?? ''),
                                            ', '
                                        )
                                    ) ?>
                                </td>
                                <td><?= htmlspecialchars($person['contact_number'] ?? '—') ?></td>
                                <td>
                                    <span class="badge-amount">
                                        ₱<?= number_format((float)($person['total_released'] ?? 0), 2) ?>
                                    </span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="action-links" style="justify-content: flex-end;">
                                        <a href="view_person.php?id=<?= $person['id'] ?>" class="action-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="edit_person.php?id=<?= $person['id'] ?>" class="action-edit">
                                            <i class="fas fa-pen"></i> Edit
                                        </a>
                                       <a href="people.php?delete=<?= (int)$person['id'] ?>"
   class="action-delete">
    <i class="fas fa-trash-alt"></i>
</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="empty-row">
                            <td colspan="8">
                                <i class="fas fa-inbox"></i>
                                No records found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- subtle footer note (optional) -->
    <div style="margin-top: 24px; display: flex; justify-content: flex-end; font-size: 13px; color: #94a3b8; gap: 20px; padding: 0 6px;">
        <span><i class="far fa-clock"></i> updated in real-time</span>
        <span><i class="fas fa-database"></i> <?= isset($people) ? count($people) : 0 ?> records</span>
    </div>
</div>

</body>
</html>
<script>
const searchInput = document.getElementById('searchInput');
const suggestionsBox = document.getElementById('suggestions');

let searchTimer;

searchInput.addEventListener('input', function () {

    const query = this.value.trim();

    clearTimeout(searchTimer);

    if (query.length === 0) {
        suggestionsBox.innerHTML = '';
        suggestionsBox.style.display = 'none';
        return;
    }

    searchTimer = setTimeout(() => {

        fetch('search_suggestions.php?q=' + encodeURIComponent(query))
            .then(response => response.json())
            .then(data => {

                suggestionsBox.innerHTML = '';

                if (data.length === 0) {
                    suggestionsBox.innerHTML =
                        '<div class="no-suggestion">No matching person found</div>';

                    suggestionsBox.style.display = 'block';
                    return;
                }

                data.forEach(person => {

                    const item = document.createElement('div');
                    item.className = 'suggestion-item';

                    item.innerHTML = `
                        <div class="suggestion-name">
                            ${escapeHtml(person.full_name)}
                        </div>

                        <div class="suggestion-details">
                            ${escapeHtml(person.purok || '')}
                            ${person.contact_number ? ' • ' + escapeHtml(person.contact_number) : ''}
                        </div>
                    `;

                    item.addEventListener('click', function () {

                        searchInput.value = person.full_name;

                        suggestionsBox.innerHTML = '';
                        suggestionsBox.style.display = 'none';

                        searchInput.form.submit();
                    });

                    suggestionsBox.appendChild(item);
                });

                suggestionsBox.style.display = 'block';

            })
            .catch(error => {
                console.error('Search error:', error);
                suggestionsBox.style.display = 'none';
            });

    }, 200);
});


function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}


// Hide suggestions if click outside
document.addEventListener('click', function (event) {

    if (!searchInput.contains(event.target) &&
        !suggestionsBox.contains(event.target)) {

        suggestionsBox.style.display = 'none';
    }

});
</script>