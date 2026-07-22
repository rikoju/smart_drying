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

# Base settings
N_ESTIMATORS = 300
CRITERION = "gini"
BOOTSTRAP = True
MAX_FEATURES = "sqrt"
CLASS_WEIGHT = "balanced_subsample"
RANDOM_STATE = 42
N_JOBS = -1
OOB_SCORE = True # OOB Score enabled for bagging evaluation

PARAM_GRID = {
    'n_estimators': [200, 300],
    'max_depth': [12, 15, 20, None],
    'min_samples_split': [2, 4],
    'min_samples_leaf': [1, 2],
    'class_weight': ['balanced', 'balanced_subsample']
}

# Cross Validation Splits (Time-Series Split for Meteorology)
CV_SPLITS = 5
N_ITER_SEARCH = 40 # Number of random combinations to try


# Dataset config
TEST_SIZE = 0.20

# Diubah ke True agar data training dan testing tersebar merata
SHUFFLE = True

# Stratify diubah ke True agar persentase kelas seimbang di train dan test set
STRATIFY = True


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