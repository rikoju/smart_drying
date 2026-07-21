"""
=========================================================
SMART DRYING MONITORING SYSTEM

DATABASE CONNECTION

=========================================================
"""

from sqlalchemy import create_engine

from config import *

# =========================================================
# DATABASE URL
# =========================================================

DATABASE_URL = (

    f"mysql+pymysql://"

    f"{DB_USER}:{DB_PASSWORD}"

    f"@{DB_HOST}:{DB_PORT}"

    f"/{DB_NAME}"

)

# =========================================================
# SQLALCHEMY ENGINE
# =========================================================

engine = create_engine(

    DATABASE_URL,

    pool_pre_ping=True,

    pool_recycle=3600,

    echo=False,

)

# =========================================================
# TEST CONNECTION
# =========================================================

def test_connection():

    try:

        with engine.connect():

            print()

            print("===================================")

            print("DATABASE CONNECTED")

            print("===================================")

            print("Host :", DB_HOST)

            print("Port :", DB_PORT)

            print("DB   :", DB_NAME)

            print()

            return True

    except Exception as e:

        print()

        print("===================================")

        print("DATABASE FAILED")

        print("===================================")

        print(e)

        print()

        return False