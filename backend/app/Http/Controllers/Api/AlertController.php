<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        
        $alerts = $user->alerts()
            ->with('keyword')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $alerts
        ]);
    }

    public function unreadCount(Request $request)
    {
        $user = $request->user();
        $count = $user->alerts()->where('is_read', false)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'unread_count' => $count
            ]
        ]);
    }

    public function markAsRead(Request $request, $id)
    {
        $user = $request->user();
        $alert = $user->alerts()->findOrFail($id);

        $alert->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Bildirim okundu olarak işaretlendi'
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $user = $request->user();
        $user->alerts()->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Tüm bildirimler okundu olarak işaretlendi'
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $alert = $user->alerts()->findOrFail($id);

        $alert->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bildirim silindi'
        ]);
    }

    public function getByType(Request $request, $type)
    {
        $user = $request->user();
        
        $alerts = $user->alerts()
            ->where('type', $type)
            ->with('keyword')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $alerts
        ]);
    }

    public function getStats(Request $request)
    {
        $user = $request->user();
        
        $stats = [
            'total_alerts' => $user->alerts()->count(),
            'unread_alerts' => $user->alerts()->where('is_read', false)->count(),
            'alerts_by_type' => $user->alerts()
                ->selectRaw('type, count(*) as count')
                ->groupBy('type')
                ->pluck('count', 'type'),
            'recent_alerts' => $user->alerts()
                ->with('keyword')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}

