<?php include "_secure.php"; ?>

<h3>👤 Usuarios</h3>

<div class="mb-2 d-flex">
<input id="search" class="form-control mr-2" placeholder="Buscar..." onkeyup="load()">

<select id="limit" class="form-control w-auto" onchange="load()">
<option value="10">10</option>
<option value="20">20</option>
<option value="50">50</option>
<option value="100">100</option>
</select>

<button onclick="crear()" class="btn btn-success ml-2">+ Crear</button>
</div>

<table class="table table-bordered">
<thead>
<tr>
<th>ID</th>
<th>User</th>
<th>Expira</th>
<th>Max</th>
<th>Online</th>
<th>IP</th>
<th>Tiempo</th>
<th>Canal</th>
<th>Acciones</th>
</tr>
</thead>

<tbody id="list"></tbody>
</table>

<div id="pagination"></div>

<script>

/* 🔒 escape XSS */
function e(s){
 return String(s).replace(/[&<>"']/g, m => ({
  '&':'&amp;','<':'&lt;','>':'&gt;',
  '"':'&quot;',"'":'&#039;'
 }[m]));
}

if(typeof page === 'undefined'){ var page = 1; }

function load(){

let search = document.getElementById('search').value;
let limit  = parseInt(document.getElementById('limit').value);

Promise.all([

fetch(`api/users.php?page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`)
 .then(r=>r.json()),

fetch('api/ncam_status.php').then(r=>r.json())

])
.then(([usersRes, oscam])=>{

if(!usersRes || !usersRes.data) return;

let html="";

usersRes.data.forEach(u=>{

let online = oscam[u.user];
let ip = online ? online.ip : '-';

html+=`
<tr>
<td>${e(u.id)}</td>
<td>${e(u.user)}</td>
<td>${e(u.expdate)}</td>
<td>${e(u.max_conn)}</td>

<td>
${online ? '<span class="badge bg-success">Online</span>' : '<span class="badge bg-secondary">Off</span>'}
${u.status==0 ? '<span class="badge bg-danger">Bloqueado</span>' : ''}
</td>

<td>${e(ip)}</td>
<td>${online ? e(online.time) : '-'}</td>
<td>${online ? e(online.channel) : '-'}</td>

<td>

<button onclick="toggle(${u.id})" title="${u.status==1?'Desactivar':'Activar'}"
class="btn btn-sm ${u.status==1?'btn-danger':'btn-success'}">⛔</button>

<button onclick="editUser(${u.id}, this)"
data-user="${encodeURIComponent(u.user)}"
data-exp="${e(u.expdate)}"
data-max="${e(u.max_conn)}"
class="btn btn-warning btn-sm">✏</button>

${online ? `<button onclick="killSession('${encodeURIComponent(u.user)}')" class="btn btn-info btn-sm" title="Desconectar">🔌</button>` : ''}

<button onclick="deleteUser(${u.id})" class="btn btn-danger btn-sm">🗑</button>

</td>
</tr>
`;

});

document.getElementById('list').innerHTML = html;

/* PAGINACIÓN */
let pages = Math.ceil(usersRes.total / limit);
let pag="";

for(let i=1;i<=pages;i++){
pag+=`<button onclick="go(${i})" class="btn btn-sm ${i==page?'btn-primary':'btn-light'}">${i}</button> `;
}

document.getElementById('pagination').innerHTML=pag;

})
.catch(err=>console.log(err));
}

function go(p){
page = p;
load();
}

/* CRUD */

function crear(){
let u=prompt("Usuario (letras, números, . _ -):");
if(!u) return;
let p=prompt("Password:");
if(!p) return;
let d=prompt("Días:",30);
let m=prompt("Conexiones máximas:",1);

fetch('api/create_user.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`username=${encodeURIComponent(u)}&password=${encodeURIComponent(p)}&days=${parseInt(d)||30}&max_conn=${parseInt(m)||1}`
})
.then(r=>r.json())
.then(d=>{
if(d.error) alert(d.error);
load();
});
}

function toggle(id){
fetch('api/toggle_user.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}`
}).then(()=>load());
}

function deleteUser(id){
if(!confirm("¿Eliminar usuario?")) return;

fetch('api/delete_user.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}`
}).then(()=>load());
}

function killSession(userEnc){
let user = decodeURIComponent(userEnc);
if(!confirm("¿Desconectar a " + user + "?")) return;

fetch('api/kill_user.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`user=${encodeURIComponent(user)}`
})
.then(r=>r.json())
.then(d=>{
if(!d.ok) alert(d.msg || 'No se pudo desconectar');
load();
});
}

function editUser(id, el){

let user = decodeURIComponent(el.dataset.user);
let max  = el.dataset.max;

let nuevo = prompt("Usuario:", user);
if(!nuevo) return;
let password = prompt("Nuevo Password (vacío = no cambiar):","");
let dias = prompt("Renovar días (0 = no cambiar):", 0);
let maxConn = prompt("Conexiones máximas:", max);

fetch('api/edit_user.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}&user=${encodeURIComponent(nuevo)}&password=${encodeURIComponent(password)}&days=${parseInt(dias)||0}&max_conn=${parseInt(maxConn)||1}`
})
.then(r=>r.json())
.then(d=>{
if(d.error) alert(d.error);
load();
});

}

/* INIT */
load();

/* 🔒 INTERVAL CONTROLADO */
if(!window.usersInterval){
window.usersInterval = setInterval(()=>{
if(document.getElementById('list')){
load();
}
}, 10000);
}

</script>
