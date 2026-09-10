<?php
/**
 * PANEL-OS 2 — Shell único (login + SPA)
 * El estado de sesión lo decide el frontend contra api.php?a=me
 */
require_once __DIR__ . '/app/bootstrap.php';

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PANEL-OS 2 — Administrador OSCam</title>
<link rel="stylesheet" href="assets/app.css">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛡</text></svg>">
</head>
<body>

<!-- ============ LOGIN ============ -->
<div id="view-login" class="login-wrap hidden">
  <form id="loginForm" class="login-card" autocomplete="off">
    <div class="login-logo">🛡</div>
    <h1>PANEL-OS <span class="v2">2</span></h1>
    <p class="sub">Administrador OSCam vía API</p>

    <div id="loginError" class="alert hidden"></div>

    <input id="loginUser" placeholder="Usuario" required maxlength="50" autofocus>
    <input id="loginPass" type="password" placeholder="Contraseña" required maxlength="72">
    <button type="submit" id="loginBtn">Entrar</button>
  </form>
</div>

<!-- ============ APP ============ -->
<div id="view-app" class="app hidden">

  <aside class="sidebar">
    <div class="brand">🛡 PANEL-OS <span class="v2">2</span></div>

    <nav id="nav">
      <a data-page="dashboard" class="active">📊 Dashboard</a>
      <a data-page="accounts">👤 Cuentas</a>
      <a data-page="online">🟢 Online</a>
      <a data-page="readers" class="admin-only">📡 Readers</a>
      <a data-page="log" class="admin-only">📜 Log OSCam</a>
      <a data-page="operators" class="admin-only">🛠 Operadores</a>
    </nav>

    <div class="side-footer">
      <div id="oscamBadge" class="oscam-badge">OSCam: <b>…</b></div>
      <div class="whoami"><span id="whoName">-</span> <span id="whoRole" class="tag"></span></div>
      <div class="credits">💰 <span id="whoCredits">-</span> créditos</div>
      <a href="#" id="logoutBtn" class="logout">⏻ Salir</a>
    </div>
  </aside>

  <main class="main">
    <div id="toast" class="toast hidden"></div>
    <div id="page"></div>
  </main>

</div>

<!-- ============ MODAL ============ -->
<div id="modal" class="modal-back hidden">
  <div class="modal">
    <h3 id="modalTitle"></h3>
    <div id="modalBody"></div>
    <div class="modal-actions">
      <button class="btn ghost" onclick="closeModal()">Cancelar</button>
      <button class="btn primary" id="modalOk">Guardar</button>
    </div>
  </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>
