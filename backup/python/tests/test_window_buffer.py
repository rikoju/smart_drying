"""
=========================================================

TEST WINDOW BUFFER

=========================================================
"""

from datetime import datetime
from datetime import timedelta

from ml.data.window_buffer import WindowBuffer


buffer = WindowBuffer()

current = datetime(

    2026,
    1,
    1,
    9,
    15
)

print()

print("=" * 60)
print("PUSH DATA")
print("=" * 60)

for i in range(6):

    row = {

        "sensor_time": current,

        "temperature": 30 - i

    }

    print()

    print(

        "Push :",

        row["sensor_time"]

    )

    buffer.push(row)

    buffer.show()

    current += timedelta(

        minutes=15

    )

print()

print("=" * 60)
print("FINAL WINDOW")
print("=" * 60)

for row in buffer.get():

    print(

        row["sensor_time"],

        row["temperature"]

    )