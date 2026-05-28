<?php
require_once('../config.php');
Class Master extends DBConnection {
        private $settings;

	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	function capture_err(){
		if(!$this->conn->error)
			return false;
		else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
			return json_encode($resp);
			exit;
		}
	}
   
	function delete_cm(){
		extract($_POST);
		$del = $this->conn->query("DELETE FROM `historico` where id = '{$id}' ");		
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"Archivo Eliminado con Exito.");
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'No se puede eliminar un archivo Procesado. Error: '.$this->conn->error;
			//$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}


	function delete_prod(){
		extract($_POST);

		$id = $_POST['id'];
		$type = $_POST['type'];
		$item = $_POST['item'];
		$usuario = $_SESSION['userdata']['id'] ?? 0;
		$es_admin = $_SESSION['userdata']['type'] == 1;

		if(empty($_POST['id'])){
			$resp['status'] = 'failed';
			$resp['msg'] = "No ID provided for deletion.";
			return json_encode($resp);
		}

		$colaborar_con = intval($_POST['colaborar_con'] ?? 0);
		// Admin puede eliminar cualquier registro.
		// Colaborador puede eliminar registros del usuario principal.
		// Usuario regular solo los suyos.
		if($es_admin) {
			$sql = "UPDATE `inventario` set $type = 0 where id = '{$id}'";
		} else if ($colaborar_con > 0) {
			$sql = "UPDATE `inventario` set $type = 0 where id = '{$id}' and usuario_id IN ('$usuario', '$colaborar_con')";
		} else {
			$sql = "UPDATE `inventario` set $type = 0 where id = '{$id}' and usuario_id = '$usuario'";
		}

		$save = $this->conn->query($sql);
		if($save && $this->conn->affected_rows > 0)
		{
			$resp['status'] = 'success';
			$resp['msg'] = "Inventory Record was Successfully deleted.";
		}
		else
		{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occured. Error: '.$this->conn->error.' - Solo puedes eliminar tus propios registros.';
		}

		return json_encode($resp);
	}

	function save_inv(){
		// LOG AL INICIO - Verificar que la función se ejecuta
		$log_file = '/var/www/html/sms/logs/debug_detalle.log';
		$log_inicio = date('Y-m-d H:i:s') . " - FUNCIÓN save_inv() INICIADA\n";
		$log_inicio .= "POST completo: " . print_r($_POST, true) . "\n";
		file_put_contents($log_file, $log_inicio, FILE_APPEND);

		extract($_POST);

		// IMPORTANTE: Capturar remarks ANTES del json_encode/decode para evitar pérdida de datos
		$remarks_temp = $_POST['remarks'] ?? '';

		$data= json_encode($_POST);

		$data = json_decode($data, true);
        	if (!$data || !isset($data['supplier_id'])) {
          		$resp['status'] = 'failed';
			$resp['msg'] = 'JSON inválido o incompleto.';
			return json_encode($resp);
        	}

	// Validar que exista item_id (productos en la lista)
	if (!isset($data['item_id']) || !is_array($data['item_id']) || count($data['item_id']) == 0) {
		$resp['status'] = 'failed';
		$resp['msg'] = 'Debes agregar al menos un producto a la lista antes de guardar.';
		return json_encode($resp);
	}

        $supplier_id = intval($data['supplier_id']);
		$total   = count($data['item_id']);
		$remarks = !empty($remarks_temp) ? $remarks_temp : ($data['remarks'] ?? '');
		$ingresado_por = intval($data['usuario'] ?? 0); // Quien realmente tipea los datos
		$colaborar_con = intval($data['colaborar_con'] ?? 0);
		$usuario = ($colaborar_con > 0) ? $colaborar_con : $ingresado_por; // Dueño del inventario
		$id  	 = $data['id'] ?? '';

	// Obtener la zona principal de múltiples fuentes posibles
	$zona_principal = '';

	// 1. Primero intentar desde zone_type (campo dedicado)
	if (isset($data['zone_type']) && !empty($data['zone_type'])) {
		$zona_principal = strtolower(trim($data['zone_type']));
	}
	// 2. Si no existe, intentar desde type (si no es array)
	elseif (isset($data['type']) && !is_array($data['type'])) {
		$zona_principal = strtolower(trim($data['type']));
	}
	// 3. Si type es array, usar el primer elemento
	elseif (isset($data['type']) && is_array($data['type']) && count($data['type']) > 0) {
		// Buscar el primer type[] que no esté vacío
		foreach ($data['type'] as $t) {
			$t = strtolower(trim($t));
			if (!empty($t)) {
				$zona_principal = $t;
				break;
			}
		}
	}

	// Lista de campos válidos de destino
        $campos_validos = ['bodega', 'anden', 'pasillo', 'filtrado', 'segundo_piso', 'sala'];

	// Validar que zona_principal sea válida
	if (empty($zona_principal) || !in_array($zona_principal, $campos_validos)) {
		$resp['status'] = 'failed';
		$resp['msg'] = 'Zona no válida o no especificada. Por favor selecciona una zona (bodega, anden, pasillo, filtrado, segundo_piso, sala).';
		return json_encode($resp);
	}

		$agrupado = [];

        // Agrupar por item_id y type
		for ($i = 0; $i < $total; $i++) 
		{
			$inv = intval($data['inv'][$i]);		

            if ($inv > 0) 
		    {				
               	   continue;
            }

    		$type_item = strtolower(trim($data['type'][$i]));
    		$item_id = intval($data['item_id'][$i]);
    		$unit = intval($data['unit'][$i]);

    		if (!in_array($type_item, $campos_validos)) {
        		continue; // ignorar campos no válidos
    		}

    		// Clave agrupación
    		$key = $item_id;

    		if (!isset($agrupado[$key])) 
			{
        		$agrupado[$key] = [
            	'item_id' => $item_id,
            	'bodega' => 0,
            	'anden' => 0,
            	'pasillo' => 0,
            	'filtrado' => 0,
            	'segundo_piso' => 0,
            	'sala' => 0
        		];
    		}
	    // Sumar en el campo correspondiente
    		$agrupado[$key][$type_item] += $unit;
		}	
	
		$count = 0;
		foreach ($agrupado as $registro) {

          // Verificar si existe un registro para ESTE usuario, producto y cm_id (sin filtrar por zona)
          $fila = $this->conn->query("SELECT id FROM `inventario` WHERE product_id = {$registro['item_id']} AND cm_id = $supplier_id AND usuario_id = $usuario")->fetch_assoc();
	      if ($fila)
	   	  {
               // Actualizar la fila existente sumando el valor de la zona
               $sql = "UPDATE inventario SET $zona_principal = $zona_principal + {$registro[$zona_principal]} WHERE id = {$fila['id']}";
		  }
		  else
		  {
			// Insertar nuevo registro con usuario_id e ingresado_por
			$sql = "INSERT INTO inventario (cm_id, usuario_id, ingresado_por, product_id, bodega, anden, pasillo, filtrado, segundo_piso, sala)
				VALUES ($supplier_id, $usuario, $ingresado_por, {$registro['item_id']}, {$registro['bodega']}, {$registro['anden']}, {$registro['pasillo']}, {$registro['filtrado']}, {$registro['segundo_piso']}, {$registro['sala']}) ";
			$count = $count+1;
           }
  		   $save = $this->conn->query($sql);
				$this->conn->query("INSERT INTO user_meta (user_id, meta_field, meta_value) VALUES ($usuario, 'inventario', '$sql')");
	    }
		// Determinar el campo detalle según la zona principal
		$detalle = 'detalle_' . $zona_principal;

		// Verificar si existe un registro de inventario_list para ESTE usuario y cm_id
		$existen = $this->conn->query("SELECT * FROM `inventario_list` where cm_id = $supplier_id and usuario_id = $usuario ")->num_rows;

		// Escapar remarks para evitar problemas SQL
		$remarks_escaped = $this->conn->real_escape_string($remarks);

		// LOG DE DEPURACIÓN
		$log = "\n=== DEPURACIÓN save_inv() ===\n";
		$log .= "Zona principal: $zona_principal\n";
		$log .= "Campo detalle: $detalle\n";
		$log .= "Remarks original: $remarks\n";
		$log .= "Remarks escaped: $remarks_escaped\n";
		$log .= "CM_ID: $supplier_id\n";
		$log .= "Usuario: $usuario\n";
		$log .= "Existe registro: $existen\n";
		file_put_contents($log_file, $log, FILE_APPEND);

		if ($existen)
		{
			// Contar solo los productos de ESTE usuario
			$total_prod = $this->conn->query("SELECT * FROM `inventario` where cm_id = $supplier_id and usuario_id = $usuario ")->num_rows;

		    $sql = "UPDATE `inventario_list` SET acumulado = $total_prod, date_update=now(), `$detalle` = '$remarks_escaped' WHERE cm_id = $supplier_id and usuario_id = $usuario ";
		}else
		{
 		    $sql = "INSERT INTO `inventario_list` (cm_id, usuario_id, `$detalle`, acumulado) VALUES ($supplier_id, $usuario,'$remarks_escaped',$count) ";
		}

		// LOG DE DEPURACIÓN
		$log_sql = "Query SQL: $sql\n";
		file_put_contents($log_file, $log_sql, FILE_APPEND);

		$save2 = $this->conn->query($sql);

		// LOG DE DEPURACIÓN
		$log_result = "Resultado query: " . ($save2 ? 'SUCCESS' : 'FAILED') . "\n";
		$log_result .= "Filas afectadas: " . $this->conn->affected_rows . "\n";
		$log_result .= "Error MySQL: " . $this->conn->error . "\n";
		$log_result .= "===========================\n\n";
		file_put_contents($log_file, $log_result, FILE_APPEND);

		$sql_escaped = $this->conn->real_escape_string($sql);
		$this->conn->query("INSERT INTO user_meta (user_id, meta_field, meta_value) VALUES ($usuario, 'inventario_list', '$sql_escaped' ) "); 

			if($save2){
				$resp['status'] = 'success';
				$resp['id'] = $supplier_id;
				$resp['msg'] = "Nuevo Inventario Guardado con Exito.";

				$sql = "UPDATE `historico` set estado = 1 where id = '{$supplier_id}'";	
				$save = $this->conn->query($sql);

			}else{
				$resp['status'] = 'failed';
			}	
        
		if($resp['status'] == 'success')
		{			
			$this->settings->set_flashdata('success'," Nuevo Inventario Guardado con Exito.");
		}
		else
		{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occured. Error: '.$this->conn->error;
		}
	
		return json_encode($resp);
	}

	function delete_inv(){
		extract($_POST);
		$usuario = $_SESSION['userdata']['id'] ?? 0;

		// Eliminar TODOS los inventarios asociados a este cm_id (de todos los usuarios)
		$del = $this->conn->query("DELETE FROM `inventario_list` where cm_id = '{$id}'");
		if($del){
			$list = $this->conn->query("DELETE FROM `inventario` where cm_id = '{$id}'");
			if($list)
			{
				// Marcar el histórico como eliminado
				$this->conn->query("UPDATE `historico` set estado = 2 where id = '{$id}'");
			}
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"Inventario eliminado con éxito.");
		}
		else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function valid_site_new(){
		extract($_POST);
		$id = $_POST['id'];
		$type = $_POST['type'];
		$usuario = $_SESSION['userdata']['id'] ?? 0;
		$colaborar_con = intval($_POST['colaborar_con'] ?? 0);
		// Si hay colaboración, verificar disponibilidad para el usuario principal
		$usuario_efectivo = ($colaborar_con > 0) ? $colaborar_con : $usuario;

		$check = $this->conn->query("SELECT * FROM inventario where cm_id = '$id' and usuario_id = '$usuario_efectivo' and $type > 0 ")->num_rows;
		if($check > 0)
		{
			$quien = ($colaborar_con > 0) ? 'El usuario principal ya tiene' : 'Ya tienes';
            $resp['status'] = 'failed';
            $resp['msg'] = 'Error: '.$quien.' un inventario activo en '.$type.'. Debes editarlo o eliminarlo antes de crear uno nuevo.';
        }else{
            $resp['status'] = 'success';
			$resp['msg'] = "Realizar Nuevo Inventario.";
		}
		return json_encode($resp);
	}

	function valid_site_edit(){
		extract($_POST);
		$id = $_POST['id'];
		$type = $_POST['type'];
		$usuario = $_SESSION['userdata']['id'] ?? 0;

		// Verificar solo si ESTE usuario tiene inventario activo en esta zona
		$check = $this->conn->query("SELECT * FROM inventario where cm_id = '$id' and usuario_id = '$usuario' and $type > 0 ")->num_rows;
	/*	if($check > 0)
		{
        	$resp['status'] = 'success';
	        $resp['msg'] = "Editar Inventario.";
                }else{
			$resp['status'] = 'failed';
                $resp['msg'] = 'Error: No tienes inventario activo en '.$type.'. Otros usuarios pueden tener inventario en esta zona.';
		}*/
		$resp['status'] = 'success';
	        $resp['msg'] = "Editar Inventario.";

		return json_encode($resp);
	}
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower($_GET['f']);
$sysset = new SystemSettings();
switch ($action) {
	case 'delete_cm':
		echo $Master->delete_cm();
	break;
	case 'delete_prod':
		echo $Master->delete_prod();
	break;
	case 'delete_inv':
		echo $Master->delete_inv();
	break;
	case 'save_inv':
		echo $Master->save_inv();
	break;
	case 'valid_site_new':
		echo $Master->valid_site_new();
	break;
	case 'valid_site_edit':
		echo $Master->valid_site_edit();
	break;
	default:
		// echo $sysset->index();
		break;
}
