"""
=========================================================

SMART DRYING MONITORING SYSTEM
UNIFIED PYTHON CONTROL RUNNER (FLASK SERVER & TRAINING PIPELINE)

=========================================================
"""

import os
import sys

# Append current directory to path
sys.path.append(os.path.dirname(os.path.abspath(__file__)))

import train_rf
from app import app, MODEL_PATH

if __name__ == "__main__":
    print("=========================================================")
    print("SMART DRYING MONITORING SYSTEM - ML CONTROLLER")
    print("=========================================================")

    # Step 1: Run Initial Training if model is missing
    if not os.path.exists(MODEL_PATH):
        print("\n[INisialisasi] Model Random Forest tidak ditemukan.")
        print("Menjalankan pipeline training awal pada database...")
        try:
            train_rf.main()
            if os.path.exists(MODEL_PATH):
                print("[Sukses] Model Random Forest berhasil dilatih dan disimpan.")
            else:
                print("[Gagal] Berkas model tidak terbentuk setelah training.")
                sys.exit(1)
        except Exception as e:
            print(f"\n[Gagal] Kesalahan selama training awal: {e}")
            sys.exit(1)
    else:
        print("\n[Inisialisasi] Model Random Forest ditemukan di disk. Melewati training awal.")

    # Step 2: Run Web API Server
    print("\n[Inisialisasi] Menjalankan Server Flask untuk API Prediksi & Training...")
    print("Mengupayakan listening di http://127.0.0.1:5000")
    print("=========================================================")
    
    # Disable debug mode to prevent double initialization threads
    app.run(host="127.0.0.1", port=5000, debug=False)
