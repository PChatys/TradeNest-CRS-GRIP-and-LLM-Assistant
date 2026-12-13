import pandas as pd
import networkx as nx
import matplotlib.pyplot as plt
import os


INPUT_DIR = 'csv_exports3'
USER_LIMIT = 2 

def main():
    print(f"Wczytywanie danych z folderu {INPUT_DIR}...")
    
    try:
        users_df = pd.read_csv(os.path.join(INPUT_DIR, 'users.csv'))
        orders_df = pd.read_csv(os.path.join(INPUT_DIR, 'details_order.csv'))
        items_df = pd.read_csv(os.path.join(INPUT_DIR, 'list_order_items.csv'))
    except FileNotFoundError as e:
        print(f"Błąd: Nie znaleziono pliku. Upewnij się, że wygenerowałeś dane. Szczegóły: {e}")
        return

    selected_users = users_df.head(USER_LIMIT)
    selected_user_ids = selected_users['id'].tolist()

    selected_orders = orders_df[orders_df['user_id'].isin(selected_user_ids)]
    selected_order_ids = selected_orders['order_id'].tolist()

    selected_items = items_df[items_df['order_id'].isin(selected_order_ids)]

    print(f"Budowanie drzewa dla: {len(selected_users)} użytkowników, {len(selected_orders)} zamówień.")

    G = nx.DiGraph()

    for _, user in selected_users.iterrows():
        user_id = str(user['id'])
        G.add_node(user_id, type='user', layer=0)

    for _, order in selected_orders.iterrows():
        user_id = str(order['user_id'])
        order_id = str(order['order_id'])[:8]
        G.add_node(order_id, type='order', layer=1)
        G.add_edge(user_id, order_id)

    for _, item in selected_items.iterrows():
        order_id = str(item['order_id'])[:8]
        prod_node_id = f"{item['product_id']}\n({order_id})"
        
        G.add_node(prod_node_id, type='product', layer=2)
        G.add_edge(order_id, prod_node_id, quantity=item['quantity'])

    color_map = []
    for node, attr in G.nodes(data=True):
        node_type = attr.get('type')
        if node_type == 'user':
            color_map.append('skyblue')
        elif node_type == 'order':
            color_map.append('lightgreen')
        elif node_type == 'product':
            color_map.append('lightcoral')
        else:
            color_map.append('gray')

    plt.figure(figsize=(24, 14))
    
    pos = nx.multipartite_layout(G, subset_key="layer")

    tree_pos = {}
    for node, coords in pos.items():
        x_spread = coords[1] * 4.0
        y_spread = -coords[0] * 2.0
        tree_pos[node] = (x_spread, y_spread)

    nx.draw(G, tree_pos, with_labels=True, node_color=color_map, 
            node_size=4000, font_size=10, font_weight='bold', 
            edge_color='gray', arrows=True, arrowsize=20)

    edge_labels = {(u, v): f"{d['quantity']} szt." for u, v, d in G.edges(data=True) if 'quantity' in d}
    nx.draw_networkx_edge_labels(G, tree_pos, edge_labels=edge_labels, font_size=9)

    # Legenda
    plt.plot([],[], marker="o", ls="", color="skyblue", markersize=15, label="Użytkownik (Góra)")
    plt.plot([],[], marker="o", ls="", color="lightgreen", markersize=15, label="Zamówienie (Środek)")
    plt.plot([],[], marker="o", ls="", color="lightcoral", markersize=15, label="Produkt (Dół)")
    plt.legend(loc="upper left", title="Struktura Drzewa", fontsize=12, title_fontsize=14)

    plt.title("Hierarchia (Top-Down): Użytkownicy -> Zamówienia -> Produkty", fontsize=20, pad=20)
    plt.axis('off')
    
    plt.subplots_adjust(left=0.05, right=0.95, top=0.95, bottom=0.05)
    
    plt.show()

if __name__ == "__main__":
    main()