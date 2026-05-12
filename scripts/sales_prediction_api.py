#!/usr/bin/env python3
"""HTTP API for Symfony SalesPredictionService.

Endpoints expected by src/Service/SalesPredictionService.php:
- GET /
- GET /health
- GET /produit/<product_id>/predict/<month>
"""

from __future__ import annotations

import csv
import json
import math
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import parse_qs, urlparse


BASE_DIR = Path(__file__).resolve().parent
DATASET = BASE_DIR / "vendu_data.csv"
HOST = "127.0.0.1"
PORT = 5000
MIN_PREDICTED_SALES = 10.0
MAX_PREDICTED_SALES = 20.0


def load_sales_baseline() -> tuple[float, int]:
    if not DATASET.is_file():
        return 35.0, 0

    values: list[float] = []
    try:
        with DATASET.open("r", encoding="utf-8", newline="") as handle:
            reader = csv.DictReader(handle)
            for row in reader:
                raw = row.get("billets_vendus") or row.get("ventes") or row.get("sales")
                if raw is None:
                    continue
                try:
                    values.append(float(raw))
                except ValueError:
                    continue
    except OSError:
        return 35.0, 0

    if not values:
        return 35.0, 0

    return sum(values) / len(values), len(values)


BASELINE_SALES, SAMPLE_COUNT = load_sales_baseline()


def predict_sales(product_id: int, month: int, custom_price: float | None = None) -> dict:
    month = max(1, min(12, month))

    seasonal_factor = {
        1: 0.82,
        2: 0.88,
        3: 0.95,
        4: 1.04,
        5: 1.12,
        6: 1.18,
        7: 1.26,
        8: 1.22,
        9: 1.08,
        10: 1.0,
        11: 0.92,
        12: 1.3,
    }[month]

    product_factor = 0.9 + ((product_id % 7) * 0.045)
    price_factor = 1.0
    if custom_price is not None and custom_price > 0:
        price_factor = max(0.65, min(1.25, 1.08 - (custom_price / 1000)))

    wave = 1 + (math.sin((product_id + month) * 0.85) * 0.08)
    raw_prediction = max(0.0, BASELINE_SALES * seasonal_factor * product_factor * price_factor * wave)
    scaled_prediction = raw_prediction / max(BASELINE_SALES, 1.0) * 15.0
    prediction = round(max(MIN_PREDICTED_SALES, min(MAX_PREDICTED_SALES, scaled_prediction)))

    if seasonal_factor >= 1.15:
        tendance = "hausse"
    elif seasonal_factor <= 0.92:
        tendance = "baisse"
    else:
        tendance = "stable"

    if SAMPLE_COUNT >= 100:
        confiance = "haute"
    elif SAMPLE_COUNT >= 20:
        confiance = "moyenne"
    else:
        confiance = "faible"

    return {
        "produit_id": product_id,
        "mois": month,
        "prediction_ventes": prediction,
        "confiance": confiance,
        "tendance": tendance,
        "modele": "sales_prediction_local_csv",
        "dataset_samples": SAMPLE_COUNT,
    }


class SalesPredictionHandler(BaseHTTPRequestHandler):
    server_version = "SalesPredictionAPI/1.0"

    def do_GET(self) -> None:
        parsed = urlparse(self.path)
        path = parsed.path.strip("/")

        if path == "":
            self.send_json({
                "service": "Sales Prediction API",
                "status": "online",
                "endpoints": ["/health", "/produit/{id}/predict/{mois}"],
                "model_loaded": SAMPLE_COUNT > 0,
            })
            return

        if path == "health":
            self.send_json({
                "status": "online",
                "model_loaded": SAMPLE_COUNT > 0,
                "dataset_samples": SAMPLE_COUNT,
            })
            return

        parts = path.split("/")
        if len(parts) == 4 and parts[0] == "produit" and parts[2] == "predict":
            try:
                product_id = int(parts[1])
                month = int(parts[3])
            except ValueError:
                self.send_json({"error": "Invalid product id or month"}, status=400)
                return

            query = parse_qs(parsed.query)
            custom_price = None
            if "prix" in query:
                try:
                    custom_price = float(query["prix"][0])
                except (ValueError, IndexError):
                    custom_price = None

            self.send_json(predict_sales(product_id, month, custom_price))
            return

        self.send_json({"error": "Not found"}, status=404)

    def log_message(self, format: str, *args) -> None:
        print("%s - %s" % (self.address_string(), format % args))

    def send_json(self, payload: dict, status: int = 200) -> None:
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(status)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)


def main() -> None:
    server = ThreadingHTTPServer((HOST, PORT), SalesPredictionHandler)
    print(f"Sales Prediction API running on http://{HOST}:{PORT}")
    print(f"Dataset: {DATASET} ({SAMPLE_COUNT} samples)")
    server.serve_forever()


if __name__ == "__main__":
    main()
