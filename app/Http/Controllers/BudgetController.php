<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    // ─── GET /api/budgets ─────────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $month = now()->startOfMonth()->toDateString();

        $budgets = Budget::where('user_id', $request->user()->id)
            ->whereYear('month', now()->year)
            ->whereMonth('month', now()->month)
            ->get();

        return response()->json(['budgets' => $budgets]);
    }

    // ─── POST /api/budgets ────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'category_id' => 'nullable|integer|exists:categories,id',
            'month' => 'required|date',
        ]);

        $month = Carbon::parse($validated['month'])
            ->startOfMonth()
            ->toDateString();

        // Upsert — one budget per user/category/month
        $budget = Budget::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'category_id' => $validated['category_id'] ?? null,
                'month' => $month,
            ],
            [
                'amount' => $validated['amount'],
            ]
        );

        return response()->json([
            'message' => 'Budget enregistré.',
            'budget' => $budget,
        ], 201);
    }

    // ─── DELETE /api/budgets/{id} ─────────────────────────────────
    public function destroy(Request $request, $id): JsonResponse
    {
        $budget = Budget::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $budget->delete();

        return response()->json(['message' => 'Budget supprimé.']);
    }
}
