"""
=========================================================

TEST LABEL BUILDER

=========================================================
"""

from read_fusion import read_fusion

from ml.data.label_builder import LabelBuilder


print()

print("=" * 60)

print("READ FUSION")

print("=" * 60)

print()

df = read_fusion()

builder = LabelBuilder()

df = builder.build(

    df

)

print()

print("=" * 60)

print("HEAD")

print("=" * 60)

print()

print(

    df.head()

)

print()

print("=" * 60)

print("SHAPE")

print("=" * 60)

print()

print(

    df.shape

)