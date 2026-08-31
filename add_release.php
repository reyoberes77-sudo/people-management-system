<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';

$message = '';

/* GET PUROK LIST */
$puroks = $db->query("
    SELECT DISTINCT purok
    FROM people
    WHERE purok IS NOT NULL
      AND purok != ''
    ORDER BY purok ASC
")->fetchAll(PDO::FETCH_COLUMN);

/* SELECTED PUROK */
$selectedPurok = trim($_POST['purok'] ?? $_GET['purok'] ?? '');

/* GET PEOPLE BY PUROK */
$people = [];

if ($selectedPurok !== '') {

    $stmt = $db->prepare("
        SELECT id, first_name, middle_name, last_name, purok
        FROM people
        WHERE purok = :purok
        ORDER BY last_name ASC, first_name ASC
    ");

    $stmt->execute([
        ':purok' => $selectedPurok
    ]);

    $people = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


/* SAVE MULTIPLE RELEASES */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_releases'])) {

    $person_ids = $_POST['person_ids'] ?? [];
    $amount = (float)($_POST['amount'] ?? 0);
    $date_released = $_POST['date_released'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');

    if (
        $selectedPurok === '' ||
        empty($person_ids) ||
        $amount <= 0 ||
        $date_released === ''
    ) {

        $message = 'Please select a Purok, at least one person, amount and date.';

    } else {

        try {

            $db->beginTransaction();

            $stmtCheck = $db->prepare("
                SELECT id
                FROM people
                WHERE id = :id
                  AND purok = :purok
            ");

            $stmtInsert = $db->prepare("
                INSERT INTO release_records
                (person_id, amount, date_released, remarks)
                VALUES
                (:person_id, :amount, :date_released, :remarks)
            ");

            foreach ($person_ids as $person_id) {

                $person_id = (int)$person_id;

                /* Make sure person belongs to selected Purok */
                $stmtCheck->execute([
                    ':id' => $person_id,
                    ':purok' => $selectedPurok
                ]);

                $validPerson = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if (!$validPerson) {
                    continue;
                }

                /* Insert release */
                $stmtInsert->execute([
                    ':person_id' => $person_id,
                    ':amount' => $amount,
                    ':date_released' => $date_released,
                    ':remarks' => $remarks
                ]);
            }

            $db->commit();

            header('Location: release_records.php');
            exit;

        } catch (PDOException $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $message = 'Failed to save releases: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Add Release</title>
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
            align-items: center;
            justify-content: center;
            padding: 30px 16px;
            background-image: radial-gradient(circle at 10% 20%, rgba(37, 99, 235, 0.02) 0%, transparent 50%);
        }

        .card {
            width: 100%;
            max-width: 680px;
            background: #ffffff;
            border-radius: 36px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.06), 0 8px 24px rgba(0, 0, 0, 0.03);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        /* ---- header ---- */
        .card-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            padding: 28px 36px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .card-header h2 {
            color: white;
            font-weight: 600;
            font-size: 24px;
            letter-spacing: -0.3px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-header h2 i {
            color: #94a3b8;
            background: rgba(255, 255, 255, 0.06);
            padding: 10px;
            border-radius: 14px;
            font-size: 22px;
        }

        .back-link {
            color: #e2e8f0;
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            padding: 8px 18px;
            border-radius: 40px;
            font-size: 14px;
            transition: 0.2s;
            border: 1px solid rgba(255, 255, 255, 0.04);
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }

        /* ---- body ---- */
        .card-body {
            padding: 32px 36px 40px;
        }

        /* error alert */
        .alert {
            padding: 16px 20px;
            background: #fef2f2;
            border-left: 5px solid #ef4444;
            border-radius: 16px;
            color: #991b1b;
            font-weight: 500;
            margin-bottom: 28px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.06);
        }

        .alert i {
            font-size: 20px;
            color: #dc2626;
        }

        /* form */
        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            letter-spacing: 0.2px;
            margin-bottom: 6px;
        }

        label .required {
            color: #dc2626;
            font-size: 16px;
        }

        label .hint {
            font-weight: 400;
            color: #94a3b8;
            font-size: 12px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 0 16px;
            height: 48px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #fafcff;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            color: #0f172a;
            transition: 0.2s;
            outline: none;
        }

        textarea {
            height: 90px;
            padding: 14px 16px;
            resize: vertical;
            line-height: 1.5;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #2563eb;
            background: white;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.08);
        }

        input::placeholder,
        textarea::placeholder {
            color: #94a3b8;
            font-weight: 400;
            font-size: 14px;
        }

        /* people selection */
        .people-box {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            max-height: 240px;
            overflow-y: auto;
            background: #fafcff;
            margin-top: 4px;
        }

        .people-box::-webkit-scrollbar {
            width: 6px;
        }
        .people-box::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 8px;
        }
        .people-box::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 8px;
        }

        .person-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid #f0f4f8;
            cursor: pointer;
            transition: 0.1s;
        }

        .person-item:last-child {
            border-bottom: none;
        }

        .person-item:hover {
            background: #f1f5f9;
        }

        .person-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .person-item .name {
            font-size: 14px;
            color: #0f172a;
        }

        .person-item .purok-tag {
            margin-left: auto;
            background: #eef2f6;
            padding: 2px 12px;
            border-radius: 40px;
            font-size: 12px;
            color: #475569;
        }

        /* select all */
        .select-all-bar {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            background: #f1f5f9;
            border-radius: 14px;
            margin-bottom: 10px;
        }

        .select-all-bar input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #2563eb;
            cursor: pointer;
        }

        .select-all-bar label {
            margin: 0;
            font-weight: 500;
            font-size: 14px;
            color: #334155;
            cursor: pointer;
        }

        .selected-count {
            font-size: 14px;
            color: #64748b;
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .selected-count strong {
            color: #0f172a;
        }

        .info-box {
            background: #eff6ff;
            color: #1e4b8a;
            padding: 14px 18px;
            border-radius: 14px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 6px;
        }

        .info-box i {
            font-size: 18px;
            color: #3b82f6;
        }

        /* button */
        .btn-save {
            width: 100%;
            height: 54px;
            border: none;
            border-radius: 60px;
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: white;
            font-size: 16px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            cursor: pointer;
            transition: 0.25s;
            margin-top: 8px;
            letter-spacing: 0.2px;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.15);
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.2);
            background: linear-gradient(135deg, #1e293b, #1e293b);
        }

        .btn-save i {
            font-size: 18px;
            color: #94a3b8;
        }

        .btn-save:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        /* responsive */
        @media (max-width: 600px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 24px 20px;
            }
            .card-body {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>

<div class="card">

    <!-- HEADER -->
    <div class="card-header">
        <h2>
            <i class="fas fa-hand-holding-usd"></i> Add Release
        </h2>
        <a href="release_records.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <!-- BODY -->
    <div class="card-body">

        <!-- ERROR MESSAGE -->
        <?php if ($message): ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" id="releaseForm">

            <!-- PUROK -->
            <div class="form-group">
                <label>
                    <i class="fas fa-map-pin" style="margin-right: 6px; color: #64748b;"></i>
                    Purok <span class="required">*</span>
                </label>
                <select name="purok" required onchange="changePurok(this)">
                    <option value="">Select Purok</option>
                    <?php foreach ($puroks as $purok): ?>
                        <option value="<?= htmlspecialchars($purok) ?>" <?= $selectedPurok === $purok ? 'selected' : '' ?>>
                            <?= htmlspecialchars($purok) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- PEOPLE SELECTION -->
            <?php if ($selectedPurok !== ''): ?>
                <div class="form-group">
                    <label>
                        <i class="fas fa-users" style="margin-right: 6px; color: #64748b;"></i>
                        Select Persons <span class="required">*</span>
                        <span class="hint">(choose at least one)</span>
                    </label>

                    <?php if (count($people) > 0): ?>
                        <!-- Select All -->
                        <div class="select-all-bar">
                            <input type="checkbox" id="selectAll" onclick="toggleAll(this)" />
                            <label for="selectAll">Select All</label>
                        </div>

                        <!-- Person list -->
                        <div class="people-box">
                            <?php foreach ($people as $person): ?>
                                <label class="person-item">
                                    <input
                                        type="checkbox"
                                        name="person_ids[]"
                                        value="<?= $person['id'] ?>"
                                        class="person-checkbox"
                                        onchange="updateCount()"
                                    />
                                    <span class="name">
                                        <?= htmlspecialchars(
                                            $person['last_name'] . ', ' .
                                            $person['first_name'] . ' ' .
                                            $person['middle_name']
                                        ) ?>
                                    </span>
                                    <span class="purok-tag">
                                        <?= htmlspecialchars($person['purok'] ?? '') ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="selected-count">
                            <i class="far fa-check-circle"></i>
                            Selected: <strong id="selectedCount">0</strong> person(s)
                        </div>
                    <?php else: ?>
                        <div class="info-box">
                            <i class="fas fa-info-circle"></i>
                            No people found in <?= htmlspecialchars($selectedPurok) ?>.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- AMOUNT -->
            <div class="form-group">
                <label>
                    <i class="fas fa-coins" style="margin-right: 6px; color: #64748b;"></i>
                    Amount Per Person <span class="required">*</span>
                </label>
                <input
                    type="number"
                    name="amount"
                    step="0.01"
                    min="0.01"
                    placeholder="0.00"
                    required
                />
            </div>

            <!-- DATE -->
            <div class="form-group">
                <label>
                    <i class="fas fa-calendar-alt" style="margin-right: 6px; color: #64748b;"></i>
                    Date Released <span class="required">*</span>
                </label>
                <input
                    type="date"
                    name="date_released"
                    value="<?= date('Y-m-d') ?>"
                    required
                />
            </div>

            <!-- REMARKS -->
            <div class="form-group">
                <label>
                    <i class="fas fa-comment" style="margin-right: 6px; color: #64748b;"></i>
                    Remarks
                </label>
                <textarea
                    name="remarks"
                    placeholder="Enter remarks or purpose..."
                ></textarea>
            </div>

            <!-- SAVE BUTTON -->
            <?php if ($selectedPurok !== '' && count($people) > 0): ?>
                <button type="submit" name="save_releases" class="btn-save">
                    <i class="fas fa-save"></i> Save All Releases
                </button>
            <?php else: ?>
                <button type="button" class="btn-save" disabled>
                    <i class="fas fa-lock"></i> Select a Purok first
                </button>
            <?php endif; ?>

        </form>

    </div>
</div>

<script>
    function changePurok(select) {
        const purok = select.value;
        if (purok !== '') {
            window.location.href = 'add_release.php?purok=' + encodeURIComponent(purok);
        }
    }

    function toggleAll(source) {
        const checkboxes = document.querySelectorAll('.person-checkbox');
        checkboxes.forEach(function(checkbox) {
            checkbox.checked = source.checked;
        });
        updateCount();
    }

    function updateCount() {
        const checkboxes = document.querySelectorAll('.person-checkbox');
        let count = 0;
        checkboxes.forEach(function(checkbox) {
            if (checkbox.checked) count++;
        });
        document.getElementById('selectedCount').textContent = count;
    }

    // Auto-update count on load
    document.addEventListener('DOMContentLoaded', function() {
        updateCount();
    });
</script>

</body>
</html>