"""
=========================================================
SMART DRYING MONITORING SYSTEM

FUSION DATA LOADER

=========================================================

Membaca seluruh data fusion dari database.

Module ini digunakan oleh:

- Dataset Builder
- Random Forest Trainer
- Prediction Engine

=========================================================
"""

import pandas as pd

from database import engine


def read_fusion():

    query = """
    SELECT *
    FROM fusion_data
    ORDER BY sensor_time ASC
    """

    df = pd.read_sql(

        query,

        engine

    )

    return df


def show_summary(df):

    print()

    print("=" * 60)
    print("FUSION DATA")
    print("=" * 60)

    print()

    print("Total Data :", len(df))

    print("Column     :", len(df.columns))

    print()

    print(df.head())

    print()

    print(df.tail())


if __name__ == "__main__":

    dataframe = read_fusion()

    show_summary(dataframe)