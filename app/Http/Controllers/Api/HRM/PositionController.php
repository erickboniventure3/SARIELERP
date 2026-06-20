<?php

namespace App\Http\Controllers\Api\HRM;

use App\Http\Controllers\Api\HRM\Concerns\ResolvesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\HRM\PositionRequest;
use App\Models\HRM\Position;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PositionController extends Controller
{
    use ResolvesOrganization;

    public function index(Request $request): JsonResponse
    {
        return response()->json(Position::where('organization_id', $this->organizationId($request))->with('department')->paginate());
    }

    public function store(PositionRequest $request): JsonResponse
    {
        $position = Position::create($request->validated() + ['organization_id' => $this->organizationId($request)]);

        return response()->json($position, 201);
    }

    public function update(PositionRequest $request, Position $position): JsonResponse
    {
        abort_unless($position->organization_id === $this->organizationId($request), 404);
        $position->update($request->validated());

        return response()->json($position);
    }
}
