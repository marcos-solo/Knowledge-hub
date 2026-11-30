<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organizations = $request->user()->isSuperAdmin()
            ? Organization::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'type', 'status'])
            : $request->user()->organizations()
                ->wherePivot('status', 'active')
                ->where('organizations.status', 'active')
                ->orderBy('organizations.name')
                ->get(['organizations.id', 'organizations.name', 'organizations.slug', 'organizations.type', 'organizations.status']);

        return response()->json(['data' => $organizations]);
    }

    public function show(Organization $organization): JsonResponse
    {
        return response()->json([
            'data' => $organization->only(['id', 'name', 'slug', 'type', 'status']),
        ]);
    }
}
