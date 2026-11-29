<?php
session_start();
require_once 'conexion.php';

if (empty($_SESSION['usuario'])) {
    header('Location: index.php?login_requerido=1');
    exit;
}

$usuario_actual = htmlspecialchars((string) $_SESSION['usuario'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmar Compra y Pago | TecNM Huejutla</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-tecnm { background-color: #1B365D; }
        .text-tecnm-orange { color: #c95d2e; }
        .bg-tecnm-orange { background-color: #c95d2e; }
    </style>
</head>
<body class="bg-slate-50 font-sans text-slate-800 min-h-screen">
    <header class="bg-tecnm text-white py-4 px-6 shadow-md">
        <div class="max-w-5xl mx-auto flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <img src="src/original_Logo-TecNM-2017.png" alt="Logo TecNM" class="h-10 w-auto bg-white p-1 rounded">
                <div>
                    <h1 class="font-extrabold text-lg leading-tight">Confirmación de Compra</h1>
                    <p class="text-xs text-blue-200">Sesión activa: <strong><?= $usuario_actual ?></strong></p>
                </div>
            </div>
            <a href="index.php" class="text-xs font-bold bg-white/10 hover:bg-white/20 px-4 py-2 rounded-xl transition-colors">
                ← Volver a la tienda
            </a>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-6 py-10 grid grid-cols-1 lg:grid-cols-3 gap-8">
        <section class="lg:col-span-2 bg-white rounded-3xl p-6 shadow-sm border border-slate-200">
            <h2 class="text-xl font-extrabold text-[#1B365D] mb-4">Resumen de Artículos</h2>
            <div id="resumen-articulos" class="space-y-4"></div>
        </section>

        <aside class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 h-fit space-y-5">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Comprador en sesión</p>
                <p class="font-extrabold text-[#1B365D] text-base"><?= $usuario_actual ?></p>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#1B365D] uppercase tracking-wider mb-2">Método de Pago</label>
                <div class="grid grid-cols-3 gap-2 text-xs font-bold">
                    <button type="button" id="btn-mp" onclick="elegirPago('Mercado Pago')" class="pago-btn border-2 border-[#1B365D] bg-blue-50 text-[#1B365D] py-2.5 px-2 rounded-xl text-center">
                        Mercado Pago
                    </button>
                    <button type="button" id="btn-pp" onclick="elegirPago('PayPal')" class="pago-btn border border-slate-200 bg-white text-slate-600 py-2.5 px-2 rounded-xl text-center">
                        PayPal
                    </button>
                    <button type="button" id="btn-tj" onclick="elegirPago('Tarjeta')" class="pago-btn border border-slate-200 bg-white text-slate-600 py-2.5 px-2 rounded-xl text-center">
                        Tarjeta
                    </button>
                </div>
            </div>

            <div id="panel-tarjeta" class="hidden space-y-2 bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs">
                <input type="text" id="num-tarjeta" maxlength="19" placeholder="Número de tarjeta (ej. 4111 •••• •••• 1111)" class="w-full border border-slate-200 bg-white rounded-lg p-2">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" id="exp-tarjeta" maxlength="5" placeholder="MM/AA" class="border border-slate-200 bg-white rounded-lg p-2">
                    <input type="text" id="cvv-tarjeta" maxlength="4" placeholder="CVV" class="border border-slate-200 bg-white rounded-lg p-2">
                </div>
            </div>

            <div id="panel-wallet" class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs text-slate-600">
                <span id="info-wallet">Se registrará el pago con <strong>Mercado Pago</strong> al confirmar.</span>
            </div>

            <div class="flex justify-between items-center pt-2 border-t border-slate-100">
                <span class="font-bold text-slate-500">Total a pagar:</span>
                <span id="total-checkout" class="font-extrabold text-2xl text-emerald-600">$0.00</span>
            </div>

            <button id="btn-confirmar" onclick="confirmarPedido()" class="w-full bg-tecnm-orange hover:bg-orange-700 text-white font-bold py-3.5 rounded-xl shadow-md transition-colors">
                Confirmar y Pagar con Mercado Pago
            </button>
        </aside>
    </main>

    <script>
        const carrito = JSON.parse(localStorage.getItem('carritoTecNM')) || [];
        let metodoActual = 'Mercado Pago';

        function renderResumen() {
            const cont = document.getElementById('resumen-articulos');
            if (!carrito.length) {
                cont.innerHTML = '<p class="text-slate-500 text-sm">No hay productos en el carrito. <a href="index.php" class="text-[#1B365D] font-bold underline">Ir a la tienda</a></p>';
                document.getElementById('btn-confirmar').disabled = true;
                return;
            }

            let total = 0;
            cont.innerHTML = '';
            carrito.forEach(item => {
                const subtotal = (parseFloat(item.precio) || 0) * (parseInt(item.cantidad, 10) || 1);
                total += subtotal;
                const datosExtra = [];
                if (item.bordado) datosExtra.push(`Quién: ${item.bordado}`);
                if (item.carrera) datosExtra.push(`Carrera: ${item.carrera}`);
                if (item.talla) datosExtra.push(`Talla: ${item.talla}${item.genero ? ' (' + item.genero + ')' : ''}`);

                cont.innerHTML += `
                    <div class="flex items-center justify-between border border-slate-100 rounded-2xl p-4 bg-slate-50/60 gap-4">
                        <div class="flex items-center space-x-4">
                            <img src="${item.img}" alt="${item.nombre}" class="w-16 h-16 object-cover rounded-xl bg-white border">
                            <div>
                                <h3 class="font-extrabold text-slate-800 text-sm">${item.nombre}</h3>
                                ${datosExtra.length ? `<p class="text-xs text-[#1B365D] font-semibold mt-0.5">${datosExtra.join(' • ')}</p>` : ''}
                                <p class="text-xs text-slate-500 mt-1">Cantidad: ${item.cantidad} × $${parseFloat(item.precio).toFixed(2)}</p>
                            </div>
                        </div>
                        <span class="font-extrabold text-emerald-600 text-base">$${subtotal.toFixed(2)}</span>
                    </div>
                `;
            });
            document.getElementById('total-checkout').innerText = '$' + total.toFixed(2);
        }

        function elegirPago(metodo) {
            metodoActual = metodo;
            document.querySelectorAll('.pago-btn').forEach(b => {
                b.classList.remove('border-2', 'border-[#1B365D]', 'bg-blue-50', 'text-[#1B365D]');
                b.classList.add('border', 'border-slate-200', 'bg-white', 'text-slate-600');
            });
            const ids = { 'Mercado Pago': 'btn-mp', 'PayPal': 'btn-pp', 'Tarjeta': 'btn-tj' };
            const activo = document.getElementById(ids[metodo]);
            if (activo) {
                activo.classList.remove('border', 'border-slate-200', 'bg-white', 'text-slate-600');
                activo.classList.add('border-2', 'border-[#1B365D]', 'bg-blue-50', 'text-[#1B365D]');
            }

            const panelTarjeta = document.getElementById('panel-tarjeta');
            const panelWallet = document.getElementById('panel-wallet');
            const infoWallet = document.getElementById('info-wallet');
            const btnConfirmar = document.getElementById('btn-confirmar');

            if (metodo === 'Tarjeta') {
                panelTarjeta.classList.remove('hidden');
                panelWallet.classList.add('hidden');
                btnConfirmar.innerText = 'Confirmar y Pagar con Tarjeta';
            } else if (metodo === 'PayPal') {
                panelTarjeta.classList.add('hidden');
                panelWallet.classList.remove('hidden');
                infoWallet.innerHTML = 'Se registrará el pago con cuenta o saldo de <strong>PayPal</strong>.';
                btnConfirmar.innerText = 'Confirmar y Pagar con PayPal';
            } else {
                panelTarjeta.classList.add('hidden');
                panelWallet.classList.remove('hidden');
                infoWallet.innerHTML = 'Se registrará el pago con <strong>Mercado Pago</strong> al confirmar.';
                btnConfirmar.innerText = 'Confirmar y Pagar con Mercado Pago';
            }
        }

        function confirmarPedido() {
            if (!carrito.length) return;
            let ref = '';
            if (metodoActual === 'Tarjeta') {
                const digitos = (document.getElementById('num-tarjeta').value || '').replace(/\D/g, '');
                if (digitos.length < 4) return alert('Ingresa al menos los últimos 4 dígitos de la tarjeta.');
                ref = 'TARJ-****' + digitos.slice(-4);
            } else if (metodoActual === 'Mercado Pago') {
                ref = 'MP-' + Date.now().toString().slice(-6);
            } else {
                ref = 'PP-' + Date.now().toString().slice(-6);
            }

            const total = carrito.reduce((acc, p) => acc + ((parseFloat(p.precio) || 0) * (parseInt(p.cantidad, 10) || 1)), 0);

            fetch('guardar_pedido.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    carrito: carrito,
                    total: total,
                    metodo_pago: metodoActual,
                    referencia_pago: ref
                })
            })
            .then(async res => {
                const txt = await res.text();
                try { return JSON.parse(txt); } catch (e) { throw new Error(txt || 'Respuesta inválida'); }
            })
            .then(data => {
                if (data.status === 'success') {
                    alert(`¡Pedido #${data.id_pedido || ''} confirmado con ${metodoActual}!`);
                    localStorage.removeItem('carritoTecNM');
                    window.location.href = 'index.php';
                } else {
                    alert('Error al confirmar el pedido: ' + (data.message || 'Intenta de nuevo.'));
                }
            })
            .catch(err => alert('Error al confirmar el pedido: ' + err.message));
        }

        renderResumen();
    </script>
</body>
</html>