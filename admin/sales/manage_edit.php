<?php
require_once('../../config.php');
$current_user_id = $_SESSION['userdata']['id'] ?? 0;
$qry_users = $conn->query("SELECT id, firstname, lastname FROM users WHERE id != '$current_user_id' ORDER BY firstname ASC");
$usuarios_colab = [];
while($u = $qry_users->fetch_assoc()) {
    $usuarios_colab[] = $u;
}
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * FROM `historico` where id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }else{
        echo "<center><small class='text-muted'>Unkown Inventario ID.</small</center>";
        exit;
    }
}
?>
<style>
	img#cimg{
		height: 17vh;
		width: 25vw;
		object-fit: scale-down;
	}
</style>
<div class="container-fluid">
    <form action="" id="academic-form">
        <input type="hidden" name="id" id="id" value="<?php echo isset($id) ? $_GET['id'] : '' ?>">        
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="colaborar_con" class="control-label">Modo de trabajo</label>
                <select name="colaborar_con" id="colaborar_con" class="custom-select">
                    <option value="0">Trabajando solo</option>
                    <?php foreach($usuarios_colab as $u): ?>
                        <option value="<?php echo $u['id'] ?>">Colaborando con <?php echo htmlspecialchars($u['firstname'].' '.$u['lastname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 form-group">
					   <label for="type" class="control-label">Sitio</label>
					    <select name="type" id="type" class="custom-select" required>
						    <option value="bodega" <?php echo isset($type) && $type == 'bodega' ? 'selected': '' ?>>Bodega</option>
						     <option value="anden"> <?php echo isset($type) && $type == 'anden' ? 'selected': '' ?>Anden</option>
                             <option value="pasillo"> <?php echo isset($type) && $type == 'pasillo' ? 'selected': '' ?>Pasillo</option>
                             <option value="filtrado"> <?php echo isset($type) && $type == 'filtrado' ? 'selected': '' ?>Filtrado</option>
                             <option value="segundo_piso"> <?php echo isset($type) && $type == 'segundo_piso' ? 'selected': '' ?>2do Piso</option>
                             <option value="sala"> <?php echo isset($type) && $type == 'sala' ? 'selected': '' ?>Sala</option>
					    </select>
            </div>
        </div>        
    </form>
</div>
<script>
    $(function(){        
        $('#uni_modal #academic-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            var type = $('#type').val()
            var id = $('#id').val()            

            if(_this[0].checkValidity() == false){
                _this[0].reportValidity();
                return false;
            }
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=valid_site_edit",
				data: new FormData($(this)[0]),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                type: 'POST',
                dataType: 'json',
				error:err=>{
					console.log(err)
					alert_toast("An error occured",'error');
					end_loader();
				},
                success:function(resp){
                    if(resp.status == 'success'){
                        location.href="./?page=sales/manage_sale&f=e&id="+id+"&type="+type+"&colaborar_con="+$('#colaborar_con').val();
                    }else if(!!resp.msg){
                        el.addClass("alert-danger")
                        el.text(resp.msg)
                        _this.prepend(el)
                    }else{
                        el.addClass("alert-danger")
                        el.text("An error occurred due to unknown reason.")
                        _this.prepend(el)
                    }
                    el.show('slow')
                    $('html,body,.modal').animate({scrollTop:0},'fast')
                    end_loader();
                }
            })
        })
    })
</script>
