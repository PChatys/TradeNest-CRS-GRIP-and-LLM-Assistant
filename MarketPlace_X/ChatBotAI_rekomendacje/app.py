import os
import json
from flask import Flask, request, jsonify
from flask_cors import CORS
import requests
from openai import OpenAI
from Hybrid_Recommender import HybridRecommender


from database import check_order_status, search_products_db
from bot_config import system_instruction, tools

app = Flask(__name__)
CORS(app)
app.json.ensure_ascii = False

client = OpenAI(
    api_key="", # groq key
    base_url="https://api.groq.com/openai/v1"
)

sessions_db = {}
print("Ładowanie modelu hybrydowego do API...")
hybrid_model = HybridRecommender(weights=(0.1, 0.5, 0.3, 0.1))
hybrid_model.load_and_prepare_data()
print("Model hybrydowy załadowany!")

@app.route('/api/chat', methods=['POST'])
def chat_endpoint():
    data = request.json
    user_message = data.get('message')
    user_id = data.get('user_id')
    is_test = data.get('is_test', False)

    if not user_message or not user_id:
        return jsonify({"error": "Brak wiadomości lub user_id"}), 400

    session_key = f"user_{user_id}"
    if  is_test or session_key not in sessions_db:
        sessions_db[session_key] = [{"role": "system", "content": system_instruction}]

    conversation_history = sessions_db[session_key]
    
    is_guest = (str(user_id).lower() == "guest")
    
    if is_guest:
        context_msg = f"[Użytkownik niezalogowany (GOŚĆ)] {user_message}"
        ukryte_narzedzia = ["check_order_status", "get_recommendations"]
        active_tools = [t for t in tools if t["function"]["name"] not in ukryte_narzedzia]
    else:
        context_msg = f"[Zalogowany user_id: {user_id}] {user_message}"
        active_tools = tools

    conversation_history.append({"role": "user", "content": context_msg})

    try:
        while True:
            response = client.chat.completions.create(
                model = "openai/gpt-oss-20b",
                messages=conversation_history,
                tools=active_tools,
                tool_choice="auto"
            )
            
            response_message = response.choices[0].message
            
            if response_message.tool_calls:
                conversation_history.append(response_message.model_dump(exclude_none=True))
                
                for tool_call in response_message.tool_calls:
                    args = json.loads(tool_call.function.arguments)
                    
                    if tool_call.function.name == "check_order_status":
                        db_result = check_order_status(
                            user_id=args.get("user_id"), 
                            order_id=args.get("order_id")
                        )
                    elif tool_call.function.name == "search_products":
                        db_result = search_products_db(
                            search_query=args.get("search_query"),
                            sort_by=args.get("sort_by", "relevance")
                        )
                    elif tool_call.function.name == "get_recommendations":
                        rec_user_id = args.get("user_id")
                        try:
                            recs = hybrid_model.get_api_recommendations(user_id=rec_user_id, top_n=10)
                            db_result = {
                                "status": "success",
                                "user_id": rec_user_id,
                                "recommendations": recs
                            }
                        except Exception as e:
                            print(f"Błąd bezpośredniej funkcji rekomendacji: {e}")
                            db_result = {"error": f"Wystąpił błąd silnika: {str(e)}"}
                    else:
                        db_result = {"error": "Nieznane narzędzie"}
                                         
                    conversation_history.append({
                        "tool_call_id": tool_call.id,
                        "role": "tool",
                        "name": tool_call.function.name,
                        "content": json.dumps(db_result, ensure_ascii=False),
                    })
                continue 
            
            else:
                final_reply = response_message.content
                
                if not final_reply:
                     final_reply = "Przepraszam, straciłem wątek. Czy możesz sformułować pytanie inaczej?"
                
                conversation_history.append({"role": "assistant", "content": final_reply})
                sessions_db[session_key] = conversation_history
                
                return jsonify({"reply": final_reply})

    except Exception as e:
        print(f"Błąd API: {e}")
        return jsonify({"error": "Wystąpił błąd podczas przetwarzania zapytania"}), 500

@app.route('/api/recommend/<int:user_id>', methods=['GET'])
def api_get_recommendations(user_id):
    try:
        recs = hybrid_model.get_api_recommendations(user_id=user_id, top_n=10)
        return jsonify({
            "status": "success",
            "user_id": user_id,
            "recommendations": recs
        }), 200
    except Exception as e:
        print(f"Błąd funkcji rekomendacji: {e}")
        return jsonify({"status": "error", "message": str(e)}), 500

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)