<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Asset;
use App\Models\Stock;
use App\Models\Issuance;
use App\Models\User;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;


class FetchDataController extends Controller
{
    // Fetching department data from database and passing it to the departmentInfo view
    function DepartmentList (){
        return view('departmentInfo');
    }

    public function DepartmentListing(Request $request): JsonResponse
    {
        $query = DB::table('departments');
        $recordsTotal = (clone $query)->count('departments.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('departments.dep_name', 'like', $like)
                    ->orWhere('departments.created_at', 'like', $like);
            });
        }

        $recordsFiltered = (clone $query)->count('departments.id');
        $columnMap = [
            'dep_name' => 'departments.dep_name',
            'created_at' => 'departments.created_at',
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderBy($columnMap[$orderColumn], $orderDirection);
        } else {
            $query->orderBy('departments.dep_name');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $departments = $query
            ->orderBy('departments.id')
            ->offset($start)
            ->limit($length)
            ->get(['departments.id', 'departments.dep_name', 'departments.created_at']);

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $departments->map(fn ($department) => [
                'id' => (int) $department->id,
                'dep_name' => $department->dep_name,
                'created_at' => $department->created_at,
            ])->values(),
        ]);
    }

    // Fetching department data from database and passing it to the Employee Dropdown view
    function FetchDepartmentList() {
        $depList = DB::table('departments')->select()->get();
        return view('addEmployee', ['depdata' => $depList]);
    }

    // Fetching employee data from database and passing it to the employeeInfo view
    function EmployeeList() {
        return view('employeeInfo');
    }

    public function EmployeeListing(Request $request): JsonResponse
    {
        $query = DB::table('employees')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id');
        $recordsTotal = (clone $query)->count('employees.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('employees.emp_name', 'like', $like)
                    ->orWhere('employees.designation', 'like', $like)
                    ->orWhere('departments.dep_name', 'like', $like)
                    ->orWhere('employees.status', 'like', $like)
                    ->orWhere('employees.type', 'like', $like)
                    ->orWhere('employees.created_at', 'like', $like);
            });
        }

        $recordsFiltered = (clone $query)->count('employees.id');
        $columnMap = [
            'emp_name' => 'employees.emp_name',
            'designation' => 'employees.designation',
            'department_name' => 'departments.dep_name',
            'status' => 'employees.status',
            'type' => 'employees.type',
            'created_at' => 'employees.created_at',
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderBy($columnMap[$orderColumn], $orderDirection);
        } else {
            $query->orderBy('employees.emp_name');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $employees = $query
            ->orderBy('employees.id')
            ->offset($start)
            ->limit($length)
            ->get([
                'employees.id',
                'employees.emp_name',
                'employees.designation',
                'departments.dep_name as department_name',
                'employees.status',
                'employees.type',
                'employees.created_at',
            ]);
        $canEdit = $request->user()?->can('base-data.manage') ?? false;

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $employees->map(fn ($employee) => [
                'id' => (int) $employee->id,
                'emp_name' => $employee->emp_name ?? '-',
                'designation' => $employee->designation ?? '-',
                'department_name' => $employee->department_name ?? '-',
                'status' => $employee->status ?? '-',
                'type' => $employee->type ?? '-',
                'created_at' => $employee->created_at ?? '-',
                'can_edit' => (bool) $canEdit,
            ])->values(),
        ]);
    }

    // Fetching asset type data from database and passing it to the assetType view
    function FetchAssetList(){
        return view('assetType');
    }

    public function AssetTypeListing(Request $request): JsonResponse
    {
        $query = DB::table('assets');
        $recordsTotal = (clone $query)->count('assets.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('assets.type', 'like', $like)
                    ->orWhere('assets.created_at', 'like', $like);
            });
        }

        $recordsFiltered = (clone $query)->count('assets.id');
        $columnMap = [
            'type' => 'assets.type',
            'created_at' => 'assets.created_at',
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderBy($columnMap[$orderColumn], $orderDirection);
        } else {
            $query->orderBy('assets.type');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $assets = $query
            ->orderBy('assets.id')
            ->offset($start)
            ->limit($length)
            ->get(['assets.id', 'assets.type', 'assets.created_at']);

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $assets->map(fn ($asset) => [
                'id' => (int) $asset->id,
                'type' => $asset->type,
                'created_at' => $asset->created_at,
            ])->values(),
        ]);
    }

    //Fetch Stock List data rom database and passing it to the stockList view
    function FetchStockList(){
        return view('stockList');
    }

    public function StockListing(Request $request): JsonResponse
    {
        $query = DB::table('stocks')
            ->leftJoin('assets', 'assets.id', '=', 'stocks.asset_id')
            ->where('stocks.status', Stock::STATUS_IN_STOCK);

        $recordsTotal = (clone $query)->count('stocks.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('assets.type', 'like', $like)
                    ->orWhere('stocks.model', 'like', $like)
                    ->orWhere('stocks.serial_no', 'like', $like)
                    ->orWhere('stocks.purchase_date', 'like', $like)
                    ->orWhere('stocks.expiry_date', 'like', $like)
                    ->orWhere('stocks.status', 'like', $like)
                    ->orWhere('stocks.created_at', 'like', $like);
            });
        }

        $recordsFiltered = (clone $query)->count('stocks.id');
        $columnMap = [
            'asset_type' => 'assets.type',
            'model' => 'stocks.model',
            'serial_no' => 'stocks.serial_no',
            'purchase_date' => 'stocks.purchase_date',
            'expiry_date' => 'stocks.expiry_date',
            'status' => 'stocks.status',
            'created_at' => 'stocks.created_at',
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderBy($columnMap[$orderColumn], $orderDirection);
        } else {
            $query->orderBy('stocks.created_at', 'desc');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $stocks = $query
            ->orderBy('stocks.id', 'desc')
            ->offset($start)
            ->limit($length)
            ->get([
                'stocks.id',
                'assets.type as asset_type',
                'stocks.model',
                'stocks.serial_no',
                'stocks.purchase_date',
                'stocks.expiry_date',
                'stocks.status',
                'stocks.created_at',
            ]);

        $user = $request->user();
        $canEdit = $user && ($user->isSuperAdmin() || $user->hasRole('admin'));
        $canDelete = $user?->isSuperAdmin() ?? false;

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $stocks->map(fn ($stock) => [
                'id' => (int) $stock->id,
                'asset_type' => $stock->asset_type ?? '-',
                'model' => $stock->model ?? '-',
                'serial_no' => $stock->serial_no ?? '-',
                'purchase_date' => $stock->purchase_date ?? '-',
                'expiry_date' => $stock->expiry_date ?? '-',
                'status' => $stock->status ?? '-',
                'created_at' => $stock->created_at ?? '-',
                'can_edit' => (bool) $canEdit,
                'can_delete' => $canDelete,
            ])->values(),
        ]);
    }
    //Fetch Asset List data rom database and passing it to the stockList Dropdown view
    function FetchAssetTypeList() {
        $AssetList = DB::table('assets')->select()->get();
        return view('addStock', ['assetlist' => $AssetList]);

    }
    //Fetch Asset List data rom database and passing it to the asset issuance view
    function AssetListIssuance() {
        $AssetList = Stock::with('GetAsset')->where('status', Stock::STATUS_IN_STOCK)->get();
        $empList = Employee::with('GetDepartment')->where('status', 'Active')->get();
        $locations = Location::active()->orderBy('name')->get();
        $locationDepartments = Location::active()->with('departments:id,dep_name')->get()
            ->mapWithKeys(fn (Location $location) => [$location->id => $location->departments->values()]);
        return view('addIssuance', [
            'assetlist' => $AssetList,
            'emplist' => $empList,
            'locations' => $locations,
            'locationDepartments' => $locationDepartments,
        ]);

    }
    // Fetching issuance data from database and passing it to the issuanceInfo view
    function IssuanceList() {
        return view('issuanceList');
    }

    public function IssuanceListing(Request $request): JsonResponse
    {
        $query = Issuance::query()
            ->leftJoin('stocks', 'stocks.id', '=', 'issuances.stock_id')
            ->leftJoin('assets', 'assets.id', '=', 'stocks.asset_id')
            ->leftJoin('employees', 'employees.id', '=', 'issuances.employee_id')
            ->leftJoin('departments as employee_departments', 'employee_departments.id', '=', 'employees.department_id')
            ->leftJoin('departments as assigned_departments', 'assigned_departments.id', '=', 'issuances.department_id')
            ->leftJoin('locations', 'locations.id', '=', 'issuances.location_id')
            ->whereNull('issuances.return_date')
            ->select('issuances.*')
            ->with('getStock.getAsset', 'getEmployee.getDepartment', 'assignedLocation', 'assignedDepartment');

        $recordsTotal = (clone $query)->count('issuances.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('issuances.assignment_type', 'like', $like)
                    ->orWhere('employees.emp_name', 'like', $like)
                    ->orWhere('issuances.location', 'like', $like)
                    ->orWhere('locations.name', 'like', $like)
                    ->orWhere('assigned_departments.dep_name', 'like', $like)
                    ->orWhere('employee_departments.dep_name', 'like', $like)
                    ->orWhere('assets.type', 'like', $like)
                    ->orWhere('stocks.model', 'like', $like)
                    ->orWhere('stocks.serial_no', 'like', $like)
                    ->orWhere('stocks.status', 'like', $like)
                    ->orWhere('issuances.issuance_date', 'like', $like);
            });
        }

        $recordsFiltered = (clone $query)->count('issuances.id');
        $columnMap = [
            'assignment_type_label' => "CASE WHEN issuances.assignment_type IS NOT NULL THEN issuances.assignment_type WHEN issuances.employee_id IS NOT NULL THEN 'employee' ELSE 'location' END",
            'assigned_to' => "COALESCE(NULLIF(employees.emp_name, ''), NULLIF(locations.name, ''), issuances.location)",
            'department_display' => 'COALESCE(assigned_departments.dep_name, employee_departments.dep_name)',
            'asset_type' => 'assets.type',
            'model' => 'stocks.model',
            'serial_no' => 'stocks.serial_no',
            'issuance_date' => 'issuances.issuance_date',
            'status' => 'stocks.status',
            'location_display' => "COALESCE(NULLIF(locations.name, ''), NULLIF(issuances.location, ''), '-')",
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderByRaw($columnMap[$orderColumn].' '.$orderDirection);
        } else {
            $query->orderByDesc('issuances.issuance_date');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $issuances = $query
            ->orderByDesc('issuances.id')
            ->offset($start)
            ->limit($length)
            ->get();

        $user = $request->user();
        $canEdit = $user?->can('inventory.manage') ?? false;
        $canDelete = $user?->isSuperAdmin() ?? false;

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $issuances->map(function (Issuance $issuance) use ($canEdit, $canDelete) {
                $stock = $issuance->getStock;

                return [
                    'id' => (int) $issuance->id,
                    'assignment_type_label' => $issuance->assignment_type_label,
                    'assigned_to' => $issuance->getEmployee?->emp_name ?? $issuance->location_display,
                    'employee_name' => $issuance->getEmployee?->emp_name ?? '-',
                    'department_display' => $issuance->department_display,
                    'asset_type' => $stock?->getAsset?->type ?? '-',
                    'model' => $stock?->model ?? '-',
                    'serial_no' => $stock?->serial_no ?? '-',
                    'issuance_date' => $issuance->issuance_date?->format('d-M-Y') ?? '-',
                    'issuance_date_iso' => $issuance->issuance_date?->format('Y-m-d') ?? '',
                    'status' => $stock?->status ?? '-',
                    'location_display' => $issuance->location_display,
                    'can_edit' => (bool) $canEdit,
                    'can_return' => (bool) $canEdit,
                    'can_delete' => $canDelete,
                ];
            })->values(),
        ]);
    }

    function ReturnList() {
        return view('stockReturn');
    }

    public function StockReturnListing(Request $request): JsonResponse
    {
        return $this->IssuanceListing($request);
    }

    function IssuanceHistory(Request $request) {
        return view('issuanceHistory', [
            'employees' => Employee::with('GetDepartment')->orderBy('emp_name')->get(),
            'assets' => Asset::orderBy('type')->get(),
            'stocks' => Stock::with('getAsset')->orderBy('serial_no')->get(),
        ]);
    }

    public function IssuanceHistoryListing(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer', 'min:1'],
            'asset_id' => ['nullable', 'integer', 'min:1'],
            'stock_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:issued,returned'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = $this->issuanceHistoryQuery($filters);
        $recordsTotal = (clone $query)->count('issuances.id');
        $issuedCount = (clone $query)->whereNull('issuances.return_date')->count('issuances.id');
        $returnedCount = (clone $query)->whereNotNull('issuances.return_date')->count('issuances.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('issuances.assignment_type', 'like', $like)
                    ->orWhere('employees.emp_name', 'like', $like)
                    ->orWhere('employees.designation', 'like', $like)
                    ->orWhere('employee_departments.dep_name', 'like', $like)
                    ->orWhere('assigned_departments.dep_name', 'like', $like)
                    ->orWhere('locations.name', 'like', $like)
                    ->orWhere('issuances.location', 'like', $like)
                    ->orWhere('assets.type', 'like', $like)
                    ->orWhere('stocks.model', 'like', $like)
                    ->orWhere('stocks.serial_no', 'like', $like)
                    ->orWhere('issuances.issuance_date', 'like', $like)
                    ->orWhere('issuances.return_date', 'like', $like)
                    ->orWhereRaw("CASE WHEN issuances.return_date IS NULL THEN 'Issued' ELSE 'Returned' END LIKE ?", [$like]);
            });
        }

        $recordsFiltered = (clone $query)->count('issuances.id');
        $columnMap = [
            'assignment_type_label' => "CASE WHEN issuances.assignment_type IS NOT NULL THEN issuances.assignment_type WHEN issuances.employee_id IS NOT NULL THEN 'employee' ELSE 'location' END",
            'assigned_to' => "COALESCE(NULLIF(employees.emp_name, ''), NULLIF(locations.name, ''), issuances.location)",
            'designation' => 'employees.designation',
            'department_display' => 'COALESCE(assigned_departments.dep_name, employee_departments.dep_name)',
            'asset_type' => 'assets.type',
            'model' => 'stocks.model',
            'serial_no' => 'stocks.serial_no',
            'issuance_date' => 'issuances.issuance_date',
            'return_date' => 'issuances.return_date',
            'location_display' => "COALESCE(NULLIF(locations.name, ''), NULLIF(issuances.location, ''), '-')",
            'history_status' => "CASE WHEN issuances.return_date IS NULL THEN 'Issued' ELSE 'Returned' END",
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $stockFilterApplied = ! empty($filters['stock_id']);

        if (isset($columnMap[$orderColumn])) {
            $query->orderByRaw($columnMap[$orderColumn].' '.$orderDirection)
                ->orderBy('issuances.id', $orderDirection);
        } elseif ($stockFilterApplied) {
            $query->orderBy('issuances.issuance_date')->orderBy('issuances.id');
        } else {
            $query->orderByDesc('issuances.issuance_date')->orderByDesc('issuances.id');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $history = $query
            ->offset($start)
            ->limit($length)
            ->get();

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'summary' => [
                'total' => $recordsTotal,
                'issued' => $issuedCount,
                'returned' => $returnedCount,
            ],
            'data' => $history->map(function (Issuance $issuance) {
                $stock = $issuance->getStock;

                return [
                    'id' => (int) $issuance->id,
                    'assignment_type_label' => $issuance->assignment_type_label,
                    'assigned_to' => $issuance->getEmployee?->emp_name ?? $issuance->location_display,
                    'designation' => $issuance->getEmployee?->designation ?? '-',
                    'department_display' => $issuance->department_display,
                    'asset_type' => $stock?->getAsset?->type ?? '-',
                    'model' => $stock?->model ?? '-',
                    'serial_no' => $stock?->serial_no ?? '-',
                    'issuance_date' => $issuance->issuance_date?->format('d-M-Y') ?? '-',
                    'return_date' => $issuance->return_date?->format('d-M-Y') ?? '-',
                    'held_for' => $issuance->held_for,
                    'location_display' => $issuance->location_display,
                    'history_status' => $issuance->history_status,
                ];
            })->values(),
        ]);
    }

    private function issuanceHistoryQuery(array $filters)
    {
        $query = Issuance::query()
            ->leftJoin('stocks', 'stocks.id', '=', 'issuances.stock_id')
            ->leftJoin('assets', 'assets.id', '=', 'stocks.asset_id')
            ->leftJoin('employees', 'employees.id', '=', 'issuances.employee_id')
            ->leftJoin('departments as employee_departments', 'employee_departments.id', '=', 'employees.department_id')
            ->leftJoin('departments as assigned_departments', 'assigned_departments.id', '=', 'issuances.department_id')
            ->leftJoin('locations', 'locations.id', '=', 'issuances.location_id')
            ->select('issuances.*')
            ->with('getStock.getAsset', 'getEmployee.getDepartment', 'assignedLocation', 'assignedDepartment');

        if (! empty($filters['employee_id'])) {
            $query->where('issuances.employee_id', $filters['employee_id']);
        }
        if (! empty($filters['stock_id'])) {
            $query->where('issuances.stock_id', $filters['stock_id']);
        } elseif (! empty($filters['asset_id'])) {
            $query->where('stocks.asset_id', $filters['asset_id']);
        }
        if (! empty($filters['from_date'])) {
            $query->whereDate('issuances.issuance_date', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('issuances.issuance_date', '<=', $filters['to_date']);
        }
        if (($filters['status'] ?? null) === 'issued') {
            $query->whereNull('issuances.return_date');
        } elseif (($filters['status'] ?? null) === 'returned') {
            $query->whereNotNull('issuances.return_date');
        }

        return $query;
    }
    // Fetching user data from database and passing it to the userList view  (Not in use)  -- This is for admin only to view all users.  Not for regular users.  --
    function UserList() {
        return view('user');
    }

    public function UserListing(Request $request): JsonResponse
    {
        $query = User::query()->with('roles');
        $recordsTotal = (clone $query)->count('users.id');
        $search = trim((string) $request->input('search.value', ''));

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like) {
                $builder->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.created_at', 'like', $like)
                    ->orWhereRaw("CASE WHEN users.is_active = 1 THEN 'Active' ELSE 'Inactive' END LIKE ?", [$like])
                    ->orWhereHas('roles', function ($roleQuery) use ($like) {
                        $roleQuery->where('roles.name', 'like', $like);
                    });
            });
        }

        $recordsFiltered = (clone $query)->count('users.id');
        $columnMap = [
            'name' => 'users.name',
            'email' => 'users.email',
            'status' => 'users.is_active',
            'created_at' => 'users.created_at',
        ];
        $orderColumnIndex = (int) $request->input('order.0.column', -1);
        $orderColumn = (string) $request->input("columns.{$orderColumnIndex}.name", '');
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($columnMap[$orderColumn])) {
            $query->orderBy($columnMap[$orderColumn], $orderDirection);
        } else {
            $query->orderByDesc('users.created_at');
        }

        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));
        $users = $query
            ->orderByDesc('users.id')
            ->offset($start)
            ->limit($length)
            ->get();
        $canEdit = $request->user()?->can('users.manage') ?? false;

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $users->map(fn (User $user) => [
                'id' => (int) $user->id,
                'name' => $user->name ?? '-',
                'email' => $user->email ?? '-',
                'role_label' => $user->role_label,
                'is_active' => (bool) $user->is_active,
                'created_at' => $user->created_at?->format('Y-m-d H:i:s') ?? '-',
                'can_edit' => (bool) $canEdit,
            ])->values(),
        ]);
    }

}
