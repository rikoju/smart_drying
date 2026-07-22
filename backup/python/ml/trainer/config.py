"""
=========================================================

SMART DRYING MONITORING SYSTEM

RANDOM FOREST CONFIGURATION

=========================================================

Konfigurasi global Random Forest.

Seluruh parameter model hanya boleh diubah
melalui file ini.

=========================================================
"""

from pathlib import Path


# =========================================================
# DIRECTORY
# =========================================================

BASE_DIR = Path(__file__).resolve().parents[2]

MODEL_DIR = BASE_DIR / "ml" / "model"

OUTPUT_DIR = BASE_DIR / "output"

MODEL_DIR.mkdir(parents=True, exist_ok=True)
OUTPUT_DIR.mkdir(parents=True, exist_ok=True)


# =========================================================
# RANDOM FOREST (BASE & GRID SEARCH)
# =========================================================

# Base settings (fallback if CV is skipped)
N_ESTIMATORS = 200
CRITERION = "gini"
BOOTSTRAP = True
MAX_FEATURES = "sqrt"
CLASS_WEIGHT = "balanced_subsample"
RANDOM_STATE = 42
N_JOBS = -1
OOB_SCORE = False # OOB cannot be easily used with RandomizedSearchCV

# Hyperparameter Grid for tuning (Intelligent self-adapting AI)
PARAM_GRID = {
    'n_estimators': [100, 200, 300],
    'max_depth': [None, 10, 20, 30],
    'min_samples_split': [2, 5, 10],
    'min_samples_leaf': [1, 2, 4],
    'class_weight': ['balanced', 'balanced_subsample']
}

# Cross Validation Splits (Time-Series Split for Meteorology)
CV_SPLITS = 3
N_ITER_SEARCH = 10 # Number of random combinations to try


# =========================================================
# DATASET
# =========================================================

TEST_SIZE = 0.20

# Diubah ke False agar data testing adalah 20% data *terakhir* (kronologis)
SHUFFLE = False

# Stratify harus False jika Shuffle = False
STRATIFY = False


# =========================================================
# MODEL FILE
# =========================================================

MODEL_NAME = "rf_model.joblib"

MODEL_PATH = MODEL_DIR / MODEL_NAME

METADATA_PATH = MODEL_DIR / "model_metadata.json"


# =========================================================
# OUTPUT FILE
# =========================================================

TRAINING_LOG = OUTPUT_DIR / "training_log.txt"

METRICS_JSON = OUTPUT_DIR / "metrics.json"

CLASSIFICATION_REPORT = OUTPUT_DIR / "classification_report.txt"

FEATURE_IMPORTANCE_CSV = OUTPUT_DIR / "feature_importance.csv"

FEATURE_IMPORTANCE_PNG = OUTPUT_DIR / "feature_importance.png"

CONFUSION_MATRIX_PNG = OUTPUT_DIR / "confusion_matrix.png"