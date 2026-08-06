<?php
include "config.php";
include "auth.php";

if($_SESSION['role']!="admin"){
    exit("No autorizado");
}

include "includes/header.php";
?>

<h3>👑 Panel Admin</h3>

<!-- DASHBOARD -->
<div class="row">

<div class="col-md-3">
<div class="small-box bg-info">
<div class="inner">
<h3 id="totalUsers">0</h3>
<p>Total Usuarios</p>
</div>
</div>
</div>

<div class="col-md-3">
<div class="small-box bg-success">
<div class="inner">
<h3 id="activeUsers">0</h3>
<p>Activos</p>
</div>
</div>
</div>

<div class="col-md-3">
<div class="small-box bg-danger">
<div class="inner">
<h3 id="disabledUsers">0</h3>
<p>Bloqueados</p>
</div>
</div>
</div>

<div class="col-md-3">
<div class="small-box bg-warning">
<div class="inner">
<h3 id="onlineUsers">0</h3>
<p>Online</p>
</div>
</div>
</div>

</div>

<hr>

<!-- USUARIOS -->
<h4>Usuarios</h4>

<button class="btn btn-success mb-3" onclick="createUser()">Crear Usuario</button>

<table class="table table-bordered">
<thead>
<tr>
<th>ID</th>
<th>User</th>
<th>Pass</th>
<th>Exp</th>
<th>Conn</th>
<th>Status</th>
<th>Acción</th>
</tr>
</thead>
<tbody id="usersTable"></tbody>
</table>

<hr>

<!-- ONLINE -->
<h4>Usuarios Online</h4>

<table class="table table-bordered">
<thead>
<tr>
<th>User</th>
<th>IP</th>
<th>Tiempo</th>
</tr>
</thead>
<tbody id="onlineTable"></tbody>
</table>

<hr>

<!-- RESELLERS -->
<h4>Resellers</h4>

<button class="btn btn-primary mb-3" onclick="createReseller()">Crear Reseller</button>

<table class="table table-bordered">
<thead>
<tr>
<th>ID</th>
<th>User</th>
<th>Créditos</th>
</tr>
</thead>
<tbody id="resellerTable"></tbody>
</table>

<script>

/* STATS */
function loadStats(){
$.get("api/stats.php",function(r){
let s = JSON.parse(r)
$("#totalUsers").text(s.total)
$("#disabledUsers").text(s.disabled)
$("#activeUsers").text(s.total - s.disabled)
$("#onlineUsers").text(s.online)
})
}

/* USERS */
function loadUsers(){
$.get("api/users.php",function(data){
let users = JSON.parse(data)
let html=""
users.forEach(u=>{
html+=`
<tr>
<td>${u.id}</td>
<td>${u.user}</td>
<td>${u.pass}</td>
<td>${u.expdate}</td>
<td>${u.max_conn}</td>
<td>${u.status==1?"ON":"OFF"}</td>
<td>
<button class="btn btn-warning btn-sm" onclick="toggle('${u.user}',${u.status})">ON/OFF</button>
<button class="btn btn-danger btn-sm" onclick="deleteUser('${u.user}')">DEL</button>
</td>
</tr>
`
})
$("#usersTable").html(html)
})
}

/* ONLINE */
function loadOnline(){
$.get("api/online.php",function(data){
let users = JSON.parse(data)
let html=""
users.forEach(u=>{
html+=`<tr><td>${u.user}</td><td>${u.ip}</td><td>${u.time}s</td></tr>`
})
$("#onlineTable").html(html)
})
}

/* CREATE */
function createUser(){
let user=prompt("User")
let pass=prompt("Pass")
let exp=prompt("Exp","2030-12-31")
let conn=prompt("Conn","1")

$.post("api/create.php",{user,pass,expdate:exp,conn},function(){
loadUsers(); loadStats();
})
}

/* DELETE */
function deleteUser(user){
$.post("api/delete.php",{user},function(){
loadUsers(); loadStats();
})
}

/* TOGGLE */
function toggle(user,status){
let s = status==1?0:1
$.post("api/disable.php",{user,disabled:s},function(){
loadUsers(); loadStats();
})
}

/* RESELLERS */
function loadResellers(){
$.get("api/resellers.php",function(data){
let r = JSON.parse(data)
let html=""
r.forEach(x=>{
html+=`<tr><td>${x.id}</td><td>${x.username}</td><td>${x.credits}</td></tr>`
})
$("#resellerTable").html(html)
})
}

function createReseller(){
let user=prompt("User")
let pass=prompt("Pass")
let credits=prompt("Credits","10")

$.post("api/create_reseller.php",{user,pass,credits},function(){
loadResellers()
})
}

/* INIT */
loadUsers()
loadStats()
loadOnline()
loadResellers()

setInterval(loadOnline,5000)
setInterval(loadStats,5000)

</script>

<?php include "includes/footer.php"; ?>