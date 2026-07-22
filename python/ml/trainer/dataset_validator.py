"""
=========================================================

SMART DRYING MONITORING SYSTEM

DATASET VALIDATOR

=========================================================

Melakukan validasi dataset sebelum
Random Forest dilatih.

=========================================================
"""

import numpy as np

from ml.trainer.validation_result import ValidationResult


class DatasetValidator:

    """
    =====================================================
    VALIDATE
    =====================================================
    """

    def validate(self, X, y):

        result = ValidationResult()

        result.sample_count = len(X)

        result.feature_count = X.shape[1]

        result.duplicate_count = int(

            X.duplicated().sum()

        )

        result.missing_count = int(

            X.isna().sum().sum()

        )

        result.infinite_count = int(

            np.isinf(

                X.to_numpy()

            ).sum()

        )

        result.unique_label = int(

            y.nunique()

        )

        variance = X.var()

        zero_variance = variance[

            variance == 0

        ]

        result.zero_variance_count = len(

            zero_variance

        )

        # =================================================
        # ERROR
        # =================================================

        if result.missing_count > 0:

            result.success = False

            result.errors.append(

                f"Missing value : {result.missing_count}"

            )

        if result.duplicate_count > 0:

            result.success = False

            result.errors.append(

                f"Duplicate row : {result.duplicate_count}"

            )

        if result.infinite_count > 0:

            result.success = False

            result.errors.append(

                f"Infinite value : {result.infinite_count}"

            )

        # =================================================
        # WARNING
        # =================================================

        if result.unique_label < 2:

            result.warnings.append(

                "Dataset hanya memiliki SATU kelas. Random Forest belum dapat dilatih."

            )

        if result.zero_variance_count > 0:

            result.warnings.append(

                f"{result.zero_variance_count} feature memiliki variance = 0"

            )

        # =================================================
        # LOG
        # =================================================

        print()

        print("=" * 60)

        print("DATASET VALIDATOR")

        print("=" * 60)

        print()

        print("Sample            :", result.sample_count)

        print("Feature           :", result.feature_count)

        print("Duplicate         :", result.duplicate_count)

        print("Missing           :", result.missing_count)

        print("Infinite          :", result.infinite_count)

        print("Unique Label      :", result.unique_label)

        print("Zero Variance     :", result.zero_variance_count)

        # =================================================
        # WARNING
        # =================================================

        if result.warnings:

            print()

            print("=" * 60)

            print("WARNING")

            print("=" * 60)

            print()

            for warning in result.warnings:

                print("-", warning)

        # =================================================
        # ERROR
        # =================================================

        if result.errors:

            print()

            print("=" * 60)

            print("ERROR")

            print("=" * 60)

            print()

            for error in result.errors:

                print("-", error)

        print()

        print("=" * 60)

        if result.success:

            print("DATASET VALID")

        else:

            print("DATASET INVALID")

        print("=" * 60)

        print()

        return result