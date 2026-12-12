# Business Activity Scheme Calculator (`/console/business-calculator`)

*   **Author:** Exponit Labs Engineering
*   **Status:** Proposed (Review Resolved)
*   **Date:** 2026-12-06

--------------------------------------------------------------------------------

## Overview

The **Business Activity Scheme Calculator** is an internal web tool hosted inside the Exponit Labs Filament admin console at `/console/business-calculator`. It enables authenticated users to model promotional doctor or chemist activity proposals—combining cash activity expenditure, paid strips, and free strips—to compute billing totals, landed stock cost, net profit after activity spend, billing multiples, and Key Performance Indicator (KPI) target attainment.

Unlike the public `/pricing-calculator` (which derives Price to Retailer (`PTR`) and Price to Stockist (`PTS`) from Maximum Retail Price (`MRP`)), this tool requires console authentication, leads with a single **Selling price (₹)** field (`PTR` or `PTS`), and replaces the existing spreadsheet's incorrect formulas with a single server-side PHP calculation class rendered through native Filament v5 `Schema` components.

## The Problem

1. **Spreadsheet Formula Errors:** The current Excel activity scheme calculator contains an incorrect cell reference in `Billing KPI achievement` (dividing `Net profit multiple` by `Target multiple` to produce `0.58x` on the baseline scenario instead of dividing `Billing multiple` by `Target multiple`, which is `1.12x`) and shifted rows in `Quick Summary` (`Billing multiple` displays `1.73x` and `Net profit multiple` displays `0.58x`). Users relying on those outputs understate billing KPI attainment.
2. **Revenue Basis Ambiguity (`PTR` vs. `PTS`):** The spreadsheet multiplies paid strips by `PTR` while subtracting company landed strip cost and company activity expenditure to report `Net profit after activity`. Because Exponit Labs bills stockists at `PTS` rather than `PTR`, using `PTR` in a company Profit and Loss (P&L) calculation includes the stockist's margin and overstates company profit.
3. **Lack of Internal Access & Cache Isolation:** Exponit Labs needs this tool kept behind console authentication and excluded from the field app's offline Service Worker page cache (`public/sw.js`), because it displays landed unit costs and internal promotional P&L figures.
4. **Empty Initial State:** Starting from blank fields requires re-entering baseline values for routine scenario checks.

## Goals

*   **Eliminate Reference Sheet Bugs:** Compute `Billing KPI achievement` as `Billing multiple ÷ Billing KPI target` (`1.12x` on baseline defaults) and display correctly bound `Billing multiple` (`3.35x`) and `Net profit multiple` (`1.73x`) values in both detailed calculations and Quick Summary.
*   **Keep Selling Price Flexible (`PTR` or `PTS`):** Place `Selling price (₹)` at the top of the inputs so users enter either primary `PTS` or secondary `PTR` per paid strip without extra toggle friction.
*   **Protect Internal Cost & P&L Data:** Host inside the Filament `/console` panel so `Authenticate` middleware redirects unauthenticated visitors to `/console/login` and `/console/` requests bypass `public/sw.js` offline page caching.
*   **Prefill Reference Defaults & Surface Target Variance:** Prefill baseline inputs on load, provide a one-click `Reset defaults` action, display a single Goods and Services Tax (GST) line, and show both target shortfall and surplus above target.
*   **Maintain a Single PHP Source of Truth:** Execute all calculation logic in one stateless PHP class (`App\Support\ActivitySchemeCalculator`) consumed directly by the Filament `Schema` page and verified by Pest unit and Livewire feature tests.

## Non-Goals

*   **Persisted Scenarios or Database Tables:** Phase 1 will not store, list, or version activity calculations in SQLite.
*   **Role-Based Sub-Permissions on `users`:** Phase 1 will not add role columns or separate permission tables; all authenticated `User` accounts permitted by `User::canAccessPanel()` may access `/console/business-calculator`.
*   **Document Exports or Messaging:** Phase 1 will not generate PDF/Excel exports or WhatsApp share payloads.
*   **Intra-State / Inter-State GST Split:** Phase 1 displays a single `GST amount (₹)` line rather than CGST/SGST vs. IGST breakdown.
*   **Product Catalog Sync:** Phase 1 will not query or couple directly to `Product` or `ProductPricing` records.

## Open Questions

*   None remaining for Phase 1 scope.

## Critical User Journeys (CUJs)

### CUJ 1: Evaluating an Activity Proposal

*   **Given**: An authenticated user visits `/console/business-calculator`.
*   **When**: The page loads with prefilled baseline defaults (`₹83.81` selling price, `₹5,000.00` expenditure, `10+3` chemist scheme, `20` boxes, `5.0%` GST, `₹12.00` cost/strip, `10` strips/box, `3.00x` billing target).
*   **Then**: The page displays `200` paid strips, `60` free strips, `260` total supplied strips, `20` paid boxes, `₹16,762.00` taxable sales, `₹838.10` GST, `₹17,600.10` total invoice value, `₹3,120.00` stock cost, `₹13,642.00` contribution before activity, `₹8,642.00` net profit after activity, `3.35x` billing multiple, `1.73x` net profit multiple, `1.12x` billing KPI achievement, `₹15,000.00` required taxable sales, `₹0.00` additional taxable sales needed, and a `₹1,762.00` surplus above target. When any input field changes and loses focus, all computed outputs update automatically via Livewire.

### CUJ 2: Unauthenticated Access Attempt

*   **Given**: A visitor without an active session requests `/console/business-calculator` directly.
*   **When**: The request reaches the `/console` panel authentication middleware.
*   **Then**: The application responds with a `302` redirect to `/console/login` without exposing calculator inputs, defaults, or HTML to the browser or Service Worker cache.

## Technical Plan (Architecture)

### 1. System Boundary & Data Flow

The feature sits inside the Filament v5 `/console` panel (`App\Providers\Filament\ConsolePanelProvider`), which enforces `Authenticate::class` (redirecting unauthenticated guests to `/console/login`) and bypasses `public/sw.js` offline HTML caching (`url.pathname.startsWith('/console/')`).

```text
  Browser (/console/business-calculator)
      │
      ├─[Unauthenticated]──▶ Filament Authenticate middleware ──▶ 302 /console/login
      │
      └─[Authenticated]────▶ App\Filament\Pages\BusinessCalculator ($slug = 'business-calculator')
                                 │
                                 ├─ mount() fills $data from ActivitySchemeCalculator::defaults()
                                 ├─ content(Schema) binds Inputs (live onBlur) & Results
                                 │
                                 ▼
                             App\Support\ActivitySchemeCalculator::compute($data)
                                 │
                                 ▼
                             Filament Schema Sections (rendered via <x-filament-panels::page>)
                                 ├─ Header Action: Reset defaults
                                 ├─ 1. Inputs (Selling price on top + 7 prefilled fields)
                                 ├─ 2. Automatic Calculations (volume, billing, P&L, KPIs, variance)
                                 ├─ 3. Quick Summary (unshifted key metrics)
                                 └─ 4. Notes / Assumptions (6 assumption bullets)
```

### 2. Single PHP Calculation Engine (`App\Support\ActivitySchemeCalculator`)

Naming the engine `App\Support\ActivitySchemeCalculator` avoids a short-name collision with `App\Filament\Pages\BusinessCalculator`. Mirroring `App\Support\PricingCalculator`, it exposes two stateless static methods:

*   **`defaults(): array`**: Supplies initial values (`rate_per_strip => 83.81`, `activity_expenditure => 5000.0`, `chemist_scheme => '10+3'`, `boxes_count => 20`, `gst_percent => 5.0`, `cost_per_strip => 12.0`, `strips_per_box => 10`, `billing_kpi_target_multiple => 3.0`).
*   **`parseChemistScheme(?string $scheme): ?array`**: Parses deal ratio expressions like `10+3`, `10+2`, `100+100`, or `10` into `['paid' => float, 'free' => float]`, returning `null` for malformed strings or `paid <= 0`.
*   **`compute(array $inputs): array`**: Coerces missing keys (`?? 0` for numbers), computes `paid_strips_total = boxes_count * strips_per_box` and `free_strips_total = paid_strips_total * (scheme_free / scheme_paid)` from `chemist_scheme` (or falls back to `paid_strips`/`free_strips`), and computes unrounded floating-point metrics:
    *   **Volume:** `paid_strips_total`, `free_strips_total`, `total_strips_supplied = paid_strips_total + free_strips_total`, `paid_boxes_total = strips_per_box > 0 ? paid_strips_total / strips_per_box : null`.
    *   **Billing & Tax:** `taxable_sales = paid_strips_total * rate_per_strip`, `gst_amount = taxable_sales * (gst_percent / 100)`, `total_invoice_value = taxable_sales + gst_amount`.
    *   **Cost & Profit:** `stock_cost = total_strips_supplied * cost_per_strip`, `contribution_before_activity = taxable_sales - stock_cost`, `net_profit_after_activity = contribution_before_activity - activity_expenditure`.
    *   **Multiples & Target Variance:**
        *   `billing_multiple = activity_expenditure > 0 ? taxable_sales / activity_expenditure : null`
        *   `net_profit_multiple = activity_expenditure > 0 ? net_profit_after_activity / activity_expenditure : null`
        *   `billing_kpi_achievement = (billing_multiple !== null && billing_kpi_target_multiple > 0) ? billing_multiple / billing_kpi_target_multiple : null`
        *   `required_taxable_sales = activity_expenditure * billing_kpi_target_multiple`
        *   `additional_taxable_sales_needed = max(0.0, required_taxable_sales - taxable_sales)`
        *   `surplus_above_target = max(0.0, taxable_sales - required_taxable_sales)`

### 3. Filament v5 Page & Schema Layout (`App\Filament\Pages\BusinessCalculator`)

*   **Page Discovery & Layout:** `ConsolePanelProvider` discovers `App\Filament\Pages\BusinessCalculator` under `'Field Operations'`. The Blade view (`resources/views/filament/pages/business-calculator.blade.php`) renders `<x-filament-panels::page>{{ $this->content }}</x-filament-panels::page>`, matching `DoctorCadence`.
*   **State & Live Recalculation:** The page declares `public ?array $data = [];` and binds `content(Schema $schema)->statePath('data')`. `mount()` fills `$data` with `ActivitySchemeCalculator::defaults()`. Inputs update via `->live(onBlur: true)` so Livewire recomputes outputs via `ActivitySchemeCalculator::compute($this->data)` without per-keystroke network chatter.
*   **Header Action:** `getHeaderActions()` registers `Reset defaults` (`Action::make('resetDefaults')`), restoring `$this->data` to `ActivitySchemeCalculator::defaults()` and resetting validation errors.
*   **UI Sections Covered:**
    1. **Inputs:** `Selling price (₹)` at the top, followed by `Activity expenditure (₹)`, `Chemist scheme` text input (deal ratio such as `10+3`, `10+2`, `100+100`, or `10`), `No. of boxes` numeric input below it, and the remaining 4 validated numeric `TextInput` fields (`strips_per_box >= 1`, `gst_percent` between `0` and `100`, remaining inputs `>= 0`).
    2. **Automatic Calculations:** Read-only `TextEntry` metrics formatted in `en-IN` INR (`NumberFormatter`), `2`-decimal `x` multiples, and `—` placeholder for `null` divisors, with negative contribution/net profit styled in danger color.
    3. **Quick Summary:** Five explicitly bound `TextEntry` cards (`Taxable sales (ex-GST)`, `Total invoice value (incl. GST)`, `Billing multiple`, `Net profit`, `Net profit multiple`).
    4. **Notes / Assumptions:** `Callout` / `UnorderedList` presenting the 6 assumption statements from the reference model.

## Alternatives Considered

### Alternative A: Standalone `auth:web` Route at `/business-calculator` Using `layouts/public`

*   **Pros**: Keeps a top-level URL (`/business-calculator`) outside `/console` and uses public marketing CSS tokens.
*   **Cons**: Requires modifying `public/sw.js` (otherwise `/sw.js` caches authenticated HTML into the offline page cache), updating `bootstrap/app.php` `redirectGuestsTo` (which otherwise redirects non-field-app guests to `/`), adding an internal flag to `layouts/public.blade.php` to omit Google Analytics, `llms.txt` discovery tags, and sitewide JSON-LD, and managing response cache headers manually.
*   **Reason for Rejection**: Hosting at `/console/business-calculator` inside `ConsolePanelProvider` inherits Service Worker exclusion, `/console/login` authentication redirects, and zero public analytics/SEO metadata without modifying shared public files.

### Alternative B: Dual PHP Engine + Client-Side Alpine.js Calculation

*   **Pros**: Updates outputs on every keystroke in the browser without waiting for input blur.
*   **Cons**: Duplicates all 17 formulas, validation rules, empty-input coercion guards, and `en-IN` formatting in inline JavaScript while leaving PHP `compute()` unused at runtime unless paired with browser parity tests. Also complicates Livewire Single-Page Application (SPA) `->spa()` navigation lifecycles.
*   **Reason for Rejection**: Because `/console` is an online-only admin panel and Filament v5 natively provides `Schema` + `ToggleButtons` + `TextInput->live(onBlur: true)` + `TextEntry`, computing once in PHP eliminates JS formula drift and custom frontend plumbing.

### Alternative C: JavaScript-Only Implementation Without PHP Calculation Class

*   **Pros**: Fewer PHP files.
*   **Cons**: Cannot be unit-tested in Pest (`php artisan test --compact`) and provides no reusable PHP contract for future Filament exports or saved scenarios.
*   **Reason for Rejection**: Exponit Labs already uses pure PHP support classes (`App\Support\PricingCalculator`) tested in Pest; `App\Support\ActivitySchemeCalculator` keeps the math auditable and reusable.

### Alternative D: Fixed `PTR`-Only Input Matching the Spreadsheet Literally

*   **Pros**: Matches the spreadsheet's label without a toggle.
*   **Cons**: Exponit Labs bills stockists at `PTS`, not `PTR`. Using `PTR` in `Taxable sales − Stock cost − Activity expenditure` counts stockist margin as company profit.
*   **Reason for Rejection**: Defaulting to `PTS` with a `PTR` toggle (plus an explanatory callout in `PTR` mode) supports accurate company P&L by default while allowing secondary-sales KPI checks.

--------------------------------------------------------------------------------

## Risks & Mitigations

*   **Panel-Wide `User` Access Scope:** `User::canAccessPanel()` (`app/Models/User.php`) returns `true` for every `User` row, including Medical Representatives (MRs) who authenticate against the `web` guard via `/elos/login`. **Mitigation / Acceptance:** Accepted in Phase 1 per owner confirmation that all current `User` accounts may view the calculator; `BusinessCalculator::canAccess()` is the single-method gate if role-based restriction is introduced later.
*   **Crawler & Service Worker Boundaries:** In `PageController::robotsTxt()`, `Disallow: /console` appears under `User-agent: *` while explicit AI crawler blocks specify `Allow: /`; in `public/sw.js`, the bypass checks `/console/` (excluding `/console/business-calculator`, though not bare `/console`). **Mitigation:** Runtime access control is enforced by Filament's `Authenticate` middleware (`302` to `/console/login`) rather than `robots.txt`; panel-wide `robots.txt` AI-block and bare-`/console` SW hardening are tracked outside this feature's scope.
*   **Livewire Round-Trip Dependency:** `->live(onBlur: true)` submits an AJAX update when a field loses focus. **Mitigation:** `/console` is an online-only administrative interface (excluded from offline caching), and `onBlur` avoids per-keystroke request saturation while `ToggleButtons->live()` updates immediately on click.

--------------------------------------------------------------------------------

## Non-Functional Requirements

*   **Security & Cache Privacy:** Enforced by Filament's `Authenticate` middleware (`ConsolePanelProvider`). `/console/business-calculator` is excluded from `public/sw.js` offline HTML caching.
*   **Performance & Latency:** Zero database queries during calculation; each blurred edit performs pure in-memory arithmetic in PHP.
*   **Rollout & Rollback:** Additive feature (`ActivitySchemeCalculator`, `BusinessCalculator` Filament Page, 3-line Blade view, and Pest tests) with no database migrations or edits to public routes; rollback is removing those files.

--------------------------------------------------------------------------------

### Future Improvements

*   **Role-Based Access Gate:** Override `canAccess()` on `App\Filament\Pages\BusinessCalculator` if `users` gains a role or MR distinction that should restrict landed unit costs to admin staff.
*   **Product Preset Loader:** Optional dropdown populated from `Product` / `ProductPricing` records to prefill `rate_per_strip`, `gst_percent`, and `cost_per_strip`.

--------------------------------------------------------------------------------

## Detailed Implementation Plan

### UI Input, Output & Copy Specification

#### 1. Inputs (`Section::make('1. Inputs')`)

| Key | UI Label | Helper Text | Default | Control & Validation |
| :--- | :--- | :--- | :--- | :--- |
| `rate_per_strip` | `Selling price (₹)` | `Taxable selling price per paid strip (PTR or PTS), before GST.` | `83.81` | `TextInput::numeric()->minValue(0)->step('0.01')->required()->live(onBlur: true)` |
| `activity_expenditure` | `Activity expenditure (₹)` | `Amount spent on the activity.` | `5000.0` | `TextInput::numeric()->minValue(0)->step('0.01')->required()->live(onBlur: true)` |
| `billing_kpi_target_multiple` | `Billing KPI target (multiple)` | `Example: 3 means taxable sales should be 3× activity expenditure.` | `3.0` | `TextInput::numeric()->minValue(0)->step('0.01')->required()->live(onBlur: true)` |
| `chemist_scheme` | `Chemist scheme` | `Enter deal ratio as paid+free (e.g. 10+3, 10+2, 100+100, or 10 for no free strips).` | `'10+3'` | `TextInput` validated via `ActivitySchemeCalculator::parseChemistScheme()`, `->required()->live(onBlur: true)` |
| `boxes_count` | `No. of boxes` | `Total paid boxes billed under the activity.` | `20` | `TextInput::numeric()->minValue(0)->step('1')->required()->live(onBlur: true)` |
| `gst_percent` | `GST rate (%)` | `Enter 5% as 5. GST is excluded from sales KPI.` | `5.0` | `TextInput::numeric()->minValue(0)->maxValue(100)->step('0.1')->required()->live(onBlur: true)` |
| `cost_per_strip` | `Cost per strip (₹)` | `Landed cost per strip; applied to paid + free strips.` | `12.0` | `TextInput::numeric()->minValue(0)->step('0.01')->required()->live(onBlur: true)` |
| `strips_per_box` | `Strips per box` | `Paid strips in 1 box; multiplied by No. of boxes.` | `10` | `TextInput::numeric()->integer()->minValue(1)->step(1)->required()->live(onBlur: true)` |

#### 2. Output Formatting & Sections

*   **Formatting Contract:**
    *   **Currency:** `NumberFormatter('en_IN', NumberFormatter::CURRENCY)->formatCurrency($v, 'INR')` (2 decimals, e.g., `₹16,762.00`, `-₹500.00`). Negative `contribution_before_activity` and `net_profit_after_activity` use `->color('danger')`; non-negative `net_profit_after_activity` uses `->color('success')`.
    *   **Multiples:** `number_format($v, 2) . 'x'` (e.g., `3.35x`, `1.73x`), or `—` when `null`.
    *   **KPI Achievement (`billing_kpi_achievement`):** `number_format($v * 100, 1) . '%'` (e.g., `111.7%`, `67.0%`), or `—` when `null`, using `->color('success')` when `>= 1.0` and `->color('warning')` when `< 1.0`.
    *   **Counts (`paid_strips_total`, `free_strips_total`, `total_strips_supplied`, `paid_boxes_total`):** Format integers without decimals (`number_format($v, 0)` when whole, or up to 2 trimmed decimals for fractional boxes such as `20.5`), or `—` when `null`.
*   **Section 2 (`2. Automatic Calculations`) Labels:**
    *   `Paid strips`, `Free strips`, `Total strips supplied`, `Paid boxes`, `Taxable sales / billing (₹)`, `GST amount (₹)`, `Total invoice value incl. GST (₹)`, `Stock cost (₹)`, `Contribution before activity (₹)`, `Net profit after activity (₹)`, `Billing multiple`, `Net profit multiple`, `Billing KPI achievement`, `Required taxable sales for target (₹)`, `Additional taxable sales needed (₹)` (always displayed; `₹0.00` when target met), and `Surplus above target (₹)` (conditionally visible with `->color('success')` when `surplus_above_target > 0`).
*   **Section 3 (`3. Quick Summary`) Labels:**
    *   `Taxable sales (ex-GST)` (`taxable_sales`), `Total invoice value (incl. GST)` (`total_invoice_value`), `Billing multiple` (`billing_multiple`), `Net profit` (`net_profit_after_activity`), `Net profit multiple` (`net_profit_multiple`).
*   **Section 4 (`Notes / Assumptions`) Verbatim Copy:**
    1. `Billing multiple = taxable sales before GST ÷ activity expenditure.`
    2. `Net profit multiple = (taxable sales − cost of all supplied strips − activity expenditure) ÷ activity expenditure.`
    3. `The model treats free strips as having zero sales value but includes their cost in stock cost.`
    4. `GST is shown separately and is not counted as revenue for the billing KPI.`
    5. `Confirm the GST treatment and invoice presentation of 10+3/free supplies with your accountant before using this for statutory invoicing.`
    6. `This is a simplified scheme-level calculation; exclude or add freight, schemes, returns, credit notes, salaries and overheads as appropriate.`

---

### Phase 1: Pure PHP Calculation Engine & Unit Tests

#### 1. `app/Support/ActivitySchemeCalculator.php` (Create)

*   **Type / Scope:** Stateless PHP calculator helper (`php artisan make:class Support/ActivitySchemeCalculator --no-interaction`).
*   **Proposed Changes:**
    *   Implement `public static function defaults(): array` with explicit `@return array{rate_per_strip: float, activity_expenditure: float, chemist_scheme: string, boxes_count: float|int, gst_percent: float, cost_per_strip: float, strips_per_box: int, billing_kpi_target_multiple: float}` PHPDoc shape.
    *   Implement `public static function parseChemistScheme(?string $scheme): ?array` and `public static function compute(array $inputs): array` with explicit `@param` and `@return` PHPDoc array shapes:
        *   Missing-key fallbacks: `?? 0` for numeric fields.
        *   Return types: `paid_strips_total` (`float`), `free_strips_total` (`float`), `total_strips_supplied` (`float`), `paid_boxes_total` (`float|null`), `taxable_sales` (`float`), `gst_amount` (`float`), `total_invoice_value` (`float`), `stock_cost` (`float`), `contribution_before_activity` (`float`), `net_profit_after_activity` (`float`), `billing_multiple` (`float|null`), `net_profit_multiple` (`float|null`), `billing_kpi_achievement` (`float|null`), `required_taxable_sales` (`float`), `additional_taxable_sales_needed` (`float`), `surplus_above_target` (`float`).
        *   Exact `null` key guards: `strips_per_box <= 0` -> `paid_boxes_total = null`; `activity_expenditure <= 0` -> `billing_multiple = null`, `net_profit_multiple = null`, `billing_kpi_achievement = null`; `billing_kpi_target_multiple <= 0` -> `billing_kpi_achievement = null`.
    *   Why: Mirrors [PricingCalculator.php](../../app/Support/PricingCalculator.php) as the single runtime source of truth.

#### 2. `tests/Unit/ActivitySchemeCalculatorTest.php` (Create)

*   **Type / Scope:** Pest unit test (`php artisan make:test --pest --unit ActivitySchemeCalculatorTest --no-interaction`).
*   **Proposed Changes:**
    *   Verify `defaults()` values.
    *   Verify all 16 numeric baseline outputs by key (`paid_strips_total => 200.0`, `free_strips_total => 60.0`, `total_strips_supplied => 260.0`, `paid_boxes_total => 20.0`, `taxable_sales => 16762.0`, `gst_amount => 838.1`, `total_invoice_value => 17600.1`, `stock_cost => 3120.0`, `contribution_before_activity => 13642.0`, `net_profit_after_activity => 8642.0`, `round(billing_multiple, 4) => 3.3524`, `round(net_profit_multiple, 4) => 1.7284`, `round(billing_kpi_achievement, 2) => 1.12`, `required_taxable_sales => 15000.0`, `additional_taxable_sales_needed => 0.0`, `surplus_above_target => 1762.0`).
    *   Verify shortfall (`boxes_count => 12` -> `additional_taxable_sales_needed > 0`, `surplus_above_target === 0.0`), `parseChemistScheme()` valid/invalid cases, `100+100` and `20+3` ratio scaling, single-number scheme without free strips, zero free/GST/cost cases, negative net profit (`rate_per_strip => 10`), and exact `null` key checks for `activity_expenditure <= 0`, `billing_kpi_target_multiple <= 0`, and `strips_per_box <= 0`.
    *   **Phase 1 Checkpoint:** Run `php artisan test --compact tests/Unit/ActivitySchemeCalculatorTest.php` (exit code 0, all cases pass).

---

### Phase 2: Filament Console Page, Blade Wrapper & Feature Tests

#### 3. `app/Filament/Pages/BusinessCalculator.php` (Create)

*   **Type / Scope:** Filament v5 `Page` (`php artisan make:filament-page BusinessCalculator --panel=console --no-interaction`).
*   **Proposed Changes:**
    *   Configure typed Filament v5 properties matching [DoctorCadence.php](../../app/Filament/Pages/DoctorCadence.php): `$navigationIcon = Heroicon::OutlinedCalculator`, `$navigationGroup = 'Field Operations'`, `$navigationLabel = 'Activity Calculator'`, `$title = 'Activity Scheme Calculator'`, `$slug = 'business-calculator'`, and `$view = 'filament.pages.business-calculator'`.
    *   Declare `public ?array $data = [];` and `mount(): void` initializing `$this->content->fill(ActivitySchemeCalculator::defaults())`.
    *   Define `getHeaderActions(): array` with `Reset defaults` (`Action::make('resetDefaults')`) refilling `ActivitySchemeCalculator::defaults()` and calling `$this->resetValidation()`.
    *   Define `content(Schema $schema): Schema` (`->statePath('data')`) with responsive 2-column `Grid` containing the `1. Inputs` `Section` (all 8 controls with `Selling price (₹)` first) and the right column containing `2. Automatic Calculations`, `3. Quick Summary`, and `4. Notes / Assumptions` driven by `protected function computed(Get $get): array` delegating to `ActivitySchemeCalculator::compute(...)`, plus `money()`, `multiple()`, and `countValue()` formatting helpers.

#### 4. `resources/views/filament/pages/business-calculator.blade.php` (Create)

*   **Type / Scope:** Filament Page Blade view.
*   **Proposed Changes:**
    *   Render `<x-filament-panels::page>{{ $this->content }}</x-filament-panels::page>` matching [doctor-cadence.blade.php](../../resources/views/filament/pages/doctor-cadence.blade.php).

#### 5. `tests/Feature/BusinessCalculatorTest.php` (Create)

*   **Type / Scope:** Pest feature test (`php artisan make:test --pest BusinessCalculatorTest --no-interaction`).
*   **Proposed Changes:**
    *   Assert guest `GET /console/business-calculator` redirects (`302`) to `/console/login`.
    *   Assert authenticated `User::factory()->create()` receives `200` on `/console/business-calculator`.
    *   Using `Livewire::test(BusinessCalculator::class)` (`use Livewire\Livewire;`): assert field ordering (`Selling price (₹)` first), prefilled baseline outputs (`₹16,762.00`, `111.7%`, `3.35x`, `1.73x`, `₹1,762.00`), updating `data.chemist_scheme` (`100+100`) and `data.boxes_count` (`12`) triggers recalculated values, `resetDefaults` action restores baseline defaults (`83.81`, `10+3`, `20` boxes), and invalid `data.chemist_scheme` or `strips_per_box = 0` triggers validation errors (`->assertHasErrors(...)`).
    *   Assert `GET /console/business-calculator.md` returns `404` (`assertNotFound()`).
    *   **Phase 2 Checkpoint:** Run `php artisan test --compact tests/Feature/BusinessCalculatorTest.php` (exit code 0, all cases pass).

---

### Phase 3: Registry Documentation & Full Verification

#### 6. `app/Support/EGM.md` and `app/Filament/Pages/EGM.md` (Modify)

*   **Type / Scope:** Package-level architectural documentation.
*   **Proposed Changes:**
    *   Add a bullet for `App\Support\ActivitySchemeCalculator` (`Computes promotional activity scheme volumes, billing totals, stock costs, net profit, and KPI multiples (defaults(), compute())`) to [Support/EGM.md](../../app/Support/EGM.md).
    *   Add `BusinessCalculator` entry (`Route: /console/business-calculator`, `Group: Field Operations`, `Features: PTS/PTR toggle, live Filament Schema calculations, Quick Summary, Notes/Assumptions, and Reset defaults action`) to [Pages/EGM.md](../../app/Filament/Pages/EGM.md).

### Verification Plan

*   **Code Formatting:** `vendor/bin/pint --dirty --format agent` (exit code 0, zero formatting diffs remaining).
*   **Targeted Tests:** `php artisan test --compact tests/Unit/ActivitySchemeCalculatorTest.php tests/Feature/BusinessCalculatorTest.php` (exit code 0, all tests pass).
*   **Regression Suite:** `php artisan test --compact` (exit code 0, full existing unit and feature suite passes without regressions).

--------------------------------------------------------------------------------

*Drafted with EGM*
