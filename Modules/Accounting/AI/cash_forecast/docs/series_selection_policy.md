# ACC-AI-02 Series Selection Policy

## 1. General Information

- Project: ERP.Core
- Module: Accounting
- AI Task: ACC-AI-02
- Owner: TV5
- Stage: Week 1 - G4.4
- Version: 0.1
- Dataset strategy: Option B
- Review date: 2026-12-25
- Selection status: PILOT_ONLY
- G0 approval: PENDING
- Training authorization: NOT AUTHORIZED

## 2. Objective

Assess whether Berka contains sufficient account-level
history for a preliminary cash flow forecasting pilot.

The official requirement is at least 20 independent
series with at least 104 weeks of history.

Account-level proxies do not automatically establish
independent business entities.

## 3. Source Data

- account.csv
- trans.csv
- disp.csv

Source accounts: 4500.

Source transactions: 1056320.

The source transaction history is restricted to the
selection cutoff before coverage and ranking.

## 4. Provisional Selection Cutoff

Selection cutoff: 1998-01-25.

Provisional pilot end: 1998-12-27.

Reserved future calendar weeks: 48.

The dates reserve 36 weeks for three potential
validation windows and 12 weeks for final testing.

This is a provisional feasibility design.

Actual rolling folds, forecast-origin boundaries,
horizon label availability and final test eligibility
must be reviewed in G8.

## 5. Selection Criteria

| Criterion | Threshold |
|---|---|
| Calendar weeks before cutoff | At least 104 |
| Observed weeks before cutoff | At least 104 |
| Observed coverage | At least 80 percent |
| Number of selected accounts | 20 |
| Account owner count | Exactly one |
| Linked clients | At least one |
| Shared client IDs among selected accounts | Zero |

The 80 percent threshold is a proposed conservative
pilot criterion, not an official instructor threshold.

No criterion is automatically relaxed.

## 6. Coverage Calculation

Calendar weeks are counted from the first eligible
observed week through the fixed selection cutoff.

Known partial opening weeks and source-start boundary
weeks are excluded.

Observed weeks contain at least one transaction.

Coverage equals observed weeks divided by calendar
weeks, multiplied by 100.

Unobserved weeks are not assumed to have zero flows.

## 7. Deterministic Ranking

Rank eligible accounts using:

1. Coverage percentage descending.
2. Observed weeks descending.
3. Numeric account ID ascending.

Select accounts greedily while rejecting shared
client relationships with already selected accounts.

No random selection is used.

This greedy method is a pilot selection procedure,
not a proof of maximum possible independent groups.

## 8. Relationship Screening

The disp table links accounts and clients.

Both OWNER and DISPONENT relationships are screened.

Selected accounts have no shared client IDs in
the available relationship snapshot.

The historical availability of these relationships
at the selection cutoff is not established.

This screening does not establish statistical or
economic independence.

## 9. Selection Results

| Metric | Value |
|---|---:|
| Accounts with eligible pre-cutoff records | 4499 |
| History-eligible accounts | 1652 |
| History and coverage eligible accounts | 85 |
| Fully screened pilot candidates | 85 |
| Selected accounts | 20 |
| Unique linked clients | 25 |
| Shared clients among selected accounts | 0 |
| Minimum selected calendar weeks | 124 |
| Minimum selected observed weeks | 105 |
| Minimum selected coverage percent | 83.098592 |

## 10. Selected Pilot Accounts

| Rank | Account ID | Calendar weeks | Observed weeks | Coverage | Linked clients |
|---:|---|---:|---:|---:|---:|
| 1 | 2322 | 160 | 142 | 88.75% | 1 |
| 2 | 5622 | 259 | 227 | 87.64% | 1 |
| 3 | 2707 | 161 | 141 | 87.58% | 1 |
| 4 | 3260 | 249 | 213 | 85.54% | 2 |
| 5 | 11359 | 172 | 147 | 85.47% | 1 |
| 6 | 1287 | 151 | 129 | 85.43% | 1 |
| 7 | 3995 | 124 | 105 | 84.68% | 1 |
| 8 | 1292 | 176 | 149 | 84.66% | 1 |
| 9 | 2751 | 143 | 121 | 84.62% | 1 |
| 10 | 5313 | 245 | 207 | 84.49% | 1 |
| 11 | 2292 | 133 | 112 | 84.21% | 1 |
| 12 | 10663 | 212 | 178 | 83.96% | 1 |
| 13 | 9656 | 218 | 183 | 83.94% | 1 |
| 14 | 4131 | 176 | 147 | 83.52% | 2 |
| 15 | 8073 | 229 | 191 | 83.41% | 1 |
| 16 | 7607 | 228 | 190 | 83.33% | 2 |
| 17 | 4259 | 198 | 165 | 83.33% | 1 |
| 18 | 2932 | 245 | 204 | 83.27% | 2 |
| 19 | 3850 | 233 | 194 | 83.26% | 2 |
| 20 | 404 | 142 | 118 | 83.1% | 1 |

These are preliminary account-level pilot candidates.

No final training or test entity selection is approved.

## 11. Leakage Prevention

No transaction after the selection cutoff contributes
to history eligibility or account ranking.

Full-history descriptive coverage is not used
to rank the selected accounts.

The source lacks verified creation timestamps.

Static relationship availability is unverified.

Point-in-time availability remains PENDING.

Do not reselect accounts based on future forecast
errors or future target completeness.

## 12. Limitations

- Account IDs are entity proxies.
- Economic independence is unverified.
- Historical relationship availability is unverified.
- Currency verification is pending.
- Source license clearance is pending.
- Missing observations may remain.
- Balance reconciliation is incomplete.
- Historical AR/AP features are unavailable.
- Future evaluation coverage is not established.
- Official split approval is pending.

## 13. Supporting Products

- scripts/select_candidate_accounts.py
- docs/berka_pre_cutoff_coverage.csv
- docs/candidate_accounts.csv
- docs/candidate_selection_summary.csv
- docs/weekly_aggregation_policy.md

These products must undergo data-sharing review
before being committed or distributed.

## 14. Final Status

Pilot selection: COMPLETED.

Selected pilot accounts: 20/20.

Static shared-client screening: PASS.

Independent series verification: PENDING.

Official dataset selection: PENDING.

G0 approval: PENDING.

Official model training: NOT AUTHORIZED.