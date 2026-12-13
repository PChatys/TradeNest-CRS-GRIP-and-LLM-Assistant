import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
import seaborn as sns
import re

def generate_article_plots(file_path='hybrid_tuning_results.csv'):
    # 1. Wczytanie i inteligentne czyszczenie danych
    print("Wczytywanie i naprawianie danych z pliku CSV...")
    df = pd.read_csv(file_path)

    def clean_metric(val):
        """Wyciąga liczby z formatu tekstowego [0.1, 0.2...] lub np.float64(0.1)"""
        s = str(val).replace('np.float64(', '').replace(')', '')
        nums = re.findall(r"[-+]?\d*\.\d+|\d+", s)
        nums = [float(n) for n in nums]
        return np.mean(nums) if nums else 0.0

    df['NDCG_Score'] = df['NDCG@10'].apply(clean_metric)
    
    # 2. Ustawienia stylu naukowego (czcionki, siatka)
    sns.set_theme(style="whitegrid", font="serif")
    
    # --- WYKRES 1: ANALIZA TRENDÓW (4 wykresy w jednym) ---
    fig, axes = plt.subplots(2, 2, figsize=(15, 10))
    fig.suptitle('Analysis of Component Weights Impact on NDCG@10', fontsize=18, y=0.98)

    weight_info = [
        ('W_CF', 'Item-Based CF', '#9b59b6'),
        ('W_SVD', 'SVD', '#3498db'),
        ('W_Graph', 'Graph (PageRank)', '#f1c40f'),
        ('W_Prof', 'GRIP', '#e67e22')
    ]

    for i, (col, title, color) in enumerate(weight_info):
        ax = axes[i // 2, i % 2]
        # Regplot rysuje kropki ORAZ linię trendu (regresję)
        sns.regplot(data=df, x=col, y='NDCG_Score', ax=ax, 
                    scatter_kws={'alpha':0.4, 'color': color}, 
                    line_kws={'color':'red', 'label':'Trend'})
        

        ax.set_title(f'{title} Weight', fontsize=14, pad=10)
        ax.set_xlabel(f'{col} Value', fontsize=12)
        ax.set_ylabel('NDCG@10', fontsize=12)
        ax.set_ylim(0.07, 0.18) 
        ax.legend()

    plt.tight_layout(rect=[0, 0.03, 1, 0.95])
    plt.savefig('wykres_trendy_wag.png', dpi=300)
    
    # --- WYKRES 2: MAPA CIEPŁA (Kluczowe współzależności) ---
    # Pokazuje współpracę dwóch najważniejszych wag: SVD i Grafu
    plt.figure(figsize=(10, 8))
    pivot_table = df.pivot_table(values='NDCG_Score', index='W_SVD', columns='W_Graph', aggfunc='mean')
    sns.heatmap(pivot_table, annot=True, fmt=".4f", cmap="YlGnBu", cbar_kws={'label': 'NDCG@10'})
    plt.title('Interaction of W_SVD and W_Graph on NDCG@10', fontsize=15, pad=20)
    plt.xlabel('W_Graph', fontsize=12)
    plt.ylabel('W_SVD', fontsize=12)
    plt.tight_layout()
    plt.savefig('wykres_mapa_ciepla.png', dpi=300)

    print("\nSUKCES: Wygenerowano dwa profesjonalne wykresy:")
    print("1. 'wykres_trendy_wag.png' - pokazuje trend dla każdej wagi osobno.")
    print("2. 'wykres_mapa_ciepla.png' - pokazuje gdzie jest 'gorący punkt' optymalizacji.")
    
    # Weryfikacja rekordu
    best = df.loc[df['NDCG_Score'].idxmax()]
    print(f"\nPotwierdzony rekord NDCG: {best['NDCG_Score']:.4f}")
    print(f"Dla wag: SVD={best['W_SVD']}, Graph={best['W_Graph']}, CF={best['W_CF']}, Prof={best['W_Prof']}")

if __name__ == "__main__":
    generate_article_plots()