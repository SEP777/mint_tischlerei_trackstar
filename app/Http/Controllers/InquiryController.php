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
            ->when($filter === 'geloescht',
                fn ($query) => $query->latest('deleted_at'),
                fn ($query) => $query->orderBy('due_date'))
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
            'statuses' => Inquiry::STATUSES,
        ]);
    }

    /** Formular „Neue Anfrage“. */
    public function create(Request $request)
    {
        // Die drei zuletzt verwendeten Bausteine dieses Benutzers zuerst, danach der Rest alphabetisch.
        $recent = $request->user()->usedTextTemplates()->orderByPivot('used_at', 'desc')->limit(3)->pluck('text');

        return Inertia::render('Inquiries/Create', [
            'channels' => Inquiry::CHANNELS,
            'recentTextTemplates' => $recent,
            'textTemplates' => TextTemplate::whereNotIn('text', $recent)->orderBy('text')->pluck('text'),
        ]);
    }

    /** Neue Anfrage speichern und im Verlauf festhalten, wer sie erfasst hat. */
    public function store(Request $request)
    {
        $data = $request->validate([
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

        $inquiry = Inquiry::create($data);
        $inquiry->activities()->create([
            'employee_id' => $request->user()->employee_id,
            'text' => 'Anfrage erfasst per '.Inquiry::CHANNELS[$inquiry->channel],
        ]);

        // Wurde ein Textbaustein unverändert übernommen, als „zuletzt verwendet“ merken.
        // shortcut: used_at ist sekundengenau – zwei Verwendungen in derselben Sekunde haben keine feste Reihenfolge.
        $template = TextTemplate::where('text', $inquiry->next_step)->first();
        if ($template) {
            $request->user()->usedTextTemplates()->syncWithoutDetaching([$template->id => ['used_at' => now()]]);
        }

        return redirect('/')->with('success', "Anfrage von {$inquiry->customer_name} gespeichert.");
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
}
