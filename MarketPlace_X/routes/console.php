<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;


use App\Jobs\ChangeSizeQuantityDownJob;
use App\Jobs\SendOrderSummaryEmail;
use App\Jobs\ChangeSizeQuantityUpJob;
use Illuminate\Support\Facades\Schedule;
use App\Models\Detail_Order;
use App\Models\Order_Seller;
use App\Models\User;
use App\Jobs\SendVerificationEmail;
use App\Jobs\DeleteAcountEmail;
use Illuminate\Container\Attributes\Log;
use App\Models\Basket;
use App\Models\Content_Basket;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();



//Schedule::job(new ChangeSizeQuantityDownJob())->everyMinute();

Artisan::command('schedule:delete-old-orders', function () {
    // Pobranie zamówień o określonych statusach
    $orders = Detail_Order::whereIn('order_status', [
            'Oczekuje na płatność', 
            'Płatność anulowana', 
            'Oczekuje na potwierdzenie'
        ])
        ->where('updated_at', '<', now('Europe/Warsaw')->subDay()) // Zamówienia starsze niż 1 dzień
        ->get();
        
    foreach ($orders as $order) {
        logger('Zamówienia do usunięcia: ' . $orders->count());
        // Uruchomienie zadania w kolejce
        ChangeSizeQuantityUpJob::dispatch($order->order_id);
        SendOrderSummaryEmail::dispatch($order->order_id , null , "Zamówienie anulowane");
    }

    $this->info('Zadanie wykonane: usunięto zamówienia starsze niż 1 dzień.');
})->describe('Usuwa stare zamówienia o statusie "Oczekuje na płatność", "Płatność anulowana", "Oczekuje na potwierdzenie".')->everyMinute();



Artisan::command('schedule:send-payment-confirmation', function () {
    // Pobranie zamówień o statusie "Oczekuje na płatność" starszych niż 1 godzina
    $orders = Detail_Order::where('order_status', 'Oczekuje na płatność')
        ->where('updated_at', '<', now('Europe/Warsaw')->subHour()) // Zamówienia starsze niż 1 godzina
        ->get();
        
    foreach ($orders as $order) {
        // Wysyłanie wiadomości o dokonaniu zapłaty
        SendOrderSummaryEmail::dispatch($order->order_id , null , $order->order_status);
    }

    $this->info('Zadanie wykonane: wysłano e-mail o dokonaniu zapłaty dla zamówień oczekujących na płatność starszych niż 1 godzina.');
})->describe('Wysyła e-mail o dokonaniu zapłaty dla zamówień o statusie "Oczekuje na płatność", które są starsze niż 1 godzina.')->everyMinute();



Artisan::command('schedule:update-order-status', function () {
    // Pobierz zamówienia, które mają status "Zamówienie wysłane" lub "W trakcie częściowej wysyłki" i są starsze niż 2 godziny
    Detail_Order::whereIn('order_status', ['Zamówienie wysłane', 'W trakcie częściowej wysyłki'])
        ->where('updated_at', '<', now('Europe/Warsaw')->subHours(2))
        ->with('order_seller') // Ładowanie powiązanych sprzedawców
        ->chunk(100, function ($orders) {
            foreach ($orders as $order) {
                // Upewnij się, że relacja 'order_seller' nie jest pusta
                if ($order->order_seller->isEmpty()) {
                    $this->info("Brak sprzedawców dla zamówienia {$order->order_id}.");
                    continue; // Przejdź do następnego zamówienia, jeśli nie ma sprzedawców
                }

                $order_sellers = $order->order_seller;

                // Filtruj sprzedawców, którzy nie mają statusu "Zamówienie dostarczone"
                $filtered_sellers = $order_sellers->reject(function ($seller) {
                    return $seller->status_order === 'Zamówienie dostarczone';
                });

                // Jeśli wszyscy sprzedawcy mają status "Zamówienie dostarczone"
                if ($filtered_sellers->isEmpty()) {
                    $this->info("Wszystkie zamówienia dla zamówienia {$order->order_id} zostały dostarczone.");
                    continue; // Przejdź do następnego zamówienia
                }

                // Wybierz losowego sprzedawcę spośród przefiltrowanych
                $random_seller = $filtered_sellers->random();
                $random_seller->status_order = 'Zamówienie dostarczone';
                $random_seller->save();

                // Sprawdź, ilu sprzedawców zakończyło wysyłkę
                $total_sellers = $order_sellers->count();
                $delivered_count = $order_sellers->where('status_order', 'Zamówienie dostarczone')->count();

                // Zaktualizuj status zamówienia
                if ($delivered_count == $total_sellers) {
                    $order->order_status = 'Zamówienie dostarczone';
                } else {
                    $order->order_status = 'Zamówienie częściowo dostarczone';
                }
                $order->save();

                // Wyślij e-mail do użytkownika
                SendOrderSummaryEmail::dispatch($order->order_id, $random_seller->seller_id , $order->order_status);
            }
        });

    $this->info('Zadanie wykonane: zaktualizowano status zamówień starszych niż 2 godziny z losowym wyborem sprzedawcy.');
})->describe('Aktualizuje status zamówień o statusie "W trakcie wysyłki" lub "W trakcie częściowej wysyłki" starszych niż 2 godziny z losowym wyborem sprzedawcy.');


Artisan::command('schedule:delete-unverified-users', function () {
    // Pobieranie użytkowników, którzy mają `email_verified_at` jako NULL i zostali utworzeni ponad 3 dni temu
    $usersToDelete = \App\Models\User::whereNull('email_verified_at')
        ->where('created_at', '<', now('Europe/Warsaw')->subDays(3))
        ->get();
    
    foreach ($usersToDelete as $user) {
        // Logowanie usunięcia użytkownika (opcjonalne)
        $this->info("Usuwanie użytkownika: {$user->email}");
        
        // Ładowanie informacji o użytkowniku (klient lub sprzedawca)
        $userInformation = $user->loadMissing(['client', 'seller']);
        $userProfile = $userInformation->client ?? $userInformation->seller;

        if (!$userProfile) {
            // Jeżeli nie znaleziono profilu, logujemy to i przechodzimy do kolejnego użytkownika
            $this->info("Brak profilu dla użytkownika: {$user->email}");
            continue;
        }

        // Przygotowanie danych do wysyłki e-mail
        $name = $userProfile->name;
        $surname = $userProfile->surname;
        $email = $user->email;
        $creationDate = $user->created_at->format('Y-m-d');

        // Usunięcie użytkownika
        $user->delete();
        

        // Wysłanie zadania do kolejki z danymi o usuniętym użytkowniku
        DeleteAcountEmail::dispatch($name, $surname, $email, $creationDate);

    }

    $this->info('Zadanie wykonane: usunięto niezweryfikowanych użytkowników starszych niż 3 dni.');
})
->describe('Usuwa użytkowników, którzy nie zweryfikowali e-maila w ciągu 3 dni od utworzenia.')
->daily(); // Uruchamiane raz dziennie o północy


Artisan::command('schedule:send-verification-reminders', function () {
    // Pobieranie użytkowników, którzy mają `email_verified_at` jako NULL i zostali utworzeni ponad 1 dzień temu
    $usersToRemind = \App\Models\User::whereNull('email_verified_at')
        ->where('created_at', '<', now('Europe/Warsaw')->subDays(1))
        ->get();
    
    foreach ($usersToRemind as $user) {
        // Logowanie wysłania przypomnienia (opcjonalne)
        $this->info("Wysyłanie przypomnienia do użytkownika: {$user->email}");
        
        // Wysłanie przypomnienia o weryfikacji
        SendVerificationEmail::dispatch($user);
    }

    $this->info('Zadanie wykonane: wysłano przypomnienia o weryfikacji dla użytkowników.');
})
->describe('Wysyła przypomnienie o weryfikacji e-maila do użytkowników, którzy nie zweryfikowali e-maila w ciągu 1 dnia od utworzenia.')
->daily(); // Uruchamiane raz dziennie o północy




Artisan::command('schedule:update-pending-orders', function () {
    // Pobranie zamówień o statusie innym niż "Oczekuje na potwierdzenie",
    // które zostały zaktualizowane ponad 5 minut temu
    $orders = Detail_Order::where('order_status', '=', 'Oczekuje na potwierdzenie')
        ->where('updated_at', '<', now('Europe/Warsaw')->subMinutes(5)) // Zamówienia starsze niż 5 minut
        ->get();
    
    foreach ($orders as $order) {
        // Logowanie informacji o zamówieniu
        logger('Zmiana statusu zamówienia ID: ' . $order->order_id);

        // Zmiana statusu zamówienia na "Oczekuje na potwierdzenie"
        $order->order_status = 'Zamówienie opłacone';
        $order->save();
        
        // Możliwość dodania zadania w kolejce lub innych operacji
        SendOrderSummaryEmail::dispatch($order->order_id, null, $order->order_status);
    }

    $this->info('Zadanie wykonane: zmieniono status zamówień starszych niż 5 minut na "Oczekuje na potwierdzenie".');
})->describe('Zmienia status zamówień starszych niż 5 minut na "Oczekuje na potwierdzenie".');


Artisan::command('basket:delete-expired', function () {
    // Pobranie koszyków, których data zakończenia (end_date) minęła
    $expired_baskets = Basket::where('end_date_basket', '<', now('Europe/Warsaw'))->get();

    foreach ($expired_baskets as $basket) {
        // Logowanie informacji o usuwanym koszyku
        logger('Usuwanie koszyka ID: ' . $basket->basket_id . ', sesja: ' . $basket->session_id);

        // Pobranie zawartości koszyka
        $content_basket = Content_Basket::where('basket_id', $basket->basket_id)->get();
        $content_basket_id = $content_basket->pluck('id')->filter();

        // Usunięcie zawartości koszyka
        Content_Basket::whereIn('id', $content_basket_id)->delete();

        // Usunięcie koszyka
        $basket->delete();
    }

    $this->info('Zadanie wykonane: usunięto koszyki z przeterminowaną datą zakończenia.');
})->describe('Usuwa koszyki z przeterminowaną datą zakończenia i ich zawartość.');