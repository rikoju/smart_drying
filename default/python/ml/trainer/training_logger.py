"""
=========================================================

SMART DRYING MONITORING SYSTEM

TRAINING LOGGER

=========================================================

Logger sederhana untuk proses training.

Output:

- Console
- training_log.txt

=========================================================
"""

from datetime import datetime

from ml.trainer.config import TRAINING_LOG


class TrainingLogger:

    def __init__(self):

        TRAINING_LOG.parent.mkdir(

            parents=True,

            exist_ok=True

        )

        self.file = open(

            TRAINING_LOG,

            "w",

            encoding="utf-8"

        )

    # =====================================================

    def close(self):

        self.file.close()

    # =====================================================

    def _write(self, text):

        print(text)

        self.file.write(text + "\n")

        self.file.flush()

    # =====================================================

    def separator(self):

        self._write("=" * 60)

    # =====================================================

    def section(self, title):

        self.separator()

        self._write(title)

        self.separator()

    # =====================================================

    def info(self, message):

        self._write(

            f"[INFO] {message}"

        )

    # =====================================================

    def success(self, message):

        self._write(

            f"[ OK ] {message}"

        )

    # =====================================================

    def warning(self, message):

        self._write(

            f"[WARN] {message}"

        )

    # =====================================================

    def error(self, message):

        self._write(

            f"[FAIL] {message}"

        )

    # =====================================================

    def timestamp(self):

        self._write(

            datetime.now().strftime(

                "%Y-%m-%d %H:%M:%S"

            )

        )