"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_prepare_group_split():
    import argparse
    import json
    import random
    import unicodedata
    from itertools import combinations
    from pathlib import Path

    import pandas as pd


    SEED = 42

    RATIOS = {
        "train": 0.70,
        "validation": 0.15,
        "test": 0.15
    }


    def read_table(path):

        return pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        ).replace("", pd.NA)


    def normalize_entity(value):

        if pd.isna(value):
            raise ValueError("Missing entity name.")

        value = unicodedata.normalize(
            "NFKC", str(value)
        )

        value = " ".join(
            value.casefold().split()
        )

        if not value:
            raise ValueError("Empty entity name.")

        return value


    def prepare_moteml_split(data_root):

        base = data_root / "MoteML" / "transformed"

        bank = read_table(
            base / "bank_transactions.csv"
        )

        payments = read_table(
            base / "payment_references.csv"
        )

        refs = read_table(
            base / "matching_references.csv"
        )

        for table in [bank, payments, refs]:

            if table["context_id"].isna().any():
                raise ValueError("Missing context ID.")

            if table["context_id"].duplicated().any():
                raise ValueError("Duplicate context ID.")

        if not (
            set(bank["context_id"])
            == set(payments["context_id"])
            == set(refs["context_id"])
        ):
            raise ValueError("Context sets do not match.")

        data = bank[
            ["context_id", "region"]
        ].merge(
            payments[["context_id", "payee"]],
            on="context_id",
            validate="one_to_one"
        ).merge(
            refs[
                ["context_id", "reference_status"]
            ],
            on="context_id",
            validate="one_to_one"
        )

        # Exclude incomplete references from
        # the provisional split, not from raw data.
        eligible = data.loc[
            data["reference_status"].eq(
                "REFERENCES_PRESENT"
            )
        ].copy()

        excluded = data.loc[
            ~data["context_id"].isin(
                eligible["context_id"]
            )
        ].copy()

        eligible["entity_group"] = (
            eligible["payee"]
            .map(normalize_entity)
        )

        # Group identical normalized names across regions.
        group_sizes = (
            eligible.groupby("entity_group")
            .size()
            .to_dict()
        )

        groups = sorted(group_sizes)

        rng = random.Random(SEED)
        rng.shuffle(groups)

        # Assign large groups first.
        groups.sort(
            key=lambda group: group_sizes[group],
            reverse=True
        )

        total = len(eligible)

        targets = {
            name: total * ratio
            for name, ratio in RATIOS.items()
        }

        counts = {
            name: 0
            for name in RATIOS
        }

        assignments = {}

        for group in groups:

            selected = max(
                RATIOS,
                key=lambda name: (
                    targets[name] - counts[name]
                ) / targets[name]
            )

            assignments[group] = selected

            counts[selected] += group_sizes[group]

        eligible["split"] = (
            eligible["entity_group"]
            .map(assignments)
        )

        eligible["split_status"] = (
            "DRAFT_PENDING_G0"
        )

        eligible["seed"] = SEED

        if eligible["split"].isna().any():
            raise ValueError("Unassigned contexts.")

        if len(eligible) + len(excluded) != len(data):
            raise ValueError("Row count mismatch.")

        return eligible, excluded, refs


    def check_leakage(data, refs):

        context_sets = {}
        entity_sets = {}
        ledger_sets = {}

        ref_lookup = refs.set_index(
            "context_id"
        )["reference_ledger_ids"].to_dict()

        for split in RATIOS:

            part = data.loc[
                data["split"].eq(split)
            ]

            context_sets[split] = set(
                part["context_id"]
            )

            entity_sets[split] = set(
                part["entity_group"]
            )

            ledger_ids = set()

            for context_id in part["context_id"]:

                keys = json.loads(
                    ref_lookup[context_id]
                )

                ledger_ids.update(keys)

            ledger_sets[split] = ledger_ids

        results = []

        for left, right in combinations(RATIOS, 2):

            row = {
                "split_a": left,
                "split_b": right,
                "context_overlap": len(
                    context_sets[left]
                    & context_sets[right]
                ),
                "entity_overlap": len(
                    entity_sets[left]
                    & entity_sets[right]
                ),
                "reference_ledger_overlap": len(
                    ledger_sets[left]
                    & ledger_sets[right]
                )
            }

            results.append(row)

        report = pd.DataFrame(results)

        columns = [
            "context_overlap",
            "entity_overlap",
            "reference_ledger_overlap"
        ]

        passed = bool(
            report[columns].eq(0).all().all()
        )

        return report, passed


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            type=Path,
            required=True
        )

        args = parser.parse_args()

        data, excluded, refs = (
            prepare_moteml_split(args.data_root)
        )

        leakage_report, passed = (
            check_leakage(data, refs)
        )

        summary = (
            data.groupby("split")
            .agg(
                contexts=("context_id", "size"),
                entity_groups=("entity_group", "nunique")
            )
            .reindex(RATIOS, fill_value=0)
            .reset_index()
        )

        summary["percentage"] = (
            summary["contexts"] / len(data) * 100
        ).round(2)

        summary["target_percentage"] = (
            summary["split"].map(RATIOS) * 100
        )

        output_dir = (
            args.data_root
            / "MoteML"
            / "splits"
        )

        output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        data[
            [
                "context_id",
                "region",
                "entity_group",
                "split",
                "split_status",
                "seed"
            ]
        ].sort_values(
            "context_id"
        ).to_csv(
            output_dir / "draft_split_assignments.csv",
            index=False,
            encoding="utf-8-sig"
        )

        excluded[
            ["context_id", "region", "reference_status"]
        ].to_csv(
            output_dir / "excluded_contexts.csv",
            index=False,
            encoding="utf-8-sig"
        )

        summary.to_csv(
            output_dir / "split_summary.csv",
            index=False,
            encoding="utf-8-sig"
        )

        leakage_report.to_csv(
            output_dir / "leakage_report.csv",
            index=False,
            encoding="utf-8-sig"
        )

        test_count = int(
            data["split"].eq("test").sum()
        )

        metadata = {
            "status": "DRAFT_PENDING_G0",
            "source": "MoteML",
            "seed": SEED,
            "target_ratios": RATIOS,
            "grouping": "normalized_payee_across_regions",
            "eligible_reference_contexts": len(data),
            "excluded_contexts": len(excluded),
            "test_contexts": test_count,
            "test_count_at_least_100": test_count >= 100,
            "checked_overlap_passed": passed,
            "official_training_split": False,
            "remaining_checks": [
                "Entity aliases",
                "Duplicate or paraphrased transactions",
                "Candidate ledger overlap",
                "Historical open balances",
                "Snapshot cutoff",
                "Ground truth approval",
                "Source license approval"
            ]
        }

        with (
            output_dir / "split_metadata.json"
        ).open("w", encoding="utf-8") as file:

            json.dump(
                metadata,
                file,
                ensure_ascii=False,
                indent=4
            )

        print("=" * 60)
        print("MOTEML DRAFT GROUP SPLIT")
        print("=" * 60)

        print("Random seed:", SEED)
        print("Eligible contexts:", len(data))
        print("Excluded contexts:", len(excluded))

        print(
            "Distinct entity groups:",
            data["entity_group"].nunique()
        )

        print("\nSPLIT DISTRIBUTION")
        print(summary.to_string(index=False))

        print("\nLEAKAGE CHECK")
        print(leakage_report.to_string(index=False))

        print("\nChecked overlap passed:", passed)
        print("Test contexts:", test_count)
        print("Test count >= 100:", test_count >= 100)

        print("\nOutput:", output_dir)
        print("Status: DRAFT_PENDING_G0")
        print("No training performed.")

        if not passed:
            raise RuntimeError(
                "Cross-split overlap detected."
            )


    main()


def run_audit_benchrec_split_groups():
    import argparse
    import json
    from collections import defaultdict
    from pathlib import Path

    import pandas as pd


    def read_csv(path):
        return pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )


    class UnionFind:

        def __init__(self, values):

            self.parent = {
                value: value for value in values
            }

            self.size = {
                value: 1 for value in values
            }

        def find(self, value):

            while self.parent[value] != value:

                self.parent[value] = self.parent[
                    self.parent[value]
                ]

                value = self.parent[value]

            return value

        def union(self, first, second):

            a = self.find(first)
            b = self.find(second)

            if a == b:
                return

            if self.size[a] < self.size[b]:
                a, b = b, a

            self.parent[b] = a
            self.size[a] += self.size[b]

        def components(self):

            groups = defaultdict(list)

            for value in sorted(self.parent):

                groups[self.find(value)].append(
                    value
                )

            return sorted(
                groups.values(),
                key=lambda group: (
                    -len(group),
                    group[0]
                )
            )


    def connect_owner(
        index,
        key,
        context_id,
        union_find
    ):

        if key in index:

            union_find.union(
                context_id,
                index[key]
            )

        else:

            index[key] = context_id


    def parse_ids(value):

        ids = json.loads(value)

        if (
            not isinstance(ids, list)
            or not ids
            or len(ids) != len(set(ids))
        ):
            raise ValueError(
                "Invalid ledger reference list."
            )

        return ids


    def describe_components(groups, total):

        sizes = [len(group) for group in groups]

        largest = max(sizes, default=0)

        return {
            "component_count": len(groups),
            "largest_component": largest,
            "largest_component_percent": (
                round(largest / total * 100, 4)
                if total else 0
            ),
            "single_context_components": sum(
                size == 1 for size in sizes
            ),
            "multi_context_components": sum(
                size > 1 for size in sizes
            ),
            "largest_10_component_sizes": sizes[:10]
        }


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        args = parser.parse_args()

        base = Path(args.data_root) / "BenchRec"

        prepared = base / "candidate_preparation"
        reports = base / "reports"
        split_dir = base / "splits"

        reports.mkdir(
            parents=True,
            exist_ok=True
        )

        split_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        contexts = read_csv(
            prepared / "draft_contexts.csv"
        )

        references = read_csv(
            prepared / "draft_context_references.csv"
        )

        candidates = read_csv(
            prepared / "draft_candidate_pool_v2.csv"
        )

        if contexts.empty:
            raise ValueError("No contexts.")

        if contexts["context_id"].duplicated().any():
            raise ValueError("Duplicate contexts.")

        if references["context_id"].duplicated().any():
            raise ValueError("Duplicate references.")

        if candidates["candidate_id"].duplicated().any():
            raise ValueError("Duplicate candidates.")

        context_ids = set(
            contexts["context_id"]
        )

        if "" in context_ids:
            raise ValueError("Empty context ID.")

        if context_ids != set(
            references["context_id"]
        ):
            raise ValueError(
                "Context/reference mismatch."
            )

        if not set(
            candidates["context_id"]
        ).issubset(context_ids):
            raise ValueError(
                "Unknown candidate context."
            )

        # Level 1:
        # Historical group and reference ledger links.

        reference_union = UnionFind(
            context_ids
        )

        historical_owner = {}
        reference_owner = {}

        reference_usage = defaultdict(set)

        for row in references.itertuples(
            index=False
        ):

            context_id = row.context_id

            if row.source_group_id:

                connect_owner(
                    historical_owner,
                    row.source_group_id,
                    context_id,
                    reference_union
                )

            for ledger_id in parse_ids(
                row.reference_ledger_ids
            ):

                reference_usage[
                    ledger_id
                ].add(context_id)

                connect_owner(
                    reference_owner,
                    ledger_id,
                    context_id,
                    reference_union
                )

        reference_groups = (
            reference_union.components()
        )

        # Level 2:
        # All reference and candidate ledger links.

        strict_union = UnionFind(
            context_ids
        )

        for group in reference_groups:

            for context_id in group[1:]:

                strict_union.union(
                    group[0],
                    context_id
                )

        ledger_owner = dict(
            reference_owner
        )

        candidate_usage = defaultdict(set)
        combined_usage = defaultdict(set)

        for ledger_id, owners in (
            reference_usage.items()
        ):

            combined_usage[
                ledger_id
            ].update(owners)

        for row in candidates.itertuples(
            index=False
        ):

            context_id = row.context_id

            for ledger_id in parse_ids(
                row.ledger_ids
            ):

                candidate_usage[
                    ledger_id
                ].add(context_id)

                combined_usage[
                    ledger_id
                ].add(context_id)

                connect_owner(
                    ledger_owner,
                    ledger_id,
                    context_id,
                    strict_union
                )

        strict_groups = (
            strict_union.components()
        )

        reference_mapping = {}

        for index, group in enumerate(
            reference_groups,
            start=1
        ):

            for context_id in group:

                reference_mapping[
                    context_id
                ] = f"REF_{index:06d}"

        strict_mapping = {}

        for index, group in enumerate(
            strict_groups,
            start=1
        ):

            for context_id in group:

                strict_mapping[
                    context_id
                ] = f"STRICT_{index:06d}"

        output = pd.DataFrame([
            {
                "source": "BenchRec",
                "context_id": context_id,
                "reference_component_id": (
                    reference_mapping[context_id]
                ),
                "strict_component_id": (
                    strict_mapping[context_id]
                ),
                "split": pd.NA,
                "entity_status": "UNVERIFIED",
                "review_status": "PENDING"
            }

            for context_id in sorted(context_ids)
        ])

        reference_stats = describe_components(
            reference_groups,
            len(context_ids)
        )

        strict_stats = describe_components(
            strict_groups,
            len(context_ids)
        )

        shared_reference_ledgers = sum(
            len(owners) > 1
            for owners in reference_usage.values()
        )

        shared_candidate_ledgers = sum(
            len(owners) > 1
            for owners in candidate_usage.values()
        )

        shared_combined_ledgers = sum(
            len(owners) > 1
            for owners in combined_usage.values()
        )

        largest = strict_stats[
            "largest_component"
        ]

        train_target = int(
            len(context_ids) * 0.70
        )

        minimum_test_contexts = 100

        summary = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "total_contexts": len(context_ids),
            "total_candidates": len(candidates),
            "unique_reference_ledgers": len(
                reference_usage
            ),
            "unique_candidate_ledgers": len(
                candidate_usage
            ),
            "shared_reference_ledgers": (
                shared_reference_ledgers
            ),
            "shared_candidate_ledgers": (
                shared_candidate_ledgers
            ),
            "shared_combined_ledgers": (
                shared_combined_ledgers
            ),
            "reference_group_components": (
                reference_stats
            ),
            "strict_ledger_components": (
                strict_stats
            ),
            "largest_component_exceeds_train_target": (
                largest > train_target
            ),
            "remaining_contexts_outside_largest_component": (
                len(context_ids) - largest
            ),
            "minimum_test_contexts": (
                minimum_test_contexts
            ),
            "entity_mapping_verified": False,
            "official_split_created": False,
            "cross_split_leakage_verified": False,
            "exploratory_contexts_eligible_for_final_test": False,
            "candidate_pool_modified": False
        }

        output_path = (
            split_dir
            / "draft_context_component_groups.csv"
        )

        report_path = (
            reports
            / "split_group_feasibility_summary.json"
        )

        output.to_csv(
            output_path,
            index=False,
            encoding="utf-8-sig"
        )

        report_path.write_text(
            json.dumps(
                summary,
                indent=4,
                ensure_ascii=False
            ),
            encoding="utf-8"
        )

        print("=" * 65)
        print("BENCHREC SPLIT GROUP FEASIBILITY")
        print("=" * 65)

        print("\n1. DATA OVERVIEW")
        print("Contexts:", len(context_ids))
        print("Candidates:", len(candidates))

        print("\n2. LEDGER OVERLAP")

        for key in [
            "unique_reference_ledgers",
            "unique_candidate_ledgers",
            "shared_reference_ledgers",
            "shared_candidate_ledgers",
            "shared_combined_ledgers"
        ]:

            print(f"{key}: {summary[key]}")

        print("\n3. REFERENCE GROUP COMPONENTS")

        for key, value in reference_stats.items():
            print(f"{key}: {value}")

        print("\n4. STRICT LEDGER COMPONENTS")

        for key, value in strict_stats.items():
            print(f"{key}: {value}")

        print("\n5. SPLIT FEASIBILITY")

        print("Target train contexts:", train_target)

        print(
            "Largest component exceeds train target:",
            summary[
                "largest_component_exceeds_train_target"
            ]
        )

        print(
            "Remaining contexts outside largest component:",
            summary[
                "remaining_contexts_outside_largest_component"
            ]
        )

        print("Entity mapping verified: False")
        print("Official split created: False")
        print("Final test eligibility: False")

        print("\n6. OUTPUT FILES")
        print(output_path)
        print(report_path)

        print("\n" + "=" * 65)
        print("SPLIT GROUP FEASIBILITY COMPLETED")
        print("No raw data modified.")
        print("No candidate pool modified.")
        print("No model training performed.")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


def run_prepare_benchrec_group_split():
    import argparse
    import hashlib
    import json
    import random
    from itertools import combinations
    from pathlib import Path

    import pandas as pd


    def read_csv(path):
        return pd.read_csv(
            path,
            dtype=str,
            keep_default_na=False,
            low_memory=False
        )


    def parse_ids(value):

        ids = json.loads(value)

        if (
            not isinstance(ids, list)
            or not ids
            or len(ids) != len(set(ids))
        ):
            raise ValueError("Invalid ledger ID list.")

        return set(ids)


    def sha256_file(path):

        digest = hashlib.sha256()

        with path.open("rb") as stream:

            for block in iter(
                lambda: stream.read(1024 * 1024),
                b""
            ):
                digest.update(block)

        return digest.hexdigest()


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True
        )

        parser.add_argument(
            "--seed",
            type=int,
            default=42
        )

        args = parser.parse_args()

        base = Path(args.data_root) / "BenchRec"

        prepared = base / "candidate_preparation"
        split_dir = base / "splits"
        reports = base / "reports"

        split_dir.mkdir(parents=True, exist_ok=True)
        reports.mkdir(parents=True, exist_ok=True)

        component_path = (
            split_dir
            / "draft_context_component_groups.csv"
        )

        context_path = (
            prepared / "draft_contexts.csv"
        )

        reference_path = (
            prepared / "draft_context_references.csv"
        )

        candidate_path = (
            prepared / "draft_candidate_pool_v2.csv"
        )

        label_path = (
            prepared / "draft_candidate_label_audit_v2.csv"
        )

        components = read_csv(component_path)
        contexts = read_csv(context_path)
        references = read_csv(reference_path)
        candidates = read_csv(candidate_path)
        labels = read_csv(label_path)

        for name, frame, key in [
            ("components", components, "context_id"),
            ("contexts", contexts, "context_id"),
            ("references", references, "context_id"),
            ("candidates", candidates, "candidate_id"),
            ("labels", labels, "candidate_id")
        ]:

            if frame.empty:
                raise ValueError(f"Empty file: {name}")

            if frame[key].duplicated().any():
                raise ValueError(f"Duplicate IDs: {name}")

            if frame[key].eq("").any():
                raise ValueError(f"Empty IDs: {name}")

        context_ids = set(contexts["context_id"])

        if context_ids != set(components["context_id"]):
            raise ValueError("Component/context mismatch.")

        if context_ids != set(references["context_id"]):
            raise ValueError("Reference/context mismatch.")

        if not set(candidates["context_id"]).issubset(
            context_ids
        ):
            raise ValueError("Unknown candidate context.")

        if set(candidates["candidate_id"]) != set(
            labels["candidate_id"]
        ):
            raise ValueError("Candidate/label mismatch.")

        if labels["relevance_label"].ne("").any():
            raise ValueError("Unexpected verified labels.")

        if components["strict_component_id"].eq("").any():
            raise ValueError("Missing strict component ID.")

        split_names = [
            "draft_train",
            "draft_validation",
            "draft_test"
        ]

        ratios = {
            "draft_train": 0.70,
            "draft_validation": 0.15,
            "draft_test": 0.15
        }

        total = len(context_ids)

        targets = {
            name: total * ratios[name]
            for name in split_names
        }

        # Keep all contexts belonging to a strict
        # connected component in the same partition.

        groups = []

        for group_id, group in components.groupby(
            "strict_component_id",
            sort=True
        ):

            groups.append((
                group_id,
                sorted(group["context_id"])
            ))

        rng = random.Random(args.seed)

        rng.shuffle(groups)

        groups.sort(
            key=lambda item: -len(item[1])
        )

        counts = {
            name: 0 for name in split_names
        }

        assignments = {}

        group_assignments = {}

        for group_id, members in groups:

            # Allocate to the partition with the
            # largest remaining relative deficit.

            chosen = max(
                split_names,
                key=lambda name: (
                    (
                        targets[name] - counts[name]
                    ) / targets[name]
                )
            )

            group_assignments[group_id] = chosen

            for context_id in members:

                if context_id in assignments:
                    raise ValueError(
                        "Context assigned twice."
                    )

                assignments[context_id] = chosen

            counts[chosen] += len(members)

        if set(assignments) != context_ids:
            raise ValueError("Incomplete split assignment.")

        output = components[
            [
                "source",
                "context_id",
                "reference_component_id",
                "strict_component_id"
            ]
        ].copy()

        output["split"] = (
            output["context_id"].map(assignments)
        )

        output["split_status"] = (
            "EXPLORATORY_NOT_OFFICIAL"
        )

        output["entity_status"] = "UNVERIFIED"

        output["official_test_eligible"] = False

        reference_split = references.copy()

        reference_split["split"] = (
            reference_split["context_id"].map(assignments)
        )

        candidate_split = candidates[
            [
                "context_id",
                "candidate_id",
                "ledger_ids",
                "candidate_type"
            ]
        ].copy()

        candidate_split["split"] = (
            candidate_split["context_id"].map(assignments)
        )

        candidate_label_split = candidate_split.merge(
            labels[
                [
                    "candidate_id",
                    "draft_label_status"
                ]
            ],
            on="candidate_id",
            how="left",
            validate="one_to_one"
        )

        if candidate_label_split[
            "draft_label_status"
        ].isna().any():
            raise ValueError("Missing draft label status.")

        # Build independent sets for leakage checks.

        sets = {}

        for name in split_names:

            ctx = output[
                output["split"] == name
            ]

            refs = reference_split[
                reference_split["split"] == name
            ]

            cands = candidate_split[
                candidate_split["split"] == name
            ]

            ref_ledgers = set()

            for value in refs["reference_ledger_ids"]:
                ref_ledgers.update(parse_ids(value))

            cand_ledgers = set()

            for value in cands["ledger_ids"]:
                cand_ledgers.update(parse_ids(value))

            sets[name] = {
                "context_id": set(ctx["context_id"]),
                "strict_component_id": set(
                    ctx["strict_component_id"]
                ),
                "historical_group_id": (
                    set(refs["source_group_id"]) - {""}
                ),
                "reference_ledger_id": ref_ledgers,
                "candidate_ledger_id": cand_ledgers,
                "combined_ledger_id": (
                    ref_ledgers | cand_ledgers
                ),
                "candidate_id": set(cands["candidate_id"])
            }

        leakage_rows = []

        for first, second in combinations(
            split_names, 2
        ):

            for check in sets[first]:

                overlap = (
                    sets[first][check]
                    & sets[second][check]
                )

                leakage_rows.append({
                    "split_a": first,
                    "split_b": second,
                    "check_type": check,
                    "overlap_count": len(overlap),
                    "passed": len(overlap) == 0
                })

        leakage = pd.DataFrame(leakage_rows)

        leakage_passed = bool(
            leakage["passed"].all()
        )

        if not leakage_passed:
            raise ValueError(
                "Cross-partition overlap detected."
            )

        # Summarize split distribution.

        summary_rows = []

        for name in split_names:

            refs = reference_split[
                reference_split["split"] == name
            ]

            cands = candidate_label_split[
                candidate_label_split["split"] == name
            ]

            summary_rows.append({
                "split": name,
                "contexts": counts[name],
                "context_percent": round(
                    counts[name] / total * 100, 4
                ),
                "strict_components": len(
                    sets[name]["strict_component_id"]
                ),
                "candidate_objects": len(cands),
                "one_to_one_references": int(
                    refs["reference_type"]
                    .eq("ONE_TO_ONE").sum()
                ),
                "one_to_many_references": int(
                    refs["reference_type"]
                    .eq("ONE_TO_MANY").sum()
                ),
                "historical_positive_candidates": int(
                    cands["draft_label_status"]
                    .eq(
                        "HISTORICAL_POSITIVE_CANDIDATE"
                    ).sum()
                ),
                "hard_negative_review_candidates": int(
                    cands["draft_label_status"]
                    .eq(
                        "HARD_NEGATIVE_REVIEW_CANDIDATE"
                    ).sum()
                ),
                "verified_labels": 0
            })

        distribution = pd.DataFrame(summary_rows)

        if distribution["contexts"].sum() != total:
            raise ValueError("Context count mismatch.")

        if distribution[
            "candidate_objects"
        ].sum() != len(candidates):
            raise ValueError("Candidate count mismatch.")

        output = output.sort_values("context_id")

        candidate_assignments = candidate_split[
            [
                "context_id",
                "candidate_id",
                "split"
            ]
        ].copy()

        candidate_assignments = (
            candidate_assignments.sort_values(
                ["context_id", "candidate_id"]
            )
        )

        assignment_path = (
            split_dir / "draft_split_assignments.csv"
        )

        candidate_assignment_path = (
            split_dir / "draft_candidate_split_assignments.csv"
        )

        distribution_path = (
            split_dir / "split_summary.csv"
        )

        leakage_path = (
            split_dir / "leakage_report.csv"
        )

        metadata_path = (
            split_dir / "split_metadata.json"
        )

        output.to_csv(
            assignment_path,
            index=False,
            encoding="utf-8-sig"
        )

        candidate_assignments.to_csv(
            candidate_assignment_path,
            index=False,
            encoding="utf-8-sig"
        )

        distribution.to_csv(
            distribution_path,
            index=False,
            encoding="utf-8-sig"
        )

        leakage.to_csv(
            leakage_path,
            index=False,
            encoding="utf-8-sig"
        )

        metadata = {
            "source": "BenchRec",
            "status": "DRAFT_PENDING_G0",
            "purpose": "exploratory_split_feasibility",
            "random_seed": args.seed,
            "grouping_method": (
                "strict_connected_components"
            ),
            "target_ratios": ratios,
            "total_contexts": total,
            "total_candidates": len(candidates),
            "total_components": len(groups),
            "split_distribution": summary_rows,
            "leakage_checks": len(leakage),
            "leakage_checks_passed": leakage_passed,
            "total_detected_overlap": int(
                leakage["overlap_count"].sum()
            ),
            "draft_test_contexts": counts["draft_test"],
            "draft_test_at_least_100": (
                counts["draft_test"] >= 100
            ),
            "entity_mapping_verified": False,
            "duplicate_text_audit_completed": False,
            "official_training_split": False,
            "official_test_contexts": 0,
            "official_test_eligible": False,
            "verified_labels": 0,
            "input_sha256": {
                "components": sha256_file(component_path),
                "contexts": sha256_file(context_path),
                "references": sha256_file(reference_path),
                "candidates": sha256_file(candidate_path),
                "labels": sha256_file(label_path)
            },
            "output_sha256": {
                "context_assignments": sha256_file(
                    assignment_path
                ),
                "candidate_assignments": sha256_file(
                    candidate_assignment_path
                ),
                "split_summary": sha256_file(
                    distribution_path
                ),
                "leakage_report": sha256_file(
                    leakage_path
                )
            }
        }

        metadata_path.write_text(
            json.dumps(
                metadata,
                indent=4,
                ensure_ascii=False
            ),
            encoding="utf-8"
        )

        print("=" * 65)
        print("BENCHREC DRAFT GROUP SPLIT")
        print("=" * 65)

        print("\n1. INPUT OVERVIEW")
        print("Contexts:", total)
        print("Candidates:", len(candidates))
        print("Strict components:", len(groups))
        print("Random seed:", args.seed)

        print("\n2. SPLIT DISTRIBUTION")
        print(distribution.to_string(index=False))

        print("\n3. LEAKAGE CHECKS")
        print(leakage.to_string(index=False))

        print("\n4. VALIDATION")
        print("Leakage checks:", len(leakage))
        print("All ID checks passed:", leakage_passed)
        print(
            "Total detected overlap:",
            metadata["total_detected_overlap"]
        )
        print(
            "Draft test contexts:",
            counts["draft_test"]
        )
        print(
            "Draft test at least 100:",
            metadata["draft_test_at_least_100"]
        )
        print("Entity mapping verified: False")
        print("Official test contexts: 0")
        print("Verified labels: 0")

        print("\n5. OUTPUT FILES")

        for path in [
            assignment_path,
            candidate_assignment_path,
            distribution_path,
            leakage_path,
            metadata_path
        ]:
            print(path)

        print("\n" + "=" * 65)
        print("DRAFT GROUP SPLIT COMPLETED")
        print("No raw data modified.")
        print("No candidate pool modified.")
        print("No model training performed.")
        print("Official training split: False")
        print("Status: DRAFT_PENDING_G0")
        print("=" * 65)


    main()


WORKFLOWS = {
    'prepare_group_split': run_prepare_group_split,
    'audit_benchrec_split_groups': run_audit_benchrec_split_groups,
    'prepare_benchrec_group_split': run_prepare_benchrec_group_split,
}

def main():
    if len(sys.argv) < 2 or sys.argv[1] in ("-h", "--help"):
        print("Usage: python " + sys.argv[0] + " WORKFLOW [OPTIONS]")
        print("Workflows:")
        for name in WORKFLOWS:
            print("  " + name)
        return
    workflow = sys.argv.pop(1)
    if workflow not in WORKFLOWS:
        raise SystemExit("Unknown workflow: " + workflow)
    WORKFLOWS[workflow]()


if __name__ == "__main__":
    main()
