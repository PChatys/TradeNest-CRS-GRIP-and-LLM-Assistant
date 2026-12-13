<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Przypomnienie o weryfikacji konta</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            background-color: #f9f9f9;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        h1 {
            font-size: 24px;
            color: #5a2d82;
            text-align: center;
        }
        p {
            font-size: 16px;
            margin: 15px 0;
        }
        .highlight {
            font-size: 18px;
            color: red;
            font-weight: bold;
        }
        .button-container {
            text-align: center;
            margin: 30px 0;
        }
        .button {
            display: inline-block;
            padding: 12px 25px;
            font-size: 16px;
            color: white; /* Biały kolor tekstu */
            background-color: #333; /* Ciemniejszy kolor tła przycisku */
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }
        .footer {
            font-size: 14px;
            color: #555;
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Witaj, <strong>{{ $name }} {{ $surname }}</strong>!</h1>

        <p>Twoje konto zostało utworzone dnia: <strong>{{ $creationDate }}</strong>.</p>
        <p>Przypominamy, że Twoje konto nie zostało jeszcze zweryfikowane. Aby uniknąć usunięcia konta, prosimy o przeprowadzenie weryfikacji.</p>
        <p><strong>Masz na to jeszcze:</strong> <span class="highlight">{{ $daysUntilDeletion }} dni</span>. Po tym czasie konto zostanie usunięte.</p>

        <div class="button-container">
            <a href="{{ $verificationUrl }}" class="button"><strong>Zweryfikuj konto</strong></a>
        </div>

        <p><strong class="highlight">Uwaga:</strong> Link weryfikacyjny jest ważny przez <span class="highlight">60 minut</span>.</p>

        <p class="footer">Jeśli masz jakiekolwiek pytania, skontaktuj się z naszym zespołem wsparcia.</p>

        <p class="footer">Pozdrawiamy,<br><strong>Zespół TradeNest</strong></p>
    </div>
</body>
</html>
