<?php

namespace Tests\Feature;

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
        $this->actingAs(User::factory()->create());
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
}
