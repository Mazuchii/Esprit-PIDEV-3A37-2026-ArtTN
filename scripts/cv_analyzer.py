#!/usr/bin/env python3
import argparse
import json
import hashlib
import math
import os
import re
import shutil
import subprocess
import sys
import tempfile
import unicodedata
from collections import Counter


def find_windows_poppler_tool(tool_name: str) -> str | None:
    local_app_data = os.environ.get("LOCALAPPDATA", "")
    if not local_app_data:
        return None
    base = os.path.join(local_app_data, "Microsoft", "WinGet", "Packages")
    if not os.path.isdir(base):
        return None

    for entry in os.listdir(base):
        if not entry.startswith("oschwartz10612.Poppler_"):
            continue
        poppler_root = os.path.join(base, entry)
        for sub in os.listdir(poppler_root):
            if not sub.startswith("poppler-"):
                continue
            candidate = os.path.join(poppler_root, sub, "Library", "bin", f"{tool_name}.exe")
            if os.path.isfile(candidate):
                return candidate
    return None


def resolve_tool(tool_name: str) -> str | None:
    path = shutil.which(tool_name)
    if path:
        return path

    if os.name == "nt":
        if tool_name == "tesseract":
            candidate = r"C:\Program Files\Tesseract-OCR\tesseract.exe"
            if os.path.isfile(candidate):
                return candidate
        if tool_name in ("pdftotext", "pdftoppm"):
            return find_windows_poppler_tool(tool_name)
    return None


def run_cmd(cmd: list[str]) -> str:
    result = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True, check=False)
    return result.stdout.strip()


def extract_pdf_text_raw(pdf_path: str) -> str:
    try:
        with open(pdf_path, "rb") as f:
            data = f.read().decode("latin-1", errors="ignore")
    except Exception:
        return ""

    tokens = []
    tokens.extend(re.findall(r"\(([^)]{2,})\)\s*Tj", data, flags=re.DOTALL))
    for arr in re.findall(r"\[(.*?)\]\s*TJ", data, flags=re.DOTALL):
        tokens.extend(re.findall(r"\(([^)]{2,})\)", arr, flags=re.DOTALL))

    clean = []
    for t in tokens:
        s = t.replace("\\n", " ").replace("\\r", " ").replace("\\t", " ")
        s = re.sub(r"\\[0-7]{1,3}", " ", s)
        s = s.strip()
        if len(s) >= 2:
            clean.append(s)

    return re.sub(r"\s+", " ", " ".join(clean)).strip()


def extract_text_from_pdf(pdf_path: str, tessdata_dir: str | None) -> tuple[str, str]:
    pdftotext = resolve_tool("pdftotext")
    pdftoppm = resolve_tool("pdftoppm")
    tesseract = resolve_tool("tesseract")

    if pdftotext:
        txt = run_cmd([pdftotext, "-layout", "-enc", "UTF-8", pdf_path, "-"])
        if len(txt) > 80:
            return txt, "pdftotext"

    raw = extract_pdf_text_raw(pdf_path)
    if len(raw) > 80:
        return raw, "pdf_raw"

    if pdftoppm and tesseract:
        with tempfile.TemporaryDirectory(prefix="cv_ocr_") as td:
            prefix = os.path.join(td, "page")
            subprocess.run([pdftoppm, "-f", "1", "-l", "3", "-r", "200", "-png", pdf_path, prefix], check=False)
            images = [os.path.join(td, p) for p in os.listdir(td) if p.startswith("page-") and p.endswith(".png")]
            parts = []
            for img in sorted(images):
                base_cmd = [tesseract]
                if tessdata_dir and os.path.isdir(tessdata_dir):
                    base_cmd.extend(["--tessdata-dir", tessdata_dir])

                ocr = run_cmd(base_cmd + [img, "stdout", "-l", "fra+eng"])
                if not ocr:
                    ocr = run_cmd(base_cmd + [img, "stdout", "-l", "eng"])
                if ocr:
                    parts.append(ocr)

            txt = "\n".join(parts).strip()
            if len(txt) > 30:
                return txt, "ocr_tesseract"

    return "", "none"


def normalize_text(text: str) -> str:
    # Accent-insensitive matching (fr/en) so "développeur" ~= "developpeur".
    text = unicodedata.normalize("NFKD", text)
    text = "".join(ch for ch in text if not unicodedata.combining(ch))
    return text.lower()


def tokenize(text: str) -> list[str]:
    norm = normalize_text(text)
    return re.findall(r"[a-z0-9+#._-]{2,}", norm)


def tfidf_cosine(doc_a: str, doc_b: str) -> float:
    ta = tokenize(doc_a)
    tb = tokenize(doc_b)
    if not ta or not tb:
        return 0.0

    ca = Counter(ta)
    cb = Counter(tb)
    vocab = set(ca.keys()) | set(cb.keys())

    vec_a = {}
    vec_b = {}
    for term in vocab:
        df = int(term in ca) + int(term in cb)
        idf = math.log((2 + 1) / (df + 1)) + 1.0
        vec_a[term] = (ca.get(term, 0) / len(ta)) * idf
        vec_b[term] = (cb.get(term, 0) / len(tb)) * idf

    dot = sum(vec_a[t] * vec_b[t] for t in vocab)
    na = math.sqrt(sum(v * v for v in vec_a.values()))
    nb = math.sqrt(sum(v * v for v in vec_b.values()))
    if na == 0.0 or nb == 0.0:
        return 0.0
    return dot / (na * nb)


def score_cv(cv_text: str, job_title: str, job_description: str) -> dict:
    job_text = f"{job_title} {job_description}".strip()
    sim = tfidf_cosine(cv_text, job_text)
    cv_tokens_list = tokenize(cv_text)
    job_tokens_list = tokenize(job_text)
    cv_tokens = set(cv_tokens_list)
    job_tokens = set(job_tokens_list)

    skills = {
        "backend": ["php", "symfony", "api", "mysql", "postgresql", "sql", "docker"],
        "frontend": ["javascript", "typescript", "react", "vue", "html", "css"],
        "design": ["figma", "ux", "ui", "prototype", "wireframe"],
        "data": ["python", "pandas", "sql", "dashboard", "analytics", "excel"],
        "marketing": ["seo", "content", "social", "campaign", "kpi", "ads"],
        "qa": ["testing", "qa", "automation", "cypress", "selenium", "pytest"],
    }
    languages_catalog = ["francais", "français", "anglais", "english", "arabic", "arabe", "german", "allemand", "spanish", "espagnol"]
    education_catalog = ["licence", "master", "ingenieur", "bachelor", "doctorat", "phd", "universite", "ecole", "formation"]

    skill_hits = []
    for group, words in skills.items():
        if any(w in cv_tokens for w in words):
            skill_hits.append(group)

    overlap = len(cv_tokens & job_tokens)
    word_count = len(cv_tokens_list)

    stopwords = {
        "et", "ou", "de", "du", "des", "le", "la", "les", "un", "une", "pour", "avec",
        "dans", "sur", "par", "the", "and", "for", "with", "from", "that", "this", "your",
        "vous", "nous", "notre", "votre", "poste", "profil", "mission", "offre", "job",
        "experience", "exigence", "responsable", "candidat", "recherche", "entreprise",
    }
    job_core_terms_raw = {
        t for t in job_tokens
        if len(t) >= 4 and t not in stopwords and not t.isdigit()
    }
    # Focus on meaningful terms: limit to top-frequency tokens from the job text
    # to avoid diluting coverage with generic wording.
    job_freq = Counter(t for t in job_tokens_list if t in job_core_terms_raw)
    top_job_terms = {t for t, _ in job_freq.most_common(30)}

    known_keywords = {
        "php", "symfony", "laravel", "python", "java", "spring", "node", "javascript",
        "typescript", "react", "vue", "angular", "html", "css", "sass", "tailwind",
        "mysql", "postgresql", "sql", "mongodb", "redis", "api", "rest", "graphql",
        "docker", "kubernetes", "aws", "azure", "gcp", "git", "linux", "ci", "cd",
        "testing", "pytest", "phpunit", "selenium", "cypress", "figma", "ux", "ui",
        "seo", "analytics", "powerbi", "excel", "communication", "leadership",
    }
    keyword_terms = {t for t in job_tokens if t in known_keywords}
    job_core_terms = (top_job_terms | keyword_terms)

    if not job_core_terms:
        job_core_terms = job_core_terms_raw

    covered_terms = job_core_terms & cv_tokens
    coverage = (len(covered_terms) / max(1, len(job_core_terms)))
    missing_terms = sorted(job_core_terms - cv_tokens)
    covered_terms_sorted = sorted(covered_terms)

    exp_matches = re.findall(r"(\d{1,2})\s*(?:ans|an|years|year)", cv_text.lower())
    experience_years = 0
    if exp_matches:
        try:
            experience_years = max(int(x) for x in exp_matches)
        except Exception:
            experience_years = 0
    experience_mentions = [f"{x} ans" for x in exp_matches[:8]]

    score = 20
    # Similarity gets a smoother floor to reduce false negatives for rich CVs.
    similarity_points = min(40, int((sim ** 0.8) * 100 * 0.55))
    coverage_points = min(30, int(coverage * 100 * 0.6))
    skills_points = min(14, len(skill_hits) * 2)

    score += similarity_points
    score += coverage_points
    score += skills_points
    score += min(8, int(math.log(max(1, word_count), 1.4)))
    score += min(8, experience_years)
    if word_count > 220:
        score += 4
    elif word_count < 120:
        score -= 10
    if coverage < 0.2:
        score -= 8

    # Boost if CV clearly matches technical expectations of the offer.
    if coverage >= 0.45 and len(skill_hits) >= 3:
        score += 8
    if coverage >= 0.60 and len(skill_hits) >= 4:
        score += 6

    score = max(0, min(100, score))

    strengths = []
    weaknesses = []

    if sim >= 0.18:
        strengths.append("Bon alignement global entre le CV et l'offre.")
    if coverage >= 0.35:
        strengths.append("Bonne couverture des mots-cles du poste.")
    if len(skill_hits) >= 3 and score >= 55:
        strengths.append("Competences variees et pertinentes detectees.")
    if word_count >= 220:
        strengths.append("CV detaille avec assez de contenu.")
    if experience_years >= 3:
        strengths.append("Experience significative detectee.")
    if not strengths:
        strengths.append("Profil exploitable avec marge d'amelioration.")

    if sim < 0.1 or coverage < 0.2:
        weaknesses.append("Alignement faible avec les besoins de l'offre.")
    if word_count < 120:
        weaknesses.append("CV trop court pour evaluer precisement l'experience.")
    if len(skill_hits) <= 1 and score < 60:
        weaknesses.append("Peu de competences cles detectees.")
    if experience_years == 0 and score < 60:
        weaknesses.append("Experience explicite peu visible dans le CV.")
    if score < 50 and len(weaknesses) < 2:
        weaknesses.append("Le contenu reste insuffisant pour ce poste cible.")
    if not weaknesses:
        weaknesses.append("Aucun blocage majeur detecte automatiquement.")

    recommendation = (
        "Profil solide, entretien recommande."
        if score >= 75
        else ("Profil moyen, entretien possible selon priorite." if score >= 55 else "Profil faible pour ce poste.")
    )

    matched_languages = sorted({lang for lang in languages_catalog if lang in cv_tokens})
    matched_education = sorted({term for term in education_catalog if term in cv_tokens})

    score_components = {
        "similarity": similarity_points,
        "coverage": coverage_points,
        "skills": skills_points,
        "content_volume": min(8, int(math.log(max(1, word_count), 1.4))),
        "experience": min(8, experience_years),
    }

    return {
        "score": int(score),
        "summary": (
            "Evaluation locale via modele Python (TF-IDF + couverture metier + regles). "
            f"Similarite={sim:.2f}, couverture={coverage:.2f}, mots={word_count}."
        ),
        "recommendation": recommendation,
        "strengths": strengths,
        "weaknesses": weaknesses,
        "details": {
            "score_components": score_components,
            "matched_job_keywords": covered_terms_sorted[:30],
            "missing_job_keywords": missing_terms[:30],
            "skill_groups_found": skill_hits,
            "languages_detected": matched_languages,
            "education_signals": matched_education,
            "experience_mentions": experience_mentions,
            "experience_years_detected": experience_years,
            "job_core_terms_count": len(job_core_terms),
            "job_core_terms_covered_count": len(covered_terms),
        },
        "signals": {
            "similarity": round(sim, 4),
            "coverage": round(coverage, 4),
            "overlap_terms": overlap,
            "job_core_terms": len(job_core_terms),
            "skill_groups": len(skill_hits),
            "word_count": word_count,
            "experience_years_detected": experience_years,
            "cv_fingerprint": hashlib.sha1(cv_text[:5000].encode("utf-8", errors="ignore")).hexdigest()[:12],
        },
    }


def print_json(payload: dict) -> None:
    # Delimiters help PHP extract JSON even if the environment emits extra logs.
    raw = json.dumps(payload, ensure_ascii=False)
    print("__CV_JSON_START__" + raw + "__CV_JSON_END__")


def main() -> None:
    try:
        sys.stdout.reconfigure(encoding="utf-8")
    except Exception:
        pass

    parser = argparse.ArgumentParser()
    parser.add_argument("--cv", required=True, help="Absolute CV path")
    parser.add_argument("--job-title", default="")
    parser.add_argument("--job-description", default="")
    parser.add_argument("--tessdata-dir", default="")
    args = parser.parse_args()

    if not os.path.isfile(args.cv):
        print_json({"success": False, "error": "CV introuvable."})
        return

    text, method = extract_text_from_pdf(args.cv, args.tessdata_dir or None)
    if not text:
        print_json(
            {
                "success": False,
                "error": "Impossible d'extraire le texte du CV (PDF/OCR).",
                "extraction_method": method,
            }
        )
        return

    model = score_cv(text, args.job_title, args.job_description)
    model.update(
        {
            "success": True,
            "engine": "python_ai_model",
            "extraction_method": method,
            "text_length": len(text),
        }
    )
    print_json(model)


if __name__ == "__main__":
    main()
