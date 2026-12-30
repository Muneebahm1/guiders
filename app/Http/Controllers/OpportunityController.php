<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Opportunity;
use App\Models\OpportunitySession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OpportunityController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,processing_team')->only(['create', 'store', 'update', 'destroy', 'storeSession', 'destroySession', 'uploadFee']);
    }

    public function index(Request $request)
    {
        $term = $request->query('q', '');

        $opportunities = Opportunity::with('sessions')
            ->when($term, function ($query) use ($term) {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('country', 'like', "%{$term}%")
                        ->orWhere('requirements', 'like', "%{$term}%");
                });
            })
            ->orderBy('deadline')
            ->get();

        if ($request->ajax()) {
            return view('opportunities._rows', compact('opportunities'));
        }

        return view('opportunities.index', compact('opportunities', 'term'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:study_abroad,research_publication'],
            'deadline' => ['required', 'date'],
            'requirements' => ['nullable', 'string'],
            'official_link' => ['nullable', 'string', 'max:255'],
            'application_link' => ['nullable', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:3'],
            'guidance' => ['nullable', 'string'],
            'sessions' => ['nullable', 'array'],
            'sessions.*.session_name' => ['nullable', 'string', 'max:255', 'required_with:sessions.*.university,sessions.*.country,sessions.*.deadline'],
            'sessions.*.university' => ['nullable', 'string', 'max:255'],
            'sessions.*.country' => ['nullable', 'string', 'max:255'],
            'sessions.*.deadline' => ['nullable', 'date'],
        ]);

        $sessions = collect($data['sessions'] ?? [])
            ->filter(fn ($row) => filled($row['session_name'] ?? null))
            ->map(fn ($row) => [
                'session_name' => $row['session_name'],
                'university' => $row['university'] ?? null,
                'country' => $row['country'] ?? null,
                'deadline' => $row['deadline'] ?? null,
            ])
            ->values();

        unset($data['sessions']);

        $opportunity = DB::transaction(function () use ($data, $sessions) {
            $opportunity = Opportunity::create($data);
            $opportunity->sessions()->createMany($sessions->all());

            return $opportunity;
        });

        ActivityLog::record('opportunity.created', "Added opportunity \"{$data['name']}\"");

        if ($sessions->isNotEmpty()) {
            ActivityLog::record('opportunity_session.created', "Added {$sessions->count()} session(s) to opportunity \"{$opportunity->name}\"");
        }

        return redirect()->route('opportunities.index')->with('status', 'Opportunity added.');
    }

    public function update(Request $request, Opportunity $opportunity)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:study_abroad,research_publication'],
            'deadline' => ['required', 'date'],
            'requirements' => ['nullable', 'string'],
            'official_link' => ['nullable', 'string', 'max:255'],
            'application_link' => ['nullable', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:3'],
            'guidance' => ['nullable', 'string'],
        ]);

        $opportunity->update($data);

        ActivityLog::record('opportunity.updated', "Updated opportunity \"{$opportunity->name}\"");

        return redirect()->route('opportunities.index')->with('status', 'Opportunity updated.');
    }

    public function destroy(Opportunity $opportunity)
    {
        if ($opportunity->papers()->exists()) {
            return redirect()->route('opportunities.index')
                ->with('error', "\"{$opportunity->name}\" has linked student papers and cannot be deleted. Reassign or remove those papers first.");
        }

        // Deleting would leave these applications with "No program assigned yet".
        $applicationCount = \App\Models\Application::where('opportunity_id', $opportunity->id)->count();
        if ($applicationCount > 0) {
            return redirect()->route('opportunities.index')
                ->with('error', "\"{$opportunity->name}\" is used by {$applicationCount} student application(s), including rejected ones, and cannot be deleted.");
        }

        $name = $opportunity->name;

        if ($opportunity->fee_file_path) {
            Storage::disk('public')->delete($opportunity->fee_file_path);
        }

        $opportunity->delete();

        ActivityLog::record('opportunity.deleted', "Deleted opportunity \"{$name}\"");

        return redirect()->route('opportunities.index')->with('status', 'Opportunity deleted.');
    }

    public function uploadFee(Request $request, Opportunity $opportunity)
    {
        $request->validate([
            'fee_file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg', 'max:10240'], // 10MB
        ]);

        $file = $request->file('fee_file');

        if ($opportunity->fee_file_path) {
            Storage::disk('public')->delete($opportunity->fee_file_path);
        }

        $path = $file->storeAs('opportunity_fees', time().'_'.$file->getClientOriginalName(), 'public');

        $opportunity->update([
            'fee_file_name' => $file->getClientOriginalName(),
            'fee_file_path' => $path,
        ]);

        ActivityLog::record('opportunity.fee_file_uploaded', "Uploaded fee file for \"{$opportunity->name}\"");

        return redirect()->route('opportunities.index')->with('status', 'Fee file uploaded.');
    }

    public function downloadFee(Opportunity $opportunity)
    {
        abort_unless($opportunity->fee_file_path && Storage::disk('public')->exists($opportunity->fee_file_path), 404);

        return Storage::disk('public')->download($opportunity->fee_file_path, $opportunity->fee_file_name);
    }

    public function storeSession(Request $request, Opportunity $opportunity)
    {
        $data = $request->validate([
            'session_name' => ['required', 'string', 'max:255'],
            'university' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'deadline' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        $opportunity->sessions()->create($data);

        ActivityLog::record('opportunity_session.created', "Added session \"{$data['session_name']}\" to opportunity \"{$opportunity->name}\"");

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Session added.']);
        }

        return redirect()->route('opportunities.index')->with('status', 'Session added.');
    }

    public function destroySession(OpportunitySession $session)
    {
        $sessionName = $session->session_name;
        $opportunityName = $session->opportunity->name;
        $session->delete();

        ActivityLog::record('opportunity_session.deleted', "Deleted session \"{$sessionName}\" from opportunity \"{$opportunityName}\"");

        return redirect()->route('opportunities.index')->with('status', 'Session deleted.');
    }
}
