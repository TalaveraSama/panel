<?php
include "_secure.php";
if ($ROLE !== 'admin') { http_response_code(403); exit("Solo administradores"); }
?>

<h3>💰 Resellers</h3>

<button onclick="crearReseller()" class="btn btn-success mb-2">+ Crear Reseller</button>

<table class="table table-bordered">
<thead>
<tr>
<th>ID</th>
<th>Usuario</th>
<th>Créditos</th>
<th>Acciones</th>
</tr>
</thead>

<tbody id="resellers"></tbody>
</table>

<script>

function escR(s){
 return String(s).replace(/[&<>"']/g, m => ({
  '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'
 }[m]));
}

function loadResellers(){

fetch('api/resellers.php')
.then(r=>r.json())
.then(res=>{

let html="";
let data = Array.isArray(res) ? res : (res.data || []);

if(!Array.isArray(data)){ console.log("Error data:", res); return; }

data.forEach(r=>{
html+=`
<tr>
<td>${escR(r.id)}</td>
<td>${escR(r.username)}</td>
<td>${escR(r.credits)}</td>
<td>
<button onclick="addCredits(${r.id})" class="btn btn-info btn-sm">💰 +Créditos</button>
<button onclick="editReseller(${r.id},'${encodeURIComponent(r.username)}',${r.credits})" class="btn btn-warning btn-sm">✏</button>
<button onclick="deleteReseller(${r.id})" class="btn btn-danger btn-sm">🗑</button>
</td>
</tr>`;
});

document.getElementById('resellers').innerHTML = html;

})
.catch(e=>console.log("ERROR:", e));

}

function crearReseller(){
let u=prompt("Usuario:");
if(!u) return;
let p=prompt("Password (mín. 6):");
if(!p) return;
let c=prompt("Créditos:",10);

fetch('api/create_reseller.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`username=${encodeURIComponent(u)}&password=${encodeURIComponent(p)}&credits=${parseInt(c)||0}`
})
.then(r=>r.json())
.then(d=>{ if(d.error) alert(d.error); loadResellers(); });
}

function editReseller(id,userEnc,credits){
let nuevo = prompt("Usuario:", decodeURIComponent(userEnc));
if(!nuevo) return;
let c = prompt("Créditos:", credits);
let p = prompt("Nuevo password (vacío = no cambiar):","");

fetch('api/edit_reseller.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}&username=${encodeURIComponent(nuevo)}&credits=${parseInt(c)||0}&password=${encodeURIComponent(p)}`
})
.then(r=>r.json())
.then(d=>{ if(d.error) alert(d.error); loadResellers(); });
}

function addCredits(id){
let c = prompt("Créditos a añadir (negativo para restar):", 10);
if(c === null) return;

fetch('api/add_credits.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}&credits=${parseInt(c)||0}`
})
.then(r=>r.json())
.then(d=>{ if(d.error) alert(d.error); loadResellers(); });
}

function deleteReseller(id){
if(!confirm("¿Eliminar reseller y TODOS sus usuarios?")) return;

fetch('api/delete_reseller.php',{
method:'POST',
headers:{'Content-Type':'application/x-www-form-urlencoded'},
body:`id=${id}`
})
.then(r=>r.json())
.then(d=>{ if(d.error) alert(d.error); loadResellers(); });
}

loadResellers();

</script>
