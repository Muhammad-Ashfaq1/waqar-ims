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
        $departments = Department::all();
        return view('departmentInfo', ['depdata' => $departments]);
    }

    // Fetching department data from database and passing it to the Employee Dropdown view
    function FetchDepartmentList() {
        $depList = DB::table('departments')->select()->get();
        return view('addEmployee', ['depdata' => $depList]);
    }

    // Fetching employee data from database and passing it to the employeeInfo view
    function EmployeeList() {
        $employees = Employee::with('GetDepartment')->get();
        return view('employeeInfo', ['empdata' => $employees]);

    }

    // Fetching asset type data from database and passing it to the assetType view
    function FetchAssetList(){
        $assets = Asset::select()->get();
        return view('assetType', ['assetdata' => $assets]);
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
        $query = Issuance::with('getStock.getAsset', 'getEmployee.getDepartment', 'assignedLocation', 'assignedDepartment');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->filled('stock_id')) {
            $query->where('stock_id', $request->stock_id);
        } elseif ($request->filled('asset_id')) {
            $query->whereHas('getStock', function ($stockQuery) use ($request) {
                $stockQuery->where('asset_id', $request->asset_id);
            });
        }
        if ($request->filled('from_date')) {
            $query->whereDate('issuance_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('issuance_date', '<=', $request->to_date);
        }
        if ($request->status === 'issued') {
            $query->whereNull('return_date');
        } elseif ($request->status === 'returned') {
            $query->whereNotNull('return_date');
        }

        if ($request->filled('stock_id')) {
            $query->orderBy('issuance_date')->orderBy('id');
        } else {
            $query->orderByDesc('issuance_date')->orderByDesc('id');
        }

        $history = $query->get();
        $selectedStock = $request->filled('stock_id')
            ? Stock::with('getAsset')->find($request->stock_id)
            : null;

        return view('issuanceHistory', [
            'history' => $history,
            'employees' => Employee::with('GetDepartment')->orderBy('emp_name')->get(),
            'assets' => Asset::orderBy('type')->get(),
            'stocks' => Stock::with('getAsset')->orderBy('serial_no')->get(),
            'selectedStock' => $selectedStock,
            'issuedCount' => $history->whereNull('return_date')->count(),
            'returnedCount' => $history->whereNotNull('return_date')->count(),
        ]);
    }
    // Fetching user data from database and passing it to the userList view  (Not in use)  -- This is for admin only to view all users.  Not for regular users.  --
    function UserList() {
        $users = User::with('roles')->get();
        return view('user', ['userdata' => $users]);
    }

}
