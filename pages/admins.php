<?php include "_secure.php"; ?>

<h3>Admins</h3>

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

function loadAdmins(){

fetch('api/admins.php',{
headers:{'X-Requested-With':'XMLHttpRequest'}
})
.then(r=>r.json())
.then(res=>{

let html="";

/* 🔥 FIX UNIVERSAL */
let data = res.data ? res.data : res;

if(!Array.isArray(data)){
console.log("Error:", res);
return;
}

data.forEach(a=>{
html+=`
<tr>
<td>${a.id}</td>
<td>${a.username}</td>
<td>${a.role}</td>
<td>${a.credits}</td>
<td>

<button onclick="editAdmin(${a.id},'${encodeURIComponent(a.username)}',${a.credits})" class="btn btn-warning btn-sm">✏</button>

<button onclick="deleteAdmin(${a.id})" class="btn btn-danger btn-sm">🗑</button>

</td>
</tr>`;
});

document.getElementById('admins').innerHTML = html;

})
.catch(e=>{
console.log("ERROR:", e);
});

}

/* ➕ CREAR */
function crearAdmin(){
let u=prompt("Usuario:");
let p=prompt("Password:");
let c=prompt("Créditos:",0);

fetch('api/create_admin.php',{
method:'POST',
headers:{
'Content-Type':'application/x-www-form-urlencoded',
'X-Requested-With':'XMLHttpRequest'
},
body:`username=${encodeURIComponent(u)}&password=${encodeURIComponent(p)}&credits=${c}`
}).then(()=>loadAdmins());
}

/* ✏ EDITAR */
function editAdmin(id,user,credits){

let nuevo = prompt("Usuario:", decodeURIComponent(user));
let c = prompt("Créditos:", credits);
let p = prompt("Nuevo password (opcional):");

fetch('api/edit_admin.php',{
method:'POST',
headers:{
'Content-Type':'application/x-www-form-urlencoded',
'X-Requested-With':'XMLHttpRequest'
},
body:`id=${id}&username=${encodeURIComponent(nuevo)}&credits=${c}&password=${encodeURIComponent(p)}`
}).then(()=>loadAdmins());
}

/* 🗑 ELIMINAR */
function deleteAdmin(id){
if(!confirm("Eliminar admin?")) return;

fetch('api/delete_admin.php',{
method:'POST',
headers:{
'Content-Type':'application/x-www-form-urlencoded',
'X-Requested-With':'XMLHttpRequest'
},
body:`id=${id}`
}).then(()=>loadAdmins());
}

loadAdmins();

</script>