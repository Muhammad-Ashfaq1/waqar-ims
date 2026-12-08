<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationDepartmentController extends Controller
{
    public function index(Request $request): View
    {
        $locations = Location::active()->withCount('departments')->orderBy('name')->get();
        $selectedLocationId = $request->integer('location_id');

        return view('locationDepartment', [
            'locations' => $locations,
            'selectedLocationId' => $selectedLocationId,
        ]);
    }

    public function listing(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'location_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $baseQuery = Location::active();
        $recordsTotal = (clone $baseQuery)->count('locations.id');
        $query = (clone $baseQuery)
            ->with(['departments' => fn ($departmentQuery) => $departmentQuery
                ->select('departments.id', 'departments.dep_name')
                ->orderBy('departments.dep_name')])
            ->withCount('departments');

        if (! empty($filters['location_id'])) {
            $query->where('locations.id', $filters['location_id']);
        }

        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('locations.name', 'like', $like)
                    ->orWhereHas('departments', function ($departmentQuery) use ($like) {
                        $departmentQuery->where('departments.dep_name', 'like', $like);
                    });
            });
        }

        $recordsFiltered = (clone $query)->count('locations.id');
        $columnMap = [
            'location' => 'locations.name',
            'department_count' => 'departments_count',
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderBy($columnMap[$orderColumn], $orderDirection);
        } else {
            $query->orderBy('locations.name');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $locations = $query
            ->orderBy('locations.id')
            ->offset($start)
            ->limit($length)
            ->get();
        $canManage = $request->user()?->can('base-data.manage') ?? false;

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $locations->map(fn (Location $location) => [
                'id' => (int) $location->id,
                'name' => $location->name,
                'departments' => $location->departments->pluck('dep_name')->values(),
                'department_count' => (int) $location->departments_count,
                'can_manage' => (bool) $canManage,
            ])->values(),
        ]);
    }

    public function create(Request $request): View
    {
        $locations = Location::active()->with('departments')->orderBy('name')->get();
        $departments = Department::orderBy('dep_name')->get();
        $selectedLocationId = $request->integer('location_id') ?: old('location_id');

        $locationDepartmentMap = $locations->mapWithKeys(function (Location $loc) {
            return [$loc->id => $loc->departments->pluck('id')->all()];
        })->all();

        return view('addLocationDepartment', [
            'locations' => $locations,
            'departments' => $departments,
            'locationDepartmentMap' => $locationDepartmentMap,
            'selectedLocationId' => $selectedLocationId,
        ]);
    }

    public function edit($id): View
    {
        $location = Location::findOrFail($id);
        $locations = Location::active()->with('departments')->orderBy('name')->get();
        $departments = Department::orderBy('dep_name')->get();

        $locationDepartmentMap = $locations->mapWithKeys(function (Location $loc) {
            return [$loc->id => $loc->departments->pluck('id')->all()];
        })->all();

        return view('addLocationDepartment', [
            'locations' => $locations,
            'departments' => $departments,
            'locationDepartmentMap' => $locationDepartmentMap,
            'selectedLocationId' => $location->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'department_ids' => ['nullable', 'array'],
            'department_ids.*' => ['exists:departments,id'],
        ]);

        $location = Location::findOrFail($data['location_id']);
        $departmentIds = $data['department_ids'] ?? [];

        $location->departments()->sync($departmentIds);

        $count = count($departmentIds);
        toastr()->closeButton(true)->addSuccess("Successfully updated departments for '{$location->name}' ({$count} assigned).");

        return redirect('location-departments');
    }
}
