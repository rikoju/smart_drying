"""
=========================================================

TEST WINDOW SAMPLE

=========================================================
"""

from read_fusion import read_fusion
from ml.data.label_builder import LabelBuilder

from ml.data.window_buffer import WindowBuffer
from ml.data.window_sample import WindowSample


fusion = read_fusion()

df = LabelBuilder().build(fusion)

buffer = WindowBuffer()

builder = WindowSample()

for _, row in df.iterrows():

    buffer.push(

        row.to_dict()

    )

    if buffer.ready():

        sample = builder.build(

            buffer.get(),

            row["label"]

        )

        print()

        print("=" * 60)
        print("WINDOW SAMPLE")
        print("=" * 60)

        print()

        print("Timestamp")

        print(

            sample["timestamp"]

        )

        print()

        print("Label")

        print(

            sample["label"]

        )

        print()

        print("Feature")

        print(

            len(

                sample["feature"]

            )

        )

        print()

        for k, v in list(

            sample["feature"].items()

        )[:15]:

            print(

                k,

                "=",

                v

            )

        break