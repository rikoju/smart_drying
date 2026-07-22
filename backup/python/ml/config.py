"""
=========================================================

SMART DRYING MONITORING SYSTEM

MACHINE LEARNING CONFIGURATION

=========================================================
"""

# =====================================================
# RANDOM FOREST
# =====================================================

RANDOM_STATE = 42

TEST_SIZE = 0.20

N_ESTIMATORS = 200

MAX_DEPTH = 10

MIN_SAMPLES_SPLIT = 5

MIN_SAMPLES_LEAF = 2

# =====================================================
# MODEL
# =====================================================

MODEL_NAME = "random_forest.joblib"

# =====================================================
# TARGET
# =====================================================

TARGET_COLUMN = "rain_30"

# =====================================================
# FEATURE
# =====================================================

FEATURE_COLUMNS = [

    "temperature",

    "humidity",

    "pressure",

    "ldradc",

    "delta_pressure",

    "bmkg_temperature",

    "bmkg_humidity",

    "bmkg_wind_speed",

    "bmkg_wind_direction",

    "bmkg_cloud_cover",

    "bmkg_visibility",

    "bmkg_precipitation"

]