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

# Urutan suffix dari paling lama ke paling baru
DERIVED_WINDOW_ORDER = ["t_45", "t_30", "t_15", "t"]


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

        # =====================================================
        # DERIVED WINDOW FEATURES
        # Menambahkan fitur turunan antar-timestep:
        # - delta_total : perubahan dari t_45 → t
        # - delta_last  : perubahan dari t_15 → t
        # - win_mean    : rata-rata seluruh window
        # - win_slope   : slope linier (t - t_45) / 3
        # =====================================================

        for column in FEATURE_COLUMNS:

            vals = [
                mapping[s][column]
                for s in DERIVED_WINDOW_ORDER
                if s in mapping
            ]

            if len(vals) == 4:

                v45, v30, v15, vt = vals

                feature[f"{column}_delta_total"] = vt - v45

                feature[f"{column}_delta_last"]  = vt - v15

                feature[f"{column}_win_mean"]    = (v45 + v30 + v15 + vt) / 4

                feature[f"{column}_win_slope"]   = (vt - v45) / 3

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