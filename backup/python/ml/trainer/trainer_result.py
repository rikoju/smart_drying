"""
=========================================================

SMART DRYING MONITORING SYSTEM

TRAINER RESULT

=========================================================

Container hasil training.

=========================================================
"""

from dataclasses import dataclass


@dataclass

class TrainerResult:

    model: object = None

    accuracy: float = 0.0

    precision: float = 0.0

    recall: float = 0.0

    f1: float = 0.0

    oob_score: float = 0.0

    training_time: float = 0.0

    feature_count: int = 0

    train_sample: int = 0

    test_sample: int = 0

    prediction=None

    probability=None