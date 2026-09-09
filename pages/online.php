<?php include "_secure.php"; ?>

<h3>🟢 Usuarios Online <small class="text-muted" style="font-size:.6em">(datos en vivo desde la API OSCam)</small></h3>

<table class="table table-bordered">
<thead>
<tr>
<th>User</th>
<th>IP</th>
<th>Tiempo</th>
<th>Canal</th>
<th>Protocolo</th>
<th></th>
</tr>
</thead>

<tbody id="online"></tbody>
</table>

<script>

/* 🔒 escape XSS */
function esc(s){
 return String(s).replace(/[&<>"']/g, m => ({
  '&':'&amp;','<':'&lt;','>':'&gt;',
  '"':'&quot;',"'":'&#039;'
 }[m]));
}

function loadOnline(){

let table = document.getElementById('online');
if(!table) return;

fetch('api/online.php')
.then(r=>r.json())
.then(data=>{

let html="";

if(!Array.isArray(data) || data.length === 0){
    html = "<tr><td colspan='6'>Sin usuarios online</td></tr>";
}else{
    data.forEach(u=>{
        html+=`
        <tr>
        <td><b>${esc(u.user)}</b></td>
        <td>${esc(u.ip)}</td>
        <td>${esc(u.time)}</td>
        <td>${esc(u.channel)}</td>
        <td>${esc(u.protocol || '-')}</td>
        <td><button class="btn btn-danger btn-sm" onclick="killSession('${encodeURIComponent(u.user)}')">🔌 Kill</button></td>
        </tr>`;
    });
}

table.innerHTML = html;

})
.catch(()=>{
    if(table) table.innerHTML = "<tr><td colspan='6'>Error consultando la API de OSCam</td></tr>";
});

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
.then(()=>loadOnline());
}

/* intervalo global controlado */
window.onlineInterval = setInterval(()=>{
    if(document.getElementById('online')){
        loadOnline();
    }
}, 5000);

loadOnline();

</script>
