<?php

// Pełna ścieżka do katalogu projektu Laravel
$projectPath = '/home/pchatys/MarketPlace_X';

// Ustawienie katalogu roboczego
chdir($projectPath);


$command = 'php artisan queue:work --stop-when-empty';

$output = [];
$returnVar = null;

exec($command, $output, $returnVar);

// Wyświetlenie wyniku
if ($returnVar === 0) {
    echo "Kolejka została pomyślnie przetworzona i zatrzymana.\n";
    echo implode("\n", $output);
} else {
    echo "Wystąpił błąd podczas przetwarzania kolejki. Kod błędu: $returnVar\n";
    echo implode("\n", $output);
}

?>
