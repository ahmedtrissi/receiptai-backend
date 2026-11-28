<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Receipt;
use App\Models\GroqCall;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AdminController extends Controller
{
    // ── Login page
    public function loginPage()
    {
        if (session('admin_user')) return redirect('/admin');
        return view('admin.login');
    }

    // ── Login submit
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)
            ->where('role', 'admin')
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => 'Identifiants incorrects.']);
        }

        session(['admin_user' => [
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => $user->role,
        ]]);

        return redirect('/admin');
    }

    // ── Logout
    public function logout()
    {
        session()->forget('admin_user');
        return redirect('/admin/login');
    }

    // ── Dashboard
    public function dashboard()
    {
        $costPerToken       = (float) env('GROQ_COST_PER_TOKEN',        0.00000011);
        $costPerOutputToken = (float) env('GROQ_COST_PER_OUTPUT_TOKEN', 0.00000034);

        $totalUsers    = User::count();
        $totalReceipts = Receipt::count();

        $callsToday = GroqCall::whereDate('created_at', today())->count();
        $callsMonth = GroqCall::whereYear('created_at',  now()->year)
            ->whereMonth('created_at', now()->month)->count();

        $inputTokensMonth  = GroqCall::whereYear('created_at',  now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('input_tokens');
        $outputTokensMonth = GroqCall::whereYear('created_at',  now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('output_tokens');

        $costMonth = ($inputTokensMonth  * $costPerToken) +
                     ($outputTokensMonth * $costPerOutputToken);

        $recentUsers = User::latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalUsers', 'totalReceipts',
            'callsToday', 'callsMonth',
            'costMonth', 'recentUsers'
        ));
    }

    // ── Users list
    public function users(Request $request)
    {
        $users = User::withCount('receipts')
            ->latest()
            ->paginate(15);

        return view('admin.users', compact('users'));
    }

    // ── Delete user
    public function deleteUser($id)
    {
        $admin = session('admin_user');
        if ($id == $admin['id']) {
            return back()->withErrors(['error' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }
        User::findOrFail($id)->delete();
        return back()->with('success', 'Utilisateur supprimé.');
    }

    // ── API Usage page
    public function apiUsage()
    {
        $costPerToken       = (float) env('GROQ_COST_PER_TOKEN',        0.00000011);
        $costPerOutputToken = (float) env('GROQ_COST_PER_OUTPUT_TOKEN', 0.00000034);

        $callsToday = GroqCall::whereDate('created_at', today())->count();
        $callsMonth = GroqCall::whereYear('created_at',  now()->year)
            ->whereMonth('created_at', now()->month)->count();
        $callsTotal = GroqCall::count();

        $inputTokensToday  = GroqCall::whereDate('created_at', today())->sum('input_tokens');
        $outputTokensToday = GroqCall::whereDate('created_at', today())->sum('output_tokens');

        $inputTokensMonth  = GroqCall::whereYear('created_at',  now()->year)
            ->whereMonth('created_at', now()->month)->sum('input_tokens');
        $outputTokensMonth = GroqCall::whereYear('created_at',  now()->year)
            ->whereMonth('created_at', now()->month)->sum('output_tokens');

        $inputTokensTotal  = GroqCall::sum('input_tokens');
        $outputTokensTotal = GroqCall::sum('output_tokens');

        $costToday = ($inputTokensToday  * $costPerToken) +
                     ($outputTokensToday * $costPerOutputToken);
        $costMonth = ($inputTokensMonth  * $costPerToken) +
                     ($outputTokensMonth * $costPerOutputToken);
        $costTotal = ($inputTokensTotal  * $costPerToken) +
                     ($outputTokensTotal * $costPerOutputToken);

        // Last 7 days chart data
        $last7 = collect(range(6, 0))->map(function ($daysAgo) {
            $date = now()->subDays($daysAgo);
            return [
                'date'  => $date->format('d/m'),
                'calls' => GroqCall::whereDate('created_at', $date)->count(),
            ];
        });

        $recentCalls = GroqCall::with('user')
            ->latest()->take(20)->get();

        return view('admin.api-usage', compact(
            'callsToday', 'callsMonth', 'callsTotal',
            'costToday', 'costMonth', 'costTotal',
            'costPerToken', 'costPerOutputToken',
            'inputTokensTotal', 'outputTokensTotal',
            'last7', 'recentCalls'
        ));
    }

    // ── Settings page
    public function settings()
    {
        $costPerToken       = env('GROQ_COST_PER_TOKEN',        0.00000011);
        $costPerOutputToken = env('GROQ_COST_PER_OUTPUT_TOKEN', 0.00000034);
        return view('admin.settings', compact('costPerToken', 'costPerOutputToken'));
    }

    // ── Save settings
    public function saveSettings(Request $request)
    {
        $request->validate([
            'cost_per_token'        => 'required|numeric|min:0',
            'cost_per_output_token' => 'required|numeric|min:0',
        ]);

        $this->updateEnv('GROQ_COST_PER_TOKEN',        $request->cost_per_token);
        $this->updateEnv('GROQ_COST_PER_OUTPUT_TOKEN', $request->cost_per_output_token);

        return back()->with('success', 'Paramètres sauvegardés.');
    }

    private function updateEnv(string $key, string $value): void
    {
        $path    = base_path('.env');
        $content = file_get_contents($path);

        if (str_contains($content, "$key=")) {
            $content = preg_replace("/^$key=.*/m", "$key=$value", $content);
        } else {
            $content .= "\n$key=$value";
        }

        file_put_contents($path, $content);
    }
}
