"""
=========================================================

TEST WINDOW SAMPLE

=========================================================
"""

from generator.weather_generator import WeatherGenerator
from generator.feature_generator import FeatureGenerator
from generator.label_generator import LabelGenerator

from ml.data.window_buffer import WindowBuffer
from ml.data.window_sample import WindowSample

generator = WeatherGenerator()

feature = FeatureGenerator()

label = LabelGenerator()

buffer = WindowBuffer()

builder = WindowSample()

df = generator.generate(

    total_rows=10

)

df = feature.process(df)

df = label.process(df)

for _, row in df.iterrows():

    buffer.push(

        row.to_dict()

    )

    if buffer.ready():

        sample = builder.build(

            buffer.get(),

            row["rain_30"]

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