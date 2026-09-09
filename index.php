<?php
/**
 * PANEL-OS 1.0.2 — Shell principal (SPA)
 */

require_once __DIR__ . '/auth.php';

$username = htmlspecialchars($_SESSION['username'] ?? '');
$role     = htmlspecialchars($ROLE);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= PANEL_NAME ?> — Panel OSCam</title>

<!-- Assets locales: sin CDNs externos -->
<link rel="stylesheet" href="assets/css/adminlte.min.css">
<script src="assets/js/jquery.min.js"></script>

<style>
body { background:#0f172a; color:#e2e8f0; }
.main-header { background:#020617 !important; color:#fff; }
.main-sidebar { background:linear-gradient(180deg,#020617,#0f172a); }
.content-wrapper { background:#0f172a; }
.table { background:#1e293b; color:#e2e8f0; }
.table th { background:#334155; }
.table td { background:#1e293b; }
.btn { border-radius:8px; transition:.2s; }
.btn:hover { transform:scale(1.05); }
.badge-role { background:#334155; }
#oscamState.ok { color:#4ade80; }
#oscamState.down { color:#f87171; }
</style>
</head>

<body class="hold-transition sidebar-mini">

<div class="wrapper">

<nav class="main-header navbar d-flex justify-content-between px-3">
<span>
Bienvenido <b><?= $username ?></b>
<span class="badge badge-role ml-1"><?= $role ?></span>
<span class="ml-2">💰 <span id="creditsTop">-</span></span>
<span class="ml-3">OSCam: <b id="oscamState">…</b></span>
</span>

<a href="logout.php" class="text-danger">Salir</a>
</nav>

<aside class="main-sidebar elevation-4">

<a class="brand-link text-center">🛡 <?= PANEL_NAME ?> <small style="font-size:.6em">v<?= PANEL_VERSION ?></small></a>

<div class="sidebar">
<nav>
<ul class="nav nav-pills nav-sidebar flex-column">

<li class="nav-item">
<a href="#" class="nav-link" onclick="loadPage('dashboard', this)">
<p>📊 Dashboard</p>
</a>
</li>

<li class="nav-item">
<a href="#" class="nav-link" onclick="loadPage('users', this)">
<p>👤 Usuarios</p>
</a>
</li>

<li class="nav-item">
<a href="#" class="nav-link" onclick="loadPage('online', this)">
<p>🟢 Online</p>
</a>
</li>

<?php if ($ROLE === 'admin'): ?>

<li class="nav-item">
<a href="#" class="nav-link" onclick="loadPage('resellers', this)">
<p>💰 Resellers</p>
</a>
</li>

<li class="nav-item">
<a href="#" class="nav-link" onclick="loadPage('admins', this)">
<p>🛠 Admins</p>
</a>
</li>

<?php endif; ?>

</ul>
</nav>
</div>

</aside>

<div class="content-wrapper p-3">
<div id="content"></div>
</div>

</div>

<script>

/* 🔒 CSRF SEGURO */
const CSRF = <?= json_encode($_SESSION['csrf'] ?? '') ?>;

/* 🔒 FETCH GLOBAL SEGURO (header AJAX + CSRF automático) */
const oldFetch = window.fetch;

window.fetch = function(url, options = {}) {

    if (!options.headers) options.headers = {};

    options.headers['X-Requested-With'] = 'XMLHttpRequest';
    options.headers['X-CSRF-Token'] = CSRF;

    if (options.method === "POST" && typeof options.body === "string") {
        options.body += "&csrf=" + encodeURIComponent(CSRF);
    }

    return oldFetch(url, options);
};

/* estado OSCam + créditos en la barra superior */
function refreshTopbar(){
    fetch('api/stats.php')
    .then(r=>r.json())
    .then(d=>{
        if(!d || d.error) return;
        document.getElementById('creditsTop').innerText = d.credits;
        let el = document.getElementById('oscamState');
        el.innerText = d.oscam === 'ok' ? 'ONLINE' : 'OFFLINE';
        el.className = d.oscam === 'ok' ? 'ok' : 'down';
    })
    .catch(()=>{});
}

/* 🔥 LOAD PAGE (SPA) */
function loadPage(page, el){

    localStorage.setItem("page", page);

    /* limpiar intervalos de páginas anteriores */
    ['onlineInterval','usersInterval'].forEach(k=>{
        if(window[k]){ clearInterval(window[k]); window[k] = null; }
    });

    $("#content").html("<div class='text-center'>⏳ Cargando...</div>");

    $.ajax({
        url: "pages/" + encodeURIComponent(page) + ".php",
        headers: {'X-Requested-With':'XMLHttpRequest'},
        success: function(data){
            $("#content").html(data);
            if(page === "online" && typeof loadOnline === "function"){
                loadOnline();
            }
        },
        error: function(){
            $("#content").html("<div class='alert alert-danger'>Error cargando la página</div>");
        }
    });

    $('.nav-link').removeClass('active');
    if(el) $(el).addClass('active');
}

/* INIT */
$(document).ready(function(){
    let page = localStorage.getItem("page") || "dashboard";
    loadPage(page);

    refreshTopbar();
    setInterval(refreshTopbar, 15000);
});

</script>

</body>
</html>
