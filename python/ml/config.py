"""
=========================================================

SMART DRYING MONITORING SYSTEM

ULTRA-MAXIMUM ENTERPRISE MACHINE LEARNING CONFIGURATION (LEVEL 100)

=========================================================
"""

# =====================================================
# RANDOM FOREST ULTRA-MAXIMUM HYPER-PARAMETERS
# =====================================================

RANDOM_STATE = 42

TEST_SIZE = 0.20

# 1,000 High-Capacity Decision Trees for Maximum Ensemble Intelligence
N_ESTIMATORS = 1000

# ExtraTrees Secondary Ensemble (500 Estimators)
EXTRA_TREES_ESTIMATORS = 500

# Ultra-Deep Decision Boundary Resolution
MAX_DEPTH = 30

MIN_SAMPLES_SPLIT = 2

MIN_SAMPLES_LEAF = 1

CRITERION = "entropy"

OOB_SCORE = True

N_JOBS = -1

# =====================================================
# MODEL & ARTIFACT PATHS
# =====================================================

MODEL_NAME = "random_forest.joblib"

TARGET_COLUMN = "label"

# =====================================================
# FEATURE COLUMNS
# =====================================================

FEATURE_COLUMNS = [
    "temperature",
    "humidity",
    "pressure",
    "ldradc",
    "rain_adc",
    "delta_pressure",
    "bmkg_temperature",
    "bmkg_humidity",
    "bmkg_pressure",
    "bmkg_wind_speed",
    "bmkg_wind_direction",
    "bmkg_cloud_cover",
    "bmkg_visibility",
    "bmkg_precipitation"
]