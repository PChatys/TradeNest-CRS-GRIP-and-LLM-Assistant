<?php

// Pełna ścieżka do katalogu projektu Laravel
$projectPath = '/home/pchatys/MarketPlace_X';

// Ustawienie katalogu roboczego
chdir($projectPath);


$command = 'php artisan schedule:send-payment-confirmation';


$output = [];
$returnVar = null;


exec($command, $output, $returnVar);

// Wyświetlenie wyniku
if ($returnVar === 0) {
    echo "Ponowne wysłanie emaili o przypomnieniu płatności zostało pomyślnie wykonane.\n";
    echo implode("\n", $output);
} else {
    echo "Wystąpił błąd podczas wykonywania komendy [Ponownego wysyłania wiadomości o przypomnieniu płatności]. Kod błędu: $returnVar\n";
    echo implode("\n", $output);
}

?>
