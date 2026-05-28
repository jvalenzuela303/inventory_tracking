<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">Inventario</h3>        
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
            <div class="alert alert-info">
                <strong>Nota:</strong> Esta sección muestra el historial de cargas masivas para Inventario. Puedes agregar nuevos Inventarios, ver detalles o editar los existentes.
            </div>
			<table id="tabla-sales" class="table table-bordered table-striped dt-responsive tablas" width="100%">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Fecha</th>
                            <th>Nombre</th>                            
                            <th>Inventariados</th>
                            <th>Pendientes</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        $qry = $conn->query("SELECT h.id, h.nombre_archivo, h.fecha_carga, IFNULL(SUM(il.acumulado), 0) as total_productos, (SELECT COUNT(*) FROM productos p WHERE p.activo = 1 AND p.id NOT IN (SELECT DISTINCT product_id FROM inventario WHERE cm_id = h.id)) as pendientes FROM historico h LEFT JOIN inventario_list il ON h.id = il.cm_id WHERE h.estado != 2 GROUP BY h.id ORDER BY h.fecha_carga desc");
                        while($row = $qry->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo date("Y-m-d",strtotime($row['fecha_carga'])) ?></td>
                                <td><?php echo $row['nombre_archivo'] ?></td>
				                <td><?php echo $row['total_productos'] ?></td>
                                <td>
                                    <?php if($row['pendientes'] > 0): ?>
                                        <span class="badge badge-warning"><?php echo $row['pendientes'] ?> sin inventariar</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Completo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                            Acción
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
				                    <div class="dropdown-menu" role="menu">
                                      <a class="dropdown-item add_inventary" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-plus bg-info"></span> Nuevo</a><div class="dropdown-divider"></div>
                                      <a class="dropdown-item" href="<?php echo base_url.'admin?page=sales/view_sales&id='.$row['id'] ?>" data-id="<?php echo $row['id'] ?>"><span class="fa fa-eye text-dark"></span> Ver</a>
                                    <div class="dropdown-divider"></div>
                                      <a class="dropdown-item edit_inventary" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-edit text-primary"></span> Editar</a>
                                        <?php if($_settings->userdata('type') == 1): ?> 
 			                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Borrar</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
		</div>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('.delete_data').click(function(){
			_conf("Estas seguro de borrar el registro permanentemente?","delete_sale",[$(this).attr('data-id')])
		})
	    $('.add_inventary').click(function(){
                    uni_modal("Agregar Inventario","sales/manage_new.php?id="+$(this).attr('data-id'),'mid-large')
		})
        $('.edit_inventary').click(function(){
                    uni_modal("Editar Inventario","sales/manage_edit.php?id="+$(this).attr('data-id'),'mid-large')
		})
        $('.table td,.table th').addClass('py-1 px-2 align-middle')
		$('#tabla-sales').dataTable({ columnDefs: [ { orderable: false, targets: [3,4,5] } ] });
        })

	function delete_sale($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_inv",
			method:"POST",
			data:{id: $id},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
</script>
