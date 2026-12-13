import numpy as np
import matplotlib.pyplot as plt
import seaborn as sns
import pandas as pd
from math import pi

from Item_Based_Collaborative_Filtering import ItemBasedRecommender
from LightGCN import LightGCNRecommender, CONFIG
from Personalized_PageRank import MarketplaceRecommender
from Hybrid_Recommender import HybridRecommender


plt.style.use('seaborn-v0_8-whitegrid')
sns.set_context("paper", font_scale=1.2)

def run_all_evaluations():
    results = {}
    print("=== ROZPOCZĘCIE BADAŃ PORÓWNAWCZYCH DO PRACY MAGISTERSKIEJ ===")

    def ensure_mean(val):
        if isinstance(val, (list, np.ndarray, pd.Series)):
            return np.mean(val)
        return float(val)

    print("\n--- Model 1: Item-Based CF ---")
    ib_model = ItemBasedRecommender(data_dir='csv_exports3')
    ib_model.load_and_prepare_data(test_size=0.2)
    ib_rmse, ib_mae, ib_recall, ib_ndcg = ib_model.evaluate_model(k=10, sample_users_for_ranking=4000)
    
    results['Item-Based CF'] = [
        ensure_mean(ib_rmse), ensure_mean(ib_mae), 
        ensure_mean(ib_recall), ensure_mean(ib_ndcg)
    ]

    print("\n--- Model 2: Personalized PageRank ---")
    pr_model = MarketplaceRecommender(data_dir='csv_exports3')
    pr_model.load_and_build_graph(test_size=0.2)
    pr_rmse, pr_mae, pr_recall, pr_ndcg = pr_model.evaluate_model(sample_users=4000, damping=0.85, k=10)
    
    results['PageRank'] = [
        ensure_mean(pr_rmse), ensure_mean(pr_mae), 
        ensure_mean(pr_recall), ensure_mean(pr_ndcg)
    ]

    print("\n--- Model 3: LightGCN ---")
    gcn_model = LightGCNRecommender(config=CONFIG)
    gcn_model.load_and_prepare_data()
    gcn_model.train_and_plot() 
    gcn_rmse, gcn_mae, gcn_recall, gcn_ndcg = gcn_model.evaluate(sample_size=4000)
    
    results['LightGCN'] = [
        ensure_mean(gcn_rmse), ensure_mean(gcn_mae), 
        ensure_mean(gcn_recall), ensure_mean(gcn_ndcg)
    ]

    print("\n--- Model 4: Autorski System Hybrydowy ---")
    hybrid_model = HybridRecommender(data_dir='csv_exports3', weights=(0.1, 0.5, 0.3, 0.1))
    hybrid_model.load_and_prepare_data(test_size=0.2)
    hyb_rmse, hyb_mae, hyb_recall, hyb_ndcg = hybrid_model.evaluate(k=10 , sample_size=4000)
    
    results['Nasz System Hybrydowy'] = [
        ensure_mean(hyb_rmse), ensure_mean(hyb_mae), 
        ensure_mean(hyb_recall), ensure_mean(hyb_ndcg)
    ]

    return results

def plot_thesis_results(results):
    models = list(results.keys())
    rmse_scores = [results[m][0] for m in models]
    mae_scores = [results[m][1] for m in models]
    recall_scores = [results[m][2] for m in models]
    ndcg_scores = [results[m][3] for m in models]

    fig1, ax1 = plt.subplots(figsize=(10, 6))
    x = np.arange(len(models))
    width = 0.35

    rects1 = ax1.bar(x - width/2, rmse_scores, width, label='RMSE (mniej = lepiej)', color='#e74c3c', edgecolor='black', alpha=0.8)
    rects2 = ax1.bar(x + width/2, mae_scores, width, label='MAE (mniej = lepiej)', color='#f39c12', edgecolor='black', alpha=0.8)

    ax1.set_ylabel('Wartość Błędu', fontsize=12)
    ax1.set_title('Porównanie Metryk Błędu (RMSE i MAE)', fontsize=14, pad=15)
    ax1.set_xticks(x)
    ax1.set_xticklabels(models, fontsize=11, fontweight='bold')
    ax1.legend()
    ax1.bar_label(rects1, padding=3, fmt='%.3f')
    ax1.bar_label(rects2, padding=3, fmt='%.3f')
    
    plt.tight_layout()
    plt.savefig('error_metrics_bars.png', dpi=300)
    plt.show()

    fig2, ax2 = plt.subplots(figsize=(10, 6))
    
    rects3 = ax2.bar(x - width/2, recall_scores, width, label='Recall@10 (więcej = lepiej)', color='#2ecc71', edgecolor='black', alpha=0.8)
    rects4 = ax2.bar(x + width/2, ndcg_scores, width, label='NDCG@10 (więcej = lepiej)', color='#3498db', edgecolor='black', alpha=0.8)

    ax2.set_ylabel('Wartość Metryki', fontsize=12)
    ax2.set_title('Porównanie Jakości Rankingu (Recall i NDCG przy K=10)', fontsize=14, pad=15)
    ax2.set_xticks(x)
    ax2.set_xticklabels(models, fontsize=11, fontweight='bold')
    ax2.legend()
    ax2.bar_label(rects3, padding=3, fmt='%.3f')
    ax2.bar_label(rects4, padding=3, fmt='%.3f')
    
    plt.tight_layout()
    plt.savefig('ranking_metrics_bars.png', dpi=300)
    plt.show()
    
    max_rmse = max(rmse_scores)
    max_mae = max(mae_scores)
    max_recall = max(recall_scores) if max(recall_scores) > 0 else 1
    max_ndcg = max(ndcg_scores) if max(ndcg_scores) > 0 else 1

    norm_rmse = [1 - (score / max_rmse) for score in rmse_scores]
    norm_mae = [1 - (score / max_mae) for score in mae_scores]
    
    norm_recall = [score / max_recall for score in recall_scores]
    norm_ndcg = [score / max_ndcg for score in ndcg_scores]

    categories = ['Recall (Znormalizowany)', 'NDCG (Znormalizowany)', 'Odwrócone RMSE (Lepsze=Większe)', 'Odwrócone MAE (Lepsze=Większe)']
    N = len(categories)
    angles = [n / float(N) * 2 * pi for n in range(N)]
    angles += angles[:1]

    fig3, ax3 = plt.subplots(figsize=(8, 8), subplot_kw=dict(polar=True))
    ax3.set_theta_offset(pi / 2)
    ax3.set_theta_direction(-1)
    plt.xticks(angles[:-1], categories, size=10)
    ax3.set_rlabel_position(0)
    plt.yticks([0.25, 0.5, 0.75, 1.0], ["0.25", "0.5", "0.75", "1.0"], color="grey", size=8)
    plt.ylim(0, 1)

    colors = ['#e74c3c', '#3498db', '#9b59b6', '#2ecc71']
    
    for i, model in enumerate(models):
        values = [norm_recall[i], norm_ndcg[i], norm_rmse[i], norm_mae[i]]
        values += values[:1]
        ax3.plot(angles, values, color=colors[i], linewidth=2, linestyle='solid', label=model)
        ax3.fill(angles, values, color=colors[i], alpha=0.1)

    plt.legend(loc='upper right', bbox_to_anchor=(1.3, 1.1))
    plt.title('Znormalizowany Profil Osiągów Modeli (Większe pole = Lepszy Model)', size=14, y=1.1)
    plt.tight_layout()
    plt.savefig('radar_chart_comparison.png', dpi=300, bbox_inches='tight')
    plt.show()

    df_results = pd.DataFrame({
        'RMSE (↓)': rmse_scores,
        'MAE (↓)': mae_scores,
        'Recall@10 (↑)': recall_scores,
        'NDCG@10 (↑)': ndcg_scores
    }, index=models)

    fig4, ax4 = plt.subplots(figsize=(8, 5))

    sns.heatmap(df_results, annot=True, fmt=".4f", cmap="YlGnBu", cbar=True, ax=ax4, linewidths=.5)
    ax4.set_title("Matryca Wyników Ewaluacji (Surowe Wartości)", fontsize=14, pad=15)
    plt.yticks(rotation=0, fontweight='bold')
    plt.tight_layout()
    plt.savefig('results_heatmap.png', dpi=300)
    plt.show()

if __name__ == "__main__":
    
    # experiment_results = {
    #     'Item-Based CF': [2.85, 2.15, 0.12, 0.08],
    #     'PageRank': [2.65, 1.95, 0.15, 0.11],
    #     'LightGCN': [2.40, 1.80, 0.22, 0.18],
    #     'Nasz System Hybrydowy': [2.25, 1.65, 0.26, 0.21]
    # }
    
    experiment_results = run_all_evaluations()
    plot_thesis_results(experiment_results)