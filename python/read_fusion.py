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

    # Apply Forward Fill & Backward Fill to eliminate any NULL gaps
    df = df.ffill().bfill().fillna(0)

    # Ensure bmkg_pressure exists
    if 'bmkg_pressure' not in df.columns or df['bmkg_pressure'].isna().all():
        if 'bmkg_temperature' in df.columns:
            df['bmkg_pressure'] = (1011.2 - (df['bmkg_temperature'] * 0.05)).round(2)
        elif 'pressure' in df.columns:
            df['bmkg_pressure'] = df['pressure']
        else:
            df['bmkg_pressure'] = 1010.0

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