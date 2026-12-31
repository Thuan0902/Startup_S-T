<?php

namespace App\Http\Controllers;

use App\Models\ClickAnalytic;
use App\Models\UserSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AnalyticsController extends Controller
{
    public function recordClick(Request $request)
    {
        $validated = $request->validate([
            'item_type' => 'required|string|max:50',
            'item_id' => 'required|integer',
            'page_url' => 'nullable|string|max:2048',
        ]);

        ClickAnalytic::create([
            'user_id' => Auth::id(),
            'session_id' => $request->session()->get('analytics_session_id'),
            'ip_address' => $request->ip(),
            'item_type' => $validated['item_type'],
            'item_id' => $validated['item_id'],
            'page_url' => $validated['page_url'] ?? null,
            'user_agent' => $request->userAgent(),
            'clicked_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    public function startSession(Request $request)
    {
        $session = UserSession::create([
            'user_id' => Auth::id(),
            'session_id' => Str::random(40),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'started_at' => now(),
        ]);

        $request->session()->put('analytics_session_id', $session->session_id);

        return response()->json(['session_id' => $session->session_id]);
    }

    public function endSession(Request $request)
    {
        $sessionId = $request->session()->get('analytics_session_id');
        if ($sessionId) {
            $session = UserSession::where('session_id', $sessionId)->first();
            if ($session && ! $session->ended_at) {
                $endedAt = now();
                $session->update([
                    'ended_at' => $endedAt,
                    'duration_seconds' => $endedAt->diffInSeconds($session->started_at),
                    'total_clicks' => ClickAnalytic::where('session_id', $session->session_id)->count(),
                ]);
            }

            $request->session()->forget('analytics_session_id');
        }

        return response()->json(['success' => true]);
    }

    public function getDailyStats()
    {
        $today = Carbon::today();
        $tomorrow = Carbon::tomorrow();

        $sessions = UserSession::where('started_at', '>=', $today)
            ->where('started_at', '<', $tomorrow);
        $clicksByType = ClickAnalytic::where('clicked_at', '>=', $today)
            ->where('clicked_at', '<', $tomorrow)
            ->selectRaw('item_type, COUNT(*) as count')
            ->groupBy('item_type')
            ->pluck('count', 'item_type');

        return response()->json([
            'total_visitors' => (clone $sessions)->count(),
            'total_time_minutes' => round(((clone $sessions)->sum('duration_seconds') ?: 0) / 60, 2),
            'total_clicks' => $clicksByType->sum(),
            'clicks_by_type' => $clicksByType,
        ]);
    }

    public function getStats(Request $request)
    {
        $period = $request->get('period', 'day'); // day, week, month, year

        $startDate = match($period) {
            'week' => Carbon::now()->startOfWeek(),
            'month' => Carbon::now()->startOfMonth(),
            'year' => Carbon::now()->startOfYear(),
            default => Carbon::now()->startOfDay(),
        };

        $endDate = Carbon::now();

        $stats = UserSession::whereBetween('started_at', [$startDate, $endDate])
            ->selectRaw('DATE(started_at) as date')
            ->selectRaw('COUNT(*) as visitors')
            ->selectRaw('SUM(duration_seconds) as total_time')
            ->selectRaw('SUM(total_clicks) as clicks')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json($stats);
    }

    // Lấy thống kê 3 ngày gần nhất
    public function getThreeDayStats()
    {
        $stats = [];
        for ($i = 2; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->startOfDay();
            $endDate = $date->clone()->addDay();

            $clicksByType = ClickAnalytic::where('clicked_at', '>=', $date)
                ->where('clicked_at', '<', $endDate)
                ->selectRaw("item_type, COUNT(*) as count")
                ->groupBy('item_type')
                ->pluck('count', 'item_type');

            $stats[] = [
                'date' => $date->format('Y-m-d'),
                'date_display' => $date->format('d/m/Y'),
                'article_clicks' => (int) ($clicksByType['article'] ?? 0),
                'product_clicks' => (int) ($clicksByType['product'] ?? 0),
                'total_clicks' => $clicksByType->sum(),
            ];
        }

        return response()->json($stats);
    }

    public function exportDailyData(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = Carbon::createFromFormat('!Y-m-d', $validated['date'] ?? now()->format('Y-m-d'));
        $nextDate = $date->copy()->addDay();
        $handle = fopen('php://temp', 'r+');

        fwrite($handle, "=== USER SESSIONS ===\n");
        fputcsv($handle, ['ID', 'User ID', 'Started at', 'Ended at', 'Duration seconds', 'Total clicks']);
        UserSession::where('started_at', '>=', $date)->where('started_at', '<', $nextDate)
            ->orderBy('id')->each(function (UserSession $session) use ($handle) {
                fputcsv($handle, [$session->id, $session->user_id, $session->started_at, $session->ended_at, $session->duration_seconds, $session->total_clicks]);
            });

        fwrite($handle, "\n=== CLICK ANALYTICS ===\n");
        fputcsv($handle, ['ID', 'User ID', 'Item type', 'Item ID', 'Clicked at']);
        ClickAnalytic::where('clicked_at', '>=', $date)->where('clicked_at', '<', $nextDate)
            ->orderBy('id')->each(function (ClickAnalytic $click) use ($handle) {
                fputcsv($handle, [$click->id, $click->user_id, $click->item_type, $click->item_id, $click->clicked_at]);
            });

        rewind($handle);
        $contents = stream_get_contents($handle);
        fclose($handle);

        return response($contents, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="analytics_'.$date->format('Y-m-d').'.csv"',
        ]);
    }
}
