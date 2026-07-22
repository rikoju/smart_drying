"""
=========================================================

TEST DATASET BUILDER

=========================================================
"""

from generator.weather_generator import WeatherGenerator
from generator.feature_generator import FeatureGenerator
from generator.label_generator import LabelGenerator

from ml.data.dataset_builder import DatasetBuilder


generator = WeatherGenerator()

feature = FeatureGenerator()

label = LabelGenerator()

builder = DatasetBuilder()

# ==============================================
# Generate Fake Dataset
# ==============================================

df = generator.generate(

    total_rows=1000

)

# ==============================================
# Feature Engineering
# ==============================================

df = feature.process(

    df

)

# ==============================================
# Label
# ==============================================

df = label.process(

    df

)

# ==============================================
# Build ML Dataset
# ==============================================

dataset = builder.build(

    df

)

print()

print("=" * 60)
print("HEAD")
print("=" * 60)

print()

print(

    dataset.head()

)

print()

print("=" * 60)
print("SHAPE")
print("=" * 60)

print()

print(

    dataset.shape

)

print()

print("=" * 60)
print("LABEL")
print("=" * 60)

print()

print(

    dataset["label"].value_counts()

)