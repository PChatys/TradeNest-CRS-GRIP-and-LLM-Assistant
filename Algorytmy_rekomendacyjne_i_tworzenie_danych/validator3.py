import os
import csv

# Folder z wygenerowanymi plikami
INPUT_DIR = 'csv_exports3'

# Lista wszystkich oczekiwanych plików
EXPECTED_FILES = [
    'users.csv',
    'main_categories.csv',
    'group_categories.csv',
    'categories.csv',
    'clients.csv',
    'products.csv',
    'products_rating.csv',
    'favorites.csv',
    'details_order.csv',
    'list_order_items.csv'
]

# Definicja relacji do sprawdzenia
RELATIONS = [
    ('group_categories.csv', 'main_category_id', 'main_categories.csv', 'main_category_id'),
    ('categories.csv', 'group_category_id', 'group_categories.csv', 'group_category_id'),
    ('products.csv', 'category_id', 'categories.csv', 'category_id'),
    ('clients.csv', 'user_id', 'users.csv', 'id'),
    ('products_rating.csv', 'product_id', 'products.csv', 'product_id'),
    ('products_rating.csv', 'user_id', 'users.csv', 'id'),
    ('favorites.csv', 'client_id', 'clients.csv', 'client_id'),
    ('favorites.csv', 'product_id', 'products.csv', 'product_id'),
    ('details_order.csv', 'user_id', 'users.csv', 'id'),
    ('list_order_items.csv', 'order_id', 'details_order.csv', 'order_id'),
    ('list_order_items.csv', 'product_id', 'products.csv', 'product_id'),
]

def check_files_exist():
    print("--- 1. SPRAWDZANIE OBECNOŚCI PLIKÓW ---")
    all_exist = True
    for file in EXPECTED_FILES:
        path = os.path.join(INPUT_DIR, file)
        if os.path.exists(path):
            print(f"[OK] Znaleziono plik: {file}")
        else:
            print(f"[BŁĄD] Brak pliku: {file}")
            all_exist = False
    return all_exist

def load_column_as_set(filename, column_name):
    """Wczytuje unikalne wartości z danej kolumny w pliku CSV."""
    path = os.path.join(INPUT_DIR, filename)
    values = set()
    
    with open(path, mode='r', encoding='utf-8') as f:
        reader = csv.DictReader(f)
        if column_name not in reader.fieldnames:
            raise ValueError(f"Brak kolumny '{column_name}' w pliku {filename}")
        
        for row in reader:
            val = row[column_name].strip()
            if val:  # Pomijamy puste wartości
                values.add(val)
                
    return values

def check_relations():
    print("\n--- 2. SPRAWDZANIE INTEGRALNOŚCI RELACJI ---")
    all_valid = True
    
    loaded_data = {}

    for child_file, child_col, parent_file, parent_col in RELATIONS:
        print(f"Sprawdzanie: {child_file}({child_col}) -> {parent_file}({parent_col})...", end=" ")
        
        # Wczytanie danych dziecka
        child_key = f"{child_file}_{child_col}"
        if child_key not in loaded_data:
            loaded_data[child_key] = load_column_as_set(child_file, child_col)
        child_values = loaded_data[child_key]

        # Wczytanie danych rodzica
        parent_key = f"{parent_file}_{parent_col}"
        if parent_key not in loaded_data:
            loaded_data[parent_key] = load_column_as_set(parent_file, parent_col)
        parent_values = loaded_data[parent_key]

        # Znajdowanie wartości z pliku "dziecka", których nie ma w pliku "rodzica"
        missing_values = child_values - parent_values
        
        if not missing_values:
            print("[OK]")
        else:
            print("[BŁĄD]")
            all_valid = False
            missing_list = list(missing_values)
            print(f"   -> Znaleziono {len(missing_values)} osieroconych rekordów w {child_file}!")
            print(f"   -> Przykładowe brakujące klucze w {parent_file}: {missing_list[:5]}")

    return all_valid

def main():
    if not os.path.exists(INPUT_DIR):
        print(f"BŁĄD KRYTYCZNY: Folder '{INPUT_DIR}' nie istnieje. Upewnij się, że wygenerowałeś dane.")
        return

    # 1. Sprawdzanie plików
    if not check_files_exist():
        print("Nie wszystkie pliki zostały znalezione. Przerywam sprawdzanie relacji.")
        return

    # 2. Sprawdzanie relacji
    print("\nTrwa ładowanie plików do pamięci RAM i weryfikacja relacyjności...")
    try:
        if check_relations():
            print("\nSUKCES! Wszystkie relacje do siebie pasują. Brak brakujących kluczy obcych.")
        else:
            print("\nOSTRZEŻENIE: Znaleziono problemy w powiązaniach między plikami. Sprawdź logi wyżej.")
    except Exception as e:
        print(f"\nBłąd podczas sprawdzania danych: {e}")

if __name__ == "__main__":
    main()