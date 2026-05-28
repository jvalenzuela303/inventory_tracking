<?php
// Definir usuario al inicio del archivo
$usuario = $_settings->userdata('id') ?? 0;
$es_admin = $_settings->userdata('type') == 1;

// Modo colaboración: el colaborador ingresa datos bajo el ID del usuario principal
$colaborar_con = isset($_GET['colaborar_con']) ? intval($_GET['colaborar_con']) : 0;
$colaborar_nombre = '';
if ($colaborar_con > 0) {
    $qry_cu = $conn->query("SELECT firstname, lastname FROM users WHERE id = '$colaborar_con'");
    if ($qry_cu->num_rows > 0) {
        $cu = $qry_cu->fetch_assoc();
        $colaborar_nombre = htmlspecialchars($cu['firstname'] . ' ' . $cu['lastname']);
    } else {
        $colaborar_con = 0; // ID inválido, ignorar
    }
}

$encabezado = '';
if(isset($_GET['id'])){
    $type = $_GET['type'];

    // Si hay colaboración, cargar notas del usuario principal; si no, del usuario actual
    $usuario_notas = ($colaborar_con > 0) ? $colaborar_con : $usuario;
    $qry = $conn->query("SELECT * FROM inventario_list where cm_id = '{$_GET['id']}' and usuario_id = '$usuario_notas'");
    if($qry->num_rows >0){
    while($row=$qry->fetch_assoc()):
        switch ($type) {
    case 'bodega':
        $detalle = $row['detalle_bodega'];
        break;
    case 'anden':
        $detalle = $row['detalle_anden'];
        break;
    case 'pasillo':
        $detalle = $row['detalle_pasillo'];
        break;
    case 'filtrado':
        $detalle = $row['detalle_filtrado'];
        break;
    case 'segundo_piso':
        $detalle = $row['detalle_segundo_piso'];
        break;
    case 'sala':
        $detalle = $row['detalle_sala'];
        break;
    }
    endwhile;
 }
}

?>
<style>
    select[readonly].select2-hidden-accessible + .select2-container {
        pointer-events: none;
        touch-action: none;
        background: #eee;
        box-shadow: none;
    }

    select[readonly].select2-hidden-accessible + .select2-container .select2-selection {
        background: #eee;
        box-shadow: none;
    }

    
</style>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h4 class="card-title"><?php echo $_GET['f'] == 'e' ? 'Editar Inventario ' : 'Realizar Inventario' ?></h4>
    </div>
    <div class="card-body">
        <form action="" id="sale-form">
            <input type="hidden" name="id" value="<?php echo isset($_GET['id']) ? $_GET['id'] : '' ?>">
            <input type="hidden" name="usuario" value="<?php echo $usuario ?>">
            <input type="hidden" name="colaborar_con" value="<?php echo $colaborar_con ?>">

            <?php if($colaborar_con > 0 && $colaborar_nombre): ?>
            <div class="alert alert-info py-2 mb-3">
                <i class="fa fa-users mr-2"></i>
                Modo colaboración: estás ingresando datos para <strong><?php echo $colaborar_nombre ?></strong>.
                Los productos se guardarán bajo su nombre.
            </div>
            <?php endif; ?>

                 <fieldset>                    
                    <div class="row justify-content-center align-items-end">
                    <?php 
                                $item_arr = array();                                
                                $item = $conn->query("SELECT * FROM `productos` order by `cod` asc");
                                while($row=$item->fetch_assoc()):
                                    $item_arr[$row['cod']] = $row;                                
                                endwhile;

                                $qryh = $conn->query("SELECT * FROM historico where id = '{$_GET['id']}'");
                                while($row=$qryh->fetch_assoc()):
                                  $id_hist = $row['id'];                                
                                  $nombre_archivo = $row['nombre_archivo'];
                                endwhile;
                    ?>                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="supplier_id" class="control-label" >Nombre archivo carga masiva</label>
                            <select id="supplier_id" name="supplier_id" class="custom-select select2">
                            <option value="<?php echo $id_hist ?>"> <?php echo $nombre_archivo ?></option>                               
                            </select>
                        </div>                        
                    </div>
                   
                    <div class="col-md-6">  
                        <div class="form-group">
					        <label for="type" class="control-label">Sitio</label>
					        <select name="type" id="type" class="custom-select" required>                            
						     <option value="<?php echo $type ?>" <?php echo isset($type) && $type == 'bodega' ? 'selected': '' ?>><?php echo $type ?></option>						  
					        </select>
				        </div>                                                
                    </div>     
                        
                </fieldset>
                <hr>
                <fieldset>
                    <legend class="text-info">Detalle</legend>
                    <div class="row justify-content-center align-items-end">
                            <?php
                                $item_arr = array();
                                $cost_arr = array();
                                $item = $conn->query("SELECT * FROM `productos` WHERE activo = 1 ORDER BY `cod` ASC, `id` ASC");
                                while($row=$item->fetch_assoc()):
                                    // Usar ID como clave única
                                    $item_arr[$row['id']] = $row;
                                endwhile;
                            ?>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="item_id" class="control-label">Producto</label>
                                <select  id="item_id" class="custom-select select2">
                                    <option disabled selected></option>
                                    <?php foreach($item_arr as $k =>$v): ?>
                                        <option value="<?php echo $k ?>"> <?php echo $v['cod'] ."# ". $v['descripcion'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="unit" class="control-label">Cantidad</label>
                                <input type="text" class="validanumericos form-control rounded-0" id="unit">
                            </div>
                        </div>
                         <div class="col-md-2 text-center">
                            <div class="form-group">
                                <button type="button" class="btn btn-flat btn-sm btn-primary" id="add_to_list">Agregar</button>
                            </div>
                        </div>
                        <div class="col-md-3">
                        </div>
                       
                </fieldset>
                <hr>
                <table class="table table-striped table-bordered" id="list">
                    <colgroup>
                        <col width="5%">
                        <col width="25%">
                        <col width="45%">
                        <col width="25%">                        
                    </colgroup>
                    <thead>
                        <tr class="text-light bg-navy">
                            <th class="text-center py-1 px-2"></th>
                            <th class="text-center py-1 px-2">Sitio</th>
                            <th class="text-center py-1 px-2">Producto</th>
                            <th class="text-center py-1 px-2">Cantidad</th>                           
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        
                        $sitio_arr = array();
                        $campos_validos = [$type];
                        if($_GET['f'] == 'e'):
                        // Mostrar todos los productos inventariados por todos los usuarios
                        // Ordenar por i.id DESC para mostrar los más recientes primero
                        $qry = $conn->query("SELECT p.*, i.id, i.product_id, i.usuario_id, i.ingresado_por, i.bodega, i.anden, i.pasillo, i.filtrado, i.segundo_piso, i.sala, u.firstname, u.lastname, u2.firstname as inp_firstname, u2.lastname as inp_lastname FROM inventario i INNER JOIN productos p ON p.id = i.product_id LEFT JOIN users u ON u.id = i.usuario_id LEFT JOIN users u2 ON u2.id = i.ingresado_por WHERE i.cm_id = '{$_GET['id']}' ORDER BY i.id DESC");
                        while($row = $qry->fetch_assoc()):

                           $item = $row['cod'].'#'.$row['descripcion'];
                           $sitios = [
                                        'bodega' => $row['bodega'],
                                        'anden' => $row['anden'],
                                        'pasillo' => $row['pasillo'],
                                        'filtrado' => $row['filtrado'],
                                        'segundo_piso' => $row['segundo_piso'],
                                        'sala' => $row['sala']
                                    ];
                           foreach ($sitios as $sitio => $cantidad) {
                            if (!in_array($sitio, $campos_validos)) {
                                 continue;
                            }
                            if ($cantidad > 0) {
                                $inv_id = $row['id'];
                                $inv_usuario_id = $row['usuario_id'];
                                $inv_usuario_nombre = trim($row['firstname'] . ' ' . $row['lastname']);
                                // Quién ingresó físicamente (puede diferir del dueño si hubo colaboración)
                                $ingresado_por_id = $row['ingresado_por'];
                                $ingresado_por_nombre = ($ingresado_por_id && $ingresado_por_id != $inv_usuario_id)
                                    ? trim($row['inp_firstname'] . ' ' . $row['inp_lastname'])
                                    : '';
                                // El producto es "mío" si soy el dueño o si soy el colaborador activo del dueño
                                $es_mi_producto = ($inv_usuario_id == $usuario) || ($colaborar_con > 0 && $inv_usuario_id == $colaborar_con);
                                $puede_eliminar = ($es_mi_producto || $es_admin);
                                $sitio_arr[$row['product_id'].$sitio] = $row['product_id'].$sitio; // Usar product_id (ID único del producto)
                                //$log = "=== sitio: $inv_id \n";
			                    //file_put_contents("logs/logs.txt", $log, FILE_APPEND);
                        ?>
                        <tr <?php echo !$es_mi_producto ? 'style="background-color: #f8f9fa;"' : '' ?>>
                            <td class="py-1 px-2 text-center">
                                <?php if($puede_eliminar): ?>
                                    <button class="btn btn-outline-danger btn-sm rem_row" type="button"><i class="fa fa-times"></i></button>
                                <?php else: ?>
                                    <button class="btn btn-outline-secondary btn-sm" type="button" disabled title="Solo puedes eliminar tus propios registros"><i class="fa fa-lock"></i></button>
                                <?php endif; ?>
                                    <span class="visible"></span>
                                    <input type="hidden" name="inv[]" value="<?php echo $inv_id ?>">
                                    <input type="hidden" name="item_id[]" value="<?php echo $item ?>">
                                    <input type="hidden" name="unit[]" value="<?php echo $cantidad ?>">
                                    <input type="hidden" name="type[]" value="<?php echo $sitio ?>">
                            </td>
                            <td class="py-1 px-2  type">
                            <?php echo $sitio ?>
                            <?php if(!$es_mi_producto): ?>
                                <br><small class="text-muted">(<?php echo $inv_usuario_nombre ?>)</small>
                            <?php endif; ?>
                            </td>
                            <td class="py-1 px-2  item">
                            <?php echo $item ?>
                            </td>
                            <td class="py-1 px-2  unit">
                            <?php echo $cantidad ?>
                            <?php if($ingresado_por_nombre): ?>
                                <br><small class="text-info" title="Ingresado por"><i class="fa fa-keyboard-o"></i> <?php echo $ingresado_por_nombre ?></small>
                            <?php endif; ?>
                            </td>
                        </tr>
                        <?php    }
                            }           ?>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>                    
                </table>
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="remarks" class="text-info control-label">Mensaje</label>                            
                            <textarea name="remarks" id="remarks" rows="3" class="form-control rounded-0"><?php echo isset($detalle) ? $detalle : '' ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="card-footer py-1 text-center">
        <button class="btn btn-flat btn-primary" type="submit" form="sale-form">Guardar</button>
        <a class="btn btn-flat btn-dark" href="<?php echo base_url.'/admin?page=sales' ?>">Cancelar</a>
    </div>
</div>
<table id="clone_list" class="d-none">
    <tr>        
        <td class="py-1 px-2 text-center">
            <button class="btn btn-outline-danger btn-sm rem_row" type="button"><i class="fa fa-times"></i></button>
            <span class="visible"></span>
            <input type="hidden" name="inv[]">
            <input type="hidden" name="item_id[]">
            <input type="hidden" name="unit[]">
            <input type="hidden" name="type[]">                                  
        </td>         
        <td class="py-1 px-2 text-rigth type">                        
        </td>
        <td class="py-1 px-2 text-rigth item">
        </td>
        <td class="py-1 px-2  unit">
        </td>                
    </tr>
</table>
<script>
    var items = $.parseJSON('<?php echo json_encode($item_arr) ?>')
    var sitio = $.parseJSON('<?php echo json_encode($sitio_arr) ?>')
    
    $(function(){
        $('.select2').select2({
            placeholder:"selecciona aqui",
            width:'resolve',
        })

        $('#add_to_list').click(function(){

            var type = $('#type').val()
            var item = $('#item_id').val()
            var unit = $('#unit').val()
            var supplier = $('#supplier_id').val()

            if(supplier == '' || supplier == null){
                alert_toast('seleccione archivo de carga masiva','error');
                return false;
            }
            var item_name = items[item].cod || 'N/A';
            var item_description = items[item].descripcion || 'N/A';
            var tr = $('#clone_list tr').clone()
            if(item == '' || type == '' || unit == '' ){
                alert_toast('Form Item textfields are required.','warning');
                return false;
            }

            if($('table#list tbody').find('tr[data-id="'+item+type+'"]').length > 0 ){
                alert_toast('Item is already exists on the list.','error');
                return false;
            }
            tr.find('[name="item_id[]"]').val(item)
            tr.find('[name="unit[]"]').val(unit)
            tr.find('[name="type[]"]').val(type)
            tr.attr('data-id',item+type)

            tr.find('.item').html(item_name+"# "+item_description)
            tr.find('.type').text(type)
            tr.find('.unit').text(unit)
            // Usar prepend para mostrar los más recientes primero
            $('table#list tbody').prepend(tr)
            //calc()
            $('#item_id').val('').trigger('change')
            $('#unit').val('')
            $("#type").val(type)
            tr.find('.rem_row').click(function(){
                rem($(this))
            })
            //calc()
            $('#supplier_id').attr('readonly','readonly')
            $('#type').attr('readonly','readonly')
        })

        $('#sale-form').submit(function(e){
			e.preventDefault();
            var _this = $(this)

            // LOG DE DEPURACIÓN - Ver qué se envía
            var formData = new FormData($(this)[0]);
            console.log("=== DATOS DEL FORMULARIO ===");
            console.log("type (select):", $('#type').val());
            console.log("remarks:", $('#remarks').val());
            for (var pair of formData.entries()) {
                console.log(pair[0] + ': ' + pair[1]);
            }
            console.log("===========================");

			 $('.err-msg').remove();
			start_loader();
			$.ajax({
				url:_base_url_+"classes/Master.php?f=save_inv",
				data: formData,
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                type: 'POST',
                dataType: 'json',
				error:err=>{
					console.log(err)
					alert_toast("Error Interno",'error');
					end_loader();
				},
				success:function(resp){
					if(resp.status == 'success'){
						location.replace(_base_url_+"admin/?page=sales/view_sales&id="+resp.id);
					}else if(resp.status == 'failed' && !!resp.msg){
                        var el = $('<div>')
                            el.addClass("alert alert-danger err-msg").text(resp.msg)
                            _this.prepend(el)
                            el.show('slow')
                            end_loader()
                    }else{
						alert_toast("An error occured",'error');
						end_loader();
                        console.log(resp)
					}
                    $('html,body').animate({scrollTop:0},'fast')
				}
			})
		})        
        
        //if('<?php //echo (isset($_GET['id']) && $_GET['id'] > 0)  ?>' == 1){          
            
            //$('#supplier_id').attr('readonly','readonly')
            $('table#list tbody tr .rem_row').click(function(){
                rem($(this))
            })                            
        //}
        
    })

    function rem(_this){
        if(confirm("Estas seguro de eliminar este item?")){

            _this.closest('tr').remove()                    
            var item = _this.closest('tr').find('[name="item_id[]"]').val()
            var unit = _this.closest('tr').find('[name="unit[]"]').val()
            var id   = _this.closest('tr').find('[name="inv[]"]').val()
            var type = _this.closest('tr').find('[name="type[]"]').val()
            
            if(id != '' && id > 0){                
                
                $.ajax({
                    url:_base_url_+"classes/Master.php?f=delete_prod",
                    method:'POST',
                    data: {id: id, item: item, type: type, colaborar_con: <?php echo $colaborar_con ?>},
                    dataType:'json',
                    error:err=>{
                        console.log(err)
                        alert_toast("Error Interno",'error');
                
                    },
                    success:function(resp){
                        if(resp.status == 'success'){
                            alert_toast("Item eliminado correctamente",'success');
                
                        }else{
                            alert_toast("An error occured",'error');
                        }
                    }
                })
            }    
            if($('table#list tbody tr').length <= 0)
                $('#type').removeAttr('readonly')                
                        
        }else{
            return false;
        }                   
    }    
    

    $(function(){
     $('.validanumericos').keypress(function(e) {
	  if(isNaN(this.value + String.fromCharCode(e.charCode))) 
       return false;
      })
     .on("cut copy paste",function(e){
 	 e.preventDefault();
    });
});
    
</script>

