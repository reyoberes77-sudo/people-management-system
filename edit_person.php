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

/* =========================
   GET PERSON INFORMATION
========================= */

$stmt = $db->prepare("
    SELECT *
    FROM people
    WHERE id = :id
    LIMIT 1
");

$stmt->execute([
    ':id' => $id
]);

$person = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$person) {
    die("Person not found.");
}


/* =========================
   UPDATE PERSON
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $birthdate = trim($_POST['birthdate'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $purok = trim($_POST['purok'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');

    /* =========================
       REQUIRED FIELDS
    ========================= */

    if (
        $first_name === '' ||
        $middle_name === '' ||
        $last_name === '' ||
        $birthdate === '' ||
        $gender === '' ||
        $purok === '' ||
        $contact_number === ''
    ) {

        $error = "All fields are required. Please complete all information.";

        // Keep typed information
        $person['first_name'] = $first_name;
        $person['middle_name'] = $middle_name;
        $person['last_name'] = $last_name;
        $person['birthdate'] = $birthdate;
        $person['gender'] = $gender;
        $person['purok'] = $purok;
        $person['contact_number'] = $contact_number;

    } else {

        /* =========================
           CHECK DUPLICATE NAME
           EXCLUDE CURRENT PERSON
        ========================= */

        $check = $db->prepare("
            SELECT id
            FROM people
            WHERE LOWER(TRIM(first_name)) = LOWER(TRIM(:first_name))
            AND LOWER(TRIM(middle_name)) = LOWER(TRIM(:middle_name))
            AND LOWER(TRIM(last_name)) = LOWER(TRIM(:last_name))
            AND id != :id
            LIMIT 1
        ");

        $check->execute([
            ':first_name' => $first_name,
            ':middle_name' => $middle_name,
            ':last_name' => $last_name,
            ':id' => $id
        ]);

        if ($check->fetch()) {

            $error = "This name is already registered. Duplicate names are not allowed.";

            // Keep typed information
            $person['first_name'] = $first_name;
            $person['middle_name'] = $middle_name;
            $person['last_name'] = $last_name;
            $person['birthdate'] = $birthdate;
            $person['gender'] = $gender;
            $person['purok'] = $purok;
            $person['contact_number'] = $contact_number;

                } else {

            $stmt = $db->prepare("
                UPDATE people SET
                    first_name = :first_name,
                    middle_name = :middle_name,
                    last_name = :last_name,
                    birthdate = :birthdate,
                    gender = :gender,
                    purok = :purok,
                    contact_number = :contact_number
                WHERE id = :id
            ");

            $stmt->execute([
                ':first_name' => $first_name,
                ':middle_name' => $middle_name,
                ':last_name' => $last_name,
                ':birthdate' => $birthdate,
                ':gender' => $gender,
                ':purok' => $purok,
                ':contact_number' => $contact_number,
                ':id' => $id
            ]);

            header("Location: people.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Edit Person</title>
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 16px;
            background-image: radial-gradient(circle at 10% 20%, rgba(37, 99, 235, 0.03) 0%, transparent 50%);
        }

        .card {
            width: 100%;
            max-width: 820px;
            background: #ffffff;
            border-radius: 36px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.06), 0 8px 24px rgba(0, 0, 0, 0.03);
            overflow: hidden;
            transition: 0.2s;
            border: 1px solid rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(2px);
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

        .card-header .sub {
            color: #94a3b8;
            font-size: 14px;
            font-weight: 400;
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

        /* form grid */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px 28px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .section-title {
            grid-column: 1 / -1;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 8px;
            border-bottom: 1px solid #eef2f6;
            padding-bottom: 10px;
        }

        .section-title i {
            color: #2563eb;
            font-size: 18px;
        }

        label {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            letter-spacing: 0.2px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        label .required {
            color: #dc2626;
            font-size: 16px;
        }

        input,
        select {
            width: 100%;
            height: 48px;
            padding: 0 16px;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: #fafcff;
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            color: #0f172a;
            transition: 0.2s;
            outline: none;
        }

        input:focus,
        select:focus {
            border-color: #2563eb;
            background: white;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.08);
        }

        input[readonly] {
            background: #f1f4f9;
            color: #475569;
            cursor: not-allowed;
            border-color: #dce2ea;
        }

        input::placeholder {
            color: #94a3b8;
            font-weight: 400;
            font-size: 14px;
        }

        /* button */
        .btn-save {
            grid-column: 1 / -1;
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
            margin-top: 12px;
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

        /* responsive */
        @media (max-width: 680px) {
            .card-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 24px 20px;
            }
            .card-body {
                padding: 24px 20px;
            }
            .form-grid {
                grid-template-columns: 1fr;
                gap: 18px;
            }
            .form-group.full-width {
                grid-column: 1;
            }
            .section-title {
                grid-column: 1;
            }
            .btn-save {
                grid-column: 1;
            }
        }

        /* small tweaks */
        .text-muted {
            color: #64748b;
            font-size: 12px;
            font-weight: 400;
            margin-top: 2px;
        }

        .inline-icon {
            margin-right: 6px;
            color: #64748b;
            font-size: 14px;
            width: 18px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="card">

    <!-- HEADER -->
    <div class="card-header">
        <div>
            <h2>
                <i class="fas fa-user-edit"></i> Edit Person
            </h2>
            <div class="sub"><i class="far fa-edit"></i> Update resident information</div>
        </div>
        <a href="people.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <!-- BODY -->
    <div class="card-body">

        <!-- ERROR MESSAGE -->
        <?php if (!empty($error)): ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-grid">

                <!-- ========== PERSONAL ========== -->
                <div class="section-title">
                    <i class="fas fa-id-card"></i> Personal Information
                </div>

                <!-- First Name -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-user inline-icon"></i> First Name
                        <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="first_name"
                        value="<?= htmlspecialchars($person['first_name'] ?? '') ?>"
                        placeholder="e.g. Juan"
                        required
                    />
                </div>

                <!-- Middle Name -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-user inline-icon"></i> Middle Name
                        <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="middle_name"
                        value="<?= htmlspecialchars($person['middle_name'] ?? '') ?>"
                        placeholder="e.g. Santos"
                        required
                    />
                </div>

                <!-- Last Name -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-user inline-icon"></i> Last Name
                        <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="last_name"
                        value="<?= htmlspecialchars($person['last_name'] ?? '') ?>"
                        placeholder="e.g. Dela Cruz"
                        required
                    />
                </div>

                <!-- Birthdate -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-calendar-alt inline-icon"></i> Birthdate
                        <span class="required">*</span>
                    </label>
                    <input
                        type="date"
                        name="birthdate"
                        value="<?= htmlspecialchars($person['birthdate'] ?? '') ?>"
                        required
                    />
                </div>

                <!-- Gender -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-venus-mars inline-icon"></i> Gender
                        <span class="required">*</span>
                    </label>
                    <select name="gender" required>
                        <option value="">Select gender</option>
                        <option value="Male" <?= (($person['gender'] ?? '') === 'Male') ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= (($person['gender'] ?? '') === 'Female') ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>

                <!-- Purok -->
                <div class="form-group">
                    <label>
                        <i class="fas fa-map-pin inline-icon"></i> Purok
                        <span class="required">*</span>
                    </label>
                    <select name="purok" required>
                        <option value="">Select Purok</option>
                        <?php for ($i = 1; $i <= 10; $i++): ?>
                            <option value="Purok <?= $i ?>" <?= (($person['purok'] ?? '') === "Purok $i") ? 'selected' : '' ?>>
                                Purok <?= $i ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <!-- ========== ADDRESS (static) ========== -->
                <div class="section-title">
                    <i class="fas fa-home"></i> Address Information
                </div>

                <div class="form-group">
                    <label><i class="fas fa-location-dot inline-icon"></i> Barangay</label>
                    <input type="text" value="Maranding" readonly />
                </div>

                <div class="form-group">
                    <label><i class="fas fa-location-dot inline-icon"></i> Municipality</label>
                    <input type="text" value="Lala" readonly />
                </div>

                <div class="form-group full-width">
                    <label><i class="fas fa-location-dot inline-icon"></i> Province</label>
                    <input type="text" value="Lanao del Norte" readonly />
                </div>

                <!-- ========== CONTACT ========== -->
                <div class="section-title">
                    <i class="fas fa-phone-alt"></i> Contact Information
                </div>

                <div class="form-group full-width">
                    <label>
                        <i class="fas fa-mobile-alt inline-icon"></i> Contact Number
                        <span class="required">*</span>
                    </label>
                    <input
                        type="text"
                        name="contact_number"
                        placeholder="e.g. 09171234567"
                        value="<?= htmlspecialchars($person['contact_number'] ?? '') ?>"
                        required
                    />
                    <span class="text-muted"><i class="far fa-info-circle"></i> Include area code if needed</span>
                </div>

                <!-- SAVE BUTTON -->
                <button type="submit" class="btn-save">
                    <i class="fas fa-save"></i> Save Changes
                </button>

            </div> <!-- /form-grid -->
        </form>

    </div> <!-- /card-body -->
</div> <!-- /card -->

</body>
</html>