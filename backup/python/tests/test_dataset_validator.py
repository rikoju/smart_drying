"""
=========================================================

TEST DATASET VALIDATOR

=========================================================
"""

from read_fusion import read_fusion

from ml.data.label_builder import LabelBuilder
from ml.data.dataset_builder import DatasetBuilder

from ml.trainer.dataset_loader import DatasetLoader
from ml.trainer.dataset_validator import DatasetValidator

print()

print("=" * 60)
print("READ FUSION")
print("=" * 60)

fusion = read_fusion()

# =====================================
# LABEL
# =====================================

fusion = LabelBuilder().build(

    fusion

)

# =====================================
# DATASET
# =====================================

dataset = DatasetBuilder().build(

    fusion

)

# =====================================
# LOAD
# =====================================

loader = DatasetLoader()

dataset = loader.load(

    dataset

)

X = loader.get_x(

    dataset

)

y = loader.get_y(

    dataset

)

# =====================================
# VALIDATOR
# =====================================

validator = DatasetValidator()

result = validator.validate(

    X,

    y

)

print()

print("=" * 60)

print("VALIDATION RESULT")

print("=" * 60)

print()

print("Success :", result.success)

print()

print("Warning :", len(result.warnings))

for item in result.warnings:

    print("-", item)

print()

print("Error :", len(result.errors))

for item in result.errors:

    print("-", item)