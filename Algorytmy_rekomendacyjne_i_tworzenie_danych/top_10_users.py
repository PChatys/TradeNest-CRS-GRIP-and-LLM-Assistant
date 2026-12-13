import csv
import os

# Ścieżka do folderu z wygenerowanymi tabelami
EXPORT_DIR = 'csv_exports3'

def get_top_19_global_unique():
    # 1. Mapowanie zamówień do użytkowników (z pliku details_order.csv)
    order_to_user = {}
    details_path = os.path.join(EXPORT_DIR, 'details_order.csv')
    
    if not os.path.exists(details_path):
        print(f"[BŁĄD] Nie znaleziono pliku {details_path}")
        return

    with open(details_path, mode='r', encoding='utf-8') as f:
        reader = csv.DictReader(f)
        for row in reader:
            order_to_user[row['order_id']] = row['user_id']

    # 2. Zliczanie unikalnych produktów per użytkownik 
    user_product_sets = {}
    items_path = os.path.join(EXPORT_DIR, 'list_order_items.csv')
    
    if not os.path.exists(items_path):
        print(f"[BŁĄD] Nie znaleziono pliku {items_path}")
        return

    with open(items_path, mode='r', encoding='utf-8') as f:
        reader = csv.DictReader(f)
        for row in reader:
            o_id = row['order_id']
            p_id = row['product_id']
            u_id = order_to_user.get(o_id)
            
            if u_id:
                if u_id not in user_product_sets:
                    user_product_sets[u_id] = set()
                # Dodajemy do zbioru - set() automatycznie usuwa duplikaty
                user_product_sets[u_id].add(p_id)

    # 3. Sortowanie wyników
    # Tworzymy listę par: (user_id, łączna_liczba_różnych_produktów)
    user_rank = [
        (u_id, len(p_set)) 
        for u_id, p_set in user_product_sets.items()
    ]
    
    user_rank.sort(key=lambda x: x[1], reverse=True)

    # 4. Wyświetlanie TOP 19 
    print("TOP 19 UŻYTKOWNIKÓW (SUMA UNIKALNYCH PRODUKTÓW ZE WSZYSTKICH ICH ZAMÓWIEŃ):")
    print("=" * 70)
    print(f"{'Poz.':<6} | {'Użytkownik (user_id)':<25} | {'Suma unikalnych produktów'}")
    print("-" * 70)

    for i, (u_id, count) in enumerate(user_rank[:19]):
        print(f"{i:<6} | {u_id:<25} | {count}")
    
    print("=" * 70)

if __name__ == "__main__":
    get_top_19_global_unique()