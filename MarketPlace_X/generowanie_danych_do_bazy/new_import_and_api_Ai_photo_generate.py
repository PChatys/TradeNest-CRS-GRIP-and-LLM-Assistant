import ast
from io import BytesIO
import json
import logging
import os
import re
import urllib.parse
import warnings
import psycopg2
from PIL import Image
import requests
from requests.adapters import HTTPAdapter
import torch
import spacy
import wordninja
from transformers import CLIPModel, CLIPProcessor
import time      # <-- DODANO
import random    # <-- DODANO

os.environ["HF_HUB_DISABLE_SYMLINKS_WARNING"] = "1"
logging.getLogger("transformers").setLevel(logging.ERROR)
warnings.filterwarnings("ignore", category=UserWarning, module="PIL")

try:
    from ddgs import DDGS
except ImportError:
    from duckduckgo_search import DDGS

try:
    nlp = spacy.load("en_core_web_sm")
except OSError:
    import spacy.cli
    spacy.cli.download("en_core_web_sm")
    nlp = spacy.load("en_core_web_sm")

DB_HOST = "127.0.0.1"
DB_PORT = "5433"
DB_NAME = "s49012"
DB_USER = "s49012"
DB_PASS = "6Gs4Ps6We5Qq"
DB_SCHEMA = "MarketPlace_X"


API_URL = "http://10.114.15.201:8000/api/products/add"
CHECKPOINT_FILE = "processed_products.json"

http_session = requests.Session()
adapter = HTTPAdapter(max_retries=1, pool_connections=10, pool_maxsize=10)
http_session.mount("http://", adapter)
http_session.mount("https://", adapter)

def load_processed_ids():
    if os.path.exists(CHECKPOINT_FILE):
        try:
            with open(CHECKPOINT_FILE, "r") as f:
                return set(json.load(f))
        except Exception:
            return set()
    return set()

def save_processed_id(product_id, processed_set):
    processed_set.add(product_id)
    with open(CHECKPOINT_FILE, "w") as f:
        json.dump(list(processed_set), f)

def find_translation_file():
    for file in os.listdir("."):
        if file.startswith("translation_cache") and file.endswith(".json"):
            return file
    return "translation_cache.json"

TRANSLATION_FILE = find_translation_file()

def clean_text_key(text):
    if not text:
        return ""
    text = text.replace("-", " ")
    text_clean = re.sub(r"[^\w\s]", "", str(text))
    return re.sub(r"\s+", " ", text_clean).strip().lower()

PL_TO_EN = {}
if os.path.exists(TRANSLATION_FILE):
    try:
        with open(TRANSLATION_FILE, "r", encoding="utf-8") as f:
            en_to_pl = json.load(f)
            for k, v in en_to_pl.items():
                if k and v:
                    PL_TO_EN[clean_text_key(v)] = k.strip()
        print(f"Wczytano {len(PL_TO_EN)} tłumaczeń z pliku: {TRANSLATION_FILE}")
    except Exception as e:
        print(f"Błąd wczytywania {TRANSLATION_FILE}: {e}")


print("Ładowanie modelu CLIP...")
device = "cuda" if torch.cuda.is_available() else "cpu"
clip_model = CLIPModel.from_pretrained("openai/clip-vit-base-patch32").to(device)
clip_processor = CLIPProcessor.from_pretrained("openai/clip-vit-base-patch32")
print(f"Model AI gotowy na urządzeniu: {device.upper()}!")

def prepare_clean_image(image_bytes):
    try:
        LIMIT_BAJTOW = 15728640  # 15 MB
        
        img = Image.open(BytesIO(image_bytes))
        
        if img.mode in ("RGBA", "LA") or (img.mode == "P" and "transparency" in img.info):
            img = img.convert("RGBA")
            background = Image.new("RGB", img.size, (255, 255, 255))
            background.paste(img, mask=img.split()[3])
            img = background
        else:
            img = img.convert("RGB")

        if len(image_bytes) > LIMIT_BAJTOW:
            print("   [*] Zmniejszam rozdzielczość bardzo dużego zdjęcia (>15MB)...")
            img.thumbnail((1600, 1600), Image.Resampling.LANCZOS)

        buffer = BytesIO()
        jakosc = 80 if len(image_bytes) > LIMIT_BAJTOW else 90
        img.save(buffer, format="JPEG", quality=jakosc, optimize=True)
        return buffer.getvalue()
        
    except Exception:
        return image_bytes

def evaluate_image_score(image_bytes, search_term_en):
    try:
        clean_bytes = prepare_clean_image(image_bytes)
        image = Image.open(BytesIO(clean_bytes))
        labels = [
            f"a clear product photo of {search_term_en}",
            "a logo, poster, text document or background pattern",
            "unrelated item or empty background"
        ]

        inputs = clip_processor(text=labels, images=image, return_tensors="pt", padding=True).to(device)
        with torch.no_grad():
            outputs = clip_model(**inputs)
        probs = outputs.logits_per_image.softmax(dim=1)[0]
        
        score_product = probs[0].item()
        score_logo = probs[1].item()
        score_unrelated = probs[2].item()
        
        if score_product < 0.50:
            print(f"       -> [AI ODRZUCA] Oceny: Produkt {score_product*100:.1f}% | Logo/Tekst {score_logo*100:.1f}% | Śmieci {score_unrelated*100:.1f}%")
            
        return score_product
    except Exception:
        return 0.0

def repair_glued_words(text: str) -> str:
    tokens = text.split()
    fixed_tokens = []
    for token in tokens:
        if len(token) > 5 and token.isalpha():
            subwords = wordninja.split(token)
            fixed_tokens.extend(subwords)
        else:
            fixed_tokens.append(token)
    return " ".join(fixed_tokens)

def extract_nouns_nlp(text: str) -> set:
    doc = nlp(text)
    nouns = {token.text.lower() for token in doc if token.pos_ in ("NOUN", "PROPN")}
    lemmas = {token.lemma_.lower() for token in doc if token.pos_ in ("NOUN", "PROPN")}
    return nouns.union(lemmas)

def predict_search_queries(product_name_en):
    queries = [product_name_en]
    
    sanitized = re.sub(r"([a-z])([A-Z])", r"\1 \2", product_name_en).replace("-", " ")
    sanitized = repair_glued_words(sanitized)
    
    clean = re.sub(
        r"(?i)\b(\d+g|\d+kg|\d+ml|\d+pcs|\d+szt|set of \d+|pack of \d+|bag of \d+|small|large)\b",
        "",
        sanitized
    )
    clean = re.sub(r"[^\w\s]", " ", clean)
    clean = re.sub(r"\s+", " ", clean).strip()

    if clean and clean not in queries:
        queries.append(clean)

    detected_nouns = extract_nouns_nlp(clean)
    words = [w for w in clean.split() if len(w) > 2]

    possible_subqueries = []
    if len(words) >= 3:
        possible_subqueries.append(" ".join(words[-3:]))
    if len(words) >= 2:
        possible_subqueries.append(" ".join(words[-2:]))

    for subq in possible_subqueries:
        subq_words = set(subq.lower().split())
        if not detected_nouns or not subq_words.isdisjoint(detected_nouns):
            queries.append(subq)

    return list(dict.fromkeys(queries))

def fetch_bing_urls(query, max_results=4):
    url = f"https://www.bing.com/images/async?q={urllib.parse.quote(query)}&first=0&count={max_results}&scenario=ImageBasicHover"
    headers = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
    "Accept-Language": "pl-PL,pl;q=0.9,en-US;q=0.8,en;q=0.7",
    "Referer": "https://www.google.com/"
}
    try:
        resp = http_session.get(url, headers=headers, timeout=(2.0, 3.0))
        if resp.status_code == 200:
            urls = re.findall(r'murl&quot;:&quot;(.*?)&quot;', resp.text)
            return urls[:max_results]
    except Exception:
        pass
    return []

def get_verified_product_image(product_name):
    cleaned_pl = clean_text_key(product_name)
    english_name = PL_TO_EN.get(cleaned_pl, product_name)

    if english_name != product_name:
        print(f"   [Tłumaczenie] PL: '{product_name}' -> EN: '{english_name}'")
    else:
        print(f"   [Brak w słowniku] Szukam frazy: '{product_name}'")

    predicted_queries = predict_search_queries(english_name)
    best_candidate_bytes = None
    best_score = 0.0

    INSTANT_ACCEPT_THRESHOLD = 0.85

    for query in predicted_queries:
        print(f"   [-] Szukam frazy: '{query}'...")
        image_urls = []

        try:
            with DDGS() as ddgs:
                results = list(ddgs.images(f"{query} product photo", max_results=4))
                image_urls = [r.get("image") for r in results if r.get("image")]
        except Exception:
            pass

        if not image_urls:
            image_urls = fetch_bing_urls(f"{query} product photo", max_results=4)
            
        time.sleep(random.uniform(2.0, 5.0))

        for img_url in image_urls:
            try:
                headers = {
                    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
                    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
                    "Accept-Language": "pl-PL,pl;q=0.9,en-US;q=0.8,en;q=0.7",
                    "Referer": "https://www.google.com/"
                }
                img_res = http_session.get(img_url, timeout=(2.0, 3.0), headers=headers)

                if img_res.status_code == 200 and len(img_res.content) > 5000:
                    score = evaluate_image_score(img_res.content, english_name)
                    print(f"       -> Ocena AI: {score * 100:.1f}%")

                    if score > best_score:
                        best_score = score
                        best_candidate_bytes = img_res.content

                    if best_score >= INSTANT_ACCEPT_THRESHOLD:
                        print(f"   [✓ ZATWIERDZONO] Znaleziono idealne zdjęcie ({best_score * 100:.1f}%)!")
                        return prepare_clean_image(best_candidate_bytes)
            except Exception:
                continue

    if best_candidate_bytes and best_score >= 0.55:
        print(f"   [✓ ZATWIERDZONO NAJLEPSZE] Wybrano zdjęcie o ocenie: {best_score * 100:.1f}%")
        return prepare_clean_image(best_candidate_bytes)

    print(f"   [!] Brak pasujących zdjęć (najlepszy wynik: {best_score * 100:.1f}%). Generuję placeholder...")
    clean_label = urllib.parse.quote(product_name[:30])
    try:
        fallback = http_session.get(f"https://placehold.co/600x400/png?text={clean_label}", timeout=(2.0, 3.0))
        if fallback.status_code == 200:
            return prepare_clean_image(fallback.content)
    except Exception:
        pass

    return b""

def post_product_to_api(product_tuple, processed_set, cursor, original_stmt):
    p_id, s_id, name, desc, price, qty, condition, c_id, c_at, u_at, length, width, height, weight = product_tuple

    if p_id in processed_set:
        print(f"   [Pomiń] Produkt ID {p_id} został już wcześniej przetworzony.")
        return

    print(f"\n==========================================")
    print(f"PRODUKT [{p_id}]: {name}")
    print(f"==========================================")

    image_bytes = get_verified_product_image(name)
    image_name = f"produkt_{p_id}.jpg"

    files = [("image_file[]", (image_name, image_bytes, "image/jpeg"))]
    data = {
        "seller_id": s_id, "name": name, "price": price, "quantity": qty,
        "condition": condition, "length": length, "width": width,
        "height": height, "weight": weight, "description": desc,
        "category_id": c_id, "image_name[]": [image_name],
    }

    success = False
    
    for attempt in range(1, 4):
        try:
            response = http_session.post(
                API_URL, 
                data=data, 
                files=files, 
                headers={"Accept": "application/json"}, 
                timeout=(2.0, 5.0)
            )
            if response.status_code in (200, 201):
                print(f"   [+] Dodano produkt do API (Próba {attempt}/3)!")
                success = True
                break
            else:
                print(f"   [!] Błąd API {response.status_code} (Próba {attempt}/3): {response.text}")
        except requests.exceptions.RequestException as e:
            print(f"   [X] Błąd połączenia z API (Próba {attempt}/3): {e}")
        except Exception as e:
            print(f"   [X] Nieoczekiwany błąd API (Próba {attempt}/3): {e}")

    if not success:
        print(f"   [-] API zawiodło po 3 próbach. Wgrywam produkt ID {p_id} bezpośrednio przez SQL...")
        try:
            single_insert_stmt = f"""
                INSERT INTO "MarketPlace_X".products (product_id, seller_id, name, description, price, quantity, condition, category_id, created_at, updated_at, length, width, height, weight)
                VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
                ON CONFLICT (product_id) DO NOTHING;
            """
            cursor.execute(single_insert_stmt, product_tuple)
            
            fake_image_stmt = f"""
                INSERT INTO "MarketPlace_X".image_products (product_id, image_name, path, image_proper_name) 
                VALUES (
                    {p_id}, 
                    'produkt_{p_id}.jpg', 
                    'http://10.114.15.201:8000/storage/produkt_{p_id}.jpg', 
                    'fallback_{p_id}.jpg'
                )
                ON CONFLICT DO NOTHING;
            """
            cursor.execute(fake_image_stmt)
            
            sync_sequences_stmt = """
                SELECT setval(pg_get_serial_sequence('"MarketPlace_X"."products"', 'product_id'), COALESCE((SELECT MAX(product_id) FROM "MarketPlace_X"."products"), 1));
                SELECT setval(pg_get_serial_sequence('"MarketPlace_X"."image_products"', 'image_product_id'), COALESCE((SELECT MAX(image_product_id) FROM "MarketPlace_X"."image_products"), 1));
            """
            cursor.execute(sync_sequences_stmt)
            
            print(f"   [+] Wykonano SQL dla produktu ID {p_id} oraz ZSYNCHRONIZOWANO sekwencje!")
            success = True
        except Exception as e_sql:
            print(f"   [X] Błąd wykonania SQL dla ID {p_id}: {e_sql}")

    if success:
        save_processed_id(p_id, processed_set)

def main():
    processed_set = load_processed_ids()
    
    conn = psycopg2.connect(
        host=DB_HOST, port=DB_PORT, database=DB_NAME,
        user=DB_USER, password=DB_PASS, options=f"-c search_path={DB_SCHEMA}"
    )
    conn.autocommit = True
    cursor = conn.cursor()

    with open("marketplace_from_csv.sql", "r", encoding="utf-8") as f:
        statements = f.read().split(";")

    for stmt in statements:
        stmt = stmt.strip()
        if not stmt:
            continue

        if 'INSERT INTO "MarketPlace_X".products ' in stmt or 'INSERT INTO "MarketPlace_X".products(' in stmt:
            try:
                values_part = stmt.split("VALUES", 1)[1].strip()
                values_part = re.sub(r"\bNULL\b", "None", values_part, flags=re.IGNORECASE)
                values_part = re.sub(r"\btrue\b", "True", values_part, flags=re.IGNORECASE)
                values_part = re.sub(r"\bfalse\b", "False", values_part, flags=re.IGNORECASE)

                products_list = ast.literal_eval(f"[{values_part}]")
                for prod in products_list:
                    post_product_to_api(prod, processed_set, cursor, stmt)
            except Exception as e:
                print(f"Błąd parsera SQL: {e}")
                
        elif 'INSERT INTO "MarketPlace_X".image_products' in stmt:
            continue
            
        else:
            try:
                cursor.execute(stmt)
            except Exception as e:
                print(f"BŁĄD Wykonania SQL: {e}")

    cursor.close()
    conn.close()

if __name__ == "__main__":
    main()