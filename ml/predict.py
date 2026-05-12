import pickle
import sys

import pandas as pd

from train_model import extract_features

MODEL_PATH = "ml/models/fraud_model.pkl"


def predict_probability(args):
    if len(args) != 6:
        raise ValueError("Expected: email username full_name password created_at has_profile_picture")

    df = pd.DataFrame(
        [
            {
                "email": args[0],
                "username": args[1],
                "full_name": args[2],
                "password": args[3],
                "created_at": args[4],
                "has_profile_picture": int(args[5]),
            }
        ]
    )
    with open(MODEL_PATH, "rb") as handle:
        assets = pickle.load(handle)

    df_features = extract_features(df)

    x = df_features[assets["features"]]
    x_scaled = assets["scaler"].transform(x)
    proba = assets["model"].predict_proba(x_scaled)[0][1]

    return float(proba)


if __name__ == "__main__":
    try:
        probability = predict_probability(sys.argv[1:])
        print(f"PROBABILITY:{probability:.4f}")
    except Exception as exc:
        print(f"ERROR:{str(exc)}")
