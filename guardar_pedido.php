<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';

if (empty($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Debes iniciar sesión para confirmar la compra.']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['carrito']) || !is_array($data['carrito'])) {
    echo json_encode(['status' => 'error', 'message' => 'Carrito vacío o inválido']);
    exit;
}

if (!$conexion) {
    echo json_encode(['status' => 'error', 'message' => 'Sin conexión a la base de datos']);
    exit;
}

function esPrendaItem(array $item): bool {
    $cat = mb_strtolower(trim((string)($item['categoria'] ?? '')), 'UTF-8');
    $nom = mb_strtolower(trim((string)($item['nombre'] ?? '')), 'UTF-8');

    if (in_array($cat, ['ropa', 'uniforme', 'uniformes'], true)) {
        return true;
    }
    foreach (['playera', 'polo', 'sudadera', 'sueter', 'suéter', 'uniforme', 'camisa', 'chamarra'] as $palabra) {
        if (strpos($nom, $palabra) !== false) {
            return true;
        }
    }
    return false;
}

$cliente_sesion = trim((string) $_SESSION['usuario']);
$total = isset($data['total']) ? floatval($data['total']) : 0;
$metodo_pago = trim($data['metodo_pago'] ?? 'Tarjeta');
$ref_pago = trim($data['referencia_pago'] ?? '');

if (!in_array($metodo_pago, ['Mercado Pago', 'PayPal', 'Tarjeta'], true)) {
    $metodo_pago = 'Tarjeta';
}

$lineas_detalle = [];
$quienes_bordado = [];
$carreras_detectadas = [];
$tallas_detectadas = [];

foreach ($data['carrito'] as $item) {
    $nombre  = trim($item['nombre'] ?? 'Producto');
    $cant    = max(1, intval($item['cantidad'] ?? 1));
    $precio  = floatval($item['precio'] ?? 0);
    $carrera = trim($item['carrera'] ?? '');
    $bordado = trim($item['bordado'] ?? '');

    $es_prenda = esPrendaItem($item);
    $talla  = $es_prenda ? trim($item['talla'] ?? '') : '';
    $genero = $es_prenda ? trim($item['genero'] ?? '') : '';

    if ($carrera !== '' && !in_array($carrera, $carreras_detectadas, true)) {
        $carreras_detectadas[] = $carrera;
    }

    if ($es_prenda) {
        $etiqueta_talla = trim($talla . ($genero !== '' ? " ($genero)" : ''));
        if ($etiqueta_talla !== '' && !in_array($etiqueta_talla, $tallas_detectadas, true)) {
            $tallas_detectadas[] = $etiqueta_talla;
        }
    }

    if ($bordado !== '' && !in_array($bordado, $quienes_bordado, true)) {
        $quienes_bordado[] = $bordado;
    }

    $extra = [];
    if ($carrera !== '') $extra[] = "Carrera: $carrera";
    if ($es_prenda && $talla !== '')  $extra[] = "Talla: $talla";
    if ($es_prenda && $genero !== '') $extra[] = "Corte: $genero";
    if ($bordado !== '') $extra[] = "Para/Bordado: $bordado";

    $texto_extra = count($extra) ? ' (' . implode(' | ', $extra) . ')' : '';
    $lineas_detalle[] = "{$cant}x {$nombre}{$texto_extra} - $" . number_format($precio * $cant, 2);
}

$linea_pago = "Pago: {$metodo_pago}" . ($ref_pago !== '' ? " [Ref: {$ref_pago}]" : '');
$lineas_detalle[] = $linea_pago;

$detalle_texto = implode("\n", $lineas_detalle);
$quien_final   = count($quienes_bordado) ? implode(', ', $quienes_bordado) : $cliente_sesion;
$carrera_final = count($carreras_detectadas) ? implode(', ', $carreras_detectadas) : 'General / No aplica';
$talla_final   = count($tallas_detectadas) ? implode(', ', $tallas_detectadas) : 'No aplica (no es prenda)';

$sql = "INSERT INTO jh_pedidos (usuario, quien_solicita, carrera, talla, metodo_pago, detalle, detalles, total)
        VALUES ($1, $2, $3, $4, $5, $6, $6, $7)
        RETURNING id_pedido";

$res = @pg_query_params($conexion, $sql, [
    $cliente_sesion,
    $quien_final,
    $carrera_final,
    $talla_final,
    $metodo_pago,
    $detalle_texto,
    $total
]);

if ($res) {
    $fila = pg_fetch_assoc($res);
    echo json_encode([
        'status' => 'success',
        'id_pedido' => $fila['id_pedido'] ?? null,
        'metodo_pago' => $metodo_pago
    ]);
} else {
    $err = pg_last_error($conexion);
    echo json_encode(['status' => 'error', 'message' => $err ?: 'No se pudo insertar el pedido']);
}