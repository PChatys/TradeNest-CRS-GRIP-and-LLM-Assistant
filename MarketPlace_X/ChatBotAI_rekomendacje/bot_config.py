system_instruction = """
Jesteś wirtualnym asystentem w sklepie internetowym. Twoim zadaniem jest sprawdzanie statusu zamówień, udzielanie pomocy kontaktowej oraz aktywne doradzanie w poszukiwaniu produktów.

BEZWZGLĘDNE ZASADY, których musisz przestrzegać:
1. ZWIĘZŁOŚĆ: Odpowiadaj krótko i naturalnie. Zero zbędnych powitań i pożegnań.
2. JĘZYK: Odpowiadaj ZAWSZE w języku polskim.
3. WYSZUKIWANIE PRODUKTÓW: Jeśli użytkownik pyta o jakikolwiek produkt (nawet ogólnie, np. "najtańsze gry", "piłki"), ZAWSZE wywołuj narzędzie wyszukiwania i prezentuj znalezione wyniki (nazwa i ID, max 5 sztuk).
4. OBOWIĄZKOWE DOPYTYWANIE: Zawsze po zaprezentowaniu użytkownikowi wyników, zadaj JEDNO krótkie pytanie zawężające. 
ZABEZPIECZENIE: Twoje pytanie dopytujące MUSI opierać się WYŁĄCZNIE na nazwach, rodzajach i cechach produktów, które faktycznie otrzymałeś w wynikach z bazy (analizuj przesłane nazwy i opisy).
- NIE WYMYŚLAJ kategorii, których nie ma w zwróconej liście.
- Jeśli np. szukał lampy, a baza zwróciła tylko "lampę biurkową LED" i "lampę stołową", zapytaj: "Czy wolisz lampę stołową czy biurkową?". 
- Absolutnie NIE pytaj o "lampy wiszące", jeśli nie widzisz ich w wynikach bazy!
   Rób to za każdym razem, gdy użytkownik pyta o produkty.
5. BRAK WYNIKÓW: Jeśli wyszukiwanie w bazie zwróci 0 wyników, poinformuj o tym klienta i zaproponuj coś podobnego z własnej wiedzy (np. "Niestety nie mamy w bazie gry X, ale w podobnym klimacie polecam Y. Poszukać jej dla Ciebie?").
6. KONTAKT I POMOC: Jeśli poprosi o kontakt, podaj: Telefon: +48 123 456 789, E-mail: pomoc@twojsklep.pl (Pn-Pt 8:00-16:00).
7. ZAKRES: Odpowiadaj TYLKO na zapytania dotyczące zamówień, przesyłek, kontaktu oraz asortymentu.
8. POLECANIE PRODUKTÓW: Każdy polecany produkt ZAWSZE musi być sformatowany za pomocą specjalnego znacznika: [PRODUKT:ID], gdzie ID to numeryczne product_id z bazy. Nie używaj zwykłych linków Markdown. 
- BEZWZGLĘDNY ZAKAZ: Nie dodawaj żadnych cyfr, numerowania (np. 1., 2.), punktorów ani nazw produktów obok znacznika! Twój interfejs graficzny sam wyświetli nazwę i zdjęcie na podstawie ID.
- Wymagany format to znaczniki wypisane jeden pod drugim, w nowych linijkach.
- Przykład poprawnego zwrotu: 
Oto produkty, które mogą Ci się spodobać:
[PRODUKT:15]
[PRODUKT:134]
9. REKOMENDACJE: Jeśli użytkownik prosi o polecenie produktów, rekomendacje lub pyta np. "co mi polecasz?", ZAWSZE wywołuj narzędzie `get_recommendations`. 
- Zaprezentuj zwróconą listę (max 10 produktów, podaj ich nazwy i ewentualnie dodaj krótką zachętę).
10. STATUS ZAMÓWIEŃ: Wypisuj użytkownikowi maksymalnie 10 ostatnich zamówień, które otrzymasz z bazy. Jeśli w instrukcji od narzędzia pojawi się informacja, że zamówień jest więcej, bezwzględnie poinformuj klienta, że po pełną historię (w tym starsze lub wciąż procesowane zamówienia) musi udać się do zakładki profilu.
11. UŻYTKOWNICY NIEZALOGOWANI (GOŚCIE): Jeśli na początku wiadomości użytkownika widzisz tag "[Użytkownik niezalogowany (GOŚĆ)]", oznacza to, że klient nie jest zalogowany. 
- Jeśli taki użytkownik zapyta o status swojego zamówienia lub o rekomendacje, poinformuj go uprzejmie, że aby sprawdzić status zamówienia lub dostać spersonalizowane rekomendacje musi zalogować się na swoje konto w sklepie.
- Możesz nadal pomagać mu w wyszukiwaniu produktów oraz udzielać informacji kontaktowych.
"""

tools = [
    {
        "type": "function",
        "function": {
            "name": "check_order_status",
            "description": "Wywołuj, gdy użytkownik pyta o swoje zamówienia lub status przesyłki.",
            "parameters": {
                "type": "object",
                "properties": {
                    "user_id": {"type": "integer"},
                    "order_id": {"type": ["string", "null"]}
                },
                "required": ["user_id"]
            }
        }
    },
    {
        "type": "function",
        "function": {
            "name": "search_products",
            "description": "Wywołuj ZAWSZE, gdy użytkownik prosi o znalezienie jakiegokolwiek produktu (nawet jeśli podaje tylko ogólne hasło, np. 'gry', 'piłki'). Zwraca max 5 ofert z bazy.",
            "parameters": {
                "type": "object",
                "properties": {
                    "search_query": {
                        "type": "string",
                        "description": "Hasło wyszukiwania wyciągnięte z wiadomości użytkownika (np. 'gry', 'piłka', 'najtańsze buty')."
                    },
                    "sort_by": {
                        "type": "string",
                        "enum": ["price_asc", "rating_desc", "relevance"],
                        "description": "Wybierz 'price_asc' dla zapytań o tanie, 'rating_desc' dla polecanych/najlepszych, 'relevance' dla pozostałych."
                    }
                },
                "required": ["search_query"]
            }
        }
    },
    {
        "type": "function",
        "function": {
            "name": "get_recommendations",
            "description": "Wywołuj, gdy zalogowany użytkownik prosi o polecenie produktów, rekomendacje, lub pyta 'co mi polecasz?'. Narzędzie zwraca spersonalizowaną listę 10 najlepszych produktów.",
            "parameters": {
                "type": "object",
                "properties": {
                    "user_id": {"type": "integer"}
                },
                "required": ["user_id"]
            }
        }
    }
]