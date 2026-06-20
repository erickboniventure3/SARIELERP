<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Models\HRM\Employee;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectBudgetLine;
use App\Models\ProjectDeliverable;
use App\Models\ProjectDocument;
use App\Models\ProjectDonor;
use App\Models\ProjectIndicator;
use App\Models\ProjectReport;
use App\Models\ProjectRisk;
use App\Models\ProjectWorkPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectModulePageController extends Controller
{
    use ResolvesOrganization;

    public function __invoke(Request $request): View
    {
        $organizationId = $this->organizationId($request);
        $sections = $this->sections();
        $requestedSection = $request->string('section', 'dashboard')->toString();
        $section = array_key_exists($requestedSection, $sections) ? $requestedSection : 'dashboard';
        $realProjectNames = $this->projectNames($organizationId);
        $projects = $this->projects($organizationId, $realProjectNames);
        $donors = $this->donors($organizationId);
        $budgets = $this->budgets($organizationId);
        $workPlans = $this->workPlans($organizationId);
        $activities = $this->activities($organizationId);
        $risks = $this->risksAndIssues($organizationId);
        $deliverables = $this->deliverables($organizationId);
        $documents = $this->documents($organizationId);
        $indicators = $this->indicators($organizationId);
        $timesheetSummary = $this->timesheetSummary($organizationId);
        $advanceSummary = $this->advanceSummary($organizationId);
        $teamMembers = $this->teamMembers($organizationId);
        $employeeOptions = $this->employeeOptions($organizationId);
        $financialReports = $this->financialReports($budgets, $advanceSummary);
        $projectReports = $this->projectReports($organizationId);

        return view('projects.index', [
            'section' => $section,
            'sections' => $sections,
            'projects' => $projects,
            'donors' => $donors,
            'budgets' => $budgets,
            'workPlans' => $workPlans,
            'activities' => $activities,
            'teamMembers' => $teamMembers,
            'employeeOptions' => $employeeOptions,
            'timesheetSummary' => $timesheetSummary,
            'risks' => $risks,
            'deliverables' => $deliverables,
            'documents' => $documents,
            'indicators' => $indicators,
            'financialReports' => $financialReports,
            'projectReports' => $projectReports,
            'advanceSummary' => $advanceSummary,
            'metrics' => [
                'activeProjects' => $projects->where('status', 'Active')->count(),
                'donors' => $donors->count(),
                'totalBudget' => $projects->sum('budget'),
                'spent' => $projects->sum('spent'),
                'openRisks' => $risks->whereIn('status', ['Open', 'Monitoring'])->count(),
                'deliverablesDue' => $deliverables->whereIn('status', ['Due Soon', 'In Progress'])->count(),
                'timesheetHours' => $timesheetSummary->sum('hours'),
            ],
        ]);
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $validated = $request->validate($this->projectRules($organizationId));

        Project::create($this->normalizeProjectPayload($validated, $organizationId));

        return redirect()
            ->route('projects.index', ['section' => 'projects'])
            ->with('status', 'Project added successfully.');
    }

    public function updateProject(Request $request, Project $project): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $project->organization_id !== $organizationId, 404);

        $validated = $request->validate($this->projectRules($organizationId, $project));
        $project->update($this->normalizeProjectPayload($validated, $organizationId));

        return redirect()
            ->route('projects.index', ['section' => 'projects'])
            ->with('status', 'Project updated successfully.');
    }

    public function destroyProject(Request $request, Project $project): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $project->organization_id !== $organizationId, 404);

        $project->delete();

        return redirect()
            ->route('projects.index', ['section' => 'projects'])
            ->with('status', 'Project deleted successfully.');
    }

    public function storeActivity(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $validated = $request->validate($this->activityRules($organizationId, $request));

        ProjectActivity::create($this->normalizeActivityPayload($validated, $organizationId));

        return redirect()
            ->route('projects.index', ['section' => 'activities'])
            ->with('status', 'Activity added successfully.');
    }

    public function updateActivity(Request $request, ProjectActivity $activity): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $activity->organization_id !== $organizationId, 404);

        $validated = $request->validate($this->activityRules($organizationId, $request, $activity));
        $activity->update($this->normalizeActivityPayload($validated, $organizationId));

        return redirect()
            ->route('projects.index', ['section' => 'activities'])
            ->with('status', 'Activity updated successfully.');
    }

    public function destroyActivity(Request $request, ProjectActivity $activity): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $activity->organization_id !== $organizationId, 404);

        $activity->delete();

        return redirect()
            ->route('projects.index', ['section' => 'activities'])
            ->with('status', 'Activity deleted successfully.');
    }

    public function storeDonor(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        ProjectDonor::create($this->normalizeDonorPayload(
            $request->validate($this->donorRules($organizationId)),
            $organizationId
        ));

        return redirect()
            ->route('projects.index', ['section' => 'donors'])
            ->with('status', 'Donor added successfully.');
    }

    public function updateDonor(Request $request, ProjectDonor $donor): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $donor->organization_id !== $organizationId, 404);

        $donor->update($this->normalizeDonorPayload(
            $request->validate($this->donorRules($organizationId, $donor)),
            $organizationId
        ));

        return redirect()
            ->route('projects.index', ['section' => 'donors'])
            ->with('status', 'Donor updated successfully.');
    }

    public function destroyDonor(Request $request, ProjectDonor $donor): RedirectResponse
    {
        abort_if((int) $donor->organization_id !== $this->organizationId($request), 404);

        $donor->delete();

        return redirect()
            ->route('projects.index', ['section' => 'donors'])
            ->with('status', 'Donor deleted successfully.');
    }

    public function storeBudgetLine(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        ProjectBudgetLine::create($this->normalizeBudgetLinePayload(
            $request->validate($this->budgetLineRules($organizationId, $request)),
            $organizationId
        ));

        return redirect()
            ->route('projects.index', ['section' => 'budgets'])
            ->with('status', 'Budget line added successfully.');
    }

    public function updateBudgetLine(Request $request, ProjectBudgetLine $budgetLine): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $budgetLine->organization_id !== $organizationId, 404);

        $budgetLine->update($this->normalizeBudgetLinePayload(
            $request->validate($this->budgetLineRules($organizationId, $request, $budgetLine)),
            $organizationId
        ));

        return redirect()
            ->route('projects.index', ['section' => 'budgets'])
            ->with('status', 'Budget line updated successfully.');
    }

    public function destroyBudgetLine(Request $request, ProjectBudgetLine $budgetLine): RedirectResponse
    {
        abort_if((int) $budgetLine->organization_id !== $this->organizationId($request), 404);

        $budgetLine->delete();

        return redirect()
            ->route('projects.index', ['section' => 'budgets'])
            ->with('status', 'Budget line deleted successfully.');
    }

    public function storeWorkPlan(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        ProjectWorkPlan::create($this->normalizeWorkPlanPayload(
            $request->validate($this->workPlanRules($organizationId, $request)),
            $organizationId
        ));

        return redirect()
            ->route('projects.index', ['section' => 'work-plans'])
            ->with('status', 'Work plan added successfully.');
    }

    public function updateWorkPlan(Request $request, ProjectWorkPlan $workPlan): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $workPlan->organization_id !== $organizationId, 404);

        $workPlan->update($this->normalizeWorkPlanPayload(
            $request->validate($this->workPlanRules($organizationId, $request, $workPlan)),
            $organizationId
        ));

        return redirect()
            ->route('projects.index', ['section' => 'work-plans'])
            ->with('status', 'Work plan updated successfully.');
    }

    public function destroyWorkPlan(Request $request, ProjectWorkPlan $workPlan): RedirectResponse
    {
        abort_if((int) $workPlan->organization_id !== $this->organizationId($request), 404);

        $workPlan->delete();

        return redirect()
            ->route('projects.index', ['section' => 'work-plans'])
            ->with('status', 'Work plan deleted successfully.');
    }

    public function storeRisk(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        ProjectRisk::create($this->normalizeProjectChildPayload(
            $request->validate($this->riskRules($organizationId)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'risks-issues'])->with('status', 'Risk / issue added successfully.');
    }

    public function updateRisk(Request $request, ProjectRisk $risk): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $risk->organization_id !== $organizationId, 404);

        $risk->update($this->normalizeProjectChildPayload(
            $request->validate($this->riskRules($organizationId)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'risks-issues'])->with('status', 'Risk / issue updated successfully.');
    }

    public function destroyRisk(Request $request, ProjectRisk $risk): RedirectResponse
    {
        abort_if((int) $risk->organization_id !== $this->organizationId($request), 404);

        $risk->delete();

        return redirect()->route('projects.index', ['section' => 'risks-issues'])->with('status', 'Risk / issue deleted successfully.');
    }

    public function storeDeliverable(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        ProjectDeliverable::create($this->normalizeProjectChildPayload(
            $request->validate($this->deliverableRules($organizationId)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'deliverables'])->with('status', 'Deliverable added successfully.');
    }

    public function updateDeliverable(Request $request, ProjectDeliverable $deliverable): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $deliverable->organization_id !== $organizationId, 404);

        $deliverable->update($this->normalizeProjectChildPayload(
            $request->validate($this->deliverableRules($organizationId)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'deliverables'])->with('status', 'Deliverable updated successfully.');
    }

    public function destroyDeliverable(Request $request, ProjectDeliverable $deliverable): RedirectResponse
    {
        abort_if((int) $deliverable->organization_id !== $this->organizationId($request), 404);

        $deliverable->delete();

        return redirect()->route('projects.index', ['section' => 'deliverables'])->with('status', 'Deliverable deleted successfully.');
    }

    public function storeDocument(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        $validated = $request->validate($this->documentRules($organizationId));

        ProjectDocument::create($this->normalizeDocumentPayload($validated, $organizationId, $request));

        return redirect()->route('projects.index', ['section' => 'documents'])->with('status', 'Project document added successfully.');
    }

    public function updateDocument(Request $request, ProjectDocument $document): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $document->organization_id !== $organizationId, 404);

        $validated = $request->validate($this->documentRules($organizationId, false));
        $payload = $this->normalizeDocumentPayload($validated, $organizationId, $request, $document);

        if ($request->hasFile('document_file') && $document->file_path) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->update($payload);

        return redirect()->route('projects.index', ['section' => 'documents'])->with('status', 'Project document updated successfully.');
    }

    public function destroyDocument(Request $request, ProjectDocument $document): RedirectResponse
    {
        abort_if((int) $document->organization_id !== $this->organizationId($request), 404);

        if ($document->file_path) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();

        return redirect()->route('projects.index', ['section' => 'documents'])->with('status', 'Project document deleted successfully.');
    }

    public function downloadDocument(Request $request, ProjectDocument $document): StreamedResponse
    {
        abort_if((int) $document->organization_id !== $this->organizationId($request), 404);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_filename ?: $document->title);
    }

    public function storeProjectReport(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        ProjectReport::create($this->normalizeReportPayload(
            $request->validate($this->projectReportRules($organizationId)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'project-reports'])->with('status', 'Project report added successfully.');
    }

    public function updateProjectReport(Request $request, ProjectReport $report): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $report->organization_id !== $organizationId, 404);

        $report->update($this->normalizeReportPayload(
            $request->validate($this->projectReportRules($organizationId)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'project-reports'])->with('status', 'Project report updated successfully.');
    }

    public function destroyProjectReport(Request $request, ProjectReport $report): RedirectResponse
    {
        abort_if((int) $report->organization_id !== $this->organizationId($request), 404);

        $report->delete();

        return redirect()->route('projects.index', ['section' => 'project-reports'])->with('status', 'Project report deleted successfully.');
    }

    public function storeIndicator(Request $request): RedirectResponse
    {
        $organizationId = $this->organizationId($request);

        ProjectIndicator::create($this->normalizeIndicatorPayload(
            $request->validate($this->indicatorRules($organizationId, $request)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'indicators'])->with('status', 'Indicator added successfully.');
    }

    public function updateIndicator(Request $request, ProjectIndicator $indicator): RedirectResponse
    {
        $organizationId = $this->organizationId($request);
        abort_if((int) $indicator->organization_id !== $organizationId, 404);

        $indicator->update($this->normalizeIndicatorPayload(
            $request->validate($this->indicatorRules($organizationId, $request, $indicator)),
            $organizationId
        ));

        return redirect()->route('projects.index', ['section' => 'indicators'])->with('status', 'Indicator updated successfully.');
    }

    public function destroyIndicator(Request $request, ProjectIndicator $indicator): RedirectResponse
    {
        abort_if((int) $indicator->organization_id !== $this->organizationId($request), 404);

        $indicator->delete();

        return redirect()->route('projects.index', ['section' => 'indicators'])->with('status', 'Indicator deleted successfully.');
    }

    private function sections(): array
    {
        return [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'fas fa-chart-pie'],
            'projects' => ['label' => 'Projects', 'icon' => 'fas fa-project-diagram'],
            'donors' => ['label' => 'Donors', 'icon' => 'fas fa-handshake'],
            'budgets' => ['label' => 'Budgets', 'icon' => 'fas fa-wallet'],
            'work-plans' => ['label' => 'Work Plans', 'icon' => 'fas fa-calendar-alt'],
            'activities' => ['label' => 'Activities', 'icon' => 'fas fa-tasks'],
            'team-members' => ['label' => 'Team Members', 'icon' => 'fas fa-users'],
            'timesheets' => ['label' => 'Timesheets', 'icon' => 'fas fa-clock'],
            'risks-issues' => ['label' => 'Risks & Issues', 'icon' => 'fas fa-exclamation-triangle'],
            'deliverables' => ['label' => 'Deliverables', 'icon' => 'fas fa-clipboard-check'],
            'documents' => ['label' => 'Documents', 'icon' => 'fas fa-folder-open'],
            'indicators' => ['label' => 'Indicators (M&E)', 'icon' => 'fas fa-bullseye'],
            'financial-reports' => ['label' => 'Financial Reports', 'icon' => 'fas fa-chart-line'],
            'project-reports' => ['label' => 'Project Reports', 'icon' => 'fas fa-file-alt'],
        ];
    }

    private function projectNames(int $organizationId): Collection
    {
        $names = collect();

        if (Schema::hasTable('projects')) {
            $names = $names->merge(
                Project::query()
                    ->forOrganization($organizationId)
                    ->pluck('name')
            );
        }

        if (Schema::hasTable('timesheet_entries') && Schema::hasTable('timesheets')) {
            $names = $names->merge(
                DB::table('timesheet_entries')
                    ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                    ->where('timesheets.organization_id', $organizationId)
                    ->whereNotNull('timesheet_entries.project')
                    ->where('timesheet_entries.project', '<>', '')
                    ->pluck('timesheet_entries.project')
            );
        }

        if (Schema::hasTable('advance_requests')) {
            $names = $names->merge(
                DB::table('advance_requests')
                    ->where('organization_id', $organizationId)
                    ->whereNotNull('project')
                    ->where('project', '<>', '')
                    ->pluck('project')
            );
        }

        return $names
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => strtolower($name))
            ->values();
    }

    private function projects(int $organizationId, Collection $realProjectNames): Collection
    {
        if (Schema::hasTable('projects')) {
            $storedProjects = Project::query()
                ->forOrganization($organizationId)
                ->with('manager')
                ->orderBy('code')
                ->get()
                ->map(fn (Project $project) => [
                    'id' => $project->id,
                    'manager_employee_id' => $project->manager_employee_id,
                    'code' => $project->code,
                    'name' => $project->name,
                    'donor' => $project->donor ?? 'To be assigned',
                    'manager' => $project->manager?->full_name ?? 'Project Lead',
                    'status' => $project->status,
                    'start_date' => $project->start_date?->toDateString() ?? now()->startOfYear()->toDateString(),
                    'end_date' => $project->end_date?->toDateString() ?? now()->endOfYear()->toDateString(),
                    'budget' => (float) $project->budget,
                    'spent' => (float) $project->spent,
                    'progress' => (int) $project->progress,
                    'description' => $project->description,
                ]);

            if ($storedProjects->isNotEmpty()) {
                return $storedProjects;
            }
        }

        $projects = collect([
            [
                'id' => null,
                'manager_employee_id' => null,
                'code' => 'PRJ-001',
                'name' => 'Community Outreach Project',
                'donor' => 'European Union',
                'manager' => 'John Mwinyi',
                'status' => 'Active',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'budget' => 185000000,
                'spent' => 96250000,
                'progress' => 58,
                'description' => null,
            ],
            [
                'id' => null,
                'manager_employee_id' => null,
                'code' => 'PRJ-002',
                'name' => 'Girls Education Project',
                'donor' => 'UNICEF',
                'manager' => 'Asha Mtemi',
                'status' => 'Active',
                'start_date' => '2026-02-01',
                'end_date' => '2027-01-31',
                'budget' => 245000000,
                'spent' => 118700000,
                'progress' => 44,
                'description' => null,
            ],
            [
                'id' => null,
                'manager_employee_id' => null,
                'code' => 'PRJ-003',
                'name' => 'Health Systems Project',
                'donor' => 'Global Fund',
                'manager' => 'Peter Komba',
                'status' => 'Active',
                'start_date' => '2026-03-15',
                'end_date' => '2026-11-30',
                'budget' => 132000000,
                'spent' => 69300000,
                'progress' => 61,
                'description' => null,
            ],
            [
                'id' => null,
                'manager_employee_id' => null,
                'code' => 'PRJ-004',
                'name' => 'Institutional Capacity Support',
                'donor' => 'Core Funds',
                'manager' => 'Neema Sarakikya',
                'status' => 'Planning',
                'start_date' => '2026-07-01',
                'end_date' => '2027-06-30',
                'budget' => 88000000,
                'spent' => 5200000,
                'progress' => 12,
                'description' => null,
            ],
        ]);

        $knownNames = $projects->pluck('name')->map(fn ($name) => strtolower($name));

        $realProjectNames
            ->reject(fn ($name) => $knownNames->contains(strtolower($name)))
            ->each(function (string $name, int $index) use ($projects): void {
                $projects->push([
                    'id' => null,
                    'manager_employee_id' => null,
                    'code' => 'PRJ-' . str_pad((string) (5 + $index), 3, '0', STR_PAD_LEFT),
                    'name' => $name,
                    'donor' => 'To be assigned',
                    'manager' => 'Project Lead',
                    'status' => 'Active',
                    'start_date' => now()->startOfMonth()->toDateString(),
                    'end_date' => now()->endOfYear()->toDateString(),
                    'budget' => 0,
                    'spent' => 0,
                    'progress' => 0,
                    'description' => null,
                ]);
            });

        return $projects->values();
    }

    private function donors(int $organizationId): Collection
    {
        if (Schema::hasTable('project_donors')) {
            $storedDonors = ProjectDonor::query()
                ->forOrganization($organizationId)
                ->orderBy('name')
                ->get()
                ->map(function (ProjectDonor $donor) use ($organizationId) {
                    $projectCount = Schema::hasTable('projects')
                        ? Project::query()
                            ->forOrganization($organizationId)
                            ->where('donor', $donor->name)
                            ->count()
                        : 0;

                    return [
                        'id' => $donor->id,
                        'name' => $donor->name,
                        'portfolio' => $donor->portfolio ?? '-',
                        'projects' => $projectCount,
                        'commitment' => (float) $donor->commitment,
                        'status' => $donor->status,
                    ];
                });

            if ($storedDonors->isNotEmpty()) {
                return $storedDonors;
            }
        }

        return collect([
            ['id' => null, 'name' => 'European Union', 'portfolio' => 'Governance and community resilience', 'projects' => 1, 'commitment' => 185000000, 'status' => 'Active'],
            ['id' => null, 'name' => 'UNICEF', 'portfolio' => 'Education and child protection', 'projects' => 1, 'commitment' => 245000000, 'status' => 'Active'],
            ['id' => null, 'name' => 'Global Fund', 'portfolio' => 'Health systems strengthening', 'projects' => 1, 'commitment' => 132000000, 'status' => 'Active'],
            ['id' => null, 'name' => 'Core Funds', 'portfolio' => 'Institutional support', 'projects' => 1, 'commitment' => 88000000, 'status' => 'Planning'],
        ]);
    }

    private function budgets(int $organizationId): Collection
    {
        if (Schema::hasTable('project_budget_lines')) {
            $storedBudgets = ProjectBudgetLine::query()
                ->forOrganization($organizationId)
                ->with('project')
                ->orderBy('project_id')
                ->orderBy('line')
                ->get()
                ->map(fn (ProjectBudgetLine $budgetLine) => [
                    'id' => $budgetLine->id,
                    'project_id' => $budgetLine->project_id,
                    'project' => $budgetLine->project?->name ?? 'Unassigned project',
                    'line' => $budgetLine->line,
                    'budget' => (float) $budgetLine->budget,
                    'committed' => (float) $budgetLine->committed,
                    'spent' => (float) $budgetLine->spent,
                ]);

            if ($storedBudgets->isNotEmpty()) {
                return $storedBudgets;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'project' => 'Community Outreach Project', 'line' => 'Field facilitation', 'budget' => 72000000, 'committed' => 9500000, 'spent' => 38600000],
            ['id' => null, 'project_id' => null, 'project' => 'Community Outreach Project', 'line' => 'Community meetings', 'budget' => 41000000, 'committed' => 6200000, 'spent' => 22400000],
            ['id' => null, 'project_id' => null, 'project' => 'Girls Education Project', 'line' => 'School club activities', 'budget' => 90000000, 'committed' => 14800000, 'spent' => 38400000],
            ['id' => null, 'project_id' => null, 'project' => 'Health Systems Project', 'line' => 'Training and mentorship', 'budget' => 56000000, 'committed' => 7300000, 'spent' => 29100000],
            ['id' => null, 'project_id' => null, 'project' => 'Institutional Capacity Support', 'line' => 'Systems strengthening', 'budget' => 38000000, 'committed' => 2000000, 'spent' => 5200000],
        ]);
    }

    private function workPlans(int $organizationId): Collection
    {
        if (Schema::hasTable('project_work_plans')) {
            $storedWorkPlans = ProjectWorkPlan::query()
                ->forOrganization($organizationId)
                ->with('project')
                ->orderBy('period')
                ->orderBy('milestone')
                ->get()
                ->map(fn (ProjectWorkPlan $workPlan) => [
                    'id' => $workPlan->id,
                    'project_id' => $workPlan->project_id,
                    'project' => $workPlan->project?->name ?? 'Unassigned project',
                    'period' => $workPlan->period,
                    'milestone' => $workPlan->milestone,
                    'owner' => $workPlan->owner ?? '-',
                    'status' => $workPlan->status,
                    'progress' => (int) $workPlan->progress,
                ]);

            if ($storedWorkPlans->isNotEmpty()) {
                return $storedWorkPlans;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'project' => 'Community Outreach Project', 'period' => 'Q2 2026', 'milestone' => 'Complete household registration in 12 wards', 'owner' => 'Field Coordinator', 'status' => 'In Progress', 'progress' => 68],
            ['id' => null, 'project_id' => null, 'project' => 'Girls Education Project', 'period' => 'Q2 2026', 'milestone' => 'Train school club mentors', 'owner' => 'Education Officer', 'status' => 'On Track', 'progress' => 54],
            ['id' => null, 'project_id' => null, 'project' => 'Health Systems Project', 'period' => 'Q3 2026', 'milestone' => 'District data quality assessment', 'owner' => 'M&E Lead', 'status' => 'Planned', 'progress' => 18],
            ['id' => null, 'project_id' => null, 'project' => 'Institutional Capacity Support', 'period' => 'Q3 2026', 'milestone' => 'Roll out grant compliance checklist', 'owner' => 'Operations Manager', 'status' => 'Planning', 'progress' => 10],
        ]);
    }

    private function activities(int $organizationId): Collection
    {
        if (Schema::hasTable('project_activities')) {
            $storedActivities = ProjectActivity::query()
                ->forOrganization($organizationId)
                ->with('project.manager')
                ->orderBy('start_date')
                ->orderBy('name')
                ->get()
                ->map(fn (ProjectActivity $activity) => [
                    'id' => $activity->id,
                    'project_id' => $activity->project_id,
                    'code' => $activity->code,
                    'date' => $activity->start_date?->toDateString() ?? now()->toDateString(),
                    'start_date' => $activity->start_date?->toDateString(),
                    'end_date' => $activity->end_date?->toDateString(),
                    'project' => $activity->project?->name ?? 'Unassigned project',
                    'activity' => $activity->name,
                    'location' => $activity->location ?? '-',
                    'budget_line' => $activity->budget_line ?? '-',
                    'owner' => $activity->project?->manager?->full_name ?? 'Project Team',
                    'status' => $activity->status,
                ]);

            if ($storedActivities->isNotEmpty()) {
                return $storedActivities;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'code' => null, 'date' => '2026-06-18', 'start_date' => '2026-06-18', 'end_date' => '2026-06-18', 'project' => 'Community Outreach Project', 'activity' => 'Ward stakeholder meeting', 'location' => 'Ilala', 'budget_line' => 'Community meetings', 'owner' => 'John Mwinyi', 'status' => 'Scheduled'],
            ['id' => null, 'project_id' => null, 'code' => null, 'date' => '2026-06-20', 'start_date' => '2026-06-20', 'end_date' => '2026-06-20', 'project' => 'Girls Education Project', 'activity' => 'School club mentor training', 'location' => 'Kibaha', 'budget_line' => 'School club activities', 'owner' => 'Asha Mtemi', 'status' => 'In Progress'],
            ['id' => null, 'project_id' => null, 'code' => null, 'date' => '2026-06-24', 'start_date' => '2026-06-24', 'end_date' => '2026-06-24', 'project' => 'Health Systems Project', 'activity' => 'Indicator review meeting', 'location' => 'Dodoma', 'budget_line' => 'Training and mentorship', 'owner' => 'Peter Komba', 'status' => 'Planned'],
        ]);
    }

    private function employeeOptions(int $organizationId): Collection
    {
        if (! Schema::hasTable('employees')) {
            return collect();
        }

        return Employee::query()
            ->where('organization_id', $organizationId)
            ->where('employment_status', 'Active')
            ->orderBy('full_name')
            ->get(['id', 'employee_code', 'full_name']);
    }

    private function teamMembers(int $organizationId): Collection
    {
        if (Schema::hasTable('employees')) {
            $employees = Employee::query()
                ->where('organization_id', $organizationId)
                ->with(['department', 'position'])
                ->where('employment_status', 'Active')
                ->orderBy('full_name')
                ->limit(8)
                ->get()
                ->map(fn (Employee $employee, int $index) => [
                    'name' => $employee->full_name,
                    'code' => $employee->employee_code,
                    'project' => ['Community Outreach Project', 'Girls Education Project', 'Health Systems Project'][$index % 3],
                    'role' => $employee->position->title ?? 'Project Team Member',
                    'department' => $employee->department->name ?? 'Programs',
                    'allocation' => [60, 45, 80, 35][$index % 4],
                ]);

            if ($employees->isNotEmpty()) {
                return $employees;
            }
        }

        return collect([
            ['name' => 'John Mwinyi', 'code' => 'SERP-003', 'project' => 'Community Outreach Project', 'role' => 'Project Officer', 'department' => 'Programs', 'allocation' => 80],
            ['name' => 'Asha Mtemi', 'code' => 'SERP-001', 'project' => 'Girls Education Project', 'role' => 'Education Officer', 'department' => 'Programs', 'allocation' => 70],
            ['name' => 'Peter Komba', 'code' => 'SERP-006', 'project' => 'Health Systems Project', 'role' => 'M&E Officer', 'department' => 'M&E', 'allocation' => 60],
        ]);
    }

    private function timesheetSummary(int $organizationId): Collection
    {
        if (Schema::hasTable('timesheet_entries') && Schema::hasTable('timesheets')) {
            $rows = DB::table('timesheet_entries')
                ->join('timesheets', 'timesheets.id', '=', 'timesheet_entries.timesheet_id')
                ->where('timesheets.organization_id', $organizationId)
                ->whereNotNull('timesheet_entries.project')
                ->where('timesheet_entries.project', '<>', '')
                ->selectRaw('timesheet_entries.project as project, COUNT(DISTINCT timesheets.employee_id) as staff_count, SUM(timesheet_entries.hours_worked) as hours')
                ->groupBy('timesheet_entries.project')
                ->orderByDesc('hours')
                ->get()
                ->map(fn ($row) => [
                    'project' => $row->project,
                    'staff_count' => (int) $row->staff_count,
                    'hours' => (float) $row->hours,
                    'status' => 'Recorded',
                ]);

            if ($rows->isNotEmpty()) {
                return $rows;
            }
        }

        return collect([
            ['project' => 'Community Outreach Project', 'staff_count' => 4, 'hours' => 99, 'status' => 'Recorded'],
            ['project' => 'Girls Education Project', 'staff_count' => 3, 'hours' => 82, 'status' => 'Recorded'],
            ['project' => 'Health Systems Project', 'staff_count' => 2, 'hours' => 44, 'status' => 'Recorded'],
        ]);
    }

    private function advanceSummary(int $organizationId): Collection
    {
        if (Schema::hasTable('advance_requests')) {
            $rows = DB::table('advance_requests')
                ->where('organization_id', $organizationId)
                ->whereNotNull('project')
                ->where('project', '<>', '')
                ->selectRaw('project, COUNT(*) as requests_count, SUM(amount_requested) as requested, SUM(amount_approved) as approved, SUM(amount_retired) as retired')
                ->groupBy('project')
                ->orderByDesc('requested')
                ->get()
                ->map(fn ($row) => [
                    'project' => $row->project,
                    'requests_count' => (int) $row->requests_count,
                    'requested' => (float) $row->requested,
                    'approved' => (float) $row->approved,
                    'retired' => (float) $row->retired,
                ]);

            if ($rows->isNotEmpty()) {
                return $rows;
            }
        }

        return collect([
            ['project' => 'Community Outreach Project', 'requests_count' => 3, 'requested' => 12400000, 'approved' => 11200000, 'retired' => 5800000],
            ['project' => 'Girls Education Project', 'requests_count' => 2, 'requested' => 9200000, 'approved' => 8700000, 'retired' => 4200000],
            ['project' => 'Health Systems Project', 'requests_count' => 1, 'requested' => 3800000, 'approved' => 3500000, 'retired' => 1800000],
        ]);
    }

    private function risksAndIssues(int $organizationId): Collection
    {
        if (Schema::hasTable('project_risks')) {
            $storedRisks = ProjectRisk::query()
                ->forOrganization($organizationId)
                ->with('project')
                ->latest('due_date')
                ->get()
                ->map(fn (ProjectRisk $risk) => [
                    'id' => $risk->id,
                    'project_id' => $risk->project_id,
                    'project' => $risk->project?->name ?? 'Unassigned project',
                    'type' => $risk->type,
                    'title' => $risk->title,
                    'owner' => $risk->owner ?? '-',
                    'severity' => $risk->severity,
                    'status' => $risk->status,
                    'due_date' => $risk->due_date?->toDateString(),
                    'description' => $risk->description,
                ]);

            if ($storedRisks->isNotEmpty()) {
                return $storedRisks;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'project' => 'Community Outreach Project', 'type' => 'Risk', 'title' => 'Delayed community permits', 'owner' => 'Project Officer', 'severity' => 'Medium', 'status' => 'Monitoring', 'due_date' => '2026-06-21', 'description' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Girls Education Project', 'type' => 'Issue', 'title' => 'Training venue changed', 'owner' => 'Admin Assistant', 'severity' => 'Low', 'status' => 'Open', 'due_date' => '2026-06-18', 'description' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Health Systems Project', 'type' => 'Risk', 'title' => 'Data source completeness below target', 'owner' => 'M&E Lead', 'severity' => 'High', 'status' => 'Open', 'due_date' => '2026-06-26', 'description' => null],
        ]);
    }

    private function deliverables(int $organizationId): Collection
    {
        if (Schema::hasTable('project_deliverables')) {
            $storedDeliverables = ProjectDeliverable::query()
                ->forOrganization($organizationId)
                ->with('project')
                ->orderBy('due_date')
                ->get()
                ->map(fn (ProjectDeliverable $deliverable) => [
                    'id' => $deliverable->id,
                    'project_id' => $deliverable->project_id,
                    'project' => $deliverable->project?->name ?? 'Unassigned project',
                    'deliverable' => $deliverable->title,
                    'owner' => $deliverable->owner ?? '-',
                    'due_date' => $deliverable->due_date?->toDateString(),
                    'status' => $deliverable->status,
                    'description' => $deliverable->description,
                ]);

            if ($storedDeliverables->isNotEmpty()) {
                return $storedDeliverables;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'project' => 'Community Outreach Project', 'deliverable' => 'Ward registration report', 'owner' => 'Field Coordinator', 'due_date' => '2026-06-30', 'status' => 'In Progress', 'description' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Girls Education Project', 'deliverable' => 'Mentor training completion pack', 'owner' => 'Education Officer', 'due_date' => '2026-06-24', 'status' => 'Due Soon', 'description' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Health Systems Project', 'deliverable' => 'Baseline data quality memo', 'owner' => 'M&E Lead', 'due_date' => '2026-07-05', 'status' => 'Planned', 'description' => null],
        ]);
    }

    private function documents(int $organizationId): Collection
    {
        if (Schema::hasTable('project_documents')) {
            $storedDocuments = ProjectDocument::query()
                ->forOrganization($organizationId)
                ->with('project')
                ->latest()
                ->get()
                ->map(fn (ProjectDocument $document) => [
                    'id' => $document->id,
                    'project_id' => $document->project_id,
                    'project' => $document->project?->name ?? 'Unassigned project',
                    'document' => $document->title,
                    'type' => $document->type ?? '-',
                    'owner' => $document->owner ?? '-',
                    'updated_at' => $document->updated_at?->toDateString(),
                    'description' => $document->description,
                    'file_path' => $document->file_path,
                    'original_filename' => $document->original_filename,
                ]);

            if ($storedDocuments->isNotEmpty()) {
                return $storedDocuments;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'project' => 'Community Outreach Project', 'document' => 'Signed grant agreement', 'type' => 'Contract', 'owner' => 'Programs', 'updated_at' => '2026-06-01', 'description' => null, 'file_path' => null, 'original_filename' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Girls Education Project', 'document' => 'Approved annual work plan', 'type' => 'Work Plan', 'owner' => 'Education', 'updated_at' => '2026-06-05', 'description' => null, 'file_path' => null, 'original_filename' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Health Systems Project', 'document' => 'M&E framework', 'type' => 'M&E', 'owner' => 'M&E', 'updated_at' => '2026-06-08', 'description' => null, 'file_path' => null, 'original_filename' => null],
        ]);
    }

    private function indicators(int $organizationId): Collection
    {
        if (Schema::hasTable('project_indicators')) {
            $storedIndicators = ProjectIndicator::query()
                ->forOrganization($organizationId)
                ->with('project')
                ->orderBy('name')
                ->get()
                ->map(fn (ProjectIndicator $indicator) => [
                    'id' => $indicator->id,
                    'project_id' => $indicator->project_id,
                    'project' => $indicator->project?->name ?? 'Unassigned project',
                    'indicator' => $indicator->name,
                    'target' => (float) $indicator->target,
                    'actual' => (float) $indicator->actual,
                    'unit' => $indicator->unit ?: '-',
                    'status' => $indicator->status,
                    'description' => $indicator->description,
                ]);

            if ($storedIndicators->isNotEmpty()) {
                return $storedIndicators;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'project' => 'Community Outreach Project', 'indicator' => 'Households registered', 'target' => 1200, 'actual' => 730, 'unit' => 'Households', 'status' => 'On Track', 'description' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Girls Education Project', 'indicator' => 'School clubs supported', 'target' => 35, 'actual' => 16, 'unit' => 'Clubs', 'status' => 'Watch', 'description' => null],
            ['id' => null, 'project_id' => null, 'project' => 'Health Systems Project', 'indicator' => 'Facilities mentored', 'target' => 42, 'actual' => 27, 'unit' => 'Facilities', 'status' => 'On Track', 'description' => null],
        ]);
    }

    private function financialReports(Collection $budgets, Collection $advanceSummary): Collection
    {
        return $budgets
            ->groupBy('project')
            ->map(function (Collection $rows, string $project) use ($advanceSummary) {
                $advance = $advanceSummary->firstWhere('project', $project);
                $budget = $rows->sum('budget');
                $spent = $rows->sum('spent');
                $committed = $rows->sum('committed');

                return [
                    'project' => $project,
                    'budget' => $budget,
                    'spent' => $spent,
                    'committed' => $committed,
                    'balance' => max($budget - $spent - $committed, 0),
                    'advances_open' => max((float) ($advance['approved'] ?? 0) - (float) ($advance['retired'] ?? 0), 0),
                ];
            })
            ->values();
    }

    private function projectReports(int $organizationId): Collection
    {
        if (Schema::hasTable('project_reports')) {
            $storedReports = ProjectReport::query()
                ->forOrganization($organizationId)
                ->with('project')
                ->latest()
                ->get()
                ->map(fn (ProjectReport $report) => [
                    'id' => $report->id,
                    'project_id' => $report->project_id,
                    'name' => $report->name,
                    'scope' => $report->scope ?: ($report->project?->name ?? 'All active projects'),
                    'period' => $report->period ?? '-',
                    'owner' => $report->owner ?? '-',
                    'status' => $report->status,
                    'summary' => $report->summary,
                ]);

            if ($storedReports->isNotEmpty()) {
                return $storedReports;
            }
        }

        return collect([
            ['id' => null, 'project_id' => null, 'name' => 'Monthly project implementation report', 'scope' => 'All active projects', 'period' => 'June 2026', 'owner' => 'Programs Manager', 'status' => 'Draft', 'summary' => null],
            ['id' => null, 'project_id' => null, 'name' => 'Donor financial report', 'scope' => 'European Union', 'period' => 'Q2 2026', 'owner' => 'Finance Manager', 'status' => 'In Review', 'summary' => null],
            ['id' => null, 'project_id' => null, 'name' => 'M&E indicator progress report', 'scope' => 'Portfolio', 'period' => 'Q2 2026', 'owner' => 'M&E Lead', 'status' => 'Planned', 'summary' => null],
        ]);
    }

    private function projectRules(int $organizationId, ?Project $project = null): array
    {
        $uniqueCode = Rule::unique('projects', 'code')
            ->where(fn ($query) => $query->where('organization_id', $organizationId));

        if ($project) {
            $uniqueCode->ignore($project->id);
        }

        return [
            'code' => ['required', 'string', 'max:50', $uniqueCode],
            'name' => ['required', 'string', 'max:255'],
            'donor' => ['nullable', 'string', 'max:255'],
            'manager_employee_id' => [
                'nullable',
                Rule::exists('employees', 'id')
                    ->where(fn ($query) => $query->where('organization_id', $organizationId)),
            ],
            'status' => ['required', Rule::in(['Planning', 'Active', 'On Hold', 'Completed', 'Closed'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'spent' => ['nullable', 'numeric', 'min:0'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function normalizeProjectPayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, [
            'organization_id' => $organizationId,
            'manager_employee_id' => $validated['manager_employee_id'] ?? null,
            'budget' => $validated['budget'] ?? 0,
            'spent' => $validated['spent'] ?? 0,
            'progress' => $validated['progress'] ?? 0,
        ]);
    }

    private function activityRules(int $organizationId, Request $request, ?ProjectActivity $activity = null): array
    {
        $projectId = (int) $request->input('project_id');
        $uniqueName = Rule::unique('project_activities', 'name')
            ->where(fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->where('project_id', $projectId));

        if ($activity) {
            $uniqueName->ignore($activity->id);
        }

        return [
            'project_id' => [
                'required',
                Rule::exists('projects', 'id')
                    ->where(fn ($query) => $query->where('organization_id', $organizationId)),
            ],
            'code' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'budget_line' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['Planned', 'Scheduled', 'Active', 'In Progress', 'Completed', 'On Hold', 'Cancelled'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    private function normalizeActivityPayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, [
            'organization_id' => $organizationId,
        ]);
    }

    private function donorRules(int $organizationId, ?ProjectDonor $donor = null): array
    {
        $uniqueName = Rule::unique('project_donors', 'name')
            ->where(fn ($query) => $query->where('organization_id', $organizationId));

        if ($donor) {
            $uniqueName->ignore($donor->id);
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'portfolio' => ['nullable', 'string', 'max:255'],
            'commitment' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['Planning', 'Active', 'On Hold', 'Completed', 'Closed'])],
        ];
    }

    private function normalizeDonorPayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, [
            'organization_id' => $organizationId,
            'commitment' => $validated['commitment'] ?? 0,
        ]);
    }

    private function budgetLineRules(int $organizationId, Request $request, ?ProjectBudgetLine $budgetLine = null): array
    {
        $projectId = (int) $request->input('project_id');
        $uniqueLine = Rule::unique('project_budget_lines', 'line')
            ->where(fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->where('project_id', $projectId));

        if ($budgetLine) {
            $uniqueLine->ignore($budgetLine->id);
        }

        return [
            'project_id' => [
                'required',
                Rule::exists('projects', 'id')
                    ->where(fn ($query) => $query->where('organization_id', $organizationId)),
            ],
            'line' => ['required', 'string', 'max:255', $uniqueLine],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'committed' => ['nullable', 'numeric', 'min:0'],
            'spent' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    private function normalizeBudgetLinePayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, [
            'organization_id' => $organizationId,
            'budget' => $validated['budget'] ?? 0,
            'committed' => $validated['committed'] ?? 0,
            'spent' => $validated['spent'] ?? 0,
        ]);
    }

    private function workPlanRules(int $organizationId, Request $request, ?ProjectWorkPlan $workPlan = null): array
    {
        $projectId = (int) $request->input('project_id');
        $period = (string) $request->input('period');
        $uniqueMilestone = Rule::unique('project_work_plans', 'milestone')
            ->where(fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->where('project_id', $projectId)
                ->where('period', $period));

        if ($workPlan) {
            $uniqueMilestone->ignore($workPlan->id);
        }

        return [
            'project_id' => [
                'required',
                Rule::exists('projects', 'id')
                    ->where(fn ($query) => $query->where('organization_id', $organizationId)),
            ],
            'period' => ['required', 'string', 'max:50'],
            'milestone' => ['required', 'string', 'max:255', $uniqueMilestone],
            'owner' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['Planning', 'Planned', 'On Track', 'Watch', 'In Progress', 'Completed', 'On Hold', 'Cancelled'])],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }

    private function normalizeWorkPlanPayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, [
            'organization_id' => $organizationId,
            'progress' => $validated['progress'] ?? 0,
        ]);
    }

    private function projectExistsRule(int $organizationId)
    {
        return Rule::exists('projects', 'id')
            ->where(fn ($query) => $query->where('organization_id', $organizationId));
    }

    private function riskRules(int $organizationId): array
    {
        return [
            'project_id' => ['required', $this->projectExistsRule($organizationId)],
            'type' => ['required', Rule::in(['Risk', 'Issue'])],
            'title' => ['required', 'string', 'max:255'],
            'owner' => ['nullable', 'string', 'max:255'],
            'severity' => ['required', Rule::in(['Low', 'Medium', 'High', 'Critical'])],
            'status' => ['required', Rule::in(['Open', 'Monitoring', 'In Progress', 'Resolved', 'Closed'])],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:3000'],
        ];
    }

    private function deliverableRules(int $organizationId): array
    {
        return [
            'project_id' => ['required', $this->projectExistsRule($organizationId)],
            'title' => ['required', 'string', 'max:255'],
            'owner' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['Planned', 'Due Soon', 'In Progress', 'Submitted', 'Approved', 'Completed', 'On Hold', 'Cancelled'])],
            'description' => ['nullable', 'string', 'max:3000'],
        ];
    }

    private function documentRules(int $organizationId, bool $fileRequired = true): array
    {
        return [
            'project_id' => ['required', $this->projectExistsRule($organizationId)],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'owner' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'document_file' => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
        ];
    }

    private function projectReportRules(int $organizationId): array
    {
        return [
            'project_id' => ['nullable', $this->projectExistsRule($organizationId)],
            'name' => ['required', 'string', 'max:255'],
            'scope' => ['nullable', 'string', 'max:255'],
            'period' => ['nullable', 'string', 'max:100'],
            'owner' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['Draft', 'In Review', 'Planned', 'Submitted', 'Approved', 'Published', 'Archived'])],
            'summary' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function indicatorRules(int $organizationId, Request $request, ?ProjectIndicator $indicator = null): array
    {
        $projectId = (int) $request->input('project_id');
        $uniqueName = Rule::unique('project_indicators', 'name')
            ->where(fn ($query) => $query
                ->where('organization_id', $organizationId)
                ->where('project_id', $projectId));

        if ($indicator) {
            $uniqueName->ignore($indicator->id);
        }

        return [
            'project_id' => ['required', $this->projectExistsRule($organizationId)],
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'target' => ['nullable', 'numeric', 'min:0'],
            'actual' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['On Track', 'Watch', 'Behind', 'Achieved', 'Closed'])],
            'description' => ['nullable', 'string', 'max:3000'],
        ];
    }

    private function normalizeProjectChildPayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, ['organization_id' => $organizationId]);
    }

    private function normalizeDocumentPayload(array $validated, int $organizationId, Request $request, ?ProjectDocument $document = null): array
    {
        $payload = [
            'organization_id' => $organizationId,
            'project_id' => $validated['project_id'],
            'title' => $validated['title'],
            'type' => $validated['type'] ?? null,
            'owner' => $validated['owner'] ?? null,
            'description' => $validated['description'] ?? null,
        ];

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $payload['file_path'] = $file->store('project-documents/'.$organizationId, 'local');
            $payload['original_filename'] = $file->getClientOriginalName();
            $payload['mime_type'] = $file->getMimeType();
        } elseif ($document) {
            $payload['file_path'] = $document->file_path;
            $payload['original_filename'] = $document->original_filename;
            $payload['mime_type'] = $document->mime_type;
        }

        return $payload;
    }

    private function normalizeReportPayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, [
            'organization_id' => $organizationId,
            'project_id' => $validated['project_id'] ?? null,
        ]);
    }

    private function normalizeIndicatorPayload(array $validated, int $organizationId): array
    {
        return array_merge($validated, [
            'organization_id' => $organizationId,
            'target' => $validated['target'] ?? 0,
            'actual' => $validated['actual'] ?? 0,
            'unit' => $validated['unit'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);
    }
}
