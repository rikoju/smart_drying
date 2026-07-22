"""
=========================================================

SMART DRYING MONITORING SYSTEM

RANDOM FOREST MODEL TRAINING PIPELINE

=========================================================
"""

import sys
import traceback
import pandas as pd

from read_fusion import read_fusion
from ml.data.label_builder import LabelBuilder
from ml.data.dataset_builder import DatasetBuilder
from ml.trainer.dataset_loader import DatasetLoader
from ml.trainer.dataset_validator import DatasetValidator
from ml.trainer.dataset_split import DatasetSplitter
from ml.trainer.training_logger import TrainingLogger
from ml.trainer.trainer import RandomForestTrainer


def main():

    logger = TrainingLogger()

    logger.section("STARTING RANDOM FOREST TRAINING PIPELINE")

    logger.timestamp()

    try:

        # Step 1: Read Fusion Data
        logger.info("Reading fusion data from database...")

        df_fusion = read_fusion()

        if df_fusion is None or len(df_fusion) == 0:

            logger.error("No data found in fusion_data table. Please collect some sensor and BMKG data first.")

            return

        logger.success(f"Successfully retrieved {len(df_fusion)} rows from database.")

        # Step 2: Build Labels
        logger.info("Building labels (looking ahead 30 mins)...")

        label_builder = LabelBuilder()

        df_labeled = label_builder.build(df_fusion)

        # Step 3: Build Dataset (Sliding Window)
        logger.info("Building time-series dataset with sliding window...")

        dataset_builder = DatasetBuilder()

        df_dataset = dataset_builder.build(df_labeled)

        if df_dataset is None or len(df_dataset) == 0:

            logger.error("Dataset builder returned 0 samples. Need at least 4 contiguous records (WINDOW_SIZE=4) to build samples.")

            return

        # Step 4: Load & Validate Dataset
        logger.info("Loading and validating dataset...")

        loader = DatasetLoader()

        df_clean = loader.load(df_dataset)

        X = loader.get_x(df_clean)

        y = loader.get_y(df_clean)

        validator = DatasetValidator()

        validation_result = validator.validate(X, y)

        if not validation_result.success:

            logger.error("Dataset validation failed. Errors: " + ", ".join(validation_result.errors))

            return

        if validation_result.unique_label < 2:

            logger.warning(
                "Dataset contains only 1 unique class (either all rain or all no-rain). "
                "Training will continue, but classification metrics might be invalid/limited."
            )

        # Step 5: Split Dataset
        logger.info("Splitting dataset into train and test sets...")

        splitter = DatasetSplitter()

        split_res = splitter.split(X, y)

        # Step 6: Train Random Forest Model
        logger.info("Training Random Forest Classifier...")

        trainer = RandomForestTrainer(logger)

        trainer.train(split_res)

        logger.section("TRAINING COMPLETED SUCCESSFULLY")

    except Exception as e:

        logger.error(f"An unexpected error occurred during training: {str(e)}")

        logger.error(traceback.format_exc())

    finally:

        logger.close()


if __name__ == "__main__":

    main()
