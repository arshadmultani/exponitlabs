<?php

use App\Filament\Pages\BusinessCalculator;
use App\Models\User;
use Livewire\Livewire;

it('redirects unauthenticated visitors on /console/business-calculator to /console/login', function () {
    $this->get('/console/business-calculator')
        ->assertRedirect('/console/login');
});

it('renders /console/business-calculator for an authenticated user and returns 404 for .md twin', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/console/business-calculator')
        ->assertSuccessful()
        ->assertSee('Activity Scheme Calculator')
        ->assertSee('Selling price (₹)')
        ->assertSee('Chemist scheme')
        ->assertSee('No. of boxes')
        ->assertDontSee('Billing basis')
        ->assertSee('Notes / Assumptions');

    $this->get('/console/business-calculator.md')
        ->assertNotFound();
});

it('displays corrected baseline outputs and recalculates for 100+100 and 12 boxes', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(BusinessCalculator::class)
        ->assertSeeInOrder(['Selling price (₹)', 'Activity expenditure (₹)', 'Billing KPI target (multiple)', 'Chemist scheme', 'No. of boxes'])
        ->assertSee('16,762.00')
        ->assertSee('838.10')
        ->assertSee('17,600.10')
        ->assertSee('3,120.00')
        ->assertSee('13,642.00')
        ->assertSee('8,642.00')
        ->assertSee('3.35x')
        ->assertSee('1.73x')
        ->assertSee('111.7%')
        ->assertSee('15,000.00')
        ->assertSee('1,762.00')
        ->set('data.chemist_scheme', '100+100')
        ->assertHasNoErrors()
        ->assertSee('400')
        ->assertSee('4,800.00')
        ->set('data.chemist_scheme', '10+3')
        ->set('data.boxes_count', 12)
        ->assertSee('10,057.20')
        ->assertSee('4,942.80')
        ->assertSee('67.0%');
});

it('validates chemist_scheme format, strips_per_box, empty fields, negative profit, and resets defaults', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(BusinessCalculator::class)
        ->set('data.chemist_scheme', '0+3')
        ->assertHasErrors(['data.chemist_scheme'])
        ->set('data.chemist_scheme', '10+')
        ->assertHasErrors(['data.chemist_scheme'])
        ->set('data.chemist_scheme', '')
        ->assertHasErrors(['data.chemist_scheme'])
        ->set('data.strips_per_box', 0)
        ->assertHasErrors(['data.strips_per_box'])
        ->set('data.strips_per_box', 10)
        ->set('data.chemist_scheme', '10')
        ->set('data.boxes_count', 5)
        ->set('data.rate_per_strip', 10)
        ->set('data.cost_per_strip', 0)
        ->assertHasNoErrors()
        ->assertSee('4,500.00')
        ->callAction('resetDefaults')
        ->assertHasNoErrors()
        ->assertSet('data.rate_per_strip', 83.81)
        ->assertSet('data.chemist_scheme', '10+3')
        ->assertSet('data.boxes_count', 20)
        ->assertSet('data.strips_per_box', 10)
        ->assertSee('16,762.00');
});
