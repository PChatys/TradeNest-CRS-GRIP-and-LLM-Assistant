import pandas as pd

try:
    products_df = pd.read_csv('csv_exports3/products.csv')
    ratings_df = pd.read_csv('csv_exports3/products_rating.csv')

    num_products = len(products_df)
    num_ratings = len(ratings_df)

    print(f"Liczba produktów: {num_products}")
    print(f"Liczba opinii: {num_ratings}")

except FileNotFoundError as e:
    print(f"Błąd: Nie znaleziono pliku. {e}")
except Exception as e:
    print(f"Wystąpił błąd: {e}")