<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashierGoal;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CashierGoalController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CashierGoal::class);

        $period = $request->input('period', now()->format('Y-m'));

        $cashiers = User::role(['Cashier'])
            ->where('status', 'active')
            ->get(['id', 'name']);

        // Get actual sales for the period — compatible with MySQL and SQLite
        [$year, $month] = explode('-', $period);
        $actuals = Sale::where('status', 'completed')
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->select('cashier_id', DB::raw('SUM(total_amount) as total'))
            ->groupBy('cashier_id')
            ->pluck('total', 'cashier_id');

        $goals = CashierGoal::where('period', $period)
            ->get()
            ->keyBy('cashier_id');

        $rows = $cashiers->map(function (User $cashier) use ($actuals, $goals) {
            $actual = (int) ($actuals[$cashier->id] ?? 0);
            $target = (int) ($goals[$cashier->id]->target_amount ?? 0);

            return [
                'cashier_id'    => $cashier->id,
                'cashier_name'  => $cashier->name,
                'target_amount' => $target,
                'actual_amount' => $actual,
                'progress_pct'  => $target > 0 ? min(100, round($actual / $target * 100)) : null,
            ];
        });

        return Inertia::render('reports/CashierGoals', [
            'rows'   => $rows,
            'period' => $period,
        ]);
    }

    public function upsert(Request $request): JsonResponse
    {
        $this->authorize('create', CashierGoal::class);

        $validated = $request->validate([
            'cashier_id'    => ['required', 'integer', 'exists:users,id'],
            'period'        => ['required', 'string', 'regex:/^\d{4}-\d{2}$/'],
            'target_amount' => ['required', 'integer', 'min:0'],
        ]);

        $goal = CashierGoal::updateOrCreate(
            ['cashier_id' => $validated['cashier_id'], 'period' => $validated['period']],
            ['target_amount' => $validated['target_amount']]
        );

        return response()->json(['goal' => $goal]);
    }
}
