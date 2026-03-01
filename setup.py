#!/usr/bin/env python3
"""Setup helper for local CV ML pipeline."""

from __future__ import annotations

import subprocess
import sys
import urllib.request
from pathlib import Path


REQUIREMENTS = [
    "scikit-learn>=1.2.0",
    "joblib>=1.2.0",
    "PyMuPDF>=1.24.0",
]

FRENCH_RESOURCE = """marketing
sponsoring
partenariat
campagne
communication
evenementiel
publicite
audience
performance
marque
"""
FRENCH_RESOURCE_URL = "https://raw.githubusercontent.com/stopwords-iso/stopwords-fr/master/stopwords-fr.txt"


def run_pip_install() -> None:
    cmd = [sys.executable, "-m", "pip", "install", *REQUIREMENTS]
    subprocess.check_call(cmd)


def install_french_resources(project_root: Path) -> None:
    resources_dir = project_root / "scripts" / "resources"
    resources_dir.mkdir(parents=True, exist_ok=True)
    out_file = resources_dir / "french_language_model.txt"
    content = FRENCH_RESOURCE
    try:
        with urllib.request.urlopen(FRENCH_RESOURCE_URL, timeout=10) as response:
            remote_content = response.read().decode("utf-8", errors="ignore").strip()
            if remote_content:
                content = remote_content
    except Exception:
        # Offline fallback: bundled french terms.
        pass

    out_file.write_text(content, encoding="utf-8")


def main() -> None:
    project_root = Path(__file__).resolve().parent
    run_pip_install()
    install_french_resources(project_root)
    print("Setup termine: dependances Python + ressource francaise locale installees.")


if __name__ == "__main__":
    main()
