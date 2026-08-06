</div>

<script>

/* actualizar créditos en vivo */
setInterval(()=>{
$.get("api/me.php",function(r){
let d = (typeof r === "string") ? JSON.parse(r) : r;
$("#credits").text(d.credits)
})
},3000);

</script>

</body>
</html>