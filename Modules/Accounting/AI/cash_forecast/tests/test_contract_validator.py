from pathlib import Path
from copy import deepcopy
import json
import sys
import unittest

ROOT = Path(__file__).resolve().parents[1]

sys.path.insert(0, str(ROOT / "src"))

from contract_validator import (
    ContractError,
    validate_request,
    validate_response,
    validate_exchange,
)

FIXTURES = ROOT / "tests" / "fixtures"

CUTOFF = "2026-12-27T23:59:59.999999+07:00"


def load(name):
    return json.loads(
        (FIXTURES / name).read_text(encoding="utf-8")
    )


class ContractTests(unittest.TestCase):

    def setUp(self):
        self.req = load("forecast_request_example.json")
        self.res = load("forecast_proposed_example.json")
        self.abs = load("forecast_abstained_example.json")

    def test_01_valid_request(self):
        result = validate_request(self.req, CUTOFF)
        self.assertEqual(result["status"], "eligible_for_review")

    def test_02_missing_request_field(self):
        del self.req["request_id"]
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_03_unknown_request_field(self):
        self.req["unknown_field"] = 1
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_04_float_money(self):
        self.req["opening_cash_balance"] = 100.0
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_05_negative_inflow(self):
        self.req["weekly_history"][0]["inflow_actual"] = "-10"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_06_future_history(self):
        self.req["weekly_history"][-1]["week_start"] = "2026-12-28"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_07_duplicate_week(self):
        self.req["weekly_history"].append(
            deepcopy(self.req["weekly_history"][-1])
        )
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_08_unsorted_history(self):
        self.req["weekly_history"].reverse()
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_09_non_monday(self):
        self.req["weekly_history"][0]["week_start"] = "2026-10-06"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_10_short_history(self):
        self.req["weekly_history"] = self.req["weekly_history"][-4:]
        result = validate_request(self.req, CUTOFF)
        self.assertEqual(result["abstain_reason"], "insufficient_history")

    def test_11_missing_week(self):
        first = deepcopy(self.req["weekly_history"][0])
        first["week_start"] = "2026-09-21"
        self.req["weekly_history"].insert(0, first)
        result = validate_request(self.req, CUTOFF)
        self.assertEqual(result["abstain_reason"], "incomplete_history")

    def test_12_future_invoice(self):
        self.req["open_invoices_as_of_cutoff"][0]["created_at"] = (
            "2026-12-28T00:00:00+07:00"
        )
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_13_timezone_comparison(self):
        self.req["open_invoices_as_of_cutoff"][0]["created_at"] = (
            "2026-12-27T18:00:00+00:00"
        )
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_14_missing_timezone(self):
        self.req["open_invoices_as_of_cutoff"][0]["created_at"] = (
            "2026-12-10T09:15:00"
        )
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_15_duplicate_invoice(self):
        invoices = self.req["open_invoices_as_of_cutoff"]
        invoices.append(deepcopy(invoices[0]))
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_16_invalid_direction(self):
        self.req["open_invoices_as_of_cutoff"][0]["direction"] = "other"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_17_zero_open_amount(self):
        self.req["open_invoices_as_of_cutoff"][0]["open_amount"] = "0"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_18_future_due_date_allowed(self):
        self.req["open_invoices_as_of_cutoff"][0]["due_date"] = (
            "2027-03-01"
        )
        validate_request(self.req, CUTOFF)

    def test_19_overdue_invoice_allowed(self):
        self.req["open_invoices_as_of_cutoff"][0]["due_date"] = (
            "2026-12-15"
        )
        validate_request(self.req, CUTOFF)

    def test_20_invalid_horizons(self):
        self.req["horizons_weeks"] = [4, 8]
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_21_invalid_snapshot_version(self):
        self.req["period_snapshot_version"] = True
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_22_invalid_currency(self):
        self.req["currency"] = "vnd"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_23_valid_proposed(self):
        self.assertTrue(validate_exchange(self.req, self.res, CUTOFF))

    def test_24_valid_abstained(self):
        self.req["weekly_history"] = self.req["weekly_history"][-4:]
        self.assertTrue(validate_exchange(self.req, self.abs, CUTOFF))

    def test_25_crossing_quantiles(self):
        self.res["forecasts"][0]["inflow"]["p10"] = "999999"
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_26_missing_horizon(self):
        self.res["forecasts"].pop()
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_27_duplicate_horizon(self):
        self.res["forecasts"][1]["horizon_weeks"] = 4
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_28_invalid_checksum(self):
        self.res["checkpoint_sha256"] = "not-a-checksum"
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_29_wrong_entity(self):
        self.res["entity_id"] = 999
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_30_wrong_cutoff(self):
        self.res["cutoff_date"] = "2026-12-20"
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_31_invalid_completeness(self):
        self.res["evidence_summary"]["data_completeness_ratio"] = 1.5
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_32_abstained_with_forecast(self):
        self.abs["forecasts"] = self.res["forecasts"]
        with self.assertRaises(ContractError):
            validate_response(self.abs, self.req)

    def test_33_abstained_without_reason(self):
        self.abs["abstain_reason"] = None
        with self.assertRaises(ContractError):
            validate_response(self.abs, self.req)

    def test_34_negative_ending_balance_allowed(self):
        self.res["forecasts"][0]["ending_balance"] = {
            "p10": "-300",
            "p50": "-200",
            "p90": "-100",
        }
        validate_response(self.res, self.req)

    def test_35_decreasing_cumulative_flow(self):
        self.res["forecasts"][1]["inflow"] = {
            "p10": "10",
            "p50": "20",
            "p90": "30",
        }
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)

    def test_36_ineligible_proposed(self):
        self.req["weekly_history"] = self.req["weekly_history"][-4:]
        self.res["evidence_summary"]["history_weeks_used"] = 4
        with self.assertRaises(ContractError):
            validate_exchange(self.req, self.res, CUTOFF)

    def test_37_invalid_boolean(self):
        self.req["weekly_history"][0]["is_holiday_week"] = "false"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_38_invalid_money_nan(self):
        self.req["opening_cash_balance"] = "NaN"
        with self.assertRaises(ContractError):
            validate_request(self.req, CUTOFF)

    def test_39_cutoff_context_mismatch(self):
        with self.assertRaises(ContractError):
            validate_request(
                self.req,
                "2026-12-26T23:59:59+07:00",
            )

    def test_40_wrong_invoice_evidence(self):
        self.res["evidence_summary"]["open_ar_count"] = 10
        with self.assertRaises(ContractError):
            validate_response(self.res, self.req)


if __name__ == "__main__":
    unittest.main(verbosity=2)