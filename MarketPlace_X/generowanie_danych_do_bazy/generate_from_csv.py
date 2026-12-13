import os
import json
import pandas as pd
import random
import uuid
from faker import Faker
from deep_translator import GoogleTranslator, MyMemoryTranslator
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import time

CACHE_FILE = 'translation_cache.json'

def load_cache():
    if os.path.exists(CACHE_FILE):
        try:
            with open(CACHE_FILE, 'r', encoding='utf-8') as f:
                return json.load(f)
        except Exception:
            return {}
    return {}

def save_cache(cache_dict):
    with open(CACHE_FILE, 'w', encoding='utf-8') as f:
        json.dump(cache_dict, f, ensure_ascii=False, indent=2)

def esc(val):
    """Zabezpiecza wartości dla SQL. Puste stringi zostają zachowane jako ''"""
    if pd.isna(val) or val is None:
        return "NULL"
        
    if str(val).strip() == "":
        return "''"
    
    if isinstance(val, bool) or type(val).__name__ in ('bool', 'bool_'):
        return "TRUE" if val else "FALSE"
        
    if isinstance(val, float) and val.is_integer():
        return str(int(val))
        
    if isinstance(val, (int, float)):
        return str(val)
        
    return f"'{str(val).replace(chr(39), chr(39)+chr(39))}'"

def fix_dates(df):
    """Standaryzuje nazwy kolumn z datami"""
    df.rename(columns={'update_at': 'updated_at', 'create_at': 'created_at'}, inplace=True)
    return df

def write_inserts(f, table_name, df, chunk_size=1000):
    """Zapisuje dane do pliku SQL w wydajnych paczkach (Bulk Insert)"""
    if df.empty: return
    columns = df.columns.tolist()
    columns = [c for c in columns if not c.startswith('Unnamed')]
    cols_str = ", ".join([f'"{c}"' for c in columns])
    
    records = df.to_dict('records')
    for i in range(0, len(records), chunk_size):
        chunk = records[i:i+chunk_size]
        f.write(f"INSERT INTO \"MarketPlace_X\".{table_name} ({cols_str}) VALUES\n")
        
        values_list = []
        for row in chunk:
            vals = [esc(row[col]) for col in columns]
            values_list.append("(" + ", ".join(vals) + ")")
            
        f.write(",\n".join(values_list) + ";\n\n")

def main():
    fake = Faker('pl_PL')
    translation_cache = load_cache()
    
    print("1. Wczytywanie plików CSV...")
    prod_file = 'products_2.csv' if os.path.exists('products_2.csv') else 'products.csv'
    
    df_products = pd.read_csv(prod_file)
    df_users = pd.read_csv('users.csv')
    df_clients = pd.read_csv('clients.csv')
    df_details_order = pd.read_csv('details_order.csv')
    df_list_order_items = pd.read_csv('list_order_items.csv')
    df_favorites = pd.read_csv('favorites.csv')
    df_rating = pd.read_csv('products_rating.csv')
    
    if all(os.path.exists(f) for f in ['categories.csv', 'group_categories.csv', 'main_categories.csv']):
        df_cat = pd.read_csv('categories.csv')
        df_group = pd.read_csv('group_categories.csv')
        df_main = pd.read_csv('main_categories.csv')
    else:
        raise FileNotFoundError("Brak plików hierarchii kategorii (categories.csv, group_categories.csv, main_categories.csv) w katalogu!")
    
    if 'total' in df_details_order.columns:
        df_details_order['total'] = df_details_order['total'].round(2)
    
    # KONWERSJA ALFANUMERYCZNYCH PRODUCT_ID NA CZYSTE LICZBY
    print("2. Przekształcanie product_id na liczby całkowite z zachowaniem spójności...")
    old_product_ids = df_products['product_id'].tolist()
    product_id_map = {old: new for new, old in enumerate(old_product_ids, 1)}
    
    df_products['product_id'] = df_products['product_id'].map(product_id_map)
    df_list_order_items['product_id'] = df_list_order_items['product_id'].map(product_id_map)
    df_favorites['product_id'] = df_favorites['product_id'].map(product_id_map)
    df_rating['product_id'] = df_rating['product_id'].map(product_id_map)

    df_users['id'] = pd.to_numeric(df_users['id'], errors='coerce') 
    if df_users['id'].isna().any():
        max_id = df_users['id'].max()
        df_users['id'] = df_users['id'].fillna(max_id + 1)
        
    valid_user_ids = df_users['id'].dropna().tolist()
    
    if 'user_id' not in df_clients.columns:
        df_clients['user_id'] = pd.NA
    df_clients['user_id'] = pd.to_numeric(df_clients['user_id'], errors='coerce')
    
    used_client_ids = set(df_clients['user_id'].dropna())
    available_client_ids = list(set(valid_user_ids) - used_client_ids)
    
    def assign_unique_user_id(x):
        if pd.isna(x):
            if available_client_ids:
                return available_client_ids.pop()
            else:
                new_id = int(max(valid_user_ids) + 1000)
                valid_user_ids.append(new_id)
                return new_id
        return x

    df_clients['user_id'] = df_clients['user_id'].apply(assign_unique_user_id)
    df_clients['user_id'] = df_clients['user_id'].astype(int)
        
    if 'user_id' not in df_details_order.columns:
        df_details_order['user_id'] = pd.NA
    df_details_order['user_id'] = pd.to_numeric(df_details_order['user_id'], errors='coerce')
    df_details_order['user_id'] = df_details_order['user_id'].apply(
        lambda x: random.choice(valid_user_ids) if pd.isna(x) else x
    )
    df_details_order['user_id'] = df_details_order['user_id'].astype(int)

    if 'user_id' not in df_rating.columns:
        df_rating['user_id'] = pd.NA
    df_rating['user_id'] = pd.to_numeric(df_rating['user_id'], errors='coerce')
    df_rating['user_id'] = df_rating['user_id'].apply(
        lambda x: random.choice(valid_user_ids) if pd.isna(x) else x
    )
    df_rating['user_id'] = df_rating['user_id'].astype(int)
        
    if 'is_blocked' in df_users.columns:
        df_users['is_blocked'] = df_users['is_blocked'].astype(bool)

    for df in [df_products, df_users, df_clients, df_details_order, df_list_order_items, df_favorites, df_rating]:
        fix_dates(df)

    order_date_map = dict(zip(df_details_order['order_id'], df_details_order['created_at']))
    payment_date_map = dict(zip(df_details_order['payment_id'], df_details_order['created_at']))

    print("3. Tłumaczenie nazw produktów (Google Translator + MyMemory Fallback)...")
    google_trans = GoogleTranslator(source='en', target='pl')
    fallback_trans = MyMemoryTranslator(source='en-US', target='pl-PL')

    translated_names = []
    total_products = len(df_products)
    success_count = 0
    from_cache_count = 0
    new_translations_count = 0
    
    for i, name in enumerate(df_products['name']):
        name_str = str(name).strip()
        if not name_str or name_str.lower() == 'nan':
            translated_names.append(name_str)
            continue
        
        # Sprawdzamy cache
        if name_str in translation_cache:
            trans = translation_cache[name_str]
            translated_names.append(trans)
            from_cache_count += 1
            if trans != name_str:
                success_count += 1
        else:
            trans = name_str
            success = False
            
            # Próba 1: Google Translator
            for attempt in range(2):
                try:
                    res = google_trans.translate(name_str)
                    if res and res.strip() != "" and res.strip() != name_str:
                        trans = res
                        success = True
                        break
                except Exception:
                    time.sleep(0.5)
            
            # Próba 2: MyMemoryTranslator
            if not success or trans == name_str:
                try:
                    res_fallback = fallback_trans.translate(name_str)
                    if res_fallback and res_fallback.strip() != "" and res_fallback.strip() != name_str:
                        trans = res_fallback
                        success = True
                except Exception:
                    pass
            
            translated_names.append(trans)
            translation_cache[name_str] = trans
            new_translations_count += 1
            if success and trans != name_str:
                success_count += 1
                
            if new_translations_count % 15 == 0:
                time.sleep(0.3)
                
        if (i + 1) % 100 == 0:
            print(f"   Przetworzono {i+1} / {total_products} (Przetłumaczono: {success_count}/{i+1}, z Cache: {from_cache_count})")
            save_cache(translation_cache)
            
    save_cache(translation_cache)
    df_products['name'] = translated_names

    print("\n--- RAPORT Z TŁUMACZENIA ---")
    print(f"Łącznie produktów w pliku: {total_products}")
    print(f"Pobrano z pamięci podręcznej (Cache): {from_cache_count}")
    print(f"Nowo przetłumaczono: {new_translations_count}")
    print(f"Łącznie pomyślnie przetłumaczonych nazw: {success_count} / {total_products}\n")

    print("4. Inteligentne dopasowywanie kategorii (z dedykowanym fallbackiem do 'Inne' dla każdego działu)...")
    hierarchy_df = df_cat.merge(df_group, on='group_category_id', suffixes=('_cat', '_group'))
    hierarchy_df = hierarchy_df.merge(df_main, on='main_category_id', suffixes=('', '_main'))
    
    hierarchy_df['full_path'] = (hierarchy_df['name'] + " " + hierarchy_df['name_group'] + " " + hierarchy_df['name_cat']).str.lower()
    
    category_paths = hierarchy_df['full_path'].astype(str).tolist()
    category_ids = hierarchy_df['category_id'].tolist()
    translated_names_lower = [str(n).lower() for n in translated_names]

    polish_stop_words = ['do', 'na', 'w', 'z', 'i', 'o', 'dla', 'jak', 'od', 'za', 'po', 'pod']

    vectorizer = TfidfVectorizer(stop_words=polish_stop_words, ngram_range=(1, 2))
    vectorizer.fit(category_paths + translated_names_lower)
    cat_matrix = vectorizer.transform(category_paths)
    prod_matrix = vectorizer.transform(translated_names_lower)

    similarity_matrix = cosine_similarity(prod_matrix, cat_matrix)
    

    # TWORZENIE MAPY KATEGORII "INNE" DLA KAŻDEJ KATEGORII GŁÓWNEJ
    fallback_for_main = {}
    for idx, row in hierarchy_df.iterrows():
        cat_name = str(row['name_cat']).lower()
        if 'inne' in cat_name or 'pozostałe' in cat_name:
            main_id = row['main_category_id']
            # Zapisujemy ID docelowej kategorii "Inne" dla danego działu głównego
            if main_id not in fallback_for_main:
                fallback_for_main[main_id] = row['category_id']
                
    # Globalne "Inne" (kiedy produkt w ogóle nie pasuje do żadnego działu)
    global_fallback_id = category_ids[0]
    for idx, row in hierarchy_df.iterrows():
        if 'inne' in str(row['name']).lower(): # Jeśli masz główny dział "Inne"
            global_fallback_id = row['category_id']
            break

    # PRZYPISYWANIE KATEGORII DO PRODUKTÓW
    final_category_ids = []
    for i in range(len(translated_names)):
        best_idx = similarity_matrix[i].argmax()
        max_score = similarity_matrix[i][best_idx]
        
        if max_score < 0.05:
            final_category_ids.append(global_fallback_id)
            
        elif max_score < 0.12:
            best_main_id = hierarchy_df.iloc[best_idx]['main_category_id']
            assigned_id = fallback_for_main.get(best_main_id, category_ids[best_idx])
            final_category_ids.append(assigned_id)
            
        else:
            final_category_ids.append(category_ids[best_idx])
            
    df_products['category_id'] = final_category_ids


    print("5. Generowanie powiązanych danych (Firmy, Sprzedawcy, Płatności)...")
    company_ids = list(range(1, 51))
    df_companies = pd.DataFrame({
        'company_id': company_ids,
        'name': [fake.company()[:50] for _ in company_ids],
        'street': [fake.street_name() for _ in company_ids],
        'house_number': [fake.building_number() for _ in company_ids],
        'local_number': [fake.building_number() if random.choice([True, False]) else None for _ in company_ids],
        'city': [fake.city() for _ in company_ids],
        'zip_code': [fake.postcode() for _ in company_ids],
        'NIP': [str(random.randint(1000000000, 9999999999)) for _ in company_ids]
    })
    
    df_image_company = pd.DataFrame({
        'image_company_id': company_ids,
        'source': ['logo.png'] * len(company_ids),
        'company_id': company_ids
    })

    unique_sellers = df_products['seller_id'].dropna().unique()
    seller_users = random.sample(df_users['id'].tolist(), len(unique_sellers))
    df_users.loc[df_users['id'].isin(seller_users), 'role'] = 'seller'
    
    df_sellers = pd.DataFrame({
        'seller_id': unique_sellers,
        'user_id': seller_users,
        'company_id': [random.choice(company_ids) for _ in unique_sellers],
        'name': [fake.first_name() for _ in unique_sellers],
        'surname': [fake.last_name() for _ in unique_sellers],
        'phone_number': [fake.phone_number()[:15] for _ in unique_sellers]
    })

    # df_image_products = pd.DataFrame({
    #     'image_product_id': range(1, len(df_products) + 1),
    #     'product_id': df_products['product_id'],
    #     'image_name': ['image.png'] * len(df_products),
    #     'path': ['/images/products/image.png'] * len(df_products),
    #     'image_proper_name': ['default_image.png'] * len(df_products)
    # })

    unique_payments = df_details_order['payment_id'].dropna().unique()
    df_payments = pd.DataFrame({
        'payment_id': unique_payments,
        'external_payment_id': [fake.uuid4()[:15] for _ in unique_payments],
        'payment_type': [random.choice(['BLIK', 'Karta', 'Przelew']) for _ in unique_payments],
        'status': ['COMPLETED'] * len(unique_payments)
    })
    df_payments['created_at'] = df_payments['payment_id'].map(payment_date_map)
    df_payments['updated_at'] = df_payments['created_at']

    print("6. Tworzenie powiązań dostaw i zamówień...")
    loi_merged = df_list_order_items.merge(df_products[['product_id', 'seller_id']], on='product_id', how='left')
    loi_merged['line_total'] = loi_merged['quantity'] * loi_merged['price']
    
    df_orders_seller = loi_merged.groupby(['order_id', 'seller_id'])['line_total'].sum().reset_index()
    df_orders_seller.rename(columns={'line_total': 'total'}, inplace=True)
    df_orders_seller['total'] = df_orders_seller['total'].round(2)
    df_orders_seller['order_seller_id'] = range(1, len(df_orders_seller) + 1)
    df_orders_seller['status_order'] = 'W realizacji'
    df_orders_seller['created_at'] = df_orders_seller['order_id'].map(order_date_map)
    df_orders_seller['updated_at'] = df_orders_seller['created_at']

    num_deliveries = len(df_orders_seller)
    order_user_map = dict(zip(df_details_order['order_id'], df_details_order['user_id']))
    
    df_deliveries = pd.DataFrame({
        'delivery_id': range(1, num_deliveries + 1),
        'order_id': df_orders_seller['order_id'],
        'user_id': df_orders_seller['order_id'].map(order_user_map),
        'seller_id': df_orders_seller['seller_id'],
        'package_id': range(1, num_deliveries + 1)
    })

    df_packages = pd.DataFrame({
        'package_id': range(1, num_deliveries + 1),
        'length': [20.0]*num_deliveries,
        'width': [20.0]*num_deliveries,
        'height': [20.0]*num_deliveries,
        'weight': [1.5]*num_deliveries,
        'volume': [8000.0]*num_deliveries,
        'company': [random.choice(['InPost', 'DPD', 'DHL']) for _ in range(num_deliveries)],
        'price': [14.99]*num_deliveries,
        'package_type': ['Karton']*num_deliveries,
        'size_category': ['B']*num_deliveries,
        'created_at': df_orders_seller['created_at'],
        'updated_at': df_orders_seller['updated_at']
    })

    print("7. Zapisywanie do pliku .sql...")
    with open('marketplace_from_csv.sql', 'w', encoding='utf-8') as f:
        f.write("-- GENEROWANIE BAZY Z PLIKÓW CSV (Z ZAAWANSOWANYM TŁUMACZENIEM)\n\n")
        
        write_inserts(f, 'company', df_companies)
        write_inserts(f, 'image_company', df_image_company)
        
        write_inserts(f, 'users', df_users)
        write_inserts(f, 'clients', df_clients)
        write_inserts(f, 'sellers', df_sellers)
        
        write_inserts(f, 'products', df_products)
        # write_inserts(f, 'image_products', df_image_products)
        write_inserts(f, 'products_rating', df_rating)
        write_inserts(f, 'favorites', df_favorites)
        
        write_inserts(f, 'payments', df_payments)
        write_inserts(f, 'details_order', df_details_order)
        write_inserts(f, 'list_order_items', df_list_order_items)
        write_inserts(f, 'packages', df_packages)
        write_inserts(f, 'orders_seller', df_orders_seller)
        write_inserts(f, 'deliveries', df_deliveries)

    print("ZAKOŃCZONO! Wygenerowano plik 'marketplace_from_csv.sql'.")

if __name__ == "__main__":
    main()