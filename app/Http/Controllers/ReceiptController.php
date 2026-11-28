<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Receipt;
use App\Models\GroqCall;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReceiptController extends Controller
{
    // ─── SCAN (mock response until OpenAI key is ready) ───────────
    public function scan(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => 'required|image|max:10240',
        ]);

        // Store the photo
        $path = $request->file('photo')->store('receipts', 'public');

        // Convert to base64
        $imageFile = $request->file('photo');
        $base64Image = base64_encode(file_get_contents($imageFile->getRealPath()));
        $mimeType = $imageFile->getMimeType();

        $apiKey = env('GROQ_API_KEY');
        $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

        $prompt = 'You are a receipt scanner. Extract information from this receipt and return ONLY valid JSON with no markdown, no code blocks, no explanation:
{"store_name": "name or null", "total_amount": 0.00, "receipt_date": "YYYY-MM-DD", "currency": "MAD", "items": [{"name": "product", "price": 0.00, "quantity": 1}]}
Rules:
- total_amount must always be a number, never null
- receipt_date must always be YYYY-MM-DD format, use today if not visible
- Return ONLY the JSON object, nothing else';

        try {
            $response = \Http::withHeaders([
                'Authorization' => 'Bearer '.$apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(30)->post($apiUrl, [
                'model' => 'meta-llama/llama-4-scout-17b-16e-instruct',
                'max_tokens' => 1000,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => $prompt,
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => "data:{$mimeType};base64,{$base64Image}",
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

            if (! $response->successful()) {
                throw new \Exception('Groq API error: '.$response->body());
            }

            $textResponse = $response->json()['choices'][0]['message']['content'] ?? '';

            // Strip any markdown if model adds it
            preg_match('/\{.*\}/s', $textResponse, $matches);
            $cleanJson = $matches[0] ?? '';

            if (empty($cleanJson)) {
                throw new \Exception('No JSON in response: '.$textResponse);
            }

            $extracted = json_decode($cleanJson, true);

            if (! $extracted) {
                throw new \Exception('JSON parse failed: '.$cleanJson);
            }

            // Normalize date
            $receiptDate = $extracted['receipt_date'] ?? now()->format('Y-m-d');
            try {
                $receiptDate = Carbon::parse($receiptDate)->format('Y-m-d');
            } catch (\Exception $e) {
                $receiptDate = now()->format('Y-m-d');
            }

            // Auto-detect category
// Auto-detect category
$categories = Category::all()->keyBy('slug');
$categoryId = $this->_guessCategory($extracted, $categories);
$category = $categories->first(fn ($c) => $c->id === $categoryId);

                // Log the Groq call ← ADD THIS
                $usage = $response->json()['usage'] ?? [];
                GroqCall::create([
                    'user_id'       => $request->user()->id,
                    'input_tokens'  => $usage['prompt_tokens']    ?? 0,
                    'output_tokens' => $usage['completion_tokens'] ?? 0,
                    'success'       => true,
                ]);

                return response()->json([
                'message' => 'Ticket analysé avec succès.',
                'extracted' => [
                    'store_name' => $extracted['store_name'] ?? null,
                    'total_amount' => (float) ($extracted['total_amount'] ?? 0),
                    'receipt_date' => $receiptDate,
                    'category_id' => $categoryId,
                    'category' => $category ? [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'icon' => $category->icon,
                        'color' => $category->color,
                    ] : null,
                    'items' => $extracted['items'] ?? [],
                    'confidence' => $this->_calculateConfidence($extracted),
                    'photo_path' => $path,
                    'source' => 'scan',
                    'is_mock' => false,
                ],
            ]);

            } catch (\Exception $e) {
                \Log::error('Groq scan error: '.$e->getMessage());

                // Log failed call ← ADD THIS
                GroqCall::create([
                    'user_id' => $request->user()?->id,
                    'success' => false,
                ]);

                $alimentation = Category::where('slug', 'alimentation')->first();

            return response()->json([
                'message' => 'Ticket analysé (mode test).',
                'extracted' => [
                    'store_name' => 'Magasin inconnu',
                    'total_amount' => 0.00,
                    'receipt_date' => now()->format('Y-m-d'),
                    'category_id' => $alimentation?->id ?? 1,
                    'category' => $alimentation ? [
                        'id' => $alimentation->id,
                        'name' => $alimentation->name,
                        'slug' => $alimentation->slug,
                        'icon' => $alimentation->icon,
                        'color' => $alimentation->color,
                    ] : null,
                    'items' => [],
                    'confidence' => 0.0,
                    'photo_path' => $path,
                    'source' => 'scan',
                    'is_mock' => true,
                ],
            ]);
        }
    }
    private function _calculateConfidence(array $extracted): float
{
    $score = 0;

    if (!empty($extracted['store_name'])) {
        $score += 0.3;
    }

    if (
        isset($extracted['total_amount']) &&
        (float)$extracted['total_amount'] > 0
    ) {
        $score += 0.4;
    }

    if (
        !empty($extracted['items']) &&
        count($extracted['items']) > 0
    ) {
        $score += 0.3;
    }

    return min($score, 1.0);
}
    // ── Auto-detect category from receipt content ──────────────────
    private function _guessCategory($extracted, $categories): int
    {
        $text = strtolower(
            ($extracted['store_name'] ?? '').' '.
            collect($extracted['items'] ?? [])->pluck('name')->implode(' ')
        );

        if (preg_match('/pharmacie|medic|sante|clinique|docteur|hopital/', $text)) {
            return $categories->get('sante')?->id ?? 1;
        }
        if (preg_match('/taxi|bus|train|carburant|essence|transport|parking/', $text)) {
            return $categories->get('transport')?->id ?? 1;
        }
        if (preg_match('/ecole|universite|livre|papeterie|fourniture/', $text)) {
            return $categories->get('education')?->id ?? 1;
        }
        if (preg_match('/cinema|restaurant|cafe|jeu|sport|loisir/', $text)) {
            return $categories->get('loisirs')?->id ?? 1;
        }
        if (preg_match('/marjane|carrefour|acima|supermarche|epicerie|boulangerie|marche/', $text)) {
            return $categories->get('alimentation')?->id ?? 1;
        }

        return $categories->get('autre')?->id ?? 1;
    }

    // ─── STORE (save after user confirms) ─────────────────────────
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'store_name' => 'nullable|string|max:255',
            'total_amount' => 'required|numeric|min:0.01',
            'receipt_date' => 'required|date',
            'category_id' => 'nullable|integer|exists:categories,id',
            'items' => 'nullable|array',
            'photo_path' => 'nullable|string',
            'source' => 'required|in:scan,manual',
            'note' => 'nullable|string|max:500',
        ]);

        $receipt = Receipt::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Dépense enregistrée avec succès.',
            'receipt' => $receipt->load('category'),
        ], 201);
    }

    // ─── INDEX (paginated list) ────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'month' => ['nullable', 'date_format:Y-m'],
            'show_archived' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Receipt::query()
            ->where('user_id', $request->user()->id)
            ->with('category')
            ->latest('receipt_date');

        // ── Archived ──────────────────────────────────────────────────
        $showArchived = filter_var($request->query('show_archived', false), FILTER_VALIDATE_BOOLEAN);
        if (! $showArchived) {
            $query->where('is_archived', false);
        }

        // ── Category ──────────────────────────────────────────────────
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        // ── Month ─────────────────────────────────────────────────────
        if ($request->filled('month')) {
            [$year, $month] = explode('-', $request->string('month'));
            $query->whereYear('receipt_date', $year)
                ->whereMonth('receipt_date', $month);
        }

        $receipts = $query
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'data' => $receipts->getCollection()->map(fn (Receipt $r) => [
                'id' => $r->id,
                'store_name' => $r->store_name,
                'total_amount' => $r->total_amount,          // decimal:2 cast
                'receipt_date' => $r->receipt_date->toDateString(),
                'source' => $r->source,                // 'scan' | 'manual'
                'is_archived' => $r->is_archived,
                'photo_url' => $r->photo_path
                                     ? Storage::url($r->photo_path)
                                     : null,
                'category' => $r->category ? [
                    'id' => $r->category->id,
                    'name' => $r->category->name,
                    'slug' => $r->category->slug,
                    'icon' => $r->category->icon,
                    'color' => $r->category->color,
                ] : null,
            ]),
            'meta' => [
                'current_page' => $receipts->currentPage(),
                'last_page' => $receipts->lastPage(),
                'per_page' => $receipts->perPage(),
                'total' => $receipts->total(),
            ],
            'links' => [
                'prev' => $receipts->previousPageUrl(),
                'next' => $receipts->nextPageUrl(),
            ],
        ]);
    }

    // ─── SHOW (single receipt) ─────────────────────────────────────
    public function show(Request $request, $id): JsonResponse
    {
        $receipt = Receipt::where('user_id', $request->user()->id)
            ->with('category')
            ->findOrFail($id);

        $data = $receipt->toArray();
        $data['photo_url'] = $receipt->photo_path
            ? url(Storage::url($receipt->photo_path))
            : null;

        return response()->json(['receipt' => $data]);
    }

    // ─── UPDATE ───────────────────────────────────────────────────
    public function update(Request $request, $id): JsonResponse
    {
        $receipt = Receipt::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'store_name' => 'sometimes|nullable|string|max:255',
            'total_amount' => 'sometimes|numeric|min:0.01',
            'receipt_date' => 'sometimes|date',
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
            'items' => 'sometimes|nullable|array',
            'note' => 'sometimes|nullable|string|max:500',
        ]);

        $receipt->update($validated);

        return response()->json([
            'message' => 'Ticket mis à jour.',
            'receipt' => $receipt->fresh()->load('category'),
        ]);
    }

    // ─── DELETE (soft delete) ─────────────────────────────────────
    public function destroy(Request $request, $id): JsonResponse
    {
        $receipt = Receipt::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $receipt->delete();

        return response()->json(['message' => 'Ticket supprimé.']);
    }

    // ─── ARCHIVE ──────────────────────────────────────────────────
    public function archive(Request $request, $id): JsonResponse
    {
        $receipt = Receipt::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $receipt->update(['is_archived' => ! $receipt->is_archived]);

        return response()->json([
            'message' => $receipt->is_archived
                ? 'Ticket archivé.' : 'Ticket désarchivé.',
            'receipt' => $receipt,
        ]);
    }

    // ─── CATEGORIES ───────────────────────────────────────────────
    public function categories(): JsonResponse
    {
        return response()->json([
            'categories' => Category::all(),
        ]);
    }
}
