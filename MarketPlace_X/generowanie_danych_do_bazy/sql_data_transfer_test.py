import sys
import psycopg2
# ZAKOMENTOWANE NA RAZIE: Biblioteki do obsługi API i parsowania
# import requests
# import ast
# import urllib.parse
# from io import BytesIO

# ==========================================
# KONFIGURACJA BAZY DANYCH
# ==========================================
DB_HOST = "127.0.0.1"
DB_PORT = "5433"
DB_NAME = "s49012"
DB_USER = "s49012"
DB_PASS = "6Gs4Ps6We5Qq"
DB_SCHEMA = "MarketPlace_X"

# ==========================================
# KONFIGURACJA API (ZAKOMENTOWANA)
# ==========================================
# (Tutaj funkcje z Twojego API pozostają zakomentowane, bez zmian)

def read_sql_statements(filename):
    """
    Generator wczytujący plik linijka po linijce. 
    Chroni pamięć RAM przy gigantycznych plikach (np. 2 mln wierszy).
    """
    with open(filename, 'r', encoding='utf-8') as f:
        buffer = []
        for line in f:
            parts = line.split(';')
            for i, part in enumerate(parts):
                if i == len(parts) - 1:
                    # Ostatnia część nie ma średnika, odkładamy do bufora
                    buffer.append(part)
                else:
                    # Część ze średnikiem - zamyka zapytanie
                    buffer.append(part)
                    stmt = "".join(buffer).strip()
                    if stmt:
                        yield stmt
                    buffer = []
        
        # Wyłapanie ewentualnego ostatniego zapytania na samym końcu pliku
        last_stmt = "".join(buffer).strip()
        if last_stmt:
            yield last_stmt

def main():
    print("Nawiązywanie połączenia z bazą PostgreSQL...")
    try:
        conn = psycopg2.connect(
            host=DB_HOST, 
            port=DB_PORT, 
            database=DB_NAME, 
            user=DB_USER, 
            password=DB_PASS,
            options=f'-c search_path={DB_SCHEMA}'
        )
        conn.autocommit = True
        cursor = conn.cursor()
    except Exception as e:
        print(f"BŁĄD KRYTYCZNY: Nie można połączyć się z bazą danych: {e}")
        return

    print("Wczytywanie pliku marketplace_from_csv.sql i rozpoczynanie zasilania bazy...")
    print("Uwaga: Skrypt dla szybkości wypisuje status co 10 000 zapytań.")
    print("-" * 60)

    success_count = 0

    # Przetwarzamy zapytania na bieżąco, bez ładowania całości do pamięci
    for stmt in read_sql_statements('marketplace_from_csv.sql'):
        
        # Bezpośrednie wykonanie do bazy
        try:
            cursor.execute(stmt)
            success_count += 1
            
            # Wypisywanie postępu w konsoli co 10 000 zapytań, aby jej nie zapchać
            if success_count % 10000 == 0:
                snippet = stmt[:60].replace('\n', ' ')
                print(f"[Sukces: {success_count} zapytań] Ostatnio wykonano: {snippet}...")
                
        except Exception as e:
            # Powiadomienie o błędzie (wyróżnione dla widoczności)
            print(f"\n!!! BŁĄD SQL PRZY ZAPYTANIU NR {success_count + 1} !!!")
            print(f"Treść błędu: {e}")
            print(f"Problem z zapytaniem: {stmt[:150]}...\n")
            
            # NATYCHMIASTOWE PRZERWANIE DZIAŁANIA SKRYPTU
            cursor.close()
            conn.close()
            sys.exit("Działanie skryptu zostało przerwane z powodu błędnych danych.")

    cursor.close()
    conn.close()
    
    print("-" * 60)
    print("PROCES ZAKOŃCZONY POMYŚLNIE!")
    print(f"Wykonano z sukcesem zapytań: {success_count}")

if __name__ == "__main__":
    main()