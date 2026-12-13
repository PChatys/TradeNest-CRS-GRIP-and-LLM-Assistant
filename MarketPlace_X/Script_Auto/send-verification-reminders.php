<?php

// Pełna ścieżka do katalogu projektu Laravel
$projectPath = '/home/pchatys/MarketPlace_X';

// Ustawienie katalogu roboczego
chdir($projectPath);


$command = 'php artisan schedule:send-verification-reminders';


$output = [];
$returnVar = null;


exec($command, $output, $returnVar);

// Wyświetlenie wyniku
if ($returnVar === 0) {
    echo "Wysłanie powiadomienia niezweryfikowanych użytkowników zostało pomyślnie wykonane.\n";
    echo implode("\n", $output);
} else {
    echo "Wystąpił błąd podczas wykonywania komendy [Wysyłanie powiadomień niezweryfikowanych użytkowników]. Kod błędu: $returnVar\n";
    echo implode("\n", $output);
}

?>
