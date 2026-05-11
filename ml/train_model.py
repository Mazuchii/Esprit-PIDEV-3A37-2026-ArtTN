import os
import pickle
import random
import warnings
from datetime import datetime

import pandas as pd
from sklearn.metrics import accuracy_score, classification_report, confusion_matrix
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import cross_val_score, train_test_split
from sklearn.preprocessing import StandardScaler


warnings.filterwarnings("ignore")

DATASET_PATH = "ml/datasets/users_fraud_dataset.csv"
MODEL_PATH = "ml/models/fraud_model.pkl"

DISPOSABLE_DOMAINS = [
    "10minutemail",
    "yopmail",
    "tempmail",
    "mailinator",
    "guerrilla",
    "trashmail",
    "throwaway",
    "guerrillamail",
    "temp-mail",
    "fake-mail",
    "spam",
    "jetable",
]

FEATURE_COLS = [
    "email_disposable",
    "email_suspicious_format",
    "name_suspect",
    "username_suspect",
    "password_weak",
    "account_recent",
    "account_today",
    "no_profile_picture",
    "account_age_normalized",
]


def extract_features(df):
    df["email_disposable"] = df["email"].apply(
        lambda x: 1 if pd.notna(x) and any(d in str(x).lower() for d in DISPOSABLE_DOMAINS) else 0
    )

    df["email_suspicious_format"] = df["email"].apply(
        lambda x: 1 if pd.notna(x) and ("+" in str(x) or len(str(x).split("@")[0]) > 20) else 0
    )

    df["name_suspect"] = df["full_name"].apply(
        lambda x: 1 if pd.isna(x) or len(str(x)) <= 3 or str(x).lower() in ["test", "user", "temp", "fake"] else 0
    )

    df["username_suspect"] = df["username"].apply(
        lambda x: 1 if pd.isna(x) or len(str(x)) < 3 or str(x).lower().startswith(("user", "test", "temp")) else 0
    )

    weak_passwords = ["123456", "password", "123456789", "12345", "qwerty", "abc123", "admin", "welcome"]
    df["password_weak"] = df["password"].apply(
        lambda x: 1 if pd.isna(x) or len(str(x)) < 6 or str(x).lower() in weak_passwords else 0
    )

    def get_account_age(days):
        if pd.isna(days):
            return 30
        try:
            created = pd.to_datetime(days)
            age = (datetime.now() - created).days
            return max(0, age)
        except Exception:
            return 30

    df["account_age_days"] = df["created_at"].apply(get_account_age)
    df["account_recent"] = (df["account_age_days"] < 7).astype(int)
    df["account_today"] = (df["account_age_days"] < 1).astype(int)
    df["account_age_normalized"] = df["account_age_days"] / 365
    df["account_age_normalized"] = df["account_age_normalized"].clip(0, 1)
    df["no_profile_picture"] = (df["has_profile_picture"] == 0).astype(int)

    return df


def add_noise(df, noise_level=0.1):
    df_noisy = df.copy()

    for i in range(len(df_noisy)):
        if random.random() < noise_level:
            df_noisy.loc[i, "is_fraud"] = 1 - df_noisy.loc[i, "is_fraud"]

    return df_noisy


def train_model():
    if not os.path.exists(DATASET_PATH):
        raise FileNotFoundError(f"Dataset not found: {DATASET_PATH}")

    df = pd.read_csv(DATASET_PATH)
    df = add_noise(df, noise_level=0.15)
    df = extract_features(df)

    x = df[FEATURE_COLS]
    y = df["is_fraud"]

    scaler = StandardScaler()
    x_scaled = scaler.fit_transform(x)

    x_train, x_test, y_train, y_test = train_test_split(
        x_scaled,
        y,
        test_size=0.3,
        random_state=42,
        stratify=y,
    )

    model = RandomForestClassifier(
        n_estimators=50,
        max_depth=5,
        min_samples_split=10,
        min_samples_leaf=5,
        class_weight="balanced",
        random_state=42,
    )
    model.fit(x_train, y_train)

    cv_scores = cross_val_score(model, x_scaled, y, cv=5)
    y_train_pred = model.predict(x_train)
    y_test_pred = model.predict(x_test)
    train_accuracy = accuracy_score(y_train, y_train_pred)
    accuracy = accuracy_score(y_test, y_test_pred)
    cm = confusion_matrix(y_test, y_test_pred)

    os.makedirs(os.path.dirname(MODEL_PATH), exist_ok=True)
    with open(MODEL_PATH, "wb") as handle:
        pickle.dump({"model": model, "scaler": scaler, "features": FEATURE_COLS}, handle)

    print(f"SAMPLES:{len(df)}")
    print(f"CV_ACCURACY:{cv_scores.mean():.4f}")
    print(f"TRAIN_ACCURACY:{train_accuracy:.4f}")
    print(f"ACCURACY:{accuracy:.4f}")
    print(classification_report(y_test, y_test_pred, target_names=["LEGITIME", "FRAUDE"], zero_division=0))
    print(f"CONFUSION_MATRIX:{cm.tolist()}")
    print(f"MODEL:{MODEL_PATH}")


if __name__ == "__main__":
    train_model()
