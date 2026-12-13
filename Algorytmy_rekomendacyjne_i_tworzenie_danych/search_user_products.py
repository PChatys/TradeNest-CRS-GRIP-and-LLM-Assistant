import pandas as pd
import os

def get_detailed_user_history(target_user_id, data_dir='csv_exports3'):
    print(f"=== RAPORT AKTYWNOŚCI UŻYTKOWNIKA ID: {target_user_id} ===\n")
    
    try:
        # Wczytywanie bazy produktów do nazw
        products = pd.read_csv(os.path.join(data_dir, 'products.csv'))
        product_map = pd.Series(products.name.values, index=products.product_id).to_dict()

        # 1. ZAKUPY (Orders + Order Items)
        orders = pd.read_csv(os.path.join(data_dir, 'details_order.csv'))
        order_items = pd.read_csv(os.path.join(data_dir, 'list_order_items.csv'))
        
        purchases = order_items.merge(orders, on='order_id')
        bought_ids = purchases[purchases['user_id'] == target_user_id]['product_id'].unique()

        # 2. POLUBIONE (Favorites + Clients)
        favorites = pd.read_csv(os.path.join(data_dir, 'favorites.csv'))
        clients = pd.read_csv(os.path.join(data_dir, 'clients.csv'))
        
        fav_merged = favorites.merge(clients, on='client_id')
        liked_ids = fav_merged[fav_merged['user_id'] == target_user_id]['product_id'].unique()

        # 3. OCENIONE (Ratings)
        ratings = pd.read_csv(os.path.join(data_dir, 'products_rating.csv'))
        rated_ids = ratings[ratings['user_id'] == target_user_id]['product_id'].unique()

    except Exception as e:
        print(f"Błąd podczas wczytywania danych: {e}")
        return

    def print_section(title, ids):
        print(f"--- {title} ({len(ids)}) ---")
        if len(ids) > 0:
            for p_id in ids:
                name = product_map.get(p_id, "Nieznany produkt")
                print(f" • [ID: {p_id}] {name}")
        else:
            print(" Brak danych w tej kategorii.")
        print()

    # Wyświetlanie wyników
    print_section("PRODUKTY KUPIONE", bought_ids)
    print_section("PRODUKTY POLUBIONE (ULUBIONE)", liked_ids)
    print_section("PRODUKTY OCENIONE", rated_ids)

if __name__ == "__main__":
    USER_ID = 14911
    get_detailed_user_history(USER_ID)