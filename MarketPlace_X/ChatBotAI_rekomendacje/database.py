import psycopg2
import psycopg2.extras

DB_HOST = "127.0.0.1"
DB_PORT = "5433"
DB_NAME = "s49012"
DB_USER = "s49012"
DB_PASS = "6Gs4Ps6We5Qq"
DB_SCHEMA = "MarketPlace_X"

def get_db_connection():
    """Tworzy i zwraca nowe połączenie z bazą PostgreSQL."""
    return psycopg2.connect(
        host=DB_HOST,
        port=DB_PORT,
        database=DB_NAME,
        user=DB_USER,
        password=DB_PASS,
        options=f'-c search_path={DB_SCHEMA}'
    )

def check_order_status(user_id: int, order_id: str = None) -> dict:
    """Pobiera z PostgreSQL zamówienia i przekazuje je do modelu."""
    conn = None
    try:
        conn = get_db_connection()
        with conn.cursor(cursor_factory=psycopg2.extras.RealDictCursor) as cur:
            if order_id:
                query = f"SELECT order_id, order_status FROM \"{DB_SCHEMA}\".details_order WHERE user_id = %s AND order_id = %s"
                cur.execute(query, (user_id, order_id))
                order = cur.fetchone()
                if order:
                    return {"status": "success", "order_id": order["order_id"], "order_status": order["order_status"]}
                return {"status": "not_found", "message": f"Nie znaleziono zamówienia {order_id}."}
            else:
                query = f"""
                    SELECT order_id, order_status, created_at, COUNT(*) OVER() as total_count 
                    FROM "{DB_SCHEMA}".details_order 
                    WHERE user_id = %s 
                    ORDER BY created_at DESC 
                    LIMIT 10
                """
                cur.execute(query, (user_id,))
                user_orders = cur.fetchall()
                
                if not user_orders:
                    return {"status": "no_orders", "message": "Nie znaleziono żadnych zamówień."}
                
                total_orders = user_orders[0]["total_count"]
                
                lista = [
                    {
                        "order_id": o["order_id"], 
                        "status": o["order_status"],
                        "data": o["created_at"].strftime("%Y-%m-%d %H:%M") if o["created_at"] else "Brak daty"
                    } 
                    for o in user_orders
                ]
                
                instruction = "Oto ostatnie zamówienia klienta."
                if total_orders > 5:
                    instruction += f" Klient ma łącznie {total_orders} zamówień. Poinformuj go naturalnie, że to tylko 5 najnowszych, a po całą historię musi udać się do swojego profilu."
                else:
                    instruction += " Przefiltruj listę według jego ewentualnej prośby."
                    
                return {
                    "status": "multiple_orders", 
                    "orders": lista, 
                    "instruction_for_model": instruction
                }
    except Exception as e:
        print(f"Błąd bazy danych: {e}")
        return {"status": "error", "message": "Błąd połączenia z bazą."}
    finally:
        if conn:
            conn.close()

def search_products_db(search_query: str, sort_by: str = "relevance") -> dict:
    """Wyszukuje produkty w bazie na podstawie nazwy i sortuje je według ceny lub ocen."""
    conn = None
    try:
        conn = get_db_connection()
        with conn.cursor(cursor_factory=psycopg2.extras.RealDictCursor) as cur:
            base_query = f"""
                SELECT p.product_id, p.name, p.price, p.description, COALESCE(AVG(r.rating), 0) as avg_rating
                FROM "{DB_SCHEMA}".Products p
                LEFT JOIN "{DB_SCHEMA}".Products_rating r ON p.product_id = r.product_id
                WHERE p.name ILIKE %s OR p.description ILIKE %s
                GROUP BY p.product_id, p.name, p.price, p.description
            """
            
            if sort_by == "price_asc":
                order_clause = " ORDER BY p.price ASC LIMIT 5"
            elif sort_by == "rating_desc":
                order_clause = " ORDER BY avg_rating DESC, p.price ASC LIMIT 5"
            else:
                order_clause = " ORDER BY p.product_id DESC LIMIT 5"
                
            cur.execute(base_query + order_clause, (f'%{search_query}%', f'%{search_query}%'))
            results = cur.fetchall()
            
            if not results:
                return {"status": "not_found", "message": f"Brak wyników dla: {search_query}."}
            
            products = [
                {
                    "id": r["product_id"], 
                    "name": r["name"], 
                    "price": float(r["price"]), 
                    "rating": float(r["avg_rating"]),
                    "description": r["description"][:150] if r["description"] else ""
                } 
                for r in results
            ]
            return {"status": "success", "products": products}
    except Exception as e:
        print(f"Błąd wyszukiwania: {e}")
        return {"status": "error", "message": "Błąd wyszukiwania w bazie."}
    finally:
        if conn:
            conn.close()