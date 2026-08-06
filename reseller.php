<?php
include "config.php";
include "auth.php";

if($_SESSION['role']!="reseller"){
    exit("No autorizado");
}

include "includes/header.php";
?>

<h3>💰 Panel Reseller</h3>

<div class="alert alert-info">
Créditos: <?= $_SESSION['credits'] ?>
</div>

<table class="table">
<thead>
<tr>
<th>User</th>
<th>Exp</th>
<th>Status</th>
</tr>
</thead>

<tbody id="usersTable"></tbody>

</table>

<script>

function loadUsers(){
$.get("api/users.php",function(data){
let users = JSON.parse(data)
let html=""
users.forEach(u=>{
html+=`
<tr>
<td>${u.user}</td>
<td>${u.expdate}</td>
<td>${u.status==1?"ON":"OFF"}</td>
</tr>
`
})
$("#usersTable").html(html)
})
}

loadUsers()

</script>

<?php include "includes/footer.php"; ?>