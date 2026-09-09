<?php include "_secure.php"; ?>

<h3>📊 Dashboard</h3>

<div class="row">

<div class="col-lg-3">
<div class="small-box bg-info">
<div class="inner">
<h3 id="total">0</h3>
<p>Usuarios</p>
</div>
</div>
</div>

<div class="col-lg-3">
<div class="small-box bg-success">
<div class="inner">
<h3 id="active">0</h3>
<p>Activos</p>
</div>
</div>
</div>

<div class="col-lg-3">
<div class="small-box bg-primary">
<div class="inner">
<h3 id="online">0</h3>
<p>Online ahora</p>
</div>
</div>
</div>

<div class="col-lg-3">
<div class="small-box bg-warning">
<div class="inner">
<h3 id="credits">0</h3>
<p>Créditos</p>
</div>
</div>
</div>

</div>

<div id="oscamAlert"></div>

<?php if ($ROLE === 'admin'): ?>
<div class="mt-3">
<button class="btn btn-outline-info btn-sm" onclick="doSync()">⬇ Importar oscam.user desde OSCam</button>
<button class="btn btn-outline-warning btn-sm" onclick="doRebuild()">🔄 Rebuild + Reinit OSCam</button>
<span id="opResult" class="ml-2"></span>
</div>
<?php endif; ?>

<script>

function loadStats(){
fetch('api/stats.php')
.then(r=>r.json())
.then(d=>{

if(!d || d.error) return;

document.getElementById('total').innerText   = d.total;
document.getElementById('active').innerText  = d.active;
document.getElementById('online').innerText  = d.online;
document.getElementById('credits').innerText = d.credits;

document.getElementById('oscamAlert').innerHTML =
    d.oscam === 'ok'
    ? ''
    : "<div class='alert alert-danger'>⚠️ No hay conexión con la API de OSCam. Revisa host/puerto/credenciales en config.local.php y el httpallowed del servidor OSCam.</div>";

})
.catch(()=>{});
}

function doSync(){
document.getElementById('opResult').innerText = '⏳...';
fetch('api/sync.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:''})
.then(r=>r.json())
.then(d=>{
document.getElementById('opResult').innerText =
    d.ok ? `✅ Importados ${d.imported}/${d.total}` : `❌ ${d.error||'error'}`;
loadStats();
});
}

function doRebuild(){
document.getElementById('opResult').innerText = '⏳...';
fetch('api/rebuild_core.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:''})
.then(r=>r.json())
.then(d=>{
document.getElementById('opResult').innerText = d.result || JSON.stringify(d);
});
}

loadStats();

</script>
