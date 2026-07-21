import os
import sys
import joblib
import pandas as pd
import json

CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
MODEL_PATH = os.path.join(CURRENT_DIR, "ml", "model", "rf_model.joblib")
METADATA_PATH = os.path.join(CURRENT_DIR, "ml", "model", "model_metadata.json")

if not os.path.exists(MODEL_PATH):
    print("Model belum ada.")
    exit()

model = joblib.load(MODEL_PATH)
with open(METADATA_PATH, "r") as f:
    meta = json.load(f)

print("METRIK PELATIHAN (HASIL BELAJAR AI):")
print(f"Accuracy : {meta['metrics']['accuracy'] * 100:.2f}%")
print(f"F1-Score : {meta['metrics']['f1_score'] * 100:.2f}%")
print(f"Precision: {meta['metrics']['precision'] * 100:.2f}%")
print(f"Recall   : {meta['metrics']['recall'] * 100:.2f}%")
print("\n")

# Kita akan buat 1 data cerah, dan 1 data hujan.
# Untuk memudahkan, kita cukup ambil 2 data asli dari database yang berbeda.
if CURRENT_DIR not in sys.path:
    sys.path.append(CURRENT_DIR)
from read_fusion import read_fusion
from ml.data.label_builder import LabelBuilder
from ml.data.dataset_builder import DatasetBuilder
from ml.trainer.dataset_loader import DatasetLoader

df = read_fusion()
lb = LabelBuilder()
df_labeled = lb.build(df)
db = DatasetBuilder()
df_dataset = db.build(df_labeled)
loader = DatasetLoader()
df_clean = loader.load(df_dataset)

X = loader.get_x(df_clean)
y = loader.get_y(df_clean)

# Cari 1 sampel hujan (label = 1) dan 1 sampel cerah (label = 0)
rain_sample = X[y == 1].iloc[-1:] if len(X[y == 1]) > 0 else None
sunny_sample = X[y == 0].iloc[-1:] if len(X[y == 0]) > 0 else None

print("PENGUJIAN PREDIKSI:")
if sunny_sample is not None:
    prob = model.predict_proba(sunny_sample)[0]
    print(f"Data Cerah (Label Asli = 0) -> Probabilitas Prediksi Hujan: {prob[1]*100:.2f}%")

if rain_sample is not None:
    prob = model.predict_proba(rain_sample)[0]
    print(f"Data Hujan (Label Asli = 1) -> Probabilitas Prediksi Hujan: {prob[1]*100:.2f}%")
