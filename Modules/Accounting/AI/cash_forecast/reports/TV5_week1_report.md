# TV5 - Bao cao Leader tuan 1

Status: DRAFT_REVIEW_REQUIRED

## Nhiem vu

ACC-AI-02: Du bao dong tien; thiet ke tich hop ACC-MF-07 vao MF-05.

## Cong viec da thuc hien

Khao sat 3 dataset, kiem tra Berka, xay dung weekly cashflow, tai dung so du, thiet ke contract, feature, split va experiment.

## So lieu chinh

20 candidate accounts; 4814 weekly rows; 4006 observed weeks; 808 unobserved weeks; 110 designed features; 60 experiment combinations.

## Ket qua kha thi

| Horizon | Conditional cashflow | Conditional joint |
|---|---:|---:|
| 4 weeks | 37 | 18 |
| 8 weeks | 5 | 1 |
| 12 weeks | 0 | 0 |

## Trang thai readiness

Design completed: 6; blocked: 11; pending approval: 7; pending implementation: 3.

## Phuong an dataset

Option B: Berka conditional pilot, Barnet AP reference, Mendeley AR/AP reference. No cross-dataset merging.

## Gioi han cua ket qua

Chua co model trained, metric thuc te hay ket qua integration test. G0/G1 chua duoc phe duyet.

## Ket luan va yeu cau review

De nghi Leader review ho so tuan 1 va ghi nhan quyet dinh G0. Git publication deferred by TV5.

