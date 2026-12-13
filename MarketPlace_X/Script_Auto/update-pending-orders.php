<?php

// Pełna ścieżka do katalogu projektu Laravel
$projectPath = '/home/pchatys/MarketPlace_X';

// Ustawienie katalogu roboczego
chdir($projectPath);


$command = 'php artisan schedule:update-pending-orders';


$output = [];
$returnVar = null;


exec($command, $output, $returnVar);

// Wyświetlenie wyniku
if ($returnVar === 0) {
    echo "Wysłanie powiadomienia zmiany statusu przesyłki na opłacone .\n";
    echo implode("\n", $output);
} else {
    echo "Wystąpił błąd podczas wykonywania komendy [Wysłanie powiadomienia zmiany statusu przesyłki na opłacone]. Kod błędu: $returnVar\n";
    echo implode("\n", $output);
}

?>
