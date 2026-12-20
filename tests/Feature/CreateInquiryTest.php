<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CreateInquiryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sabine = User::where('email', 'sabine@tischlerei.test')->first();
        $this->actingAs($this->sabine);
    }

    private User $sabine;

    public function test_form_offers_the_text_templates(): void
    {
        $this->get('/anfragen/neu')->assertInertia(fn (Assert $page) => $page
            ->component('Inquiries/Create')
            ->where('textTemplates', fn ($texts) => collect($texts)->contains('Angebot schreiben'))
        );
    }

    public function test_inquiry_is_saved_with_free_text_and_logged(): void
    {
        $this->post('/anfragen', [
            'channel' => 'whatsapp',
            'customer_name' => 'Familie Test',
            'subject' => 'Regal',
            'employee_id' => '',                       // „Noch offen“
            'next_step' => 'Eigener Freitext statt Baustein',
            'due_date' => today()->toDateString(),
        ])->assertRedirect('/');

        $inquiry = Inquiry::where('customer_name', 'Familie Test')->firstOrFail();
        $this->assertNull($inquiry->employee_id);
        $this->assertSame('neu', $inquiry->fresh()->status);
        $this->assertSame('Eigener Freitext statt Baustein', $inquiry->next_step);
        $this->assertSame('Anfrage erfasst per WhatsApp', $inquiry->activities->first()->text);
        $this->assertSame($this->sabine->employee_id, $inquiry->activities->first()->employee_id);
    }

    public function test_required_fields_and_valid_channel_are_enforced(): void
    {
        $this->post('/anfragen', ['channel' => 'brieftaube'])
            ->assertSessionHasErrors(['channel', 'customer_name', 'subject', 'next_step', 'due_date']);

        $this->assertSame(10, Inquiry::count()); // nichts gespeichert
    }

    public function test_error_messages_are_german(): void
    {
        $this->post('/anfragen', [])
            ->assertSessionHasErrors(['customer_name' => 'Name fehlt.']);
    }
}
