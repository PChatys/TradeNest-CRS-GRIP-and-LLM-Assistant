<!DOCTYPE html>
<html>
<head>
    <title>Twoje zamówienie jest już w Twoich rękach</title>
</head>
<body>
    <h1>Twoje zamówienie jest już w Twoich rękach</h1>
    <p>Szanowny/a {{ $order->user->client->name . ' ' . $order->user->client->surname }},</p>

    @foreach ($productsBySeller as $sellerName => $items)
    <p>Miło nam poinformować, że Twoje zamówienie o numerze <strong>{{ $order->order_id }}</strong> z sklepu <strong>{{ $sellerName }}</strong> zostało dostarczone i jest już w Twoich rękach.</p>

    <p>Oto szczegóły zamówienia:</p>

    <ul>
        <li>Numer zamówienia: {{ $order->order_id }}</li>
        <li>Data zamówienia: {{ $order->created_at }}</li>
        <li>Kwota całkowita: {{ number_format($order->total, 2, ',', ' ') }} PLN</li>
        <li>Status zamówienia: {{ $order_status_save }}</li>
    </ul>

    <h2>Szczegóły dostarczonych produktów z sklepu {{ $sellerName }}:</h2>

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
                        <td>{{ number_format($item->price / $item->quantity, 2, ',', ' ') }} PLN</td>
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

    <p>Dziękujemy za zakupy w naszym serwisie! Mamy nadzieję, że jesteś zadowolony/a z naszych produktów. Jeśli masz jakieś pytania, uwagi lub chciałbyś/chciałabyś podzielić się opinią, zapraszamy do kontaktu.</p>

    <p>Email: support@tradenest.com</p>
    <p>Telefon: +48 123 456 789</p>

    <p>Pozdrawiamy i zapraszamy ponownie,<br>Zespół TradeNest</p>
</body>
</html>
