#!/usr/bin/env python3
"""
API FastAPI pour la prédiction d'affluence d'événements
Lancez avec: uvicorn main:app --reload --host 0.0.0.0 --port 8000
"""

from fastapi import FastAPI, HTTPException, Query
from pydantic import BaseModel, Field
import joblib
import os
import numpy as np

app = FastAPI(
    title="API Prédiction d'Affluence",
    description="Microservice IA pour prédire le nombre de billets vendus",
    version="1.0.0"
)

# Chemins des fichiers
MODEL_FILE = "modele_affluence.pkl"
ENCODER_FILE = "label_encoder.pkl"

# Variables globales pour le modèle
model = None
le = None

def load_model():
    """Charge le modèle et l'encodeur au démarrage"""
    global model, le
    
    # Chemins absolus depuis le répertoire du script
    script_dir = os.path.dirname(os.path.abspath(__file__))
    model_path = os.path.join(script_dir, MODEL_FILE)
    encoder_path = os.path.join(script_dir, ENCODER_FILE)
    
    if not os.path.exists(model_path) or not os.path.exists(encoder_path):
        return False
    
    try:
        model = joblib.load(model_path)
        le = joblib.load(encoder_path)
        print(f"✓ Modèle chargé: {model_path}")
        return True
    except Exception as e:
        print(f"Erreur chargement modèle: {e}")
        return False

@app.on_event("startup")
async def startup_event():
    """Charge le modèle au démarrage de l'API"""
    if not load_model():
        print("⚠ Attention: Modèle non trouvé. Exécutez d'abord train_ai.py")

class PredictionResponse(BaseModel):
    """Modèle de réponse pour la prédiction"""
    type_event: str
    prix: float
    jours_restants: int
    billets_predits: int
    confiance: str
    message: str

class HealthResponse(BaseModel):
    """Modèle de réponse pour le status de l'API"""
    status: str
    model_loaded: bool

@app.get("/", tags=["Root"])
async def root():
    """Route racine"""
    return {
        "message": "API Prédiction d'Affluence - Microservice IA",
        "version": "1.0.0",
        "docs": "/docs",
        "endpoints": {
            "health": "/health",
            "predict": "/ai/predict"
        }
    }

@app.get("/health", response_model=HealthResponse, tags=["Health"])
async def health_check():
    """Vérifie le statut de l'API et du modèle"""
    return {
        "status": "online" if model is not None else "model_not_loaded",
        "model_loaded": model is not None
    }

@app.get("/ai/predict", response_model=PredictionResponse, tags=["Prediction"])
async def predict(
    type_event: str = Query(..., description="Type d'événement (concert, exposition, theatre, festival, conference, spectacle)"),
    prix: float = Query(..., gt=0, description="Prix du billet en euros"),
    jours: int = Query(..., ge=1, le=365, description="Nombre de jours restants avant l'événement")
):
    """
    Prédit le nombre de billets vendus pour un événement
    
    Args:
        type_event: Type d'événement
        prix: Prix du billet
        jours: Jours restants avant l'événement
    
    Returns:
        Prédiction du nombre de billets
    """
    global model, le
    
    # Vérifier si le modèle est chargé
    if model is None or le is None:
        if not load_model():
            raise HTTPException(
                status_code=503,
                detail="Modèle non disponible. Exécutez d'abord train_ai.py"
            )
    
    # Vérifier le type d'événement
    try:
        type_encoded = le.transform([type_event.lower()])[0]
    except ValueError:
        valid_types = list(le.classes_)
        raise HTTPException(
            status_code=400,
            detail=f"Type d'événement invalide. Types valides: {valid_types}"
        )
    
    # Préparer les features
    features = np.array([[type_encoded, prix, jours]])
    
    # Prédire
    try:
        prediction = model.predict(features)[0]
        prediction = max(0, int(prediction))  # Pas de valeurs négatives
    except Exception as e:
        raise HTTPException(
            status_code=500,
            detail=f"Erreur lors de la prédiction: {str(e)}"
        )
    
    # Déterminer le niveau de confiance basé sur les jours restants
    if jours <= 7:
        confiance = "haute"
    elif jours <= 30:
        confiance = "moyenne"
    else:
        confiance = "faible"
    
    # Message descriptif
    if prediction > 400:
        message = "Événement très populaire prévu!"
    elif prediction > 200:
        message = "Bonne affluence attendue"
    elif prediction > 100:
        message = "Affluence modérée prévue"
    else:
        message = "Affluence faible prévue"
    
    return PredictionResponse(
        type_event=type_event,
        prix=prix,
        jours_restants=jours,
        billets_predits=prediction,
        confiance=confiance,
        message=message
    )

@app.post("/ai/batch_predict", tags=["Prediction"])
async def batch_predict(predictions: list[dict]):
    """
    Prédictions par lot
    
    Body JSON:
    [
        {"type": "concert", "prix": 50, "jours": 30},
        {"type": "exposition", "prix": 25, "jours": 10}
    ]
    """
    results = []
    
    for pred in predictions:
        try:
            type_event = pred.get("type", "")
            prix = pred.get("prix", 0)
            jours = pred.get("jours", 1)
            
            # Validation basique
            if not type_event or prix <= 0 or jours < 1:
                results.append({"error": "Paramètres invalides", "data": pred})
                continue
            
            # Encoder et prédire
            type_encoded = le.transform([type_event.lower()])[0]
            features = np.array([[type_encoded, prix, jours]])
            prediction = max(0, int(model.predict(features)[0]))
            
            results.append({
                "type_event": type_event,
                "prix": prix,
                "jours": jours,
                "billets_predits": prediction
            })
        except Exception as e:
            results.append({"error": str(e), "data": pred})
    
    return {"predictions": results}

if __name__ == "__main__":
    import uvicorn
    print("=" * 50)
    print("  API Prédiction d'Affluence")
    print("  Démarrage sur http://localhost:8001")
    print("=" * 50)
    uvicorn.run(app, host="0.0.0.0", port=8001)
