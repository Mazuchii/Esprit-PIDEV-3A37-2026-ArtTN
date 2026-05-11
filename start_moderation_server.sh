#!/bin/bash

echo "========================================"
echo "  Démarrage du serveur de modération"
echo "========================================"
echo ""

# Vérifier si Python est installé
if ! command -v python3 &> /dev/null; then
    echo "[ERREUR] Python n'est pas installé"
    echo "Veuillez installer Python 3.8+ depuis https://www.python.org/"
    exit 1
fi

echo "[OK] Python est installé"
echo ""

# Vérifier si les dépendances sont installées
echo "Vérification des dépendances..."
if ! python3 -c "import flask" &> /dev/null; then
    echo "[INFO] Installation des dépendances..."
    pip3 install -r requirements.txt
    if [ $? -ne 0 ]; then
        echo "[ERREUR] Échec de l'installation des dépendances"
        exit 1
    fi
else
    echo "[OK] Dépendances déjà installées"
fi

echo ""
echo "========================================"
echo "  Serveur démarré sur http://localhost:5001"
echo "  Appuyez sur Ctrl+C pour arrêter"
echo "========================================"
echo ""

# Démarrer le serveur
python3 app_bilingual.py
