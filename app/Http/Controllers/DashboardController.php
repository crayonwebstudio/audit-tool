<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Show the Dashboard page.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Check if the user has the role '0' (assuming role '0' means not an admin)
        if ($request->user() && $request->user()->role == 0) {
            // Check if the user has not been verified by admin
            if ($request->user()->verified_by_admin !== 1) {
                // Log the user out and redirect to the login page with an error message
                Auth::logout();
                return redirect()->route('login')
                    ->with('error', __('User is not verified by admin'));
            }
        }

        // If the user previously selected a plan
        if (!empty($request->session()->get('plan_redirect'))) {
            return redirect()->route('checkout.index', ['id' => $request->session()->get('plan_redirect')['id'], 'interval' => $request->session()->get('plan_redirect')['interval']]);
        }

        $latestReports = Report::where('user_id', $request->user()->id)
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $latestProjects = Report::select([DB::raw("`project` as `name`, SUBSTRING_INDEX(GROUP_CONCAT(`created_at` ORDER BY `created_at` ASC), ',', 1) AS `created_at`, COUNT(*) as `reports`, SUM(`score`) as `score`")])->where('user_id', $request->user()->id)
            ->groupBy('project')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $goodReportsCount = Report::where('user_id', $request->user()->id)
            ->ofScore('good')
            ->count();

        $decentReportsCount = Report::where('user_id', $request->user()->id)
            ->ofScore('decent')
            ->count();

        $badReportsCount = Report::where('user_id', $request->user()->id)
            ->ofScore('bad')
            ->count();

        return view('dashboard.index', ['latestReports' => $latestReports, 'latestProjects' => $latestProjects, 'goodReportsCount' => $goodReportsCount, 'decentReportsCount' => $decentReportsCount, 'badReportsCount' => $badReportsCount]);
    }
}
