<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>SYSTEM · Admin Dashboard</title>

    <!-- Google Font & Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet" />

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #0f172a;
            --primary-light: #1e293b;
            --primary-ghost: rgba(15, 23, 42, 0.06);
            --primary-glow: rgba(15, 23, 42, 0.12);
            --text: #0f172a;
            --text-secondary: #1e293b;
            --muted: #64748b;
            --border: #e9edf4;
            --bg-body: #f4f7fc;
            --card-bg: #ffffff;
            --shadow-card: 0 8px 30px -8px rgba(0, 20, 40, 0.08), 0 2px 8px -4px rgba(0, 0, 0, 0.02);
            --shadow-hover: 0 20px 48px -16px rgba(0, 20, 40, 0.18);
            --radius: 20px;
            --radius-sm: 12px;
            --transition: 0.3s cubic-bezier(0.2, 0, 0, 1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-body);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image: radial-gradient(circle at 10% 20%, rgba(37, 99, 235, 0.02) 0%, transparent 50%);
        }

        /* ----- HEADER (modern, clean) ----- */
        .header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 0 2.5rem;
            height: 76px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 24px rgba(15, 23, 42, 0.15);
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .header-brand .brand-icon {
            font-size: 1.6rem;
            font-weight: 600;
            letter-spacing: -0.5px;
            background: rgba(255, 255, 255, 0.08);
            padding: 6px 14px;
            border-radius: 40px;
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.04);
        }

        .header-brand h1 {
            font-size: 1.4rem;
            font-weight: 600;
            letter-spacing: -0.3px;
            background: linear-gradient(to right, #f0f9ff, #b8d4f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .header-user {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .header-user .greeting {
            font-size: 0.95rem;
            font-weight: 450;
            opacity: 0.9;
            background: rgba(255, 255, 255, 0.06);
            padding: 6px 20px;
            border-radius: 40px;
            border: 1px solid rgba(255, 255, 255, 0.04);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-user .greeting i {
            color: #94a3b8;
            font-size: 16px;
        }

        .header-user .greeting strong {
            font-weight: 600;
            opacity: 1;
            color: white;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.08);
            color: white;
            text-decoration: none;
            padding: 8px 22px;
            border-radius: 40px;
            font-size: 0.85rem;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.06);
            transition: var(--transition);
            backdrop-filter: blur(4px);
            letter-spacing: 0.2px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn i {
            font-size: 14px;
            color: #94a3b8;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.12);
            transform: translateY(-1px);
        }

        /* ----- MAIN CONTAINER ----- */
        .container {
            max-width: 1280px;
            margin: 2rem auto;
            padding: 0 2rem;
            width: 100%;
            flex: 1;
        }

        /* welcome card – refined */
        .welcome-card {
            background: var(--card-bg);
            padding: 2rem 2.25rem;
            border-radius: var(--radius);
            margin-bottom: 2.25rem;
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(2px);
            transition: box-shadow var(--transition);
        }

        .welcome-card:hover {
            box-shadow: var(--shadow-hover);
        }

        .welcome-card h2 {
            font-size: 1.7rem;
            font-weight: 600;
            letter-spacing: -0.3px;
            color: var(--text);
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .welcome-card h2 i {
            color: #3b82f6;
        }

        .welcome-card p {
            color: var(--muted);
            font-size: 1rem;
            font-weight: 400;
        }

        /* ----- CARDS GRID (professional grid) ----- */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-top: 0.25rem;
        }

        .card {
            display: block;
            text-decoration: none;
            background: var(--card-bg);
            padding: 1.8rem 1.6rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(255, 255, 255, 0.5);
            transition: transform var(--transition), box-shadow var(--transition), border-color var(--transition);
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            opacity: 0;
            transition: opacity var(--transition);
        }

        .card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
            border-color: rgba(15, 23, 42, 0.06);
        }

        .card:hover::before {
            opacity: 1;
        }

        .card .card-icon {
            font-size: 2rem;
            display: block;
            margin-bottom: 0.5rem;
            opacity: 0.7;
        }

        .card h3 {
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--text);
            letter-spacing: -0.2px;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card h3 .emoji {
            font-size: 1.2rem;
        }

        .card p {
            color: var(--muted);
            font-size: 0.92rem;
            line-height: 1.5;
            margin: 0;
            font-weight: 400;
        }

        .card .card-arrow {
            position: absolute;
            bottom: 1.2rem;
            right: 1.4rem;
            color: #cbd5e1;
            font-size: 1.2rem;
            transition: var(--transition);
        }

        .card:hover .card-arrow {
            color: #3b82f6;
            transform: translateX(4px);
        }

        /* responsive */
        @media (max-width: 640px) {
            .header {
                padding: 0 1.25rem;
                height: 68px;
                flex-wrap: wrap;
            }
            .header-brand h1 {
                font-size: 1.1rem;
            }
            .header-brand .brand-icon {
                font-size: 1.2rem;
                padding: 4px 10px;
            }
            .header-user .greeting {
                font-size: 0.8rem;
                padding: 4px 14px;
            }
            .header-user .greeting i {
                display: none;
            }
            .logout-btn {
                padding: 6px 14px;
                font-size: 0.8rem;
            }
            .logout-btn span {
                display: none;
            }
            .container {
                padding: 0 1.25rem;
                margin: 1.5rem auto;
            }
            .welcome-card {
                padding: 1.5rem;
            }
            .welcome-card h2 {
                font-size: 1.3rem;
            }
            .cards-grid {
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }
            .card {
                padding: 1.25rem;
            }
            .card h3 {
                font-size: 1rem;
            }
            .card .card-arrow {
                display: none;
            }
        }

        @media (max-width: 440px) {
            .cards-grid {
                grid-template-columns: 1fr;
            }
            .header-user {
                gap: 0.75rem;
            }
        }

        /* pulse dot */
        .badge-pulse {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #22c55e;
            border-radius: 50%;
            margin-right: 4px;
            animation: pulse-dot 2s infinite;
            flex-shrink: 0;
        }

        @keyframes pulse-dot {
            0% { opacity: 0.6; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.25); }
            100% { opacity: 0.6; transform: scale(1); }
        }
    </style>
</head>
<body>

<!-- ===== HEADER ===== -->
<header class="header">
    <div class="header-brand">
        <span class="brand-icon">◆</span>
        <h1>SYSTEM</h1>
    </div>
    <div class="header-user">
        <span class="greeting">
            <i class="fas fa-user-circle"></i>
            <span class="badge-pulse"></span>
            Welcome, <strong><?= htmlspecialchars($_SESSION['admin_username']) ?></strong>
        </span>
        <a class="logout-btn" href="logout.php">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</header>

<!-- ===== MAIN ===== -->
<main class="container">

    <!-- Welcome Card -->
    <section class="welcome-card">
        <h2>
            <i class="fas fa-gem"></i>
            Admin Dashboard
        </h2>
        <p>You are successfully logged in. Manage your system from here.</p>
    </section>

    <!-- Action Cards – exactly as original, only design refreshed -->
    <div class="cards-grid">

        <a class="card" href="add_person.php">
            <span class="card-icon">👤</span>
            <h3><span class="emoji">＋</span> Add Person</h3>
            <p>Add a new person record.</p>
            <span class="card-arrow"><i class="fas fa-chevron-right"></i></span>
        </a>

        <a class="card" href="people.php">
            <span class="card-icon">👥</span>
            <h3>People</h3>
            <p>View and manage people.</p>
            <span class="card-arrow"><i class="fas fa-chevron-right"></i></span>
        </a>

        <a class="card" href="reports.php">
            <span class="card-icon">📊</span>
            <h3>Reports</h3>
            <p>View complete reports.</p>
            <span class="card-arrow"><i class="fas fa-chevron-right"></i></span>
        </a>

        <a class="card" href="release_records.php">
            <span class="card-icon">💰</span>
            <h3>Release Records</h3>
            <p>View and manage money releases.</p>
            <span class="card-arrow"><i class="fas fa-chevron-right"></i></span>
        </a>

    </div>

</main>

</body>
</html>