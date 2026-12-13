# TradeNest AI – Hybrid Recommendation Engine (GRIP) & LLM Conversational Assistant

![Python](https://img.shields.io/badge/Python-3.10+-3776AB?style=for-the-badge&logo=python&logoColor=white)
![Flask](https://img.shields.io/badge/Flask-REST%20API-000000?style=for-the-badge&logo=flask&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Database-336791?style=for-the-badge&logo=postgresql&logoColor=white)
![PyTorch](https://img.shields.io/badge/PyTorch-Deep%20Learning-EE4C2C?style=for-the-badge&logo=pytorch&logoColor=white)
![Scikit-Learn](https://img.shields.io/badge/scikit--learn-ML-F7931E?style=for-the-badge&logo=scikit-learn&logoColor=white)
![Groq](https://img.shields.io/badge/GroqCloud-LPU%20LLM-F55036?style=for-the-badge)

**TradeNest AI** is an independent **CRS (Conversational Recommender System)** microservice developed as an AI extension for the **TradeNest** marketplace platform ([Tradnes_Engineering_Project_Official](https://github.com/PChatys/Tradnes_Engineering_Project_Official)).

The system addresses information overload in e-commerce by combining a proprietary hybrid recommendation engine (**GRIP** – *Graph-based Representational Item-based Profile-driven*) with a conversational assistant powered by Large Language Models (**LLM**) and a **Tool Calling** architecture. The module is decoupled from the main web application and exposed as a lightweight REST API microservice (Flask) sharing a relational **PostgreSQL** database.

---

## Key Engineering & Research Achievements

- **Scientific Publication (KES 2026):** The proprietary **GRIP** (*Graph-based Representational Item-based Profile-driven*) hybrid algorithm was accepted and presented at the international *KES 2026* conference (currently in publication in *Procedia Computer Science*).
- **Nearly 100% Ranking Quality Improvement:** In comparative evaluation on an interaction graph of **8,804 nodes and 550,791 edges**, GRIP achieved **NDCG@10 = 0.162** (compared to 0.085 for IBCF and 0.075 for LightGCN) and doubled sensitivity (**Recall@10 = 0.044**).
- **Low-Latency Architecture:** Pre-loading trained sparse matrices (CSR) and graph structures into RAM at Flask server startup removes disk I/O overhead, while delegating LLM inference to cloud-based LPU units (**GroqCloud**) eliminates local VRAM hardware bottlenecks.
- **Controller-Level Security:** Dynamic schema filtering (*Role-Based Tool Filtering*) for unauthenticated sessions (`guest`) and two-stage HTTP request validation (100% pass rate across 5 automated test scenarios T01–T05).

---

## GRIP Recommendation Engine Architecture

> **Implementation:** The GRIP algorithm is implemented in [`MarketPlace_X/ChatBotAI_rekomendacje/Hybrid_Recommender.py`](MarketPlace_X/ChatBotAI_rekomendacje/Hybrid_Recommender.py) (production API version) and [`Algorytmy_rekomendacyjne_i_tworzenie_danych/Hybrid_Recommender.py`](Algorytmy_rekomendacyjne_i_tworzenie_danych/Hybrid_Recommender.py) (full offline evaluation and research version).

**GRIP** (*Graph-based Representational Item-based Profile-driven*) is a proprietary hybrid algorithm built on a **late fusion** architecture. The system aggregates interaction signals from PostgreSQL (weights: *purchase = 5.0*, *favorite = 3.0*, *rating = 1.0–5.0*) into an optimized **CSR sparse matrix (`scipy.sparse.csr_matrix`)** and runs four specialized predictive modules in parallel:

1. **Item-Based Collaborative Filtering (IBCF):** Computes local item-to-item similarities using vectorized cosine similarity (`scikit-learn`).
2. **Matrix Factorization (Truncated SVD):** Performs dimensionality reduction and extracts hidden latent factors (`k = 64`).
3. **Personalized PageRank (PPR):** Explores multi-hop relationships in an undirected tripartite graph `G = (U ∪ P ∪ C, E)` with category edge weight `2.0` and damping factor `α = 0.85` (`NetworkX`).
4. **Gaussian Profiling:** A proprietary business module solving price mismatch. Using the weighted mean price (`μ`) and standard deviation (`σ`) from a user's purchase history, it computes a Gaussian price fit score combined 50/50 with the user's product condition preference distribution (*New*, *Used*, *Refurbished/Display*).

### Inference Pipeline
1. **Cold Start Handling:** If a user's total historical interaction weight equals `0`, the engine bypasses matrix computations and returns the TOP-10 bestsellers from the last `Δt = 30 days`.
2. **Masking & Normalization:** Previously interacted items are masked (`-∞`), and score vectors from each sub-model are normalized to `[0, 1]` using `MinMaxScaler`.
3. **Late Fusion:** The final TOP-N ranking is computed as a linear combination using experimentally calibrated weights:
   `W = [w_cf = 0.1, w_svd = 0.5, w_graph = 0.3, w_prof = 0.1]`

### Comparative Model Evaluation
Validation was conducted in Python on a sample of 200 active users (80/20 train/test split):

| Model / Algorithm | RMSE | MAE | Recall@10 | NDCG@10 |
| :--- | :---: | :---: | :---: | :---: |
| **ICF** (Item-Based CF) | 4.240 | 2.165 | 0.023 | 0.085 |
| **GPPR** (Personalized PageRank) | 8.824 | 5.980 | 0.022 | 0.084 |
| **LightGCN** (Graph Neural Network) | 8.223 | 5.309 | 0.019 | 0.075 |
| **GRIP (Proprietary Engine)** | 8.320 | 5.137 | **0.044** | **0.162** |

---

## Conversational Assistant Module (Chatbot & Tool Calling)

The assistant operates as a stateless `POST /api/chat` endpoint with dynamic session history management stored in server memory (`sessions_db`). It uses the `openai/gpt-oss-20b` model served via **GroqCloud API (LPU)**.

- **Tool Calling Loop:** The Flask controller decodes JSON tool-call requests generated by the LLM, executes backend functions, and injects the results back into the conversation context until the final response is generated:
  - `search_products` – parameterized SQL queries (`ILIKE`, `AVG(rating)` aggregation, sorting by price or rating) against PostgreSQL.
  - `check_order_status` – order status lookup using the `COUNT(*) OVER()` window function, capped at the 10 most recent orders.
  - `get_recommendations` – direct in-memory invocation of the **GRIP** engine to present personalized recommendations within the dialogue.
- **Access Control & Security:** When an unauthenticated user (`guest`) is detected, the server strips the `check_order_status` and `get_recommendations` tool schemas from the API payload, systematically preventing the model from invoking sensitive database functions.
- **Hallucination Control & UX:** A strict system prompt enforces concise Polish responses, renders product cards strictly from database IDs using the `[PRODUKT:ID]` tag, and requires every product response to end with a narrowing follow-up question.

### Functional Test Results (5 Scenarios × 10 Iterations)

| Scenario | Test Scope | Pass Rate | Avg. Latency |
| :--- | :--- | :---: | :---: |
| **T01** | Sensitive tool access denial (`guest`) | 100% (10/10) | 0.81 s |
| **T02** | Database product search (`search_products`) | 100% (10/10) | 6.48 s |
| **T03** | Personalized recommendations (`get_recommendations` / GRIP) | 100% (10/10) | 13.39 s |
| **T04** | Order status lookup in PostgreSQL (`check_order_status`) | 100% (10/10) | 1.39 s |
| **T05** | Empty request validation (HTTP 400 in Flask) | 100% (10/10) | 0.00 s |

---

## Cascading ETL & Data Augmentation Pipeline

To simulate a realistic Polish marketplace environment (based on the *E-commerce Business Transaction* dataset: 4,000 users, 3,768 products, 200,000 reviews), a multi-stage data pipeline was implemented:

- **Translation & Entity Generation:** Cached product name translation (Google Translator / MyMemory) and synthetic generation of seller profiles, payments, and logistics providers (`Faker`).
- **Hybrid Categorization:** Rule-based mapping (RegEx) assisted by a locally hosted **Llama 3 (Ollama)** model for ambiguous items.
- **Visual Pipeline (NLP + Computer Vision):** Noun extraction (**spaCy** `en_core_web_sm`) and compound word splitting (**WordNinja**) → image retrieval (DuckDuckGo / Bing) → zero-shot verification via the multimodal **CLIP (`openai/clip-vit-base-patch32`)** neural network with an instant-accept threshold of `> 85%` and JPEG optimization (`Pillow`).
- **Fault-Tolerant Migration:** Uploading products and images (`multipart/form-data`) via REST API with 3x retry logic, JSON checkpointing, and a direct PostgreSQL SQL fallback with automatic sequence synchronization (`setval`).

---

## REST API & Tech Stack

### Endpoints
- `GET /api/recommend/<int:user_id>` – returns a JSON list of TOP-10 personalized recommendations from the GRIP engine.
- `POST /api/chat` – accepts `{ "user_id": "...", "message": "..." }`, handling session memory, authorization, and the Tool Calling loop.

### Tech Stack
- **Backend & Database:** Python 3, Flask, Flask-CORS, PostgreSQL (`psycopg2`)
- **Machine Learning & Graphs:** Scikit-Learn, SciPy, NetworkX, Pandas, NumPy, PyTorch
- **NLP, LLM & Computer Vision:** GroqCloud API (OpenAI SDK), Hugging Face Transformers (CLIP), spaCy, WordNinja, Ollama (Llama 3), Pillow

---

## Repository Structure

### Production Microservice (`MarketPlace_X/ChatBotAI_rekomendacje/`)
- [`MarketPlace_X/ChatBotAI_rekomendacje/app.py`](MarketPlace_X/ChatBotAI_rekomendacje/app.py) – Main Flask REST API microservice integrating the GRIP engine (`/api/recommend/<user_id>`) and the LLM Conversational Assistant (`/api/chat`).
- [`MarketPlace_X/ChatBotAI_rekomendacje/Hybrid_Recommender.py`](MarketPlace_X/ChatBotAI_rekomendacje/Hybrid_Recommender.py) – Production API implementation of the **GRIP** hybrid recommendation engine (`HybridRecommender` class).
- [`MarketPlace_X/ChatBotAI_rekomendacje/bot_config.py`](MarketPlace_X/ChatBotAI_rekomendacje/bot_config.py) – System prompt and Tool Calling function schemas for the LLM assistant.
- [`MarketPlace_X/ChatBotAI_rekomendacje/database.py`](MarketPlace_X/ChatBotAI_rekomendacje/database.py) – Parameterized PostgreSQL queries for order status lookup and product search.
- [`MarketPlace_X/ChatBotAI_rekomendacje/test_chatbot.py`](MarketPlace_X/ChatBotAI_rekomendacje/test_chatbot.py) – Automated functional and latency test suite (scenarios T01–T05).

### Offline Research, Evaluation & ETL (`Algorytmy_rekomendacyjne_i_tworzenie_danych/`)
- [`Algorytmy_rekomendacyjne_i_tworzenie_danych/Hybrid_Recommender.py`](Algorytmy_rekomendacyjne_i_tworzenie_danych/Hybrid_Recommender.py) – Full experimental implementation of GRIP including offline metric evaluation (`RMSE`, `MAE`, `Recall@10`, `NDCG@10`).
- [`Algorytmy_rekomendacyjne_i_tworzenie_danych/`](Algorytmy_rekomendacyjne_i_tworzenie_danych/) – Scripts for baseline recommendation models (IBCF, PPR, LightGCN), data augmentation, and CLIP-based product image validation.

---

## Installation & Setup

### 1. Integration with the Main Platform (PHP Backend)
The core **TradeNest** platform (web frontend, PHP backend, and full database configuration) was developed as part of a prior engineering thesis and is available in a separate repository:
- **Main Repository:** [https://github.com/PChatys/Tradnes_Engineering_Project_Official](https://github.com/PChatys/Tradnes_Engineering_Project_Official)

To run the complete ecosystem, set up and launch the PHP application and **PostgreSQL** database (`MarketPlace_X` schema) following the instructions in the repository above, then start this AI microservice.

### 2. Clone Repository & Virtual Environment
```bash
git clone [https://github.com/PChatys/TradeNest-CRS-GRIP-and-LLM-Assistant.git](https://github.com/PChatys/TradeNest-CRS-GRIP-and-LLM-Assistant.git)
cd TradeNest-CRS-GRIP-and-LLM-Assistant

python -m venv venv
# Windows:
venv\Scripts\activate
# Linux / macOS:
source venv/bin/activate
```

### 3. Install Dependencies
```bash
pip install flask flask-cors psycopg2-binary pandas numpy scipy scikit-learn networkx openai requests tqdm
```

*(Optional – required only for the offline data augmentation and CLIP image validation pipeline)*:
```bash
pip install torch transformers pillow spacy wordninja ddgs
python -m spacy download en_core_web_sm
```

### 4. Configuration
Before running, configure your PostgreSQL credentials (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_SCHEMA`) in `MarketPlace_X/ChatBotAI_rekomendacje/database.py` and `MarketPlace_X/ChatBotAI_rekomendacje/Hybrid_Recommender.py`, as well as your GroqCloud API key in `MarketPlace_X/ChatBotAI_rekomendacje/app.py` (storing credentials in environment variables via `.env` is recommended).

### 5. Run the Microservice
Navigate to the microservice directory and start the Flask API server (loads the **GRIP** engine into RAM and exposes both endpoints on port `5000`):
```bash
cd MarketPlace_X/ChatBotAI_rekomendacje
python app.py
```

### 6. Example API Requests

**Fetch TOP-10 Recommendations (GRIP):**
```bash
curl -X GET [http://127.0.0.1:5000/api/recommend/14911](http://127.0.0.1:5000/api/recommend/14911)
```

**Chat with the Assistant (Chatbot + Tool Calling):**
```bash
curl -X POST [http://127.0.0.1:5000/api/chat](http://127.0.0.1:5000/api/chat) \
  -H "Content-Type: application/json" \
  -d '{"user_id": "14911", "message": "Co możesz mi polecić na podstawie moich wcześniejszych zakupów?"}'
```

### 7. Testing & Evaluation Scripts
- **Chatbot functional and latency tests (scenarios T01–T05):**
  ```bash
  python MarketPlace_X/ChatBotAI_rekomendacje/test_chatbot.py
  ```
- **GRIP offline model evaluation (RMSE, MAE, Recall@10, NDCG@10):**
  ```bash
  python Algorytmy_rekomendacyjne_i_tworzenie_danych/Hybrid_Recommender.py
  ```

---

## Scientific Publication

> **Chatys P., Biegański K., Ratajczak-Ropel E.:** *Hybrid Graph-Factorization Recommendation Algorithm for E-Commerce*, Gdynia Maritime University, KES 2026 *(in publication in Procedia Computer Science)*.

---

## Authors & Contributions

This project was developed collaboratively as part of a Master's thesis at **Gdynia Maritime University** under the supervision of **dr hab. Ewa Ratajczak-Ropel**.

- **Patryk Chatys** *(Author & System Architect)*
  - Designed the architecture and core logic of the proprietary **GRIP** (*Graph-based Representational Item-based Profile-driven*) hybrid engine (late fusion concept, masking and normalization pipeline, Gaussian profiling module for user budget and product condition, and cold-start handling).
  - Designed the architecture of the **conversational assistant (Chatbot)** module based on a **Tool Calling** loop, external API integration (GroqCloud LPU), and *Role-Based Tool Filtering*.
  - Independently implemented graph-based and neural baseline models (**Personalized PageRank**, **LightGCN**) and developed the theoretical foundations of recommender systems.
  - Conducted experimental research, fusion weight calibration, hyperparameter tuning, and comprehensive model validation.
  - Co-author of the scientific paper presenting the GRIP algorithm at **KES 2026**.

- **Kacper Biegański** *(Co-author)*
  - Assisted in designing the architecture and implementing the **conversational assistant (Chatbot)** module based on **Tool Calling**, GroqCloud LPU integration, and *Role-Based Tool Filtering*.
  - Supported implementation and integration of system components (development work on the GRIP engine, REST API layer, and IBCF model).
  - Defined quality evaluation metrics (RMSE, MAE, Recall@10, NDCG@10) and participated in comparative analysis and functional testing of the assistant.
  - Co-author of the scientific paper presenting the GRIP algorithm at **KES 2026**.
