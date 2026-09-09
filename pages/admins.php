<?php
include "_secure.php";
if ($ROLE !== 'admin') { http_response_code(403); exit("Solo administradores"); }
?>

<h3>🛠 Admins</h3>

<button onclick="crearAdmin()" class="btn btn-success mb-2">+ Crear Admin</button>

<table class="table table-bordered">
<thead>
<tr>
<th>ID</th>
<th>Usuario</th>
<th>Rol</th>
<th>Créditos</th>
<th>Acciones</th>
</tr>
</thead>

<tbody id="admins"></tbody>
</table>

<script>

function escA(s){
 return String(s).replace(/[&<>"']/g, m => ({
  '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
 }[m]));
}

function loadAdmins(){

fetch('api/admins.php')
.then(r=>r.json())
.then(res=>{

let html="";
let data = Array.isArray(res) ? res : (res.data || []);

if(!Array.isArray(data)){ console.log("Error:", res); return; }

data.forEach(a=>{
html+=`
<tr>
<td>${escA(a.id)}</td>
<td>${escA(a.username)}</td>
<td>${escA(a.role)}</td>
<td>${escA(a.credits)}</td>
<td>
<button onclick="editAdmin(${a.id},'${encodeURIComponent(a.username)}',${a.credits})" class="btn btn-warning btn-sm">✏</button>
<button onclick="deleteAdmin(${a.id})" class="btn btn-danger btn-sm">🗑</button>
</td>
</tr>`;
});

document.getElementById('admins').innerHTML = html;

})
.catch(e=>console.log("ERROR:", e));

}

/* ➕ CREAR */
function crearAdmin(){
let u=prompt("Usuario:");
if(!u) return;
let p=prompt("Password (mín. 6):");
if(!p) return;
let c=prompt("Créditos:",0);

fetch('api/create_admin.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`username=${encodeURIComponent(u)}&password=${encodeURIComponent(p)}&credits=${parseInt(c)||0}`
})
.then(r=>r.json())
.then(d=>{ if(d.error) alert(d.error); loadAdmins(); });
}

/* ✏ EDITAR */
function editAdmin(id,userEnc,credits){
let nuevo = prompt("Usuario:", decodeURIComponent(userEnc));
if(!nuevo) return;
let c = prompt("Créditos:", credits);
let p = prompt("Nuevo password (vacío = no cambiar):","");

fetch('api/edit_admin.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}&username=${encodeURIComponent(nuevo)}&credits=${parseInt(c)||0}&password=${encodeURIComponent(p)}`
})
.then(r=>r.json())
.then(d=>{ if(d.error) alert(d.error); loadAdmins(); });
}

/* 🗑 ELIMINAR */
function deleteAdmin(id){
if(!confirm("¿Eliminar admin?")) return;

fetch('api/delete_admin.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}`
})
.then(r=>r.json())
.then(d=>{ if(d.error) alert(d.error); loadAdmins(); });
}

loadAdmins();

</script>
