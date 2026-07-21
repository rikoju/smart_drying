"""
=========================================================

SMART DRYING MONITORING SYSTEM

RANDOM FOREST TRAINER

=========================================================
"""

import time
import json
import joblib
import pandas as pd
import matplotlib.pyplot as plt
from sklearn.ensemble import RandomForestClassifier
from sklearn.metrics import (
    classification_report,
    confusion_matrix,
    accuracy_score,
    precision_score,
    recall_score,
    f1_score,
    ConfusionMatrixDisplay
)

from sklearn.model_selection import RandomizedSearchCV, TimeSeriesSplit

from ml.trainer.config import (
    N_ESTIMATORS,
    CRITERION,
    BOOTSTRAP,
    MAX_FEATURES,
    CLASS_WEIGHT,
    RANDOM_STATE,
    N_JOBS,
    OOB_SCORE,
    PARAM_GRID,
    CV_SPLITS,
    N_ITER_SEARCH,
    MODEL_PATH,
    METADATA_PATH,
    CLASSIFICATION_REPORT,
    METRICS_JSON,
    FEATURE_IMPORTANCE_CSV,
    FEATURE_IMPORTANCE_PNG,
    CONFUSION_MATRIX_PNG
)
from ml.trainer.trainer_result import TrainerResult


class RandomForestTrainer:

    def __init__(self, logger):

        self.logger = logger

    # =====================================================
    # TRAIN
    # =====================================================

    def train(self, split_result):

        start_time = time.time()

        self.logger.info("Initializing Random Forest Classifier with RandomizedSearchCV...")

        base_rf = RandomForestClassifier(
            random_state=RANDOM_STATE,
            n_jobs=N_JOBS
        )

        # Use TimeSeriesSplit for meteorological data
        tscv = TimeSeriesSplit(n_splits=CV_SPLITS)

        rf_search = RandomizedSearchCV(
            estimator=base_rf,
            param_distributions=PARAM_GRID,
            n_iter=N_ITER_SEARCH,
            cv=tscv,
            verbose=1,
            random_state=RANDOM_STATE,
            n_jobs=N_JOBS,
            scoring='f1_macro'
        )

        self.logger.info("Fitting model on training set (Searching best hyperparameters)...")

        try:
            rf_search.fit(split_result.X_train, split_result.y_train)
            rf = rf_search.best_estimator_
            self.logger.success(f"Best hyperparameters found: {rf_search.best_params_}")
        except Exception as e:
            self.logger.warning(f"RandomizedSearchCV failed ({e}). Falling back to base model...")
            rf = RandomForestClassifier(
                n_estimators=N_ESTIMATORS,
                criterion=CRITERION,
                bootstrap=BOOTSTRAP,
                max_features=MAX_FEATURES,
                class_weight=CLASS_WEIGHT,
                random_state=RANDOM_STATE,
                n_jobs=N_JOBS,
                oob_score=OOB_SCORE
            )
            rf.fit(split_result.X_train, split_result.y_train)

        training_time = time.time() - start_time

        self.logger.success(f"Model fitting complete in {training_time:.4f} seconds.")

        # Predict
        y_pred = rf.predict(split_result.X_test)

        # Metrics
        accuracy = float(accuracy_score(split_result.y_test, y_pred))
        precision = float(precision_score(split_result.y_test, y_pred, zero_division=0))
        recall = float(recall_score(split_result.y_test, y_pred, zero_division=0))
        f1 = float(f1_score(split_result.y_test, y_pred, zero_division=0))
        oob = float(rf.oob_score_) if OOB_SCORE else 0.0

        # Confusion Matrix
        cm = confusion_matrix(split_result.y_test, y_pred)
        cm_list = cm.tolist()

        self.logger.info(f"Accuracy  : {accuracy:.4f}")
        self.logger.info(f"Precision : {precision:.4f}")
        self.logger.info(f"Recall    : {recall:.4f}")
        self.logger.info(f"F1-Score  : {f1:.4f}")
        
        if OOB_SCORE:
            self.logger.info(f"OOB Score : {oob:.4f}")

        # Save Model
        self.logger.info(f"Saving model to {MODEL_PATH}...")
        MODEL_PATH.parent.mkdir(parents=True, exist_ok=True)
        joblib.dump(rf, MODEL_PATH)
        self.logger.success("Model saved successfully.")

        # Metadata
        metadata = {
            "training_timestamp": pd.Timestamp.now().isoformat(),
            "hyperparameters": {
                "n_estimators": N_ESTIMATORS,
                "criterion": CRITERION,
                "bootstrap": BOOTSTRAP,
                "max_features": MAX_FEATURES,
                "class_weight": CLASS_WEIGHT,
                "random_state": RANDOM_STATE,
                "oob_score": OOB_SCORE
            },
            "metrics": {
                "accuracy": accuracy,
                "precision": precision,
                "recall": recall,
                "f1_score": f1,
                "oob_score": oob,
                "confusion_matrix": cm_list
            },
            "features": list(split_result.X_train.columns),

            "train_samples": split_result.train_sample,
            "test_samples": split_result.test_sample
        }

        # Save Metadata
        with open(METADATA_PATH, "w", encoding="utf-8") as f:
            json.dump(metadata, f, indent=4)
        self.logger.success(f"Metadata saved to {METADATA_PATH}")

        # Save Metrics
        with open(METRICS_JSON, "w", encoding="utf-8") as f:
            json.dump(metadata["metrics"], f, indent=4)

        # Save Classification Report
        report = classification_report(split_result.y_test, y_pred, zero_division=0)
        with open(CLASSIFICATION_REPORT, "w", encoding="utf-8") as f:
            f.write(report)
        self.logger.info("Classification report saved.")

        # Feature Importance
        importances = rf.feature_importances_
        feature_names = split_result.X_train.columns
        df_importance = pd.DataFrame({
            "feature": feature_names,
            "importance": importances
        }).sort_values(by="importance", ascending=False)

        df_importance.to_csv(FEATURE_IMPORTANCE_CSV, index=False)
        self.logger.info("Feature importances CSV saved.")

        # Plot Feature Importance
        try:
            plt.figure(figsize=(10, 8))
            top_features = df_importance.head(15).sort_values(by="importance", ascending=True)
            plt.barh(top_features["feature"], top_features["importance"], color="skyblue")
            plt.xlabel("Importance")
            plt.title("Top 15 Feature Importances")
            plt.tight_layout()
            plt.savefig(FEATURE_IMPORTANCE_PNG)
            plt.close()
            self.logger.info("Feature importances PNG plot saved.")
        except Exception as e:
            self.logger.warning(f"Could not generate feature importance plot: {e}")

        # Plot Confusion Matrix
        try:
            plt.figure(figsize=(6, 5))
            cm = confusion_matrix(split_result.y_test, y_pred)
            # Support binary/multi-class labels dynamically
            labels = sorted(list(set(split_result.y_test).union(set(y_pred))))
            disp = ConfusionMatrixDisplay(confusion_matrix=cm, display_labels=labels)
            disp.plot(cmap="Blues", ax=plt.gca(), values_format="d")
            plt.title("Confusion Matrix")
            plt.tight_layout()
            plt.savefig(CONFUSION_MATRIX_PNG)
            plt.close()
            self.logger.info("Confusion matrix PNG plot saved.")
        except Exception as e:
            self.logger.warning(f"Could not generate confusion matrix plot: {e}")

        return TrainerResult(
            model=rf,
            accuracy=accuracy,
            precision=precision,
            recall=recall,
            f1=f1,
            oob_score=oob,
            training_time=training_time,
            feature_count=len(feature_names),
            train_sample=split_result.train_sample,
            test_sample=split_result.test_sample
        )
