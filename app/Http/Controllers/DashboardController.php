<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Receipt;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $userId = $request->user()->id;
        $selectedMonth = $request->filled('month')
            ? Carbon::createFromFormat('Y-m', $request->query('month'))
            : now();

        $monthStart = $selectedMonth->copy()->startOfMonth();
        $monthEnd = $selectedMonth->copy()->endOfMonth();

        // ── Spending by category for the selected month
        $byCategory = Receipt::where('user_id', $userId)
            ->where('is_archived', false)
            ->whereBetween('receipt_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->whereNotNull('category_id')
            ->with('category')
            ->select('category_id', DB::raw('SUM(total_amount) as total'))
            ->groupBy('category_id')
            ->get()
            ->map(fn ($r) => [
                'slug' => $r->category?->slug ?? 'autre',
                'name' => $r->category?->name ?? 'Autre',
                'icon' => $r->category?->icon ?? '📦',
                'color' => $r->category?->color ?? '#607D8B',
                'total' => (float) $r->total,
            ])
            ->values();

        // ── Total spent for the selected month
        $totalSpent = Receipt::where('user_id', $userId)
            ->where('is_archived', false)
            ->whereBetween('receipt_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('total_amount');

        // ── Global budget for the selected month
        $globalBudget = Budget::where('user_id', $userId)
            ->whereNull('category_id')
            ->whereYear('month', $selectedMonth->year)
            ->whereMonth('month', $selectedMonth->month)
            ->value('amount') ?? 0;

        // ── Recent receipts in the selected month
        $recentReceipts = Receipt::where('user_id', $userId)
            ->where('is_archived', false)
            ->whereBetween('receipt_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->with('category')
            ->latest('receipt_date')
            ->take(5)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'store_name' => $r->store_name,
                'total_amount' => (float) $r->total_amount,
                'receipt_date' => $r->receipt_date?->toDateString(),
                'source' => $r->source,
                'category' => $r->category ? [
                    'name' => $r->category->name,
                    'icon' => $r->category->icon,
                    'color' => $r->category->color,
                ] : null,
            ]);

        // ── Weekly spending buckets for the selected month
        $dailyTotals = Receipt::where('user_id', $userId)
            ->where('is_archived', false)
            ->whereBetween('receipt_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->select(
                DB::raw('DATE(receipt_date) as date'),
                DB::raw('SUM(total_amount) as total')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $weeklyBuckets = [];
        $cursor = $monthStart->copy();
        while ($cursor->lte($monthEnd)) {
            $bucketStart = $cursor->copy();
            $bucketEnd = $cursor->copy()->addDays(6);
            if ($bucketEnd->gt($monthEnd)) {
                $bucketEnd = $monthEnd->copy();
            }

            $weeklyBuckets[$bucketStart->toDateString()] = [
                'week_start' => $bucketStart->toDateString(),
                'week_end' => $bucketEnd->toDateString(),
                'label' => $bucketStart->format('M j').' – '.$bucketEnd->format('M j'),
                'total' => 0.0,
            ];

            $cursor->addDays(7);
        }

        foreach ($dailyTotals as $row) {
            $date = Carbon::parse($row->date);
            $diffDays = $date->diffInDays($monthStart);
            $bucketIndex = intdiv($diffDays, 7);
            $bucketStart = $monthStart->copy()->addDays($bucketIndex * 7)->toDateString();

            if (! isset($weeklyBuckets[$bucketStart])) {
                $bucketStart = array_key_first($weeklyBuckets);
            }

            $weeklyBuckets[$bucketStart]['total'] += (float) $row->total;
        }

        $weekly = array_values($weeklyBuckets);

        return response()->json([
            'selected_month' => $selectedMonth->format('Y-m'),
            'selected_month_label' => $selectedMonth->format('F Y'),
            'year' => $selectedMonth->year,
            'month' => $selectedMonth->month,
            'by_category' => $byCategory,
            'total_spent' => (float) $totalSpent,
            'global_budget' => (float) $globalBudget,
            'budget_progress' => [
                'spent' => (float) $totalSpent,
                'budget' => (float) $globalBudget,
                'percent' => $globalBudget > 0 ? min(100, round($totalSpent / $globalBudget * 100, 2)) : 0,
            ],
            'recent_receipts' => $recentReceipts,
            'weekly' => $weekly,
        ]);
    }
}
