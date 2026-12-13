import csv
import os

ORIGINAL_CSV = 'Sales Transaction v.4a.csv'
EXPORT_DIR = 'csv_exports3'

def check_row_by_row():
    print("==================================================")
    print(" ROZPOCZĘCIE WERYFIKACJI: WIERSZ PO WIERSZU ")
    print("==================================================\n")

    order_to_customer = {}
    try:
        with open(os.path.join(EXPORT_DIR, 'details_order.csv'), mode='r', encoding='utf-8') as f:
            reader = csv.DictReader(f)
            for row in reader:
                order_to_customer[row['order_id']] = row['user_id']
    except FileNotFoundError:
        print("[BŁĄD] Brak pliku details_order.csv")
        return

    generated_items = []
    try:
        with open(os.path.join(EXPORT_DIR, 'list_order_items.csv'), mode='r', encoding='utf-8') as f:
            reader = csv.DictReader(f)
            for row in reader:
                generated_items.append(row)
    except FileNotFoundError:
        print("[BŁĄD] Brak pliku list_order_items.csv")
        return

    errors = 0
    checked_rows = 0
    
    print("Porównywanie danych... (to może chwilę potrwać)\n")
    
    try:
        with open(ORIGINAL_CSV, mode='r', encoding='utf-8') as f:
            reader = csv.DictReader(f)
            
            for row in reader:
                c_no = row.get('CustomerNo', '').strip()
                t_no = row.get('TransactionNo', '').strip()
                p_no = row.get('ProductNo', '').strip()
                
                if not c_no or not t_no or not p_no:
                    continue
                
                try:
                    orig_price = float(row.get('Price', 0))
                except ValueError:
                    orig_price = 0.0
                    
                try:
                    orig_qty = int(row.get('Quantity', 1))
                except ValueError:
                    orig_qty = 1

                if checked_rows >= len(generated_items):
                    print(f"[BŁĄD] Brakuje wygenerowanych wierszy! Oryginał ma ich więcej.")
                    errors += 1
                    break
                    
                gen_row = generated_items[checked_rows]
                gen_product_id = gen_row['product_id']
                gen_qty = int(gen_row['quantity'])
                gen_price = float(gen_row['price'])
                gen_order_id = gen_row['order_id']
                gen_customer_no = order_to_customer.get(gen_order_id, "BRAK")

                match_product = (p_no == gen_product_id)
                match_qty = (orig_qty == gen_qty)
                match_price = (abs(orig_price - gen_price) < 0.01)
                match_customer = (c_no == gen_customer_no)

                if not (match_product and match_qty and match_price and match_customer):
                    errors += 1
                    print(f"--- ZNALEZIONO BŁĄD W LINIJCE {checked_rows + 1} ---")
                    print(f"Oryginał: Klient: {c_no} | Produkt: {p_no} | Ilość: {orig_qty} | Cena: {orig_price}")
                    print(f"Kopia:    Klient: {gen_customer_no} | Produkt: {gen_product_id} | Ilość: {gen_qty} | Cena: {gen_price}")
                    print("-" * 50)
                    
                    if errors >= 10:
                        print("\n[!] Znaleziono 10 błędów. Zatrzymuję dalsze sprawdzanie.")
                        break

                checked_rows += 1

    except FileNotFoundError:
        print(f"[BŁĄD] Nie znaleziono pliku {ORIGINAL_CSV}.")
        return

    print("==================================================")
    print(" PODSUMOWANIE WERYFIKACJI ")
    print("==================================================")
    print(f"Sprawdzono poprawnych wierszy z pliku: {checked_rows}")
    print(f"Liczba wierszy w pliku wygenerowanym:  {len(generated_items)}")
    
    if errors == 0 and checked_rows == len(generated_items):
        print("\n[SUKCES] Wszystko się zgadza! Dane zostały zmapowane w 100% poprawnie linijka po linijce.")
    else:
        print(f"\n[PORAŻKA] Wykryto błędy (Ilość błędów: {errors}) lub niezgodność liczby wierszy.")

if __name__ == "__main__":
    check_row_by_row()