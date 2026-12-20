<?php

namespace Tests\Feature;

use App\Models\TextTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecentTextTemplatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        TextTemplate::query()->delete(); // unabhängig von Beispieldaten anderer Tests
    }

    public function test_last_three_used_templates_come_first_newest_first(): void
    {
        foreach (['A', 'B', 'C', 'D', 'E'] as $text) {
            TextTemplate::create(['text' => $text]);
        }
        $user = User::factory()->create();

        foreach (['A', 'B', 'C', 'D', 'B'] as $i => $text) {   // B zweimal → zählt als neueste
            Date::setTestNow(now()->addMinutes($i));
            $this->saveInquiry($user, $text);
        }

        $this->actingAs($user)->get('/anfragen/neu')->assertInertia(fn (Assert $page) => $page
            ->where('recentTextTemplates', ['B', 'D', 'C'])
            ->where('textTemplates', ['A', 'E'])     // Rest alphabetisch, ohne Dopplungen
        );
    }

    public function test_changed_text_and_other_users_do_not_count(): void
    {
        TextTemplate::create(['text' => 'Zurückrufen']);
        $me = User::factory()->create();
        $colleague = User::factory()->create();

        $this->saveInquiry($me, 'Zurückrufen, aber erst nach 16 Uhr'); // abgeändert = Freitext
        $this->saveInquiry($colleague, 'Zurückrufen');

        $this->actingAs($me)->get('/anfragen/neu')->assertInertia(fn (Assert $page) => $page
            ->where('recentTextTemplates', [])
            ->where('textTemplates', ['Zurückrufen'])
        );
    }

    private function saveInquiry(User $user, string $nextStep): void
    {
        $this->actingAs($user)->post('/anfragen', [
            'channel' => 'telefon',
            'customer_name' => 'Kunde',
            'subject' => 'Anliegen',
            'next_step' => $nextStep,
            'due_date' => today()->toDateString(),
        ])->assertRedirect('/');
    }
}
