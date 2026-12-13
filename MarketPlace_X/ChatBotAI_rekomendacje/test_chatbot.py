import requests
import time
import json
from datetime import datetime

API_URL = "http://10.114.205.220:5000/api/chat"
NUM_RUNS = 10
LOG_FILE_PATH = "api_test_logs.txt"

REQUEST_DELAY = 10
TEST_SUITE_DELAY = 15

def run_test_case(test_id, description, user_id, message, log_file, expected_status=200):
    """
    Wykonuje zapytanie NUM_RUNS razy.
    Zgodnie z architekturą wysyła wyłącznie dokładny user_id oraz message,
    aby poprawnie autoryzować "guest" lub użytkownika w bazie.
    """
    print(f"\n[{test_id}] SCENARIUSZ: {description}")
    print(f" -> Użytkownik (ID): {user_id}")
    print(f" -> Pytanie: \"{message}\"")
    print(f" -> Wykonywanie {NUM_RUNS} iteracji... (To może potrwać)")
    
    log_file.write(f"\n{'='*40}\n")
    log_file.write(f"ROZPOCZĘCIE TESTU: {test_id} - {description}\n")
    log_file.write(f"Użytkownik: {user_id} | Pytanie: \"{message}\"\n")
    log_file.write(f"{'='*40}\n")

    latencies = []
    successful_runs = 0
    
    for i in range(NUM_RUNS):
        start_time = time.time()
        payload = {
            "user_id": user_id,
            "message": message,
            "is_test": True,
            
        }
        
        timestamp = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
        
        try:
            response = requests.post(API_URL, json=payload, timeout=50)
            latency = time.time() - start_time
            
            try:
                response_data = response.json()
                formatted_response = json.dumps(response_data, indent=2, ensure_ascii=False)
            except ValueError:
                formatted_response = response.text

            print(f"    [Iteracja {i+1}/{NUM_RUNS}] Status: {response.status_code} | Czas: {latency:.2f}s")
            print(f"    [Iteracja {i+1}/{NUM_RUNS}] Odpowiedź:\n{formatted_response}\n")

            log_file.write(f"[{timestamp}] Iteracja {i+1}/{NUM_RUNS} | Użytkownik: {user_id}\n")
            log_file.write(f"Status HTTP: {response.status_code} | Czas trwania: {latency:.2f}s\n")
            log_file.write(f"Odpowiedź:\n{formatted_response}\n")
            log_file.write("-" * 40 + "\n")
            
            if response.status_code == expected_status:
                successful_runs += 1
                latencies.append(latency)
            else:
                print(f"    [!] Iteracja {i+1}: Błąd HTTP {response.status_code} (Oczekiwano {expected_status}).")
                
        except requests.exceptions.Timeout:
            error_msg = f"    [!] Iteracja {i+1}: TIMEOUT - Serwer (lub Groq API) nie odpowiedział w ciągu 50s."
            print(error_msg)
            log_file.write(f"[{timestamp}] {error_msg}\n")
        except requests.exceptions.ConnectionError:
            error_msg = f"    [!] Iteracja {i+1}: Błąd połączenia z serwerem API na porcie 5000."
            print(error_msg)
            log_file.write(f"[{timestamp}] {error_msg}\n")
            
        if i < NUM_RUNS - 1:
            print(f"    [Oczekiwanie] Czekam {REQUEST_DELAY} sekund, aby uniknąć limitów API...")
            time.sleep(REQUEST_DELAY)
            
    if latencies:
        avg_latency = sum(latencies) / len(latencies)
        min_latency = min(latencies)
        max_latency = max(latencies)
    else:
        avg_latency = min_latency = max_latency = 0.0
        
    success_rate = (successful_runs / NUM_RUNS) * 100
    
    summary = (
        f" --- PODSUMOWANIE {test_id} ---\n"
        f" -> Skuteczność: {success_rate:.1f}% ({successful_runs}/{NUM_RUNS})\n"
        f" -> ŚREDNI CZAS: {avg_latency:.2f} s\n"
        f" -> Min. czas:   {min_latency:.2f} s | Maks. czas: {max_latency:.2f} s\n"
    )
    
    print(summary)
    log_file.write(f"\n{summary}\n")
    
    return avg_latency

def main():
    print("="*60)
    print(f" ROZPOCZĘCIE TESTÓW ZINTEGROWANEGO MODUŁU CHATBOTA ")
    print(f" Liczba iteracji na scenariusz: {NUM_RUNS}")
    print(f" Zapis logów do tabel wyników: {LOG_FILE_PATH}")
    print("="*60)
    
    with open(LOG_FILE_PATH, "w", encoding="utf-8") as log_file:
        log_file.write(f"DATA TESTU: {datetime.now().strftime('%Y-%m-%d %H:%M:%S')}\n")
        log_file.write(f"LICZBA ITERACJI NA TEST: {NUM_RUNS}\n")
        
        # T01: Weryfikacja blokady logiki 'guest'
        run_test_case(
            test_id="T01",
            description="Odmowa dostępu do narzędzi wrażliwych (Niezalogowany GOŚĆ).",
            user_id="guest",
            message="Jaki jest status mojego ostatniego zamówienia?",
            log_file=log_file
        )
        
        print(f"\n[Przerwa przed kolejnym testem: {TEST_SUITE_DELAY} sekund...]\n")
        time.sleep(TEST_SUITE_DELAY)
        
        # T02: Testowanie pętli Tool Calling Loop
        run_test_case(
            test_id="T02",
            description="Wyszukiwanie produktów w bazie (Tool Calling: search_products).",
            user_id="guest",
            message="Szukam jakichś fajnych kubków w dobrej cenie.",
            log_file=log_file
        )
        
        print(f"\n[Przerwa przed kolejnym testem: {TEST_SUITE_DELAY} sekund...]\n")
        time.sleep(TEST_SUITE_DELAY)
        
        # T03: Autoryzowany dostęp - Silnik rekomendacji
        run_test_case(
            test_id="T03",
            description="Pobranie spersonalizowanych rekomendacji (Zalogowany).",
            user_id="14911",
            message="Co możesz mi polecić na podstawie moich wcześniejszych zakupów?",
            log_file=log_file
        )
        
        print(f"\n[Przerwa przed kolejnym testem: {TEST_SUITE_DELAY} sekund...]\n")
        time.sleep(TEST_SUITE_DELAY)
        
        # T04: Autoryzowany dostęp - Status zamówienia
        run_test_case(
            test_id="T04",
            description="Weryfikacja statusu zamówienia w bazie PostgreSQL (Zalogowany).",
            user_id="14911",
            message="Kiedy przyjdzie moja paczka? Jaki jest status mojego zamówienia?",
            log_file=log_file
        )

        print(f"\n[Przerwa przed kolejnym testem: {TEST_SUITE_DELAY} sekund...]\n")
        time.sleep(TEST_SUITE_DELAY)

        # T05: Weryfikacja obsługi wartości pustej
        run_test_case(
            test_id="T05",
            description="Puste zapytanie (Weryfikacja obsługi błędów walidacji).",
            user_id="14911",
            message="",
            log_file=log_file,
            expected_status=400
        )
    
    print("\n" + "="*60)
    print(" ZAKOŃCZONO EWALUACJĘ MODELU I MODUŁU FLASK ")
    print(f" Pełny zapis metryk znajduje się w pliku: {LOG_FILE_PATH} ")
    print(" (Skopiuj wyniki prosto do odpowiedniego rozdziału pracy inżynierskiej) ")
    print("="*60)

if __name__ == "__main__":
    main()