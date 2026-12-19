<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Resi Pesanan {{ $order->order_number ?? '#'.$order->id }} - Kembar Jaya Farm</title>
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; margin: 0; padding: 24px; background: #fff; }
        .receipt { max-width: 680px; margin: 0 auto; border: 1px solid #d1d5db; border-radius: 8px; padding: 24px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #166534; padding-bottom: 16px; margin-bottom: 20px; }
        .header img { height: 48px; }
        .title { text-align: right; }
        .title h2 { margin: 0; color: #166534; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px; font-size: 14px; }
        .meta p { margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
        th, td { border: 1px solid #e5e7eb; padding: 10px; text-align: left; }
        th { background: #f0fdf4; color: #166534; }
        .total { text-align: right; font-size: 16px; font-weight: bold; margin-top: 16px; }
        .footer { margin-top: 28px; font-size: 12px; color: #6b7280; text-align: center; border-top: 1px dashed #d1d5db; padding-top: 12px; }
        .no-print { text-align: center; margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { padding: 0; } .receipt { border: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <button onclick="window.print()" style="padding: 8px 16px; background: #166534; color: #fff; border: none; border-radius: 6px; cursor: pointer;">Cetak Resi</button>
    </div>

    <div class="receipt">
        <div class="header">
            <img src="{{ asset('images/Logo.png') }}" alt="Kembar Jaya Farm">
            <div class="title">
                <h2>RESI PESANAN</h2>
                <small>{{ $order->order_number ?? '#'.$order->id }}</small>
            </div>
        </div>

        <div class="meta">
            <div>
                <p><strong>Penerima:</strong> {{ $order->recipient_name ?? $order->user->name ?? '-' }}</p>
                <p><strong>Telepon:</strong> {{ $order->recipient_phone ?? '-' }}</p>
                <p><strong>Alamat:</strong> {{ $order->shipping_address }}{{ $order->shipping_city ? ', '.$order->shipping_city : '' }}{{ $order->postal_code ? ' '.$order->postal_code : '' }}</p>
            </div>
            <div>
                <p><strong>Tanggal Pesan:</strong> {{ $order->created_at?->format('d M Y H:i') }} WIB</p>
                <p><strong>Diproses Pada:</strong> {{ $order->processed_at ? $order->processed_at->format('d M Y H:i').' WIB' : '-' }}</p>
                <p><strong>Status:</strong> {{ $order->status_label }}</p>
                <p><strong>Pembayaran:</strong> {{ $order->payment_method_label }}</p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Qty</th>
                    <th>Harga</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items ?? [] as $item)
                <tr>
                    <td>{{ $item->product->name ?? 'Produk dihapus' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>Rp {{ number_format((float) $item->price, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format((float) $item->price * $item->quantity, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total">
            Total Pembayaran: Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
        </div>

        <div class="footer">
            Kembar Jaya Farm — Gg. 2, Kebayan 5, Sragen Kulon, Kec. Sragen, Kabupaten Sragen, Jawa Tengah<br>
            Telp: +62 822-6460-8412 | Email: kembarjayafarmsrg@gmail.com
        </div>
    </div>
</body>
</html>