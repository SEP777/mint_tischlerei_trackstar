<?php

namespace App\Http\Controllers;

use App\Models\TextTemplate;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Adminbereich: Textbausteine anlegen, ändern, löschen. */
class TextTemplateController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/TextTemplates', [
            'templates' => TextTemplate::orderBy('text')->get(),
        ]);
    }

    public function store(Request $request)
    {
        TextTemplate::create($this->validated($request));

        return back()->with('success', 'Textbaustein angelegt.');
    }

    public function update(Request $request, TextTemplate $textTemplate)
    {
        $textTemplate->update($this->validated($request));

        return back()->with('success', 'Textbaustein gespeichert.');
    }

    public function destroy(TextTemplate $textTemplate)
    {
        $textTemplate->delete();

        return back()->with('success', 'Textbaustein gelöscht.');
    }

    private function validated(Request $request): array
    {
        return $request->validate(['text' => 'required|string|max:255']);
    }
}
