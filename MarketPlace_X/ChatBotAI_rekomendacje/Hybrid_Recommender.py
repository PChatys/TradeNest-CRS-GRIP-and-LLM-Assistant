import pandas as pd
import numpy as np
import networkx as nx
from datetime import timedelta
import psycopg2

from scipy.sparse import csr_matrix
from sklearn.decomposition import TruncatedSVD
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.preprocessing import MinMaxScaler
from sklearn.model_selection import train_test_split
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
    Hybrydowy Silnik Rekomendacyjny (Wersja API)
    """
    def __init__(self, weights=(0.3, 0.3, 0.2, 0.2)):
        self.weights = weights
        
        self.train_data = None
        self.test_data = None
        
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
        print("1. Łączenie z bazą danych i wczytywanie danych...")
        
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

        print("2. Analiza bestsellerów...")
        orders['created_at'] = pd.to_datetime(orders['created_at'])
        cutoff_date = orders['created_at'].max() - timedelta(days=30)
        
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

        self.train_data, self.test_data = train_test_split(grouped, test_size=test_size, random_state=42)

        print("3. Budowanie profili i modeli bazowych...")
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

    def get_api_recommendations(self, user_id, top_n=10):
        """Zwraca listę rekomendacji dla API/Frontend."""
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