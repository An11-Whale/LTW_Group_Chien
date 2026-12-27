# DATASET SOURCE AND LICENSE REVIEW

## 1. General Information

- Module: Accounting
- AI Task: ACC-AI-02 - Cash Flow Forecasting
- Business Flow: ACC-MF-07
- Responsible Member: TV5
- Review Date: 2026-12-24
- Stage: G0 - Dataset Feasibility Study
- Review Status: Preliminary review completed
- Final legal clearance: PENDING
- G0 approval: PENDING

## 2. Review Objectives

The review evaluates:

- Original dataset provenance.
- Publisher and author information.
- Dataset version and source references.
- Published license information.
- Research and model-training permissions.
- Data transformation permissions.
- Redistribution restrictions.
- Attribution requirements.
- Privacy and third-party rights.
- Outstanding approval requirements.

Public availability does not automatically
establish unrestricted usage rights.

## 3. Candidate 01 - Berka

### 3.1. Source Identification

Dataset:

Czech Financial Dataset - PKDD'99 Financial Dataset.

Historical publication context:

PKDD'99 Discovery Challenge.

Challenge organizer:

Petr Berka.

Publication year:

1999.

Data period:

1993-1998.

### 3.2. Source References

Academic repository:

https://relational.fel.cvut.cz/dataset/Financial

Historical conference announcement:

https://www.kdnuggets.com/news/99/n09/i2.html

Historical dataset documentation URL:

http://sorry.vse.cz/~berka/challenge/pkdd1999/berka.htm

The historical URL and the exact local download
origin require further verification.

### 3.3. License Assessment

| Item | Result |
|---|---|
| Academic provenance | VERIFIED |
| Original license | NOT VERIFIED |
| Exact local download source | PENDING |
| Research permission | NOT VERIFIED |
| AI training permission | NOT VERIFIED |
| Data transformation permission | NOT VERIFIED |
| Redistribution permission | NOT VERIFIED |
| Privacy review | PENDING |

Academic publication and historical public
availability are not sufficient evidence
of unrestricted reuse rights.

A license displayed by a third-party mirror
must not automatically be treated as the
original dataset license.

### 3.4. Privacy Considerations

The dataset contains historical banking
and client-related information.

Only necessary transaction fields should
be considered for the proposed task.

Client demographic information and unrelated
personal attributes should not be included
without a documented justification.

### 3.5. Decision

Status: PENDING LICENSE VERIFICATION.

Berka remains a technical candidate for
historical cash-flow and balance forecasting.

Model training and raw-data redistribution
are not approved at this stage.

## 4. Candidate 02 - Barnet

### 4.1. Source Identification

Dataset:

Financial Invoices Late Payments.

Publisher:

London Borough of Barnet.

Country:

United Kingdom.

Primary publication platform:

Barnet Open Data.

### 4.2. Source References

Primary publisher:

https://open.barnet.gov.uk/dataset/financial-invoices-late-payments-2g58n

National government catalogue:

https://ckan.publishing.service.gov.uk/dataset/financial-invoices-late-payments

License text:

https://www.nationalarchives.gov.uk/doc/open-government-licence/version/3/

### 4.3. License Evidence

The primary publisher's dataset page identifies
Open Government Licence version 3.

The national government catalogue does not
provide a populated license field.

The primary publisher's license declaration
is used as the principal evidence.

This discrepancy is retained in the review
for transparency.

### 4.4. License Assessment

| Item | Result |
|---|---|
| Official government provenance | VERIFIED |
| Published license | OGL v3.0 |
| Research use | CONDITIONAL |
| AI training use | CONDITIONAL |
| Data transformation | CONDITIONAL |
| Redistribution | CONDITIONAL |
| Attribution | REQUIRED |
| Privacy review | PENDING |

The license generally permits reuse and
adaptation of covered information subject
to its terms.

Personal data and excluded third-party rights
must be assessed separately.

### 4.5. Proposed Attribution

Source: London Borough of Barnet,
Financial Invoices Late Payments.

Contains public sector information licensed
under the Open Government Licence v3.0.

Source URL:

https://open.barnet.gov.uk/dataset/financial-invoices-late-payments-2g58n

The final attribution must also respect any
specific attribution requirements identified
by the information provider.

### 4.6. Privacy Considerations

Source files may include:

- Supplier names.
- Supplier postal addresses.
- Invoice references.
- Internal accounting information.

Unnecessary identifying fields should be
excluded from derived datasets.

Raw spreadsheets should not be uploaded
to the project repository.

### 4.7. Decision

Status: LICENSE IDENTIFIED - CONDITIONAL USE.

Barnet remains a supplementary AP reference.

Privacy review and G0 approval are required
before experimental use.

## 5. Candidate 03 - Mendeley

### 5.1. Source Identification

Dataset:

Atomic Common-Day Invoice Clearing:
Pseudonymized Invoice Records and
Reproducibility Data, 2012-2023.

Author:

Peplluis Esteva de la Rosa.

Institution:

Universitat de Girona.

Repository:

Mendeley Data.

Publication date:

2026-08-23.

Version:

1.

DOI:

10.17632/28rbmvwsm9.1

Original data provider as declared by
the dataset contributor:

IMI, Ministry of Economics, Romania.

### 5.2. Source References

Dataset landing page:

https://data.mendeley.com/datasets/28rbmvwsm9/1

Persistent DOI:

https://doi.org/10.17632/28rbmvwsm9.1

License text:

https://creativecommons.org/licenses/by/4.0/

Related research software:

https://github.com/peplluis7/onemillioninvoices

### 5.3. License Evidence

The Mendeley Data landing page declares
Creative Commons Attribution 4.0
International (CC BY 4.0).

The repository description also states that
the transaction-level records remain
pseudonymized and that open publication
depends on the governing data-use agreement.

The underlying agreement has not been reviewed.

The published license therefore does not
establish unconditional clearance for all
proposed uses.

### 5.4. License Assessment

| Item | Result |
|---|---|
| Research repository provenance | VERIFIED |
| Author and institution | VERIFIED |
| DOI and version | VERIFIED |
| Published license | CC BY 4.0 |
| Research use | CONDITIONAL |
| AI training use | CONDITIONAL |
| Data transformation | CONDITIONAL |
| Redistribution | PENDING AGREEMENT REVIEW |
| Attribution | REQUIRED |
| Underlying data-use agreement | NOT REVIEWED |
| Privacy review | PENDING |

### 5.5. Proposed Citation

Esteva de la Rosa, Peplluis (2026).

Atomic Common-Day Invoice Clearing:
Pseudonymized Invoice Records and
Reproducibility Data, 2012-2023.

Mendeley Data, Version 1.

https://doi.org/10.17632/28rbmvwsm9.1

Published license: CC BY 4.0.

Any future transformations must be identified
in the derived-data documentation.

### 5.6. Source Documentation Findings

The repository documentation confirms:

- Invoice monetary amounts are integer euro cents.
- Currency is EUR.
- The main issue cohort contains 749952 records.
- The main issue years are 2012-2023.
- The 1240 observed records from 2024 are
  intended for the final execution bridge.
- The identifiers are repository-specific
  pseudonymous codes.
- The dataset supports invoice-clearing research.

These findings clarify the earlier technical
assessment.

The dataset does not thereby establish actual
cash settlement labels or historical cash balances.

The exact cross-role identifier semantics and
entity independence still require validation.

### 5.7. Privacy Considerations

Direct business identifiers have been removed.

However, transaction dates, monetary amounts
and network relationships remain available.

Pseudonymized records must not be assumed
to be irreversibly anonymous.

The project must not attempt re-identification.

Raw records must not be published or
redistributed without appropriate clearance.

### 5.8. Decision

Status: LICENSE IDENTIFIED - CONDITIONAL USE.

Underlying data-use agreement review remains
outstanding.

Mendeley remains a supplementary AR/AP
and scheduled-obligation reference.

Standalone ACC-AI-02 training suitability
remains NOT SATISFIED.

## 6. Consolidated License Matrix

| Requirement | Berka | Barnet | Mendeley |
|---|---|---|---|
| Source provenance | Verified | Verified | Verified |
| Published license | Unverified | OGL v3.0 | CC BY 4.0 |
| Research use | Pending | Conditional | Conditional |
| AI training use | Pending | Conditional | Conditional |
| Data transformation | Pending | Conditional | Conditional |
| Redistribution | Pending | Conditional | Pending agreement review |
| Attribution | To verify | Required | Required |
| Privacy review | Pending | Pending | Pending |
| Final legal clearance | Pending | Pending | Pending |
| G0 approval | Pending | Pending | Pending |

## 7. Data Handling Policy

The following conservative project policy
is proposed pending final approval:

1. Keep raw datasets outside version control.
2. Keep processed transaction-level datasets
   outside version control.
3. Keep data splits outside version control.
4. Do not publish identifying source records.
5. Do not publish pseudonymous network records.
6. Do not attempt to re-identify source entities.
7. Retain source URLs and license references.
8. Document transformations and attribution.
9. Review aggregate reports before publication.
10. Review model artifacts before redistribution.
11. Do not train models before G0 and G1 approval.
12. Do not merge unrelated source entities.

## 8. Outstanding Actions

- Confirm the exact Berka download URL.
- Locate original Berka usage terms.
- Confirm the scope of Barnet's OGL declaration.
- Review personal and third-party information.
- Review Mendeley's underlying data-use agreement.
- Verify cross-role pseudonymous identifier semantics.
- Preserve dated source and license evidence.
- Obtain Leader approval.
- Obtain any additional required authorization.

## 9. Supporting Documents

- docs/berka_assessment.md
- docs/barnet_assessment.md
- docs/mendeley_assessment.md
- docs/dataset_candidates.md
- experiment_protocol.md
- data_schema_and_sources.md

## 10. Final Assessment

Source provenance review: COMPLETED.

Published license identification:
PARTIALLY COMPLETED.

Final privacy review: PENDING.

Final training permission: PENDING.

Final redistribution permission: PENDING.

G0 approval: PENDING.

Conclusion:

All three candidates have credible academic
or government publication provenance.

Barnet declares OGL v3.0.

Mendeley declares CC BY 4.0 but also identifies
conditions associated with the underlying
data-use agreement.

Berka's original license remains unverified.

No candidate is granted unconditional
training or redistribution clearance.

No model training has been performed.
