<!DOCTYPE html>
<html>
<head>
    <title>Podsumowanie Twojego zamówienia</title>
</head>
<body>
    <h1>Dziękujemy za zamówienie!</h1>
    <p>Szanowny/a {{ $order->user->client->name . ' ' . $order->user->client->surname }},</p>

    <p>Oto podsumowanie Twojego zamówienia:</p>

    <ul>
        <li>Numer zamówienia: {{ $order->order_id }}</li>
        <li>Data zamówienia: {{ $order->created_at }}</li>
        <li>Kwota całkowita: {{ number_format($order->total, 2, ',', ' ') }} PLN</li>
        <li>Status zamówienia: {{ $order_status_save }}</li>
    </ul>

    <h2>Szczegóły zamówienia:</h2>

    @foreach ($productsBySeller as $sellerName => $items)
        <h3>Sprzedawca: {{ $sellerName }}</h3>

        <table border="1" cellpadding="10" style="border-collapse: collapse; width: 100%; margin-bottom: 20px;">
            <thead>
                <tr>
                    <th>Nazwa produktu</th>
                    <th>Ilość</th>
                    <th>Cena jednostkowa</th>
                    <th>Łączna cena</th>
                    <th>Obraz przedmiotu</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td>{{ $item->product->name }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->price / $item->quantity , 2, ',', ' ') }} PLN</td>
                        <td>{{ number_format($item->price, 2, ',', ' ') }} PLN</td>
                        <td style="text-align: center; vertical-align: middle;">
                            @if ($item->product->main_image)
                                <img src="cid:{{ basename($item->product->main_image->path) }}" 
                                     alt="{{ $item->product->main_image->image_proper_name }}" 
                                     style="max-width: 100px; max-height: 100px; width: auto; height: auto; image-rendering: -webkit-optimize-contrast;">
                            @else
                                Brak zdjęcia
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">Brak produktów w zamówieniu</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <p>Jeśli masz pytania, skontaktuj się z nami.</p>
    <p>Email: support@tradenest.com</p>
    <p>Telefon: +48 123 456 789</p>


    <p>Pozdrawiamy,<br>Zespół TradeNest</p>
</body>
</html>
