# SIG-AI-02 - Playbook Review (TV5)

Module phan loai sai khac dieu khoan hop dong so voi Playbook da duyet (4 nhan: compliant, deviation, missing, insufficient-context).

## Cau truc thu muc
- dataset/: dataset_manifest.json, raw/, processed/, split_hashes.json
- preprocessing/: validate_dataset.py, build_splits.py
- models/: baselines.py (Rule keyword & TF-IDF + LogisticRegression)
- training/: train.py (ho tro calibration & ablation --no-meta, --no-calibration)
- evaluation/: evaluate.py, error_analysis.py, report.json
- inference.py: API suy luan noi bo (offline), tra ve JSON theo schema SIG-AI-02

## Cach chay nhanh

    python Modules\Sign\AI\PlaybookReview\preprocessing\validate_dataset.py Modules\Sign\AI\PlaybookReview\dataset\raw\samples_demo.jsonl
    python Modules\Sign\AI\PlaybookReview\preprocessing\build_splits.py Modules\Sign\AI\PlaybookReview\dataset\raw\samples_demo.jsonl
    python Modules\Sign\AI\PlaybookReview\models\baselines.py
    python Modules\Sign\AI\PlaybookReview\training\train.py --seed 42 --no-calibration
    python Modules\Sign\AI\PlaybookReview\evaluation\evaluate.py --model Modules\Sign\AI\PlaybookReview\checkpoints\model_seed42_nocalib.joblib
    python Modules\Sign\AI\PlaybookReview\inference.py

## Gioi han & An toan
- Khong tu dong tu choi hop dong hoac dua ra tu van phap ly.
- Nguoi phu trach bat buoc xem xet (Chap nhan / Tu choi) truoc khi gui hoac ky.