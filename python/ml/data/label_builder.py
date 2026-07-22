"""
=========================================================

SMART DRYING MONITORING SYSTEM

LABEL BUILDER

=========================================================

Membangun target Machine Learning
berdasarkan kondisi hujan
30 menit ke depan.

Interval Sensor

15 menit

Prediction Horizon

30 menit

=========================================================
"""

import pandas as pd


class LabelBuilder:

    """
    =============================================
    Constructor
    =============================================
    """

    def __init__(

        self,

        horizon=2,

        threshold=600

    ):

        self.horizon = horizon

        self.threshold = threshold

    """
    =============================================
    Build Label
    =============================================
    """

    def build(

        self,

        df

    ):

        dataframe = df.copy()

        print()

        print("=" * 60)

        print("LABEL BUILDER")

        print("=" * 60)

        print()

        print(

            "Prediction Horizon :",

            self.horizon * 15,

            "Minute"

        )

        print(

            "Rain Threshold     :",

            self.threshold

        )

        print()

        # =========================================
        # Future Rain ADC
        # =========================================

        dataframe["future_rain_adc"] = (

            dataframe["rain_adc"]

            .shift(

                -self.horizon

            )

        )

        # =========================================
        # Binary Label
        # =========================================

        dataframe["label"] = (

            dataframe["future_rain_adc"]

            <=

            self.threshold

        ).astype(int)

        # =========================================
        # Remove Tail
        # =========================================

        dataframe = dataframe.dropna(

            subset=[

                "future_rain_adc"

            ]

        )

        dataframe[

            "future_rain_adc"

        ] = dataframe[

            "future_rain_adc"

        ].astype(

            int

        )

        print(

            "Total Data :",

            len(dataframe)

        )

        print()

        print(

            dataframe[

                [

                    "sensor_time",

                    "rain_adc",

                    "future_rain_adc",

                    "label"

                ]

            ].head(

                10

            )

        )

        print()

        print("=" * 60)

        print(

            "LABEL DISTRIBUTION"

        )

        print("=" * 60)

        print()

        print(

            dataframe[

                "label"

            ].value_counts()

        )

        print()

        return dataframe