"""
=========================================================

TEST WINDOW FEATURE

=========================================================
"""

from ml.config import FEATURE_COLUMNS
from ml.data.window_feature import WindowFeature


def main():

    feature = WindowFeature()

    columns = feature.show(FEATURE_COLUMNS)

    print()

    print("=" * 60)
    print("TOTAL WINDOW FEATURE")
    print("=" * 60)
    print()

    print(len(columns))


if __name__ == "__main__":

    main()