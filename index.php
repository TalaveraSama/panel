<?php
include "auth.php";
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Panel</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
<script src="https://cdn.jsdelivr.net/npm/jquery"></script>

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
</style>

</head>

<body class="hold-transition sidebar-mini">

<div class="wrapper">

<nav class="main-header navbar">
<span>
Bienvenido <?= $_SESSION['username'] ?> 
(<?= $_SESSION['role'] ?> | 💰 <?= $_SESSION['credits'] ?>)
</span>

<a href="logout.php" class="ml-3 text-danger">Salir</a>
</nav>

<aside class="main-sidebar elevation-4">

<a class="brand-link text-center">NCam Panel</a>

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

<?php if($_SESSION['role'] == 'admin'): ?>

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

/* 🔒 FETCH GLOBAL SEGURO */
const oldFetch = window.fetch;

window.fetch = function(url, options = {}) {

    if (!options.headers) options.headers = {};

    /* 🔥 HEADER AJAX */
    options.headers['X-Requested-With'] = 'XMLHttpRequest';

    /* 🔥 CSRF AUTO */
    if (options.method === "POST") {
        if (typeof options.body === "string") {
            options.body += "&csrf=" + CSRF;
        }
    }

    return oldFetch(url, options);
};


/* 🔥 LOAD PAGE (FIX TOTAL SPA) */
function loadPage(page, el){

/* guardar página */
localStorage.setItem("page", page);

/* 🔥 limpiar intervalos */
if(window.onlineInterval){
    clearInterval(window.onlineInterval);
    window.onlineInterval = null;
}

/* loader */
$("#content").html("<div class='text-center'>⏳ Cargando...</div>");

/* cargar contenido */
$.ajax({
url: "pages/" + page + ".php",
headers: {'X-Requested-With':'XMLHttpRequest'},
success: function(data){

    $("#content").html(data);

    if(page === "online" && typeof loadOnline === "function"){
        loadOnline();
    }

}
});

/* menú activo */
$('.nav-link').removeClass('active');
if(el) $(el).addClass('active');

}


/* 🔥 INIT */
$(document).ready(function(){

let page = localStorage.getItem("page") || "dashboard";
loadPage(page);

});

</script>

</body>
</html>