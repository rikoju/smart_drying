"""
=========================================================

SMART DRYING MONITORING SYSTEM

WINDOW SAMPLE

=========================================================

Mengubah WindowBuffer menjadi
1 sample Machine Learning.

Output

{

    feature,

    label,

    timestamp

}

=========================================================
"""

from ml.config import FEATURE_COLUMNS
from ml.data.window_config import WINDOW_NAMES


class WindowSample:

    def __init__(self):

        pass

    # =====================================================
    # BUILD FEATURE
    # =====================================================

    def build_feature(

        self,

        window

    ):

        feature = {}

        # window
        #
        # index 0 = t-45
        # index 1 = t-30
        # index 2 = t-15
        # index 3 = t

        mapping = {

            "t_45": window[0],

            "t_30": window[1],

            "t_15": window[2],

            "t": window[3]

        }

        for suffix in WINDOW_NAMES:

            row = mapping[suffix]

            for column in FEATURE_COLUMNS:

                feature[
                    f"{column}_{suffix}"
                ] = row[column]

        return feature

    # =====================================================
    # BUILD SAMPLE
    # =====================================================

    def build(

        self,

        window,

        target

    ):

        sample = {

            "timestamp":

                window[-1]["sensor_time"],

            "feature":

                self.build_feature(window),

            "label":

                target

        }

        return sample