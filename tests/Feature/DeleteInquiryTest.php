<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DeleteInquiryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_delete_needs_a_reason_and_keeps_the_inquiry(): void
    {
        $inquiry = Inquiry::where('customer_name', 'Familie Kowalski')->firstOrFail();
        $sabine = User::where('email', 'sabine@tischlerei.test')->first();

        $this->actingAs($sabine)->delete("/anfragen/{$inquiry->id}", ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Begründung fehlt.']);
        $this->actingAs($sabine)->delete("/anfragen/{$inquiry->id}", ['reason' => 'x'])
            ->assertSessionHasErrors('reason');                 // zu kurz
        $this->assertNotSoftDeleted($inquiry);

        $this->actingAs($sabine)->delete("/anfragen/{$inquiry->id}", ['reason' => 'Doppelt erfasst'])
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted($inquiry);                     // noch in der Datenbank
        $inquiry = Inquiry::withTrashed()->find($inquiry->id);
        $this->assertSame($sabine->id, $inquiry->deleted_by);
        $this->assertSame('Doppelt erfasst', $inquiry->deletion_reason);
    }

    public function test_deleted_inquiries_leave_the_lists_and_show_up_under_deleted(): void
    {
        $inquiry = Inquiry::where('customer_name', 'Familie Kowalski')->firstOrFail();
        $sabine = User::where('email', 'sabine@tischlerei.test')->first();
        $this->actingAs($sabine)->delete("/anfragen/{$inquiry->id}", ['reason' => 'Kunde hat abgesagt']);

        $this->actingAs($sabine)->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('counts.offen', 8)
            ->where('counts.ueberfaellig', 1)
            ->where('inquiries', fn ($list) => collect($list)->doesntContain('id', $inquiry->id))
        );

        $this->actingAs($sabine)->get('/?filter=geloescht')->assertInertia(fn (Assert $page) => $page
            ->has('inquiries', 1)
            ->where('inquiries.0.customer_name', 'Familie Kowalski')
            ->where('inquiries.0.deletion_reason', 'Kunde hat abgesagt')
            ->where('inquiries.0.deleted_by_user.name', 'Sabine')
        );
    }

    public function test_guests_cannot_delete(): void
    {
        $inquiry = Inquiry::first();

        $this->delete("/anfragen/{$inquiry->id}", ['reason' => 'Doppelt erfasst'])->assertRedirect('/login');
        $this->assertNotSoftDeleted($inquiry);
    }
}
