<?php include "_secure.php"; ?>

<h3>Usuarios Online</h3>

<table class="table table-bordered">
<thead>
<tr>
<th>User</th>
<th>IP</th>
<th>Tiempo</th>
<th>Canal</th>
</tr>
</thead>

<tbody id="online"></tbody>
</table>

<script>

/* 🔥 función principal */
function loadOnline(){

let table = document.getElementById('online');

/* evitar error si cambias de página */
if(!table) return;

/* loading */
table.innerHTML = "<tr><td colspan='4'>⏳ Cargando...</td></tr>";

fetch('api/online.php',{
headers:{'X-Requested-With':'XMLHttpRequest'}
})
.then(r=>r.json())
.then(data=>{

let html="";

if(!data || data.length === 0){

html = "<tr><td colspan='4'>Sin usuarios online</td></tr>";

}else{

data.forEach(u=>{

html+=`
<tr>
<td><b>${u.user}</b></td>
<td id="ip-${u.ip}">${u.ip}</td>
<td>${u.time}</td>
<td>${u.channel}</td>
</tr>
`;

});

}

table.innerHTML = html;

})
.catch(e=>{
console.log("ERROR:", e);
table.innerHTML = "<tr><td colspan='4'>Error cargando datos</td></tr>";
});

}

/* 🔥 intervalo global controlado */
window.onlineInterval = setInterval(()=>{

if(document.getElementById('online')){
loadOnline();
}

}, 5000);

</script>