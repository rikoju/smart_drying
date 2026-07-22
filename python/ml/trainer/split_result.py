"""
=========================================================

SMART DRYING MONITORING SYSTEM

SPLIT RESULT

=========================================================

Container hasil pembagian dataset.

Digunakan oleh RandomForestTrainer.

=========================================================
"""

from dataclasses import dataclass

import pandas as pd


@dataclass
class SplitResult:

    # ---------------------------------------------
    # Dataset
    # ---------------------------------------------

    X_train: pd.DataFrame

    X_test: pd.DataFrame

    y_train: pd.Series

    y_test: pd.Series

    # ---------------------------------------------
    # Information
    # ---------------------------------------------

    train_sample: int

    test_sample: int

    train_ratio: float

    test_ratio: float

    feature_count: int