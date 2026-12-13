<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Powiadomienie o usunięciu konta</title>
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
        <p>Przykro nam, ale Twoje konto zostało usunięte. Jeśli masz jakiekolwiek pytania, skontaktuj się z naszym zespołem wsparcia.</p>

        <p class="footer">Pozdrawiamy,<br><strong>Zespół TradeNest</strong></p>
    </div>
</body>
</html>
