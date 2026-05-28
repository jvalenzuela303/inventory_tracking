<?php
 
require '../vendor/autoload.php';
require_once('../../config.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

// Obtener nombre del inventario
$qry = $conn->query("SELECT * FROM inventario_list r  where cm_id = '{$_GET['id']}'");
if($qry->num_rows >0){
    $row = $qry->fetch_assoc();
    $nombreInventario = isset($row['nombre']) ? $row['nombre'] : ''; 
}

// Obtener productos del inventario consolidado (sumando cantidades de todos los usuarios)
// Agrupamos por product_id para consolidar las cantidades
$inventario = $conn->query("SELECT i.product_id,
                SUM(i.bodega) as bodega,
                SUM(i.anden) as anden,
                SUM(i.pasillo) as pasillo,
                SUM(i.filtrado) as filtrado,
                SUM(i.segundo_piso) as segundo_piso,
                SUM(i.sala) as sala,
                p.cod, p.descripcion
                FROM inventario i
                JOIN productos p ON i.product_id = p.id
                WHERE i.cm_id = {$_GET['id']}
                GROUP BY i.product_id, p.cod, p.descripcion
                ORDER BY p.cod ASC, p.id ASC") ;

				
// Crear Excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Inventario");

// Título
$sheet->mergeCells('A1:D1');
//$sheet->setCellValue('A1', $nombreInventario . ' BODEGA');
$sheet->setCellValue('A1', ' INVENTARIO BODEGA');
$sheet->setCellValue('E1', date("d/m/Y"));
$sheet->setCellValue('E2', date("H:i:s"));
// Encabezados
$headers = ['Cód', 'Descripción', 'Bodega', 'Anden', 'Pasillo', 'Filtrado', '2 Piso', 'Sala', 'Total'];
$sheet->fromArray($headers, null, 'A3');


// Insertar filas de datos
$row = 4;
foreach ($inventario as $item) {

    $total = $item['bodega'] + $item['anden'] + $item['pasillo'] + $item['filtrado'] + $item['segundo_piso'] + $item['sala'];

    // Mostrar el código del producto (cod), no el ID interno
    $sheet->setCellValue("A{$row}", $item['cod']);
    $sheet->setCellValue("B{$row}", $item['descripcion']);
    $sheet->setCellValue("C{$row}", $item['bodega']);
    $sheet->setCellValue("D{$row}", $item['anden']);
    $sheet->setCellValue("E{$row}", $item['pasillo']);
    $sheet->setCellValue("F{$row}", $item['filtrado']);
    $sheet->setCellValue("G{$row}", $item['segundo_piso']);
    $sheet->setCellValue("H{$row}", $item['sala']);
    $sheet->setCellValue("I{$row}", $total);
    $row++;
}

// Estilo básico para encabezados
$styleHeader = [
    'font' => ['bold' => true],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0E0E0']]
];

// Aplicar estilo a los encabezados
$sheet->getStyle("A3:I3")->applyFromArray($styleHeader);

// Auto tamaño de columnas
foreach (range('A', 'I') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Descargar el archivo
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="inventario_' . date("Ymd_His") . '.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
