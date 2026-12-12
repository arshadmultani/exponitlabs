<?php

use App\Support\ActivitySchemeCalculator;

it('provides baseline defaults with selling price, 10+3 chemist scheme, and 20 boxes', function () {
    $defaults = ActivitySchemeCalculator::defaults();

    expect($defaults)->toBe([
        'rate_per_strip' => 83.81,
        'activity_expenditure' => 5000.0,
        'chemist_scheme' => '10+3',
        'boxes_count' => 20,
        'gst_percent' => 5.0,
        'cost_per_strip' => 12.0,
        'strips_per_box' => 10,
        'billing_kpi_target_multiple' => 3.0,
    ]);
});

it('parses valid chemist scheme ratios and rejects malformed or zero-paid strings', function (?string $input, ?array $expected) {
    expect(ActivitySchemeCalculator::parseChemistScheme($input))->toBe($expected);
})->with([
    '10+3 deal' => ['10+3', ['paid' => 10.0, 'free' => 3.0]],
    '10+2 deal' => ['10+2', ['paid' => 10.0, 'free' => 2.0]],
    '100+100 deal' => ['100+100', ['paid' => 100.0, 'free' => 100.0]],
    '20+3 deal' => ['20+3', ['paid' => 20.0, 'free' => 3.0]],
    'whitespace around plus' => [' 10 + 3 ', ['paid' => 10.0, 'free' => 3.0]],
    'single number no free' => ['10', ['paid' => 10.0, 'free' => 0.0]],
    'zero paid rejected' => ['0+3', null],
    'single zero rejected' => ['0', null],
    'empty string' => ['', null],
    'null input' => [null, null],
    'trailing plus' => ['10+', null],
    'leading plus' => ['+3', null],
    'negative number' => ['-5+3', null],
    'multiple pluses' => ['10+3+2', null],
    'non-numeric' => ['abc', null],
]);

it('computes reference baseline totals, KPI achievement fix, and target surplus accurately', function () {
    $r = ActivitySchemeCalculator::compute(ActivitySchemeCalculator::defaults());

    expect($r['paid_strips_total'])->toBe(200.0);
    expect($r['free_strips_total'])->toBe(60.0);
    expect($r['total_strips_supplied'])->toBe(260.0);
    expect($r['paid_boxes_total'])->toBe(20.0);
    expect(round($r['taxable_sales'], 2))->toBe(16762.0);
    expect(round($r['gst_amount'], 2))->toBe(838.1);
    expect(round($r['total_invoice_value'], 2))->toBe(17600.1);
    expect(round($r['stock_cost'], 2))->toBe(3120.0);
    expect(round($r['contribution_before_activity'], 2))->toBe(13642.0);
    expect(round($r['net_profit_after_activity'], 2))->toBe(8642.0);
    expect(round($r['billing_multiple'], 4))->toBe(3.3524);
    expect(round($r['net_profit_multiple'], 4))->toBe(1.7284);
    // Regression check: billing KPI achievement = billing_multiple / target (1.12x), not net_profit_multiple / target (0.58x).
    expect(round($r['billing_kpi_achievement'], 2))->toBe(1.12);
    expect(round($r['required_taxable_sales'], 2))->toBe(15000.0);
    expect(round($r['additional_taxable_sales_needed'], 2))->toBe(0.0);
    expect(round($r['surplus_above_target'], 2))->toBe(1762.0);
});

it('scales free strips accurately for 100+100 and 20+3 deal ratios', function () {
    $oneToOne = ActivitySchemeCalculator::compute([
        ...ActivitySchemeCalculator::defaults(),
        'chemist_scheme' => '100+100',
        'boxes_count' => 20,
    ]);
    expect($oneToOne['paid_strips_total'])->toBe(200.0);
    expect($oneToOne['free_strips_total'])->toBe(200.0);
    expect($oneToOne['total_strips_supplied'])->toBe(400.0);
    expect(round($oneToOne['stock_cost'], 2))->toBe(4800.0);

    $eightBoxes = ActivitySchemeCalculator::compute([
        ...ActivitySchemeCalculator::defaults(),
        'chemist_scheme' => '20+3',
        'boxes_count' => 8,
    ]);
    expect($eightBoxes['paid_strips_total'])->toBe(80.0);
    expect($eightBoxes['free_strips_total'])->toBe(12.0);
    expect($eightBoxes['total_strips_supplied'])->toBe(92.0);
});

it('computes shortfall when taxable sales are below required target', function () {
    $r = ActivitySchemeCalculator::compute([
        ...ActivitySchemeCalculator::defaults(),
        'boxes_count' => 12,
    ]);

    expect($r['paid_strips_total'])->toBe(120.0);
    expect($r['free_strips_total'])->toBe(36.0);
    expect($r['total_strips_supplied'])->toBe(156.0);
    expect(round($r['taxable_sales'], 2))->toBe(10057.2);
    expect(round($r['required_taxable_sales'], 2))->toBe(15000.0);
    expect(round($r['additional_taxable_sales_needed'], 2))->toBe(4942.8);
    expect($r['surplus_above_target'])->toBe(0.0);
    expect(round($r['billing_kpi_achievement'], 4))->toBe(0.6705);
});

it('handles single-number scheme without free strips, zero GST, zero cost, and negative net profit', function () {
    $r = ActivitySchemeCalculator::compute([
        'activity_expenditure' => 5000,
        'chemist_scheme' => '10',
        'boxes_count' => 5,
        'rate_per_strip' => 10,
        'gst_percent' => 0,
        'cost_per_strip' => 0,
        'strips_per_box' => 10,
        'billing_kpi_target_multiple' => 3,
    ]);

    expect($r['paid_strips_total'])->toBe(50.0);
    expect($r['free_strips_total'])->toBe(0.0);
    expect($r['total_strips_supplied'])->toBe(50.0);
    expect($r['paid_boxes_total'])->toBe(5.0);
    expect($r['gst_amount'])->toBe(0.0);
    expect($r['stock_cost'])->toBe(0.0);
    expect($r['contribution_before_activity'])->toBe(500.0);
    expect($r['net_profit_after_activity'])->toBe(-4500.0);
    expect(round($r['net_profit_multiple'], 2))->toBe(-0.9);
});

it('returns null for divisor-dependent metrics when expenditure, target, or box size is zero or negative', function () {
    $zeroSpend = ActivitySchemeCalculator::compute([
        ...ActivitySchemeCalculator::defaults(),
        'activity_expenditure' => 0,
    ]);
    expect($zeroSpend['billing_multiple'])->toBeNull();
    expect($zeroSpend['net_profit_multiple'])->toBeNull();
    expect($zeroSpend['billing_kpi_achievement'])->toBeNull();

    $zeroTarget = ActivitySchemeCalculator::compute([
        ...ActivitySchemeCalculator::defaults(),
        'billing_kpi_target_multiple' => 0,
    ]);
    expect($zeroTarget['billing_kpi_achievement'])->toBeNull();
    expect($zeroTarget['required_taxable_sales'])->toBe(0.0);

    $zeroBoxes = ActivitySchemeCalculator::compute([
        ...ActivitySchemeCalculator::defaults(),
        'strips_per_box' => 0,
    ]);
    expect($zeroBoxes['paid_boxes_total'])->toBeNull();
});
