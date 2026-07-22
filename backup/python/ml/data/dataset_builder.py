"""
=========================================================

SMART DRYING MONITORING SYSTEM

DATASET BUILDER

=========================================================

Membangun dataset Machine Learning
menggunakan Sliding Window.

Input

Fusion Dataset

Output

Training Dataset

=========================================================
"""

import pandas as pd

from ml.data.window_buffer import WindowBuffer
from ml.data.window_sample import WindowSample


class DatasetBuilder:

    """
    ================================================
    Constructor
    ================================================
    """

    def __init__(self):

        self.buffer = WindowBuffer()

        self.builder = WindowSample()

    """
    ================================================
    Build Dataset
    ================================================
    """

    def build(

        self,

        df

    ):

        samples = []

        total = len(df)

        print()

        print("=" * 60)
        print("TIME SERIES DATASET BUILDER")
        print("=" * 60)

        print()

        print("Input Row :", total)

        print()

        for index, row in df.iterrows():

            self.buffer.push(

                row.to_dict()

            )

            if not self.buffer.ready():

                continue

            sample = self.builder.build(

                self.buffer.get(),

                row["label"]

            )

            record = {}

            record["timestamp"] = sample["timestamp"]

            record.update(

                sample["feature"]

            )

            record["label"] = sample["label"]

            samples.append(

                record

            )

            print(

                f"\rBuilding {len(samples)}",

                end=""

            )

        print()

        print()

        dataset = pd.DataFrame(

            samples

        )

        print()

        print("=" * 60)

        print("DATASET FINISHED")

        print("=" * 60)

        print()

        print(

            "Total Sample :",

            len(dataset)

        )

        print(

            "Total Feature :",

            len(dataset.columns)-2

        )

        print()

        return dataset