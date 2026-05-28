<div class="card card-outline card-primary">
	<div class="card-header">
        <h4 class="text-info">Detalle Carga Masiva</h4>		
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">            
             <table class="table table-bordered table-striped dt-responsive tablas" width="100%">			
                    <thead>
                        <tr class="text-light bg-navy">
                            <th style="width:10px">#</th>                            
                            <th>Fecha </th>                         
                            <th>Usuario</th>
                            <th>Registros Nuevos</th>
                            <th>Registros Actualizados</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $i = 1;
                        $qry = $conn->query("SELECT p.*, s.username as supplier FROM `historico` p inner join users s on p.usuario_id = s.id where p.id = '{$_GET['id']}' order by p.`fecha_carga` desc");
                        while($row = $qry->fetch_assoc()):
                            //$row['items'] = $conn->query("SELECT count(item_id) as `items` FROM `po_items` where po_id = '{$row['id']}' ")->fetch_assoc()['items'];
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo date("Y-m-d H:i",strtotime($row['fecha_carga'])) ?></td>                                
                                <td><?php echo $row['supplier'] ?></td>
                                <td class="text-right"><?php echo $row['insertados'] ?></td>
                                <td class="text-right"><?php echo $row['actualizados'] ?></td>
                                <td class="text-right"><?php echo $row['total'] ?></td>                                
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
		</div>
		</div>
	</div>
        <div class="card-footer py-1 text-center">    
        <a class="btn btn-flat btn-dark" href="<?php echo base_url.'/admin?page=purchase_order' ?>">Volver</a>
    </div>
</div>
<script>
        $(document).ready(function(){ 
            $('.table td,.table th').addClass('py-1 px-2 align-middle')
                $('.table').dataTable({
                     columnDefs: [
                  { orderable: false, targets: 5 }
                     ],
                });
        })
</script>