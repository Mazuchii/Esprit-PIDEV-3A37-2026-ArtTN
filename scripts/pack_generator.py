#!/usr/bin/env python3
"""
Generateur local de packs de sponsoring (IA + regles metier).

Entree:
  arg1: JSON evenement {titre, categorie, capacite, budget}
  arg2 (optionnel): chemin model .joblib

Sortie:
  JSON avec 3 packs recommandes (Bronze, Argent, Or).

Le modele (RandomForestRegressor) est entraine localement sur un petit
dataset "marketing culturel" synthetique, puis sauvegarde en local.
"""

from __future__ import annotations

import json
import math
import os
import random
import sys
from dataclasses import dataclass
from pathlib import Path
from typing import Any

import joblib
import numpy as np
from sklearn.ensemble import RandomForestRegressor


CATEGORY_GROUPS = {
    "vip": {"musique", "chant"},
    "material": {"potterie", "artisanat"},
}


def _normalize_category(raw: str) -> str:
    return (raw or "").strip().lower()


def _category_flags(category: str) -> tuple[int, int]:
    cat = _normalize_category(category)
    vip = 1 if cat in CATEGORY_GROUPS["vip"] else 0
    material = 1 if cat in CATEGORY_GROUPS["material"] else 0
    return vip, material


def _safe_float(value: Any, default: float = 0.0) -> float:
    try:
        number = float(value)
        if math.isfinite(number):
            return number
    except Exception:
        pass
    return default


def _safe_int(value: Any, default: int = 0) -> int:
    try:
        number = int(float(value))
        return max(number, 0)
    except Exception:
        return default


@dataclass
class EventPayload:
    titre: str
    categorie: str
    capacite: int
    budget: float

    @classmethod
    def from_json(cls, raw: str) -> "EventPayload":
        data = json.loads(raw)
        if not isinstance(data, dict):
            raise ValueError("Le JSON d'entree doit etre un objet.")

        titre = str(data.get("titre", "")).strip()
        categorie = str(data.get("categorie", "")).strip()
        capacite = _safe_int(data.get("capacite"), 0)
        budget = _safe_float(data.get("budget"), 0.0)

        if categorie == "":
            raise ValueError("La categorie est obligatoire.")

        if capacite <= 0:
            raise ValueError("La capacite doit etre > 0.")

        if budget <= 0:
            raise ValueError("Le budget doit etre > 0.")

        return cls(titre=titre, categorie=categorie, capacite=capacite, budget=budget)


def _build_training_dataset(seed: int = 42) -> tuple[np.ndarray, np.ndarray]:
    random.seed(seed)
    categories = [
        "musique",
        "chant",
        "potterie",
        "artisanat",
        "theatre",
        "peinture",
        "danse",
        "photographie",
    ]

    samples: list[list[float]] = []
    targets: list[list[float]] = []

    for _ in range(420):
        category = random.choice(categories)
        capacity = random.randint(80, 2400)
        budget = random.randint(3000, 160000)
        vip_flag, material_flag = _category_flags(category)

        capacity_factor = 0.8 + min(capacity, 3000) / 3000.0
        budget_factor = 0.7 + min(budget, 200000) / 200000.0

        # Base "marketing culturel" de reference
        bronze = budget * (0.010 + 0.006 * capacity_factor)
        argent = budget * (0.024 + 0.010 * capacity_factor)
        or_pack = budget * (0.042 + 0.016 * capacity_factor)

        if vip_flag:
            bronze *= 1.15
            argent *= 1.22
            or_pack *= 1.30
        if material_flag:
            bronze *= 1.10
            argent *= 1.15
            or_pack *= 1.18

        bronze *= budget_factor
        argent *= budget_factor
        or_pack *= budget_factor

        # Bruit leger pour eviter un dataset trop deterministe
        jitter = 1.0 + random.uniform(-0.08, 0.08)
        targets.append([bronze * jitter, argent * jitter, or_pack * jitter])
        samples.append([capacity, budget, vip_flag, material_flag])

    return np.array(samples, dtype=float), np.array(targets, dtype=float)


def _train_and_save_model(model_path: Path) -> RandomForestRegressor:
    x_train, y_train = _build_training_dataset()
    model = RandomForestRegressor(
        n_estimators=220,
        random_state=42,
        min_samples_leaf=2,
    )
    model.fit(x_train, y_train)
    model_path.parent.mkdir(parents=True, exist_ok=True)
    joblib.dump(model, model_path)
    return model


def _load_or_train(model_path: Path) -> RandomForestRegressor:
    if model_path.is_file():
        try:
            loaded = joblib.load(model_path)
            if isinstance(loaded, RandomForestRegressor):
                return loaded
        except Exception:
            pass
    return _train_and_save_model(model_path)


def _category_benefits(category: str) -> list[str]:
    normalized = _normalize_category(category)
    if normalized in CATEGORY_GROUPS["vip"]:
        return [
            "Acces VIP et hospitalite premium pour les invites",
            "Loge reservee et mentions micro pendant l'evenement",
            "Visibilite digitale prioritaire (site, reseaux sociaux, emailing)",
            "Invitations officielles pour partenaires et clients",
        ]
    if normalized in CATEGORY_GROUPS["material"]:
        return [
            "Presence physique du logo sur stand, signaletique et supports materiels",
            "Espace d'exposition des produits ou ateliers de marque",
            "Branding sur billets, badges et zone d'accueil",
            "Mise en avant visuelle dans les espaces artisanaux",
        ]
    return [
        "Logo sur les supports de communication de l'evenement",
        "Mentions sur les reseaux sociaux et le site officiel",
        "Invitations pour clients et collaborateurs",
        "Presence de marque dans la zone d'accueil",
    ]


def _compose_packs(event: EventPayload, model: RandomForestRegressor) -> list[dict[str, Any]]:
    vip_flag, material_flag = _category_flags(event.categorie)
    features = np.array([[event.capacite, event.budget, vip_flag, material_flag]], dtype=float)
    predicted = model.predict(features)[0].tolist()

    # Ajustement business explicite par capacite (visibilite)
    visibility_boost = 1.0 + min(event.capacite, 4000) / 4000.0 * 0.35
    adjusted = [val * visibility_boost for val in predicted]

    # Planchers par niveau pour eviter des prix identiques a 300 TND.
    # Ils evoluent avec la capacite et le budget.
    capacity_scale = 1.0 + min(event.capacite, 3000) / 3000.0
    budget_scale = 1.0 + min(event.budget, 200000.0) / 200000.0
    scale = 0.65 * capacity_scale + 0.35 * budget_scale

    bronze_floor = 220.0 * scale
    argent_floor = 460.0 * scale
    or_floor = 820.0 * scale

    bronze = max(bronze_floor, adjusted[0])
    argent = max(argent_floor, adjusted[1], bronze * 1.35)
    or_pack = max(or_floor, adjusted[2], argent * 1.35)

    # Variation controlee pour eviter des montants identiques a chaque clic.
    # On garde des variations modestes et on preserve la hierarchie des niveaux.
    bronze *= random.uniform(0.94, 1.06)
    argent *= random.uniform(0.95, 1.07)
    or_pack *= random.uniform(0.96, 1.08)

    # Ecart minimal explicite entre niveaux (en TND), croissant avec la visibilite.
    min_gap = 80.0 + min(event.capacite, 4000) / 4000.0 * 140.0
    if argent - bronze < min_gap:
        argent = bronze + min_gap
    if or_pack - argent < min_gap:
        or_pack = argent + min_gap

    adjusted = [bronze, argent, or_pack]

    benefits = _category_benefits(event.categorie)
    pack_names = ["Bronze", "Argent", "Or"]
    slices = [(0, 2), (0, 3), (0, 4)]

    packs: list[dict[str, Any]] = []
    for idx, name in enumerate(pack_names):
        start, end = slices[idx]
        packs.append(
            {
                "nom_pack": name,
                "montant_suggere": round(adjusted[idx], 2),
                "avantages": benefits[start:end],
            }
        )

    return packs


def main() -> int:
    if len(sys.argv) < 2:
        print(
            json.dumps(
                {"error": "Usage: pack_generator.py <event_json|--train-only> [model_path]"},
                ensure_ascii=False,
            )
        )
        return 1

    arg1 = sys.argv[1]
    model_path_arg = sys.argv[2] if len(sys.argv) >= 3 else ""

    try:
        default_model = Path("var") / "models" / "pack_generator_model.joblib"
        model_path = Path(model_path_arg) if model_path_arg else default_model

        if arg1 == "--train-only":
            _train_and_save_model(model_path)
            print(
                json.dumps(
                    {
                        "success": True,
                        "message": "Modele entraine localement.",
                        "model_path": str(model_path),
                        "model_type": "RandomForestRegressor",
                    },
                    ensure_ascii=False,
                )
            )
            return 0

        event = EventPayload.from_json(arg1)
    except Exception as exc:
        print(json.dumps({"error": f"Entree invalide: {exc}"}, ensure_ascii=False))
        return 1

    try:
        model = _load_or_train(model_path)
        packs = _compose_packs(event, model)
    except Exception as exc:
        print(json.dumps({"error": f"Generation IA impossible: {exc}"}, ensure_ascii=False))
        return 1

    print(
        json.dumps(
            {
                "success": True,
                "packs": packs,
                "model_path": str(model_path),
                "model_type": "RandomForestRegressor",
            },
            ensure_ascii=False,
        )
    )
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
