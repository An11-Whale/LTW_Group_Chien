# AI Model Card - SIG-AI-02 (Playbook Review)

- Chu so huu: TV5 (Module Sign)
- Phien ban schema: 1.0.0
- Nhiem vu: Phan loai cap (dieu khoan hop dong, dieu khoan playbook) thanh 4 nhan: compliant, deviation, missing, insufficient-context.
- Du lieu: Gom nhom theo document_id (ty le 70/15/15) de chong ro ri du lieu. Du lieu demo 10 mau chi dung kiem tra luong; bo nghiem thu can >= 2.000 mau doc lap (>= 100 mau/lop).
- Metric chinh: Macro-F1, bootstrap 95% CI, Recall tung lop, ECE (calibration).
- Co che an toan: Gan co abstained: true khi confidence < threshold hoac nhan la insufficient-context. Chay hoan toan noi bo (offline), khong goi API ben ngoai.