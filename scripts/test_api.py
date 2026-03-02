#!/usr/bin/env python3
"""
Script de test pour l'API de prédiction d'affluence
"""

import requests
import json

API_URL = "http://localhost:8000"

def test_health():
    """Test le endpoint /health"""
    print("\n📋 Test: /health")
    try:
        response = requests.get(f"{API_URL}/health", timeout=5)
        print(f"   Status: {response.status_code}")
        print(f"   Response: {response.json()}")
        return response.status_code == 200
    except requests.exceptions.ConnectionError:
        print("   ❌ API non disponible - Démarrez l'API avec: python main.py")
        return False

def test_predict():
    """Test le endpoint /ai/predict"""
    print("\n📋 Test: /ai/predict")
    
    test_cases = [
        {"type": "concert", "prix": 50, "jours": 30},
        {"type": "exposition", "prix": 25, "jours": 10},
        {"type": "festival", "prix": 80, "jours": 5},
        {"type": "theatre", "prix": 35, "jours": 15},
    ]
    
    for test in test_cases:
        try:
            response = requests.get(
                f"{API_URL}/ai/predict",
                params={
                    "type_event": test["type"],
                    "prix": test["prix"],
                    "jours": test["jours"]
                },
                timeout=5
            )
            
            if response.status_code == 200:
                data = response.json()
                print(f"   ✅ {test['type']} | {test['prix']}€ | {test['jours']} jours")
                print(f"      → {data['billets_predits']} billets prédits (confiance: {data['confiance']})")
                print(f"      → {data['message']}")
            else:
                print(f"   ❌ Erreur: {response.status_code} - {response.text}")
                
        except requests.exceptions.ConnectionError:
            print(f"   ❌ API non disponible pour {test['type']}")
            return False
        except Exception as e:
            print(f"   ❌ Erreur: {e}")
    
    return True

def test_predict_invalid_type():
    """Test avec un type d'événement invalide"""
    print("\n📋 Test: Type invalide")
    try:
        response = requests.get(
            f"{API_URL}/ai/predict",
            params={
                "type_event": "invalid_type",
                "prix": 50,
                "jours": 30
            },
            timeout=5
        )
        print(f"   Status: {response.status_code}")
        print(f"   Response: {response.json()}")
    except Exception as e:
        print(f"   ❌ Erreur: {e}")

def main():
    print("=" * 60)
    print("  TEST API PRÉDICTION D'AFFLUENCE")
    print("=" * 60)
    
    # Test 1: Health check
    if not test_health():
        print("\n⚠️  L'API n'est pas démarrée!")
        print("   Lancez: python scripts/main.py")
        return
    
    # Test 2: Prédictions
    test_predict()
    
    # Test 3: Type invalide
    test_predict_invalid_type()
    
    print("\n" + "=" * 60)
    print("  TESTS TERMINÉS")
    print("=" * 60)

if __name__ == "__main__":
    main()
