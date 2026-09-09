<?php
/**
 * PANEL-OS 1.0.2 — Login
 */

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* si ya está logueado */
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$maxRetries = $PANEL_CONFIG['login_max_retries'] ?? 5;

$_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* anti fuerza bruta: retardo progresivo */
    if ($_SESSION['login_attempts'] >= $maxRetries) {
        sleep(min(10, $_SESSION['login_attempts'] - $maxRetries + 2));
    }

    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    if (!$user || !$pass) {
        $error = "Campos vacíos";
    } else {

        $stmt = $db->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;

        $valid = false;

        if ($row) {
            /* migración automática MD5 → bcrypt (instalaciones viejas) */
            if (strlen($row['password']) === 32 && hash_equals($row['password'], md5($pass))) {
                $valid = true;
                $newHash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt2 = $db->prepare("UPDATE admins SET password=? WHERE id=?");
                $stmt2->bind_param("si", $newHash, $row['id']);
                $stmt2->execute();
            }

            if (!$valid && password_verify($pass, $row['password'])) {
                $valid = true;
            }
        }

        if ($valid) {
            session_regenerate_id(true);

            $_SESSION['admin_id'] = (int)$row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role']     = $row['role'];
            $_SESSION['login_attempts'] = 0;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['ua']   = $_SERVER['HTTP_USER_AGENT'] ?? '';
            $_SESSION['last_activity'] = time();

            header("Location: index.php");
            exit;
        }

        $_SESSION['login_attempts']++;
        /* mensaje genérico: no revelar si el usuario existe */
        $error = "Credenciales incorrectas";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= PANEL_NAME ?> — Login</title>
<link rel="stylesheet" href="assets/css/adminlte.min.css">
<style>
body.login-page { background: linear-gradient(135deg,#0f172a,#1e293b); }
.login-card { border-radius: 12px; }
.brand { font-weight: 700; letter-spacing: 1px; }
.version { font-size: .75rem; color: #64748b; }
</style>
</head>

<body class="login-page">

<div class="login-box">
    <div class="card login-card p-3">

        <h4 class="text-center mb-1 brand">🛡 <?= PANEL_NAME ?></h4>
        <p class="text-center version">Administrador OSCam · v<?= PANEL_VERSION ?></p>

        <?php if (isset($_GET['expired'])): ?>
            <div class="alert alert-warning">Sesión expirada, ingresa de nuevo</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <input name="username" class="form-control mb-2" placeholder="Usuario" required maxlength="50">
            <input name="password" type="password" class="form-control mb-3" placeholder="Password" required maxlength="72">
            <button class="btn btn-primary btn-block">Entrar</button>
        </form>

    </div>
</div>

</body>
</html>
