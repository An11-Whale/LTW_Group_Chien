"""Grouped week-one workflows. Select a workflow before its original CLI options."""
import sys

def run_eda_bank_reconciliation():
    from pathlib import Path
    import argparse

    import pandas as pd
    import numpy as np

    import matplotlib
    matplotlib.use("Agg")

    import matplotlib.pyplot as plt
    from matplotlib.ticker import StrMethodFormatter, PercentFormatter


    PROJECT_DIR = Path(__file__).resolve().parents[1]

    REGIONS = {
        "baton-rouge": "Baton Rouge",
        "urbana": "Urbana",
    }

    BLUE = "#315D7D"
    TEAL = "#559A96"
    AMBER = "#D5A04A"
    GRAY = "#A5AFB8"
    DARK = "#263746"

    plt.rcParams.update({
        "font.family": "DejaVu Sans",
        "font.size": 11,
        "axes.titlesize": 14,
        "axes.titleweight": "bold",
        "axes.labelsize": 11,
        "axes.spines.top": False,
        "axes.spines.right": False,
        "axes.labelcolor": DARK,
        "text.color": DARK,
        "xtick.color": DARK,
        "ytick.color": DARK,
        "figure.facecolor": "white",
        "axes.facecolor": "white",
        "axes.axisbelow": True,
        "grid.alpha": 0.18,
        "savefig.dpi": 220,
    })


    def parse_args():
        parser = argparse.ArgumentParser(
            description="Exploratory analysis for bank reconciliation"
        )

        parser.add_argument(
            "--data-root",
            type=Path,
            required=True,
            help="Directory containing BenchRec and MoteML"
        )

        parser.add_argument(
            "--output-dir",
            type=Path,
            default=PROJECT_DIR / "reports" / "figures"
        )

        return parser.parse_args()


    def read_csv(path, required_columns):
        if not path.is_file():
            raise FileNotFoundError(path)

        df = pd.read_csv(
            path,
            dtype=str,
            low_memory=False,
            keep_default_na=False
        )

        df = df.replace("", pd.NA)

        missing = set(required_columns) - set(df.columns)

        if missing:
            raise ValueError(
                f"{path.name}: missing columns {sorted(missing)}"
            )

        if df.empty:
            raise ValueError(f"{path.name}: empty dataset")

        return df


    def save_figure(fig, output_dir, filename, source, note=""):
        fig.text(
            0.03, 0.045,
            f"Source: {source}",
            fontsize=9,
            color="#657480"
        )

        if note:
            fig.text(
                0.03, 0.018,
                note,
                fontsize=8.5,
                color="#657480"
            )

        fig.tight_layout(rect=(0.02, 0.09, 0.98, 0.96))

        path = output_dir / filename

        fig.savefig(
            path,
            bbox_inches="tight",
            facecolor="white"
        )

        plt.close(fig)

        print(f"Saved: {filename}")


    def format_count_axis(ax, axis="y"):
        formatter = StrMethodFormatter("{x:,.0f}")

        if axis == "y":
            ax.yaxis.set_major_formatter(formatter)
        else:
            ax.xaxis.set_major_formatter(formatter)


    def numeric_amounts(series):
        values = pd.to_numeric(series, errors="coerce")
        valid = values.notna() & np.isfinite(values)

        return values[valid].abs(), int((~valid).sum())


    # BenchRec: amount distribution

    def plot_amount_distribution(a, b, output_dir):
        amount_a, invalid_a = numeric_amounts(a["A_amount"])
        amount_b, invalid_b = numeric_amounts(b["B_amount"])

        amounts = pd.concat(
            [amount_a, amount_b],
            ignore_index=True
        )

        if amounts.empty:
            raise ValueError("No valid transaction amounts")

        transformed = np.log10(1 + amounts)

        q1, median, q3 = amounts.quantile(
            [0.25, 0.50, 0.75]
        ).tolist()

        fig, axes = plt.subplots(
            2, 1,
            figsize=(11, 8),
            sharex=True,
            gridspec_kw={"height_ratios": [2, 1]}
        )

        bins = np.histogram_bin_edges(
            transformed,
            bins=45
        )

        ax = axes[0]

        ax.hist(
            transformed,
            bins=bins,
            color=BLUE,
            edgecolor="white",
            linewidth=0.5
        )

        ax.axvspan(
            np.log10(1 + q1),
            np.log10(1 + q3),
            color=TEAL,
            alpha=0.10,
            label="Interquartile range"
        )

        ax.axvline(
            np.log10(1 + median),
            color=AMBER,
            linestyle="--",
            linewidth=2,
            label="Median"
        )

        ax.set_title(
            "BenchRec | Transaction amount distribution",
            loc="left"
        )

        ax.set_ylabel("Number of records")
        ax.grid(axis="y")
        ax.legend(frameon=False, loc="upper left")

        format_count_axis(ax)

        statistics = (
            f"Valid records: {len(amounts):,}\n"
            f"Q1: {q1:,.2f}\n"
            f"Median: {median:,.2f}\n"
            f"Q3: {q3:,.2f}"
        )

        ax.text(
            0.98, 0.96,
            statistics,
            transform=ax.transAxes,
            ha="right",
            va="top",
            fontsize=10,
            bbox={
                "facecolor": "white",
                "edgecolor": "#D9E0E5",
                "boxstyle": "round,pad=0.6"
            }
        )

        ax = axes[1]

        for values, label, color in [
            (amount_a, "Side A", BLUE),
            (amount_b, "Side B", TEAL)
        ]:
            if values.empty:
                continue

            ax.hist(
                np.log10(1 + values),
                bins=bins,
                weights=np.full(
                    len(values),
                    1 / len(values)
                ),
                histtype="step",
                linewidth=1.8,
                label=f"{label} (n={len(values):,})",
                color=color
            )

        ax.set_title(
            "Distribution by transaction side",
            loc="left",
            fontsize=12
        )

        ax.set_xlabel("log10(1 + absolute recorded amount)")
        ax.set_ylabel("Share per bin")
        ax.yaxis.set_major_formatter(PercentFormatter(1))
        ax.legend(frameon=False)
        ax.grid(axis="y")

        save_figure(
            fig,
            output_dir,
            "01_amount_distribution.png",
            "BenchRec v1.0 - training partition",
            "Recorded amounts; monetary scaling and "
            "anonymization semantics require verification."
        )

        print("\nAmount statistics:")
        print(amounts.describe().to_string())

        print(
            "Excluded invalid or non-finite amounts:",
            invalid_a + invalid_b
        )

        # Diagnose concentration of repeated amounts.

        frequency = amounts.value_counts()

        print("\nRepeated absolute amounts:")
        print("Distinct numeric amounts:", len(frequency))
        print("Most frequent amount count:", int(frequency.iloc[0]))

        print(
            "Most frequent amount share:",
            f"{frequency.iloc[0] / len(amounts):.2%}"
        )

        print(
            "Top 10 amount values combined share:",
            f"{frequency.head(10).sum() / len(amounts):.2%}"
        )

        histogram_counts, histogram_edges = np.histogram(
            transformed,
            bins=bins
        )

        peak = int(histogram_counts.argmax())

        print(
            "Highest histogram bin:",
            f"{histogram_edges[peak]:.3f}",
            "to",
            f"{histogram_edges[peak + 1]:.3f}"
        )

        print(
            "Records in highest bin:",
            int(histogram_counts[peak])
        )


    # BenchRec: currency coverage


    def plot_currency_coverage(a, b, output_dir):
        currencies = pd.concat([
            a["A_currencyCode"],
            b["B_currencyCode"]
        ]).fillna("Missing")

        counts = currencies.value_counts()
        shares = counts / counts.sum() * 100

        distinct = currencies[
            currencies != "Missing"
        ].nunique()

        fig, ax = plt.subplots(figsize=(10, 4.2))

        bars = ax.barh(
            shares.index,
            shares.values,
            color=BLUE,
            height=0.28
        )

        ax.invert_yaxis()
        ax.set_xlim(0, 100)

        if len(counts) == 1:
            ax.set_ylim(0.65, -0.65)

        ax.set_xticks([0, 25, 50, 75, 100])

        ax.xaxis.set_major_formatter(
            PercentFormatter(100)
        )

        ax.set_title(
            "BenchRec | Currency coverage",
            loc="left",
            pad=36
        )

        ax.text(
            0,
            1.03,
            f"Records: {len(currencies):,}  |  "
            f"Distinct currencies: {distinct}",
            transform=ax.transAxes,
            fontsize=10,
            color="#657480",
            va="bottom"
        )

        for bar, count, share in zip(
            bars, counts, shares
        ):
            y = bar.get_y() + bar.get_height() / 2

            if share >= 25:
                ax.text(
                    share / 2,
                    y,
                    f"{count:,} ({share:.2f}%)",
                    ha="center",
                    va="center",
                    color="white",
                    fontweight="bold",
                    fontsize=11
                )
            else:
                ax.text(
                    share + 1,
                    y,
                    f"{count:,} ({share:.2f}%)",
                    ha="left",
                    va="center",
                    color=DARK,
                    fontsize=10
                )

        ax.set_xlabel("Share of transaction records")
        ax.grid(axis="x")

        note = (
            "Single-currency coverage cannot establish "
            "cross-currency matching performance."
            if distinct == 1
            else "Currency coverage does not establish "
                 "cross-currency matching performance."
        )

        save_figure(
            fig,
            output_dir,
            "02_currency_distribution.png",
            "BenchRec v1.0 - training partition",
            note
        )

        print("\nCurrency coverage:")
        print(counts.to_string())

    # BenchRec: matching group structure

    def plot_matching_groups(train, output_dir):
        recorded = train[train["matchId"].notna()]

        groups = pd.crosstab(
            recorded["matchId"],
            recorded["transaction_side"]
        ).reindex(
            columns=["A", "B"],
            fill_value=0
        )

        a = groups["A"]
        b = groups["B"]

        counts = pd.Series({
            "One A - One B": int(
                ((a == 1) & (b == 1)).sum()
            ),
            "One A - Many B": int(
                ((a == 1) & (b > 1)).sum()
            ),
            "Many A - One B": int(
                ((a > 1) & (b == 1)).sum()
            ),
            "Many A - Many B": int(
                ((a > 1) & (b > 1)).sum()
            ),
            "Incomplete group": int(
                ((a == 0) | (b == 0)).sum()
            )
        })

        total = int(counts.sum())

        if total == 0:
            raise ValueError("No recorded matching groups")

        if total != len(groups):
            raise ValueError("Unclassified matching groups")

        fig, ax = plt.subplots(figsize=(11, 5.8))

        colors = [
            AMBER if name == "Incomplete group" else BLUE
            for name in counts.index
        ]

        bars = ax.barh(
            counts.index,
            counts.values,
            color=colors,
            height=0.58
        )

        labels = [
            f"{value:,} ({value / total:.2%})"
            for value in counts
        ]

        ax.bar_label(
            bars,
            labels=labels,
            padding=7
        )

        ax.invert_yaxis()
        ax.set_xlim(0, counts.max() * 1.35)

        ax.set_title(
            f"BenchRec | Recorded matching groups (n={total:,})",
            loc="left"
        )

        ax.set_xlabel("Number of recorded groups")
        ax.grid(axis="x")

        format_count_axis(ax, "x")

        save_figure(
            fig,
            output_dir,
            "03_matching_group_types.png",
            "BenchRec v1.0 - training partition",
            "Group structure is derived from matchId; "
            "ground truth verification is pending."
        )

        print("\nMatching group distribution:")
        print(counts.to_string())


    # BenchRec: target availability

    def plot_target_availability(b, output_dir):
        available = int(b["targetAllocation"].notna().sum())
        missing = int(b["targetAllocation"].isna().sum())

        total = available + missing

        if total == 0:
            raise ValueError("No Side B records")

        fig, ax = plt.subplots(figsize=(10, 5.5))

        wedges, _ = ax.pie(
            [available, missing],
            colors=[TEAL, AMBER],
            startangle=90,
            counterclock=False,
            wedgeprops={
                "width": 0.28,
                "edgecolor": "white"
            }
        )

        ax.text(
            0, 0.08,
            f"{available / total:.2%}",
            ha="center",
            fontsize=25,
            fontweight="bold"
        )

        ax.text(
            0, -0.13,
            "Target present",
            ha="center",
            fontsize=11
        )

        ax.set_title(
            "BenchRec | Target availability",
            loc="left"
        )

        ax.legend(
            wedges,
            [
                f"Present: {available:,} "
                f"({available / total:.2%})",
                f"Missing: {missing:,} "
                f"({missing / total:.2%})"
            ],
            loc="center left",
            bbox_to_anchor=(1.02, 0.5),
            frameon=False,
            title=f"Side B records: {total:,}"
        )

        save_figure(
            fig,
            output_dir,
            "04_target_availability.png",
            "BenchRec v1.0 - training partition, Side B",
            "Target presence does not imply label correctness; "
            "missing targets are not negative labels."
        )

        print("\nTarget availability:")
        print("Present:", available)
        print("Missing:", missing)


    def analyze_benchrec(data_root, output_dir):
        path = (
            data_root / "BenchRec" / "processed"
            / "benchrec_train_cleaned.csv"
        )

        train = read_csv(path, [
            "transaction_side",
            "A_amount",
            "B_amount",
            "A_currencyCode",
            "B_currencyCode",
            "matchId",
            "targetAllocation"
        ])

        a = train[train["transaction_side"] == "A"]
        b = train[train["transaction_side"] == "B"]

        if len(a) + len(b) != len(train):
            raise ValueError(
                "Unexpected transaction side in BenchRec"
            )

        print("\nBenchRec training records:", len(train))
        print("Side A:", len(a))
        print("Side B:", len(b))

        plot_amount_distribution(a, b, output_dir)
        # Secondary figure archived; statistics retained in report.
        plot_matching_groups(train, output_dir)
        # Secondary figure archived; statistics retained in report.


    # MoteML: invoice groups and posting delay

    def count_invoice_ids(value):
        if pd.isna(value):
            return 0

        return len([
            item.strip()
            for item in str(value).split(";")
            if item.strip()
        ])


    def analyze_moteml(data_root, output_dir):
        base = data_root / "MoteML" / "processed"

        regional_counts = {}
        all_delays = []

        for region, name in REGIONS.items():
            path = base / region

            payments = read_csv(
                path / "payments.csv",
                ["payment_id", "date"]
            )

            bank = read_csv(
                path / "payments_bank.csv",
                ["payment_id", "date"]
            )

            answers = read_csv(
                path / "answer_key.csv",
                ["payment_id", "invoice_ids"]
            )

            for df in [payments, bank, answers]:
                if df["payment_id"].isna().any():
                    raise ValueError(
                        f"{region}: missing payment ID"
                    )

                if df["payment_id"].duplicated().any():
                    raise ValueError(
                        f"{region}: duplicate payment ID"
                    )

            payment_ids = set(payments["payment_id"])

            if payment_ids != set(bank["payment_id"]):
                raise ValueError(
                    f"{region}: payment and bank IDs differ"
                )

            if payment_ids != set(answers["payment_id"]):
                raise ValueError(
                    f"{region}: payment and answer IDs differ"
                )

            sizes = answers["invoice_ids"].apply(
                count_invoice_ids
            )

            regional_counts[name] = {
                "1 invoice": int((sizes == 1).sum()),
                "2-5 invoices": int(
                    sizes.between(2, 5).sum()
                ),
                "6+ invoices": int((sizes >= 6).sum()),
                "No recorded ID": int((sizes == 0).sum())
            }

            merged = payments[
                ["payment_id", "date"]
            ].merge(
                bank[["payment_id", "date"]],
                on="payment_id",
                suffixes=("_payment", "_bank"),
                validate="one_to_one"
            )

            payment_date = pd.to_datetime(
                merged["date_payment"],
                format="%Y-%m-%d",
                errors="coerce"
            )

            bank_date = pd.to_datetime(
                merged["date_bank"],
                format="%Y-%m-%d",
                errors="coerce"
            )

            delays = (bank_date - payment_date).dt.days

            if delays.isna().any():
                raise ValueError(
                    f"{region}: invalid date for delay analysis"
                )

            all_delays.extend(delays.astype(int).tolist())

            print(f"\n{name}:")
            print("Payments:", len(payments))
            print("Single invoice:", int((sizes == 1).sum()))
            print("Multiple invoices:", int((sizes > 1).sum()))
            print("Maximum group size:", int(sizes.max()))

        region_table = pd.DataFrame(regional_counts).T

        plot_invoice_groups(region_table, output_dir)
        # Secondary figure archived; statistics retained in report.


    def plot_invoice_groups(region_table, output_dir):
        totals = region_table.sum(axis=0)
        total = int(totals.sum())

        if total == 0:
            raise ValueError("No invoice groups")

        fig, axes = plt.subplots(
            2, 1,
            figsize=(11, 8),
            gridspec_kw={"height_ratios": [2, 1]}
        )

        colors = [BLUE, TEAL, "#87B7B4", GRAY]

        ax = axes[0]

        bars = ax.bar(
            totals.index,
            totals.values,
            color=colors,
            width=0.58
        )

        labels = [
            f"{value:,}\n({value / total:.2%})"
            for value in totals
        ]

        ax.bar_label(
            bars,
            labels=labels,
            padding=5,
            fontsize=10
        )

        ax.set_ylim(0, totals.max() * 1.25)

        ax.set_title(
            f"MoteML | Recorded invoice groups (n={total:,})",
            loc="left"
        )

        ax.set_ylabel("Number of payments")
        ax.grid(axis="y")

        format_count_axis(ax)

        ax = axes[1]

        regional_total = region_table.sum(axis=1)

        if (regional_total == 0).any():
            raise ValueError("Empty regional invoice groups")

        single = (
            region_table["1 invoice"]
            / regional_total * 100
        )

        multiple = (
            (
                region_table["2-5 invoices"]
                + region_table["6+ invoices"]
            ) / regional_total * 100
        )

        unknown = (
            region_table["No recorded ID"]
            / regional_total * 100
        )

        ax.barh(
            region_table.index,
            single,
            color=BLUE,
            label="Single invoice"
        )

        ax.barh(
            region_table.index,
            multiple,
            left=single,
            color=TEAL,
            label="Multiple invoices"
        )

        ax.barh(
            region_table.index,
            unknown,
            left=single + multiple,
            color=GRAY,
            label="No recorded ID"
        )

        for i, region in enumerate(region_table.index):
            if single.loc[region] >= 8:
                ax.text(
                    single.loc[region] / 2,
                    i,
                    f"{single.loc[region]:.1f}%",
                    ha="center",
                    va="center",
                    color="white"
                )

            if multiple.loc[region] >= 8:
                ax.text(
                    single.loc[region]
                    + multiple.loc[region] / 2,
                    i,
                    f"{multiple.loc[region]:.1f}%",
                    ha="center",
                    va="center",
                    color="white"
                )

        ax.set_xlim(0, 100)
        ax.invert_yaxis()

        ax.xaxis.set_major_formatter(
            PercentFormatter(100)
        )

        ax.set_title(
            "Single and multiple invoices by region",
            loc="left",
            fontsize=12
        )

        ax.set_xlabel("Share of regional payments")

        ax.legend(
            loc="upper center",
            bbox_to_anchor=(0.5, -0.25),
            ncol=3,
            frameon=False,
            fontsize=9
        )

        save_figure(
            fig,
            output_dir,
            "05_invoice_group_size.png",
            "MoteML Match Payment Benchmark - Baton Rouge and Urbana",
            "Invoice counts are based on recorded answer IDs, "
            "not fully verified invoice groups."
        )

        print("\nRegional invoice groups:")
        print(region_table.to_string())

        print("\nTotal invoice groups:")
        print(totals.to_string())


    def plot_posting_delay(delays, output_dir):
        if delays.empty:
            raise ValueError("No posting delay observations")

        counts = delays.value_counts().sort_index()
        total = len(delays)
        mean_delay = delays.mean()

        fig, ax = plt.subplots(figsize=(10, 5.8))

        bars = ax.bar(
            counts.index,
            counts.values,
            color=BLUE,
            width=0.55
        )

        labels = [
            f"{value:,}\n({value / total:.2%})"
            for value in counts
        ]

        ax.bar_label(
            bars,
            labels=labels,
            padding=5
        )

        ax.axvline(
            mean_delay,
            color=AMBER,
            linestyle="--",
            linewidth=2,
            label=f"Mean delay: {mean_delay:.2f} days"
        )

        ax.set_ylim(0, counts.max() * 1.28)
        ax.set_xticks(counts.index)

        ax.set_title(
            "MoteML | Reconstructed bank posting delay",
            loc="left"
        )

        ax.set_xlabel("Bank date minus payment date (days)")
        ax.set_ylabel("Number of payments")
        ax.grid(axis="y")

        format_count_axis(ax)

        ax.legend(
            frameon=False,
            loc="upper right"
        )

        save_figure(
            fig,
            output_dir,
            "06_bank_posting_delay.png",
            "MoteML Match Payment Benchmark - Baton Rouge and Urbana",
            "Bank dates are reconstructed benchmark values, "
            "not observed banking service delays."
        )

        print("\nBank posting delay:")
        print(counts.to_string())
        print("Mean delay:", round(mean_delay, 4))
        print("Median delay:", delays.median())
        print("Negative delays:", int((delays < 0).sum()))


    def main():
        args = parse_args()

        data_root = args.data_root.resolve()
        output_dir = args.output_dir.resolve()

        if not data_root.is_dir():
            raise FileNotFoundError(data_root)

        output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        analyze_benchrec(data_root, output_dir)
        analyze_moteml(data_root, output_dir)

        print("\nEDA completed.")
        print("Figures:", output_dir)


    main()


def run_plot_reference_distribution():
    import argparse
    from pathlib import Path

    import matplotlib

    matplotlib.use("Agg")

    import matplotlib.pyplot as plt
    import pandas as pd


    PROJECT_DIR = Path(__file__).resolve().parents[1]

    BLUE = "#315D7D"
    TEAL = "#559A96"
    AMBER = "#D5A04A"
    GRAY = "#A5AFB8"
    DARK = "#263746"

    plt.rcParams.update({
        "font.family": "DejaVu Sans",
        "font.size": 11,
        "axes.labelcolor": DARK,
        "text.color": DARK
    })


    def save_chart(fig, output_path, source, note):

        fig.text(
            0.06, 0.07,
            source,
            fontsize=9,
            color="#64748B"
        )

        fig.text(
            0.06, 0.035,
            note,
            fontsize=9,
            color="#64748B"
        )

        fig.savefig(
            output_path,
            dpi=220,
            bbox_inches="tight",
            facecolor="white"
        )

        plt.close(fig)

        print("Saved:", output_path.name)


    def plot_benchrec(df, output_dir):

        order = [
            "EXACT_UNIQUE_REFERENCE",
            "AMBIGUOUS_REFERENCE",
            "POSSIBLE_GROUP_REFERENCE",
            "UNKNOWN_TARGET"
        ]

        labels = [
            "Exact unique reference",
            "Ambiguous reference",
            "Possible group reference",
            "Unknown target"
        ]

        colors = [BLUE, TEAL, AMBER, GRAY]

        data = (
            df.loc[df["source"].eq("BenchRec")]
            .set_index("reference_status")
            .reindex(order)
        )

        counts = data["count"]

        if counts.isna().any():
            raise ValueError(
                "Missing BenchRec reference category."
            )

        total = counts.sum()
        percentages = counts / total * 100

        fig, ax = plt.subplots(figsize=(11, 5.8))

        fig.subplots_adjust(
            left=0.29,
            right=0.94,
            bottom=0.23,
            top=0.82
        )

        bars = ax.barh(
            labels,
            percentages,
            color=colors,
            height=0.52
        )

        ax.invert_yaxis()

        ax.set_xlim(
            0, max(percentages) * 1.35
        )

        ax.set_xlabel("Share of Side B records (%)")

        ax.set_title(
            "BenchRec Reference Status Distribution",
            loc="left",
            fontsize=17,
            fontweight="bold",
            pad=35
        )

        ax.text(
            0, 1.04,
            f"Total Side B records: {total:,}",
            transform=ax.transAxes,
            fontsize=11,
            color="#64748B"
        )

        for bar, count, percent in zip(
            bars, counts, percentages
        ):

            ax.text(
                bar.get_width() + 0.8,
                bar.get_y() + bar.get_height() / 2,
                f"{count:,} ({percent:.2f}%)",
                va="center",
                fontweight="bold"
            )

        ax.grid(
            axis="x",
            alpha=0.18
        )

        ax.set_axisbelow(True)

        for spine in ax.spines.values():
            spine.set_visible(False)

        ax.tick_params(length=0)

        save_chart(
            fig,
            output_dir / "07_reference_distribution.png",
            "Source: BenchRec Train - Reference Audit",
            "Note: Reference categories are not verified training labels."
        )


    def plot_moteml(df, output_dir):

        order = [
            "REFERENCES_PRESENT",
            "INCOMPLETE_GROUND_TRUTH"
        ]

        data = (
            df.loc[df["source"].eq("MoteML")]
            .set_index("reference_status")
            .reindex(order)
        )

        counts = data["count"]

        if counts.isna().any():
            raise ValueError(
                "Missing MoteML reference category."
            )

        total = counts.sum()

        fig, ax = plt.subplots(figsize=(10, 5.8))

        fig.subplots_adjust(
            left=0.05,
            right=0.95,
            bottom=0.22,
            top=0.82
        )

        ax.pie(
            counts,
            colors=[TEAL, AMBER],
            startangle=90,
            counterclock=False,
            wedgeprops={
                "width": 0.30
            }
        )

        ax.text(
            0, 0.08,
            f"{total:,}",
            ha="center",
            fontsize=27,
            fontweight="bold"
        )

        ax.text(
            0, -0.15,
            "Contexts",
            ha="center",
            fontsize=11
        )

        labels = [
            "References present",
            "Incomplete ground truth"
        ]

        legend_labels = [
            f"{label}: {count:,} ({count / total * 100:.2f}%)"
            for label, count in zip(labels, counts)
        ]

        ax.legend(
            legend_labels,
            loc="center left",
            bbox_to_anchor=(1.0, 0.5),
            frameon=False
        )

        fig.suptitle(
            "MoteML Reference Completeness",
            fontsize=17,
            fontweight="bold",
            y=0.96
        )

        save_chart(
            fig,
            output_dir / "08_reference_completeness.png",
            "Source: MoteML - Reference Audit",
            "Note: Reference completeness is not model accuracy."
        )


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            type=Path,
            required=True
        )

        parser.add_argument(
            "--output-dir",
            type=Path,
            default=PROJECT_DIR / "reports" / "figures"
        )

        args = parser.parse_args()

        input_path = (
            args.data_root
            / "assessment_reports"
            / "reference_distribution.csv"
        )

        df = pd.read_csv(input_path)

        args.output_dir.mkdir(
            parents=True,
            exist_ok=True
        )

        print("=" * 60)
        print("REFERENCE DISTRIBUTION VISUALIZATION")
        print("=" * 60)

        plot_benchrec(df, args.output_dir)
        # Secondary figure archived; statistics retained in report.

        print("\nCompleted: 1 figure")
        print("Output:", args.output_dir)
        print("No training performed.")


    main()


def run_plot_week1_summary():
    import argparse
    import json
    import hashlib
    from pathlib import Path

    import matplotlib

    matplotlib.use("Agg")

    import matplotlib.pyplot as plt
    import numpy as np
    import pandas as pd


    BLUE = "#315D7D"
    TEAL = "#559A96"
    AMBER = "#D5A04A"
    GRAY = "#A5AFB8"
    DARK = "#263746"
    LIGHT = "#E8EDF1"


    plt.rcParams.update({
        "font.family": "DejaVu Sans",
        "font.size": 10,
        "axes.titlesize": 15,
        "axes.titleweight": "bold",
        "axes.labelcolor": DARK,
        "text.color": DARK,
        "xtick.color": DARK,
        "ytick.color": DARK,
        "axes.spines.top": False,
        "axes.spines.right": False,
        "figure.facecolor": "white",
        "axes.facecolor": "white",
        "savefig.facecolor": "white"
    })


    def read_json(path):

        return json.loads(
            path.read_text(encoding="utf-8-sig")
        )


    def sha256_file(path):

        digest = hashlib.sha256()

        with path.open("rb") as stream:

            for chunk in iter(
                lambda: stream.read(1024 * 1024),
                b""
            ):
                digest.update(chunk)

        return digest.hexdigest()


    def save_figure(fig, output, filename, source, note):

        fig.text(
            0.03, 0.055,
            source,
            fontsize=8,
            color=DARK
        )

        fig.text(
            0.03, 0.025,
            note,
            fontsize=8,
            color=DARK
        )

        path = output / filename

        fig.savefig(
            path,
            dpi=220,
            bbox_inches="tight",
            pad_inches=0.25
        )

        plt.close(fig)

        if not path.is_file() or path.stat().st_size == 0:
            raise RuntimeError(
                f"Figure generation failed: {path}"
            )

        print(
            f"[OK] {filename} "
            f"({path.stat().st_size:,} bytes)"
        )


    def load_split(path):

        frame = pd.read_csv(path)

        names = (
            frame["split"]
            .astype(str)
            .str.lower()
            .str.replace("draft_", "", regex=False)
        )

        counts = pd.to_numeric(
            frame["contexts"],
            errors="raise"
        )

        result = dict(zip(names, counts))

        required = {"train", "validation", "test"}

        if set(result) != required:
            raise ValueError(
                f"Unexpected split names: {result}"
            )

        return [
            int(result["train"]),
            int(result["validation"]),
            int(result["test"])
        ]


    def main():

        parser = argparse.ArgumentParser()

        parser.add_argument(
            "--data-root",
            required=True,
            type=Path
        )

        parser.add_argument(
            "--manifest",
            required=True,
            type=Path
        )

        parser.add_argument(
            "--output-dir",
            required=True,
            type=Path
        )

        args = parser.parse_args()

        root = args.data_root
        output = args.output_dir

        output.mkdir(
            parents=True,
            exist_ok=True
        )

        manifest = read_json(args.manifest)

        if manifest["manifest_version"] != "0.2":
            raise ValueError(
                "Manifest version 0.2 required."
            )

        if not manifest["checksum_verification"]["passed"]:
            raise ValueError(
                "Manifest verification not passed."
            )

        if manifest["checksum_verification"]["checked_files"] != 81:
            raise ValueError(
                "Expected 81 evidence files."
            )

        entries = [
            entry
            for source in manifest["sources"]
            for entry in source["files"]
        ] + manifest["assessment_files"]

        inventory = {
            entry["path"]: entry
            for entry in entries
        }

        required_evidence = [

            "BenchRec/candidate_preparation/candidate_reference_coverage.csv",

            "BenchRec/candidate_preparation/candidate_reference_coverage_v2.csv",

            "BenchRec/candidate_preparation/draft_candidate_label_audit_v2.csv",

            "BenchRec/candidate_preparation/draft_context_references.csv",

            "BenchRec/splits/split_summary.csv",

            "MoteML/splits/split_summary.csv",

            "assessment_reports/dataset_requirement_summary.json"
        ]

        for relative in required_evidence:

            if relative not in inventory:
                raise ValueError(
                    f"Evidence not in manifest: {relative}"
                )

            path = root / relative

            if not path.is_file():
                raise FileNotFoundError(path)

            if sha256_file(path) != inventory[relative]["sha256"]:
                raise ValueError(
                    f"Evidence checksum mismatch: {relative}"
                )

        requirements = manifest["dataset_requirements"]

        if requirements["exploratory_contexts"] != 1000:
            raise ValueError("Unexpected context count.")

        if requirements["exploratory_candidate_objects"] != 30000:
            raise ValueError("Unexpected candidate count.")

        # =====================================================
        # FIGURE 09: CANDIDATE GENERATION COMPARISON
        # =====================================================

        categories = [
            "One-to-one",
            "One-to-many",
            "Overall"
        ]

        # Week 1 observed reference coverage counts.
        # Values are recorded from the V1/V2 coverage audit.

        v1_hits = np.array([948, 0, 948])
        v2_hits = np.array([948, 1, 949])
        totals = np.array([948, 52, 1000])

        v1 = v1_hits / totals * 100
        v2 = v2_hits / totals * 100

        x = np.arange(len(categories))
        width = 0.32

        fig, ax = plt.subplots(
            figsize=(10, 6)
        )

        fig.subplots_adjust(
            left=0.10,
            right=0.97,
            top=0.84,
            bottom=0.22
        )

        bars1 = ax.bar(
            x - width / 2,
            v1,
            width,
            label="V1",
            color=GRAY
        )

        bars2 = ax.bar(
            x + width / 2,
            v2,
            width,
            label="V2",
            color=BLUE
        )

        ax.bar_label(
            bars1,
            labels=[f"{v:.2f}%" for v in v1],
            padding=4,
            fontsize=10
        )

        ax.bar_label(
            bars2,
            labels=[f"{v:.2f}%" for v in v2],
            padding=4,
            fontsize=10
        )

        ax.set_xticks(x, categories)
        ax.set_ylim(0, 115)
        ax.set_ylabel("Reference coverage (%)")

        ax.set_title(
            "Candidate Generation: V1 vs V2",
            loc="left",
            pad=18
        )

        ax.legend(
            loc="upper center",
            ncol=2,
            frameon=False
        )

        ax.grid(
            axis="y",
            alpha=0.18
        )

        ax.set_axisbelow(True)

        save_figure(
            fig,
            output,
            "09_candidate_generation_comparison.png",
            "Source: BenchRec development sample, V1/V2 coverage audit.",
            "Reference coverage is not model accuracy. One-to-many remains limited."
        )

        # =====================================================
        # FIGURE 10: DRAFT LABEL DISTRIBUTION
        # =====================================================

        distribution = manifest["draft_label_distribution"]

        label_map = {

            "NEGATIVE_REVIEW_CANDIDATE":
                "Negative review",

            "HARD_NEGATIVE_REVIEW_CANDIDATE":
                "Hard negative review",

            "UNKNOWN_REFERENCE_NOT_IN_POOL":
                "Unknown - reference missing",

            "HISTORICAL_POSITIVE_CANDIDATE":
                "Historical positive",

            "UNKNOWN_PARTIAL_REFERENCE":
                "Unknown - partial reference"
        }

        if set(distribution) != set(label_map):
            raise ValueError(
                "Unexpected draft label categories."
            )

        labels = [
            label_map[key]
            for key in label_map
        ]

        values = [
            int(distribution[key])
            for key in label_map
        ]

        total = sum(values)

        if total != 30000:
            raise ValueError(
                "Unexpected draft label total."
            )

        colors = [
            BLUE,
            AMBER,
            GRAY,
            TEAL,
            GRAY
        ]

        fig, ax = plt.subplots(
            figsize=(11, 6)
        )

        fig.subplots_adjust(
            left=0.32,
            right=0.94,
            top=0.86,
            bottom=0.22
        )

        bars = ax.barh(
            labels,
            values,
            color=colors,
            height=0.58
        )

        ax.invert_yaxis()

        ax.set_xlim(
            0,
            max(values) * 1.35
        )

        ax.bar_label(
            bars,
            labels=[
                f"{v:,} ({v / total * 100:.2f}%)"
                for v in values
            ],
            padding=7
        )

        ax.set_xlabel("Candidate objects")

        ax.set_title(
            "Draft Candidate Label Distribution",
            loc="left",
            pad=18
        )

        ax.grid(
            axis="x",
            alpha=0.18
        )

        ax.set_axisbelow(True)

        save_figure(
            fig,
            output,
            "10_draft_label_distribution.png",
            "Source: BenchRec V2 draft label audit; 30,000 candidate objects.",
            "All official relevance labels remain unverified."
        )

        # =====================================================
        # FIGURE 11: GROUP SPLIT DISTRIBUTION
        # =====================================================

        bench_split = load_split(
            root / "BenchRec"
            / "splits" / "split_summary.csv"
        )

        mote_split = load_split(
            root / "MoteML"
            / "splits" / "split_summary.csv"
        )

        if bench_split != [700, 150, 150]:
            raise ValueError(
                "Unexpected BenchRec split."
            )

        if mote_split != [1739, 373, 373]:
            raise ValueError(
                "Unexpected MoteML split."
            )

        counts = np.array([
            bench_split,
            mote_split
        ])

        percentages = (
            counts
            / counts.sum(axis=1, keepdims=True)
            * 100
        )

        fig, ax = plt.subplots(
            figsize=(11, 5)
        )

        fig.subplots_adjust(
            left=0.16,
            right=0.96,
            top=0.80,
            bottom=0.26
        )

        left = np.zeros(2)

        split_names = [
            "Draft Train",
            "Draft Validation",
            "Draft Test"
        ]

        split_colors = [
            BLUE,
            TEAL,
            AMBER
        ]

        for i in range(3):

            bars = ax.barh(
                ["BenchRec", "MoteML"],
                percentages[:, i],
                left=left,
                height=0.45,
                color=split_colors[i],
                label=split_names[i]
            )

            ax.bar_label(
                bars,
                labels=[
                    f"{counts[j, i]:,}\n"
                    f"{percentages[j, i]:.1f}%"
                    for j in range(2)
                ],
                label_type="center",
                color="white",
                fontsize=10,
                fontweight="bold"
            )

            left += percentages[:, i]

        ax.set_xlim(0, 100)
        ax.invert_yaxis()

        ax.set_xlabel(
            "Percentage of eligible contexts"
        )

        ax.set_title(
            "Draft Group Split Distribution",
            loc="left",
            pad=18
        )

        ax.legend(
            loc="upper center",
            bbox_to_anchor=(0.5, -0.23),
            ncol=3,
            frameon=False
        )

        save_figure(
            fig,
            output,
            "11_draft_group_split_distribution.png",
            "Source: BenchRec and MoteML draft split summaries; seed 42.",
            "30 recorded ID-overlap checks passed. Official test split not created."
        )

        # =====================================================
        # FIGURE 12: DATASET REQUIREMENT READINESS
        # =====================================================

        items = [

            (
                "Exploratory contexts",
                requirements["exploratory_contexts"],
                requirements["minimum_contexts"],
                "DRAFT COUNT MET"
            ),

            (
                "Exploratory candidates",
                requirements["exploratory_candidate_objects"],
                requirements["minimum_candidates"],
                "DRAFT COUNT MET"
            ),

            (
                "Verified labeled pairs",
                requirements["verified_labeled_pairs"],
                requirements["minimum_labeled_pairs"],
                "NOT MET"
            ),

            (
                "Official test contexts",
                requirements["verified_test_contexts"],
                requirements["minimum_test_contexts"],
                "NOT MET"
            )
        ]

        fig, ax = plt.subplots(
            figsize=(12, 6)
        )

        fig.subplots_adjust(
            left=0.30,
            right=0.78,
            top=0.85,
            bottom=0.24
        )

        for i, (label, value, target, status) in enumerate(items):

            ax.barh(
                i,
                100,
                height=0.46,
                color=LIGHT
            )

            progress = min(
                value / target * 100,
                100
            )

            color = (
                TEAL if value >= target
                else AMBER
            )

            ax.barh(
                i,
                progress,
                height=0.46,
                color=color
            )

            ax.text(
                104,
                i,
                f"{value:,} / {target:,}\n{status}",
                va="center",
                fontsize=9,
                color=DARK,
                clip_on=False
            )

        ax.set_yticks(
            range(len(items)),
            [item[0] for item in items]
        )

        ax.invert_yaxis()
        ax.set_xlim(0, 100)

        ax.set_xlabel(
            "Quantity threshold progress (capped at 100%)"
        )

        ax.set_title(
            "Dataset Requirement Readiness",
            loc="left",
            pad=18
        )

        ax.axvline(
            100,
            color=DARK,
            linestyle="--",
            linewidth=1
        )

        fig.text(
            0.30,
            0.12,
            "Verified hard negative ratio: NOT MEASURABLE",
            fontsize=10,
            color=DARK
        )

        save_figure(
            fig,
            output,
            "12_dataset_requirement_readiness.png",
            "Source: Dataset Manifest 0.2 and Week 1 requirement audit.",
            "Draft quantities do not constitute G0/G1 approval. Requirements satisfied: False."
        )

        print("\n" + "=" * 65)
        print("WEEK 1 SUMMARY FIGURES COMPLETED")
        print("=" * 65)
        print("New figures: 4")
        print("Evidence checksums verified:", len(required_evidence))
        print("Output directory:", output)
        print("No raw data modified.")
        print("No model training performed.")


    main()


WORKFLOWS = {
    'eda_bank_reconciliation': run_eda_bank_reconciliation,
    'plot_reference_distribution': run_plot_reference_distribution,
    'plot_week1_summary': run_plot_week1_summary,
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
