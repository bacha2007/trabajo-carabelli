<?php
declare(strict_types=1);

// Catálogo y stock de ejemplo compartidos conceptualmente con app.js.
$catalogo = [
    'corte' => ['nombre' => 'Corte y peinado', 'categoria' => 'Servicio', 'precio' => 12000, 'stock' => 12],
    'brushing' => ['nombre' => 'Brushing', 'categoria' => 'Servicio', 'precio' => 8500, 'stock' => 10],
    'color' => ['nombre' => 'Coloración', 'categoria' => 'Servicio', 'precio' => 32000, 'stock' => 6],
    'nutricion' => ['nombre' => 'Nutrición capilar', 'categoria' => 'Servicio', 'precio' => 18000, 'stock' => 8],
    'shampoo' => ['nombre' => 'Shampoo nutritivo', 'categoria' => 'Producto', 'precio' => 9500, 'stock' => 15],
    'mascara' => ['nombre' => 'Máscara capilar', 'categoria' => 'Producto', 'precio' => 14500, 'stock' => 9],
];
$errores = [];
$lineasVenta = [];
$subtotal = 0.0;
$descuento = 0.0;
$iva = 0.0;
$total = 0.0;
$motivosDescuento = [];
$cliente = '';
$telefono = '';
$email = '';
$fechaTurno = '';
$medioPago = '';
$clienteFrecuente = false;
$solicitudDirecta = $_SERVER['REQUEST_METHOD'] !== 'POST';

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (!$solicitudDirecta) {
    $cliente = trim((string) ($_POST['cliente'] ?? ''));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $fechaTurno = trim((string) ($_POST['fecha_turno'] ?? ''));
    $medioPago = (string) ($_POST['medio_pago'] ?? '');
    $clienteFrecuente = isset($_POST['cliente_frecuente']) && $_POST['cliente_frecuente'] === '1';

    if ($cliente === '' || strlen($cliente) > 80) {
        $errores[] = 'Ingresá un nombre de cliente de hasta 80 caracteres.';
    }
    if ($telefono === '' || strlen($telefono) > 30) {
        $errores[] = 'Ingresá un teléfono de hasta 30 caracteres.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $errores[] = 'Ingresá un correo electrónico válido de hasta 120 caracteres.';
    }
    if (!in_array($medioPago, ['efectivo', 'debito', 'credito', 'transferencia'], true)) {
        $errores[] = 'Seleccioná un medio de pago válido.';
    }
    if ($fechaTurno !== '') {
        $fechaValidada = DateTime::createFromFormat('!Y-m-d', $fechaTurno);
        $fechaErrores = DateTime::getLastErrors();
        $fechaTieneErrores = $fechaErrores !== false
            && ($fechaErrores['warning_count'] > 0 || $fechaErrores['error_count'] > 0);
        if (!$fechaValidada || $fechaTieneErrores || $fechaValidada->format('Y-m-d') !== $fechaTurno) {
            $errores[] = 'La fecha del turno no es válida.';
        } elseif ($fechaValidada < new DateTime('today')) {
            $errores[] = 'La fecha del turno no puede ser anterior a hoy.';
        }
    }

    $carritoJson = (string) ($_POST['carrito_json'] ?? '');
    $carrito = json_decode($carritoJson, true);
    if (!is_array($carrito) || $carrito === []) {
        $errores[] = 'La venta debe incluir al menos un servicio o producto.';
    } elseif (count($carrito) > count($catalogo)) {
        $errores[] = 'El carrito contiene artículos repetidos o no válidos.';
    } else {
        $idsVistos = [];
        foreach ($carrito as $renglon) {
            if (!is_array($renglon) || !isset($renglon['id'], $renglon['cantidad'])
                || !is_string($renglon['id'])
                || (!is_int($renglon['cantidad']) && !is_string($renglon['cantidad']))) {
                $errores[] = 'El detalle de la venta tiene un formato incorrecto.';
                break;
            }
            $id = $renglon['id'];
            $cantidad = filter_var($renglon['cantidad'], FILTER_VALIDATE_INT);
            if (!isset($catalogo[$id]) || $cantidad === false || $cantidad < 1
                || $cantidad > $catalogo[$id]['stock'] || isset($idsVistos[$id])) {
                $errores[] = 'Hay un artículo desconocido o una cantidad no disponible.';
                break;
            }

            $idsVistos[$id] = true;
            $articulo = $catalogo[$id];
            $importe = $articulo['precio'] * $cantidad;
            $subtotal += $importe;
            $lineasVenta[] = [
                'nombre' => $articulo['nombre'],
                'categoria' => $articulo['categoria'],
                'cantidad' => $cantidad,
                'precio' => $articulo['precio'],
                'importe' => $importe,
            ];
        }
    }

    if ($errores === []) {
        $porcentajeDescuento = 0.0;
        if ($medioPago === 'efectivo') {
            $porcentajeDescuento += 0.10;
            $motivosDescuento[] = '10% por pago al contado';
        }
        if ($subtotal > 50000) {
            $porcentajeDescuento += 0.15;
            $motivosDescuento[] = '15% por compra mayor a $50.000';
        }
        if ($clienteFrecuente) {
            $porcentajeDescuento += 0.05;
            $motivosDescuento[] = '5% por cliente frecuente';
        }
        if ($porcentajeDescuento > 0.20) {
            $motivosDescuento[] = 'tope máximo aplicado: 20%';
        }
        $porcentajeDescuento = min($porcentajeDescuento, 0.20);
        $descuento = round($subtotal * $porcentajeDescuento, 2);
        $baseImponible = $subtotal - $descuento;
        $iva = round($baseImponible * 0.21, 2);
        $total = $baseImponible + $iva;
    }
}

function moneda(float $importe): string
{
    return '$' . number_format($importe, 2, ',', '.');
}

$fechaHora = new DateTime('now');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $solicitudDirecta ? 'Iniciar una venta' : ($errores === [] ? 'Ticket de venta' : 'Revisar venta'); ?> | Salón Esencia</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .receipt-wrap { max-width: 720px; margin: 45px auto; padding: 0 18px; }
        .receipt { padding: 30px; border: 1px solid #e2e8e3; border-radius: 16px; background: white; box-shadow: 0 12px 35px rgb(34 54 43 / 5%); }
        .receipt-header { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
        .receipt-header img { width: 54px; height: 54px; }
        .receipt-header h1 { margin: 0 0 4px; font-size: 1.7rem; }
        .receipt-header p, .receipt-meta p { margin: 0 0 5px; color: #738078; font-size: .85rem; }
        .receipt-meta { padding: 14px 0; border-top: 1px solid #e2e8e3; border-bottom: 1px solid #e2e8e3; }
        .receipt-table { width: 100%; margin: 20px 0; border-collapse: collapse; font-size: .85rem; }
        .receipt-table th, .receipt-table td { padding: 10px 6px; border-bottom: 1px solid #e2e8e3; text-align: left; }
        .receipt-table th:last-child, .receipt-table td:last-child { text-align: right; }
        .receipt-totals { max-width: 360px; margin-left: auto; }
        .receipt-totals p { display: flex; justify-content: space-between; gap: 12px; margin: 10px 0; }
        .receipt-totals .final { padding-top: 12px; border-top: 1px solid #e2e8e3; font-size: 1.1rem; font-weight: 700; }
        .receipt-actions { display: flex; gap: 10px; margin-top: 22px; }
        .receipt-actions a, .receipt-actions button { padding: 12px 16px; border: 0; border-radius: 9px; background: #376b54; color: white; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .error-list { margin: 15px 0; padding: 13px 15px 13px 34px; border-radius: 9px; background: #fbf0ee; color: #843e37; }
        @media print { .receipt-wrap { margin: 0 auto; } .receipt { border: 0; box-shadow: none; } .receipt-actions { display: none; } }
    </style>
</head>
<body>
<main class="receipt-wrap">
    <section class="receipt">
        <?php if ($solicitudDirecta): ?>
            <div class="receipt-header">
                <img src="img/logo.png" alt="">
                <div><h1>Primero abrí la caja</h1><p>Esta página muestra el ticket después de confirmar una venta.</p></div>
            </div>
            <p>Volvé a la caja, completá los datos del cliente y agregá al menos un servicio o producto.</p>
        <?php elseif ($errores !== []): ?>
            <div class="receipt-header">
                <img src="img/logo.png" alt="">
                <div><h1>No se pudo procesar la venta</h1><p>Revisá los datos indicados y volvé al formulario.</p></div>
            </div>
            <ul class="error-list">
                <?php foreach ($errores as $error): ?><li><?php echo escapar($error); ?></li><?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="receipt-header">
                <img src="img/logo.png" alt="">
                <div><h1>Salón Esencia</h1><p>Ticket de venta · Trabajo práctico educativo</p></div>
            </div>
            <div class="receipt-meta">
                <p><strong>Fecha y hora:</strong> <?php echo escapar($fechaHora->format('d/m/Y H:i:s')); ?></p>
                <p><strong>Cliente:</strong> <?php echo escapar($cliente); ?></p>
                <p><strong>Teléfono:</strong> <?php echo escapar($telefono); ?> · <strong>Email:</strong> <?php echo escapar($email); ?></p>
                <?php if ($fechaTurno !== ''): ?><p><strong>Fecha de turno:</strong> <?php echo escapar((new DateTime($fechaTurno))->format('d/m/Y')); ?></p><?php endif; ?>
                <p><strong>Medio de pago:</strong> <?php echo escapar(ucfirst($medioPago)); ?><?php echo $clienteFrecuente ? ' · Cliente frecuente' : ''; ?></p>
            </div>
            <table class="receipt-table">
                <thead><tr><th>Detalle</th><th>Cant.</th><th>Precio</th><th>Importe</th></tr></thead>
                <tbody>
                    <?php foreach ($lineasVenta as $linea): ?>
                        <tr>
                            <td><?php echo escapar($linea['nombre']); ?> <small>(<?php echo escapar($linea['categoria']); ?>)</small></td>
                            <td><?php echo (int) $linea['cantidad']; ?></td>
                            <td><?php echo moneda((float) $linea['precio']); ?></td>
                            <td><?php echo moneda((float) $linea['importe']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="receipt-totals">
                <p><span>Subtotal</span><strong><?php echo moneda($subtotal); ?></strong></p>
                <p><span>Descuento<?php echo $motivosDescuento !== [] ? ' (' . escapar(implode(', ', $motivosDescuento)) . ')' : ''; ?></span><strong>−<?php echo moneda($descuento); ?></strong></p>
                <p><span>IVA (21%)</span><strong><?php echo moneda($iva); ?></strong></p>
                <p class="final"><span>Total</span><strong><?php echo moneda($total); ?></strong></p>
            </div>
            <p style="margin:24px 0 0;color:#738078;text-align:center;font-size:.82rem">¡Gracias por elegirnos!</p>
        <?php endif; ?>
        <div class="receipt-actions">
            <?php if (!$solicitudDirecta && $errores === []): ?><button type="button" onclick="window.print()">Imprimir ticket</button><?php endif; ?>
            <a href="index.html">Ir a la caja</a>
        </div>
    </section>
</main>
</body>
</html>
