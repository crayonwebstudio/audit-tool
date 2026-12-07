<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;
use App\Http\Requests\ValidateReportPasswordRequest;
use App\Models\Report;
use App\Models\ReportData;
use App\Models\User;
use App\Mail\SharePdfMail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Traits\ReportTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use League\Csv as CSV;

class ReportController extends Controller
{
    use ReportTrait;

    /**
     * List the Reports.
     *
     * @param Request $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function index(Request $request)
    {
        // If there's no toast notification
        if ($request->session()->get('toast') == false) {
            // Set the session to a countable object
            $request->session()->put('toast', []);
        }

        $search = $request->input('search');
        $searchBy = in_array($request->input('search_by'), ['url']) ? $request->input('search_by') : 'url';
        $project = $request->input('project');
        $score = $request->input('score');
        // Manual audit score filter, old 97-scale buckets (Perfect 97,
        // Great 88-96, Good 78-87, Acceptable 68-77, Needs Improvement
        // 58-67, Fail 0-57). Separate from the automated `score` filter.
        $resultFilter = $request->input('result');
        $result = null;
        if ($resultFilter == "perfect") {
            $result = [97, 97]; // Assign score range for 'perfect'
        } elseif ($resultFilter == "great") {
            $result = [88, 96]; // Assign score range for 'great'
        } elseif ($resultFilter == "good") {
            $result = [78, 87]; // Assign score range for 'good'
        } elseif ($resultFilter == "acceptable") {
            $result = [68, 77]; // Assign score range for 'acceptable'
        } elseif ($resultFilter == "needs_improvement") {
            $result = [58, 67]; // Assign score range for 'needs improvement'
        } elseif ($resultFilter == "fail") {
            $result = [0, 57]; // Assign score range for 'fail'
        }
        $sortBy = in_array($request->input('sort_by'), ['id', 'generated_at', 'url', 'score', 'manual_result']) ? $request->input('sort_by') : 'id';
        $sort = in_array($request->input('sort'), ['asc', 'desc']) ? $request->input('sort') : 'desc';
        $perPage = in_array($request->input('per_page'), [10, 25, 50, 100]) ? $request->input('per_page') : config('settings.paginate');

        $reports = Report::where('user_id', $request->user()->id)
            ->when($search, function ($query) use ($search, $searchBy) {
                return $query->searchUrl($search);
            })
            ->when($project, function ($query) use ($project) {
                return $query->ofProject($project);
            })
            ->when($score, function ($query) use ($score) {
                return $query->ofScore($score);
            })
            ->when($result, function ($query) use ($result) {
                return $query->whereBetween('manual_result', $result);
            })
            ->orderBy($sortBy, $sort)
            ->paginate($perPage)
            ->appends(['search' => $search, 'search_by' => $searchBy, 'project' => $project, 'score' => $score, 'result' => $resultFilter, 'sort_by' => $sortBy, 'sort' => $sort, 'per_page' => $perPage]);

        $projects = Report::select('project')->where('user_id', $request->user()->id)->groupBy('project')->orderBy('project', 'asc')->get(['project']);

        return view('reports.list', ['reports' => $reports, 'projects' => $projects]);
    }

    /**
     * Show the Report.
     *
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function show(Request $request, $id)
    {
        $report = Report::where('id', '=', $id)->firstOrFail();

        if ($this->guard($report)) {
            return view('reports.password', ['report' => $report]);
        }

        $now = Carbon::now();

        // Manual audit sections (restored from the old app). A report
        // has manual data once the wizard has saved at least one field.
        $reportdata = ReportData::where('reportid', '=', $id)->get();
        $hasManual = $reportdata->isNotEmpty();
        $extradata = json_decode($report->reportdata ?? '', true) ?: [];

        // Draft-to-published handling: a manual report stays a draft
        // (status 0) until the wizard reaches step 5, which publishes
        // it (status 1). A report counts as in the manual flow once
        // the wizard has saved rows or step 1 has marked it (the
        // manual_wizard flag), so a step-1-only draft is gated too.
        // Draft manual reports are not shown: the owner or an admin
        // is sent back to the wizard, everyone else gets a 404, as
        // the old show() did. Automated-only reports (no manual rows
        // and no wizard flag, e.g. id 43) stay viewable as in v17.
        if (($hasManual || !empty($extradata['manual_wizard'])) && $report->status != 1) {
            if (Auth::check() && (Auth::user()->id == $report->user_id || Auth::user()->role == 1)) {
                return redirect()->route('reports.edit', $report->id);
            }

            abort(404);
        }

        $sections = $this->buildManualSections($reportdata);

        return view('reports.container', ['view' => 'show', 'report' => $report, 'now' => $now, 'sections' => $sections, 'extradata' => $extradata, 'hasManual' => $hasManual]);
    }

    /**
     * Show the edit Report form.
     *
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function edit(Request $request, $id)
    {
        $report = Report::where([['id', '=', $id], ['user_id', '=', $request->user()->id]])->firstOrFail();

        // Manual wizard data, restored from the old app: one entry per
        // scored field, with points, comments and, for seo, the saved
        // tag selection (seo_value) from the report's extra data.
        $rearrangedArray = ReportData::where('reportid', '=', $id)->get();
        $data = [];

        foreach ($rearrangedArray as $item) {
            $data[$item['field']]['points'] = $item['points'];
            $data[$item['field']]['comments'] = $item['comments'];
            if ($item['field'] == "seo") {
                $jsonData = $report->reportdata;
                $decodedData = json_decode($jsonData, true);
                $data[$item['field']]['value'] = isset($decodedData['seo_value']) ? $decodedData['seo_value'] : "";
            }
        }

        return view('reports.container', ['view' => 'edit', 'report' => $report, 'data' => $data]);
    }

    /**
     * Show the manual audit wizard (step 1, Site Details).
     *
     * @param Request $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function create(Request $request)
    {
        // If there's no toast notification
        if ($request->session()->get('toast') == false) {
            // Set the session to a countable object
            $request->session()->put('toast', []);
        }

        return view('reports.create');
    }

    /**
     * Store the Report.
     *
     * @param StoreReportRequest $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function store(StoreReportRequest $request)
    {
        if ($request->input('sitemap') && config('settings.sitemap_links') != 0) {
            $reports = $this->reportsStore($request);

            return redirect()->back()->with('toast', Report::where('user_id', '=', $request->user()->id)->orderBy('id', 'desc')->limit(count($reports))->get());
        } elseif ($request->input('currentStep') == 1) {
            // Manual wizard, step 1 (Site Details): run the automated
            // v17 audit, then auto-prefill the manual fields automation
            // can fill in. The report starts as a draft (manual_result
            // 0, status 0) until the wizard reaches step 5.
            try {
                $report = $this->reportStore($request);
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => __('An unexpected error has occurred, please try again.') . ' ' . $e->getMessage()], 200);
            }

            $prefillData = [];
            try {
                $prefill = $this->manualPrefill($report->fullUrl ?: $request->input('url'));
                $prefillData = $prefill['data'];
                $decoded = json_decode($report->reportdata ?? '', true) ?: [];
                $report->reportdata = json_encode(array_merge($decoded, $prefill['extradata']));
            } catch (\Exception $e) {
                // Prefill is a convenience, not the report itself: if
                // the second fetch fails, the wizard still opens with
                // the automated results and empty manual fields.
                report($e);
            }

            // Mark the report as entered into the manual flow, so
            // show() treats it as a draft even before step 2 has
            // saved any ReportData rows. Set even when the prefill
            // fetch failed, so a wizard draft is never public.
            $decoded = json_decode($report->reportdata ?? '', true) ?: [];
            $decoded['manual_wizard'] = true;
            $report->reportdata = json_encode($decoded);

            $report->manual_result = 0;
            $report->status = 0;
            $report->save();

            // Return success response
            return response()->json([
                'success' => true,
                'message' => 'Report successfully stored.',
                'reports' => [$report],
                'data' => $prefillData
            ]);
        } else {
            try {
                $this->reportStore($request);
            } catch (\Exception $e) {
                return back()->with('error', __('An unexpected error has occurred, please try again.') . $e->getMessage())->withInput();
            }

            return redirect()->back()->with('toast', Report::where('user_id', '=', $request->user()->id)->orderBy('id', 'desc')->limit(1)->get());
        }
    }

    /**
     * Update the Report.
     *
     * @param UpdateReportRequest $request
     * @param $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function update(UpdateReportRequest $request, $id)
    {
        $report = Report::where([['id', '=', $id], ['user_id', '=', $request->user()->id]])->firstOrFail();

        if ($request->input('currentStep') == 1) {
            // Manual wizard edit, step 1: re-run the automated audit
            // and refresh the auto-prefill, as the old update() did.
            try {
                $report = $this->reportUpdate($request, $report);
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => __('An unexpected error has occurred, please try again.') . ' ' . $e->getMessage()], 200);
            }

            $prefillData = [];
            try {
                $prefill = $this->manualPrefill($report->fullUrl ?: $report->url);
                $prefillData = $prefill['data'];
                $decoded = json_decode($report->reportdata ?? '', true) ?: [];
                $report->reportdata = json_encode(array_merge($decoded, $prefill['extradata']));
                $report->save();
            } catch (\Exception $e) {
                report($e);
            }

            // Mark the report as entered into the manual flow (see
            // store(): the draft gate in show() keys off this flag as
            // well as the saved ReportData rows).
            $decoded = json_decode($report->reportdata ?? '', true) ?: [];
            $decoded['manual_wizard'] = true;
            $report->reportdata = json_encode($decoded);
            $report->save();

            // Return success response
            return response()->json([
                'success' => true,
                'message' => 'Report successfully stored.',
                'reports' => [$report],
                'data' => $prefillData
            ]);
        }

        try {
            $this->reportUpdate($request, $report);
        } catch (\Exception $e) {
            return back()->with('error', __('An unexpected error has occurred, please try again.') . $e->getMessage())->withInput();
        }

        return back()->with('success', __('Settings saved.'));
    }

    /**
     * Save one wizard step of manual scores (restored from the old
     * app). Upserts one ReportData row per field with its points and
     * comments; step 5 sets the manual 0-97 score and publishes the
     * report (status 1).
     *
     * @param StoreReportRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeData(StoreReportRequest $request)
    {
        $fields = $request->input('field');
        $seo_value = $request->input('seo_value');
        $reportid = $request->input('reportid');
        $result = $request->input('result');

        // Loop through each field
        if (is_array($fields)) {
            foreach ($fields as $index => $fieldName) {
                // You can retrieve points and comments for each field
                $inputData = $request->input("{$fieldName}");  // Get the input data

                // For 'points', make sure to check if it's an array and convert it to a string or number if needed
                $points = isset($inputData['points'])
                    ? (is_array($inputData['points']) ? implode(", ", $inputData['points']) : $inputData['points'])
                    : 0;

                // For 'comments', ensure it's a string or handle array case if comments might be an array
                $comments = isset($inputData['comments'])
                    ? (is_array($inputData['comments']) ? implode(", ", $inputData['comments']) : $inputData['comments'])
                    : "";

                $reportData = ReportData::firstOrNew(
                    [
                        'reportid' => $reportid,
                        'field' => $fieldName
                    ]
                );
                $reportData->comments = $comments;
                $reportData->points = $points;
                $reportData->save();
            }
        }

        if ($reportid) {
            $reports = Report::where('id', $reportid)->first();
            if (!$reports) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or reports id.',
                ], 200);
            }
            if ($request->input('currentStep') == 5) {
                // Manual score lives in manual_result (0-97); the
                // automated v17 score in `score` (0-100) is untouched.
                $reports->manual_result = (int) $result;
                $reports->status = 1;

                $reports->save();
            }
            if ($seo_value) {
                $jsonData = $reports->reportdata;
                $decodedData = json_decode($jsonData, true);
                $decodedData['seo_value'] = $seo_value;
                $reports->reportdata = json_encode($decodedData);
                $reports->save();
            }
        }

        // Return a response or redirect as needed
        return response()->json([
            'success' => true,
            'message' => 'Data successfully saved!',
        ], 200);
    }

    /**
     * List all links on a page (broken-link checker, restored from
     * the old app). Supports the manual broken_links field.
     *
     * @param StoreReportRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function syncLinks(StoreReportRequest $request)
    {
        $reports = $this->reportsSyncLinks($request);
        // Return success response
        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }

    /**
     * Check one link with cURL (broken-link checker, restored from
     * the old app). Marks 404s as broken.
     *
     * @param StoreReportRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checklink(StoreReportRequest $request)
    {
        $data = $this->checkSyncLink($request);
        // Return success response
        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    /**
     * Delete the Report.
     *
     * @param Request $request
     * @param $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Exception
     */
    public function destroy(Request $request, $id)
    {
        if ($request->has('bulk')) {
            Report::where('user_id', '=', $request->user()->id)->whereIn('id', array_slice(json_decode($id, true), 0, 100))->each(function ($report) use ($request) {
                // Manual audit rows belong to the report; remove them
                // with it, as the old destroy() did.
                ReportData::where('reportid', '=', $report->id)->delete();
                $report->delete();
            });

            return redirect()->route('reports')->with('success', __(':count records have been deleted.', ['count' => $request->input('bulk')]));
        }

        $report = Report::where([['id', '=', $id], ['user_id', '=', $request->user()->id]])->firstOrFail();

        ReportData::where('reportid', '=', $report->id)->delete();

        $report->delete();

        return redirect()->route('reports', ['project' => request()->input('project')])->with('success', __(':name has been deleted.', ['name' => $report->url]));
    }

    /**
     * Export the Reports.
     *
     * @param Request $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response
     * @throws CSV\CannotInsertRecord
     */
    public function export(Request $request)
    {
        if ($request->user()->cannot('dataExport', ['App\Models\User'])) {
            abort(403);
        }

        $now = Carbon::now();
        $search = $request->input('search');
        $searchBy = in_array($request->input('search_by'), ['url']) ? $request->input('search_by') : 'url';
        $project = $request->input('project');
        $score = $request->input('score');
        $sortBy = in_array($request->input('sort_by'), ['id', 'generated_at', 'url', 'score']) ? $request->input('sort_by') : 'id';
        $sort = in_array($request->input('sort'), ['asc', 'desc']) ? $request->input('sort') : 'desc';

        $reports = Report::where('user_id', $request->user()->id)
            ->when($search, function ($query) use ($search, $searchBy) {
                return $query->searchUrl($search);
            })
            ->when($project, function ($query) use ($project) {
                return $query->ofProject($project);
            })
            ->when($score, function ($query) use ($score) {
                return $query->ofScore($score);
            })
            ->orderBy($sortBy, $sort)
            ->get();

        $content = CSV\Writer::createFromFileObject(new \SplTempFileObject);

        // Generate the header
        $content->insertOne([__('Type'), __('Reports')]);
        $content->insertOne([__('Date'), $now->tz($request->user()->timezone ?? config('settings.timezone'))->format(__('Y-m-d')) . ' ' . $now->tz($request->user()->timezone ?? config('settings.timezone'))->format('H:i:s') . ' (' . $now->tz($request->user()->timezone ?? config('settings.timezone'))->getOffsetString() . ')']);
        $content->insertOne([__('URL'), $request->fullUrl()]);
        $content->insertOne([__(' ')]);

        // Generate the content
        $content->insertOne([__('ID'), __('URL'), __('Score'), __('High issues'), __('Medium issues'), __('Low issues'), __('Generated at'), __('Created at')]);
        foreach ($reports as $report) {
            $content->insertOne([$report->id, $report->url, $report->score, $report->highIssuesCount, $report->mediumIssuesCount, $report->lowIssuesCount, $report->generated_at->tz($request->user()->timezone ?? config('settings.timezone'))->format(__('Y-m-d')), $report->created_at->tz($request->user()->timezone ?? config('settings.timezone'))->format(__('Y-m-d'))]);
        }

        // Set the output BOM
        $content->setOutputBOM(CSV\Reader::BOM_UTF8);

        return response((string) $content, 200, [
            'Content-Type' => 'text/csv',
            'Content-Transfer-Encoding' => 'binary',
            'Content-Disposition' => 'attachment; filename="' . formatTitle(($project ? [e($request->input('project')), __('Reports'), config('settings.title')] : [__('Reports'), config('settings.title')])) . '.csv"',
        ]);
    }

    /**
     * Validate the Model's password.
     *
     * @param ValidateReportPasswordRequest $request
     * @param $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function validatePassword(ValidateReportPasswordRequest $request, $id)
    {
        session([md5($id) => true]);
        return redirect()->back();
    }

    // Send the email with the PDF attachment
    public function sharePdf(Request $request)
    {
        // Validate the input emails field
        $request->validate([
            'emails' => 'required|string',
        ]);

        // Get the emails from the request and split them by comma
        $emails = explode(',', $request->input('emails'));
        $report_id = $request->input('report_id'); 

        // Trim any whitespace from each email
        $emails = array_map('trim', $emails);

        // Validate each email address
        $invalidEmails = [];
        foreach ($emails as $email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalidEmails[] = $email;
            }
        }

        // If any emails are invalid, return an error message
        if (count($invalidEmails) > 0) {
            return response()->json(['success' => false, 'message' => 'Invalid email address(es): ' . implode(', ', $invalidEmails)]);
        } 

        $filePath = $this->generatePdfAndStore($report_id);

        $report = Report::where('id', '=', $report_id)->firstOrFail();

        if($report->spermission && $report->signuser){
            $user = User::where('id', $report->signuser)->first();
            $user_name = $user->name;  // User's first name
            $user_email = $user->email;          // User's email
            $_emailsign = $user->email_signature;
        }else{
            $user_name = $report->user->name;  // User's first name
            $user_email = $report->user->email;          // User's email
            $_emailsign = $report->user->email_signature;
        }
        // Access the dynamic data for the user and the report
        // The report letter quotes the manual score out of 97.
        $score = $report->manual_result ?? 0;               // User's manual score
        $grade = 97;                     // User's grade (hardcoded in your example)
        $website_url = $report->url;

        $report_letter = config('settings.report_letter');


        $signaturereplacemetns = [
            "{USERNAME}" => $user_name,
            "{USEREMAIL}" => $user_email,
        ];
        foreach ($signaturereplacemetns as $placeholder => $replacement) {
            $_emailsign = str_replace($placeholder, $replacement, $_emailsign);
        }

        $replacements = [
            '{CONTACTNAME}' => $report->contact_name,
            '{SCORE}' => $score,
            '{POSSIBLEPOINTS}' => $grade,
            '{URL}' => $website_url,
            '{SIGNATUREBLOCK}' => $_emailsign,
        ];
        foreach ($replacements as $placeholder => $replacement) {
            $report_letter = str_replace($placeholder, $replacement, $report_letter);
        }


        // Send email to each valid email address
        foreach ($emails as $email) {
            Mail::to($email)->send(new SharePdfMail($filePath, $report->url.".pdf",$report_letter));
        }

        // Return a success message
        return response()->json(['success' => true, "message" => 'PDF shared successfully!']);
    }


    public function spermission(Request $request){
        $report_id = $request->input('report_id');
        $signuserid = $request->input('signuserid');
        $report = Report::where('id', '=', $report_id)->firstOrFail();
        if($report){
            $report->signuser = $signuserid ? $signuserid: 0;
            $report->save();
        }
        return response()->json(['success' => true, "message" => 'Report updated successfully!']);
    }


    /**
     * Pdf the Report.
     *
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function pdf(Request $request, $id)
    {
        $getpdfpath = $this->generatePdfAndStore($id);
 
        return response()->download($getpdfpath);
    }

    public function generatePdfAndStore($id)
    {
        $report = Report::where('id', '=', $id)->firstOrFail();
        // Access the dynamic data for the user and the report
        $title = config('settings.title');
        $tagline = config('settings.tagline');
        $report_letter = config('settings.report_letter');
        // $report_footer = config('settings.report_footer');

        if($report->spermission && $report->signuser){
            $user = User::where('id', $report->signuser)->first();
            $user_name = $user->name;  // User's first name
            $user_email = $user->email;          // User's email
            $_emailsign = $user->email_signature;
        }else{
            $user_name = $report->user->name;  // User's first name
            $user_email = $report->user->email;          // User's email
            $_emailsign = $report->user->email_signature;
        } 
        // The PDF prints the manual audit score out of 97. The old
        // code divided the automated 0-100 score by 97, which printed
        // a wrong "89 of 97" for an 88.89 automated score.
        $score = $report->manual_result ?? 0;               // User's manual score
        $grade = 97;                     // User's grade (hardcoded in your example)
        $website_url = $report->url;             // Website URL from the config file

        // Prepare an associative array of placeholders and their replacements

        $signaturereplacemetns = [
            "{USERNAME}" => $user_name,
            "{USEREMAIL}" => $user_email,
        ];
        foreach ($signaturereplacemetns as $placeholder => $replacement) {
            $_emailsign = str_replace($placeholder, $replacement, $_emailsign);
        }

        $replacements = [
            '{CONTACTNAME}' => $report->contact_name,
            '{SCORE}' => $score,
            '{POSSIBLEPOINTS}' => $grade,
            '{URL}' => $website_url,
            '{SIGNATUREBLOCK}' => $_emailsign,
        ];
        foreach ($replacements as $placeholder => $replacement) {
            $report_letter = str_replace($placeholder, $replacement, $report_letter);
        }

        $reportdata = ReportData::where('reportid', '=', $id)->get();
        // Manual audit sections, from the same builder show() uses.
        // When the manual audit has not been completed yet, the
        // sections are empty and the PDF says so instead of printing
        // empty 0 tables.
        $sections = $this->buildManualSections($reportdata);
        $hasManual = $reportdata->isNotEmpty();

        $data = [
            'report' => $report,
            'report_letter' => $report_letter,
            'sections' => $sections,
            'hasManual' => $hasManual,
            'title' => $title,
            'tagline' => $tagline,
        ];

        $filename = $report->url . '-' . Carbon::now() . '.pdf';
        $pdf = PDF::loadView('reports.pdf', $data)->setOption([
            'fontDir' => public_path('/fonts'),
            'fontCache' => public_path('/fonts'),
            'defaultFont' => 'Heebo'
        ]);

        $pdf->save('/pdfs/' . $filename, 'public');
        $path = Storage::disk('public')->path('/pdfs/' . $filename);
        // Dompdf copies each used font into public/fonts as a hashed
        // .ttf and rewrites its .ufm metrics on every render, and it
        // does so as whichever user renders the PDF. A render from a
        // root shell leaves 644 root-owned files behind, and the next
        // web render (php-fpm user nobody) then 500s on
        // file_put_contents/fopen with Permission denied. The boot
        // script only chmods on container start, so make every file
        // Dompdf touched world-writable here, so the web path can
        // always rewrite them afterwards.
        foreach (glob(public_path('fonts') . '/*') as $fontFile) {
            @chmod($fontFile, 0666);
        }
        // The public disk has 'throw' => false, so a failed write returns
        // false silently and response()->download() then 500s on the missing
        // file. Fail loudly here instead, with the path, so the cause is
        // visible in the log instead of a cryptic download error.
        if (!file_exists($path)) {
            throw new \RuntimeException('PDF could not be written to ' . $path . '; check that public/uploads/pdfs is writable by the web server user.');
        }
        // return view('reports.pdf', $data); 
        return $path;
    }
    /**
     * The manual audit fields (restored from the old app): 58 fields
     * in 4 sections, 97 points in total. One array per section, shared
     * by show() and generatePdfAndStore() so the screen and the PDF
     * can never disagree about the fields or the points.
     *
     * @return array
     */
    private function manualFields()
    {
        return [
            [
                'id' => 'performance',
                'title' => 'Website Functionality and Performance',
                'fields' => [
                    'ssl_domain' => ['name' => 'Is there an SSL for the domain?', 'points' => 1],
                    'ssl_forced' => ['name' => 'Is the SSL default/forced?', 'points' => 1],
                    'ssl_type' => ['name' => 'SSL Type', 'points' => 3],
                    'responsive' => ['name' => 'Mobile Experience acceptable', 'points' => 1],
                    'ada' => ['name' => 'ADA compliant (American with Disabilities compliance)', 'points' => 1],
                    'gtag' => ['name' => 'Google Tag manager on the site', 'points' => 1],
                    'ganalytics' => ['name' => 'Google Analytics on the site', 'points' => 1],
                    'seo' => ['name' => 'SEO Meta Tags properly placed', 'points' => 3],
                    'gbusiness' => ['name' => 'Google Business profile optimized', 'points' => 5],
                    'page_speed' => ['name' => 'Page Speed Reasonable range', 'points' => 5],
                    'yslow' => ['name' => 'YSlow Grade', 'points' => 5],
                    'page_404' => ['name' => '404 Dedicated page with a nice message', 'points' => 1],
                    'broken_links' => ['name' => 'No broken hyperlinks', 'points' => 1],
                    'alt_tags' => ['name' => 'Image ALT Tags for SEO and UIX for HOME page', 'points' => 1],
                    'strong_keyword' => ['name' => 'Strong keywords on the site for SEO', 'points' => 5],
                ],
            ],
            [
                'id' => 'UIX',
                'title' => 'User Experience (UIX) and Design',
                'fields' => [
                    'hero' => ['name' => 'Simplified Hero section (above the fold)', 'points' => 5],
                    'brand_msg' => ['name' => 'Brand Message indicating what the company does', 'points' => 5],
                    'top' => ['name' => 'Call to action on top portion of the home page', 'points' => 1],
                    'home' => ['name' => 'Calls to action on the home page important elements', 'points' => 1],
                    'uix' => ['name' => 'UIX - well through out a good user experience', 'points' => 5],
                    'navigate' => ['name' => 'Easy to navigate and understand', 'points' => 5],
                    'gcompress' => ['name' => 'Graphics compressed for easy page load', 'points' => 1],
                    'infographics' => ['name' => 'Infographics with interactive elements', 'points' => 1],
                    'footer' => ['name' => 'Good footer with links for SEO', 'points' => 1],
                    'interaction' => ['name' => 'Interaction elements', 'points' => 1],
                    'favicon' => ['name' => 'Is there a Favicon', 'points' => 1],
                    'feedback' => ['name' => 'Usage of people on the website smiling if appropriate', 'points' => 1],
                    'logo' => ['name' => 'Logo used correctly, Clearly communicate what they do in the initial 5 seconds', 'points' => 1],
                    's_navigation' => ['name' => 'Static navigation', 'points' => 1],
                    'logo_home' => ['name' => 'Logo linked to homepage', 'points' => 1],
                ],
            ],
            [
                'id' => 'content',
                'title' => 'Content and Messaging',
                'fields' => [
                    'brand_tagline' => ['name' => 'Brand Messaging Tagline available on the website', 'points' => 1],
                    'text_right_amount' => ['name' => 'Text on website, right amount', 'points' => 5],
                    'ig_expl' => ['name' => 'Infographics explaining complex elements', 'points' => 1],
                    'spell_well' => ['name' => 'No spelling errors', 'points' => 1],
                    'prb_sol' => ['name' => 'Is there a “Problem & Solution” section?', 'points' => 1],
                    'faq' => ['name' => 'FAQ’s frequently asked questions on the site', 'points' => 1],
                    'cohesive' => ['name' => 'Cohesive with other marketing materials, if available', 'points' => 1],
                    'home_evolving' => ['name' => 'Home Page that is evolving changing on a frequent basis', 'points' => 1],
                    'blog_update' => ['name' => 'Blog - Updated / consistent blog articles', 'points' => 1],
                    'last_blog' => ['name' => 'When was the last Blog posted?', 'points' => 1],
                    'review' => ['name' => 'Reviews / Testimonials', 'points' => 1],
                    'news' => ['name' => 'Are there News', 'points' => 1],
                    'about' => ['name' => 'About Us - About the Company', 'points' => 1],
                    'social' => ['name' => 'Leadership bios w/ social links', 'points' => 1],
                    'youtube' => ['name' => 'Youtube videos on a company channel', 'points' => 1],
                ],
            ],
            [
                'id' => 'engagement',
                'title' => 'Conversion and Engagement Tools',
                'fields' => [
                    'action' => ['name' => 'Clear calls to action', 'points' => 1],
                    'form_email' => ['name' => 'Use Forms vs email links?', 'points' => 1],
                    'newsletter' => ['name' => 'Sign up for a Newsletter', 'points' => 1],
                    'buy_btn' => ['name' => 'Buy button, if eCommerce site', 'points' => 1],
                    'cta' => ['name' => 'Get Quote CTA', 'points' => 1],
                    'pdf' => ['name' => 'Download Now (White paper or PDF)', 'points' => 1],
                    'pdf_download' => ['name' => 'How many PDFs available to download', 'points' => 0],
                    'video' => ['name' => 'Use of Video', 'points' => 1],
                    'chat' => ['name' => 'Chat Feature', 'points' => 1],
                    'contact_info' => ['name' => 'Easy to find Contact information', 'points' => 1],
                    'capture_cnt' => ['name' => 'Capture the Contact Information', 'points' => 1],
                    'inter_opp' => ['name' => 'Interaction Opportunities within the site', 'points' => 1],
                    'photography' => ['name' => 'Good custom photography or stock photography', 'points' => 1],
                ],
            ],
        ];
    }

    /**
     * Build the manual sections with scored points, comments and
     * section totals from the saved ReportData rows (restored from
     * the old app's show() and generatePdfAndStore()). Fields with
     * no saved row keep their possible points but score 0, as before.
     * pdf_download never adds to a section total (0 possible points).
     *
     * @param \Illuminate\Support\Collection $reportdata
     * @return array
     */
    private function buildManualSections($reportdata)
    {
        $sections = $this->manualFields();

        // Calculate section totals and percentages
        foreach ($sections as &$section) {
            // Initialize section's points to zero
            $section['possiblePoints'] = 0;
            $section['totalPoints'] = 0;

            // Loop through each field in the section
            foreach ($section['fields'] as $field => &$fieldData) {
                // Loop through the report data
                foreach ($reportdata as $data) {
                    if ($data->field === $field) {
                        // Assign score and comments, with defaults if not set
                        $fieldData['score'] = $data->points ?? 0;
                        $fieldData['comments'] = $data->comments ?? "-";

                        $section['possiblePoints'] = $section['possiblePoints'] + $fieldData['points'];

                        if ($field !== 'pdf_download') {
                            $section['totalPoints'] = $section['totalPoints'] + $fieldData['score'];
                        } else {
                            $section['totalPoints'] += 0;
                        }
                    }
                }
            }
        }

        return $sections;
    }

    /**
     * Guard the Model.
     *
     * @param $model
     * @return bool
     */
    private function guard($model)
    {
        // If the model is not set to public
        if($model->privacy !== 0) {
            $user = Auth::user();

            // If the model's privacy is set to private
            if ($model->privacy == 1) {
                // If the user is not authenticated
                // Or if the user is not the owner of the model and not an admin
                if ($user == null || $user->id != $model->user_id && $user->role != 1) {
                    abort(403);
                }
            }

            // If the model's privacy is set to password
            if ($model->privacy == 2) {
                // If there's no password validation in the current session
                if (!session(md5($model->id))) {
                    // If the user is not authenticated
                    // Or if the user is not the owner of the link and not an admin
                    if ($user == null || $user->id != $model->user_id && $user->role != 1) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
