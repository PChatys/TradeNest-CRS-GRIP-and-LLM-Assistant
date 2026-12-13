import pandas as pd
import numpy as np
import os
import random
import matplotlib.pyplot as plt
import matplotlib.cm as cm
from matplotlib.lines import Line2D
import networkx as nx

import scipy.sparse as sp
import torch
import torch.nn as nn
import torch.optim as optim
from sklearn.model_selection import train_test_split
from sklearn.metrics.pairwise import cosine_similarity

# ==========================================
# 0. KONFIGURACJA / HIPERPARAMETRY DO EDYCJI
# ==========================================
CONFIG = {
    # Parametry ogólne
    'data_dir': 'csv_exports3',
    'test_user_id': 14911,     # ID użytkownika do testowej wizualizacji
    'top_n_recs': 10,          # Liczba rekomendacji do wygenerowania
    
    # Parametry architektury LightGCN
    'emb_size': 64,           # Rozmiar przestrzeni ukrytej (zwykle 32, 64, 128)
    'layers': 3,              # Liczba warstw propagacji grafowej 
    
    # Parametry uczenia (Trening)
    'epochs': 1000,#300             # Liczba epok 
    'batch_size': 2048,       # Rozmiar paczki 
    'lr': 0.001,               # Współczynnik uczenia (Learning Rate) 
    'test_size': 0.2,         # Proporcja podziału na zbiór treningowy/testowy (20%)
    
    # Wagi siły sygnałów 
    'weight_rating': 1.0,     # Mnożnik za samą ocenę
    'weight_favorite': 3.0,   # Waga za dodanie do ulubionych 
    'weight_purchase': 5.0,    # Waga za zakup

    # Parametry ewaluacji (Testowania)
    'eval_k': 10,             # Wartość 'K' dla Recall@K i NDCG@K 
    'eval_sample_size': 2000, # Rozmiar próbki testowej dla przyspieszenia obliczeń
}

# ==========================================
# 1. DEFINICJA SIECI NEURONOWEJ (PyTorch)
# ==========================================
class LightGCNModel(nn.Module):
    def __init__(self, num_users, num_items, emb_size, layers):
        super(LightGCNModel, self).__init__()
        self.num_users = num_users
        self.num_items = num_items
        self.emb_size = emb_size
        self.layers = layers
        
        # Inicjalizacja wektorów ukrytych (embeddingów)
        self.embedding = nn.Embedding(num_users + num_items, emb_size)
        nn.init.normal_(self.embedding.weight, std=0.1)

    def forward(self, adj_matrix):
        embs = self.embedding.weight
        all_embs = [embs]
        
        # Propagacja w grafie
        for _ in range(self.layers):
            embs = torch.sparse.mm(adj_matrix, embs)
            all_embs.append(embs)
            
        all_embs = torch.stack(all_embs, dim=1)
        light_out = torch.mean(all_embs, dim=1)
        
        users_emb, items_emb = torch.split(light_out, [self.num_users, self.num_items])
        return users_emb, items_emb

# ==========================================
# 2. GŁÓWNA KLASA SILNIKA REKOMENDACYJNEGO
# ==========================================
class LightGCNRecommender:
    def __init__(self, config):
        self.cfg = config
        self.device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
        print(f"--- Inicjalizacja LightGCN na urządzeniu: {self.device} ---")
        
        self.num_users = 0
        self.num_items = 0
        self.norm_adj_matrix = None
        self.model = None
        self.all_interactions = None 
        
        self.user_id_to_index, self.index_to_user_id = {}, {}
        self.product_id_to_index, self.index_to_product_id = {}, {}
        self.product_names, self.user_pos_dict = {}, {}

    # --- ETAP 1: ŁADOWANIE I PRZYGOTOWANIE DANYCH ---
    def load_and_prepare_data(self):
        print("1. Wczytywanie danych z plików CSV...")
        products = pd.read_csv(os.path.join(self.cfg['data_dir'], 'products.csv'))
        ratings = pd.read_csv(os.path.join(self.cfg['data_dir'], 'products_rating.csv'))
        favorites = pd.read_csv(os.path.join(self.cfg['data_dir'], 'favorites.csv'))
        clients = pd.read_csv(os.path.join(self.cfg['data_dir'], 'clients.csv'))
        orders = pd.read_csv(os.path.join(self.cfg['data_dir'], 'details_order.csv'))
        order_items = pd.read_csv(os.path.join(self.cfg['data_dir'], 'list_order_items.csv'))

        self.product_names = pd.Series(products.name.values, index=products.product_id).to_dict()

        print("2. Łączenie sygnałów (oceny, ulubione, zakupy)...")
        interactions = []
        
        # Oceny
        df_ratings = ratings[['user_id', 'product_id', 'rating']].rename(columns={'rating': 'weight'})
        df_ratings['weight'] = df_ratings['weight'] * self.cfg['weight_rating']
        interactions.append(df_ratings)
        
        # Ulubione
        fav_df = favorites.merge(clients, on='client_id')[['user_id', 'product_id']].copy()
        fav_df['weight'] = self.cfg['weight_favorite']
        interactions.append(fav_df)
        
        # Zakupy
        purch_df = order_items.merge(orders, on='order_id')[['user_id', 'product_id']].copy()
        purch_df['weight'] = self.cfg['weight_purchase']
        interactions.append(purch_df)

        self.all_interactions = pd.concat(interactions, ignore_index=True)
        grouped_interactions = self.all_interactions.groupby(['user_id', 'product_id'])['weight'].sum().reset_index()

        print("3. Mapowanie ID...")
        unique_users = grouped_interactions['user_id'].unique()
        unique_products = grouped_interactions['product_id'].unique()

        self.num_users = len(unique_users)
        self.num_items = len(unique_products)

        self.user_id_to_index = {u_id: idx for idx, u_id in enumerate(unique_users)}
        self.index_to_user_id = {idx: u_id for idx, u_id in enumerate(unique_users)}
        self.product_id_to_index = {p_id: idx for idx, p_id in enumerate(unique_products)}
        self.index_to_product_id = {idx: p_id for idx, p_id in enumerate(unique_products)}

        grouped_interactions['user_idx'] = grouped_interactions['user_id'].map(self.user_id_to_index)
        grouped_interactions['product_idx'] = grouped_interactions['product_id'].map(self.product_id_to_index)

        print(f"4. Dzielenie na zbiór treningowy i testowy...")
        train_data, self.test_data = train_test_split(
            grouped_interactions, 
            test_size=self.cfg['test_size'], 
            random_state=42
        )

        self.user_pos_dict = train_data.groupby('user_idx')['product_idx'].apply(set).to_dict()

        print("5. Tworzenie Znormalizowanej Macierzy Sąsiedztwa...")
        user_indices = train_data['user_idx'].values
        item_indices = train_data['product_idx'].values
        self._create_normalized_adj(user_indices, item_indices)

    def _create_normalized_adj(self, user_indices, item_indices):
        R = sp.coo_matrix((np.ones(len(user_indices)), (user_indices, item_indices)), 
                          shape=(self.num_users, self.num_items))
        
        adj_mat = sp.bmat([[None, R], [R.T, None]], format='coo')
        
        rowsum = np.array(adj_mat.sum(axis=1))
        d_inv_sqrt = np.power(rowsum, -0.5).flatten()
        d_inv_sqrt[np.isinf(d_inv_sqrt)] = 0.
        
        d_mat_inv_sqrt = sp.diags(d_inv_sqrt)
        norm_adj = d_mat_inv_sqrt.dot(adj_mat).dot(d_mat_inv_sqrt).tocoo()
        
        indices = torch.LongTensor(np.vstack((norm_adj.row, norm_adj.col)))
        values = torch.FloatTensor(norm_adj.data)
        shape = torch.Size(norm_adj.shape)
        
        self.norm_adj_matrix = torch.sparse_coo_tensor(indices, values, shape).to(self.device)
        print(f"   -> Macierz gotowa i przeniesiona do pamięci: {self.norm_adj_matrix.shape}")

    # --- ETAP 1.5: WIZUALIZACJA DANYCH WEJŚCIOWYCH (DO OBRONY) ---
    def plot_data_distribution(self):
        """Generuje wykres długiego ogona (Long Tail) dla interakcji z produktami."""
        if self.all_interactions is None:
            return
            
        print("\nGenerowanie wykresu rozkładu popularności produktów...")
        item_counts = self.all_interactions['product_id'].value_counts().values
        
        plt.figure(figsize=(10, 5))
        plt.plot(range(len(item_counts)), item_counts, color='#8e44ad', linewidth=2)
        plt.fill_between(range(len(item_counts)), item_counts, color='#8e44ad', alpha=0.3)
        plt.title('Rozkład Popularności Produktów (Zjawisko Długiego Ogona)', fontsize=14, pad=15)
        plt.xlabel('Produkty posortowane według popularności (Katalog)', fontsize=12)
        plt.ylabel('Liczba interakcji', fontsize=12)
        plt.grid(True, linestyle='--', alpha=0.6)
        plt.tight_layout()
        plt.show()

    # --- ETAP 2: TRENING ---
    def bpr_loss(self, users, pos_items, neg_items):
        users_emb, items_emb = self.model(self.norm_adj_matrix)
        
        u_emb = users_emb[users]
        pos_emb = items_emb[pos_items]
        neg_emb = items_emb[neg_items]
        
        pos_scores = torch.sum(u_emb * pos_emb, dim=1)
        neg_scores = torch.sum(u_emb * neg_emb, dim=1)
        
        loss = -torch.mean(torch.nn.functional.logsigmoid(pos_scores - neg_scores))
        reg_loss = (1/2) * (u_emb.norm(2).pow(2) + pos_emb.norm(2).pow(2) + neg_emb.norm(2).pow(2)) / float(len(users))
        
        return loss + 1e-4 * reg_loss

    def get_training_batch(self):
        batch_size = self.cfg['batch_size']
        users, pos_items, neg_items = [], [], []
        sampled_users = np.random.choice(list(self.user_pos_dict.keys()), batch_size)
        
        for u in sampled_users:
            users.append(u)
            pos_items.append(random.choice(list(self.user_pos_dict[u])))
            
            while True:
                neg_item = random.randint(0, self.num_items - 1)
                if neg_item not in self.user_pos_dict[u]:
                    neg_items.append(neg_item)
                    break
                    
        return torch.tensor(users), torch.tensor(pos_items), torch.tensor(neg_items)

    def train_and_plot(self):
        print("\n--- Rozpoczęcie Treningu Sieci LightGCN ---")
        self.model = LightGCNModel(
            self.num_users, self.num_items, 
            self.cfg['emb_size'], self.cfg['layers']
        ).to(self.device)
        
        optimizer = optim.Adam(self.model.parameters(), lr=self.cfg['lr'])
        self.model.train()
        loss_history = []
        
        epochs = self.cfg['epochs']
        for epoch in range(epochs):
            users, pos_items, neg_items = self.get_training_batch()
            
            users = users.to(self.device)
            pos_items = pos_items.to(self.device)
            neg_items = neg_items.to(self.device)
            
            optimizer.zero_grad()
            loss = self.bpr_loss(users, pos_items, neg_items)
            
            loss.backward()
            optimizer.step()
            loss_history.append(loss.item())
            
            if (epoch + 1) % 10 == 0 or epoch == 0:
                print(f"Epoka [{epoch+1:03d}/{epochs}] | BPR Loss: {loss.item():.4f}")
                
        print("Trening zakończony pomyślnie!")
        self._plot_loss_curve(loss_history)

    def _plot_loss_curve(self, loss_history):
        plt.figure(figsize=(10, 5))
        plt.plot(range(1, len(loss_history) + 1), loss_history, color='#e74c3c', linewidth=2)
        plt.title('Krzywa Uczenia się Modelu LightGCN (Funkcja Straty BPR)', fontsize=14, pad=15)
        plt.xlabel('Epoka (Iteracja)', fontsize=12)
        plt.ylabel('Wartość Błędu (BPR Loss)', fontsize=12)
        plt.grid(True, linestyle='--', alpha=0.6)
        plt.tight_layout()
        plt.show()

    # --- ETAP 3: REKOMENDACJE I WIZUALIZACJA ---
    def visualize_embedding_graph(self, user_id, interacted_indices, recommended_indices, items_emb):
        print("\nPrzygotowywanie wizualizacji grafowej (Reprezentacja w Przestrzeni Ukrytej)...")
        all_nodes_indices = list(interacted_indices) + list(recommended_indices)
        subset_embs = items_emb[all_nodes_indices].cpu().numpy()
        sim_matrix = cosine_similarity(subset_embs)

        G = nx.Graph()
        
        
        for i, internal_idx in enumerate(all_nodes_indices):
            real_id = self.index_to_product_id[internal_idx]
            node_name = f"P_{real_id}"
            node_type = 'interacted' if internal_idx in interacted_indices else 'recommended'
            G.add_node(node_name, type=node_type, internal_id=internal_idx)

        for i in range(len(all_nodes_indices)):
            for j in range(i + 1, len(all_nodes_indices)):
                similarity_score = sim_matrix[i, j]
                if similarity_score > 0.15:
                    node_i = f"P_{self.index_to_product_id[all_nodes_indices[i]]}"
                    node_j = f"P_{self.index_to_product_id[all_nodes_indices[j]]}"
                    G.add_edge(node_i, node_j, weight=similarity_score)

        #Zabezpieczenie przed "samotnymi" węzłami 
        for i, internal_idx in enumerate(all_nodes_indices):
            node_i = f"P_{self.index_to_product_id[internal_idx]}"
            if G.degree(node_i) == 0:
                # Szukamy wektora o najwyższym podobieństwie dla tego odizolowanego węzła
                sims = sim_matrix[i].copy()
                sims[i] = -1  # Ignorujemy podobieństwo do samego siebie
                best_j = np.argmax(sims)
                best_sim = sims[best_j]
                
                node_j = f"P_{self.index_to_product_id[all_nodes_indices[best_j]]}"
                G.add_edge(node_i, node_j, weight=best_sim)

        if G.number_of_nodes() == 0:
            print("Graf jest pusty. Brak wystarczających danych do rysowania.")
            return

        fig, ax = plt.subplots(figsize=(14, 11)) 
        plt.subplots_adjust(bottom=0.20) 
        
        node_colors, node_sizes = [], []
        for node, data in G.nodes(data=True):
            if data['type'] == 'interacted':
                node_colors.append('#2ecc71') 
                node_sizes.append(800) 
            else:
                node_colors.append('#f1c40f') 
                node_sizes.append(1200) 

        edges = G.edges(data=True)
        weights = [data['weight'] for u, v, data in edges]

        edge_colors, edge_widths = [], []
        if len(weights) > 0:
            max_w, min_w = max(weights), min(weights)
            for w in weights:
                normalized_w = (w - min_w) / (max_w - min_w + 1e-9) 
                if normalized_w > 0.7:
                    edge_colors.append('#c0392b') 
                    edge_widths.append(2.5 + 2.5 * normalized_w)
                else:
                    edge_colors.append('#3498db') 
                    edge_widths.append(0.5 + 1.5 * normalized_w)
        else:
            edge_colors, edge_widths = ['gray'], [1]

        pos = nx.spring_layout(G, seed=42, k=2.5, iterations=100) 
        
        nx.draw_networkx_edges(G, pos, ax=ax, edge_color=edge_colors, width=edge_widths, alpha=0.7)
        nx.draw_networkx_nodes(G, pos, ax=ax, node_color=node_colors, node_size=node_sizes, edgecolors="black", linewidths=1.5)
        
        labels = {node: node for node in G.nodes()}
        nx.draw_networkx_labels(G, pos, labels=labels, font_size=8, font_weight="bold", font_color="black")

        legend_elements = [
            Line2D([0], [0], marker='o', color='w', label='Produkty z historii klienta (Wejście)', markerfacecolor='#2ecc71', markeredgecolor='black', markersize=10),
            Line2D([0], [0], marker='o', color='w', label='Wygenerowane Rekomendacje (Wyjście)', markerfacecolor='#f1c40f', markeredgecolor='black', markersize=12),
            Line2D([0], [0], color=cm.Reds(0.9), lw=3, label='Wysokie podobieństwo wektorowe'),
            Line2D([0], [0], color='#3498db', lw=1, label='Standardowe podobieństwo w przestrzeni ukrytej')
        ]

        ax.legend(handles=legend_elements, loc='upper center', bbox_to_anchor=(0.5, -0.05),
                  fancybox=True, shadow=True, ncol=1, fontsize=10, title="WIZUALIZACJA PRZESTRZENI UKRYTEJ LIGHTGCN", title_fontsize=12)

        plt.title(f"Graf Powiązań Semantycznych dla Użytkownika ID: {user_id}", fontsize=14, pad=20)
        plt.axis("off")
        plt.show()



    def recommend(self):
        user_id = self.cfg['test_user_id']
        top_n = self.cfg['top_n_recs']
        
        if user_id not in self.user_id_to_index:
            print(f"Błąd: Użytkownik {user_id} nie posiada żadnych interakcji (Problem Zimnego Startu).")
            return

        print(f"\nGenerowanie TOP {top_n} rekomendacji dla użytkownika: {user_id}...")
        self.model.eval()
        
        with torch.no_grad():
            user_idx = self.user_id_to_index[user_id]
            users_emb, items_emb = self.model(self.norm_adj_matrix)
            
            u_emb = users_emb[user_idx]
            scores = torch.matmul(u_emb, items_emb.T)
            
            interacted_items = []
            if user_idx in self.user_pos_dict:
                interacted_items = list(self.user_pos_dict[user_idx])
                scores[interacted_items] = -float('inf') 
                
            top_scores, top_indices = torch.topk(scores, top_n)
            
            top_indices_np = top_indices.cpu().numpy()
            top_scores_np = top_scores.cpu().numpy()

            for rank, (item_idx, score) in enumerate(zip(top_indices_np, top_scores_np), start=1):
                real_product_id = self.index_to_product_id[item_idx]
                prod_name = self.product_names.get(real_product_id, "Nieznany produkt")
                print(f"{rank}. [ID: {real_product_id}] {prod_name} (Siła sygnału: {score:.4f})")
            print("-" * 50)
            
            top_interacted = interacted_items[:15]
            self.visualize_embedding_graph(user_id, top_interacted, top_indices_np, items_emb)
    # --- ETAP 2.5: EWALUACJA (METRYKI) ---
    def evaluate(self, sample_size=200):
        print("\n--- Rozpoczęcie Ewaluacji Modelu na zbiorze testowym ---")
        self.model.eval()
        k = self.cfg['eval_k']
        
        # # Pobranie próbki testowej 
        # if len(self.test_data) > self.cfg['eval_sample_size']:
        #     sample_test = self.test_data.sample(self.cfg['eval_sample_size'], random_state=42)
        # else:
        #     sample_test = self.test_data


        # Pobieramy unikalnych użytkowników
        test_users = self.test_data['user_idx'].unique()
        np.random.seed(42)
        
        
        sampled_users = np.random.choice(test_users, size=min(sample_size, len(test_users)), replace=False)
        sample_test = self.test_data[self.test_data['user_idx'].isin(sampled_users)]

            
        with torch.no_grad():
            users_emb, items_emb = self.model(self.norm_adj_matrix)
            
            # --- 1. Obliczanie RMSE i MAE ---
            y_true = torch.tensor(sample_test['weight'].values, dtype=torch.float32).to(self.device)
            user_indices = torch.tensor(sample_test['user_idx'].values).to(self.device)
            item_indices = torch.tensor(sample_test['product_idx'].values).to(self.device)
            
            u_e = users_emb[user_indices]
            i_e = items_emb[item_indices]
            
           
            raw_predictions = torch.sum(u_e * i_e, dim=1)
            # Normalizacja Min-Max do zakresu 0-5
            p_min, p_max = raw_predictions.min(), raw_predictions.max()
            predictions = 5.0 * (raw_predictions - p_min) / (p_max - p_min + 1e-9)

            
            mse = torch.mean((predictions - y_true)**2)
            rmse = torch.sqrt(mse).item()
            mae = torch.mean(torch.abs(predictions - y_true)).item()
            
            # --- 2. Obliczanie Recall@K i NDCG@K ---
            # Grupujemy testowe interakcje per użytkownik
            test_user_items = sample_test.groupby('user_idx')['product_idx'].apply(set).to_dict()
            
            recalls = []
            ndcgs = []
            
            for u_idx, true_items in test_user_items.items():
                if u_idx not in self.user_pos_dict: # Pomijamy użytkowników bez historii w treningu (Cold Start)
                    continue
                    
                u_emb_single = users_emb[u_idx]
                scores = torch.matmul(u_emb_single, items_emb.T)
                
                # Maskujemy produkty, które użytkownik już widział w zbiorze treningowym
                train_items = list(self.user_pos_dict.get(u_idx, []))
                scores[train_items] = -float('inf')
                
                _, top_indices = torch.topk(scores, k)
                top_indices = top_indices.cpu().numpy()
                
                # RECALL
                hits = len(set(top_indices) & true_items)
                recalls.append(hits / len(true_items))
                
                # NDCG
                dcg = 0
                idcg = sum([1.0 / np.log2(i + 2) for i in range(min(len(true_items), k))])
                for i, item in enumerate(top_indices):
                    if item in true_items:
                        dcg += 1.0 / np.log2(i + 2)
                ndcgs.append(dcg / idcg if idcg > 0 else 0)
                
            avg_recall = np.mean(recalls) if recalls else 0
            avg_ndcg = np.mean(ndcgs) if ndcgs else 0

        # Wypisanie wyników w wymaganym formacie
        print(f"Wyniki testu (Próbka {len(sample_test)} interakcji):")
        print(f" -> RMSE: {rmse:.4f}")
        print(f" -> MAE:  {mae:.4f}")
        print(f" -> Recall@{k}: {avg_recall:.4f}")
        print(f" -> NDCG@{k}: {avg_ndcg:.4f}")
        print("-" * 50)
        return rmse, mae, avg_recall, avg_ndcg


# ==========================================
# 3. BLOK STARTOWY PROGRAMU
# ==========================================
if __name__ == "__main__":
    
    
    recommender = LightGCNRecommender(config=CONFIG)
    
    # 1. Wczytanie danych
    recommender.load_and_prepare_data()
    
    # WIZUALIZACJA 1: Wykres zjawiska "Długiego ogona"
    recommender.plot_data_distribution()
    
    # 2. Trening
    # WIZUALIZACJA 2: BPR Loss
    recommender.train_and_plot()
    

    recommender.evaluate()


    # 3. Rekomendacje
    # WIZUALIZACJA 3: Przestrzeń wektorowa grafu
    recommender.recommend()