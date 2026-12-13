<?php

// Pełna ścieżka do katalogu projektu Laravel
$projectPath = '/home/pchatys/MarketPlace_X';

// Ustawienie katalogu roboczego
chdir($projectPath);


$command = 'php artisan schedule:update-order-status';

$output = [];
$returnVar = null;


exec($command, $output, $returnVar);

// Wyświetlenie wyniku
if ($returnVar === 0) {
    echo "Zaktualizowano status przesyłek.\n";
    echo implode("\n", $output);
} else {
    echo "Wystąpił błąd podczas aktualizacji przesyłek. Kod błędu: $returnVar\n";
    echo implode("\n", $output);
}

?>
