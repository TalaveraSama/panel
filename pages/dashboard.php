<?php include "_secure.php"; ?>

<h3>Dashboard</h3>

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
<div class="small-box bg-warning">
<div class="inner">
<h3 id="credits">0</h3>
<p>Créditos</p>
</div>
</div>
</div>

</div>

<script>

fetch('api/stats.php',{
headers:{'X-Requested-With':'XMLHttpRequest'}
})
.then(r=>r.json())
.then(d=>{

if(!d || d.error){
console.log("Error stats:", d);
return;
}

document.getElementById('total').innerText = d.total;
document.getElementById('active').innerText = d.active;
document.getElementById('credits').innerText = d.credits;

})
.catch(e=>{
console.log("Fetch error:", e);
});

</script>