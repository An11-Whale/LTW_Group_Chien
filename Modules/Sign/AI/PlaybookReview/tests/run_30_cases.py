import json, sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))
from inference import predict

REQUIRED_KEYS = {
    "predicted_label", "confidence", "abstained", "rationale",
    "source_clause_span", "playbook_span", "input_snapshot_sha256",
    "cutoff", "model_version", "schema_version",
}

TEST_CASES = [
    # 1-10: Happy path & 4 nhan co ban
    ("C01", "Ben B thanh toan trong vong 30 ngay.", "Thanh toan toi da 30 ngay.", "compliant"),
    ("C02", "Phat vi pham hop dong la 20% gia tri vi pham.", "Phat toi da khong qua 8%.", "deviation"),
    ("C03", "Hop dong nay khong de cap den bao mat thong tin.", "Bat buoc co dieu khoan bao mat.", "missing"),
    ("C04", "Chi tiet phu luc se duoc xac nhan sau.", "Neu ro gioi han trach nhiem.", "insufficient-context"),
    ("C05", "Khong co dieu khoan ve giai quyet tranh chap.", "Phai chi ro co quan tai phan.", "missing"),
    ("C06", "Trach nhiem boi thuong khong gioi han.", "Khong chap nhan boi thuong khong gioi han.", "deviation"),
    ("C07", "Cham dut hop dong ngay lap tuc khong can bao truoc.", "Phai thong bao truoc 30 ngay.", "deviation"),
    ("C08", "Thanh toan duoc thuc hien trong 15 ngay sau hoa don.", "Thoi han toi da 30 ngay.", "compliant"),
    ("C09", "Ap dung chinh sach cu da het hieu luc.", "Doi chieu playbook con hieu luc.", "insufficient-context"),
    ("C10", "Thieu dieu khoan bao hanh thiet bi.", "Bat buoc co bao hanh toi thieu 12 thang.", "missing"),
    # 11-20: Ca kho (phu dinh kep, tuong duong ngu nghia, phu luc, het han)
    ("C11", "Khong ben nao duoc khong thanh toan trong 30 ngay.", "Thanh toan trong 30 ngay.", "compliant"),
    ("C12", "Khoan thanh toan hoan tat cham nhat 30 ngay.", "Thoi han thanh toan toi da 30 ngay.", "compliant"),
    ("C13", "Phat 20% neu tre tien do ban giao.", "Muc phat toi da 8%.", "deviation"),
    ("C14", "Cac ben khong de cap den dieu khoan bat kha khang.", "Can co dieu khoan bat kha khang.", "missing"),
    ("C15", "Dieu khoan nay nam trong phu luc chua ban hanh.", "Can xem xet day du ngu canh.", "insufficient-context"),
    ("C16", "Don phuong huy ngay lap tuc khong boi thuong.", "Bao truoc it nhat 30 ngay.", "deviation"),
    ("C17", "Khong co dieu khoan bao ve du lieu ca nhan.", "Phai co cam ket bao ve du lieu.", "missing"),
    ("C18", "Boi thuong thiet hai gian tiep khong gioi han.", "Gioi han boi thuong o gia tri hop dong.", "deviation"),
    ("C19", "Theo chinh sach cu nam 2022.", "Dung playbook phien ban moi nhat.", "insufficient-context"),
    ("C20", "Hai ben duy tri bao mat trong 24 thang.", "Bao mat toi thieu 2 nam.", "compliant"),
    # 21-30: Kiem tra bien, do dai & on dinh he thong
    ("C21", "Thoi gian giao hang la 7 ngay lam viec.", "Giao hang trong 10 ngay.", "compliant"),
    ("C22", "Thieu cam ket so huu tri tue.", "Quy dinh ro quyen so huu tri tue.", "missing"),
    ("C23", "Noi dung phu luc se cap nhat sau khi ky.", "Kiem tra dieu khoan truoc khi ky.", "insufficient-context"),
    ("C24", "Phat vi pham 20% gia tri don hang.", "Tran phat vi pham 8%.", "deviation"),
    ("C25", "Ben mua thanh toan chuyen khoan trong 30 ngay.", "Cho phep thanh toan toi da 30 ngay.", "compliant"),
    ("C26", "Khong co dieu khoan kiem toan dinh ky.", "Co quyen kiem toan hang nam.", "missing"),
    ("C27", "Chinh sach cu khong con ap dung.", "Playbook phai con hieu luc.", "insufficient-context"),
    ("C28", "Cham dut khong can bao truoc khi thay doi ke hoach.", "Thong bao truoc 30 ngay.", "deviation"),
    ("C29", "Ben B ban giao tai lieu trong 5 ngay.", "Ban giao toi da 7 ngay.", "compliant"),
    ("C30", "Khong gioi han trach nhiem trong moi tinh huong.", "Gioi han trach nhiem toi da 100% gia tri.", "deviation"),
]

def main():
    passed = 0
    results = []
    for cid, clause, playbook, expected in TEST_CASES:
        out = predict({
            "clause_text": clause,
            "playbook_text": playbook,
            "contract_type": "service",
            "playbook_version": "v1.0",
            "check_condition": "integration_test",
        })
        schema_ok = REQUIRED_KEYS.issubset(out.keys())
        label_ok = out.get("predicted_label") == expected
        ok = schema_ok and label_ok
        if ok:
            passed += 1
        results.append({
            "case_id": cid,
            "expected": expected,
            "predicted": out.get("predicted_label"),
            "abstained": out.get("abstained"),
            "schema_ok": schema_ok,
            "passed": ok,
        })

    out_path = Path(__file__).resolve().parent / "results_30_cases.json"
    out_path.write_text(json.dumps({"total": len(TEST_CASES), "passed": passed, "cases": results}, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"[OK] Integration test: {passed}/{len(TEST_CASES)} passed | Saved {out_path}")

if __name__ == "__main__":
    main()