<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Project\Http\Requests\StoreProjectRequest;
use Modules\Project\Http\Requests\UpdateProjectRequest;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // TODO: List projects filtered by user access/role (manager, member, reviewer)
        return response()->json([
            'message' => 'Project list scaffold',
            'filters' => $request->only(['status', 'search', 'role']),
            'data' => [],
        ]);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        // TODO: Create project and assign creator as manager
        return response()->json([
            'message' => 'Project created scaffold',
            'data' => $request->validated(),
        ], 201);
    }

    public function show(int $projectId): JsonResponse
    {
        // TODO: Load project details and verify viewer permission
        return response()->json([
            'message' => 'Project detail scaffold',
            'project_id' => $projectId,
        ]);
    }

    public function update(UpdateProjectRequest $request, int $projectId): JsonResponse
    {
        // TODO: Update project (manager only)
        return response()->json([
            'message' => 'Project updated scaffold',
            'project_id' => $projectId,
            'data' => $request->validated(),
        ]);
    }

    public function destroy(int $projectId): JsonResponse
    {
        // TODO: Soft delete or archive project (manager only)
        return response()->json([
            'message' => 'Project deleted scaffold',
            'project_id' => $projectId,
        ]);
    }
}