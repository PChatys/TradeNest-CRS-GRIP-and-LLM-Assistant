import pandas as pd
import numpy as np
import os
import networkx as nx
import matplotlib.pyplot as plt
from matplotlib.lines import Line2D
from datetime import timedelta
from tqdm import tqdm

from scipy.sparse import csr_matrix
from sklearn.decomposition import TruncatedSVD
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.preprocessing import MinMaxScaler
from sklearn.model_selection import train_test_split
from sklearn.metrics import mean_squared_error, mean_absolute_error

class HybridRecommender:
    """
    Hybrydowy Silnik Rekomendacyjny (Wersja Rozszerzona):
    1. Pamięć lokalna (Item-Based CF)
    2. Wzorce ukryte (SVD)
    3. Kontekst kategoryczny (Graf / PageRank)
    4. PROFILOWANIE (Cena i Stan produktu - Content-Based)
    5. Popularność (Bestsellery jako ochrona przed zimnym startem)
    """

    # Zaktualizacja wag:  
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
        
        # Słowniki informacyjne
        self.product_names = {}
        self.product_info = {} # Przechowuje ceny i stany
        self.user_profiles = {} # Przechowuje analizę historii (budżet, preferowany stan)
        self.trending_products = []
        
        # Mapowania
        self.user_map = {}
        self.user_rev_map = {}
        self.prod_map = {}
        self.prod_rev_map = {}

    def load_and_prepare_data(self, test_size=0.2):
        print("1. Wczytywanie sygnałów i cech produktów z bazy danych...")
        products = pd.read_csv(os.path.join(self.data_dir, 'products.csv'))
        ratings = pd.read_csv(os.path.join(self.data_dir, 'products_rating.csv'))
        favs = pd.read_csv(os.path.join(self.data_dir, 'favorites.csv'))
        clients = pd.read_csv(os.path.join(self.data_dir, 'clients.csv'))
        orders = pd.read_csv(os.path.join(self.data_dir, 'details_order.csv'))
        order_items = pd.read_csv(os.path.join(self.data_dir, 'list_order_items.csv'))

        self.product_names = pd.Series(products.name.values, index=products.product_id).to_dict()
        
        # Zapisujemy cechy produktów do pamięci podręcznej
        self.product_info = products.set_index('product_id')[['price', 'condition']].to_dict('index')

        # --- SYGNAŁY ---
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

        # --- ZIMNY START ---
        print("2. Analiza bestsellerów (Ochrona przed Cold Start)...")
        orders['created_at'] = pd.to_datetime(orders['created_at'])
        latest_date = orders['created_at'].max()
        cutoff_date = latest_date - timedelta(days=30)
        
        recent_orders = orders[orders['created_at'] >= cutoff_date]
        recent_items = order_items.merge(recent_orders, on='order_id')
        trending = recent_items.groupby('product_id')['quantity'].sum().sort_values(ascending=False).head(10)
        self.trending_products = trending.index.tolist()

        # --- MAPOWANIE ---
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
      # CSR Matrix dla Item-CF i SVD
        rows = self.train_data['u_idx'].values
        cols = self.train_data['p_idx'].values
        data = self.train_data['weight'].values
        
        shape = (len(self.user_map), len(self.prod_map))
        self.user_item_matrix = csr_matrix((data, (rows, cols)), shape=shape)
        self.item_user_matrix = self.user_item_matrix.T.tocsr()
        
        # Trening SVD
        svd = TruncatedSVD(n_components=64, random_state=42)
        self.svd_user_factors = svd.fit_transform(self.user_item_matrix)
        self.svd_item_factors = svd.components_.T
        
        # Budowa Grafu (PageRank)
        edges = {}
        for row in self.train_data.itertuples():
            pair = tuple(sorted([f"U_{row.user_id}", f"P_{row.product_id}"]))
            edges[pair] = edges.get(pair, 0) + row.weight

        for row in products.itertuples():
            pair = tuple(sorted([f"P_{row.product_id}", f"C_{row.category_id}"]))
            edges[pair] = edges.get(pair, 0) + 2.0

        self.G.add_weighted_edges_from([(u, v, w) for (u, v), w in edges.items()])
        
        # Analiza i budowa profili (Ceny i Stan)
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
                    
            # Normalizacja preferencji stanu do 1.0 (100%)
            for c in conditions:
                conditions[c] /= total_w
                
            # Wyliczanie średniej i odchylenia standardowego dla historii wydatków
            mu = np.average(prices, weights=weights)
            sigma = np.sqrt(np.average((prices - mu)**2, weights=weights))
            
            # Zapobiegamy dzieleniu przez zero, gdy ktoś kupił przedmioty w tej samej cenie
            if sigma < 1e-5: 
                sigma = (mu * 0.2) + 1 
                
            self.user_profiles[u_idx] = {'mu': mu, 'sigma': sigma, 'conditions': conditions}

    # --- FUNKCJE SILNIKÓW ---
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
            
            # Dopasowanie stanu produktu
            c_score = cond_prefs.get(info['condition'], 0.0)
            
            # Dopasowanie ceny z użyciem funkcji Gaussa 
            p_price = info['price']
            p_score = np.exp(-0.5 * ((p_price - mu) / sigma)**2)
            
            # Łączymy analizę ceny (50%) i stanu (50%) w jedną ocenę
            scores[p_idx] = (c_score * 0.5) + (p_score * 0.5)
            
        return scores

    def recommend(self, user_id, top_n=10, show_graph=True):
        print(f"\n--- GENEROWANIE REKOMENDACJI HYBRYDOWYCH (USER: {user_id}) ---")
        
        if user_id not in self.user_map:
            print("(!) Wykryto Zimny Start. Brak historii użytkownika.")
            print("Prezentacja aktualnych bestsellerów sklepu:")
            for i, p_id in enumerate(self.trending_products[:top_n], 1):
                print(f"{i}. [ID: {p_id}] [Bestseller] {self.product_names.get(p_id, 'Nieznany')}")
            return
            
        u_idx = self.user_map[user_id]
        interacted_indices = self.user_item_matrix[u_idx].indices
        
        # Wyniki
        cf_scores = self._get_item_cf_scores(u_idx, interacted_indices)
        svd_scores = self._get_svd_scores(u_idx)
        graph_scores = self._get_graph_scores(user_id)
        prof_scores = self._get_profile_scores(u_idx) # NOWY ENGINE
        
        # Maskowanie
        cf_scores[interacted_indices] = 0.0
        svd_scores[interacted_indices] = -np.inf
        graph_scores[interacted_indices] = 0.0
        prof_scores[interacted_indices] = 0.0
        
        # Normalizacja
        scaler = MinMaxScaler()
        cf_norm = scaler.fit_transform(cf_scores.reshape(-1, 1)).flatten()
        
        svd_clean = np.where(svd_scores == -np.inf, 0, svd_scores)
        svd_norm = scaler.fit_transform(svd_clean.reshape(-1, 1)).flatten()
        svd_norm[interacted_indices] = 0.0 
        
        graph_norm = scaler.fit_transform(graph_scores.reshape(-1, 1)).flatten()
        prof_norm = prof_scores # Jest już w skali [0, 1] dzięki rozkładowi Gaussa i prawdopodobieństwom
        
        # BLENDING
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
            
            # Procentowy udział każdego silnika w decyzji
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
            
        # ID pozostałych kandydatów
        for idx in candidate_indices:
            p_id = self.prod_rev_map[idx]
            if p_id not in recommended_ids:
                candidate_ids.append(p_id)

        if show_graph and plot_data:
            self.visualize_hybrid_results(user_id, plot_data)
            self.visualize_network_graph(user_id, interacted_indices, recommended_ids, candidate_ids)

    def evaluate(self, k=10, sample_size=200):
        print("\n--- EWALUACJA MODELU HYBRYDOWEGO ---")
        test_users = self.test_data['user_id'].unique()
        np.random.seed(42) # ZAMROŻENIE LOSOWANIA potem trzeba zdjąć do generowania modelu finalnego
        sampled_users = np.random.choice(test_users, size=min(sample_size, len(test_users)), replace=False)
        
        recalls, ndcgs = [], []
        actual_weights_all, predicted_weights_all = [], []
        
        # Największa znana waga z setu treningowego 
        max_train_weight = 5.0
        
        # NOWE: tqdm - Estetyczny pasek postępu 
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
            
            # Skrypt oceny rankingu i klasyfikacji
            final_scores = (cf_n * self.weights[0]) + (svd_n * self.weights[1]) + (gr_n * self.weights[2]) + (prof_n * self.weights[3])
            
            # --- OBLICZANIE BŁĘDÓW (RMSE / MAE) ---
            for t_idx, true_w in zip(true_indices, true_weights):
                pred_w = final_scores[t_idx] * max_train_weight
                actual_weights_all.append(true_w)
                predicted_weights_all.append(pred_w)
            
            # --- OBLICZANIE RECALL I NDCG ---
            final_scores[interacted] = -np.inf 
            top_k_idx = np.argsort(final_scores)[::-1][:k]
            
            hits = len(set(top_k_idx) & set(true_indices))
            recalls.append(hits / len(true_indices))
            
            dcg = sum([1.0 / np.log2(i + 2) for i, idx in enumerate(top_k_idx) if idx in true_indices])
            idcg = sum([1.0 / np.log2(i + 2) for i in range(min(len(true_indices), k))])
            ndcgs.append(dcg / idcg if idcg > 0 else 0)

        # Wyliczanie metryk błędu
        rmse = np.sqrt(mean_squared_error(actual_weights_all, predicted_weights_all)) if actual_weights_all else 0.0
        mae = mean_absolute_error(actual_weights_all, predicted_weights_all) if actual_weights_all else 0.0

        print(f"\n Wyniki testu (Próbka {len(sampled_users)} użytkowników):")
        print(f" -> Recall@{k}: {np.mean(recalls):.4f}")
        print(f" -> NDCG@{k}:   {np.mean(ndcgs):.4f}")
        print(f" -> RMSE:      {rmse:.4f}")
        print(f" -> MAE:       {mae:.4f}")
        print("-" * 50)
        return rmse, mae, recalls, ndcgs

    def visualize_hybrid_results(self, user_id, plot_data):
        labels_ids = [f"P_{item[0]}" for item in plot_data][::-1]
        p_cf = [item[1] * item[5] for item in plot_data][::-1]
        p_svd = [item[2] * item[5] for item in plot_data][::-1]
        p_gr = [item[3] * item[5] for item in plot_data][::-1]
        p_pr = [item[4] * item[5] for item in plot_data][::-1]

        fig, ax = plt.subplots(figsize=(11, 7))
        
        ax.barh(labels_ids, p_cf, color='#2ecc71', label=f'CF - Tłum (Waga {self.weights[0]})')
        ax.barh(labels_ids, p_svd, left=p_cf, color='#3498db', label=f'SVD - Wzorce (Waga {self.weights[1]})')
        ax.barh(labels_ids, p_gr, left=np.array(p_cf)+np.array(p_svd), color='#f1c40f', label=f'Graf - Kontekst (Waga {self.weights[2]})')
        ax.barh(labels_ids, p_pr, left=np.array(p_cf)+np.array(p_svd)+np.array(p_gr), color='#9b59b6', label=f'Profil - Cena/Stan (Waga {self.weights[3]})')

        ax.set_xlabel('Sumaryczna Siła Rekomendacji (Znormalizowana)')
        ax.set_title(f'Analiza Hybrydowa dla Użytkownika U_{user_id}', pad=20)
        
        ax.legend(loc='upper right', bbox_to_anchor=(1.0, 0.4))
        plt.tight_layout()
        plt.show()

    def visualize_network_graph(self, user_id, interacted_indices, recommended_ids, candidate_ids):
        """Uporządkowany Wykres Sieciowy. Łączy rekomendacje z historią używając wektorów SVD."""
        print("Przygotowywanie wizualizacji obrazkowej (Network Graph)...")
        
        G_vis = nx.Graph()
        target_node = f"U_{user_id}"
        G_vis.add_node(target_node, type='user')
        
        # Ogranicznie do 12 produktów z historii
        interacted_p_ids = [self.prod_rev_map[idx] for idx in interacted_indices][:12]
        
        if not interacted_p_ids:
            print("Wykres sieciowy: Brak historii do narysowania powiązań.")
            return

        # Korzeń: Użytkownik -> Historia
        for p_id in interacted_p_ids:
            node_name = f"P_{p_id}"
            G_vis.add_node(node_name, type='interacted')
            G_vis.add_edge(target_node, node_name, weight=1.0, edge_type='history')
            
        interacted_indices_mapped = [self.prod_map[p] for p in interacted_p_ids]

        history_matrix_dense = self.svd_item_factors[interacted_indices_mapped]
        
        def add_recommendation_nodes(p_ids, node_type):
            if not p_ids: return
            p_indices = [self.prod_map[p] for p in p_ids]
            target_matrix_dense = self.svd_item_factors[p_indices]
            
            # Podobieństwo w przestrzeni ukrytej
            sim_matrix = cosine_similarity(target_matrix_dense, history_matrix_dense)
            
            for i, p_id in enumerate(p_ids):
                node_name = f"P_{p_id}"
                G_vis.add_node(node_name, type=node_type)
                
                # Podłączamy do najbardziej podobnego produktu z historii
                best_hist_idx = np.argmax(sim_matrix[i])
                best_sim = sim_matrix[i][best_hist_idx]
                
                # Normalizujemy wagi
                visual_weight = max(best_sim, 0.1) 
                
                best_hist_node = f"P_{interacted_p_ids[best_hist_idx]}"
                G_vis.add_edge(best_hist_node, node_name, weight=visual_weight, edge_type=node_type)

        add_recommendation_nodes(recommended_ids, 'recommended')
        add_recommendation_nodes(candidate_ids, 'candidate')

        # --- USTAWIENIA WIZUALNE ---
        fig, ax = plt.subplots(figsize=(15, 12))
        plt.subplots_adjust(bottom=0.15)
        
        layer_user = [target_node]
        layer_history = [n for n, d in G_vis.nodes(data=True) if d['type'] == 'interacted']
        layer_recs = [n for n, d in G_vis.nodes(data=True) if d['type'] == 'recommended']
        layer_cands = [n for n, d in G_vis.nodes(data=True) if d['type'] == 'candidate']
        
        shells = [layer for layer in [layer_user, layer_history, layer_recs, layer_cands] if layer]
        initial_pos = nx.shell_layout(G_vis, nlist=shells)
        
        pos = nx.spring_layout(G_vis, k=0.8, pos=initial_pos, iterations=200, seed=42)

        node_colors, node_sizes, edge_colors_node, line_widths = [], [], [], []

        for node, data in G_vis.nodes(data=True):
            if data['type'] == 'user':
                node_colors.append('#3498db'); node_sizes.append(1800); edge_colors_node.append('black'); line_widths.append(2.0)
            elif data['type'] == 'interacted':
                node_colors.append('#2ecc71'); node_sizes.append(900); edge_colors_node.append('black'); line_widths.append(1.5)
            elif data['type'] == 'recommended':
                node_colors.append('#f1c40f'); node_sizes.append(1400); edge_colors_node.append('#d35400'); line_widths.append(3.0)
            else: # candidate 
                node_colors.append('#ffeaa7'); node_sizes.append(400); edge_colors_node.append('gray'); line_widths.append(0.5)

        edges = G_vis.edges(data=True)
        
        hist_edges = [(u, v) for u, v, d in edges if d['edge_type'] == 'history']
        rec_edges = [(u, v) for u, v, d in edges if d['edge_type'] == 'recommended']
        cand_edges = [(u, v) for u, v, d in edges if d['edge_type'] == 'candidate']

        nx.draw_networkx_edges(G_vis, pos, edgelist=hist_edges, ax=ax, edge_color='gray', width=2.5)
        
        rec_weights = [0.5 + 3.0 * G_vis[u][v]['weight'] for u, v in rec_edges]
        nx.draw_networkx_edges(G_vis, pos, edgelist=rec_edges, ax=ax, edge_color='#e74c3c', width=rec_weights, alpha=0.8)
        
        cand_weights = [0.5 + 1.0 * G_vis[u][v]['weight'] for u, v in cand_edges]
        nx.draw_networkx_edges(G_vis, pos, edgelist=cand_edges, ax=ax, edge_color='#b2bec3', width=cand_weights, style='dashed', alpha=0.6)

        nx.draw_networkx_nodes(G_vis, pos, ax=ax, node_color=node_colors, node_size=node_sizes, 
                               edgecolors=edge_colors_node, linewidths=line_widths)
        
        main_labels = {node: node for node, data in G_vis.nodes(data=True) if data['type'] != 'candidate'}
        nx.draw_networkx_labels(G_vis, pos, labels=main_labels, font_size=9, font_weight="bold")

        cand_labels = {node: node for node, data in G_vis.nodes(data=True) if data['type'] == 'candidate'}
        nx.draw_networkx_labels(G_vis, pos, labels=cand_labels, font_size=6, font_color='#4b4b4b')

        legend_elements = [
            Line2D([0], [0], marker='o', color='w', label='Użytkownik', markerfacecolor='#3498db', markersize=14),
            Line2D([0], [0], marker='o', color='w', label='Historia (Kupione/Ocenione)', markerfacecolor='#2ecc71', markersize=12),
            Line2D([0], [0], marker='o', color='w', label='TOP Rekomendacje', markerfacecolor='#f1c40f', markeredgecolor='#d35400', markeredgewidth=3, markersize=14),
            Line2D([0], [0], marker='o', color='w', label='Kandydaci', markerfacecolor='#ffeaa7', markeredgecolor='gray', markersize=8),
            Line2D([0], [0], color='gray', lw=2.5, label='Faktyczna interakcja'),
            Line2D([0], [0], color='#e74c3c', lw=2, label='Podobieństwo (Ostateczny wybór)'),
            Line2D([0], [0], color='#b2bec3', lw=1, ls='dashed', label='Podobieństwo (Kandydat)')
        ]
        
        ax.legend(handles=legend_elements, loc='upper center', bbox_to_anchor=(0.5, -0.05), ncol=3, fontsize=10)
        plt.title(f"Drzewo Decyzyjne Rekomendacji dla Użytkownika {target_node}", fontsize=15, pad=20)
        plt.axis("off")
        plt.show()

# ==========================================
# WYWOŁANIE PROGRAMU
# ==========================================
if __name__ == "__main__":
    # Inicjalizujemy: (ItemCF, SVD, Graph, Profile/History)
    hybrid = HybridRecommender(weights=(0.1, 0.5, 0.3, 0.1))
    
    hybrid.load_and_prepare_data()
    hybrid.evaluate(k=10)
    
    TEST_USER_ID = 14911 
    hybrid.recommend(user_id=TEST_USER_ID, top_n=10)