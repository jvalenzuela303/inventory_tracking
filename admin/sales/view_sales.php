<?php
$cm_id = intval($_GET['id']);

$qry = $conn->query("SELECT * FROM inventario_list r  where cm_id = '$cm_id'");
if($qry->num_rows >0){
    $row = $qry->fetch_assoc();
    $nombre = isset($row['nombre']) ? $row['nombre'] : '';
}

// Conteo para barra de progreso
$qry_stats = $conn->query("SELECT
    (SELECT COUNT(DISTINCT product_id) FROM inventario WHERE cm_id = $cm_id) as inventariados,
    (SELECT COUNT(*) FROM productos WHERE activo = 1) as total_activos");
$stats = $qry_stats->fetch_assoc();
$inventariados = intval($stats['inventariados']);
$total_activos  = intval($stats['total_activos']);
$pendientes     = $total_activos - $inventariados;
$pct            = $total_activos > 0 ? round($inventariados / $total_activos * 100) : 0;
?>
<div class="card card-outline card-primary">
	<div class="card-header">
        <h4 class="text-info">Detalle </h4>		        
	</div>    
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">

            <!-- Barra de progreso de inventario -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="info-box mb-2">
                        <span class="info-box-icon bg-success"><i class="fas fa-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Inventariados</span>
                            <span class="info-box-number"><?php echo $inventariados ?> <small>de <?php echo $total_activos ?></small></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box mb-2">
                        <span class="info-box-icon <?php echo $pendientes > 0 ? 'bg-warning' : 'bg-success' ?>"><i class="fas fa-<?php echo $pendientes > 0 ? 'exclamation-triangle' : 'check-double' ?>"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Sin inventariar</span>
                            <span class="info-box-number"><?php echo $pendientes ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box mb-2">
                        <span class="info-box-icon bg-info"><i class="fas fa-percent"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Avance</span>
                            <span class="info-box-number"><?php echo $pct ?>%</span>
                            <div class="progress">
                                <div class="progress-bar <?php echo $pct == 100 ? 'bg-success' : 'bg-info' ?>" style="width:<?php echo $pct ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

             <table class="table table-bordered table-striped dt-responsive tablas" id="tabla-productos" width="100%">
                    <thead>
                        <tr class="text-light bg-navy">
                            <th style="width:10px">#</th>
                            <th>Producto </th>
                            <th>Usuario</th>
                            <th>Bodega</th>
                            <th>Anden</th>
                            <th>Pasillo</th>
                            <th>Filtrado</th>
                            <th>2 Piso</th>
                            <th>Sala</th>
                        </tr>
                    </thead>
                <tbody>
                    <?php
                    $i = 1;
                    $qry = $conn->query("SELECT i.*, p.id as producto_id, p.cod, p.descripcion, u.firstname, u.lastname, u2.firstname as inp_firstname, u2.lastname as inp_lastname FROM productos p INNER JOIN inventario i ON p.id = i.product_id LEFT JOIN users u ON i.usuario_id = u.id LEFT JOIN users u2 ON u2.id = i.ingresado_por WHERE i.cm_id = {$_GET['id']} ORDER BY p.cod ASC, p.id ASC");
                    while($row = $qry->fetch_assoc()):
                    ?>
                    <tr>
                        <td class="text-center"><?php echo $i++; ?></td>
                        <td class="py-1 px-2">
                            <?php echo $row['cod'] ?># <?php echo $row['descripcion'] ?>
                        </td>
                        <td class="py-1 px-2 text-center">
                            <?php
                            if (!empty($row['firstname'])) {
                                echo '<span class="badge badge-info">' . $row['firstname'] . ' ' . ($row['lastname'] ?? '') . '</span>';
                                // Mostrar quién ingresó físicamente si es diferente al dueño
                                if (!empty($row['inp_firstname']) && $row['ingresado_por'] != $row['usuario_id']) {
                                    echo '<br><small class="text-muted" title="Ingresado por"><i class="fa fa-keyboard-o"></i> ' . $row['inp_firstname'] . ' ' . ($row['inp_lastname'] ?? '') . '</small>';
                                }
                            } else {
                                echo '<span class="badge badge-secondary">Datos Antiguos</span>';
                            }
                            ?>
                        </td>
                        <td class="py-1 px-2 text-center"><?php echo number_format($row['bodega']) ?></td>
                        <td class="py-1 px-2 text-center"><?php echo number_format($row['anden']) ?></td>
                        <td class="py-1 px-2 text-center"><?php echo number_format($row['pasillo']) ?></td>
                        <td class="py-1 px-2 text-center"><?php echo number_format($row['filtrado']) ?></td>
                        <td class="py-1 px-2 text-center"><?php echo number_format($row['segundo_piso']) ?></td>
                        <td class="py-1 px-2 text-center"><?php echo number_format($row['sala']) ?></td>
                    </tr>

                    <?php endwhile; ?>

                </tbody>
                </table>

                <!-- Sección de mensajes por usuario -->
                <hr>
                <h5 class="text-info mt-3">Mensajes por Usuario y Zona</h5>
                <table class="table table-bordered">
                    <thead>
                        <tr class="bg-light">
                            <th>Usuario</th>
                            <th>Zona</th>
                            <th>Mensaje</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $qry_msgs = $conn->query("SELECT il.*, u.firstname, u.lastname FROM inventario_list il LEFT JOIN users u ON il.usuario_id = u.id WHERE il.cm_id = {$_GET['id']} ORDER BY il.date_created DESC");
                        while($msg = $qry_msgs->fetch_assoc()):
                            $zonas = [
                                'bodega' => $msg['detalle_bodega'],
                                'anden' => $msg['detalle_anden'],
                                'pasillo' => $msg['detalle_pasillo'],
                                'filtrado' => $msg['detalle_filtrado'],
                                'segundo_piso' => $msg['detalle_segundo_piso'],
                                'sala' => $msg['detalle_sala']
                            ];
                            foreach($zonas as $zona_nombre => $mensaje):
                                if(!empty($mensaje)):
                        ?>
                        <tr>
                            <td>
                                <?php
                                if (!empty($msg['firstname'])) {
                                    echo '<span class="badge badge-primary">' . $msg['firstname'] . ' ' . ($msg['lastname'] ?? '') . '</span>';
                                } else {
                                    echo '<span class="badge badge-secondary">Datos Antiguos</span>';
                                }
                                ?>
                            </td>
                            <td><strong><?php echo ucfirst($zona_nombre) ?></strong></td>
                            <td><?php echo $mensaje ?></td>
                        </tr>
                        <?php
                                endif;
                            endforeach;
                        endwhile;
                        ?>
                    </tbody>
                </table>
		</div>

            <!-- Sección de productos pendientes -->
            <?php if($pendientes > 0): ?>
            <hr>
            <div class="d-flex justify-content-between align-items-center mt-3 mb-2">
                <h5 class="text-warning mb-0">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Productos sin inventariar (<?php echo $pendientes ?>)
                </h5>
                <button class="btn btn-sm btn-outline-warning" type="button" data-toggle="collapse" data-target="#tabla-pendientes-wrapper">
                    <i class="fas fa-eye mr-1"></i> Mostrar / Ocultar
                </button>
            </div>
            <div id="tabla-pendientes-wrapper" class="collapse show">
                <table class="table table-bordered table-striped dt-responsive tablas" id="tabla-pendientes" width="100%">
                    <thead>
                        <tr class="bg-warning text-dark">
                            <th style="width:10px">#</th>
                            <th>Código</th>
                            <th>Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $j = 1;
                        $qry_pend = $conn->query("SELECT p.id, p.cod, p.descripcion FROM productos p WHERE p.activo = 1 AND p.id NOT IN (SELECT DISTINCT product_id FROM inventario WHERE cm_id = $cm_id) ORDER BY CAST(p.cod AS UNSIGNED) ASC");
                        while($pend = $qry_pend->fetch_assoc()):
                        ?>
                        <tr>
                            <td class="text-center"><?php echo $j++ ?></td>
                            <td class="text-center"><strong><?php echo htmlspecialchars($pend['cod']) ?></strong></td>
                            <td><?php echo htmlspecialchars($pend['descripcion']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <hr>
            <div class="alert alert-success mt-3">
                <i class="fas fa-check-circle mr-1"></i> Todos los productos activos han sido inventariados en esta carga.
            </div>
            <?php endif; ?>

	</div>
	</div>
    <div class="card-footer py-1 text-center">
        <a class="btn btn-flat btn-dark" href="<?php echo base_url.'/admin?page=sales' ?>">Volver</a>
    </div>
</div>
<script>
        $(document).ready(function(){
            $('.table td,.table th').addClass('py-1 px-2 align-middle');
            $('#tabla-productos').dataTable({
                columnDefs: [{ orderable: false, targets: [0, 2] }]
            });
            $('#tabla-pendientes').dataTable({
                order: [[1, 'asc']],
                columnDefs: [{ orderable: false, targets: [0] }],
                language: { search: 'Buscar:', lengthMenu: 'Mostrar _MENU_ registros' }
            });
        });
</script>
