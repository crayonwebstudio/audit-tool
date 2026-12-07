<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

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
                Auth::logout(); // Ensure the user is logged out before redirecting
                return redirect()->route('login') // Redirect to login route
                    ->with('error', __('User is not verified by admin')); // Display error message
            }
        }
        $latestReports = Report::where('user_id', $request->user()->id)->orWhere('permission',1)
            ->orderBy('id', 'desc')
            // ->where('status', 1)
            ->limit(5)
            ->get();

        // $underperformingReports = Report::where('user_id', $request->user()->id)
        //     ->where('result', '<>', 1)
        //     ->orderBy('result', 'asc')
        //     ->limit(5)
        //     ->get();


        // Define the score ranges as arrays
        $perfect_result = [97, 97]; // Score range for 'perfect'
        $great_result = [88, 96];   // Score range for 'great'
        $good_result = [78, 87];    // Score range for 'good'
        $acceptable_result = [68, 77]; // Score range for 'acceptable'
        $needs_improvement_result = [58, 67]; // Score range for 'acceptable'
        $fail_result = [0, 57];     // Score range for 'fail'

        // Query for 'perfect' reports count
        $perfectReportsCount = Report::where('user_id', $request->user()->id)
            // ->where('status', 1)
            ->when($perfect_result, function ($query) use ($perfect_result) {
                return $query->whereBetween('result', $perfect_result); // Make sure this is an array
            })
            ->count();

        // Query for 'great' reports count
        $greatReportsCount = Report::where('user_id', $request->user()->id)
            // ->where('status', 1)
            ->when($great_result, function ($query) use ($great_result) {
                return $query->whereBetween('result', $great_result); // Ensure this is an array
            })
            ->count();

        // Query for 'good' reports count
        $goodReportsCount = Report::where('user_id', $request->user()->id)
            // ->where('status', 1)
            ->when($good_result, function ($query) use ($good_result) {
                return $query->whereBetween('result', $good_result); // Ensure this is an array
            })
            ->count();

        // Query for 'acceptable' reports count
        $acceptableReportsCount = Report::where('user_id', $request->user()->id)
            // ->where('status', 1)
            ->when($acceptable_result, function ($query) use ($acceptable_result) {
                return $query->whereBetween('result', $acceptable_result); // Ensure this is an array
            })
            ->count();

        // Query for 'needs_improvement' reports count
        $needs_improvementReportsCount = Report::where('user_id', $request->user()->id)
            // ->where('status', 1)
            ->when($needs_improvement_result, function ($query) use ($needs_improvement_result) {
                return $query->whereBetween('result', $needs_improvement_result); // Ensure this is an array
            })
            ->count();


        // Query for 'fail' reports count
        $failReportsCount = Report::where('user_id', $request->user()->id)
            // ->where('status', 1)
            ->when($fail_result, function ($query) use ($fail_result) {
                return $query->whereBetween('result', $fail_result); // Ensure this is an array
            })
            ->count();


        // $userlist = User::withTrashed()->select('name', 'email', 'email_verified_at')->get();
        $userlist = User::withTrashed()->select('*')->get();

        return view('dashboard.index', ['latestReports' => $latestReports,  'perfectReportsCount' => $perfectReportsCount, 'greatReportsCount' => $greatReportsCount, 'goodReportsCount' => $goodReportsCount, 'acceptableReportsCount' => $acceptableReportsCount, 'needs_improvementReportsCount' => $needs_improvementReportsCount, 'failReportsCount' => $failReportsCount, 'userlist' => $userlist]);
    }
}
