<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">Carga Masiva</h3>
        <div class="card-tools">
			<a href="<?php echo base_url ?>admin/?page=purchase_order/manage_po" class="btn btn-flat btn-primary"><span class="fas fa-plus"></span>  Crear Nueva</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
             <table class="table table-bordered table-striped dt-responsive tablas" width="100%">			                    
                    <thead>
                        <tr>
                            <th style="width:10px">#</th>                            
                            <th>Fecha </th>
                            <th>Nombre Archivo</th>
                            <th>Usuario</th>
                            <th>Registros</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        $qry = $conn->query("SELECT p.*, s.username as supplier FROM `historico` p inner join users s on p.usuario_id = s.id order by p.`fecha_carga` desc");
                        while($row = $qry->fetch_assoc()):
                            //$row['items'] = $conn->query("SELECT count(item_id) as `items` FROM `po_items` where po_id = '{$row['id']}' ")->fetch_assoc()['items'];
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo date("Y-m-d H:i",strtotime($row['fecha_carga'])) ?></td>
                                <td><?php echo $row['nombre_archivo'] ?></td>
                                <td><?php echo $row['supplier'] ?></td>
                                <td class="text-right"><?php echo $row['total'] ?></td>
                                <td class="text-center">
                                    <?php if($row['estado'] == '3'): ?>
                                        <span class="badge badge-primary rounded-pill">N/A</span>
                                    <?php elseif($row['estado'] == '2'): ?>
                                        <span class="badge badge-warning rounded-pill">Pendiente</span>
                                        <?php elseif($row['estado'] == '1'): ?>
                                        <span class="badge badge-success rounded-pill">Procesado</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger rounded-pill">Fallida</span>
                                    <?php endif; ?>
                                </td>
                                <td align="center">
                                    <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                            Accion
                                        <span class="sr-only">Toggle Dropdown</span>
                                    </button>
                                    <div class="dropdown-menu" role="menu">                                    
					<a class="dropdown-item" href="<?php echo base_url.'admin?page=purchase_order/view_cm&id='.$row['id'] ?>" data-id="<?php echo $row['id'] ?>"><span class="fa fa-eye text-dark"></span> Ver</a>
                                        <?php if($_settings->userdata('type') == 1): ?>     
                                            <?php if($row['estado'] > '1'): ?> 
                                           <div class="dropdown-divider"></div>                                                
					<a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Borrar</a>
                                               <?php endif; ?> 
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
			_conf("Estas seguro de borrar el registro permanentemente?","delete_cm",[$(this).attr('data-id')])
		})	
		$('.table td,.table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable();
	})
	function delete_cm($id){
		start_loader();        
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_cm",
			method:"POST",
			data:{id: $id},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("Error Interno.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else{
					alert_toast("Error al borrar el registro.",'error');
					end_loader();
				}
			}
		})
	}
</script>
