#!/usr/bin/env python3
"""
Script de génération de données et d'entraînement du modèle de prédiction d'affluence
Utilise RandomForestRegressor pour prédire le nombre de billets vendus
"""

import pandas as pd
import numpy as np
from sklearn.ensemble import RandomForestRegressor
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import LabelEncoder
import joblib
import os

# Configuration
DATA_FILE = 'vendu_data.csv'
MODEL_FILE = 'modele_affluence.pkl'
ENCODER_FILE = 'label_encoder.pkl'
NUM_SAMPLES = 500

def generate_dataset():
    """Génère un dataset fictif pour la prédiction d'affluence"""
    
    # Types d'événements
    types_events = ['concert', 'exposition', 'theatre', 'festival', 'conference', 'spectacle']
    
    # Génération aléatoire des données
    np.random.seed(42)
    
    data = {
        'type_event': np.random.choice(types_events, NUM_SAMPLES),
        'prix': np.random.uniform(10, 200, NUM_SAMPLES).round(2),
        'jours_restants': np.random.randint(1, 90, NUM_SAMPLES),
    }
    
    # Billets vendus (formule avec bruit pour rendre ça réaliste)
    # Plus le prix est bas, plus il y a de billets
    # Plus on est proche de l'événement, plus il y a de billets
    base_billets = 500 - (data['prix'] * 2) + (90 - data['jours_restants']) * 5
    bruit = np.random.normal(0, 50, NUM_SAMPLES)
    data['billets_vendus'] = np.maximum(0, (base_billets + bruit).astype(int))
    
    # Créer le DataFrame
    df = pd.DataFrame(data)
    
    # Sauvegarder en CSV
    df.to_csv(DATA_FILE, index=False)
    print(f"✓ Dataset généré : {NUM_SAMPLES} lignes")
    print(f"  Fichier : {DATA_FILE}")
    print(f"  Colonnes : {list(df.columns)}")
    print(f"  Billets moyens vendus : {df['billets_vendus'].mean():.1f}")
    
    return df

def train_model(df):
    """Entraîne le modèle RandomForestRegressor"""
    
    # Encoder les types d'événements
    le = LabelEncoder()
    df['type_encoded'] = le.fit_transform(df['type_event'])
    
    # Features et target
    X = df[['type_encoded', 'prix', 'jours_restants']]
    y = df['billets_vendus']
    
    # Split train/test
    X_train, X_test, y_train, y_test = train_test_split(
        X, y, test_size=0.2, random_state=42
    )
    
    # Entraîner le modèle
    model = RandomForestRegressor(
        n_estimators=100,
        max_depth=10,
        random_state=42,
        n_jobs=-1
    )
    
    model.fit(X_train, y_train)
    
    # Évaluer
    train_score = model.score(X_train, y_train)
    test_score = model.score(X_test, y_test)
    
    print(f"\n✓ Modèle entraîné avec succès!")
    print(f"  Score Train R² : {train_score:.3f}")
    print(f"  Score Test R²  : {test_score:.3f}")
    
    # Feature importance
    feature_names = ['type_event', 'prix', 'jours_restants']
    print(f"\n  Importance des features :")
    for name, importance in zip(feature_names, model.feature_importances_):
        print(f"    - {name}: {importance:.3f}")
    
    # Sauvegarder le modèle
    joblib.dump(model, MODEL_FILE)
    print(f"\n✓ Modèle sauvegardé : {MODEL_FILE}")
    
    # Sauvegarder l'encodeur
    joblib.dump(le, ENCODER_FILE)
    print(f"✓ Encodeur sauvegardé : {ENCODER_FILE}")
    
    return model, le

def load_model():
    """Charge le modèle et l'encodeur"""
    if os.path.exists(MODEL_FILE) and os.path.exists(ENCODER_FILE):
        model = joblib.load(MODEL_FILE)
        le = joblib.load(ENCODER_FILE)
        return model, le
    return None, None

def predict(type_event, prix, jours_restants):
    """Fonction de prédiction (pour test)"""
    model, le = load_model()
    
    if model is None:
        print("Erreur: Modèle non trouvé. Exécutez d'abord train_ai.py")
        return None
    
    # Encoder le type
    type_encoded = le.transform([type_event])[0]
    
    # Prédire
    prediction = model.predict([[type_encoded, prix, jours_restants]])[0]
    
    return int(prediction)

if __name__ == "__main__":
    print("=" * 60)
    print("  Génération du dataset et entraînement du modèle IA")
    print("=" * 60)
    
    # Étape 1: Générer le dataset
    print("\n[1/2] Génération du dataset...")
    df = generate_dataset()
    
    # Étape 2: Entraîner le modèle
    print("\n[2/2] Entraînement du modèle...")
    model, le = train_model(df)
    
    print("\n" + "=" * 60)
    print("  Entraînement terminé avec succès!")
    print("=" * 60)
    
    # Test de prédiction
    print("\nTests de prédiction :")
    test_cases = [
        ('concert', 50, 30),
        ('exposition', 25, 10),
        ('festival', 80, 5),
    ]
    
    for type_event, prix, jours in test_cases:
        prediction = predict(type_event, prix, jours)
        print(f"  {type_event} | {prix}€ | {jours} jours → {prediction} billets prédits")
