"""
=========================================================

SMART DRYING MONITORING SYSTEM

TIME SERIES FEATURE ENGINE

=========================================================

Mengubah feature biasa menjadi
feature Sliding Window.

Contoh

temperature
↓

temperature_t
temperature_t_15
temperature_t_30
temperature_t_45

=========================================================
"""

from ml.data.window_config import WINDOW_NAMES


class WindowFeature:

    def __init__(self):

        pass

    # =====================================================
    # BUILD FEATURE NAME
    # =====================================================

    def build(self, feature_columns):

        columns = []

        for feature in feature_columns:

            for window in WINDOW_NAMES:

                columns.append(

                    f"{feature}_{window}"

                )

        return columns

    # =====================================================
    # PRINT
    # =====================================================

    def show(self, feature_columns):

        cols = self.build(

            feature_columns

        )

        print()

        print("=" * 60)

        print("WINDOW FEATURE")

        print("=" * 60)

        print()

        print("Original Feature")

        print(len(feature_columns))

        print()

        print(feature_columns)

        print()

        print("Window Feature")

        print(len(cols))

        print()

        for c in cols:

            print(c)

        print()

        return cols