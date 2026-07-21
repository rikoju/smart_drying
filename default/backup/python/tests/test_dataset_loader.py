from read_fusion import read_fusion

from ml.data.label_builder import LabelBuilder
from ml.data.dataset_builder import DatasetBuilder

from ml.trainer.dataset_loader import DatasetLoader

print()

print("="*60)
print("READ FUSION")
print("="*60)

fusion = read_fusion()

# ===================================
# LABEL BUILDER
# ===================================

label_builder = LabelBuilder()

fusion = label_builder.build(

    fusion

)

# ===================================
# DATASET BUILDER
# ===================================

builder = DatasetBuilder()

dataset = builder.build(

    fusion

)

# ===================================
# DATASET LOADER
# ===================================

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

print()

print("="*60)
print("DATASET")
print("="*60)

print(dataset.head())

print()

print(dataset.shape)

print()

print("="*60)
print("X")
print("="*60)

print(X.shape)

print()

print("="*60)
print("Y")
print("="*60)

print(y.value_counts())