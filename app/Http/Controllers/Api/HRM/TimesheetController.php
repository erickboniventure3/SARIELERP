<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\TimesheetRequest;
use App\Models\HRM\Timesheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimesheetController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(Timesheet::where('organization_id', $this->organizationId($request))->with(['employee', 'entries'])->paginate());
    }

    public function store(TimesheetRequest $request): JsonResponse
    {
        $timesheet = DB::transaction(function () use ($request) {
            $timesheet = Timesheet::create($request->safe()->except('entries') + ['organization_id' => $this->organizationId($request)]);
            $timesheet->entries()->createMany($request->validated('entries', []));

            return $timesheet;
        });

        return response()->json($timesheet->load('entries'), 201);
    }

    public function approve(Request $request, Timesheet $timesheet): JsonResponse
    {
        abort_unless($timesheet->organization_id === $this->organizationId($request), 404);
        $timesheet->update(['status' => 'Approved', 'approved_by' => $request->user()->id ?? null, 'approved_at' => now()]);

        return response()->json($timesheet);
    }
}
