<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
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
}
