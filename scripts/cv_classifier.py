#!/usr/bin/env python3
"""Infer a local CV matching score (0-100) for Art.tn."""

from __future__ import annotations

import argparse
import json
from pathlib import Path
from typing import Any

import fitz  # PyMuPDF
import joblib
import numpy as np
from sklearn.metrics.pairwise import cosine_similarity


def normalize_text(text: str) -> str:
    cleaned = text.replace("\x00", " ").replace("\ufffd", " ")
    return " ".join(cleaned.split()).strip()


def extract_pdf_text(path: Path) -> str:
    parts: list[str] = []
    try:
        with fitz.open(path) as doc:
            for page in doc:
                parts.append(page.get_text("text"))
    except Exception:
        return ""
    return normalize_text("\n".join(parts))


def score_to_100(similarity: float) -> int:
    score = int(round(max(0.0, min(1.0, similarity)) * 100))
    return max(0, min(100, score))


def infer(
    model_path: Path,
    cv_path: Path,
    target_profile: str,
) -> dict[str, Any]:
    if not model_path.is_file():
        return {"success": False, "error": f"Modèle introuvable: {model_path}"}
    if not cv_path.is_file():
        return {"success": False, "error": f"CV introuvable: {cv_path}"}

    model = joblib.load(model_path)
    vectorizer = model.get("vectorizer")
    matrix = model.get("matrix")
    algorithm = str(model.get("algorithm", "centroid"))

    if vectorizer is None or matrix is None:
        return {"success": False, "error": "Modèle incomplet (vectorizer/matrix manquant)."}

    cv_text = extract_pdf_text(cv_path)
    if not cv_text:
        return {"success": False, "error": "Extraction du texte CV impossible."}

    if not target_profile.strip():
        return {"success": False, "error": "Profil cible vide."}

    query = vectorizer.transform([normalize_text(target_profile)])
    cv_vec = vectorizer.transform([cv_text])

    profile_sim = float(cosine_similarity(cv_vec, query)[0][0])

    if algorithm == "knn" and model.get("knn") is not None:
        knn = model["knn"]
        distances, _indices = knn.kneighbors(cv_vec, return_distance=True)
        knn_sim = float(1.0 - np.mean(distances[0]))
        similarity = max(0.0, min(1.0, (profile_sim * 0.7) + (knn_sim * 0.3)))
    else:
        centroids = model.get("centroids", {})
        centroid_sim = 0.0
        if centroids:
            sims = []
            for centroid in centroids.values():
                sim = float(cosine_similarity(cv_vec, centroid)[0][0])
                sims.append(sim)
            if sims:
                centroid_sim = float(np.mean(sims))
        similarity = max(0.0, min(1.0, (profile_sim * 0.8) + (centroid_sim * 0.2)))

    return {
        "success": True,
        "score": score_to_100(similarity),
        "similarity": round(similarity, 6),
        "engine": "local_tfidf_model",
        "algorithm": algorithm,
        "text_length": len(cv_text),
    }


def main() -> None:
    parser = argparse.ArgumentParser(description="Classify CV locally")
    parser.add_argument("--model-path", default="var/models/cv_local_model.joblib")
    parser.add_argument("--cv-path", required=True)
    parser.add_argument("--target-profile", required=True)
    args = parser.parse_args()

    result = infer(
        model_path=Path(args.model_path),
        cv_path=Path(args.cv_path),
        target_profile=args.target_profile,
    )
    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
