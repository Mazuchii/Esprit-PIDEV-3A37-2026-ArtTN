import pandas as pd
import numpy as np
from sklearn.model_selection import train_test_split
from sklearn.ensemble import RandomForestRegressor
from sklearn.metrics import mean_squared_error
import joblib
import os
from sqlalchemy import create_engine

# Database connection
def get_db_connection():
    return create_engine('mysql+pymysql://root:@127.0.0.1/art_db?charset=utf8mb4')

# Collect sales data
def collect_sales_data():
    conn = get_db_connection()
    query = """
    SELECT
        p.id as produit_id,
        p.nom,
        p.prix,
        MONTH(c.date) as mois,
        YEAR(c.date) as annee,
        CAST(SUM(cc.quantite) AS DECIMAL(10,2)) as ventes_reelles,
        COUNT(DISTINCT c.id) as nombre_commandes
    FROM produit p
    LEFT JOIN commande_confirme cc ON p.id = cc.produit_id
    LEFT JOIN commande c ON cc.commande_id = c.id
    WHERE c.status = 'confirmed'
    GROUP BY p.id, MONTH(c.date), YEAR(c.date)
    ORDER BY p.id, c.date
    """
    df = pd.read_sql(query, conn)
    conn.close()
    return df

# Prepare features
def prepare_features(df):
    # Convertir mois en numérique
    df['mois'] = pd.to_numeric(df['mois'], errors='coerce')

    # Convertir colonnes numériques
    df['prix'] = pd.to_numeric(df['prix'], errors='coerce')
    df['nombre_commandes'] = pd.to_numeric(df['nombre_commandes'], errors='coerce')
    df['ventes_reelles'] = pd.to_numeric(df['ventes_reelles'], errors='coerce')

    # Features circulaires
    df['mois_sin'] = np.sin(2 * np.pi * df['mois'] / 12)
    df['mois_cos'] = np.cos(2 * np.pi * df['mois'] / 12)

    # Prix
    df['prix_log'] = np.log1p(df['prix'])

    # Remplacer NaN
    df = df.fillna(0)

    # Assurer que les colonnes sont de type float
    numeric_cols = ['prix', 'nombre_commandes', 'ventes_reelles', 'mois_sin', 'mois_cos', 'prix_log']
    df[numeric_cols] = df[numeric_cols].astype(float)

    features = ['mois_sin', 'mois_cos', 'prix_log', 'nombre_commandes']
    target = 'ventes_reelles'

    y = df[target]
    y = pd.to_numeric(y, errors='coerce').fillna(0).astype(float)

    return df[features], y

# Train model
def train_model():
    df = collect_sales_data()
    if df.empty:
        print("No sales data found")
        return
    
    X, y = prepare_features(df)
    
    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42)
    
    model = RandomForestRegressor(n_estimators=100, random_state=42)
    model.fit(X_train, y_train)
    
    # Evaluate
    y_pred = model.predict(X_test)
    mse = mean_squared_error(y_test, y_pred)
    print(f"Mean Squared Error: {mse}")
    
    # Save model
    os.makedirs('models', exist_ok=True)
    joblib.dump(model, 'models/sales_prediction_model.pkl')
    print("Model saved to models/sales_prediction_model.pkl")

if __name__ == '__main__':
    train_model()
