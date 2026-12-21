<?php

namespace App\Http\Controllers\Academic;

use App\DataTables\AcademicSessionsDataTable;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Services\AcademicSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicSessionController extends Controller
{
    public function index(AcademicSessionsDataTable $table): View|JsonResponse
    {
        Gate::authorize('academic-sessions.view');

        return $table->render('academic.sessions.index');
    }

    public function create(): View
    {
        Gate::authorize('academic-sessions.create');

        return view('academic.sessions.form', ['session' => new AcademicSession]);
    }

    public function store(Request $request, AcademicSessionService $service): RedirectResponse
    {
        Gate::authorize('academic-sessions.create');
        $data = $this->validated($request);
        $this->assertNoOverlap($data);
        $activate = $request->boolean('is_active');
        $data['is_active'] = false;
        $session = AcademicSession::create($data);
        if ($activate) {
            $service->activate($session);
        }

        return redirect()->route('academic.sessions.index')->with('status', 'Academic session created.');
    }

    public function edit(AcademicSession $session): View
    {
        Gate::authorize('academic-sessions.update');

        return view('academic.sessions.form', compact('session'));
    }

    public function update(Request $request, AcademicSession $session, AcademicSessionService $service): RedirectResponse
    {
        Gate::authorize('academic-sessions.update');
        $data = $this->validated($request, $session);
        $this->assertNoOverlap($data, $session);
        $activate = $request->boolean('is_active');
        unset($data['is_active']);
        $session->update($data);
        if ($activate) {
            $service->activate($session);
        } elseif ($session->is_active) {
            $session->update(['is_active' => false]);
        }

        return redirect()->route('academic.sessions.index')->with('status', 'Academic session updated.');
    }

    public function destroy(AcademicSession $session): RedirectResponse
    {
        Gate::authorize('academic-sessions.delete');
        abort_if($session->is_active || $session->classSubjects()->exists() || $session->timetables()->exists(), 422, 'Deactivate and remove related academic records before deleting this session.');
        $session->delete();

        return back()->with('status', 'Academic session deleted.');
    }

    public function activate(AcademicSession $session, AcademicSessionService $service): RedirectResponse
    {
        Gate::authorize('academic-sessions.activate');
        $service->activate($session);

        return back()->with('status', 'Active academic session changed.');
    }

    private function validated(Request $request, ?AcademicSession $session = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:50', Rule::unique('academic_sessions', 'name')->ignore($session?->id)], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'description' => ['nullable', 'string', 'max:2000'], 'is_active' => ['sometimes', 'boolean']]);
    }

    private function assertNoOverlap(array $data, ?AcademicSession $session = null): void
    {
        abort_if(AcademicSession::query()->when($session, fn ($q) => $q->whereKeyNot($session->id))->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->exists(), 422, 'Academic session dates overlap an existing session.');
    }
}
