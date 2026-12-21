<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\TextTemplate;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class InquiryController extends Controller
{
    /** Übersicht mit Filter-Reitern und Suche. */
    public function index(Request $request)
    {
        $me = $request->user()->employee_id;
        $filter = $request->query('filter', 'offen');
        $search = $request->query('suche');

        $inquiries = Inquiry::with('employee', 'deletedByUser:id,name')
            ->when($filter === 'geloescht', fn ($query) => $query->onlyTrashed())
            ->when($filter === 'erledigt', fn ($query) => $query->where('status', 'erledigt'))
            ->when(! in_array($filter, ['erledigt', 'geloescht']), fn ($query) => $query->open())
            ->when($filter === 'meine', fn ($query) => $query->assignedTo($me))
            ->when($filter === 'ueberfaellig', fn ($query) => $query->overdue())
            ->when($filter === 'niemand', fn ($query) => $query->whereNull('employee_id'))
            ->when($search, fn ($query) => $query->search($search))
            ->when($filter === 'geloescht', fn ($query) => $query->latest('deleted_at'))
            ->when($filter === 'erledigt', fn ($query) => $query->latest('updated_at')) // zuletzt erledigt zuerst
            ->orderBy('due_date')
            ->get();

        return Inertia::render('Inquiries/Index', [
            'inquiries' => $inquiries,
            'filter' => $filter,
            'search' => $search,
            'counts' => [
                'offen' => Inquiry::open()->count(),
                'meine' => Inquiry::open()->assignedTo($me)->count(),
                'ueberfaellig' => Inquiry::overdue()->count(),
                'niemand' => Inquiry::open()->whereNull('employee_id')->count(),
            ],
            'channels' => Inquiry::CHANNELS,
        ]);
    }

    /** Formular „Neue Anfrage“. */
    public function create(Request $request)
    {
        return Inertia::render('Inquiries/Create', $this->formProps($request));
    }

    /** Neue Anfrage speichern und im Verlauf festhalten, wer sie erfasst hat. */
    public function store(Request $request)
    {
        $inquiry = new Inquiry($this->validated($request));
        $inquiry->updated_by = $request->user()->id;
        $inquiry->save();
        $inquiry->activities()->create([
            'employee_id' => $request->user()->employee_id,
            'text' => 'Anfrage erfasst per '.Inquiry::CHANNELS[$inquiry->channel],
        ]);
        $this->rememberTextTemplate($request, $inquiry->next_step);

        return redirect('/')->with('success', "Anfrage von {$inquiry->customer_name} gespeichert.");
    }

    /** Dasselbe Formular, mit den Daten der Anfrage gefüllt. */
    public function edit(Request $request, Inquiry $inquiry)
    {
        return Inertia::render('Inquiries/Create', [
            ...$this->formProps($request),
            'inquiry' => $inquiry->load('updatedByUser:id,name'),
        ]);
    }

    /** Änderungen speichern; festgehalten wird, wer zuletzt geändert hat (Zeit: updated_at). */
    public function update(Request $request, Inquiry $inquiry)
    {
        $inquiry->fill($this->validated($request));
        $inquiry->updated_by = $request->user()->id;
        $inquiry->save();
        $inquiry->activities()->create([
            'employee_id' => $request->user()->employee_id,
            'text' => 'Anfrage geändert',
        ]);
        $this->rememberTextTemplate($request, $inquiry->next_step);

        return redirect('/')->with('success', "Anfrage von {$inquiry->customer_name} geändert.");
    }

    /** Als erledigt markieren, mit Notiz was gemacht wurde: landet unter „Vergangene Aufträge“. */
    public function complete(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate(['note' => 'required|string|min:3|max:1000']);

        $inquiry->status = 'erledigt';
        $inquiry->completion_note = $data['note'];
        $inquiry->updated_by = $request->user()->id;
        $inquiry->save();
        $inquiry->activities()->create([
            'employee_id' => $request->user()->employee_id,
            'text' => 'Erledigt: '.$data['note'],
        ]);

        return back()->with('success', "Anfrage von {$inquiry->customer_name} erledigt.");
    }

    /** Anfrage löschen: nur mit Begründung, festgehalten wird wer gelöscht hat. */
    public function destroy(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate(['reason' => 'required|string|min:5|max:1000']);

        DB::transaction(function () use ($inquiry, $data, $request) {
            $inquiry->deleted_by = $request->user()->id;
            $inquiry->deletion_reason = $data['reason'];
            $inquiry->save();
            $inquiry->delete(); // setzt deleted_at (SoftDeletes)
        });

        return back()->with('success', "Anfrage von {$inquiry->customer_name} gelöscht.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'channel' => ['required', Rule::in(array_keys(Inquiry::CHANNELS))],
            'customer_name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'employee_id' => 'nullable|exists:employees,id', // leer = „noch offen“
            'next_step' => 'required|string|max:255',
            'due_date' => 'required|date',
        ]);
    }

    private function formProps(Request $request): array
    {
        // Die drei zuletzt verwendeten Bausteine dieses Benutzers zuerst, danach der Rest alphabetisch.
        $recent = $request->user()->usedTextTemplates()->orderByPivot('used_at', 'desc')->limit(3)->pluck('text');

        return [
            'channels' => Inquiry::CHANNELS,
            'recentTextTemplates' => $recent,
            'textTemplates' => TextTemplate::whereNotIn('text', $recent)->orderBy('text')->pluck('text'),
        ];
    }

    /** Wurde ein Textbaustein unverändert übernommen, als „zuletzt verwendet“ merken. */
    private function rememberTextTemplate(Request $request, string $nextStep): void
    {
        // shortcut: used_at ist sekundengenau – zwei Verwendungen in derselben Sekunde haben keine feste Reihenfolge.
        $template = TextTemplate::where('text', $nextStep)->first();
        if ($template) {
            $request->user()->usedTextTemplates()->syncWithoutDetaching([$template->id => ['used_at' => now()]]);
        }
    }
}
