<?php
$_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? 0;

if($_SESSION['login_attempts'] > 5){
    sleep(2);
}

include "config.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    if (!$user || !$pass) {
        $error = "Campos vacíos";
    } else {

        $stmt = $db->prepare("SELECT * FROM admins WHERE username=? LIMIT 1");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $res->num_rows > 0) {

            $row = $res->fetch_assoc();
            $valid = false;

            /* 🔥 SOPORTE MD5 (usuarios viejos) */
            if ($row['password'] === md5($pass)) {
                $valid = true;

                // Migrar automáticamente a bcrypt
                $newHash = password_hash($pass, PASSWORD_DEFAULT);

                $stmt2 = $db->prepare("UPDATE admins SET password=? WHERE id=?");
                $stmt2->bind_param("si", $newHash, $row['id']);
                $stmt2->execute();
            }

            /* 🔥 SOPORTE BCRYPT */
            if (password_verify($pass, $row['password'])) {
                $valid = true;
            }

            if ($valid) {

                // Seguridad de sesión
                session_regenerate_id(true);

                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['role']     = $row['role'];
                $_SESSION['credits']  = $row['credits'];

                header("Location: index.php");
                exit;

            } else {
                $error = "Contraseña incorrecta";
            }

        } else {
            $error = "Usuario no existe";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Login Panel NCam</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>

<body class="login-page">

<div class="login-box">
    <div class="card p-3">

        <h4 class="text-center mb-3">NCam Panel</h4>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">

            <input name="username" class="form-control mb-2" placeholder="Usuario" required>

            <input name="password" type="password" class="form-control mb-3" placeholder="Password" required>

            <button class="btn btn-primary btn-block">Entrar</button>

        </form>

    </div>
</div>

</body>
</html>