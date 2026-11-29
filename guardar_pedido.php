<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['carrito']) || !is_array($data['carrito'])) {
    echo json_encode(['status' => 'error', 'message' => 'Carrito vacío o inválido']);
    exit;
}

$cliente_sesion = $_SESSION['usuario'] ?? 'Invitado / Sin sesión';
$total = isset($data['total']) ? floatval($data['total']) : 0;

$lineas_detalle = [];
$quienes_bordado = [];
$carreras_detectadas = [];
$tallas_detectadas = [];

foreach ($data['carrito'] as $item) {
    $nombre = trim($item['nombre'] ?? 'Producto');
    $cant = max(1, intval($item['cantidad'] ?? 1));
    $precio = floatval($item['precio'] ?? 0);
    $carrera = trim($item['carrera'] ?? '');
    $talla = trim($item['talla'] ?? '');
    $genero = trim($item['genero'] ?? '');
    $bordado = trim($item['bordado'] ?? '');

    if ($carrera !== '' && !in_array($carrera, $carreras_detectadas, true)) {
        $carreras_detectadas[] = $carrera;
    }

    $etiqueta_talla = trim($talla . ($genero !== '' ? " ($genero)" : ''));
    if ($etiqueta_talla !== '' && !in_array($etiqueta_talla, $tallas_detectadas, true)) {
        $tallas_detectadas[] = $etiqueta_talla;
    }

    if ($bordado !== '' && !in_array($bordado, $quienes_bordado, true)) {
        $quienes_bordado[] = $bordado;
    }

    $extra = [];
    if ($carrera !== '') $extra[] = "Carrera: $carrera";
    if ($talla !== '') $extra[] = "Talla: $talla";
    if ($genero !== '') $extra[] = "Corte: $genero";
    if ($bordado !== '') $extra[] = "Para/Bordado: $bordado";

    $texto_extra = count($extra) ? ' (' . implode(' | ', $extra) . ')' : '';
    $lineas_detalle[] = "{$cant}x {$nombre}{$texto_extra} - $" . number_format($precio * $cant, 2);
}

$detalle_texto = implode("\n", $lineas_detalle);
$quien_final = count($quienes_bordado) ? implode(', ', $quienes_bordado) : $cliente_sesion;
$carrera_final = count($carreras_detectadas) ? implode(', ', $carreras_detectadas) : 'General / No aplica';
$talla_final = count($tallas_detectadas) ? implode(', ', $tallas_detectadas) : 'N/A';

$sql = "INSERT INTO jh_pedidos (usuario, quien_solicita, carrera, talla, detalle, total)
        VALUES ($1, $2, $3, $4, $5, $6)";

$res = @pg_query_params($conexion, $sql, [
    $cliente_sesion,
    $quien_final,
    $carrera_final,
    $talla_final,
    $detalle_texto,
    $total
]);

if ($res) {
    echo json_encode(['status' => 'success']);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => pg_last_error($conexion)]);
}