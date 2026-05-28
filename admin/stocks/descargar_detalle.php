<?php

require '../vendor/autoload.php';
require_once('../../config.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    die("ID de inventario no válido");
}

// Obtener nombre del archivo del historico
$qryHist = $conn->query("SELECT nombre_archivo, fecha_carga FROM historico WHERE id = $id");
$histRow = $qryHist->fetch_assoc();
$nombreArchivo = $histRow['nombre_archivo'] ?? 'inventario';
$fechaCarga = $histRow['fecha_carga'] ?? '';

// Crear Excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Detalle por Usuario");

// Título
$sheet->mergeCells('A1:F1');
$sheet->setCellValue('A1', 'INVENTARIO BODEGA - DETALLE POR USUARIO');
$sheet->setCellValue('G1', date("d/m/Y"));
$sheet->setCellValue('H1', date("H:i:s"));

// Info del archivo
$sheet->mergeCells('A2:F2');
$sheet->setCellValue('A2', 'Archivo: ' . $nombreArchivo);

// Encabezados
$headers = ['Cód', 'Descripción', 'Usuario', 'Bodega', 'Anden', 'Pasillo', 'Filtrado', '2 Piso', 'Sala', 'Total'];
$sheet->fromArray($headers, null, 'A4');

// Obtener productos del inventario con detalle por usuario
$inventario = $conn->query("SELECT i.*, p.cod, p.descripcion, u.firstname, u.lastname
                            FROM productos p
                            INNER JOIN inventario i ON p.id = i.product_id
                            LEFT JOIN users u ON i.usuario_id = u.id
                            WHERE i.cm_id = $id
                            ORDER BY p.cod ASC, u.firstname ASC");

// Insertar filas de datos
$row = 5;
while ($item = $inventario->fetch_assoc()) {
    $total = $item['bodega'] + $item['anden'] + $item['pasillo'] + $item['filtrado'] + $item['segundo_piso'] + $item['sala'];

    $usuario = !empty($item['firstname'])
        ? $item['firstname'] . ' ' . ($item['lastname'] ?? '')
        : 'Datos Antiguos';

    $sheet->setCellValue("A{$row}", $item['cod']);
    $sheet->setCellValue("B{$row}", $item['descripcion']);
    $sheet->setCellValue("C{$row}", $usuario);
    $sheet->setCellValue("D{$row}", $item['bodega']);
    $sheet->setCellValue("E{$row}", $item['anden']);
    $sheet->setCellValue("F{$row}", $item['pasillo']);
    $sheet->setCellValue("G{$row}", $item['filtrado']);
    $sheet->setCellValue("H{$row}", $item['segundo_piso']);
    $sheet->setCellValue("I{$row}", $item['sala']);
    $sheet->setCellValue("J{$row}", $total);
    $row++;
}

// Agregar sección de mensajes por usuario
$row += 2;
$sheet->mergeCells("A{$row}:C{$row}");
$sheet->setCellValue("A{$row}", 'MENSAJES POR USUARIO Y ZONA');
$sheet->getStyle("A{$row}")->getFont()->setBold(true);

$row += 1;
$sheet->setCellValue("A{$row}", 'Usuario');
$sheet->setCellValue("B{$row}", 'Zona');
$sheet->setCellValue("C{$row}", 'Mensaje');

// Estilo para encabezados de mensajes
$styleHeaderMsg = [
    'font' => ['bold' => true],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFD700']]
];
$sheet->getStyle("A{$row}:C{$row}")->applyFromArray($styleHeaderMsg);

$row++;

// Obtener mensajes
$qry_msgs = $conn->query("SELECT il.*, u.firstname, u.lastname
                          FROM inventario_list il
                          LEFT JOIN users u ON il.usuario_id = u.id
                          WHERE il.cm_id = $id
                          ORDER BY il.date_created DESC");

while ($msg = $qry_msgs->fetch_assoc()) {
    $zonas = [
        'Bodega' => $msg['detalle_bodega'],
        'Anden' => $msg['detalle_anden'],
        'Pasillo' => $msg['detalle_pasillo'],
        'Filtrado' => $msg['detalle_filtrado'],
        'Segundo Piso' => $msg['detalle_segundo_piso'],
        'Sala' => $msg['detalle_sala']
    ];

    $usuario = !empty($msg['firstname'])
        ? $msg['firstname'] . ' ' . ($msg['lastname'] ?? '')
        : 'Datos Antiguos';

    foreach ($zonas as $zonaNombre => $mensaje) {
        if (!empty($mensaje)) {
            $sheet->setCellValue("A{$row}", $usuario);
            $sheet->setCellValue("B{$row}", $zonaNombre);
            $sheet->setCellValue("C{$row}", $mensaje);
            $row++;
        }
    }
}

// Estilo para encabezados de productos
$styleHeader = [
    'font' => ['bold' => true],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0E0E0']]
];
$sheet->getStyle("A4:J4")->applyFromArray($styleHeader);

// Auto tamaño de columnas
foreach (range('A', 'J') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Descargar el archivo
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="inventario_detalle_' . date("Ymd_His") . '.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
