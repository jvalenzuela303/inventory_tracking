
<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">Consolidados</h3>        
	</div>
		<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-striped dt-responsive tablas" width="100%">			
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Fecha</th>
                            <th>Archivo</th>                                                        
                            <th>Productos</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        $qry = $conn->query("SELECT h.id, h.nombre_archivo, h.fecha_carga, (SELECT COUNT(*) FROM inventario i INNER JOIN productos p ON i.product_id = p.id WHERE i.cm_id = h.id) as total_productos FROM historico h WHERE h.estado = 1 ORDER BY h.fecha_carga desc");
                        while($row = $qry->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td><?php echo date("Y-m-d",strtotime($row['fecha_carga'])) ?></td>
                                <td><?php echo $row['nombre_archivo'] ?></td>
                                <td><?php echo $row['total_productos'] ?></td>                 
                                <td>
                                    <button onclick="descargarInventario(<?php echo $row['id'] ?>)" class="btn btn-success btn-sm">
                                        <i class="fas fa-download"></i> Consolidado
                                    </button>
                                    <button onclick="descargarDetalle(<?php echo $row['id'] ?>)" class="btn btn-info btn-sm">
                                        <i class="fas fa-users"></i> Detalle Usuario
                                    </button>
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
function descargarInventario(idInventario) {
     window.location.href = 'stocks/descargar.php?id=' + idInventario;
}
function descargarDetalle(idInventario) {
     window.location.href = 'stocks/descargar_detalle.php?id=' + idInventario;
}
$(document).ready(function(){

		$('.table td,.table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable();
})
</script>