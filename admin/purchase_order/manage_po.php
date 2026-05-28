<div class="card card-outline card-primary">

    <div class="card-header">
        <h4 class="card-title"><?php echo isset($id) ? "Carga Masiva Detalle - ".$po_code : 'Nueva Carga Masiva' ?></h4>
    </div>
    <div class="card-body">        
            <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
            <div class="container-fluid">
                <div class="container-fluid">
                    <div class="card-body">
                        <!--<form method="post" enctype="multipart/form-data" action="purchase_order/procesar.php">-->
                            <form method="post" enctype="multipart/form-data" action="<?php echo base_url ?>admin/?page=purchase_order/procesar" id="processForm">                            
                            <div class="container-fluid">
                              <label for="processName">Nombre del proceso:</label>
                              <input type="text" id="nombre_archivo" name="nombre_archivo" required 
                                   placeholder="Ej: Carga_Productos_Enero_2025">
                            </div>
                            <br>
                            <div class="container-fluid">
                               <label for="excelFile">Seleccionar archivo Excel:</label>
                               <input type="file" id="archivo_excel" name="archivo_excel" accept=".xlsx,.xls" required>
                            </div>   
                            <br>
                            <div class="container-fluid">
                               📋 Formato esperado: Cód | Descripción | bodega | anden | pasillo | filtrado | 2do piso | sala | total
                            </div>
                            <br><br>
                            <div class="col-lg-2">
                                    <input type="submit" value="Procesar archivo" class="btn btn-primary" id="btnCargar">
                            </div>                                   
                        </form>
                    </div>
                </div>                
            </div>        
    </div>    
</div>
