"""
=========================================================

TEST DATASET BUILDER

=========================================================
"""

from read_fusion import read_fusion
from ml.data.label_builder import LabelBuilder
from ml.data.dataset_builder import DatasetBuilder


fusion = read_fusion()

df = LabelBuilder().build(fusion)

builder = DatasetBuilder()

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