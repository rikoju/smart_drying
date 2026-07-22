"""
============================================================
TEST DATASET SPLITTER
============================================================
"""

from read_fusion import read_fusion

from ml.data.label_builder import LabelBuilder

from ml.data.dataset_builder import DatasetBuilder

from ml.trainer.dataset_loader import DatasetLoader

from ml.trainer.dataset_split import DatasetSplitter


df = read_fusion()

df = LabelBuilder().build(df)

dataset = DatasetBuilder().build(df)

loader = DatasetLoader()

df = loader.load(dataset)

X = loader.get_x(df)

y = loader.get_y(df)

splitter = DatasetSplitter()

result = splitter.split(X, y)

print()

print("=" * 60)

print("RESULT")

print("=" * 60)

print()

print(result)