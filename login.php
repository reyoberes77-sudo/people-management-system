<?php
session_start();
require_once __DIR__ . '/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $db->prepare("
        SELECT * FROM admins
        WHERE username = :username
        LIMIT 1
    ");

    $stmt->execute([
        ':username' => $username
    ]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password'])) {

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        header('Location: dashboard.php');
        exit;

    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SYSTEM · Admin Login</title>
  <!-- Professional design refresh – functionality unchanged -->
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    :root {
      --primary: #1e3a5f;        /* deep navy – professional */
      --primary-light: #2b4c7a;
      --primary-glow: rgba(30, 58, 95, 0.12);
      --text: #132237;
      --muted: #64748b;
      --border: #e9edf4;
      --bg-soft: #f8faff;
      --white: #ffffff;
      --danger: #b91c1c;
      --danger-bg: #fef2f2;
      --shadow-card: 0 20px 48px -12px rgba(0, 20, 40, 0.20), 0 8px 24px -6px rgba(0, 0, 0, 0.04);
      --shadow-hover: 0 28px 56px -14px rgba(0, 20, 40, 0.28);
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
      font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: radial-gradient(ellipse at 20% 10%, #eef4ff 0%, transparent 55%),
                  radial-gradient(ellipse at 90% 90%, #e4ecfb 0%, transparent 60%),
                  var(--bg-soft);
      background-attachment: fixed;
    }

    .login-wrapper {
      width: 100%;
      max-width: 440px;
      animation: fadeSlide 0.6s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes fadeSlide {
      0% { opacity: 0; transform: translateY(16px); }
      100% { opacity: 1; transform: translateY(0); }
    }

    .login-card {
      background: rgba(255, 255, 255, 0.92);
      backdrop-filter: blur(2px);
      border: 1px solid rgba(255, 255, 255, 0.7);
      border-radius: 32px;
      padding: 2.5rem 2.25rem 2rem;
      box-shadow: var(--shadow-card);
      transition: box-shadow 0.25s ease;
    }

    .login-card:hover {
      box-shadow: var(--shadow-hover);
    }

    /* Brand area – refined */
    .brand {
      text-align: center;
      margin-bottom: 2rem;
    }

    .logo {
      width: 76px;
      height: 76px;
      margin: 0 auto 1rem;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 22px;
      background: var(--white);
      box-shadow: 0 12px 28px -8px rgba(30, 58, 95, 0.12);
      overflow: hidden;
      transition: transform 0.2s ease;
    }

    .logo img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
      padding: 6px;
    }

    .brand h1 {
      font-size: 1.8rem;
      font-weight: 700;
      letter-spacing: -0.02em;
      color: var(--text);
      margin-bottom: 0.1rem;
    }

    .brand p {
      color: var(--muted);
      font-size: 0.95rem;
      font-weight: 450;
      margin-top: 4px;
      letter-spacing: 0.2px;
    }

    /* error message – elegant */
    .error {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      background: var(--danger-bg);
      border: 1px solid #fecaca;
      color: var(--danger);
      padding: 0.75rem 1rem;
      border-radius: 14px;
      margin-bottom: 1.6rem;
      font-size: 0.9rem;
      font-weight: 500;
    }

    .error span:first-child {
      font-size: 1.2rem;
    }

    /* form */
    .form-group {
      margin-bottom: 1.4rem;
    }

    .form-group label {
      display: block;
      margin-bottom: 0.45rem;
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--text);
      letter-spacing: 0.2px;
      text-transform: uppercase;
      opacity: 0.75;
    }

    .input-wrapper {
      position: relative;
    }

    .input-icon {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: #a0b3cc;
      font-size: 1.1rem;
      pointer-events: none;
      line-height: 1;
      opacity: 0.7;
    }

    input {
      width: 100%;
      height: 52px;
      border: 1.5px solid var(--border);
      border-radius: 16px;
      background: #fbfdff;
      padding: 0 48px 0 48px;
      font-size: 0.95rem;
      font-weight: 450;
      color: var(--text);
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    }

    input::placeholder {
      color: #b2c3da;
      font-weight: 400;
      font-size: 0.9rem;
    }

    input:focus {
      background: var(--white);
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(30, 58, 95, 0.08);
    }

    /* toggle password – subtle */
    .toggle-password {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      border: none;
      background: transparent;
      color: #a0b3cc;
      cursor: pointer;
      font-size: 1.1rem;
      padding: 6px;
      border-radius: 40px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: color 0.2s, background 0.2s;
    }

    .toggle-password:hover {
      color: var(--primary);
      background: rgba(30, 58, 95, 0.04);
    }

    /* button – crisp & professional */
    .login-button {
      width: 100%;
      height: 52px;
      border: none;
      border-radius: 16px;
      background: var(--primary);
      color: white;
      font-size: 1rem;
      font-weight: 600;
      letter-spacing: 0.3px;
      cursor: pointer;
      box-shadow: 0 8px 18px -6px rgba(30, 58, 95, 0.25);
      transition: transform 0.15s ease, box-shadow 0.25s ease, background 0.2s;
      margin-top: 0.3rem;
    }

    .login-button:hover {
      background: var(--primary-light);
      transform: translateY(-2px);
      box-shadow: 0 14px 28px -10px rgba(30, 58, 95, 0.35);
    }

    .login-button:active {
      transform: translateY(0px);
      box-shadow: 0 6px 12px -6px rgba(30, 58, 95, 0.3);
    }

    .footer {
      text-align: center;
      margin-top: 1.8rem;
      color: #94a9c9;
      font-size: 0.75rem;
      letter-spacing: 0.3px;
      font-weight: 500;
      border-top: 1px solid var(--border);
      padding-top: 1.4rem;
    }

    .footer strong {
      color: var(--primary);
      font-weight: 600;
    }

    .footer span {
      opacity: 0.4;
      margin: 0 6px;
    }

    /* responsive */
    @media (max-width: 480px) {
      .login-card {
        padding: 2rem 1.5rem 1.8rem;
        border-radius: 24px;
      }
      .brand h1 {
        font-size: 1.6rem;
      }
      input {
        height: 48px;
        font-size: 0.9rem;
      }
      .login-button {
        height: 48px;
        font-size: 0.95rem;
      }
    }
  </style>
</head>
<body>

<div class="login-wrapper">
  <div class="login-card">

    <!-- Brand -->
    <div class="brand">
      <div class="logo">
        <img src="logo.png" alt="SYSTEM logo">
      </div>
      <h1>SYSTEM</h1>
      <p>Administrator Portal</p>
    </div>

    <!-- Error (unchanged logic) -->
    <?php if ($error): ?>
      <div class="error">
        <span>⚠</span>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    <?php endif; ?>

    <!-- Form – untouched action, method, fields -->
    <form method="POST">
      <div class="form-group">
        <label for="username">Username</label>
        <div class="input-wrapper">
          <span class="input-icon">👤</span>
          <input
            id="username"
            type="text"
            name="username"
            placeholder="Enter your username"
            autocomplete="username"
            required
            autofocus
          >
        </div>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrapper">
          <span class="input-icon"></span>
          <input
            id="password"
            type="password"
            name="password"
            placeholder="Enter your password"
            autocomplete="current-password"
            required
          >
          <button
            type="button"
            class="toggle-password"
            onclick="togglePassword()"
            title="Show password"
            aria-label="Toggle password visibility"
          >
            👁
          </button>
        </div>
      </div>

      <button type="submit" class="login-button">
        Sign In
      </button>
    </form>

    <div class="footer">
      <strong>SYSTEM</strong> <span>•</span> Administrator Access
    </div>

  </div>
</div>

<!-- JavaScript unchanged (exact function) -->
<script>
  function togglePassword() {
    const password = document.getElementById("password");
    const button = document.querySelector(".toggle-password");

    if (password.type === "password") {
      password.type = "text";
      button.textContent = "🙈";
      button.title = "Hide password";
    } else {
      password.type = "password";
      button.textContent = "👁";
      button.title = "Show password";
    }
  }
</script>

</body>
</html>