"""
=========================================================

SMART DRYING MONITORING SYSTEM

WINDOW BUFFER

=========================================================

Sliding Window Buffer

Digunakan untuk:

1. Training Dataset
2. Prediction Realtime
3. Backend Prediction

=========================================================
"""

from collections import deque

from ml.data.window_config import WINDOW_SIZE


class WindowBuffer:

    """
    =====================================================
    Constructor
    =====================================================
    """

    def __init__(self):

        self.buffer = deque(maxlen=WINDOW_SIZE)

    """
    =====================================================
    Clear
    =====================================================
    """

    def clear(self):

        self.buffer.clear()

    """
    =====================================================
    Push New Data
    =====================================================
    """

    def push(self, row):

        self.buffer.append(row)

    """
    =====================================================
    Pop Oldest
    =====================================================
    """

    def pop(self):

        if len(self.buffer) == 0:

            return None

        return self.buffer.popleft()

    """
    =====================================================
    Window Ready
    =====================================================
    """

    def ready(self):

        return len(self.buffer) == WINDOW_SIZE

    """
    =====================================================
    Current Size
    =====================================================
    """

    def size(self):

        return len(self.buffer)

    """
    =====================================================
    Get Window
    =====================================================
    """

    def get(self):

        return list(self.buffer)

    """
    =====================================================
    First
    =====================================================
    """

    def first(self):

        if not self.ready():

            return None

        return self.buffer[0]

    """
    =====================================================
    Last
    =====================================================
    """

    def last(self):

        if not self.ready():

            return None

        return self.buffer[-1]

    """
    =====================================================
    Show Buffer
    =====================================================
    """

    def show(self):

        print()

        print("=" * 60)
        print("WINDOW BUFFER")
        print("=" * 60)

        print()

        print("Current Size :", self.size())

        print("Ready        :", self.ready())

        print()

        for i, row in enumerate(self.buffer):

            if "sensor_time" in row:

                print(

                    f"[{i}]",

                    row["sensor_time"]

                )

            else:

                print(

                    f"[{i}]",

                    row

                )

        print()

    """
    =====================================================
    Length
    =====================================================
    """

    def __len__(self):

        return len(self.buffer)