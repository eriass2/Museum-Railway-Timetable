#!/usr/bin/env python3
"""Generate Lennakatten fixture rows (red/orange from B-PDF, green-vard clone).

Run ``python scripts/fixtures/lennakatten/sync-lennakatten-rail-fixture.py`` first so
GRÖN/GUL rail (including Marielund train-change splits) is up to date before cloning
to green-vard. This script can also refresh RÖD/ORANGE from Tidtabellsboken del B.
"""

from __future__ import annotations

from lennakatten_anslag_tables import (
    SERVICES_CSV_HEADER,
    red_orange_service_csv_rows,
    red_orange_train_type_rows,
)
from lennakatten_b_pdf import b_rail_service_stops, b_stop_to_csv_row, parse_b_pdf
from lennakatten_green_vard import clone_green_rail_to_vard
from lennakatten_symbols import STOPTIMES_CSV_HEADER
from repo_paths import FIXTURE_DIR

ROOT = FIXTURE_DIR


def red_orange_stop_rows() -> list[str]:
    by_train, directions = parse_b_pdf()
    services = b_rail_service_stops(by_train, directions)
    rows: list[str] = []
    for service_code in sorted(services):
        if not (service_code.startswith("red-") or service_code.startswith("orange-")):
            continue
        stops = services[service_code]
        total = len(stops)
        for seq, stop in enumerate(stops, start=1):
            rows.append(b_stop_to_csv_row(service_code, seq, stop, total_stops=total))
    return rows


def main() -> None:
    services_path = ROOT / "services.csv"
    stoptimes_path = ROOT / "stoptimes.csv"
    train_types_path = ROOT / "service_train_types.csv"

    services_lines = services_path.read_text(encoding="utf-8").splitlines()
    stoptimes_lines = stoptimes_path.read_text(encoding="utf-8").splitlines()
    train_types_lines = train_types_path.read_text(encoding="utf-8").splitlines()

    kept_services: list[str] = [SERVICES_CSV_HEADER]
    kept_stoptimes: list[str] = [STOPTIMES_CSV_HEADER]
    kept_train_types: list[str] = [train_types_lines[0]]

    for line in services_lines[1:]:
        if not line.strip():
            continue
        code, timetable, *_rest = line.split(",", 3)
        if timetable == "green" and "-bus-" in code:
            kept_services.append(line.replace(",green,", ",green-buss,", 1))
            continue
        if timetable in ("red", "orange", "green-vard"):
            continue
        kept_services.append(line)

    for line in stoptimes_lines[1:]:
        if not line.strip():
            continue
        code = line.split(",", 1)[0]
        if code.startswith("red-") or code.startswith("orange-") or code.startswith("green-vard-"):
            continue
        kept_stoptimes.append(line)

    for line in train_types_lines[1:]:
        if not line.strip():
            continue
        code = line.split(",", 1)[0]
        if code.startswith("red-") or code.startswith("orange-") or code.startswith("green-vard-"):
            continue
        kept_train_types.append(line)

    vard_svc, vard_st, vard_tt = clone_green_rail_to_vard(
        kept_services, kept_stoptimes, kept_train_types
    )
    red_ora_svc = red_orange_service_csv_rows()
    red_ora_st = red_orange_stop_rows()
    red_ora_tt = red_orange_train_type_rows()

    services_path.write_text(
        "\n".join(kept_services + vard_svc + red_ora_svc) + "\n",
        encoding="utf-8",
    )
    stoptimes_path.write_text(
        "\n".join(kept_stoptimes + vard_st + red_ora_st) + "\n",
        encoding="utf-8",
    )
    train_types_path.write_text(
        "\n".join(kept_train_types + vard_tt + red_ora_tt) + "\n",
        encoding="utf-8",
    )
    print(
        f"Updated fixture: +{len(vard_svc)} green-vard services, "
        f"+{len(red_ora_svc)} red/orange"
    )


if __name__ == "__main__":
    main()
