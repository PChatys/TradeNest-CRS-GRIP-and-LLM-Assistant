import pandas as pd
import numpy as np
import os
import networkx as nx
import matplotlib.pyplot as plt
from matplotlib.lines import Line2D
from datetime import timedelta
from tqdm import tqdm
import psycopg2

from scipy.sparse import csr_matrix
from sklearn.decomposition import TruncatedSVD
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.preprocessing import MinMaxScaler
from sklearn.model_selection import train_test_split
from sklearn.metrics import mean_squared_error, mean_absolute_error
import warnings

warnings.filterwarnings('ignore', category=UserWarning)

DB_HOST = "127.0.0.1"
DB_PORT = "5433"
DB_NAME = "s49012"
DB_USER = "s49012"
DB_PASS = "6Gs4Ps6We5Qq"
DB_SCHEMA = "MarketPlace_X"

class HybridRecommender:
    """
    Hybrydowy Silnik Rekomendacyjny (Wersja Rozszerzona):
    1. Pamięć lokalna (Item-Based CF)
    2. Wzorce ukryte (SVD)
    3. Kontekst kategoryczny (Graf / PageRank)
    4. PROFILOWANIE (Cena i Stan produktu - Content-Based)
    5. Popularność (Bestsellery jako ochrona przed zimnym startem)
    """

    def __init__(self, data_dir='csv_exports3', weights=(0.3, 0.3, 0.2, 0.2)):
        self.data_dir = data_dir
        self.weights = weights
        
        self.train_data = None
        self.test_data = None
        
        # Macierze i modele
        self.user_item_matrix = None
        self.item_user_matrix = None
        self.svd_user_factors = None
        self.svd_item_factors = None
        self.G = nx.Graph()
        
        self.product_names = {}
        self.product_info = {}
        self.user_profiles = {}
        self.trending_products = []
        
        self.user_map = {}
        self.user_rev_map = {}
        self.prod_map = {}
        self.prod_rev_map = {}

    def load_and_prepare_data(self, test_size=0.2):
        print("1. Łączenie z bazą danych (psycopg2) i wczytywanie sygnałów...")
        
        conn = None
        try:
            conn = psycopg2.connect(
                host=DB_HOST,
                port=DB_PORT,
                database=DB_NAME,
                user=DB_USER,
                password=DB_PASS,
                options=f'-c search_path={DB_SCHEMA}'
            )
            
            products = pd.read_sql(f'SELECT product_id, name, price, condition, category_id FROM "{DB_SCHEMA}".Products', conn)
            ratings = pd.read_sql(f'SELECT user_id, product_id, rating FROM "{DB_SCHEMA}".Products_rating', conn)
            favs = pd.read_sql(f'SELECT client_id, product_id FROM "{DB_SCHEMA}".Favorites', conn)
            clients = pd.read_sql(f'SELECT client_id, user_id FROM "{DB_SCHEMA}".Clients', conn)
            orders = pd.read_sql(f'SELECT order_id, user_id, created_at FROM "{DB_SCHEMA}".Details_order', conn)
            order_items = pd.read_sql(f'SELECT order_id, product_id, quantity FROM "{DB_SCHEMA}".List_order_items', conn)
            
        except Exception as e:
            print(f"Błąd połączenia z bazą danych: {e}")
            return
        finally:
            if conn:
                conn.close() 
                print("Połączenie z bazą zostało zamknięte.")

        self.product_names = pd.Series(products.name.values, index=products.product_id).to_dict()
        self.product_info = products.set_index('product_id')[['price', 'condition']].to_dict('index')

        interactions = []
        
        df_ratings = ratings[['user_id', 'product_id', 'rating']].rename(columns={'rating': 'weight'})
        interactions.append(df_ratings)
        
        fav_merged = favs.merge(clients, on='client_id')[['user_id', 'product_id']].copy()
        fav_merged['weight'] = 3.0
        interactions.append(fav_merged)
        
        purchases = order_items.merge(orders, on='order_id')[['user_id', 'product_id']].copy()
        purchases['weight'] = 5.0
        interactions.append(purchases)

        all_inter = pd.concat(interactions, ignore_index=True)
        grouped = all_inter.groupby(['user_id', 'product_id'])['weight'].sum().reset_index()

        print("2. Analiza bestsellerów (Ochrona przed Cold Start)...")
        orders['created_at'] = pd.to_datetime(orders['created_at'])
        latest_date = orders['created_at'].max()
        cutoff_date = latest_date - timedelta(days=30)
        
        recent_orders = orders[orders['created_at'] >= cutoff_date]
        recent_items = order_items.merge(recent_orders, on='order_id')
        trending = recent_items.groupby('product_id')['quantity'].sum().sort_values(ascending=False).head(10)
        self.trending_products = trending.index.tolist()

        unique_users = grouped['user_id'].unique()
        unique_products = grouped['product_id'].unique()

        self.user_map = {u: i for i, u in enumerate(unique_users)}
        self.user_rev_map = {i: u for i, u in enumerate(unique_users)}
        self.prod_map = {p: i for i, p in enumerate(unique_products)}
        self.prod_rev_map = {i: p for i, p in enumerate(unique_products)}

        grouped['u_idx'] = grouped['user_id'].map(self.user_map)
        grouped['p_idx'] = grouped['product_id'].map(self.prod_map)

        print(f"3. Podział danych (Test size: {test_size*100}%)...")
        self.train_data, self.test_data = train_test_split(grouped, test_size=test_size, random_state=42)

        print("4. Budowanie modeli bazowych i profilowanie klientów...")
        self._build_models(products)

    def _build_models(self, products):
        rows = self.train_data['u_idx'].values
        cols = self.train_data['p_idx'].values
        data = self.train_data['weight'].values
        
        shape = (len(self.user_map), len(self.prod_map))
        self.user_item_matrix = csr_matrix((data, (rows, cols)), shape=shape)
        self.item_user_matrix = self.user_item_matrix.T.tocsr()
        
        svd = TruncatedSVD(n_components=64, random_state=42)
        self.svd_user_factors = svd.fit_transform(self.user_item_matrix)
        self.svd_item_factors = svd.components_.T
        
        edges = {}
        for row in self.train_data.itertuples():
            pair = tuple(sorted([f"U_{row.user_id}", f"P_{row.product_id}"]))
            edges[pair] = edges.get(pair, 0) + row.weight

        for row in products.itertuples():
            pair = tuple(sorted([f"P_{row.product_id}", f"C_{row.category_id}"]))
            edges[pair] = edges.get(pair, 0) + 2.0

        self.G.add_weighted_edges_from([(u, v, w) for (u, v), w in edges.items()])
        
        self._build_user_profiles()

    def _build_user_profiles(self):
        """
        Analizuje historię każdego użytkownika i buduje jego cyfrowy profil:
        - Średnia cena i odchylenie standardowe (jak bardzo rozrzucone są jego wydatki).
        - Rozkład procentowy preferowanego stanu (np. 80% Nowy, 20% Używany).
        """
        for u_idx in range(len(self.user_map)):
            interacted_indices = self.user_item_matrix[u_idx].indices
            weights = self.user_item_matrix[u_idx].data
            
            if len(interacted_indices) == 0:
                continue
                
            prices = []
            conditions = {'Nowy': 0, 'Używany': 0, 'Powystawowy': 0}
            total_w = sum(weights)
            
            for p_idx, w in zip(interacted_indices, weights):
                p_id = self.prod_rev_map[p_idx]
                info = self.product_info.get(p_id, {'price': 0, 'condition': 'Nowy'})
                
                prices.append(info['price'])
                cond = info['condition']
                if cond in conditions:
                    conditions[cond] += w
                    
            for c in conditions:
                conditions[c] /= total_w
                
            mu = np.average(prices, weights=weights)
            sigma = np.sqrt(np.average((prices - mu)**2, weights=weights))
            
            if sigma < 1e-5: 
                sigma = (mu * 0.2) + 1 
                
            self.user_profiles[u_idx] = {'mu': mu, 'sigma': sigma, 'conditions': conditions}

    def _get_item_cf_scores(self, u_idx, interacted_indices):
        user_profile = self.user_item_matrix[u_idx].toarray().flatten()
        scores = np.zeros(len(self.prod_map))
        
        for p_idx in interacted_indices:
            weight = user_profile[p_idx]
            item_vec = self.item_user_matrix[p_idx]
            sims = cosine_similarity(item_vec, self.item_user_matrix).flatten()
            scores += sims * weight
        return scores

    def _get_svd_scores(self, u_idx):
        u_vector = self.svd_user_factors[u_idx]
        return np.dot(self.svd_item_factors, u_vector)

    def _get_graph_scores(self, user_id):
        target_node = f"U_{user_id}"
        if target_node not in self.G:
            return np.zeros(len(self.prod_map))
            
        pers = {node: 0 for node in self.G.nodes()}
        pers[target_node] = 1.0
        ppr = nx.pagerank(self.G, alpha=0.85, personalization=pers, weight='weight')
        
        scores = np.zeros(len(self.prod_map))
        for p_id, p_idx in self.prod_map.items():
            scores[p_idx] = ppr.get(f"P_{p_id}", 0.0)
        return scores

    def _get_profile_scores(self, u_idx):
        """ NOWE: Ocenia produkty na podstawie historii budżetu i stanu wg. Krzywej Gaussa. """
        scores = np.zeros(len(self.prod_map))
        if u_idx not in self.user_profiles:
            return scores
            
        prof = self.user_profiles[u_idx]
        mu, sigma, cond_prefs = prof['mu'], prof['sigma'], prof['conditions']
        
        for p_idx in range(len(self.prod_map)):
            p_id = self.prod_rev_map[p_idx]
            info = self.product_info.get(p_id, {'price': 0, 'condition': 'Nowy'})
            
            c_score = cond_prefs.get(info['condition'], 0.0)
            
            p_price = info['price']
            p_score = np.exp(-0.5 * ((p_price - mu) / sigma)**2)
            
            scores[p_idx] = (c_score * 0.5) + (p_score * 0.5)
            
        return scores

    def recommend(self, user_id, top_n=10):
        print(f"\n--- GENEROWANIE REKOMENDACJI HYBRYDOWYCH (USER: {user_id}) ---")
        
        if user_id not in self.user_map:
            print("(!) Wykryto Zimny Start. Brak historii użytkownika.")
            print("Prezentacja aktualnych bestsellerów sklepu:")
            for i, p_id in enumerate(self.trending_products[:top_n], 1):
                print(f"{i}. [ID: {p_id}] [Bestseller] {self.product_names.get(p_id, 'Nieznany')}")
            return
            
        u_idx = self.user_map[user_id]
        interacted_indices = self.user_item_matrix[u_idx].indices
        
        cf_scores = self._get_item_cf_scores(u_idx, interacted_indices)
        svd_scores = self._get_svd_scores(u_idx)
        graph_scores = self._get_graph_scores(user_id)
        prof_scores = self._get_profile_scores(u_idx) # NOWY ENGINE
        
        cf_scores[interacted_indices] = 0.0
        svd_scores[interacted_indices] = -np.inf
        graph_scores[interacted_indices] = 0.0
        prof_scores[interacted_indices] = 0.0
        
        scaler = MinMaxScaler()
        cf_norm = scaler.fit_transform(cf_scores.reshape(-1, 1)).flatten()
        
        svd_clean = np.where(svd_scores == -np.inf, 0, svd_scores)
        svd_norm = scaler.fit_transform(svd_clean.reshape(-1, 1)).flatten()
        svd_norm[interacted_indices] = 0.0 
        
        graph_norm = scaler.fit_transform(graph_scores.reshape(-1, 1)).flatten()
        prof_norm = prof_scores
        
        w_cf, w_svd, w_graph, w_prof = self.weights
        final_scores = (cf_norm * w_cf) + (svd_norm * w_svd) + (graph_norm * w_graph) + (prof_norm * w_prof)
        
        top_indices = np.argsort(final_scores)[::-1][:top_n]

        num_candidates = max(top_n * 3, 40) 
        candidate_indices = np.argsort(final_scores)[::-1][:num_candidates]
        
        plot_data = []
        recommended_ids = []
        candidate_ids = []

        for rank, idx in enumerate(top_indices, 1):
            p_id = self.prod_rev_map[idx]
            name = self.product_names.get(p_id, 'Nieznany')
            score = final_scores[idx]
            
            tot_sub = (cf_norm[idx]*w_cf) + (svd_norm[idx]*w_svd) + (graph_norm[idx]*w_graph) + (prof_norm[idx]*w_prof)
            if tot_sub > 0:
                p_cf = (cf_norm[idx]*w_cf) / tot_sub
                p_svd = (svd_norm[idx]*w_svd) / tot_sub
                p_gr = (graph_norm[idx]*w_graph) / tot_sub
                p_pr = (prof_norm[idx]*w_prof) / tot_sub
            else:
                p_cf, p_svd, p_gr, p_pr = 0, 0, 0, 0
                
            plot_data.append((p_id, p_cf, p_svd, p_gr, p_pr, score))
            recommended_ids.append(p_id)
            print(f"{rank}. [ID: {p_id}] {name} | Moc: {score:.3f} | CF: {p_cf*100:.0f}%, SVD: {p_svd*100:.0f}%, Graf: {p_gr*100:.0f}%, Historia: {p_pr*100:.0f}%")
            
        for idx in candidate_indices:
            p_id = self.prod_rev_map[idx]
            if p_id not in recommended_ids:
                candidate_ids.append(p_id)


    def get_api_recommendations(self, user_id, top_n=10):
        """Metoda dedykowana dla API - zwraca listę słowników zamiast rysować wykresy."""
        if user_id not in self.user_map:
            return [{"product_id": int(pid), "name": self.product_names.get(pid, "Nieznany"), "score": 1.0} 
                    for pid in self.trending_products[:top_n]]
            
        u_idx = self.user_map[user_id]
        interacted_indices = self.user_item_matrix[u_idx].indices
        
        cf_scores = self._get_item_cf_scores(u_idx, interacted_indices)
        svd_scores = self._get_svd_scores(u_idx)
        graph_scores = self._get_graph_scores(user_id)
        prof_scores = self._get_profile_scores(u_idx)
        
        cf_scores[interacted_indices] = 0.0
        svd_scores[interacted_indices] = -np.inf
        graph_scores[interacted_indices] = 0.0
        prof_scores[interacted_indices] = 0.0
        
        scaler = MinMaxScaler()
        cf_norm = scaler.fit_transform(cf_scores.reshape(-1, 1)).flatten()
        svd_clean = np.where(svd_scores == -np.inf, 0, svd_scores)
        svd_norm = scaler.fit_transform(svd_clean.reshape(-1, 1)).flatten()
        svd_norm[interacted_indices] = 0.0 
        graph_norm = scaler.fit_transform(graph_scores.reshape(-1, 1)).flatten()
        
        w_cf, w_svd, w_graph, w_prof = self.weights
        final_scores = (cf_norm * w_cf) + (svd_norm * w_svd) + (graph_norm * w_graph) + (prof_scores * w_prof)
        
        top_indices = np.argsort(final_scores)[::-1][:top_n]
        
        results = []
        for idx in top_indices:
            p_id = self.prod_rev_map[idx]
            results.append({
                "product_id": int(p_id),
                "name": self.product_names.get(p_id, "Nieznany"),
                "score": round(float(final_scores[idx]), 4)
            })
            
        return results

    def evaluate(self, k=10, sample_size=200):
        print("\n--- EWALUACJA MODELU HYBRYDOWEGO ---")
        test_users = self.test_data['user_id'].unique()
        np.random.seed(42) 
        sampled_users = np.random.choice(test_users, size=min(sample_size, len(test_users)), replace=False)
        
        recalls, ndcgs = [], []
        actual_weights_all, predicted_weights_all = [], []
        
        max_train_weight = 5.0
        
        for u_id in tqdm(sampled_users, desc="Testowanie użytkowników", unit="klient"):
            if u_id not in self.user_map: continue
            
            u_idx = self.user_map[u_id]
            user_test_df = self.test_data[self.test_data['user_id'] == u_id]
            
            true_items = user_test_df['product_id'].values
            true_indices = [self.prod_map[p] for p in true_items if p in self.prod_map]
            true_weights = user_test_df['weight'].values
            
            if not true_indices: continue
                
            interacted = self.user_item_matrix[u_idx].indices
            cf_s = self._get_item_cf_scores(u_idx, interacted)
            svd_s = self._get_svd_scores(u_idx)
            gr_s = self._get_graph_scores(u_id)
            prof_s = self._get_profile_scores(u_idx)
            
            scaler = MinMaxScaler()
            cf_n = scaler.fit_transform(cf_s.reshape(-1, 1)).flatten()
            svd_n = scaler.fit_transform(np.where(svd_s == -np.inf, 0, svd_s).reshape(-1, 1)).flatten()
            gr_n = scaler.fit_transform(gr_s.reshape(-1, 1)).flatten()
            prof_n = prof_s
            
            final_scores = (cf_n * self.weights[0]) + (svd_n * self.weights[1]) + (gr_n * self.weights[2]) + (prof_n * self.weights[3])
            
            for t_idx, true_w in zip(true_indices, true_weights):
                pred_w = final_scores[t_idx] * max_train_weight
                actual_weights_all.append(true_w)
                predicted_weights_all.append(pred_w)
            
            final_scores[interacted] = -np.inf 
            top_k_idx = np.argsort(final_scores)[::-1][:k]
            
            hits = len(set(top_k_idx) & set(true_indices))
            recalls.append(hits / len(true_indices))
            
            dcg = sum([1.0 / np.log2(i + 2) for i, idx in enumerate(top_k_idx) if idx in true_indices])
            idcg = sum([1.0 / np.log2(i + 2) for i in range(min(len(true_indices), k))])
            ndcgs.append(dcg / idcg if idcg > 0 else 0)

        rmse = np.sqrt(mean_squared_error(actual_weights_all, predicted_weights_all)) if actual_weights_all else 0.0
        mae = mean_absolute_error(actual_weights_all, predicted_weights_all) if actual_weights_all else 0.0

        return rmse, mae, recalls, ndcgs

if __name__ == "__main__":
    hybrid = HybridRecommender(weights=(0.1, 0.5, 0.3, 0.1))
    
    hybrid.load_and_prepare_data()
    hybrid.evaluate(k=10)
    
    TEST_USER_ID = 14911 
    hybrid.recommend(user_id=TEST_USER_ID, top_n=10)