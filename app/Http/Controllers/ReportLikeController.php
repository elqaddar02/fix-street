<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportLikeController extends Controller
{
    /**
     * Toggle like status for a report.
     * If the user has liked the report, remove the like.
     * If the user hasn't liked the report, add the like.
     */
    public function toggle(Request $request, Report $report)
    {
        $user = Auth::user();

        // A confirmation means "a neighbour saw it too": the reporter and the
        // moderators confirming would inflate the count the admin relies on.
        if ($report->user_id === $user->id || $user->is_admin) {
            $message = __('report.confirm_not_allowed');

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : redirect()->back()->with('error', $message);
        }

        // "Still there" makes no sense once the problem is solved; the count is history.
        if ($report->status === 'RESOLVED') {
            $message = __('report.confirm_resolved');

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : redirect()->back()->with('error', $message);
        }

        // Check if user has already liked this report
        $like = $report->likes()->where('user_id', $user->id)->first();

        if ($like) {
            // Unlike
            $like->delete();
            $liked = false;
        } else {
            // Like
            $report->likes()->create([
                'user_id' => $user->id,
            ]);
            $liked = true;
        }

        // If it's an AJAX request, return JSON
        if ($request->expectsJson()) {
            return response()->json([
                'liked' => $liked,
                'likes_count' => $report->likes()->count(),
            ]);
        }

        // Otherwise, redirect back
        return redirect()->back()->with('success', __($liked ? 'report.confirmed_flash' : 'report.unconfirmed_flash'));
    }
}
