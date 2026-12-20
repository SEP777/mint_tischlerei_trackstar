<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InquiryOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_counts_match_the_sample_data(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Inquiries/Index')
            ->where('counts.offen', 9)
            ->where('counts.ueberfaellig', 2)
            ->where('counts.niemand', 2)
            ->where('counts.meine', 0) // niemand ausgewählt → keine eigenen Anfragen
        );
    }

    public function test_mine_shows_only_the_selected_employees_inquiries(): void
    {
        $thomas = Employee::where('name', 'Thomas')->first();

        $this->post('/ich-bin', ['employee_id' => $thomas->id]);

        $this->get('/?filter=meine')->assertInertia(fn (Assert $page) => $page
            ->has('inquiries', 3)
            ->where('inquiries.0.employee.name', 'Thomas')
        );
    }

    public function test_search_finds_by_place_ignoring_case(): void
    {
        $this->get('/?suche=rastede')->assertInertia(fn (Assert $page) => $page
            ->has('inquiries', 1)
            ->where('inquiries.0.customer_name', 'Schulze, Anna')
        );
    }
}
