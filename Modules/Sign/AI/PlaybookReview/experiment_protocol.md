# Experiment Protocol - SIG-AI-02

- Seed co dinh: 42
- Group split: document_id (train 70% / val 15% / test 15%), luu hash SHA-256 tai dataset/split_hashes.json.
- Baselines:
  1. Rule Keyword (models/baselines.py)
  2. TF-IDF + LogisticRegression (models/baselines.py)
- Ablations (training/train.py):
  1. --no-meta: loai bo contract_type, playbook_version, check_condition.
  2. --no-calibration: loai bo CalibratedClassifierCV.
- Cac nhom ca kho bat buoc: double_negation, appendix_exception, paraphrased_equivalent, expired_playbook, missing_context.