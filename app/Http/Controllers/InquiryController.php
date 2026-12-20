<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\TextTemplate;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InquiryController extends Controller
{
    /** Übersicht mit Filter-Reitern und Suche. */
    public function index(Request $request)
    {
        $me = $request->session()->get('employee_id');
        $filter = $request->query('filter', 'offen');
        $search = $request->query('suche');

        $inquiries = Inquiry::with('employee')
            ->when($filter === 'erledigt',
                fn ($query) => $query->where('status', 'erledigt'),
                fn ($query) => $query->open())
            ->when($filter === 'meine', fn ($query) => $query->assignedTo($me))
            ->when($filter === 'ueberfaellig', fn ($query) => $query->overdue())
            ->when($filter === 'niemand', fn ($query) => $query->whereNull('employee_id'))
            ->when($search, fn ($query) => $query->search($search))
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
            'statuses' => Inquiry::STATUSES,
        ]);
    }

    /** Formular „Neue Anfrage“. */
    public function create()
    {
        return Inertia::render('Inquiries/Create', [
            'channels' => Inquiry::CHANNELS,
            'textTemplates' => TextTemplate::orderBy('text')->pluck('text'),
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
            'employee_id' => $request->session()->get('employee_id'),
            'text' => 'Anfrage erfasst per '.Inquiry::CHANNELS[$inquiry->channel],
        ]);

        return redirect('/')->with('success', "Anfrage von {$inquiry->customer_name} gespeichert.");
    }
}
