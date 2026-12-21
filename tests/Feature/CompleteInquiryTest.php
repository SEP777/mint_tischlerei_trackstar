<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompleteInquiryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_completed_inquiry_moves_to_past_orders(): void
    {
        $kai = User::where('email', 'kai@tischlerei.test')->first();
        $inquiry = Inquiry::open()->first();
        $openBefore = Inquiry::open()->count();
        $this->travel(1)->minutes(); // damit „zuletzt erledigt“ eindeutig nach den Beispieldaten liegt

        $this->actingAs($kai)->patch("/anfragen/{$inquiry->id}/erledigt", ['note' => 'Angebot per Mail geschickt'])->assertRedirect();

        $inquiry->refresh();
        $this->assertSame('erledigt', $inquiry->status);
        $this->assertSame($kai->id, $inquiry->updated_by);
        $this->assertSame('Angebot per Mail geschickt', $inquiry->completion_note);
        $this->assertTrue($inquiry->activities()->where('text', 'Erledigt: Angebot per Mail geschickt')->exists());

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('counts.offen', $openBefore - 1)
            ->where('inquiries', fn ($rows) => ! collect($rows)->contains('id', $inquiry->id))
        );
        $this->get('/?filter=erledigt')->assertInertia(fn (Assert $page) => $page
            ->where('inquiries.0.id', $inquiry->id) // zuletzt erledigt steht oben
        );
    }

    public function test_note_is_required(): void
    {
        $inquiry = Inquiry::open()->first();
        $this->actingAs(User::first())->patch("/anfragen/{$inquiry->id}/erledigt", ['note' => ''])
            ->assertSessionHasErrors(['note' => 'Beschreibung fehlt.']);
        $this->assertNotSame('erledigt', $inquiry->fresh()->status);
    }

    public function test_guests_cannot_complete(): void
    {
        $this->patch('/anfragen/'.Inquiry::first()->id.'/erledigt')->assertRedirect('/login');
        $this->assertNotSame('erledigt', Inquiry::open()->first()->status);
    }
}
