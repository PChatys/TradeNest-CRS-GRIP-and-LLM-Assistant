from flask import Flask, jsonify
from flask_cors import CORS
from Hybrid_Recommender import HybridRecommender

app = Flask(__name__)
CORS(app)

# Konfiguracja Twojej bazy (upewnij się, że dane są poprawne)
DB_CONFIG = {
    'host': '127.0.0.1',
    'port': '5433',
    'dbname': 's49012',
    'user': 's49012',
    'password': '6Gs4Ps6We5Qq',
    'schema': 'MarketPlace_X'
}

print("Uruchamianie API i trenowanie modelu. Proszę czekać...")
# Inicjalizujemy Twój model
hybrid_model = HybridRecommender(weights=(0.1, 0.5, 0.3, 0.1))
hybrid_model.load_and_prepare_data()
print("API działa.")

@app.route('/api/recommend/<int:user_id>', methods=['GET'])
def get_recommendations(user_id):
    try:
        # Używamy nowej funkcji, którą dodaliśmy do klasy
        recs = hybrid_model.get_api_recommendations(user_id=user_id, top_n=10)
        return jsonify({
            "status": "success",
            "user_id": user_id,
            "recommendations": recs
        }), 200
    except Exception as e:
        return jsonify({"status": "error", "message": str(e)}), 500

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=False)