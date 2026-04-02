<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - {{ $order->order_number }}</title>
    <style>
        /* CSS Untuk Thermal Printer 58mm */
        @page {
            margin: 0;
            size: 58mm auto; /* Roll paper 58mm */
        }
        body {
            font-family: 'Consolas', 'Courier New', Courier, monospace;
            font-size: 12px;
            margin: 0;
            padding: 5mm; /* Jarak aman ke tepi kertas */
            width: 58mm;
            box-sizing: border-box;
            line-height: 1.2;
            color: #000;
        }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .mb-1 { margin-bottom: 2px; }
        .mb-2 { margin-bottom: 5px; }
        .mb-4 { margin-bottom: 15px; }
        .mt-2 { margin-top: 5px; }
        
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }
        
        .dashed-line {
            border-bottom: 1px dashed #000;
            margin: 5px 0;
        }

        /* Helpers for Layout */
        .flex { display: flex; }
        .justify-between { justify-content: space-between; }
        
        /* Hilangkan elemen tak perlu saat Print */
        @media print {
            body { padding: 0; }
        }
    </style>
</head>
<body>
    
    <!-- HEADER -->
    <div class="text-center mb-4">
        <h2 class="mb-1" style="font-size: 16px; margin-top:0;">{{ $order->outlet->name ?? 'CASHLY POS' }}</h2>
        <div style="font-size: 10px;">{{ $order->outlet->address ?? 'Alamat Outlet' }}</div>
        <div style="font-size: 10px;">Telp: {{ $order->outlet->phone ?? '-' }}</div>
    </div>
    
    <!-- INFO TRX -->
    <div style="font-size: 10px;">
        <div class="flex justify-between">
            <span>Tgl: {{ $order->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="flex justify-between">
            <span>No : {{ $order->order_number }}</span>
            <span>By : {{ $order->cashier->name ?? 'Kasir M' }}</span>
        </div>
        @if($order->table_id)
        <div class="flex justify-between">
            <span>Tipe: {{ strtoupper(str_replace('_', ' ', $order->order_type)) }}</span>
            <span>Meja: {{ $order->table->number ?? '-' }}</span>
        </div>
        @endif
    </div>

    <div class="dashed-line"></div>

    <!-- ITEMS -->
    <table>
        @foreach($order->items as $item)
        <tr>
            <td colspan="3" class="font-bold">{{ $item->product_name }}</td>
        </tr>
        <tr>
            <td>{{ $item->quantity }}x</td>
            <td class="text-right">{{ number_format($item->unit_price, 0, ',', '.') }}</td>
            <td class="text-right font-bold">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </table>

    <div class="dashed-line"></div>

    <!-- SUMMARY -->
    <table>
        <tr>
            <td colspan="2">Subtotal</td>
            <td class="text-right">{{ number_format($order->subtotal, 0, ',', '.') }}</td>
        </tr>
        
        @if($order->service_charge > 0)
        <tr>
            <td colspan="2">SC ({{ $order->outlet->service_charge_rate }}%)</td>
            <td class="text-right">{{ number_format($order->service_charge, 0, ',', '.') }}</td>
        </tr>
        @endif

        @if($order->tax_amount > 0)
        <tr>
            <td colspan="2">Pajak ({{ $order->outlet->tax_rate }}%)</td>
            <td class="text-right">{{ number_format($order->tax_amount, 0, ',', '.') }}</td>
        </tr>
        @endif

        <tr><td colspan="3"><div class="dashed-line"></div></td></tr>

        <tr>
            <td colspan="2" class="font-bold" style="font-size: 14px;">TOTAL</td>
            <td class="text-right font-bold" style="font-size: 14px;">{{ number_format($order->total, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="dashed-line"></div>

    <!-- PAYMENT -->
    <table>
        @foreach($order->payments as $payment)
        <tr>
            <td colspan="2">Metode</td>
            <td class="text-right">{{ strtoupper($payment->payment_method) }}</td>
        </tr>
        <tr>
            <td colspan="2">Tunai/Dibayar</td>
            <td class="text-right">{{ number_format($payment->amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td colspan="2">Kembali</td>
            <td class="text-right">{{ number_format($payment->change_amount, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </table>
    
    <div class="text-center font-bold" style="margin-top: 15px; font-size: 11px;">
        *** TERIMA KASIH ***<br>
        Powered by Cashly POS
    </div>

    <script>
        // Otomatis mencetak saat halaman dimuat
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>
