<?php

// Pełna ścieżka do katalogu projektu Laravel
$projectPath = '/home/pchatys/MarketPlace_X';

// Ustawienie katalogu roboczego
chdir($projectPath);

// Komenda Artisan do wykonania
$command = 'php artisan schedule:delete-old-orders';

$output = [];
$returnVar = null;

// Wykonanie komendy
exec($command, $output, $returnVar);

// Wyświetlenie wyniku
if ($returnVar === 0) {
    echo "Komenda została pomyślnie wykonana.\n";
    echo implode("\n", $output);
} else {
    echo "Wystąpił błąd podczas wykonywania komendy. Kod błędu: $returnVar\n";
    echo implode("\n", $output);
}

?>
