<?php include "_secure.php"; ?>

<h3>Resellers</h3>

<table class="table table-bordered">
<thead>
<tr>
<th>ID</th>
<th>Usuario</th>
<th>Créditos</th>
</tr>
</thead>

<tbody id="resellers"></tbody>
</table>

<script>

function loadResellers(){

fetch('api/resellers.php',{
headers:{'X-Requested-With':'XMLHttpRequest'}
})
.then(r=>r.json())
.then(res=>{

let html="";

/* 🔥 FIX IMPORTANTE */
let data = res.data ? res.data : res;

/* SI VIENE VACIO */
if(!Array.isArray(data)){
console.log("Error data:", res);
return;
}

data.forEach(r=>{
html+=`
<tr>
<td>${r.id}</td>
<td>${r.username}</td>
<td>${r.credits}</td>
</tr>`;
});

document.getElementById('resellers').innerHTML = html;

})
.catch(e=>{
console.log("ERROR:", e);
});

}

loadResellers();

</script>