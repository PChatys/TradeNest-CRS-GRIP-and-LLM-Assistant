<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoriesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {

        DB::table('main_categories')->truncate();
        DB::table('group_categories')->truncate();
        DB::table('categories')->truncate();


        $main_categories = [
            'Elektronika', 'Moda', 'Dom i Ogród', 'Dziecko', 'Sport i Turystyka', 'Motoryzacja', 'Zdrowie i Uroda', 'Supermarket',
            'Kultura i Rozrywka', 'Biuro', 'Hobby i Kolekcje', 'Inne'
        ];

        foreach ($main_categories as $category) {
            DB::table('main_categories')->insert(['name' => $category]);
        }

        $group_categories = [
            // Elektronika
            ['Telefony i akcesoria', 1], ['Komputery', 1], ['AGD', 1], ['Fotografia i kamery', 1], ['Konsole', 1], 
            ['Telewizory i akcesoria', 1], ['Inne', 1],
            
            // Moda
            ['Odzież męska', 2], ['Odzież damska', 2], ['Odzież dziecięca', 2], ['Inne', 2],
            
            // Dom i Ogród
            ['Wyposażenie wnętrz', 3], ['Narzędzia', 3], ['Oświetlenie', 3], ['Ogród', 3], ['Inne', 3],

            // Dziecko
            ['Zabawki', 4], ['Wózki i foteliki', 4], ['Artykuły szkolne', 4], ['Zdrowie i higiena', 4], ['Inne', 4],

            // Sport i Turystyka
            ['Rowery i hulajnogi', 5], ['Turystyka i camping', 5], ['Bieganie', 5], ['Sporty walki', 5], ['Sporty ekstremalne', 5], 
            ['Sporty wodne', 5], ['Sporty towarzyskie', 5], ['Odzież sportowa', 5], ['Sprzęt sportowy', 5], ['Inne', 5],

            // Motoryzacja
            ['Części samochodowe', 6], ['Akcesoria samochodowe', 6], ['Warsztat', 6], ['Motocykle i quady', 6], ['Inne', 6],

            // Zdrowie i Uroda
            ['Kosmetyki', 7], ['Pielęgnacja ciała', 7], ['Perfumy', 7], ['Higiena osobista', 7], ['Domowa apteczka', 7], ['Inne', 7],

            // Supermarket
            ['Artykuły spożywcze', 8], ['Napoje', 8], ['Środki czystości', 8], ['Artykuły dla zwierząt', 8], ['Inne', 8],

            // Kultura i Rozrywka
            ['Gry', 9], ['Książki', 9], ['Instrumenty', 9], ['Muzyka', 9], ['Filmy', 9], ['Inne', 9],    
            
            // Biuro
            ['Artykuły biurowe', 10], ['Meble biurowe', 10], ['Inne', 10],

            // Hobby i Kolekcje
            ['Modele i kolekcjonerstwo', 11], ['Rękodzieło', 11], ['Inne', 11],

            // Inne
            ['Inne', 12],
        ];

        foreach ($group_categories as $category) {
            DB::table('group_categories')->insert([
                'name' => $category[0], 
                'main_category_id' => $category[1]
            ]);
        }

        $categories = [
            // -------------------- Elektronika -------------------- //
            // Telefony i akcesoria
            ['Smartfony', 1], ['Smartwache', 1], ['Tablety', 1],  ['Akcesoria GSM', 1], ['Etui, pokrowce i obudowy', 1], ['Inne', 1],   

            // Komputery
            ['Laptopy', 2], ['Części do laptopów', 2], ['Komputery Stacjonarne', 2],  ['Podzespoły komputerowe', 2],
            ['Drukarki i skanery', 2], ['Inne', 2],  

            // AGD
            ['Lodówki', 3],  ['Pralki', 3],  ['Kuchenki', 3],  ['Suszarki do ubrań', 3],  ['Odkurzacze', 3],  ['Laptopy', 3],
            ['Laptopy', 3],  ['Inne', 3],

            // Fotografia i kamery
            ['Aparaty cyfrowe', 4], ['Obiektywy', 4], ['Akcesoria fotograficzne', 4], ['Inne', 4],

            // Konsole
            ['Konsole Xbox one', 5], ['Konsole Xbox Series X/S', 5], ['Konsole PlayStation 5', 5], ['Konsole Playstation 4', 5], 
            ['Konsole Nintendo Switch', 5], ['Inne', 5],

            // Telewizory i akcesoria
            ['Telewizory', 6], ['Projektory', 6], ['Słuchawki', 6], ['Audio domowe', 6], ['Kino domowe', 6], ['Inne', 6],

            // Inne
            ['Inne', 7],

            // -------------------- Moda -------------------- //
            // Odzież męska
            ['Buty męskie', 8], ['Bielizna Męska', 8], ['T-shirty męskie', 8], ['Bluzy męskie', 8], ['Kurtki męskie', 8], ['Spodnie męskie', 8], 
            ['Czapki męskie', 8], ['Akcesoria męskie', 8], ['Inne', 8],

            //Odzież damska
            ['Buty damskie', 9], ['Bielizna damska', 9], ['Bluzki damskie', 9], ['Kurtki damskie', 9], ['Spodnie damskie', 9], ['Torebki', 9], 
            ['Biżuteria damska', 9], ['Czapki damskie', 9], ['Akcesoria Damskie', 9], ['Inne', 9],

            // Odzież dziecięca
            ['Buty dziecięce', 10], ['Odzież niemowlęca', 10], ['Bielizna dziecięca', 10], ['T-shirty dziecięce', 10], ['Czapki dziecięce', 10], 
            ['Kurtki dziecięce', 10], ['Piżamy dziecięce', 10], ['Inne', 10],

            //Inne
            ['Inne', 11],

            // -------------------- Dom i Ogród -------------------- //
            // Wyposażenie wnętrz
            ['Meble', 12], ['Tekstylia', 12], ['Dekoracje', 12], ['Przybory kuchenne', 12], ['Organizacja i przechowywanie', 12], ['Inne', 12],
            // Narzędzia
            ['Narzędzia ręczne', 13], ['Narzędzia elektryczne', 13], ['Narzędzia warsztatowe', 13], ['Narzędzia pomiarowe', 13], ['Inne', 13],
            // Oświetlenie
            ['Lampy sufitowe', 14], ['Lampy podłogowe', 14], ['Oświetlenie LED', 14], ['Lampki nocne', 14], ['Reflektory zewnętrzne', 14], ['Inne', 14],
            // Ogród
            ['Rośliny', 15], ['Meble ogrodowe', 15], ['Narzędzia ogrodowe', 15], ['Nawadnianie', 15], ['Altany i pergole', 15], ['Inne', 15],
            // Inne
            ['Inne', 16],

            // -------------------- Dziecko -------------------- //
            // Zabawki
            ['Zabawki edukacyjne', 17], ['Klocki i puzzle', 17], ['Lalki i figurki', 17], ['Samochody i pojazdy', 17], ['Zabawki interaktywne', 17], ['Inne', 17],
            // Wózki i foteliki
            ['Wózki dziecięce', 18], ['Foteliki samochodowe', 18], ['Nosidełka i chusty', 18], ['Akcesoria do wózków', 18], ['Bazy i uchwyty do fotelików', 18], ['Inne', 18],
            // Artykuły szkolne
            ['Plecaki i tornistry', 19], ['Piórniki i przybory', 19], ['Zeszyty i notesy', 19], ['Akcesoria plastyczne', 19], ['Inne', 19],
            // Zdrowie i higiena
            ['Kosmetyki dziecięce', 20], ['Pieluchy i przewijanie', 20], ['Akcesoria kąpielowe', 20], ['Inne', 20],
            // Inne
            ['Inne', 21],

            // -------------------- Sport i Turystyka -------------------- //
            // Rowery i hulajnogi
            ['Rowery górskie', 22], ['Rowery miejskie', 22], ['Hulajnogi elektryczne', 22], ['Akcesoria rowerowe', 22], ['Kaski i ochraniacze', 22], ['Inne', 22],
            // Turystyka i camping
            ['Namioty', 23], ['Śpiwory', 23], ['Plecaki turystyczne', 23], ['Latarki i oświetlenie', 23], ['Akcesoria do biwakowania', 23], ['Inne', 23],
            // Bieganie
            ['Obuwie do biegania', 24], ['Odzież do biegania', 24], ['Pasy biodrowe i plecaki', 24], ['Zegarki sportowe', 24], ['Odblaski i akcesoria bezpieczeństwa', 24], ['Inne', 24],
            // Sporty walki
            ['Rękawice bokserskie', 25], ['Ochraniacze', 25], ['Kimona i odzież', 25], ['Worki treningowe', 25], ['Akcesoria treningowe', 25], ['Inne', 25],
            // Sporty ekstremalne
            ['Deski snowboardowe', 26], ['Spadochrony', 26], ['Deski surfingowe', 26], ['Ochraniacze i kaski', 26], ['Inne', 26],
            // Sporty wodne
            ['Kajaki i pontony', 27], ['Sprzęt do nurkowania', 27], ['Kamizelki ratunkowe', 27], ['Wiosła i akcesoria', 27], ['Inne', 27],
            // Sporty towarzyskie
            ['Piłki nożne', 28], ['Siatkówka plażowa', 28], ['Badminton', 28], ['Tenis stołowy', 28], ['Inne', 28],
            // Odzież sportowa
            ['Koszulki sportowe', 29], ['Spodenki i legginsy', 29], ['Kurtki i bluzy sportowe', 29], ['Stroje kąpielowe', 29], ['Bielizna termoaktywna', 29], ['Inne', 29],
            // Sprzęt sportowy
            ['Hantle i sztangi', 30], ['Bieżnie i rowery stacjonarne', 30], ['Maty do ćwiczeń', 30], ['Skakanki i ekspandery', 30], ['Orbitreki i ergometry', 30], ['Inne', 30],
            // Inne
            ['Inne', 31],

            // -------------------- Motoryzacja -------------------- //
            // Części samochodowe
            ['Silniki i osprzęt', 32], ['Układ hamulcowy', 32], ['Układ zawieszenia', 32], ['Filtry i oleje', 32], ['Części karoserii', 32], ['Inne', 32],
            // Akcesoria samochodowe
            ['Pokrowce na siedzenia', 33], ['Dywaniki samochodowe', 33], ['Systemy nawigacyjne', 33], ['Ładowarki i uchwyty do telefonu', 33], ['Bagażniki dachowe i boxy', 33], ['Inne', 33], 
            // Warsztat
            ['Podnośniki i lewarki', 34], ['Klucze i narzędzia specjalistyczne', 34], ['Zestawy naprawcze', 34], ['Sprężarki i kompresory', 34], ['Akcesoria do diagnostyki', 34], ['Inne', 34],
            // Motocykle i quady
            ['Motocykle', 35], ['Quady', 35], ['Akcesoria motocyklowe', 35], ['Odzież motocyklowa', 35], ['Opony i części zamienne', 35], ['Inne', 35],
            // Inne
            ['Inne', 36],

            // -------------------- Zdrowie i Uroda -------------------- //
            // Kosmetyki
            ['Makijaż twarzy', 37], ['Kosmetyki do oczu', 37], ['Pomadki i błyszczyki', 37], ['Pielęgnacja skóry', 37], ['Kosmetyki do włosów', 37], ['Inne', 37],
            // Pielęgnacja ciała
            ['Balsamy do ciała', 38], ['Olejki i masła', 38], ['Peelingi i scruby', 38], ['Kremy do rąk i stóp', 38], ['Żele pod prysznic', 38], ['Inne', 38],
            // Perfumy
            ['Perfumy damskie', 39], ['Perfumy męskie', 39], ['Wody toaletowe', 39], ['Zestawy perfum', 39], ['Dezodoranty i mgiełki zapachowe', 39], ['Inne', 39],
            // Higiena osobista
            ['Dezodoranty i antyperspiranty', 40], ['Produkty do higieny jamy ustnej', 40], ['Pielęgnacja włosów (szampony, odżywki)', 40], ['Higiena intymna', 40], ['Golenie i depilacja', 40], ['Inne', 40],
            // Domowa apteczka
            ['Środki przeciwbólowe', 41], ['Opatrunki i bandaże', 41], ['Leki na przeziębienie', 41], ['Termometry i ciśnieniomierze', 41], ['Suplementy diety', 41], ['Inne', 41],
            // Inne
            ['Inne', 42],

            // -------------------- Supermarket -------------------- //
            // Artykuły spożywcze
            ['Produkty zbożowe', 43], ['Nabiał ', 43], ['Owoce i warzywa', 43], ['Przekąski i słodycze', 43], ['Konserwy i przetwory', 43], ['Inne', 43],
            // Napoje
            ['Woda i napoje gazowane', 44], ['Soki i nektary', 44], ['Napoje energetyczne', 44], ['Kawa i herbata', 44], ['Inne', 44],
            // Środki czystości
            ['Płyny do mycia naczyń', 45], ['Proszki i kapsułki do prania', 45], ['Płyny do podłóg i powierzchni', 45], ['Środki do czyszczenia łazienki', 45], ['Środki do mycia okien', 45], ['Inne', 45],
            // Artykuły dla zwierząt
            ['Karma dla psów', 46], ['Karma dla kotów', 46], ['Akcesoria dla zwierząt', 46], ['Kuwety i żwirki dla kotów', 46], ['Preparaty pielęgnacyjne dla zwierząt', 46], ['Inne', 46],
            // Inne
            ['Inne', 47],

            // -------------------- Kultura i Rozrywka -------------------- //
            // Gry
            ['Gry planszowe', 48], ['Gry karciane', 48], ['Gry komputerowe', 48], ['Gry Xbox one', 48], ['Gry Xbox Series S/X', 48], ['Gry Playstation 4', 48], ['Gry Playstation 5', 48], ['Inne', 48],
            // Książki
            ['Literatura piękna', 49], ['Książki naukowe', 49], ['Książki dla dzieci', 49], ['Poradniki i książki kucharskie', 49], ['Powieści kryminalne i thriller', 49], ['Inne', 49],
            // Instrumenty
            ['Instrumenty strunowe', 50], ['Instrumenty klawiszowe', 50], ['Instrumenty dęte', 50], ['Perkusje i bębny', 50], ['Akcesoria muzyczne', 50], ['Inne', 50],
            // Muzyka
            ['Płyty CD', 51], ['Winyle', 51], ['Muzyka cyfrowa', 51], ['Zestawy słuchawkowe i głośniki', 51], ['Akcesoria do instrumentów', 51], ['Inne', 51],
            // Filmy
            ['Filmy DVD/Blu-ray', 52], ['Filmy cyfrowe', 52], ['Akcesoria do oglądania', 52], ['Inne', 52],
            // Inne
            ['Inne', 53],
  
            // -------------------- Biuro -------------------- //
            // Artykuły biurowe
            ['Papier', 54], ['Akcesoria do organizacji', 54], ['Materiały do pisania', 54], ['Sprzęt biurowy', 54], ['Inne', 54],
            // Meble biurowe
            ['Biurka i stoły robocze', 55], ['Krzesła i fotele', 55], ['Meble modułowe', 55], ['Akcesoria do biura', 55], ['Inne', 55],
            // Inne
            ['Inne', 56],

            // -------------------- Hobby i Kolekcje -------------------- //
            // Modele i kolekcjonerstwo
            ['Modele do sklejania', 57], ['Modele 3D i zestawy konstrukcyjne', 57], ['Miniatury i figurki', 57], ['Modele architektoniczne', 57], ['Akcesoria do modelarstwa', 57], ['Inne', 57],
            // Rękodzieło
            ['Tkaniny i włóczki', 58], ['Farby i akcesoria malarskie', 58], ['Narzędzia do rzeźbienia i modelowania', 58], ['Kleje i taśmy', 58], ['Dodatki ', 58], ['Inne', 58],
            // Inne
            ['Inne', 59],

            // -------------------- Inne -------------------- //
            ['Inne', 60],
        ];

        foreach ($categories as $category) {
            DB::table('categories')->insert([
                'name' => $category[0], 
                'group_category_id' => $category[1]
            ]);
        }
    }



}
