"""
=========================================================

SMART DRYING MONITORING SYSTEM

RANDOM FOREST PREDICTION API SERVER (FLASK)

=========================================================
"""

import os
import json
import joblib
import pandas as pd
from flask import Flask, request, jsonify, send_file
from sqlalchemy import text
from database import engine

app = Flask(__name__)

def log_system(source, log_level, message, details=None):
    try:
        details_str = json.dumps(details) if details is not None else None
        with engine.begin() as conn:
            conn.execute(
                text("INSERT INTO system_logs (source, log_level, message, details) VALUES (:source, :level, :message, :details)"),
                {"source": source, "level": log_level, "message": message, "details": details_str}
            )
    except Exception as e:
        print(f"Failed to write system log: {e}")

# Tentukan path model dan output
MODEL_PATH = os.path.join(os.path.dirname(__file__), "ml", "model", "rf_model.joblib")
METRICS_PATH = os.path.join(os.path.dirname(__file__), "output", "metrics.json")
CONFUSION_MATRIX_PATH = os.path.join(os.path.dirname(__file__), "output", "confusion_matrix.png")
FEATURE_IMPORTANCE_PATH = os.path.join(os.path.dirname(__file__), "output", "feature_importance.png")


model = None

# Muat model saat server dinyalakan
if os.path.exists(MODEL_PATH):
    try:
        model = joblib.load(MODEL_PATH)
        print("=========================================")
        print("Model Random Forest berhasil dimuat!")
        print(f"Path: {MODEL_PATH}")
        print("=========================================")
    except Exception as e:
        print(f"Error memuat model dari {MODEL_PATH}: {e}")
else:
    print("=========================================")
    print(f"Peringatan: Model tidak ditemukan di {MODEL_PATH}!")
    print("Silakan jalankan train_rf.py terlebih dahulu.")
    print("=========================================")


@app.route("/health", methods=["GET"])
def health():
    return jsonify({
        "status": "healthy",
        "model_loaded": model is not None
    })


@app.route("/train", methods=["POST"])
def train():
    try:
        import sys
        # Clear cached modules to force reload from disk
        for key in list(sys.modules.keys()):
            if key.startswith('ml') or key == 'train_rf':
                del sys.modules[key]
        
        sys.path.append(os.path.dirname(__file__))
        import train_rf
        
        log_system("PYTHON", "INFO", "Memulai pelatihan ulang model Random Forest secara otomatis.")
        
        # Run training pipeline
        train_rf.main()
        
        # Reload the model in memory
        global model
        if os.path.exists(MODEL_PATH):
            model = joblib.load(MODEL_PATH)
            print("Model Random Forest berhasil dimuat ulang setelah training!")
        else:
            return jsonify({"success": False, "error": "Model file not found after training."}), 500
        
        # Read the metadata
        metadata = {}
        metadata_file = os.path.join(os.path.dirname(__file__), "ml", "model", "model_metadata.json")
        if os.path.exists(metadata_file):
            with open(metadata_file, "r", encoding="utf-8") as f:
                metadata = json.load(f)
                
        metrics = metadata.get("metrics", {})
        acc = metrics.get("accuracy", 0.0)
        oob = metrics.get("oob_score", 0.0)
        
        log_system("PYTHON", "SUCCESS", f"Model Random Forest berhasil dilatih kembali. Akurasi: {acc*100:.2f}%, OOB: {oob*100:.2f}%", metadata)
        
        return jsonify({
            "success": True,
            "message": "Model Random Forest berhasil dilatih ulang dan dimuat.",
            "metrics": metrics
        })
        
    except Exception as e:
        import traceback
        err_msg = str(e)
        tb = traceback.format_exc()
        log_system("PYTHON", "ERROR", f"Gagal melatih ulang model Random Forest: {err_msg}", {"traceback": tb})
        return jsonify({"success": False, "error": err_msg}), 500


@app.route("/predict", methods=["POST"])
def predict():
    if model is None:
        return jsonify({"success": False, "error": "Model Random Forest belum dimuat di server."}), 500

    try:
        data = request.get_json()

        # Validasi payload data
        if not data or "features" not in data:
            return jsonify({"success": False, "error": "Payload tidak valid. Butuh key 'features'."}), 400

        features_dict = data["features"]

        # Konversi dict fitur ke pandas DataFrame untuk mencocokkan urutan kolom
        df_input = pd.DataFrame([features_dict])

        # Align with model expected feature columns if present
        if hasattr(model, 'feature_names_in_'):
            for col in model.feature_names_in_:
                if col not in df_input.columns:
                    df_input[col] = 0.0
            df_input = df_input[model.feature_names_in_]

        # Jalankan prediksi kelas (0: NORMAL, 1: RAIN)
        prediction = int(model.predict(df_input)[0])

        # Hitung probabilitas prediksi masing-masing kelas
        probabilities = model.predict_proba(df_input)[0]

        # Probabilitas hujan (kelas 1)
        rain_probability = float(probabilities[1]) if len(probabilities) > 1 else 0.0

        return jsonify({
            "success": True,
            "prediction": prediction,
            "prediction_label": "RAIN" if prediction == 1 else "NORMAL",
            "probability": rain_probability * 100.0  # Konversi ke persen (0 - 100%)
        })

    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


@app.route("/metrics", methods=["GET"])
def get_metrics():
    if not os.path.exists(METRICS_PATH):
        return jsonify({"success": False, "error": "Berkas metrics.json tidak ditemukan."}), 404
    
    try:
        with open(METRICS_PATH, "r", encoding="utf-8") as f:
            metrics_data = json.load(f)
        return jsonify({
            "success": True,
            "metrics": metrics_data
        })
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


@app.route("/confusion-matrix", methods=["GET"])
def get_confusion_matrix():
    if not os.path.exists(CONFUSION_MATRIX_PATH):
        return jsonify({"success": False, "error": "Grafik confusion matrix belum dibuat."}), 404
    
    try:
        return send_file(CONFUSION_MATRIX_PATH, mimetype="image/png")
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


@app.route("/feature-importance", methods=["GET"])
def get_feature_importance():
    if not os.path.exists(FEATURE_IMPORTANCE_PATH):
        return jsonify({"success": False, "error": "Grafik feature importance belum dibuat."}), 404
    
    try:
        return send_file(FEATURE_IMPORTANCE_PATH, mimetype="image/png")
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500
@app.route("/rf-details", methods=["GET"])
def rf_details():
    if model is None:
        return jsonify({"success": False, "error": "Model Random Forest belum dimuat."}), 500
    
    try:
        estimators = model.estimators_
        trees_info = []
        for i, est in enumerate(estimators):
            trees_info.append({
                "tree_index": i,
                "max_depth": est.tree_.max_depth,
                "node_count": est.tree_.node_count
            })
            
        # Read the training metadata file
        metadata = {}
        metadata_file = os.path.join(os.path.dirname(__file__), "ml", "model", "model_metadata.json")
        if os.path.exists(metadata_file):
            with open(metadata_file, "r", encoding="utf-8") as f:
                metadata = json.load(f)

        return jsonify({
            "success": True,
            "n_estimators": len(estimators),
            "trees": trees_info,
            "metadata": metadata
        })
    except Exception as e:
        return jsonify({"success": False, "error": str(e)}), 500


@app.after_request
def add_cors_headers(response):
    response.headers['Access-Control-Allow-Origin'] = '*'
    response.headers['Access-Control-Allow-Headers'] = 'Content-Type'
    response.headers['Access-Control-Allow-Methods'] = 'GET, POST, OPTIONS'
    return response


if __name__ == "__main__":
    # Jalankan server Flask pada port 5000 (sesuai setting RF_API=http://127.0.0.1:5000 di .env)
    app.run(host="127.0.0.1", port=5000, debug=True)
