<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InquiryOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_counts_match_the_sample_data(): void
    {
        $user = User::factory()->create(); // Login ohne Mitarbeiter-Zuordnung

        $this->actingAs($user)->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Inquiries/Index')
            ->where('counts.offen', 9)
            ->where('counts.ueberfaellig', 2)
            ->where('counts.niemand', 2)
            ->where('counts.meine', 0) // kein Mitarbeiter zugeordnet → keine eigenen Anfragen
        );
    }

    public function test_mine_shows_only_the_selected_employees_inquiries(): void
    {
        $thomas = User::where('email', 'thomas@tischlerei.test')->first();

        $this->actingAs($thomas)->get('/?filter=meine')->assertInertia(fn (Assert $page) => $page
            ->has('inquiries', 3)
            ->where('inquiries.0.employee.name', 'Thomas')
        );
    }

    public function test_search_finds_by_place_ignoring_case(): void
    {
        $this->actingAs(User::factory()->create())->get('/?suche=rastede')->assertInertia(fn (Assert $page) => $page
            ->has('inquiries', 1)
            ->where('inquiries.0.customer_name', 'Schulze, Anna')
        );
    }
}
