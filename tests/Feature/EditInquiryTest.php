<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EditInquiryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_changes_are_saved_with_who_and_when(): void
    {
        $thomas = User::where('email', 'thomas@tischlerei.test')->first();
        $inquiry = Inquiry::first();
        $this->travel(5)->minutes();

        $this->actingAs($thomas)->put("/anfragen/{$inquiry->id}", [
            'channel' => 'telefon',
            'customer_name' => 'Neuer Name',
            'subject' => 'Neues Anliegen',
            'employee_id' => $thomas->employee_id,
            'next_step' => 'Angebot schreiben',
            'due_date' => now()->addDays(2)->toDateString(),
        ])->assertRedirect('/');

        $inquiry->refresh();
        $this->assertSame('Neuer Name', $inquiry->customer_name);
        $this->assertSame($thomas->id, $inquiry->updated_by);
        $this->assertTrue($inquiry->updated_at->isSameMinute(now()));
        $this->assertSame('Anfrage geändert', $inquiry->activities()->first()->text);

        // Das Formular zeigt, wer zuletzt geändert hat.
        $this->get("/anfragen/{$inquiry->id}/bearbeiten")->assertInertia(fn (Assert $page) => $page
            ->component('Inquiries/Create')
            ->where('inquiry.customer_name', 'Neuer Name')
            ->where('inquiry.updated_by_user.name', 'Thomas')
        );
    }

    public function test_same_validation_as_when_creating(): void
    {
        $this->actingAs(User::first())
            ->put('/anfragen/'.Inquiry::first()->id, ['customer_name' => ''])
            ->assertSessionHasErrors(['customer_name', 'subject', 'next_step', 'due_date']);
    }

    public function test_new_inquiry_records_creator_as_last_editor(): void
    {
        $sabine = User::where('email', 'sabine@tischlerei.test')->first();
        $this->actingAs($sabine)->post('/anfragen', [
            'channel' => 'email', 'customer_name' => 'X', 'subject' => 'Y',
            'next_step' => 'Zurückrufen', 'due_date' => now()->toDateString(),
        ]);

        $this->assertSame($sabine->id, Inquiry::latest('id')->first()->updated_by);
    }
}
