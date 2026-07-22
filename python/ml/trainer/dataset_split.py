"""
=========================================================

SMART DRYING MONITORING SYSTEM

DATASET SPLITTER

=========================================================

Membagi dataset menjadi

Training

dan

Testing

=========================================================
"""

from sklearn.model_selection import train_test_split

from ml.trainer.config import (
    TEST_SIZE,
    RANDOM_STATE,
    SHUFFLE,
    STRATIFY
)

from ml.trainer.split_result import SplitResult


class DatasetSplitter:

    """
    =====================================================
    SPLIT
    =====================================================
    """

    def split(
        self,
        X,
        y
    ):

        print()

        print("=" * 60)

        print("TRAIN TEST SPLIT")

        print("=" * 60)

        print()

        if STRATIFY and y.nunique() >= 2:

            stratify = y

            print("Mode        : Stratified")

        else:

            stratify = None

            print("Mode        : Normal")

        print("Test Size   :", TEST_SIZE)

        print("Random State:", RANDOM_STATE)

        print()

        X_train, X_test, y_train, y_test = train_test_split(

            X,

            y,

            test_size=TEST_SIZE,

            random_state=RANDOM_STATE,

            shuffle=SHUFFLE,

            stratify=stratify

        )

        result = SplitResult(

            X_train=X_train,

            X_test=X_test,

            y_train=y_train,

            y_test=y_test,

            train_sample=len(X_train),

            test_sample=len(X_test),

            train_ratio=1 - TEST_SIZE,

            test_ratio=TEST_SIZE,

            feature_count=X.shape[1]

        )

        print("=" * 60)

        print("SPLIT FINISHED")

        print("=" * 60)

        print()

        print("Train Sample :", result.train_sample)

        print("Test Sample  :", result.test_sample)

        print("Feature      :", result.feature_count)

        print()

        print("Train Label")

        print(result.y_train.value_counts())

        print()

        print("Test Label")

        print(result.y_test.value_counts())

        print()

        return result