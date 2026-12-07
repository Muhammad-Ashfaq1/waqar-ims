<?php

namespace App\Http\Controllers;

use App\Models\Issuance;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeleteDataController extends Controller
{
    public function destroyStock(Request $request, int $id)
    {
        $this->ensureSuperAdmin($request);

        if (! $this->deleteStocks([$id])) {
            toastr()->error('Stock cannot be deleted while it has an active issuance.');

            return redirect('stocklist');
        }

        toastr()->closeButton(true)->addSuccess('Stock and its issuance history have been deleted.');

        return redirect('stocklist');
    }

    public function destroyStocks(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:stocks,id'],
        ]);

        if (! $this->deleteStocks($validated['ids'])) {
            toastr()->error('No stock was deleted. A selected stock has an active issuance.');

            return redirect('stocklist');
        }

        toastr()->closeButton(true)->addSuccess(count($validated['ids']).' stock record(s) and their issuance history have been deleted.');

        return redirect('stocklist');
    }

    public function destroyIssuance(Request $request, int $id)
    {
        $this->ensureSuperAdmin($request);

        if (! $this->deleteIssuances([$id])) {
            toastr()->error('Only active issuance records can be deleted.');

            return redirect('issuance');
        }

        toastr()->closeButton(true)->addSuccess('Issuance has been deleted.');

        return redirect('issuance');
    }

    public function destroyIssuances(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:issuances,id'],
        ]);

        if (! $this->deleteIssuances($validated['ids'])) {
            toastr()->error('No issuance was deleted. Only active issuance records can be deleted.');

            return redirect('issuance');
        }

        toastr()->closeButton(true)->addSuccess(count($validated['ids']).' issuance record(s) have been deleted.');

        return redirect('issuance');
    }

    private function deleteStocks(array $ids): bool
    {
        return DB::transaction(function () use ($ids): bool {
            $stocks = Stock::whereIn('id', $ids)->lockForUpdate()->get();

            if ($stocks->count() !== count($ids)) {
                return false;
            }

            $hasActiveIssuance = Issuance::whereIn('stock_id', $ids)
                ->whereNull('return_date')
                ->exists();

            if ($hasActiveIssuance) {
                return false;
            }

            Issuance::whereIn('stock_id', $ids)->delete();
            Stock::whereIn('id', $ids)->delete();

            return true;
        });
    }

    private function deleteIssuances(array $ids): bool
    {
        return DB::transaction(function () use ($ids): bool {
            $issuances = Issuance::whereIn('id', $ids)->lockForUpdate()->get();

            if ($issuances->count() !== count($ids) || $issuances->contains(fn (Issuance $issuance) => $issuance->return_date !== null)) {
                return false;
            }

            $stockIds = $issuances->pluck('stock_id')->filter()->unique()->values()->all();
            Stock::whereIn('id', $stockIds)->lockForUpdate()->get();

            Issuance::whereIn('id', $ids)->delete();

            $stillIssuedStockIds = Issuance::whereIn('stock_id', $stockIds)
                ->whereNull('return_date')
                ->pluck('stock_id')
                ->unique()
                ->all();
            $availableStockIds = array_values(array_diff($stockIds, $stillIssuedStockIds));

            if ($availableStockIds !== []) {
                Stock::whereIn('id', $availableStockIds)
                    ->where('status', Stock::STATUS_ISSUED)
                    ->update(['status' => Stock::STATUS_IN_STOCK]);
            }

            return true;
        });
    }

    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
    }
}
