#!/usr/bin/env python3
"""
Deterministic Mechanical Validator for LouisAiHarness.

Zero external dependencies (Python 3.8+ standard library only).
Verifies:
  - request  : architecture/request.md mandatory sections [OBBLIGATORIO]
  - specs    : 10 SSOT spec files in architecture/ (existence, status headers,
               placeholders, FR-XXX / ADR-XXX cross-file traceability,
               architecture/changes/HISTORY.md)
  - features : architecture/state/features.json schema, verification evidence rules,
               FR-XXX MVP coverage, architecture/state/progress.md & lessons-learned.md
  - env      : synchronization between architecture/infrastructure.md (.env table)
               and .env.example (when present)

Exit codes:
  0 = All checks passed (warnings allowed unless --strict-warnings)
  1 = One or more blocking errors detected
"""

from __future__ import annotations

import argparse
import json
import re
import sys
from dataclasses import asdict, dataclass, field
from pathlib import Path
from typing import Dict, List, Optional, Set, Tuple

SPEC_FILES: List[str] = [
    "functional-spec.md",
    "database-schema.md",
    "api-spec.md",
    "security.md",
    "architecture-backend.md",
    "design-spec.md",
    "architecture-frontend.md",
    "infrastructure.md",
    "coding-standards.md",
    "implementation-plan.md",
]

VALID_PROFILES = {"LITE", "STANDARD", "FULL"}
VALID_FEATURE_STATUSES = {"pending", "in_progress", "verified", "blocked"}

PLACEHOLDER_PATTERNS: List[Tuple[str, re.Pattern[str]]] = [
    ("unfilled `[...]` placeholder", re.compile(r"\[\.\.\.\]")),
    ("unfilled `[da compilare]` placeholder", re.compile(r"\[da\s+compilare", re.IGNORECASE)),
    ("unfilled `[es. ...]` example placeholder", re.compile(r"\[es\.\s+[^\]]+\]", re.IGNORECASE)),
    ("unfilled `[YYYY-MM-DD]` date placeholder", re.compile(r"\[YYYY-MM-DD[^\]]*\]")),
    ("unfilled `[TODO]` marker", re.compile(r"\[TODO[^\]]*\]", re.IGNORECASE)),
    ("table cell `TODO` marker", re.compile(r"\|\s*`?TODO`?\s*\|", re.IGNORECASE)),
]


@dataclass
class Finding:
    severity: str  # "ERROR" | "WARNING"
    scope: str
    file: str
    message: str
    line: Optional[int] = None


@dataclass
class ValidationReport:
    root: str
    mode: str
    findings: List[Finding] = field(default_factory=list)
    stats: Dict[str, object] = field(default_factory=dict)

    def add_error(self, scope: str, file: str, message: str, line: Optional[int] = None) -> None:
        self.findings.append(Finding("ERROR", scope, file, message, line))

    def add_warning(self, scope: str, file: str, message: str, line: Optional[int] = None) -> None:
        self.findings.append(Finding("WARNING", scope, file, message, line))

    @property
    def error_count(self) -> int:
        return sum(1 for f in self.findings if f.severity == "ERROR")

    @property
    def warning_count(self) -> int:
        return sum(1 for f in self.findings if f.severity == "WARNING")


def read_text(path: Path) -> str:
    return path.read_text(encoding="utf-8")


def rel_path(path: Path, root: Path) -> str:
    try:
        return path.relative_to(root).as_posix()
    except ValueError:
        return path.as_posix()


def scan_placeholders(content: str, *, skip_unchecked_checkboxes: bool = False) -> List[Tuple[int, str, str]]:
    """
    Scan non-blockquote lines for unfilled template placeholders.
    Blockquote lines (`> ...`) are skipped because templates put author instructions
    and usage examples inside blockquotes.
    """
    hits: List[Tuple[int, str, str]] = []
    for lineno, raw_line in enumerate(content.splitlines(), start=1):
        stripped = raw_line.strip()
        if not stripped or stripped.startswith(">"):
            continue
        if skip_unchecked_checkboxes and re.match(r"^-\s*\[\s*\]", stripped):
            continue
        # Skip prose lines that explicitly mention placeholder syntax as a rule
        lowered = stripped.lower()
        if any(
            phrase in lowered
            for phrase in (
                "segnaposto",
                "placeholder",
                "rimuovi gli esempi",
                "sostituisci ogni",
                "non lasciare",
                "mai lasciare",
                "nessun segnaposto",
            )
        ):
            continue
        for label, pattern in PLACEHOLDER_PATTERNS:
            match = pattern.search(raw_line)
            if match:
                hits.append((lineno, label, match.group(0)))
                break
    return hits


def parse_spec_status(content: str) -> Tuple[Optional[str], Optional[int]]:
    """Extract `- **Stato:** ...` from the top of a spec markdown document."""
    status_re = re.compile(r"^\s*-\s*\*\*Stato:\*\*\s*(.+?)\s*$", re.IGNORECASE)
    for lineno, line in enumerate(content.splitlines()[:30], start=1):
        m = status_re.match(line)
        if m:
            raw_val = m.group(1).strip().strip("`").strip()
            return raw_val, lineno
    return None, None


def normalize_status(raw: str) -> str:
    cleaned = raw.strip().strip("`").strip()
    upper = cleaned.upper()
    if "|" in cleaned or "DA COMPILARE" in upper or "[" in cleaned:
        return "UNFILLED"
    if upper.startswith("NON APPLICABILE"):
        return "NON APPLICABILE"
    if upper.startswith("APPROVATO"):
        return "APPROVATO"
    if upper.startswith("BOZZA"):
        return "BOZZA"
    return f"UNKNOWN:{cleaned}"


def extract_mandatory_sections(content: str) -> List[Tuple[str, int, str]]:
    """Split request.md into top-level `## ` sections marked `[OBBLIGATORIO]`."""
    sections: List[Tuple[str, int, List[str]]] = []
    current_title: Optional[str] = None
    current_line = 0
    current_lines: List[str] = []

    for lineno, line in enumerate(content.splitlines(), start=1):
        if line.startswith("## "):
            if current_title is not None:
                sections.append((current_title, current_line, current_lines))
            current_title = line[3:].strip()
            current_line = lineno
            current_lines = []
        elif current_title is not None:
            current_lines.append(line)

    if current_title is not None:
        sections.append((current_title, current_line, current_lines))

    result: List[Tuple[str, int, str]] = []
    for title, start_line, lines in sections:
        if "[OBBLIGATORIO]" in title.upper():
            result.append((title, start_line, "\n".join(lines)))
    return result


def strip_optional_subsections(body: str) -> str:
    """
    Blank out `### ... [CONSIGLIATO]` / `### ... [FACOLTATIVO]` subsections
    inside a mandatory `## ` section while preserving line numbers.
    """
    out_lines: List[str] = []
    skipping = False
    for line in body.splitlines():
        if line.startswith("### "):
            upper = line.upper()
            skipping = "[CONSIGLIATO]" in upper or "[FACOLTATIVO]" in upper
        out_lines.append("" if skipping else line)
    return "\n".join(out_lines)


def validate_request(req_path: Path, root: Path, report: ValidationReport) -> None:
    r_rel = rel_path(req_path, root)
    if not req_path.exists():
        report.add_error("request", r_rel, "File mancante: compila architecture/request.md (o lancia harness/check-request.md) prima di avviare start.md.")
        return

    content = read_text(req_path)
    mandatory_sections = extract_mandatory_sections(content)
    if not mandatory_sections:
        report.add_error(
            "request",
            r_rel,
            "Nessuna sezione marcata `[OBBLIGATORIO]` trovata in request.md.",
        )
        return

    report.stats["requestMandatorySections"] = len(mandatory_sections)

    for title, start_line, body in mandatory_sections:
        mandatory_body = strip_optional_subsections(body)
        hits = scan_placeholders(mandatory_body, skip_unchecked_checkboxes=True)
        if hits:
            first_rel_line, label, token = hits[0]
            report.add_error(
                "request",
                r_rel,
                f"Sezione obbligatoria '{title}' incompleta: trovato {label} (`{token}`) ({len(hits)} occorrenze).",
                line=start_line + first_rel_line,
            )

        # Ensure non-empty real content beyond headings/separators/blank checkboxes
        meaningful_lines = [
            ln.strip()
            for ln in mandatory_body.splitlines()
            if ln.strip()
            and not ln.strip().startswith(">")
            and not ln.strip().startswith("#")
            and not ln.strip().startswith("---")
            and not ln.strip().startswith("- [ ]")
        ]
        if not meaningful_lines:
            report.add_error(
                "request",
                r_rel,
                f"Sezione obbligatoria '{title}' non contiene testo compilato o opzioni selezionate.",
                line=start_line,
            )

        # Section 5 (Tipo di applicazione) must have at least one checked option
        if "tipo di applicazione" in title.lower():
            if not re.search(r"-\s*\[[xX]\]", mandatory_body):
                report.add_error(
                    "request",
                    r_rel,
                    f"Sezione '{title}': seleziona almeno una piattaforma/tipo di applicazione con `[x]`.",
                    line=start_line,
                )

        # Section 1: recommend selecting a Harness Profile
        if "identità del progetto" in title.lower() or "identita del progetto" in title.lower():
            if not re.search(
                r"-\s*\[[xX]\]\s*\*\*(LITE|STANDARD|FULL|Proponi tu)\*\*",
                mandatory_body,
                re.IGNORECASE,
            ):
                report.add_warning(
                    "request",
                    r_rel,
                    "Nessun Profilo Harness selezionato in Sezione 1 (`LITE`, `STANDARD`, `FULL` o `Proponi tu`).",
                    line=start_line,
                )


def extract_mvp_fr_ids(func_content: str) -> Set[str]:
    """
    Extract FR-XXX IDs whose priority is MVP from functional-spec.md.
    Supports both heading blocks (`#### `FR-001` ... - **Priorità:** MVP`)
    and table rows containing `FR-001` and `MVP`.
    """
    mvp_ids: Set[str] = set()
    lines = func_content.splitlines()
    current_fr: Optional[str] = None

    fr_heading_re = re.compile(r"^#{2,5}\s+`?(FR-\d{3})`?")
    prio_re = re.compile(r"\*\*Priorit[àa]:\*\*\s*(.+)", re.IGNORECASE)
    table_fr_re = re.compile(r"\b(FR-\d{3})\b")

    for line in lines:
        hm = fr_heading_re.match(line.strip())
        if hm:
            current_fr = hm.group(1)
            if re.search(r"\bMVP\b", line, re.IGNORECASE):
                mvp_ids.add(current_fr)
            continue

        if current_fr is not None:
            pm = prio_re.search(line)
            if pm:
                prio_val = pm.group(1).strip()
                if "MVP" in prio_val.upper() and "|" not in prio_val:
                    mvp_ids.add(current_fr)
                current_fr = None
                continue
            if line.startswith("## "):
                current_fr = None

        # Fallback: markdown table row explicitly listing FR-NNN and MVP
        if line.strip().startswith("|") and "MVP" in line.upper():
            for match in table_fr_re.finditer(line):
                if "|" in line and "[MVP /" not in line:
                    mvp_ids.add(match.group(1))

    return mvp_ids


def extract_defined_adrs(impl_content: str) -> Set[str]:
    adrs: Set[str] = set()
    for line in impl_content.splitlines():
        m = re.match(r"^\s*\|\s*`?(ADR-\d{3})`?\s*\|", line)
        if m:
            adrs.add(m.group(1))
        hm = re.match(r"^#{2,5}\s+`?(ADR-\d{3})`?", line.strip())
        if hm:
            adrs.add(hm.group(1))
    return adrs


def validate_specs(
    specs_dir: Path, root: Path, report: ValidationReport, require_approved: bool
) -> Tuple[Set[str], Dict[str, str]]:
    statuses: Dict[str, str] = {}
    contents: Dict[str, str] = {}

    for filename in SPEC_FILES:
        fpath = specs_dir / filename
        f_rel = rel_path(fpath, root)
        if not fpath.exists():
            report.add_error(
                "specs",
                f_rel,
                "File di specifica mancante (non eliminare file non applicabili: marcali `NON APPLICABILE`).",
            )
            continue

        content = read_text(fpath)
        contents[filename] = content

        raw_status, status_line = parse_spec_status(content)
        if raw_status is None:
            report.add_error(
                "specs",
                f_rel,
                "Intestazione `- **Stato:** ...` mancante nelle prime 30 righe.",
            )
            statuses[filename] = "MISSING"
            continue

        norm = normalize_status(raw_status)
        statuses[filename] = norm

        if norm == "UNFILLED":
            report.add_error(
                "specs",
                f_rel,
                f"Stato non compilato (`{raw_status}`): imposta `BOZZA`, `APPROVATO` o `NON APPLICABILE`.",
                line=status_line,
            )
        elif norm.startswith("UNKNOWN:"):
            report.add_error(
                "specs",
                f_rel,
                f"Stato non riconosciuto (`{raw_status}`): usa `BOZZA`, `APPROVATO` o `NON APPLICABILE`.",
                line=status_line,
            )
        elif norm == "BOZZA":
            msg = "Documento ancora in stato `BOZZA` (richiesto `APPROVATO` o `NON APPLICABILE` prima di Fase 2)."
            if require_approved:
                report.add_error("specs", f_rel, msg, line=status_line)
            else:
                report.add_warning("specs", f_rel, msg, line=status_line)
        elif norm == "NON APPLICABILE":
            if not re.search(r"non\s+applicabile\s*[—:-]\s*\S+", content, re.IGNORECASE):
                report.add_warning(
                    "specs",
                    f_rel,
                    "File marcato `NON APPLICABILE` senza motivazione esplicita (`Non applicabile — [motivo]`).",
                    line=status_line,
                )

        # Placeholder check (always check active docs; on NON APPLICABILE still ensure no `[...]` remains)
        hits = scan_placeholders(content)
        if hits:
            sample = ", ".join(f"L{ln}:{tok}" for ln, _, tok in hits[:5])
            suffix = f" (+{len(hits) - 5} altri)" if len(hits) > 5 else ""
            report.add_error(
                "specs",
                f_rel,
                f"Trovati {len(hits)} segnaposto non compilati: {sample}{suffix}.",
                line=hits[0][0],
            )

    # Cross-file traceability: FR-XXX (MVP) & ADR-XXX
    mvp_frs: Set[str] = set()
    func_content = contents.get("functional-spec.md", "")
    impl_content = contents.get("implementation-plan.md", "")
    api_content = contents.get("api-spec.md", "")

    if func_content and statuses.get("functional-spec.md") in {"APPROVATO", "BOZZA"}:
        mvp_frs = extract_mvp_fr_ids(func_content)
        report.stats["mvpRequirements"] = sorted(mvp_frs)
        if not mvp_frs:
            report.add_warning(
                "specs",
                rel_path(specs_dir / "functional-spec.md", root),
                "Nessun requisito `FR-XXX` con priorità `MVP` rilevato in functional-spec.md.",
            )

        if impl_content and statuses.get("implementation-plan.md") in {"APPROVATO", "BOZZA"}:
            for fr_id in sorted(mvp_frs):
                if not re.search(rf"\b{re.escape(fr_id)}\b", impl_content):
                    report.add_error(
                        "traceability",
                        rel_path(specs_dir / "implementation-plan.md", root),
                        f"Requisito MVP `{fr_id}` (da functional-spec.md) non assegnato ad alcuna milestone in implementation-plan.md.",
                    )

        if api_content and statuses.get("api-spec.md") in {"APPROVATO", "BOZZA"}:
            for fr_id in sorted(mvp_frs):
                if not re.search(rf"\b{re.escape(fr_id)}\b", api_content):
                    report.add_warning(
                        "traceability",
                        rel_path(specs_dir / "api-spec.md", root),
                        f"Requisito MVP `{fr_id}` non citato in api-spec.md (verifica se richiede un endpoint/comando o se è solo UI/interno).",
                    )

    # ADR traceability
    if impl_content and statuses.get("implementation-plan.md") in {"APPROVATO", "BOZZA"}:
        defined_adrs = extract_defined_adrs(impl_content)
        report.stats["definedAdrs"] = sorted(defined_adrs)
        adr_ref_re = re.compile(r"\b(ADR-\d{3})\b")
        for filename, content in contents.items():
            if filename == "implementation-plan.md":
                continue
            if statuses.get(filename) not in {"APPROVATO", "BOZZA"}:
                continue
            for lineno, line in enumerate(content.splitlines(), start=1):
                if line.strip().startswith(">"):
                    continue
                for m in adr_ref_re.finditer(line):
                    adr_id = m.group(1)
                    if adr_id not in defined_adrs:
                        report.add_error(
                            "traceability",
                            rel_path(specs_dir / filename, root),
                            f"Riferimento a `{adr_id}` non definito nel Registro ADR di implementation-plan.md.",
                            line=lineno,
                        )

    report.stats["specStatuses"] = statuses

    # Verify persistent change history file exists in architecture/changes/HISTORY.md
    history_path = specs_dir / "changes" / "HISTORY.md"
    if not history_path.exists():
        report.add_warning(
            "specs",
            rel_path(history_path, root),
            "Registro storico modifiche `architecture/changes/HISTORY.md` mancante.",
        )
    else:
        report.stats["changeHistoryPresent"] = True

    return mvp_frs, statuses


def validate_features_and_state(
    state_dir: Path,
    root: Path,
    mvp_frs: Set[str],
    report: ValidationReport,
) -> None:
    # progress.md & lessons-learned.md existence + placeholder check on progress.md
    progress_path = state_dir / "progress.md"
    lessons_path = state_dir / "lessons-learned.md"
    features_path = state_dir / "features.json"

    for req_file in (progress_path, lessons_path, features_path):
        if not req_file.exists():
            report.add_error(
                "harness",
                rel_path(req_file, root),
                f"File operativo harness mancante: `{req_file.name}`.",
            )

    if progress_path.exists():
        prog_content = read_text(progress_path)
        prog_hits = scan_placeholders(prog_content)
        if prog_hits:
            report.add_error(
                "harness",
                rel_path(progress_path, root),
                f"progress.md contiene {len(prog_hits)} segnaposto non compilati (primo a riga {prog_hits[0][0]}: `{prog_hits[0][2]}`).",
                line=prog_hits[0][0],
            )

    if not features_path.exists():
        return

    f_rel = rel_path(features_path, root)
    try:
        data = json.loads(read_text(features_path))
    except json.JSONDecodeError as exc:
        report.add_error("features", f_rel, f"JSON non valido: {exc}")
        return

    if not isinstance(data, dict):
        report.add_error("features", f_rel, "La radice di features.json deve essere un oggetto JSON.")
        return

    profile = data.get("profile")
    if profile not in VALID_PROFILES:
        report.add_error(
            "features",
            f_rel,
            f"Campo `profile` non valido (`{profile}`): atteso uno tra {sorted(VALID_PROFILES)}.",
        )

    if not str(data.get("project", "")).strip():
        report.add_error("features", f_rel, "Campo `project` vuoto in features.json.")

    features = data.get("features")
    if not isinstance(features, list) or len(features) == 0:
        report.add_error("features", f_rel, "Campo `features` mancante o vuoto in features.json.")
        return

    seen_ids: Set[str] = set()
    verified_count = 0

    for idx, feat in enumerate(features):
        if not isinstance(feat, dict):
            report.add_error("features", f_rel, f"Elemento features[{idx}] non è un oggetto.")
            continue

        fid = str(feat.get("id", "")).strip()
        title = str(feat.get("title", "")).strip()
        status = feat.get("status")
        milestone = str(feat.get("milestone", "")).strip()
        criteria = feat.get("acceptanceCriteria")
        evidence = feat.get("verificationEvidence")

        if not fid:
            report.add_error("features", f_rel, f"Elemento features[{idx}] privo di `id`.")
            continue
        if fid in seen_ids:
            report.add_error("features", f_rel, f"ID requisito duplicato in features.json: `{fid}`.")
        seen_ids.add(fid)

        if not title or "[Esempio" in title or "[...]" in title:
            report.add_error(
                "features",
                f_rel,
                f"Requisito `{fid}` ha un titolo segnaposto/esempio non sostituito.",
            )

        if not milestone:
            report.add_error("features", f_rel, f"Requisito `{fid}` privo di `milestone`.")

        if status not in VALID_FEATURE_STATUSES:
            report.add_error(
                "features",
                f_rel,
                f"Requisito `{fid}` ha stato non valido (`{status}`): atteso {sorted(VALID_FEATURE_STATUSES)}.",
            )

        if not isinstance(criteria, list) or not criteria or any("[...]" in str(c) or "[stato iniziale]" in str(c) for c in criteria):
            report.add_error(
                "features",
                f_rel,
                f"Requisito `{fid}` deve avere `acceptanceCriteria` reali (non vuoti e senza segnaposto).",
            )

        if not isinstance(evidence, dict):
            report.add_error(
                "features",
                f_rel,
                f"Requisito `{fid}` privo dell'oggetto `verificationEvidence`.",
            )
            continue

        # Anti-Test-Gaming: verified status requires real evidence
        if status == "verified":
            verified_count += 1
            tests = evidence.get("tests") or []
            runtime_check = str(evidence.get("runtimeCheck", "")).strip()
            if (not isinstance(tests, list) or len(tests) == 0) and not runtime_check:
                report.add_error(
                    "features",
                    f_rel,
                    f"Anti-Test-Gaming: requisito `{fid}` marcato `verified` senza evidenze in `verificationEvidence.tests` o `runtimeCheck`.",
                )

    for fr_id in sorted(mvp_frs):
        if fr_id not in seen_ids:
            report.add_error(
                "traceability",
                f_rel,
                f"Requisito MVP `{fr_id}` (da functional-spec.md) mancante in architecture/state/features.json.",
            )

    report.stats["featuresTracked"] = len(seen_ids)
    report.stats["featuresVerified"] = verified_count


def extract_env_vars_from_infra(infra_content: str) -> Set[str]:
    """Extract UPPER_SNAKE_CASE env var names from Section 4 of infrastructure.md."""
    in_section_4 = False
    env_vars: Set[str] = set()
    var_re = re.compile(r"^\|\s*`([A-Z][A-Z0-9_]{1,})`\s*\|")

    for line in infra_content.splitlines():
        if re.match(r"^##\s+4\.", line.strip()):
            in_section_4 = True
            continue
        if in_section_4 and line.startswith("## "):
            break
        if in_section_4:
            m = var_re.match(line.strip())
            if m:
                env_vars.add(m.group(1))
    return env_vars


def extract_env_vars_from_dotenv(dotenv_content: str) -> Set[str]:
    env_vars: Set[str] = set()
    key_re = re.compile(r"^\s*([A-Z][A-Z0-9_]{1,})\s*=")
    for line in dotenv_content.splitlines():
        stripped = line.strip()
        if not stripped or stripped.startswith("#"):
            continue
        m = key_re.match(stripped)
        if m:
            env_vars.add(m.group(1))
    return env_vars


def validate_env_sync(
    specs_dir: Path,
    root: Path,
    spec_statuses: Dict[str, str],
    report: ValidationReport,
) -> None:
    dotenv_path = root / ".env.example"
    infra_path = specs_dir / "infrastructure.md"

    if not dotenv_path.exists() or not infra_path.exists():
        report.stats["envSyncChecked"] = False
        return

    infra_status = spec_statuses.get("infrastructure.md")
    if infra_status is None:
        raw, _ = parse_spec_status(read_text(infra_path))
        infra_status = normalize_status(raw) if raw else "MISSING"

    if infra_status == "NON APPLICABILE":
        report.stats["envSyncChecked"] = False
        return

    report.stats["envSyncChecked"] = True
    spec_vars = extract_env_vars_from_infra(read_text(infra_path))
    file_vars = extract_env_vars_from_dotenv(read_text(dotenv_path))

    missing_in_dotenv = sorted(spec_vars - file_vars)
    undocumented_in_spec = sorted(file_vars - spec_vars)

    for var in missing_in_dotenv:
        report.add_error(
            "env",
            rel_path(dotenv_path, root),
            f"Variabile `{var}` definita in infrastructure.md Sezione 4 ma assente in `.env.example`.",
        )

    for var in undocumented_in_spec:
        report.add_warning(
            "env",
            rel_path(infra_path, root),
            f"Variabile `{var}` presente in `.env.example` ma non censita in infrastructure.md Sezione 4 (Spec Drift).",
        )


def print_human_report(report: ValidationReport) -> None:
    print(f"=== LouisAiHarness Validator (mode={report.mode}, root={report.root}) ===")
    if not report.findings:
        print("PASS: Tutti i controlli superati con 0 errori e 0 warning.")
    else:
        for finding in report.findings:
            loc = f"{finding.file}:{finding.line}" if finding.line else finding.file
            print(f"[{finding.severity}] ({finding.scope}) {loc} — {finding.message}")
        print("-" * 72)
        print(f"Totale: {report.error_count} errori, {report.warning_count} warning.")

    if report.stats:
        tracked = report.stats.get("featuresTracked")
        verified = report.stats.get("featuresVerified")
        if tracked is not None:
            print(f"Requisiti tracciati in features.json: {verified}/{tracked} verificati.")


def main(argv: Optional[List[str]] = None) -> int:
    # Ensure clean UTF-8 output on Windows consoles
    if hasattr(sys.stdout, "reconfigure"):
        try:
            sys.stdout.reconfigure(encoding="utf-8")
        except Exception:
            pass

    parser = argparse.ArgumentParser(
        description="Validatore meccanico deterministico per LouisAiHarness."
    )
    parser.add_argument(
        "--root",
        default=".",
        help="Directory radice del progetto da validare (default: directory corrente).",
    )
    parser.add_argument(
        "--specs-dir",
        default=None,
        help="Percorso directory architettura/specifiche (default: <root>/architecture).",
    )
    parser.add_argument(
        "--request-file",
        default=None,
        help="Percorso file request.md (default: <specs-dir>/request.md).",
    )
    parser.add_argument(
        "--state-dir",
        default=None,
        help="Percorso directory stato progetto (default: <specs-dir>/state).",
    )
    parser.add_argument(
        "--mode",
        choices=["all", "request", "specs", "features", "env"],
        default="all",
        help="Ambito dei controlli da eseguire (default: all).",
    )
    parser.add_argument(
        "--require-approved",
        action="store_true",
        help="Considera ERRORE i file di specifica ancora in stato BOZZA (consigliato in Fase 2 / CI).",
    )
    parser.add_argument(
        "--strict-warnings",
        action="store_true",
        help="Restituisce exit code 1 anche in presenza di soli warning.",
    )
    parser.add_argument(
        "--json",
        action="store_true",
        help="Emette il report in formato JSON strutturato.",
    )

    args = parser.parse_args(argv)
    root = Path(args.root).resolve()
    specs_dir = Path(args.specs_dir).resolve() if args.specs_dir else root / "architecture"
    request_file = Path(args.request_file).resolve() if args.request_file else specs_dir / "request.md"
    state_dir = Path(args.state_dir).resolve() if args.state_dir else specs_dir / "state"

    report = ValidationReport(root=root.as_posix(), mode=args.mode)

    mvp_frs: Set[str] = set()
    spec_statuses: Dict[str, str] = {}

    if args.mode in {"all", "request"}:
        validate_request(request_file, root, report)

    if args.mode in {"all", "specs"}:
        mvp_frs, spec_statuses = validate_specs(specs_dir, root, report, args.require_approved)
    elif args.mode == "features":
        func_path = specs_dir / "functional-spec.md"
        if func_path.exists():
            mvp_frs = extract_mvp_fr_ids(read_text(func_path))

    if args.mode in {"all", "features"}:
        validate_features_and_state(state_dir, root, mvp_frs, report)

    if args.mode in {"all", "env"}:
        validate_env_sync(specs_dir, root, spec_statuses, report)

    if args.json:
        payload = {
            "root": report.root,
            "mode": report.mode,
            "passed": report.error_count == 0 and (not args.strict_warnings or report.warning_count == 0),
            "errorCount": report.error_count,
            "warningCount": report.warning_count,
            "stats": report.stats,
            "findings": [asdict(f) for f in report.findings],
        }
        print(json.dumps(payload, indent=2, ensure_ascii=False))
    else:
        print_human_report(report)

    if report.error_count > 0:
        return 1
    if args.strict_warnings and report.warning_count > 0:
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
