<?php

namespace App\Support;

/**
 * Business activity scheme calculator (volumes, GST billing, landed stock cost, P&L, and KPI multiples).
 *
 * Single source of truth consumed by the Filament admin console page at /console/business-calculator.
 */
class ActivitySchemeCalculator
{
    private const CHEMIST_SCHEME_PATTERN = '/^\s*(\d+(?:\.\d+)?)\s*(?:\+\s*(\d+(?:\.\d+)?)\s*)?$/';

    /**
     * Baseline input defaults matching the reference scheme model.
     *
     * @return array{
     *     rate_per_strip: float,
     *     activity_expenditure: float,
     *     chemist_scheme: string,
     *     boxes_count: float|int,
     *     gst_percent: float,
     *     cost_per_strip: float,
     *     strips_per_box: int,
     *     billing_kpi_target_multiple: float
     * }
     */
    public static function defaults(): array
    {
        return [
            'rate_per_strip' => 83.81,
            'activity_expenditure' => 5000.0,
            'chemist_scheme' => '10+3',
            'boxes_count' => 20,
            'gst_percent' => 5.0,
            'cost_per_strip' => 12.0,
            'strips_per_box' => 10,
            'billing_kpi_target_multiple' => 3.0,
        ];
    }

    /**
     * Parse a chemist deal ratio string (e.g. "10+3", "10+2", "100+100", or "10") into paid and free units.
     *
     * @return array{paid: float, free: float}|null
     */
    public static function parseChemistScheme(?string $scheme): ?array
    {
        if ($scheme === null || trim($scheme) === '') {
            return null;
        }

        if (preg_match(self::CHEMIST_SCHEME_PATTERN, $scheme, $matches) !== 1) {
            return null;
        }

        $paid = (float) $matches[1];
        if ($paid <= 0) {
            return null;
        }

        return [
            'paid' => $paid,
            'free' => isset($matches[2]) ? (float) $matches[2] : 0.0,
        ];
    }

    /**
     * Compute scheme volume, billing, cost, profit, KPI multiples, and target variance.
     *
     * @param  array{
     *     rate_per_strip?: float|int|string|null,
     *     activity_expenditure?: float|int|string|null,
     *     chemist_scheme?: string|null,
     *     boxes_count?: float|int|string|null,
     *     paid_strips?: float|int|string|null,
     *     free_strips?: float|int|string|null,
     *     gst_percent?: float|int|string|null,
     *     cost_per_strip?: float|int|string|null,
     *     strips_per_box?: float|int|string|null,
     *     billing_kpi_target_multiple?: float|int|string|null
     * }  $inputs
     * @return array{
     *     paid_strips_total: float,
     *     free_strips_total: float,
     *     total_strips_supplied: float,
     *     paid_boxes_total: float|null,
     *     taxable_sales: float,
     *     gst_amount: float,
     *     total_invoice_value: float,
     *     stock_cost: float,
     *     contribution_before_activity: float,
     *     net_profit_after_activity: float,
     *     billing_multiple: float|null,
     *     net_profit_multiple: float|null,
     *     billing_kpi_achievement: float|null,
     *     required_taxable_sales: float,
     *     additional_taxable_sales_needed: float,
     *     surplus_above_target: float
     * }
     */
    public static function compute(array $inputs): array
    {
        $activityExpenditure = (float) ($inputs['activity_expenditure'] ?? 0);
        $ratePerStrip = (float) ($inputs['rate_per_strip'] ?? 0);
        $gstPercent = (float) ($inputs['gst_percent'] ?? 0);
        $costPerStrip = (float) ($inputs['cost_per_strip'] ?? 0);
        $stripsPerBox = (float) ($inputs['strips_per_box'] ?? 0);
        $targetMultiple = (float) ($inputs['billing_kpi_target_multiple'] ?? 0);

        if (array_key_exists('boxes_count', $inputs) || array_key_exists('chemist_scheme', $inputs)) {
            $boxesCount = max(0.0, (float) ($inputs['boxes_count'] ?? 0));
            $paidStripsTotal = $boxesCount * max(0.0, $stripsPerBox);
            $parsedScheme = self::parseChemistScheme(
                is_scalar($inputs['chemist_scheme'] ?? null) ? (string) $inputs['chemist_scheme'] : null
            );
            $freeStripsTotal = ($parsedScheme !== null && $parsedScheme['paid'] > 0)
                ? $paidStripsTotal * ($parsedScheme['free'] / $parsedScheme['paid'])
                : 0.0;
        } else {
            $paidStripsTotal = (float) ($inputs['paid_strips'] ?? 0);
            $freeStripsTotal = (float) ($inputs['free_strips'] ?? 0);
        }

        $totalStripsSupplied = $paidStripsTotal + $freeStripsTotal;
        $paidBoxesTotal = $stripsPerBox > 0 ? $paidStripsTotal / $stripsPerBox : null;

        $taxableSales = $paidStripsTotal * $ratePerStrip;
        $gstAmount = $taxableSales * ($gstPercent / 100);
        $totalInvoiceValue = $taxableSales + $gstAmount;

        $stockCost = $totalStripsSupplied * $costPerStrip;
        $contributionBeforeActivity = $taxableSales - $stockCost;
        $netProfitAfterActivity = $contributionBeforeActivity - $activityExpenditure;

        $billingMultiple = $activityExpenditure > 0 ? $taxableSales / $activityExpenditure : null;
        $netProfitMultiple = $activityExpenditure > 0 ? $netProfitAfterActivity / $activityExpenditure : null;
        $billingKpiAchievement = ($billingMultiple !== null && $targetMultiple > 0)
            ? $billingMultiple / $targetMultiple
            : null;

        $requiredTaxableSales = $activityExpenditure * $targetMultiple;
        $additionalTaxableSalesNeeded = max(0.0, $requiredTaxableSales - $taxableSales);
        $surplusAboveTarget = max(0.0, $taxableSales - $requiredTaxableSales);

        return [
            'paid_strips_total' => $paidStripsTotal,
            'free_strips_total' => $freeStripsTotal,
            'total_strips_supplied' => $totalStripsSupplied,
            'paid_boxes_total' => $paidBoxesTotal,
            'taxable_sales' => $taxableSales,
            'gst_amount' => $gstAmount,
            'total_invoice_value' => $totalInvoiceValue,
            'stock_cost' => $stockCost,
            'contribution_before_activity' => $contributionBeforeActivity,
            'net_profit_after_activity' => $netProfitAfterActivity,
            'billing_multiple' => $billingMultiple,
            'net_profit_multiple' => $netProfitMultiple,
            'billing_kpi_achievement' => $billingKpiAchievement,
            'required_taxable_sales' => $requiredTaxableSales,
            'additional_taxable_sales_needed' => $additionalTaxableSalesNeeded,
            'surplus_above_target' => $surplusAboveTarget,
        ];
    }
}
