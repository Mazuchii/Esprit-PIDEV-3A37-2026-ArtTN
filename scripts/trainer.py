#!/usr/bin/env python3
"""Train a local CV matching model for Art.tn."""

from __future__ import annotations

import argparse
import json
from pathlib import Path
from typing import Any

import fitz  # PyMuPDF
import joblib
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.neighbors import NearestNeighbors


def read_text_file(path: Path) -> str:
    for encoding in ("utf-8", "utf-8-sig", "cp1252", "latin-1"):
        try:
            return path.read_text(encoding=encoding, errors="ignore")
        except OSError:
            return ""
        except Exception:
            continue
    return ""


def extract_pdf_text(path: Path) -> str:
    text_parts: list[str] = []
    try:
        with fitz.open(path) as doc:
            for page in doc:
                text_parts.append(page.get_text("text"))
    except Exception:
        return ""
    return "\n".join(text_parts)


def normalize_text(text: str) -> str:
    cleaned = text.replace("\x00", " ").replace("\ufffd", " ")
    return " ".join(cleaned.split()).strip()


def load_training_samples(training_dir: Path) -> tuple[list[str], list[str]]:
    texts: list[str] = []
    labels: list[str] = []

    if not training_dir.is_dir():
        return texts, labels

    for path in sorted(training_dir.rglob("*")):
        if not path.is_file():
            continue
        ext = path.suffix.lower()
        if ext not in (".txt", ".pdf"):
            continue

        label = path.parent.name.lower().strip() or "general"
        raw = extract_pdf_text(path) if ext == ".pdf" else read_text_file(path)
        text = normalize_text(raw)
        if not text:
            continue

        texts.append(text)
        labels.append(label)

    return texts, labels


def train(
    training_dir: Path,
    model_path: Path,
    algorithm: str,
    n_neighbors: int,
) -> dict[str, Any]:
    texts, labels = load_training_samples(training_dir)
    if not texts:
        return {
            "success": False,
            "error": f"Aucun document valide trouve dans {training_dir}",
        }

    vectorizer = TfidfVectorizer(
        lowercase=True,
        strip_accents="unicode",
        ngram_range=(1, 2),
        min_df=1,
        max_features=20000,
    )
    matrix = vectorizer.fit_transform(texts)

    payload: dict[str, Any] = {
        "vectorizer": vectorizer,
        "matrix": matrix,
        "labels": labels,
        "documents_count": len(texts),
        "algorithm": algorithm,
    }

    if algorithm == "knn":
        k = max(1, min(n_neighbors, len(texts)))
        knn = NearestNeighbors(metric="cosine", n_neighbors=k)
        knn.fit(matrix)
        payload["knn"] = knn
    else:
        centroids: dict[str, Any] = {}
        unique_labels = sorted(set(labels))
        for label in unique_labels:
            idx = [i for i, lbl in enumerate(labels) if lbl == label]
            sub = matrix[idx]
            centroids[label] = np.asarray(sub.mean(axis=0))
        payload["centroids"] = centroids

    model_path.parent.mkdir(parents=True, exist_ok=True)
    joblib.dump(payload, model_path)

    return {
        "success": True,
        "model_path": str(model_path),
        "algorithm": algorithm,
        "documents_count": len(texts),
        "labels": sorted(set(labels)),
    }


def main() -> None:
    parser = argparse.ArgumentParser(description="Train local CV model")
    parser.add_argument(
        "--training-dir",
        default="training_data",
        help="Directory containing .txt/.pdf documents",
    )
    parser.add_argument(
        "--model-path",
        default="var/models/cv_local_model.joblib",
        help="Output .joblib model path",
    )
    parser.add_argument(
        "--algorithm",
        choices=("centroid", "knn"),
        default="centroid",
        help="Training strategy",
    )
    parser.add_argument(
        "--neighbors",
        type=int,
        default=3,
        help="K for KNN (if algorithm=knn)",
    )

    args = parser.parse_args()
    result = train(
        Path(args.training_dir),
        Path(args.model_path),
        args.algorithm,
        args.neighbors,
    )
    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
