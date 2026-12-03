<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>{{ $esComprobante ? 'Recibo '.$numero : 'Pre-cuenta' }}</title>
    <style>
        @page {
            size: 80mm auto;
            margin: 3mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.3;
            width: 72mm;
            margin: 0 auto;
            padding-bottom: 10mm;
            color: #000;
        }

        .c { text-align: center; }
        .r { text-align: right; }
        .peq { font-size: 11.5px; }

        .logo { display: block; margin: 0 auto 2px; }

        h1 {
            font-size: 19px;
            font-weight: 900;
            letter-spacing: 1px;
            margin: 2px 0 3px;
            text-transform: uppercase;
        }

        .linea { border-top: 1.5px dashed #000; margin: 7px 0; }
        .doble { border-top: 4px double #000; margin: 7px 0; }

        .titulo {
            font-size: 15px;
            font-weight: 900;
            letter-spacing: 2px;
            text-align: center;
        }

        .subtitulo {
            font-size: 12.5px;
            font-weight: 900;
            letter-spacing: 1px;
            text-align: center;
            border: 2px solid #000;
            padding: 2px;
            margin-top: 4px;
        }

        .numero {
            font-size: 20px;
            font-weight: 900;
            text-align: center;
            letter-spacing: 1px;
        }

        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 2px 0; vertical-align: top; }

        .datos td:first-child { width: 17mm; font-weight: 700; }

        .items th {
            font-size: 11.5px;
            font-weight: 900;
            text-align: left;
            border-bottom: 1.5px solid #000;
            padding-bottom: 3px;
        }
        .items td { padding: 3px 0 1px; }
        .items .cant { width: 9mm; font-weight: 900; }
        .items .imp { width: 18mm; text-align: right; font-weight: 900; }
        .items .sub td { padding: 0 0 3px; font-size: 11.5px; font-weight: 600; }

        .total {
            background: #000;
            color: #fff;
            padding: 5px 8px;
            margin: 6px 0 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 20px;
            font-weight: 900;
        }

        .sello {
            border: 3px solid #000;
            padding: 3px;
            margin: 8px 0;
            font-weight: 900;
            font-size: 18px;
            letter-spacing: 2px;
            text-align: center;
        }

        .seccion {
            font-size: 11.5px;
            font-weight: 900;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }

        .corte {
            margin-top: 10px;
            text-align: center;
            font-size: 11px;
            letter-spacing: 3px;
            overflow: hidden;
            white-space: nowrap;
        }

        @media screen {
            body { padding: 12px; background: #fff; }
        }
    </style>
</head>

<body>
    <div class="c">
        {{-- Logo: si existe public/img/logo-ticket.png (blanco y negro) se usa; si no, el gorro de chef --}}
        @if(file_exists(public_path('img/logo-ticket.png')))
            <img src="{{ asset('img/logo-ticket.png') }}" alt="" class="logo" style="max-width: 48mm; max-height: 22mm;">
        @else
            <svg class="logo" width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21a1 1 0 0 0 1-1v-5.35c0-.457.316-.844.727-1.041a4 4 0 0 0-2.134-7.589 5 5 0 0 0-9.186 0 4 4 0 0 0-2.134 7.588c.411.198.727.585.727 1.041V20a1 1 0 0 0 1 1Z" />
                <path d="M6 17h12" />
            </svg>
        @endif

        <h1>{{ $local['nombre'] }}</h1>
        <div class="peq">
            @if(!empty($local['ruc']))RUC {{ $local['ruc'] }}@endif
            @if(!empty($local['ruc']) && !empty($local['celular'])) · @endif
            @if(!empty($local['celular']))Cel. {{ $local['celular'] }}@endif
        </div>
        @if(!empty($local['direccion']))
            <div class="peq">{{ $local['direccion'] }}</div>
        @endif
    </div>

    <div class="doble"></div>

    @if($esComprobante)
        <div class="titulo">RECIBO DE VENTA</div>
        <div class="numero">N° {{ $numero }}</div>
        @if($modo === 'platos')
            <div class="subtitulo">PAGO PARCIAL · POR PLATOS</div>
        @elseif($modo === 'monto')
            <div class="subtitulo">PAGO A CUENTA · POR MONTO</div>
        @endif
    @else
        <div class="sello">PRE-CUENTA</div>
        @if($modo === 'saldo')
            <div class="subtitulo">SALDO PENDIENTE</div>
        @endif
    @endif

    <div class="doble"></div>

    <table class="datos">
        <tr>
            <td>Fecha</td>
            <td>{{ $fecha->format('d/m/Y') }}</td>
            <td class="r"><strong>Hora</strong> {{ $fecha->format('H:i') }}</td>
        </tr>
        @if($mesa)
            <tr>
                <td>Mesa</td>
                <td colspan="2"><strong style="font-size:16px">{{ $mesa }}</strong>@if($sala) <span class="peq">({{ $sala }})</span>@endif</td>
            </tr>
        @endif

        @if($delivery)
            <tr>
                <td>Pedido</td>
                <td colspan="2"><strong style="font-size:16px">DELIVERY</strong></td>
            </tr>
            <tr>
                <td>Teléfono</td>
                <td colspan="2">{{ $delivery['telefono'] }}</td>
            </tr>
            <tr>
                <td>Dirección</td>
                <td colspan="2">{{ $delivery['direccion'] }}</td>
            </tr>
        @endif
        <tr>
            <td>Atendió</td>
            <td colspan="2">{{ $mozo }}</td>
        </tr>
        @if($esComprobante && $cajero)
            <tr>
                <td>Cajero</td>
                <td colspan="2">{{ $cajero }}</td>
            </tr>
        @endif
        @if($cliente)
            <tr>
                <td>Cliente</td>
                <td colspan="2">{{ $cliente }}</td>
            </tr>
        @endif
    </table>

    <div class="linea"></div>

    @if($items->isNotEmpty())
        <table class="items">
            <thead>
                <tr>
                    <th class="cant">CANT</th>
                    <th style="text-align: center">DESCRIPCIÓN</th>
                    <th class="imp">IMPORTE</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $i)
                    <tr>
                        <td class="cant">{{ $i->cantidad }}</td>
                        <td>{{ $i->nombre }}</td>
                        <td class="imp">{{ number_format((float) $i->precio_unitario * $i->cantidad, 2) }}</td>
                    </tr>
                    @if($i->cantidad > 1)
                        <tr class="sub">
                            <td></td>
                            <td colspan="2">{{ number_format((float) $i->precio_unitario, 2) }} c/u</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    @else
        {{-- Pago por monto: no se detallan platos --}}
        <div class="c" style="margin: 6px 0;">
            <div style="font-weight:900">Pago a cuenta</div>
            @if($totalCuenta !== null)
                <div class="peq">Total de la cuenta: S/ {{ number_format($totalCuenta, 2) }}</div>
            @endif
        </div>
    @endif

    <div class="linea"></div>

    @if($abonos > 0 || $envio > 0)
        <table>
            <tr>
                <td>Subtotal</td>
                <td class="r">{{ number_format($subtotal, 2) }}</td>
            </tr>
            @if($envio > 0)
                <tr>
                    <td>Costo de envío</td>
                    <td class="r">{{ number_format($envio, 2) }}</td>
                </tr>
            @endif
            @if($abonos > 0)
                <tr>
                    <td>{{ $esComprobante ? 'Abonos anteriores' : 'Pagado a cuenta' }}</td>
                    <td class="r">- {{ number_format($abonos, 2) }}</td>
                </tr>
            @endif
        </table>
    @endif

    <div class="total">
        <span>{{ $modo === 'saldo' ? 'SALDO S/' : 'TOTAL S/' }}</span>
        <span>{{ number_format($total, 2) }}</span>
    </div>

    @if($esComprobante && $pagos->isNotEmpty())
        <div class="seccion" style="margin-top:8px">FORMA DE PAGO</div>
        <table>
            @foreach($pagos as $p)
                <tr>
                    <td>{{ $p->medioPago->nombre }}</td>
                    <td class="r">{{ number_format((float) $p->monto, 2) }}</td>
                </tr>
                @if($p->monto_recibido !== null && (float) $p->vuelto > 0)
                    <tr class="peq">
                        <td>&nbsp;&nbsp;Recibido</td>
                        <td class="r">{{ number_format((float) $p->monto_recibido, 2) }}</td>
                    </tr>
                    <tr class="peq">
                        <td>&nbsp;&nbsp;Vuelto</td>
                        <td class="r">{{ number_format((float) $p->vuelto, 2) }}</td>
                    </tr>
                @endif
            @endforeach
        </table>
    @endif

    <div class="linea"></div>

    <div class="c">
        @if($esComprobante)
            <div style="font-weight:900">{{ $local['mensaje'] ?? '¡Gracias por su preferencia!' }}</div>
            @if(!empty($local['despedida']))
                <div>{{ $local['despedida'] }}</div>
            @endif
        @else
            <div class="peq">Este documento no es un comprobante de pago.</div>
        @endif
    </div>

    @if($anulado)
        <div class="sello">*** ANULADO ***</div>
    @endif

    <div class="corte">✂ - - - - - - - - - - - - - - - - -</div>

    <script>
        // Al terminar (o cancelar) la impresión, esta pestaña se cierra y queda el sistema
        window.addEventListener('afterprint', () => window.close());
        window.addEventListener('load', () => window.print());
    </script>
</body>

</html>