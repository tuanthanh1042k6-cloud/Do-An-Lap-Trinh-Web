<?php

namespace Modules\Project\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Modules\Project\Http\Requests\ManageProjectMemberRequest;

class ProjectMemberController extends Controller
{
    public function index(int $projectId): JsonResponse
    {
        // TODO: Return project members with roles (manager, member, reviewer)
        return response()->json([
            'message' => 'Project members scaffold',
            'project_id' => $projectId,
            'data' => [],
        ]);
    }

    public function store(ManageProjectMemberRequest $request, int $projectId): JsonResponse
    {
        // TODO: Add user to project with role (manager, member, reviewer)
        return response()->json([
            'message' => 'Project member added scaffold',
            'project_id' => $projectId,
            'data' => $request->validated(),
        ], 201);
    }

    public function update(ManageProjectMemberRequest $request, int $projectId, int $userId): JsonResponse
    {
        // TODO: Update member role (manager only)
        return response()->json([
            'message' => 'Project member updated scaffold',
            'project_id' => $projectId,
            'user_id' => $userId,
            'data' => $request->validated(),
        ]);
    }

    public function destroy(int $projectId, int $userId): JsonResponse
    {
        // TODO: Remove member from project (manager only)
        return response()->json([
            'message' => 'Project member removed scaffold',
            'project_id' => $projectId,
            'user_id' => $userId,
        ]);
    }
}