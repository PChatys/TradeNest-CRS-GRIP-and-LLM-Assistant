import pandas as pd
import networkx as nx
import matplotlib.pyplot as plt
import matplotlib.cm as cm
import matplotlib.colors as mcolors
from matplotlib.lines import Line2D
import os
import numpy as np
from sklearn.model_selection import train_test_split
from sklearn.metrics import mean_squared_error
import matplotlib
matplotlib.use('Qt5Agg')

class MarketplaceRecommender:
    """
    Klasa MarketplaceRecommender to silnik rekomendacyjny oparty na grafach.
    Używa algorytmu Personalized PageRank, aby polecać produkty użytkownikom
    na podstawie ich dotychczasowych interakcji (zakupy, oceny, polubienia) 
    oraz powiązań między samymi produktami (wspólne kategorie).
    """

    def __init__(self, data_dir='csv_exports3'):
        self.data_dir = data_dir
        self.G = nx.Graph()
        self.train_data = None
        self.test_data = None
        self.product_names = {}
        
    def load_and_build_graph(self, test_size=0.2):
        """
        Funkcja wczytuje dane z plików CSV i buduje na ich podstawie sieć (graf).
        Węzłami w tej sieci są Użytkownicy, Produkty oraz Kategorie.
        Krawędziami są interakcje (np. Użytkownik A kupił Produkt B).
        """
        print("1. Wczytywanie danych z plików CSV...")
        
        users = pd.read_csv(os.path.join(self.data_dir, 'users.csv'), dtype={'id': str})
        products = pd.read_csv(os.path.join(self.data_dir, 'products.csv'), dtype={'product_id': str, 'category_id': str})
        ratings = pd.read_csv(os.path.join(self.data_dir, 'products_rating.csv'), dtype={'user_id': str, 'product_id': str})
        favorites = pd.read_csv(os.path.join(self.data_dir, 'favorites.csv'), dtype={'client_id': str, 'product_id': str})
        clients = pd.read_csv(os.path.join(self.data_dir, 'clients.csv'), dtype={'client_id': str, 'user_id': str})
        orders = pd.read_csv(os.path.join(self.data_dir, 'details_order.csv'), dtype={'order_id': str, 'user_id': str})
        order_items = pd.read_csv(os.path.join(self.data_dir, 'list_order_items.csv'), dtype={'order_id': str, 'product_id': str})

        self.product_names = pd.Series(products.name.values, index=products.product_id.astype(str)).to_dict()
        print("2. Budowanie krawędzi grafu i dzielenie danych...")
        
        interactions = []

        # Użytkownik wystawił ocenę Produktowi.
        ratings_df = ratings[['user_id', 'product_id', 'rating']].rename(columns={'rating': 'weight'})
        interactions.append(ratings_df)

        # Użytkownik polubił Produkt.
        fav_merged = favorites.merge(clients, on='client_id')
        fav_df = fav_merged[['user_id', 'product_id']].copy()
        fav_df['weight'] = 3.0
        interactions.append(fav_df)

        # Użytkownik kupił Produkt.
        purchases = order_items.merge(orders, on='order_id')
        purch_df = purchases[['user_id', 'product_id']].copy()
        purch_df['weight'] = 5.0
        interactions.append(purch_df)

        all_interactions = pd.concat(interactions, ignore_index=True)
        grouped_interactions = all_interactions.groupby(['user_id', 'product_id'])['weight'].sum().reset_index()

        print(f"   -> Dzielenie danych: {100 - test_size*100}% Trening, {test_size*100}% Test...")
        self.train_data, self.test_data = train_test_split(grouped_interactions, test_size=test_size, random_state=42)

        edges = {} 

        def add_edge(node1, node2, weight):
            """
            Funkcja pomocnicza. Zapisuje relację między dwoma węzłami.
            Zawsze sortujemy węzły (node1, node2) alfabetycznie, aby relacja 
            U_1 -> P_2 była traktowana identycznie jak P_2 -> U_1.
            """
            pair = tuple(sorted([node1, node2]))
            if pair in edges:
                edges[pair] += weight 
            else:
                edges[pair] = weight

        for row in self.train_data.itertuples():
            add_edge(f"U_{row.user_id}", f"P_{row.product_id}", weight=float(row.weight))

        for row in products.itertuples():
            add_edge(f"P_{row.product_id}", f"C_{row.category_id}", weight=2.0)

        print(f"   -> Wygenerowano {len(edges)} unikalnych połączeń.")

        print("3. Inicjalizacja grafu w NetworkX...")

        self.G.add_weighted_edges_from([(u, v, w) for (u, v), w in edges.items()])
        print(f"   -> Graf gotowy: {self.G.number_of_nodes()} węzłów i {self.G.number_of_edges()} krawędzi.\n")

    def evaluate_model(self, sample_users=200, damping=0.85, k=10):
        """
        Ocenia jakość rekomendacji używając miary RMSE i MAE na ukrytych danych testowych.
        Aby nie obciążać procesora, testuje wybraną próbkę unikalnych użytkowników.
        """
        print("--- ROZPOCZĘCIE EWALUACJI MODELU ---")
        
        test_users = self.test_data['user_id'].unique()
        np.random.seed(42)
        sampled_users = np.random.choice(test_users, size=min(sample_users, len(test_users)), replace=False)
        
        print(f"Testowanie dla grupy {len(sampled_users)} unikalnych klientów (może potrwać kilka sekund)...")
        
        actual_scores = []
        predicted_scores = []
        recall_scores = []
        ndcg_scores = []

        for u_id in sampled_users:
            target_node = f"U_{u_id}"
            
            if target_node not in self.G:
                continue

            personalization = {node: 0 for node in self.G.nodes()}
            personalization[target_node] = 1.0
            ppr_scores = nx.pagerank(self.G, alpha=damping, personalization=personalization, weight='weight')
            product_scores = [score for node, score in ppr_scores.items() if node.startswith("P_")]
            max_p_score = max(product_scores) if product_scores else 1.0

            user_test_data = self.test_data[self.test_data['user_id'] == u_id]

            relevant_items = [f"P_{p_id}" for p_id in user_test_data['product_id'].values]

            if relevant_items:
                train_interacted = set(self.G.neighbors(target_node))
            
                candidate_scores = {node: score for node, score in ppr_scores.items() 
                                    if node.startswith("P_") and node not in train_interacted}
                
                top_k_nodes = sorted(candidate_scores, key=candidate_scores.get, reverse=True)[:k]
                
                # Recall@K
                hits = len(set(top_k_nodes).intersection(set(relevant_items)))
                recall_at_k = hits / len(relevant_items)
                recall_scores.append(recall_at_k)
                
                # NDCG@K
                dcg = sum([1.0 / np.log2(i + 2) for i, node in enumerate(top_k_nodes) if node in relevant_items])
                idcg = sum([1.0 / np.log2(i + 2) for i in range(min(len(relevant_items), k))])
                ndcg_at_k = dcg / idcg if idcg > 0 else 0.0
                ndcg_scores.append(ndcg_at_k)


            for _, row in user_test_data.iterrows():
                p_id = row['product_id']
                actual_weight = row['weight']

                p_node = f"P_{p_id}"
                p_score = ppr_scores.get(p_node, 0.0)

                predicted_weight = (p_score / max_p_score) * 5.0

                actual_scores.append(actual_weight)
                predicted_scores.append(predicted_weight)

        if not actual_scores:
            print("Zbyt mało wspólnych danych testowych do oceny.")
            return

        rmse = np.sqrt(mean_squared_error(actual_scores, predicted_scores))
        mae = np.mean(np.abs(np.array(actual_scores) - np.array(predicted_scores)))

        avg_recall = np.mean(recall_scores) if recall_scores else 0.0
        avg_ndcg = np.mean(ndcg_scores) if ndcg_scores else 0.0

        print(f"Wyniki testu (Na podstawie {len(actual_scores)} ukrytych interakcji):")
        print(f" -> RMSE (Błąd średniokwadratowy): {rmse:.4f}")
        print(f" -> MAE (Średni błąd bezwzględny): {mae:.4f}")
        print(f" -> Recall@{k}: {avg_recall:.4f}")
        print(f" -> NDCG@{k}: {avg_ndcg:.4f}")
        print("-" * 50 + "\n")
        return rmse, mae, avg_recall, avg_ndcg

    def visualize_pagerank(self, user_id, ppr_scores, top_recom_nodes=None, top_n_nodes=20):
        target_node = f"U_{user_id}"
        print("Przygotowywanie wizualizacji...")
        
        if top_recom_nodes is None:
            top_recom_nodes = []
            
        sorted_nodes = sorted(ppr_scores.keys(), key=lambda n: ppr_scores[n], reverse=True)
        nodes_to_draw = set([target_node] + [n for n in sorted_nodes if n != target_node][:top_n_nodes])

        for recom_node in top_recom_nodes:
            nodes_to_draw.add(recom_node)
            try:
                path = nx.shortest_path(self.G, source=target_node, target=recom_node)
                nodes_to_draw.update(path)
            except nx.NetworkXNoPath:
                pass
        
        subgraph = self.G.subgraph(list(nodes_to_draw))
        sub_pagerank = [ppr_scores[node] for node in subgraph.nodes()]
        
        fig, ax = plt.subplots(figsize=(12, 10))
        plt.subplots_adjust(bottom=0.25) 
        
        cmap = cm.coolwarm
        max_without_target = max([ppr_scores[n] for n in subgraph.nodes() if n != target_node])
        norm = plt.Normalize(vmin=min(sub_pagerank), vmax=max_without_target)
        node_colors = [cmap(norm(pr)) for pr in sub_pagerank]
        min_pr, max_pr = min(sub_pagerank), max(sub_pagerank)
        if max_pr > min_pr:
            node_sizes = [100 + 1400 * ((pr - min_pr) / (max_pr - min_pr)) for pr in sub_pagerank]
        else:
            node_sizes = [500] * len(sub_pagerank)

        labels = {node: node for node in subgraph.nodes()}

        pos = nx.spring_layout(subgraph, seed=42, k=1.5, weight='weight', iterations=500)
        
        nx.draw_networkx_edges(subgraph, pos, ax=ax, edge_color="gray", width=1.0, alpha=0.5)
        nx.draw_networkx_nodes(subgraph, pos, ax=ax, node_color=node_colors, node_size=node_sizes, edgecolors="black", linewidths=0.5)
        nx.draw_networkx_labels(subgraph, pos, labels=labels, font_size=8, font_color="black")

        if target_node in pos:
            nx.draw_networkx_nodes(subgraph, pos, nodelist=[target_node], ax=ax, 
                                   node_color=[cmap(norm(ppr_scores[target_node]))], 
                                   node_size=1500, edgecolors="green", linewidths=3.0)
            
        recom_in_pos = [node for node in top_recom_nodes if node in pos]
        if recom_in_pos:
            recom_sizes = [node_sizes[list(subgraph.nodes()).index(n)] for n in recom_in_pos]
            recom_colors = [cmap(norm(ppr_scores[n])) for n in recom_in_pos]
            nx.draw_networkx_nodes(subgraph, pos, nodelist=recom_in_pos, ax=ax,
                                   node_color=recom_colors, node_size=recom_sizes, 
                                   edgecolors="gold", linewidths=4.0)

        sm = cm.ScalarMappable(norm=norm, cmap=cmap)
        plt.colorbar(sm, ax=ax, label="Wartość Personalized PageRank", shrink=0.7)

        legend_elements = [
            Line2D([0], [0], marker='o', color='w', label='U_ (Użytkownik) | P_ (Produkt) | C_ (Kategoria)', markerfacecolor='gray', markersize=8),
            Line2D([0], [0], marker='o', color='w', label='Użytkownik Docelowy (punkt startowy)', markerfacecolor=cmap(1.0), markeredgecolor='green', markeredgewidth=2, markersize=12),
            Line2D([0], [0], marker='o', color='w', label='REKOMENDACJE Z KONSOLI (złota ramka)', markerfacecolor=cmap(0.3), markeredgecolor='gold', markeredgewidth=3, markersize=12),
            Line2D([0], [0], marker='o', color='w', label='Ciepłe kolory - Już znane powiązania (najwyższy wynik PPR)', markerfacecolor=cmap(0.9), markersize=10),
            Line2D([0], [0], marker='o', color='w', label='Zimne kolory - Dalsze powiązania', markerfacecolor=cmap(0.1), markersize=10),
            Line2D([0], [0], color='gray', lw=1.5, label='Szare linie - Relacje w bazie (zakup, ocena itp.)')
        ]

        ax.legend(handles=legend_elements, loc='upper center', bbox_to_anchor=(0.5, -0.05),
                  fancybox=True, shadow=True, ncol=1, fontsize=10, title="LEGENDA DO WYKRESU", title_fontsize=12)

        plt.title(f"Personalized PageRank dla Użytkownika {user_id}", fontsize=14, pad=20)
        plt.axis("off")
        plt.show()

    def recommend_and_visualize(self, user_id, top_n=10, damping=0.85, exclude_interacted=True):
        target_node = f"U_{user_id}"
        if target_node not in self.G:
            print(f"Błąd: Brak danych dla użytkownika {user_id}.")
            return

        print(f"Obliczanie rekomendacji dla użytkownika ID: {user_id} z damping={damping}...")

        personalization = {node: 0 for node in self.G.nodes()}
        personalization[target_node] = 1.0
        ppr_scores = nx.pagerank(self.G, alpha=damping, personalization=personalization, weight='weight')

        interacted_products = set(self.G.neighbors(target_node)) if exclude_interacted else set()

        recommendations = []
        for node, score in ppr_scores.items():
            if node.startswith("P_") and node not in interacted_products:
                recommendations.append((node, score))

        recommendations.sort(key=lambda x: x[1], reverse=True)

        print(f"\n--- TOP {top_n} REKOMENDOWANYCH PRODUKTÓW ---")
        top_recom_nodes = []
        if not recommendations:
            print("Brak produktów do rekomendacji.")
        else:
            for i, (node, score) in enumerate(recommendations[:top_n], 1):
                prod_id = node.replace("P_", "")
                prod_name = self.product_names.get(prod_id, "Nieznany produkt")
                print(f"{i}. [ID: {prod_id}] {prod_name} (PPR Score: {score*1000:.4f})")
                top_recom_nodes.append(node)
        print("-" * 50)

        self.visualize_pagerank(user_id, ppr_scores, top_recom_nodes=top_recom_nodes, top_n_nodes=50)

if __name__ == "__main__":
    recommender = MarketplaceRecommender()
    recommender.load_and_build_graph(test_size=0.20)
    recommender.evaluate_model()
    
    TEST_USER_ID = '14911'  
    
    recommender.recommend_and_visualize(user_id=TEST_USER_ID, damping=0.85)