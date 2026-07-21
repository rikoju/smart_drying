import os
import sys
current_dir = os.path.dirname(os.path.abspath(__file__))
if current_dir not in sys.path:
    sys.path.append(current_dir)
from read_fusion import read_fusion
from ml.data.label_builder import LabelBuilder

df = read_fusion()
print("Fusion data length:", len(df))
lb = LabelBuilder()
df_labeled = lb.build(df)
print("Labeled data length:", len(df_labeled))
print("Label counts:")
print(df_labeled['label'].value_counts())

from ml.data.dataset_builder import DatasetBuilder
from ml.trainer.dataset_loader import DatasetLoader
from ml.trainer.dataset_split import DatasetSplitter

df = read_fusion()
print("Fusion data length:", len(df))
lb = LabelBuilder()
df_labeled = lb.build(df)

db = DatasetBuilder()
df_dataset = db.build(df_labeled)

loader = DatasetLoader()
df_clean = loader.load(df_dataset)
X = loader.get_x(df_clean)
y = loader.get_y(df_clean)
print("Total Y counts:\n", y.value_counts())

splitter = DatasetSplitter()
res = splitter.split(X, y)
print("Y test counts:\n", res.y_test.value_counts())
