<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLocationRequest;
use App\Models\Issuance;
use App\Models\Location;
use App\Models\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class LocationController extends Controller
{
    public function index()
    {
        return view('locationInfo');
    }

    public function listing(Request $request): JsonResponse
    {
        $query = DB::table('locations')->whereNull('locations.deleted_at');
        $recordsTotal = (clone $query)->count('locations.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('locations.name', 'like', $like)
                    ->orWhere('locations.slug', 'like', $like)
                    ->orWhere('locations.created_at', 'like', $like)
                    ->orWhereRaw("CASE WHEN locations.is_active = 1 THEN 'Active' ELSE 'Inactive' END LIKE ?", [$like]);
            });
        }

        $recordsFiltered = (clone $query)->count('locations.id');
        $columnMap = [
            'name' => 'locations.name',
            'slug' => 'locations.slug',
            'status' => 'locations.is_active',
            'created_at' => 'locations.created_at',
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderBy($columnMap[$orderColumn], $orderDirection);
        } else {
            $query->orderByDesc('locations.id');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $locations = $query
            ->orderByDesc('locations.id')
            ->offset($start)
            ->limit($length)
            ->get(['locations.id', 'locations.name', 'locations.slug', 'locations.is_active', 'locations.created_at']);
        $canManage = $request->user()?->can('base-data.manage') ?? false;

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $locations->map(fn ($location) => [
                'id' => (int) $location->id,
                'name' => $location->name,
                'slug' => $location->slug,
                'is_active' => (bool) $location->is_active,
                'created_at' => $location->created_at,
                'can_manage' => (bool) $canManage,
            ])->values(),
        ]);
    }

    public function create()
    {
        return view('addLocation');
    }

    public function store(StoreLocationRequest $request)
    {
        try {
            Location::create([
                'name' => trim($request->input('name')),
                'slug' => $request->input('slug'),
                'is_active' => $request->boolean('is_active'),
            ]);

            toastr()->closeButton(true)->addSuccess('Location has been added successfully');

            return redirect('locationinfo');
        } catch (Throwable $e) {
            toastr()->error('Failed to add location. Please try again.');

            return redirect()->back()->withInput();
        }
    }

    public function edit($id)
    {
        $location = Location::find($id);

        if (! $location) {
            toastr()->error('Location not found');

            return redirect('locationinfo');
        }

        return view('updateLocation', ['location' => $location]);
    }

    public function update(StoreLocationRequest $request, $id)
    {
        $location = Location::find($id);

        if (! $location) {
            toastr()->error('Location not found');

            return redirect('locationinfo');
        }

        try {
            $location->update([
                'name' => trim($request->input('name')),
                'slug' => $request->input('slug'),
                'is_active' => $request->boolean('is_active'),
            ]);

            toastr()->closeButton(true)->addSuccess('Location has been updated successfully');

            return redirect('locationinfo');
        } catch (Throwable $e) {
            toastr()->error('Failed to update location. Please try again.');

            return redirect()->back()->withInput();
        }
    }

    public function destroy(Request $request, $id)
    {
        $location = Location::find($id);

        if (! $location) {
            return $this->respondToDestroy($request, false, 'Location not found', 404);
        }

        $usedInStock = Stock::where('location_id', $location->id)->exists();
        $usedInIssuance = Issuance::where('location_id', $location->id)->exists();

        if ($usedInStock || $usedInIssuance) {
            return $this->respondToDestroy($request, false, 'This location is assigned to stock/issuance and cannot be deleted.', 409);
        }

        try {
            $location->forceDelete();
            return $this->respondToDestroy($request, true, 'Location has been deleted successfully');
        } catch (Throwable $e) {
            return $this->respondToDestroy($request, false, 'Failed to delete location. Please try again.', 500);
        }
    }

    private function respondToDestroy(Request $request, bool $success, string $message, int $status = 200)
    {
        if ($request->expectsJson()) {
            if ($success) {
                toastr()->closeButton(true)->addSuccess($message);
            } else {
                toastr()->closeButton(true)->error($message);
            }

            return response()->json([
                'success' => $success,
                'message' => $message,
                'flasher' => app('flasher')->render('array'),
            ], $status);
        }

        if ($success) {
            toastr()->closeButton(true)->addSuccess($message);
        } else {
            toastr()->error($message);
        }

        return redirect('locationinfo');
    }
}
