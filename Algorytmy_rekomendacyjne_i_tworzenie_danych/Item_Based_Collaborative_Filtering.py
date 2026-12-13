import pandas as pd
import numpy as np
import os
import networkx as nx
import matplotlib.pyplot as plt
import matplotlib.cm as cm
import matplotlib.colors as mcolors
from matplotlib.lines import Line2D
from scipy.sparse import csr_matrix
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.model_selection import train_test_split
from sklearn.metrics import mean_squared_error
from scipy.sparse import csr_matrix
from sklearn.metrics.pairwise import cosine_similarity

class ItemBasedRecommender:
    """
    Klasa ItemBasedRecommender to silnik rekomendacyjny oparty na tzw. Collaborative Filtering.
    Jego zadaniem jest odnalezienie ukrytych wzorców w zachowaniu tłumu.
    
    Jeśli Produkt A i Produkt B są często kupowane lub oceniane przez tych samych 
    ludzi, algorytm uzna je za "bardzo podobne" do siebie. Gdy nowy klient kupi Produkt A, 
    system automatycznie poleci mu Produkt B.
    """

    def __init__(self, data_dir='csv_exports3'):
        self.data_dir = data_dir
        self.item_user_matrix = None
        
        self.train_data = None
        self.test_data = None
        
        self.user_id_to_index = {}
        self.index_to_user_id = {}
        
        self.product_id_to_index = {}
        self.index_to_product_id = {}
        
        self.product_names = {}

    def load_and_prepare_data(self, test_size=0.2):
        """
        Funkcja wczytuje dane i przygotowuje z nich jedną, gigantyczną "Macierz Rzadką".
        Wierszami w niej będą Produkty, kolumnami Użytkownicy, a wartościami - siła ich interakcji.
        """
        print("1. Wczytywanie danych o interakcjach z plików CSV...")
        
        products = pd.read_csv(os.path.join(self.data_dir, 'products.csv'))
        ratings = pd.read_csv(os.path.join(self.data_dir, 'products_rating.csv'))
        favorites = pd.read_csv(os.path.join(self.data_dir, 'favorites.csv'))
        clients = pd.read_csv(os.path.join(self.data_dir, 'clients.csv'))
        orders = pd.read_csv(os.path.join(self.data_dir, 'details_order.csv'))
        order_items = pd.read_csv(os.path.join(self.data_dir, 'list_order_items.csv'))

        self.product_names = pd.Series(products.name.values, index=products.product_id).to_dict()

        print("2. Normalizacja i łączenie sygnałów w jedną listę...")
        
        interactions = []

        ratings_df = ratings[['user_id', 'product_id', 'rating']].rename(columns={'rating': 'weight'})
        interactions.append(ratings_df)

        fav_merged = favorites.merge(clients, on='client_id')
        fav_df = fav_merged[['user_id', 'product_id']].copy()
        fav_df['weight'] = 3.0
        interactions.append(fav_df)

        purchases = order_items.merge(orders, on='order_id')
        purch_df = purchases[['user_id', 'product_id']].copy()
        purch_df['weight'] = 5.0
        interactions.append(purch_df)

        all_interactions = pd.concat(interactions, ignore_index=True)
        
        grouped_interactions = all_interactions.groupby(['user_id', 'product_id'])['weight'].sum().reset_index()

        print("3. Tworzenie mapowania identyfikatorów...")
        
        unique_users = grouped_interactions['user_id'].unique()
        unique_products = grouped_interactions['product_id'].unique()

        self.user_id_to_index = {u_id: idx for idx, u_id in enumerate(unique_users)}
        self.index_to_user_id = {idx: u_id for idx, u_id in enumerate(unique_users)}
        
        self.product_id_to_index = {p_id: idx for idx, p_id in enumerate(unique_products)}
        self.index_to_product_id = {idx: p_id for idx, p_id in enumerate(unique_products)}

        grouped_interactions['user_idx'] = grouped_interactions['user_id'].map(self.user_id_to_index)
        grouped_interactions['product_idx'] = grouped_interactions['product_id'].map(self.product_id_to_index)

        print(f"4. Dzielenie danych: {100 - test_size*100}% Trening, {test_size*100}% Test...")
        self.train_data, self.test_data = train_test_split(grouped_interactions, test_size=test_size, random_state=42)

        print("5. Budowanie Macierzy Rzadkiej (Sparse Matrix)...")
        
        data_weights = self.train_data['weight'].values
        row_indices = self.train_data['product_idx'].values
        col_indices = self.train_data['user_idx'].values

        shape = (len(unique_products), len(unique_users))

        self.item_user_matrix = csr_matrix((data_weights, (row_indices, col_indices)), shape=shape)
        
        print(f"   -> Macierz gotowa: {self.item_user_matrix.shape[0]} Produktów x {self.item_user_matrix.shape[1]} Użytkowników.")
        print(f"   -> Liczba faktycznych interakcji w pamięci (trening): {self.item_user_matrix.nnz}\n")

    def _predict_single_score(self, user_idx, target_product_idx):
        user_profile = self.item_user_matrix[:, user_idx].toarray().flatten()
        interacted_indices = np.where(user_profile > 0)[0]
        
        if len(interacted_indices) == 0:
            return 0.0

        target_vector = self.item_user_matrix[target_product_idx]
        interacted_vectors = self.item_user_matrix[interacted_indices]

        similarities = cosine_similarity(target_vector, interacted_vectors).flatten()

        sim_sum = np.sum(similarities)
        if sim_sum == 0:
            return 0.0

        weighted_sum = np.sum(similarities * user_profile[interacted_indices])
        return weighted_sum / sim_sum

    def evaluate_model(self, k=10, sample_users_for_ranking=200, min_interactions=1):
        print("--- ROZPOCZĘCIE EWALUACJI MODELU ---")
        print(f"Testowanie na próbie {len(self.test_data)} rekordów...")
        
        actual_scores = []
        predicted_scores = []
        recall_scores = []
        ndcg_scores = []
        
        # sample_test = self.test_data.sample(n=min(2000, len(self.test_data)), random_state=42)
        
        # for index, row in sample_test.iterrows():
        #     u_idx = int(row['user_idx'])
        #     p_idx = int(row['product_idx'])
        #     actual_weight = row['weight']
            
        #     predicted_weight = self._predict_single_score(u_idx, p_idx)
            
        #     actual_scores.append(actual_weight)
        #     predicted_scores.append(predicted_weight)

        user_activity = self.train_data.groupby('user_idx').size()
        active_users = user_activity[user_activity >= min_interactions].index.tolist()

        unique_test_users = self.test_data['user_idx'].unique()
        qualified_users = list(set(active_users).intersection(set(unique_test_users)))

        if len(qualified_users) == 0:
            print(f"Brak użytkowników z min. {min_interactions} interakcjami w treningu i danymi w teście.")
            return

        np.random.seed(42)
        sampled_ranking_users = np.random.choice(qualified_users, size=min(sample_users_for_ranking, len(qualified_users)), replace=False)
        
        print(f"Testowanie rankingu na grupie {len(sampled_ranking_users)} 'aktywnych' klientów (min. {min_interactions} akcji)...")

        for u_idx in sampled_ranking_users:
            user_profile = self.item_user_matrix[:, u_idx].toarray().flatten()
            interacted_indices = np.where(user_profile > 0)[0]
            
            if len(interacted_indices) == 0:
                continue
                
            user_test_data = self.test_data[self.test_data['user_idx'] == u_idx]
            relevant_items = user_test_data['product_idx'].values
            
            if len(relevant_items) == 0:
                continue
                
            total_scores = np.zeros(self.item_user_matrix.shape[0])
            for item_idx in interacted_indices:
                user_interaction_weight = user_profile[item_idx]
                item_vector = self.item_user_matrix[item_idx]
                
                similarities = cosine_similarity(item_vector, self.item_user_matrix).flatten()
                total_scores += similarities * user_interaction_weight
                
            total_scores[interacted_indices] = 0.0
            
            top_k_nodes = np.argsort(total_scores)[::-1][:k]
            
            hits = len(set(top_k_nodes).intersection(set(relevant_items)))
            recall_at_k = hits / len(relevant_items)
            recall_scores.append(recall_at_k)
            
            dcg = sum([1.0 / np.log2(i + 2) for i, node in enumerate(top_k_nodes) if node in relevant_items])
            idcg = sum([1.0 / np.log2(i + 2) for i in range(min(len(relevant_items), k))])
            ndcg_at_k = dcg / idcg if idcg > 0 else 0.0
            ndcg_scores.append(ndcg_at_k)

            for p_idx_test in relevant_items:
                actual_weight = user_test_data[user_test_data['product_idx'] == p_idx_test]['weight'].values[0]
                predicted_weight = self._predict_single_score(u_idx, p_idx_test)
                actual_scores.append(actual_weight)
                predicted_scores.append(predicted_weight)
        
        rmse = np.sqrt(mean_squared_error(actual_scores, predicted_scores))
        mae = np.mean(np.abs(np.array(actual_scores) - np.array(predicted_scores)))

        avg_recall = np.mean(recall_scores) if recall_scores else 0.0
        avg_ndcg = np.mean(ndcg_scores) if ndcg_scores else 0.0
        
        print(f"Wyniki testu (Próbka {len(actual_scores)} interakcji):")
        print(f" -> RMSE: {rmse:.4f}")
        print(f" -> MAE:  {mae:.4f}")
        print(f" -> Recall@{k}: {avg_recall:.4f}")
        print(f" -> NDCG@{k}: {avg_ndcg:.4f}")
        print("-" * 50 + "\n")

        return rmse, mae, avg_recall, avg_ndcg

    def visualize_similarity_graph(self, user_id, interacted_indices, recommended_indices):
        """
        Rysuje graf pokazujący DLACZEGO produkty zostały polecone.
        Węzły to produkty klienta + rekomendacje.
        Krawędzie to miara podobieństwa między nimi.
        """
        print("\nPrzygotowywanie wizualizacji obrazkowej podobieństw (Item-Item Graph)...")
        

        all_nodes_indices = list(interacted_indices) + list(recommended_indices)
        subset_matrix = self.item_user_matrix[all_nodes_indices]
        sim_matrix = cosine_similarity(subset_matrix)

        G = nx.Graph()
        
        for i, internal_idx in enumerate(all_nodes_indices):
            real_id = self.index_to_product_id[internal_idx]
            node_name = f"P_{real_id}"
            node_type = 'interacted' if internal_idx in interacted_indices else 'recommended'
            G.add_node(node_name, type=node_type, internal_id=internal_idx)

        for i in range(len(all_nodes_indices)):
            for j in range(i + 1, len(all_nodes_indices)):
                similarity_score = sim_matrix[i, j]
                
                if similarity_score > 0.01:
                    node_i = f"P_{self.index_to_product_id[all_nodes_indices[i]]}"
                    node_j = f"P_{self.index_to_product_id[all_nodes_indices[j]]}"
                    G.add_edge(node_i, node_j, weight=similarity_score)

        if G.number_of_nodes() == 0:
            print("Graf jest pusty. Brak wystarczających danych do rysowania.")
            return

        fig, ax = plt.subplots(figsize=(12, 10))
        plt.subplots_adjust(bottom=0.20) 
        
        node_colors = []
        node_sizes = []
        
        for node, data in G.nodes(data=True):
            if data['type'] == 'interacted':
                node_colors.append('#2ecc71')
                node_sizes.append(1000)
            else:
                node_colors.append('#f1c40f')
                node_sizes.append(1500) 

        edges = G.edges(data=True)
        weights = [data['weight'] for u, v, data in edges]

        edge_colors = []
        edge_widths = []
        
        if len(weights) > 0:
            max_w = max(weights)
            min_w = min(weights)
            for w in weights:
                normalized_w = (w - min_w) / (max_w - min_w + 1e-9)
                
                if normalized_w > 0.7:
                    edge_colors.append('#c0392b')
                    edge_widths.append(3.0 + 3.0 * normalized_w)
                else:
                    edge_colors.append('#95a5a6')
                    edge_widths.append(1.0 + 1.5 * normalized_w)
        else:
            edge_colors = ['gray']
            edge_widths = [1]

        pos = nx.spring_layout(G, seed=42, k=0.9) 
        
        nx.draw_networkx_edges(G, pos, ax=ax, edge_color=edge_colors, width=edge_widths, alpha=0.8)
        nx.draw_networkx_nodes(G, pos, ax=ax, node_color=node_colors, node_size=node_sizes, edgecolors="black", linewidths=1.5)
        
        labels = {node: node for node in G.nodes()}
        nx.draw_networkx_labels(G, pos, labels=labels, font_size=9, font_weight="bold", font_color="black")

        legend_elements = [
            Line2D([0], [0], marker='o', color='w', label='Produkty z historii klienta (Koszyk/Oceny)', markerfacecolor='#2ecc71', markeredgecolor='black', markersize=12),
            Line2D([0], [0], marker='o', color='w', label='Produkty Rekomendowane (Nowości)', markerfacecolor='#f1c40f', markeredgecolor='black', markersize=14),
            Line2D([0], [0], color=cm.Reds(0.9), lw=4, label='Gruba czerwona linia = BARDZO duże podobieństwo (często kupowane razem)'),
            Line2D([0], [0], color=cm.Reds(0.2), lw=1, label='Cienka jasna linia = Słabsze podobieństwo')
        ]

        ax.legend(handles=legend_elements, loc='upper center', bbox_to_anchor=(0.5, -0.05),
                  fancybox=True, shadow=True, ncol=1, fontsize=10, title="JAK CZYTAĆ TEN WYKRES?", title_fontsize=12)

        plt.title(f"Logika Rekomendacji Item-Based dla Użytkownika {user_id}", fontsize=14, pad=20)
        plt.axis("off")
        plt.show()
    
    def recommend(self, user_id, top_n=10):
        """
        Funkcja główna algorytmu. Na podstawie produktów, z którymi użytkownik miał interakcję,
        znajduje inne produkty, które są do nich "podobieństwo kosinusowo" (Cosine Similarity).
        """
        if user_id not in self.user_id_to_index:
            print(f"Błąd: Użytkownik {user_id} nie posiada żadnych interakcji (Cold Start).")
            return

        print(f"Obliczanie rekomendacji (Item-Based CF) dla użytkownika ID: {user_id}...")

        user_idx = self.user_id_to_index[user_id]
        user_profile = self.item_user_matrix[:, user_idx].toarray().flatten()
        
        interacted_indices = np.where(user_profile > 0)[0]
        
        if len(interacted_indices) == 0:
            print("Ten użytkownik nie podjął jeszcze żadnych akcji w sklepie.")
            return

        total_scores = np.zeros(self.item_user_matrix.shape[0])

        for item_idx in interacted_indices:
            user_interaction_weight = user_profile[item_idx]
            item_vector = self.item_user_matrix[item_idx]
            similarities = cosine_similarity(item_vector, self.item_user_matrix).flatten()
            weighted_similarities = similarities * user_interaction_weight
            total_scores += weighted_similarities

        total_scores[interacted_indices] = 0.0
        best_items_indices = np.argsort(total_scores)[::-1][:top_n]

        print(f"\n--- TOP {top_n} REKOMENDACJI (ITEM-BASED CF) ---")
        
        found_any = False
        recommended_indices_for_plot = []
        for rank, item_idx in enumerate(best_items_indices, start=1):
            score = total_scores[item_idx]
            
            if score == 0:
                continue
                
            found_any = True
            recommended_indices_for_plot.append(item_idx)
            real_product_id = self.index_to_product_id[item_idx]
            prod_name = self.product_names.get(real_product_id, "Nieznany produkt")
            
            print(f"{rank}. [ID: {real_product_id}] {prod_name} (Siła podobieństwa: {score:.4f})")
            
        if not found_any:
            print("Brak pasujących produktów. Nikt ze społeczności nie wszedł w relacje tworzące koszyki z tymi produktami.")
        
        print("-" * 50)

        top_interacted = interacted_indices[:15] 
        self.visualize_similarity_graph(user_id, top_interacted, recommended_indices_for_plot)

if __name__ == "__main__":
    recommender = ItemBasedRecommender()
    recommender.load_and_prepare_data()
    recommender.evaluate_model()
    
    TEST_USER_ID = 14911
    
    recommender.recommend(user_id=TEST_USER_ID, top_n=5)