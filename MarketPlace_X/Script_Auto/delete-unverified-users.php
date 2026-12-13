<?php

// Pełna ścieżka do katalogu projektu Laravel
$projectPath = '/home/pchatys/MarketPlace_X';

// Ustawienie katalogu roboczego
chdir($projectPath);


$command = 'php artisan schedule:delete-unverified-users';


$output = [];
$returnVar = null;


exec($command, $output, $returnVar);

// Wyświetlenie wyniku
if ($returnVar === 0) {
    echo "Usuwanie niezweryfikowanych użytkowników zostało pomyślnie wykonane.\n";
    echo implode("\n", $output);
} else {
    echo "Wystąpił błąd podczas wykonywania komendy [Usuwanie niezweryfikowanych użytkowników]. Kod błędu: $returnVar\n";
    echo implode("\n", $output);
}

?>
