<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\TextTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TextTemplateAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->userWithRole('Inhaber'));
    }

    public function test_templates_can_be_created_changed_and_deleted(): void
    {
        $before = TextTemplate::count();
        $this->post('/admin/textbausteine', ['text' => 'Termin in der Werkstatt']);
        $template = TextTemplate::where('text', 'Termin in der Werkstatt')->firstOrFail();

        $this->put("/admin/textbausteine/{$template->id}", ['text' => 'Termin in der Werkstatt vereinbaren']);
        $this->assertSame('Termin in der Werkstatt vereinbaren', $template->fresh()->text);

        $this->delete("/admin/textbausteine/{$template->id}");
        $this->assertSame($before, TextTemplate::count());
    }

    public function test_empty_text_is_rejected(): void
    {
        $before = TextTemplate::count();
        $this->post('/admin/textbausteine', ['text' => ''])->assertSessionHasErrors('text');
        $this->assertSame($before, TextTemplate::count());
    }

    public function test_seeder_does_not_duplicate_templates_on_restart(): void
    {
        $this->seed();
        $this->seed(); // wie ein zweiter Container-Start

        $this->assertSame(8, TextTemplate::count());
    }

    public function test_only_the_owner_may_manage_templates(): void
    {
        $template = TextTemplate::create(['text' => 'Zurückrufen']);
        $this->actingAs($this->userWithRole('Monteur'));

        $this->get('/admin/textbausteine')->assertForbidden();
        $this->post('/admin/textbausteine', ['text' => 'Neu'])->assertForbidden();
        $this->put("/admin/textbausteine/{$template->id}", ['text' => 'Geändert'])->assertForbidden();
        $this->delete("/admin/textbausteine/{$template->id}")->assertForbidden();

        $this->assertSame('Zurückrufen', $template->fresh()->text);
        $this->assertDatabaseMissing('text_templates', ['text' => 'Neu']);
    }

    public function test_admin_button_is_only_offered_to_the_owner(): void
    {
        $this->actingAs($this->userWithRole('Büro'))->get('/')
            ->assertInertia(fn ($page) => $page->where('canManageTextTemplates', false));

        $this->actingAs($this->userWithRole('Inhaber'))->get('/')
            ->assertInertia(fn ($page) => $page->where('canManageTextTemplates', true));
    }

    private function userWithRole(string $role): User
    {
        $employee = Employee::create(['name' => "Test {$role}", 'role' => $role]);

        return User::factory()->create(['employee_id' => $employee->id]);
    }
}
