import csv
import os
from faker import Faker
import random
import uuid
from datetime import datetime

from templates import (
    PRODUCT_TEMPLATES, TITLE_CATEGORIES, MODEL_CATEGORIES,
    DESC_INTRO, DESC_FEATURES, DESC_SUMMARY, 
    REVIEWS_5, REVIEWS_4, REVIEWS_3, REVIEWS_BAD
)


fake = Faker('pl_PL')

BATCH_SIZE = 5000
TOTAL_RATINGS = 200000       
TOTAL_FAVORITES = 100000     



OUTPUT_DIR = 'csv_exports3'
os.makedirs(OUTPUT_DIR, exist_ok=True)


def fmt_dt(dt):
    return dt.strftime('%Y-%m-%d %H:%M:%S')

def parse_csv_date(date_str):
    try:
        return datetime.strptime(date_str.split(' ')[0], '%m/%d/%Y')
    except:
        return fake.date_time_between(start_date='-2y', end_date='now')

def generate_users(customer_nos):
    total = len(customer_nos)
    print(f"Generowanie {total} użytkowników (na podstawie CustomerNo)...")
    filepath = os.path.join(OUTPUT_DIR, 'users.csv')
    ids = list(customer_nos)
    
    with open(filepath, mode='w', newline='', encoding='utf-8') as file:
        writer = csv.writer(file)
        writer.writerow(['id', 'email', 'role', 'type', 'email_verified_at', 'password', 'remember_token', 'is_blocked', 'created_at', 'update_at'])
        
        data = []
        for idx, c_id in enumerate(ids, start=1):
            dt = fake.date_time_between(start_date='-2y', end_date='now')
            data.append([
                c_id, fake.unique.email(), 'customer', random.randint(1, 3), 
                fmt_dt(dt), fake.sha256(), fake.password(length=20), 
                int(random.choices([True, False], weights=[0.05, 0.95])[0]), fmt_dt(dt), fmt_dt(dt)
            ])
            if idx % BATCH_SIZE == 0:
                writer.writerows(data); data = []
                print(f" -> Zapisano {idx}/{total}")
        if data: writer.writerows(data)
    return ids

def generate_categories():
    print("Generowanie rzeczywistego drzewa kategorii...")
    dt_str = fmt_dt(datetime.now())
    
    main_categories = [
        'Elektronika', 'Moda', 'Dom i Ogród', 'Dziecko', 'Sport i Turystyka', 'Motoryzacja', 'Zdrowie i Uroda', 'Supermarket',
        'Kultura i Rozrywka', 'Biuro', 'Hobby i Kolekcje', 'Inne'
    ]

    group_categories = [
        ['Telefony i akcesoria', 1], ['Komputery', 1], ['AGD', 1], ['Fotografia i kamery', 1], ['Konsole', 1], ['Telewizory i akcesoria', 1], ['Inne', 1],
        ['Odzież męska', 2], ['Odzież damska', 2], ['Odzież dziecięca', 2], ['Inne', 2],
        ['Wyposażenie wnętrz', 3], ['Narzędzia', 3], ['Oświetlenie', 3], ['Ogród', 3], ['Inne', 3],
        ['Zabawki', 4], ['Wózki i foteliki', 4], ['Artykuły szkolne', 4], ['Zdrowie i higiena', 4], ['Inne', 4],
        ['Rowery i hulajnogi', 5], ['Turystyka i camping', 5], ['Bieganie', 5], ['Sporty walki', 5], ['Sporty ekstremalne', 5], ['Sporty wodne', 5], ['Sporty towarzyskie', 5], ['Odzież sportowa', 5], ['Sprzęt sportowy', 5], ['Inne', 5],
        ['Części samochodowe', 6], ['Akcesoria samochodowe', 6], ['Warsztat', 6], ['Motocykle i quady', 6], ['Inne', 6],
        ['Kosmetyki', 7], ['Pielęgnacja ciała', 7], ['Perfumy', 7], ['Higiena osobista', 7], ['Domowa apteczka', 7], ['Inne', 7],
        ['Artykuły spożywcze', 8], ['Napoje', 8], ['Środki czystości', 8], ['Artykuły dla zwierząt', 8], ['Inne', 8],
        ['Gry', 9], ['Książki', 9], ['Instrumenty', 9], ['Muzyka', 9], ['Filmy', 9], ['Inne', 9],    
        ['Artykuły biurowe', 10], ['Meble biurowe', 10], ['Inne', 10],
        ['Modele i kolekcjonerstwo', 11], ['Rękodzieło', 11], ['Inne', 11],
        ['Inne', 12]
    ]

    categories = [
        ['Smartfony', 1], ['Smartwache', 1], ['Tablety', 1],  ['Akcesoria GSM', 1], ['Etui, pokrowce i obudowy', 1], ['Inne', 1],   
        ['Laptopy', 2], ['Części do laptopów', 2], ['Komputery Stacjonarne', 2],  ['Podzespoły komputerowe', 2], ['Drukarki i skanery', 2], ['Inne', 2],  
        ['Lodówki', 3],  ['Pralki', 3],  ['Kuchenki', 3],  ['Suszarki do ubrań', 3],  ['Odkurzacze', 3],  ['Laptopy', 3], ['Inne', 3],
        ['Aparaty cyfrowe', 4], ['Obiektywy', 4], ['Akcesoria fotograficzne', 4], ['Inne', 4],
        ['Konsole Xbox one', 5], ['Konsole Xbox Series X/S', 5], ['Konsole PlayStation 5', 5], ['Konsole Playstation 4', 5], ['Konsole Nintendo Switch', 5], ['Inne', 5],
        ['Telewizory', 6], ['Projektory', 6], ['Słuchawki', 6], ['Audio domowe', 6], ['Kino domowe', 6], ['Inne', 6],
        ['Inne', 7],
        ['Buty męskie', 8], ['Bielizna Męska', 8], ['T-shirty męskie', 8], ['Bluzy męskie', 8], ['Kurtki męskie', 8], ['Spodnie męskie', 8], ['Czapki męskie', 8], ['Akcesoria męskie', 8], ['Inne', 8],
        ['Buty damskie', 9], ['Bielizna damska', 9], ['Bluzki damskie', 9], ['Kurtki damskie', 9], ['Spodnie damskie', 9], ['Torebki', 9], ['Biżuteria damska', 9], ['Czapki damskie', 9], ['Akcesoria Damskie', 9], ['Inne', 9],
        ['Buty dziecięce', 10], ['Odzież niemowlęca', 10], ['Bielizna dziecięca', 10], ['T-shirty dziecięce', 10], ['Czapki dziecięce', 10], ['Kurtki dziecięce', 10], ['Piżamy dziecięce', 10], ['Inne', 10],
        ['Inne', 11],
        ['Meble', 12], ['Tekstylia', 12], ['Dekoracje', 12], ['Przybory kuchenne', 12], ['Organizacja i przechowywanie', 12], ['Inne', 12],
        ['Narzędzia ręczne', 13], ['Narzędzia elektryczne', 13], ['Narzędzia warsztatowe', 13], ['Narzędzia pomiarowe', 13], ['Inne', 13],
        ['Lampy sufitowe', 14], ['Lampy podłogowe', 14], ['Oświetlenie LED', 14], ['Lampki nocne', 14], ['Reflektory zewnętrzne', 14], ['Inne', 14],
        ['Rośliny', 15], ['Meble ogrodowe', 15], ['Narzędzia ogrodowe', 15], ['Nawadnianie', 15], ['Altany i pergole', 15], ['Inne', 15],
        ['Inne', 16],
        ['Zabawki edukacyjne', 17], ['Klocki i puzzle', 17], ['Lalki i figurki', 17], ['Samochody i pojazdy', 17], ['Zabawki interaktywne', 17], ['Inne', 17],
        ['Wózki dziecięce', 18], ['Foteliki samochodowe', 18], ['Nosidełka i chusty', 18], ['Akcesoria do wózków', 18], ['Bazy i uchwyty do fotelików', 18], ['Inne', 18],
        ['Plecaki i tornistry', 19], ['Piórniki i przybory', 19], ['Zeszyty i notesy', 19], ['Akcesoria plastyczne', 19], ['Inne', 19],
        ['Kosmetyki dziecięce', 20], ['Pieluchy i przewijanie', 20], ['Akcesoria kąpielowe', 20], ['Inne', 20],
        ['Inne', 21],
        ['Rowery górskie', 22], ['Rowery miejskie', 22], ['Hulajnogi elektryczne', 22], ['Akcesoria rowerowe', 22], ['Kaski i ochraniacze', 22], ['Inne', 22],
        ['Namioty', 23], ['Śpiwory', 23], ['Plecaki turystyczne', 23], ['Latarki i oświetlenie', 23], ['Akcesoria do biwakowania', 23], ['Inne', 23],
        ['Obuwie do biegania', 24], ['Odzież do biegania', 24], ['Pasy biodrowe i plecaki', 24], ['Zegarki sportowe', 24], ['Odblaski i akcesoria bezpieczeństwa', 24], ['Inne', 24],
        ['Rękawice bokserskie', 25], ['Ochraniacze', 25], ['Kimona i odzież', 25], ['Worki treningowe', 25], ['Akcesoria treningowe', 25], ['Inne', 25],
        ['Deski snowboardowe', 26], ['Spadochrony', 26], ['Deski surfingowe', 26], ['Ochraniacze i kaski', 26], ['Inne', 26],
        ['Kajaki i pontony', 27], ['Sprzęt do nurkowania', 27], ['Kamizelki ratunkowe', 27], ['Wiosła i akcesoria', 27], ['Inne', 27],
        ['Piłki nożne', 28], ['Siatkówka plażowa', 28], ['Badminton', 28], ['Tenis stołowy', 28], ['Inne', 28],
        ['Koszulki sportowe', 29], ['Spodenki i legginsy', 29], ['Kurtki i bluzy sportowe', 29], ['Stroje kąpielowe', 29], ['Bielizna termoaktywna', 29], ['Inne', 29],
        ['Hantle i sztangi', 30], ['Bieżnie i rowery stacjonarne', 30], ['Maty do ćwiczeń', 30], ['Skakanki i ekspandery', 30], ['Orbitreki i ergometry', 30], ['Inne', 30],
        ['Inne', 31],
        ['Silniki i osprzęt', 32], ['Układ hamulcowy', 32], ['Układ zawieszenia', 32], ['Filtry i oleje', 32], ['Części karoserii', 32], ['Inne', 32],
        ['Pokrowce na siedzenia', 33], ['Dywaniki samochodowe', 33], ['Systemy nawigacyjne', 33], ['Ładowarki i uchwyty do telefonu', 33], ['Bagażniki dachowe i boxy', 33], ['Inne', 33], 
        ['Podnośniki i lewarki', 34], ['Klucze i narzędzia specjalistyczne', 34], ['Zestawy naprawcze', 34], ['Sprężarki i kompresory', 34], ['Akcesoria do diagnostyki', 34], ['Inne', 34],
        ['Motocykle', 35], ['Quady', 35], ['Akcesoria motocyklowe', 35], ['Odzież motocyklowa', 35], ['Opony i części zamienne', 35], ['Inne', 35],
        ['Inne', 36],
        ['Makijaż twarzy', 37], ['Kosmetyki do oczu', 37], ['Pomadki i błyszczyki', 37], ['Pielęgnacja skóry', 37], ['Kosmetyki do włosów', 37], ['Inne', 37],
        ['Balsamy do ciała', 38], ['Olejki i masła', 38], ['Peelingi i scruby', 38], ['Kremy do rąk i stóp', 38], ['Żele pod prysznic', 38], ['Inne', 38],
        ['Perfumy damskie', 39], ['Perfumy męskie', 39], ['Wody toaletowe', 39], ['Zestawy perfum', 39], ['Dezodoranty i mgiełki zapachowe', 39], ['Inne', 39],
        ['Dezodoranty i antyperspiranty', 40], ['Produkty do higieny jamy ustnej', 40], ['Pielęgnacja włosów (szampony, odżywki)', 40], ['Higiena intymna', 40], ['Golenie i depilacja', 40], ['Inne', 40],
        ['Środki przeciwbólowe', 41], ['Opatrunki i bandaże', 41], ['Leki na przeziębienie', 41], ['Termometry i ciśnieniomierze', 41], ['Suplementy diety', 41], ['Inne', 41],
        ['Inne', 42],
        ['Produkty zbożowe', 43], ['Nabiał ', 43], ['Owoce i warzywa', 43], ['Przekąski i słodycze', 43], ['Konserwy i przetwory', 43], ['Inne', 43],
        ['Woda i napoje gazowane', 44], ['Soki i nektary', 44], ['Napoje energetyczne', 44], ['Kawa i herbata', 44], ['Inne', 44],
        ['Płyny do mycia naczyń', 45], ['Proszki i kapsułki do prania', 45], ['Płyny do podłóg i powierzchni', 45], ['Środki do czyszczenia łazienki', 45], ['Środki do mycia okien', 45], ['Inne', 45],
        ['Karma dla psów', 46], ['Karma dla kotów', 46], ['Akcesoria dla zwierząt', 46], ['Kuwety i żwirki dla kotów', 46], ['Preparaty pielęgnacyjne dla zwierząt', 46], ['Inne', 46],
        ['Inne', 47],
        ['Gry planszowe', 48], ['Gry karciane', 48], ['Gry komputerowe', 48], ['Gry Xbox one', 48], ['Gry Xbox Series S/X', 48], ['Gry Playstation 4', 48], ['Gry Playstation 5', 48], ['Inne', 48],
        ['Literatura piękna', 49], ['Książki naukowe', 49], ['Książki dla dzieci', 49], ['Poradniki i książki kucharskie', 49], ['Powieści kryminalne i thriller', 49], ['Inne', 49],
        ['Instrumenty strunowe', 50], ['Instrumenty klawiszowe', 50], ['Instrumenty dęte', 50], ['Perkusje i bębny', 50], ['Akcesoria muzyczne', 50], ['Inne', 50],
        ['Płyty CD', 51], ['Winyle', 51], ['Muzyka cyfrowa', 51], ['Zestawy słuchawkowe i głośniki', 51], ['Akcesoria do instrumentów', 51], ['Inne', 51],
        ['Filmy DVD/Blu-ray', 52], ['Filmy cyfrowe', 52], ['Akcesoria do oglądania', 52], ['Inne', 52],
        ['Inne', 53],
        ['Papier', 54], ['Akcesoria do organizacji', 54], ['Materiały do pisania', 54], ['Sprzęt biurowy', 54], ['Inne', 54],
        ['Biurka i stoły robocze', 55], ['Krzesła i fotele', 55], ['Meble modułowe', 55], ['Akcesoria do biura', 55], ['Inne', 55],
        ['Inne', 56],
        ['Modele do sklejania', 57], ['Modele 3D i zestawy konstrukcyjne', 57], ['Miniatury i figurki', 57], ['Modele architektoniczne', 57], ['Akcesoria do modelarstwa', 57], ['Inne', 57],
        ['Tkaniny i włóczki', 58], ['Farby i akcesoria malarskie', 58], ['Narzędzia do rzeźbienia i modelowania', 58], ['Kleje i taśmy', 58], ['Dodatki ', 58], ['Inne', 58],
        ['Inne', 59],
        ['Inne', 60]
    ]

    with open(os.path.join(OUTPUT_DIR, 'main_categories.csv'), mode='w', newline='', encoding='utf-8') as f:
        writer = csv.writer(f)
        writer.writerow(['main_category_id', 'name', 'created_at', 'update_at'])
        writer.writerows([(i, name, dt_str, dt_str) for i, name in enumerate(main_categories, start=1)])

    with open(os.path.join(OUTPUT_DIR, 'group_categories.csv'), mode='w', newline='', encoding='utf-8') as f:
        writer = csv.writer(f)
        writer.writerow(['group_category_id', 'main_category_id', 'name', 'created_at', 'update_at'])
        writer.writerows([(i, row[1], row[0], dt_str, dt_str) for i, row in enumerate(group_categories, start=1)])

    with open(os.path.join(OUTPUT_DIR, 'categories.csv'), mode='w', newline='', encoding='utf-8') as f:
        writer = csv.writer(f)
        writer.writerow(['category_id', 'group_category_id', 'name', 'created_at', 'update_at'])
        writer.writerows([(i, row[1], row[0], dt_str, dt_str) for i, row in enumerate(categories, start=1)])

    return [(i, row[0]) for i, row in enumerate(categories, start=1)]

def generate_clients(user_ids):
    total = len(user_ids)
    print(f"Generowanie {total} profili klientów...")
    filepath = os.path.join(OUTPUT_DIR, 'clients.csv')
    ids = []
    
    with open(filepath, mode='w', newline='', encoding='utf-8') as file:
        writer = csv.writer(file)
        writer.writerow(['client_id', 'user_id', 'name', 'surname', 'street', 'house_number', 'apartment_number', 'city', 'zip_code', 'company_id', 'phone_number'])
        
        data = []
        for i, u_id in enumerate(user_ids, start=1):
            ids.append(i)
            data.append([
                i, u_id, fake.first_name(), fake.last_name(), fake.street_name(), fake.building_number(), 
                fake.building_number() if random.random() > 0.5 else '', fake.city(), fake.postcode(), 
                '', fake.phone_number()[:15]
            ])
            if i % BATCH_SIZE == 0:
                writer.writerows(data); data = []
                print(f" -> Zapisano {i}/{total}")
        if data: writer.writerows(data)
    return ids

def generate_products(categories_info, products_dict):
    total = len(products_dict)
    print(f"Generowanie {total} produktów na podstawie pliku CSV...")
    filepath = os.path.join(OUTPUT_DIR, 'products.csv')
    ids = list(products_dict.keys())
    
    with open(filepath, mode='w', newline='', encoding='utf-8') as file:
        writer = csv.writer(file)
        writer.writerow(['product_id', 'seller_id', 'name', 'description', 'price', 'quantity', 'condition', 'category_id', 'created_at', 'update_at', 'length', 'width', 'height', 'weight'])
        
        data = []
        for i, (p_id, p_info) in enumerate(products_dict.items(), start=1):
            dt = fake.date_time_between(start_date='-2y', end_date='now')
            
            cat_id, cat_name = random.choice(categories_info)
            brand = fake.company().split(' ')[0] 
            
            product_name = p_info['name'][:255]
            product_price = p_info['price']

            intro = random.choice(DESC_INTRO)
            feature = random.choice(DESC_FEATURES)
            summary = random.choice(DESC_SUMMARY)
            
            description = f"{intro} {product_name} to produkt z kategorii {cat_name.lower()}. Produkowane przez firmę {brand}. {feature} {summary}"
            
            data.append([
                p_id, random.randint(1, 1000), product_name, description, product_price, 
                random.randint(0, 100), random.choice(['Nowy', 'Używany', 'Powystawowy']), cat_id, fmt_dt(dt), fmt_dt(dt), 
                round(random.uniform(5, 50), 2), round(random.uniform(5, 50), 2), round(random.uniform(5, 50), 2), round(random.uniform(0.5, 10), 2)
            ])
            
            if i % BATCH_SIZE == 0:
                writer.writerows(data); data = []
                print(f" -> Zapisano {i}/{total}")
                
        if data: writer.writerows(data)
    return ids

def generate_ratings(product_ids, user_ids):
    print(f"Generowanie {TOTAL_RATINGS} logicznych ocen i opinii...")
    filepath = os.path.join(OUTPUT_DIR, 'products_rating.csv')
    
    with open(filepath, mode='w', newline='', encoding='utf-8') as file:
        writer = csv.writer(file)
        writer.writerow(['rating_id', 'product_id', 'user_id', 'rating', 'content', 'created_at', 'update_at'])
        
        data = []
        for i in range(1, TOTAL_RATINGS + 1):
            dt = fake.date_time_between(start_date='-1y', end_date='now')
            rating = random.choices([1, 2, 3, 4, 5], weights=[0.05, 0.05, 0.1, 0.3, 0.5])[0]
            
            if rating == 5:
                content = random.choice(REVIEWS_5)
            elif rating == 4:
                content = random.choice(REVIEWS_4)
            elif rating == 3:
                content = random.choice(REVIEWS_3)
            else:
                content = random.choice(REVIEWS_BAD)
                
            data.append([i, random.choice(product_ids), random.choice(user_ids), rating, content, fmt_dt(dt), fmt_dt(dt)])
            
            if i % BATCH_SIZE == 0:
                writer.writerows(data); data = []
                print(f" -> Zapisano {i}/{TOTAL_RATINGS}")
        if data: writer.writerows(data)

def generate_favorites(client_ids, product_ids):
    print(f"Generowanie {TOTAL_FAVORITES} polubień...")
    filepath = os.path.join(OUTPUT_DIR, 'favorites.csv')
    
    with open(filepath, mode='w', newline='', encoding='utf-8') as file:
        writer = csv.writer(file)
        writer.writerow(['favorite_id', 'client_id', 'product_id', 'created_at'])
        
        data = []
        for i in range(1, TOTAL_FAVORITES + 1):
            dt = fake.date_time_between(start_date='-1y', end_date='now')
            data.append([i, random.choice(client_ids), random.choice(product_ids), fmt_dt(dt)])
            if i % BATCH_SIZE == 0:
                writer.writerows(data); data = []
                print(f" -> Zapisano {i}/{TOTAL_FAVORITES}")
        if data: writer.writerows(data)

def generate_orders(orders_dict):
    total = len(orders_dict)
    print(f"Generowanie {total} zamówień na podstawie CSV...")
    filepath = os.path.join(OUTPUT_DIR, 'details_order.csv')
    ids = []
    
    with open(filepath, mode='w', newline='', encoding='utf-8') as file:
        writer = csv.writer(file)
        writer.writerow(['order_id', 'user_id', 'name', 'surname', 'phone_number', 'street', 'house_number', 'apartment_number', 'city', 'zip_code', 'company_name', 'NIP', 'total', 'delivery_type', 'payment_id', 'order_status', 'created_at', 'update_at'])
        
        data = []
        for i, (t_no, info) in enumerate(orders_dict.items(), start=1):
            o_id = info['uuid']
            u_id = info['customer_no']
            dt = info['date'] 
            ids.append(o_id)
            
            data.append([
                o_id, u_id, fake.first_name(), fake.last_name(), fake.phone_number()[:15], fake.street_name(), fake.building_number(), 
                '', fake.city(), fake.postcode(), fake.company()[:50] if random.random() > 0.8 else '', 
                fake.numerify(text='##########') if random.random() > 0.8 else '', round(random.uniform(50.0, 5000.0), 2), 
                random.choice(['Kurier', 'Paczkomat', 'Odbiór osobisty']), uuid.uuid4().hex[:20], 
                random.choice(['Nowe', 'W realizacji', 'Wysłane', 'Zakończone']), fmt_dt(dt), fmt_dt(dt)
            ])
            
            if i % BATCH_SIZE == 0:
                writer.writerows(data); data = []
                print(f" -> Zapisano {i}/{total}")
        if data: writer.writerows(data)
    return ids

def generate_order_items(sales_data, orders_dict):
    total = len(sales_data)
    print(f"Generowanie {total} szczegółów zamówień na podstawie zakupów z CSV...")
    filepath = os.path.join(OUTPUT_DIR, 'list_order_items.csv')
    
    with open(filepath, mode='w', newline='', encoding='utf-8') as file:
        writer = csv.writer(file)
        writer.writerow(['order_item_id', 'order_id', 'product_id', 'quantity', 'price', 'created_at', 'update_at'])
        
        data = []
        for i, row in enumerate(sales_data, start=1):
            dt = row['Date'] 
            o_id = orders_dict[row['TransactionNo']]['uuid']
            p_id = row['ProductNo']
            
            quantity = row['Quantity']
            price = row['Price']
            
            data.append([i, o_id, p_id, quantity, price, fmt_dt(dt), fmt_dt(dt)])
            
            if i % BATCH_SIZE == 0:
                writer.writerows(data); data = []
                print(f" -> Zapisano {i}/{total}")
        if data: writer.writerows(data)

def main():
    print(f"Rozpoczynam przygotowywanie danych i czytanie pliku 'Sales Transaction v.4a.csv'...\n")
    
    csv_file_path = 'Sales Transaction v.4a.csv'
    
    sales_data = []
    customer_nos = set()
    products_dict = {}
    orders_dict = {}

    with open(csv_file_path, mode='r', encoding='utf-8') as f:
        reader = csv.DictReader(f)
        for row in reader:
            c_no = row.get('CustomerNo', '').strip()
            t_no = row.get('TransactionNo', '').strip()
            p_no = row.get('ProductNo', '').strip()
            p_name = row.get('ProductName', '').strip()
            
            try:
                price = float(row.get('Price', 0))
            except ValueError:
                price = 0.0
                
            try:
                quantity = int(row.get('Quantity', 1))
            except ValueError:
                quantity = 1
                
            date_val = parse_csv_date(row.get('Date', ''))
            
            if not c_no or not t_no or not p_no:
                continue
                
            sales_data.append({
                'TransactionNo': t_no,
                'ProductNo': p_no,
                'CustomerNo': c_no,
                'Quantity': quantity,
                'Price': price,
                'Date': date_val
            })
            
            customer_nos.add(c_no)
            
            if p_no not in products_dict:
                products_dict[p_no] = {
                    'name': p_name,
                    'price': price
                }
            
            if t_no not in orders_dict:
                orders_dict[t_no] = {
                    'uuid': uuid.uuid4().hex[:30],
                    'customer_no': c_no,
                    'date': date_val
                }
                
    print(f"Rozpoczynam generowanie danych do plików CSV (Folder: {OUTPUT_DIR}/)...\n")
    
    user_ids = generate_users(customer_nos)
    cat_info = generate_categories() 
    client_ids = generate_clients(user_ids)
    product_ids = generate_products(cat_info, products_dict) 
    
    generate_ratings(product_ids, user_ids)
    generate_favorites(client_ids, product_ids)
    
    generate_orders(orders_dict)
    generate_order_items(sales_data, orders_dict)
    
    print("\nGotowe! Wszystkie pliki CSV zostały poprawnie wygenerowane na podstawie wprowadzonych danych.")

if __name__ == "__main__":
    main()