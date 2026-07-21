"""
=========================================================

SMART DRYING MONITORING SYSTEM

VALIDATION RESULT

=========================================================

Objek hasil validasi dataset.

Digunakan oleh Trainer untuk menentukan
apakah training dapat dilanjutkan.

=========================================================
"""

from dataclasses import dataclass, field


@dataclass
class ValidationResult:

    # --------------------------------------------
    # Status
    # --------------------------------------------

    success: bool = True

    # --------------------------------------------
    # Informasi Dataset
    # --------------------------------------------

    sample_count: int = 0

    feature_count: int = 0

    duplicate_count: int = 0

    missing_count: int = 0

    infinite_count: int = 0

    unique_label: int = 0

    zero_variance_count: int = 0

    # --------------------------------------------
    # Detail
    # --------------------------------------------

    warnings: list = field(default_factory=list)

    errors: list = field(default_factory=list)