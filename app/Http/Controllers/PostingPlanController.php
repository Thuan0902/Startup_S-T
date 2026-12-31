<?php

namespace App\Http\Controllers;

use App\Models\PostingPlan;
use App\Services\PostingEntitlementService;
use Illuminate\Support\Facades\Auth;

class PostingPlanController extends Controller
{
    public function index(PostingEntitlementService $entitlements)
    {
        $plans = PostingPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->get();
        $postingSummary = Auth::check() ? $entitlements->summary(Auth::user()) : null;

        return view('plans.index', compact('plans', 'postingSummary'));
    }
}
