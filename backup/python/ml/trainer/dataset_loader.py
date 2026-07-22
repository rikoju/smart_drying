"""
=========================================================

SMART DRYING MONITORING SYSTEM

DATASET LOADER

=========================================================

Memvalidasi dataset sebelum training
Random Forest.

=========================================================
"""

import pandas as pd


class DatasetLoader:

    def __init__(self):

        self.feature_columns = None

        self.label_column = "label"

    # =====================================================
    # LOAD
    # =====================================================

    def load(self, dataset):

        if isinstance(dataset, str):

            df = pd.read_csv(dataset)

        else:

            df = dataset.copy()

        return self.validate(df)

    # =====================================================
    # VALIDATE
    # =====================================================

    def validate(self, df):

        print()

        print("=" * 60)
        print("DATASET VALIDATION")
        print("=" * 60)

        print()

        rows = len(df)

        cols = len(df.columns)

        print("Rows       :", rows)
        print("Columns    :", cols)

        print()

        duplicate = df.duplicated().sum()

        missing = df.isna().sum().sum()

        print("Duplicate  :", duplicate)
        print("Missing    :", missing)

        if duplicate > 0:

            print()

            print("Removing duplicate ...")

            df = df.drop_duplicates()

        if missing > 0:

            print()

            print("Removing missing ...")

            df = df.dropna()

        self.feature_columns = [

            c

            for c in df.columns

            if c not in [

                "timestamp",

                self.label_column

            ]

        ]

        print()

        print("Feature :", len(self.feature_columns))

        print("Label   :", self.label_column)

        print()

        print("=" * 60)

        print("DATASET READY")

        print("=" * 60)

        print()

        return df

    # =====================================================
    # X
    # =====================================================

    def get_x(self, df):

        return df[

            self.feature_columns

        ]

    # =====================================================
    # y
    # =====================================================

    def get_y(self, df):

        return df[

            self.label_column

        ]