<?php include "_secure.php"; ?>

<h3>Usuarios</h3>

<div class="mb-2 d-flex">
<input id="search" class="form-control mr-2" placeholder="Buscar..." onkeyup="load()">

<select id="limit" class="form-control w-auto" onchange="load()">
<option value="10">10</option>
<option value="20">20</option>
<option value="50">50</option>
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

/* evitar redeclare */
if(typeof page === 'undefined'){
    var page = 1;
}

if(typeof flagCache === 'undefined'){
    var flagCache = {};
}

/* 🔒 bandera segura */
function getFlag(ip, id){

if(!ip || ip === '-' || flagCache[ip]) return;

/* validar IP */
if(!/^[0-9.]+$/.test(ip)) return;

fetch(`https://ipapi.co/${ip}/json/`)
.then(r=>r.json())
.then(data=>{

if(!data || !data.country_code) return;

let flag = data.country_code.toLowerCase();

flagCache[ip] = `
<img src="https://flagcdn.com/20x15/${flag}.png" 
style="margin-right:5px;border-radius:2px">
${e(ip)}
`;

let el = document.getElementById(id);
if(el){
el.innerHTML = flagCache[ip];
}

})
.catch(()=>{});

}

function load(){

let search = document.getElementById('search').value;
let limit = parseInt(document.getElementById('limit').value);

Promise.all([

fetch(`api/users.php?page=${page}&limit=${limit}&search=${encodeURIComponent(search)}`,{
headers:{'X-Requested-With':'XMLHttpRequest'}
}).then(r=>r.json()),

fetch('api/ncam_status.php',{
headers:{'X-Requested-With':'XMLHttpRequest'}
}).then(r=>r.json())

])
.then(([usersRes, ncam])=>{

if(!usersRes || !usersRes.data) return;

let html="";

usersRes.data.forEach(u=>{

let online = ncam[u.user] || ncam[encodeURIComponent(u.user)];
let ip = online ? online.ip : '-';

let ipId = "ip-"+u.id;

html+=`
<tr>
<td>${e(u.id)}</td>
<td>${e(u.user)}</td>
<td>${e(u.expdate)}</td>
<td>${e(u.max_conn)}</td>

<td>
${online ? '<span class="badge bg-success">Online</span>' : '<span class="badge bg-danger">Off</span>'}
</td>

<td id="${ipId}">${e(ip)}</td>
<td>${online ? e(online.time) : '-'}</td>
<td>${online ? e(online.channel) : '-'}</td>

<td>

<button onclick="toggle(${u.id})" class="btn btn-sm ${u.status==1?'btn-danger':'btn-success'}">⛔</button>

<button onclick="editUser(${u.id}, this)" 
data-user="${encodeURIComponent(u.user)}"
data-exp="${e(u.expdate)}"
data-max="${e(u.max_conn)}"
class="btn btn-warning btn-sm">✏</button>

<button onclick="deleteUser(${u.id})" class="btn btn-danger btn-sm">🗑</button>

</td>
</tr>
`;

if(ip !== '-'){
setTimeout(()=>getFlag(ip, ipId), 100);
}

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
.catch(e=>console.log(e));
}

function go(p){
page = p;
load();
}

/* CRUD */

function crear(){
let u=prompt("Usuario:");
let p=prompt("Password:");
let d=prompt("Días:",30);

if(!u || !p) return;

fetch('api/create_user.php',{
method:'POST',
headers:{
 'Content-Type':'application/x-www-form-urlencoded',
 'X-Requested-With':'XMLHttpRequest'
},
body:`username=${encodeURIComponent(u)}&password=${encodeURIComponent(p)}&days=${d}`
}).then(()=>load());
}

function toggle(id){
fetch('api/toggle_user.php',{
method:'POST',
headers:{
 'Content-Type':'application/x-www-form-urlencoded',
 'X-Requested-With':'XMLHttpRequest'
},
body:`id=${id}`
}).then(()=>load());
}

function deleteUser(id){
if(!confirm("Eliminar usuario?")) return;

fetch('api/delete_user.php',{
method:'POST',
headers:{
 'Content-Type':'application/x-www-form-urlencoded',
 'X-Requested-With':'XMLHttpRequest'
},
body:`id=${id}`
}).then(()=>load());
}

function editUser(id, el){

let user = decodeURIComponent(el.dataset.user);
let exp  = el.dataset.exp;
let max  = el.dataset.max;

let nuevo = prompt("Usuario:", user);
let password = prompt("Nuevo Password (vacío = no cambiar):","");
let dias = prompt("Días:", 0);
let maxConn = prompt("Max:", max);

fetch('api/edit_user.php',{
method:'POST',
headers:{
 'Content-Type':'application/x-www-form-urlencoded',
 'X-Requested-With':'XMLHttpRequest'
},
body:`id=${id}&user=${encodeURIComponent(nuevo)}&password=${encodeURIComponent(password)}&days=${dias}&max_conn=${maxConn}`
}).then(()=>load());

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