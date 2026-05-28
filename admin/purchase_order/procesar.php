<?php

require_once __DIR__ . '../../vendor/autoload.php'; 

use PhpOffice\PhpSpreadsheet\IOFactory;


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo_excel'])) {
    
    $usuario     = $_settings->userdata('id') ?? 0;
    $nombreCarga = trim($_POST['nombre_archivo'] ?? '');

    if (!$nombreCarga) {
        die("Debe ingresar un nombre para la carga.");
    }
    
    // Validar tamaño: 300 KB máximo
    if ($_FILES['archivo_excel']['size'] > 300 * 1024) {
        die("El archivo excede los 100KB permitidos.");
    }
    

    // Guardar archivo temporal
    $tmp = $_FILES['archivo_excel']['tmp_name'];
    $dest = 'uploads/' . uniqid() . '_' . $_FILES['archivo_excel']['name'];
    move_uploaded_file($tmp, $dest);
      
    
    // Leer Excel
    $spreadsheet = IOFactory::load($dest);
    $sheet = $spreadsheet->getActiveSheet();


    // Validar columnas esperadas
    $encabezadosEsperados = ['Cód', 'Descripción', 'bodega', 'anden', 'pasillo', 'filtrado', '2do piso', 'sala', 'total'];
    $encabezadosArchivo = [];

    foreach (range('A', 'I') as $col) {
        $encabezadosArchivo[] = trim(strtolower($sheet->getCell("{$col}1")->getValue()));
    }

    $encabezadosEsperadosNorm = array_map('strtolower', $encabezadosEsperados);

    if ($encabezadosArchivo !== $encabezadosEsperadosNorm) {
        unlink($dest); // Borrar el archivo ya que no cumple        
        echo "<div style='padding:20px; font-family:sans-serif; max-width:600px; margin:50px auto; background:#ffe5e5; border:1px solid red; border-radius:8px;'>";
        echo "<h3 style='color:red;'>❌ Error</h3>";
        echo "<p>El formato del archivo Excel no es válido. Se esperaban columnas: " . implode(", ", $encabezadosEsperados)."</p>";
        echo "<a href='" . base_url . "/admin?page=purchase_order' style='display:inline-block; margin-top:15px; padding:10px 20px; background:#ccc; text-decoration:none; border-radius:5px;'>Volver</a>";
        echo "</div>";
        exit;
    }       

    function limpiarDescripcion($texto) 
    {
      // Elimina caracteres especiales definidos
       $texto = str_replace(["'", "?", "."], "", $texto);
       return trim($texto);
    }

    $fila = 2;
    $insertados = 0;
    $actualizados = 0;
    

    while (true) 
    {
        $cod = trim($sheet->getCell("A$fila")->getValue());

        // Saltar encabezados o filas vacías
        if (strtolower($cod) === 'cód' || $cod === '' || $cod === null) {
            $fila++;
            continue;
        }

        // Validación de código sku
        if (!preg_match('/^\d+$/', $cod)) {
            echo "Fila $fila: código inválido ($cod)<br>";    
            $fila++;
            continue;
	    }

        // Validación de Descripción
       $descripcionOriginal = trim($sheet->getCell("B$fila")->getValue());
       $descripcion = limpiarDescripcion($descripcionOriginal);
	   
      
        if (!preg_match('/^.{3,255}$/', $descripcion)) {
            echo "Fila $fila: Descripción inválida ($descripcion)<br>";
            //$log = "Error descripcion: " . $descripcion . "\n";
            $fila++;
            continue;
        } 

        $bodega = intval($sheet->getCell("C$fila")->getValue() ?? 0);
        $anden = intval($sheet->getCell("D$fila")->getValue() ?? 0);
        $pasillo = intval($sheet->getCell("E$fila")->getValue() ?? 0);
        $filtrado = intval($sheet->getCell("F$fila")->getValue() ?? 0);
        $segundo_piso = intval($sheet->getCell("G$fila")->getValue() ?? 0);
        $sala = intval($sheet->getCell("H$fila")->getValue() ?? 0);
        $total = intval($sheet->getCell("I$fila")->getValue() ?? 0);

        try {

            // Verificar si existe un producto con el mismo código Y descripción
            $existe = $conn->query("SELECT id FROM `productos` WHERE cod = $cod AND descripcion = '$descripcion' AND activo = 1")->num_rows;

            if ($existe) {
                // Ya existe, no hacer nada (evitar duplicados exactos)
                $actualizados++;
            } else {
                // Verificar si existe el código pero con diferente descripción
                $existe_cod = $conn->query("SELECT id FROM `productos` WHERE cod = $cod AND activo = 1")->num_rows;

                if ($existe_cod > 0) {
                    // Código existe pero con descripción diferente - insertar como nuevo producto
                    $sql = "INSERT INTO productos (cod, descripcion, activo) VALUES ('$cod', '$descripcion', 1)";
                    $insertados++;
                    $save = $conn->query($sql);
                } else {
                    // Código no existe - insertar
                    $sql = "INSERT INTO productos (cod, descripcion, activo) VALUES ('$cod', '$descripcion', 1)";
                    $insertados++;
                    $save = $conn->query($sql);
                }
            }

        } catch (Exception $e) {
            echo "Error fila $fila: " . $e->getMessage() . "<br>";
        }
         $fila++;
        if ($sheet->getCell("A$fila")->getValue() === null) break;
    }

    $total = $insertados + $actualizados;

   //if ($total <= 0) { $status = 2; } else { $status = 1; }

    // Guardar en tabla historico
    $sqlH = "INSERT INTO historico (nombre_archivo, usuario_id, estado, insertados, actualizados, total) VALUES ('$nombreCarga', $usuario, 2, $insertados, $actualizados, $total)";
    $saveH = $conn->query($sqlH);
    
    //$conn->query("INSERT INTO user_meta (user_id, meta_field, meta_value) VALUES ($usuario, 'carga_masiva', '$nombreCarga') ON DUPLICATE KEY UPDATE meta_value = '$nombreCarga'"); 

    // Borrar archivo cargado
    if (file_exists($dest)) {
        unlink($dest);
    }

    /*
    $log = "=== CARGA: $nombreCarga ===\n";
    $log .= "Fecha: " . date('Y-m-d H:i:s') . "\n";
    $log .= "Archivo: " . basename($dest) . "\n";
    $log .= "Insertados: $insertados\n";
    $log .= "Actualizados: $actualizados\n";
    $log .= "Total procesados: $total\n";
    $log .= "IP usuario: " . $_SERVER['REMOTE_ADDR'] . "\n";
    $log .= "-------------------------------\n";
    file_put_contents("logs/logs.txt", $log, FILE_APPEND);*/
}
?>
<style>
    #uni_modal .modal-footer{
        display:none;
    }
</style> 
<div class="container-fluid" id="print_out">
    <div id='transaction-printable-details' class='position-relative'>
        <div class="row">
            <fieldset class="w-100">
                <div class="col-12">
                    
                    <dl>
                        <dt class="text-info">📚 Archivo:</dt>
                        <dd class="pl-3"><?php echo $nombreCarga ?></dd>
                        <dt class="text-info">Fecha:</dt>
                        <dd class="pl-3"><?php echo date('Y-m-d H:i:s') ?></dd>
                        <dt class="text-info">Insertados:</dt>
                        <dd class="pl-3"><?php echo $insertados ?></dd>
                        <dt class="text-info">Actualizados:</dt>
                        <dd class="pl-3"><?php echo $actualizados ?></dd>
                        <dt class="text-info">Total:</dt>
                        <dd class="pl-3"><?php echo $total ?></dd>                        
                    </dl>
                </div>
            </fieldset>
        </div>
    </div>
</div>
<div class="form-group">
    <div class="col-12">        
    <div class="card-footer py-1 text-center">        
        <a class="btn btn-flat btn-dark" href="<?php echo base_url.'/admin?page=purchase_order' ?>">Volver</a>
    </div>
    </div>
</div>    

<script>
    $(function(){
		$('.table td,.table th').addClass('py-1 px-2 align-middle')
    })
</script>
