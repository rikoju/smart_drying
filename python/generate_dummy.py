"""
=========================================================

SMART DRYING MONITORING SYSTEM

DUMMY DATA GENERATOR FOR FUSION TABLE

=========================================================
"""

import random
from datetime import datetime, timedelta
import pandas as pd
from sqlalchemy import text

from database import engine


def generate_dummy_data(n_records=400):

    start_time = datetime.now() - timedelta(minutes=15 * n_records)

    records = []

    # Weather states: "sunny", "clouding_up", "raining", "recovering"
    current_state = "sunny"
    state_duration = 0

    temp = 30.0
    humidity = 60.0
    pressure = 1010.0
    ldr = 4000  # Bright
    rain_adc = 4095  # Dry

    moving_humidity = []
    moving_pressure = []

    for i in range(n_records):

        sensor_time = start_time + timedelta(minutes=15 * i)

        # State transitions
        if current_state == "sunny":

            if state_duration > random.randint(30, 60):

                current_state = "clouding_up"

                state_duration = 0

        elif current_state == "clouding_up":

            if state_duration > random.randint(8, 16):

                current_state = "raining"

                state_duration = 0

        elif current_state == "raining":

            if state_duration > random.randint(6, 12):

                current_state = "recovering"

                state_duration = 0

        elif current_state == "recovering":

            if state_duration > random.randint(10, 20):

                current_state = "sunny"

                state_duration = 0

        state_duration += 1

        # Simulate sensor changes based on weather states
        if current_state == "sunny":

            hour = sensor_time.hour

            is_day = 6 <= hour < 18

            base_temp = 32.0 if is_day else 25.0

            temp = base_temp + random.uniform(-1.5, 1.5)

            base_hum = 55.0 if is_day else 75.0

            humidity = base_hum + random.uniform(-3.0, 3.0)

            base_ldr = 4000 if is_day else 200

            ldr = int(base_ldr + random.uniform(-300, 300))

            ldr = max(0, min(4095, ldr))

            pressure = 1011.0 + random.uniform(-0.5, 0.5)

            rain_adc = random.randint(4000, 4095)

        elif current_state == "clouding_up":

            temp -= random.uniform(0.1, 0.4)

            temp = max(22.0, temp)

            humidity += random.uniform(1.0, 3.0)

            humidity = min(95.0, humidity)

            ldr = int(ldr * random.uniform(0.7, 0.9))

            ldr = max(100, ldr)

            pressure -= random.uniform(0.2, 0.5)

            rain_adc = random.randint(3000, 4000)

        elif current_state == "raining":

            temp = 22.0 + random.uniform(-0.5, 0.5)

            humidity = 95.0 + random.uniform(-2.0, 2.0)

            humidity = min(100.0, humidity)

            ldr = random.randint(50, 150)

            pressure = 1007.0 + random.uniform(-0.5, 0.5)

            # Raining
            rain_adc = random.randint(100, 490)

        elif current_state == "recovering":

            temp += random.uniform(0.2, 0.5)

            humidity -= random.uniform(1.0, 2.5)

            ldr = int(ldr * random.uniform(1.1, 1.3))

            ldr = min(4000, ldr)

            pressure += random.uniform(0.1, 0.3)

            rain_adc = random.randint(3500, 4095)

        # Derived features
        # Moving Average
        moving_humidity.append(humidity)

        moving_pressure.append(pressure)

        if len(moving_humidity) > 4:

            moving_humidity.pop(0)

            moving_pressure.pop(0)

        avg_hum = sum(moving_humidity) / len(moving_humidity)

        avg_pres = sum(moving_pressure) / len(moving_pressure)

        # Delta pressure
        if i > 0:

            delta_p = pressure - records[i - 1]["pressure"]

            hum_trend = humidity - records[i - 1]["humidity"]

            pres_trend = pressure - records[i - 1]["pressure"]

            light_trend = int(ldr - records[i - 1]["ldradc"])

        else:

            delta_p = 0.0

            hum_trend = 0.0

            pres_trend = 0.0

            light_trend = 0

        # BMKG Forecast simulation
        bmkg_temp = temp + random.uniform(-2, 2)

        bmkg_hum = humidity + random.uniform(-5, 5)

        bmkg_hum = max(0, min(100, bmkg_hum))

        bmkg_cloud = 10.0 if current_state == "sunny" else (
            60.0 if current_state == "clouding_up" or current_state == "recovering" else 95.0
        )

        bmkg_precip = 0.0 if current_state != "raining" else random.uniform(2.0, 15.0)

        bmkg_weather_code = 1 if current_state == "sunny" else (
            2 if current_state == "clouding_up" or current_state == "recovering" else 60
        )

        bmkg_weather_desc = "Cerah" if current_state == "sunny" else (
            "Cerah Berawan" if current_state == "clouding_up" or current_state == "recovering" else "Hujan Ringan"
        )

        records.append({
            "created_at": datetime.now(),
            "sensor_id": i + 1,
            "bmkg_id": (i // 12) + 1,  # 3 hours forecast
            "sensor_time": sensor_time,
            "forecast_time": sensor_time,
            "temperature": temp,
            "humidity": humidity,
            "pressure": pressure,
            "ldradc": ldr,
            "rain_adc": rain_adc,
            "delta_pressure": delta_p,
            "moving_avg_humidity": avg_hum,
            "moving_avg_pressure": avg_pres,
            "humidity_trend": hum_trend,
            "pressure_trend": pres_trend,
            "light_trend": light_trend,
            "bmkg_temperature": bmkg_temp,
            "bmkg_humidity": bmkg_hum,
            "bmkg_wind_speed": random.uniform(5.0, 25.0),
            "bmkg_wind_direction": random.randint(0, 360),
            "bmkg_cloud_cover": bmkg_cloud,
            "bmkg_visibility": random.choice([5000, 8000, 10000]),
            "bmkg_weather_code": bmkg_weather_code,
            "bmkg_weather_desc": bmkg_weather_desc,
            "bmkg_precipitation": bmkg_precip,
            "prediction_label": "RAIN" if rain_adc < 500 else "NORMAL",
            "ground_truth": "RAIN" if rain_adc < 500 else "NORMAL"
        })

    return pd.DataFrame(records)


def save_to_db(df):

    print()
    print("=" * 60)
    print("SAVING DUMMY DATA TO DB")
    print("=" * 60)
    print()

    try:

        with engine.connect() as conn:

            print("Truncating existing fusion_data table...")

            conn.execute(text("TRUNCATE TABLE fusion_data;"))

            conn.commit()

            print("Truncate success.")

        # Save using pandas to_sql
        df.to_sql(
            "fusion_data",
            con=engine,
            if_exists="append",
            index=False
        )

        print(f"Successfully generated and saved {len(df)} dummy rows to fusion_data!")
        print()

    except Exception as e:

        print("Error saving dummy data to database:", e)


if __name__ == "__main__":

    df_dummy = generate_dummy_data(n_records=400)

    save_to_db(df_dummy)
