<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\UpdateReportRequest;
use App\Http\Requests\ValidateReportPasswordRequest;
use App\Models\Report;
use App\Traits\ReportTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Auth;
use League\Csv as CSV;
use App\Models\ReportData;
use Illuminate\Support\Facades\Mail;
use App\Mail\SharePdfMail;
use Storage;
use File;
use App\Models\User;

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
        $result = $request->input('result');
        if ($result == "perfect") {
            $result = [97, 97]; // Assign score range for 'perfect'
        } elseif ($result == "great") {
            $result = [88, 96]; // Assign score range for 'great'
        } elseif ($result == "good") {
            $result = [78, 87]; // Assign score range for 'good'
        } elseif ($result == "acceptable") {
            $result = [68, 77]; // Assign score range for 'acceptable'
        } elseif ($result == "needs_improvement") {
            $result = [58, 67]; // Assign score range for 'needs improvement'
        } elseif ($result == "fail") {
            $result = [0, 57]; // Assign score range for 'fail'
        }
        $sortBy = in_array($request->input('sort_by'), ['id', 'generated_at', 'url', 'result']) ? $request->input('sort_by') : 'id';
        $sort = in_array($request->input('sort'), ['asc', 'desc']) ? $request->input('sort') : 'desc';
        $perPage = in_array($request->input('per_page'), [10, 25, 50, 100]) ? $request->input('per_page') : config('settings.paginate');

        $reports = Report::where('user_id', $request->user()->id)->orWhere('permission',1)
            ->when($search, function ($query) use ($search, $searchBy) {
                return $query->searchUrl($search);
            })
            ->when($result, function ($query) use ($result) {
                return $query->whereBetween('result', $result); // Replace 'column_name' with your actual column name
            })
            ->orderBy($sortBy, $sort)
            ->paginate($perPage)

            ->appends(['search' => $search, 'search_by' => $searchBy, 'result' => $result, 'sort_by' => $sortBy, 'sort' => $sort, 'per_page' => $perPage]);

        $userlist = User::withTrashed()->select('*')->get();
        return view('reports.list', ['reports' => $reports, 'userlist' => $userlist]);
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
        $report = Report::where('id', '=', $id)->where('status', 1)->firstOrFail();

        $now = Carbon::now();
        $reportdata = ReportData::where('reportid', '=', $id)->get();
        $urlRequest = $this->fetchUrl($report->url);
        $performance_fields = [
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
            'strong_keyword' => ['name' => 'Strong keywords on the site for SEO', 'points' => 5]
        ];

        $uix_fields = [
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
        ];

        $content_fields = [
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
        ];

        $engagement_fields = [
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
        ];

        // Calculate section totals and percentages
        $sections = [
            ['id' => 'performance', 'title' => 'Website Functionality and Performance', 'fields' => $performance_fields],
            ['id' => 'UIX', 'title' => 'User Experience (UIX) and Design', 'fields' => $uix_fields],
            ['id' => 'content', 'title' => 'Content and Messaging', 'fields' => $content_fields],
            ['id' => 'engagement', 'title' => 'Conversion and Engagement Tools', 'fields' => $engagement_fields]
        ];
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

                        // Only update possiblePoints and totalPoints once per field
                        if (!isset($fieldData['points'])) {
                            // Assuming $fieldData['points'] contains the static point value per field
                            $fieldData['points'] = $fieldData['points'] ?? 0;  // Default to 0 if not defined
                        }

                        $section['possiblePoints'] += $fieldData['points'];
                        if ($field !== 'pdf_download') {
                            $section['totalPoints'] += $fieldData['score'];
                        } else {
                            $section['totalPoints'] += 0;
                        }
                    }
                }
            }
        }
        $jsonData = $report->reportdata;
        $decodedData = json_decode($jsonData, true);
        $extradata = $decodedData;
        $userlist = User::withTrashed()->select('*')->get();
        return view('reports.container', ['view' => 'show', 'report' => $report, 'extradata' => $extradata, 'sections' => $sections, 'now' => $now, 'userlist' => $userlist]);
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
         $report = Report::where('id', $id)->firstOrFail();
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
        } else {
            if ($request->input('currentStep') == 1) {
                $reports = $this->reportStore($request);
                // Return success response
                return response()->json([
                    'success' => true,
                    'message' => 'Report successfully stored.',
                    'reports' => Report::where('user_id', '=', $request->user()->id)
                        ->orderBy('id', 'desc')
                        ->limit(1)
                        ->get(),
                    'data' => $reports['data']
                ]);
            } else {
                try {
                    return $this->reportStore($request);
                } catch (\Exception $e) {
                    return back()->with('error', __('An unexpected error has occurred, please try again.') . $e->getMessage())->withInput();
                }
                return redirect()->back()->with('toast', Report::where('user_id', '=', $request->user()->id)->orderBy('id', 'desc')->limit(1)->get());
            }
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
         $report = Report::where('id', $id)->firstOrFail();
        if ($request->input('currentStep') == 1) {
            $reports = $this->reportUpdate($request, $report);
            // Return success response
            return response()->json([
                'success' => true,
                'message' => 'Report successfully stored.',
                'reports' => Report::where('id', $id)->get(),
                'data' => $reports['data']
            ]);
        } else {
            try {
                $this->reportUpdate($request, $report);
            } catch (\Exception $e) {
                return back()->with('error', __('An unexpected error has occurred, please try again.') . $e->getMessage())->withInput();
            }
            return back()->with('success', __('Settings saved.'));
        }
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
        $reportdata = ReportData::where([
            ['reportid', '=', $id]
        ])->get(); // Retrieve matching records

        // Loop through each record and delete it
        foreach ($reportdata as $data) {
            $data->delete();
        }

        $report = Report::where([['id', '=', $id], ['user_id', '=', $request->user()->id]])->firstOrFail();
        $report->delete();



        return redirect()->route('reports')->with('success', __(':name has been deleted.', ['name' => $report->url]));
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
        // if ($request->user()->cannot('dataExport', ['App\Models\User'])) {
        //     abort(403);
        // }

        $now = Carbon::now();
        $search = $request->input('search');
        $searchBy = in_array($request->input('search_by'), ['url']) ? $request->input('search_by') : 'url';
        $result = $request->input('result');
        $sortBy = in_array($request->input('sort_by'), ['id', 'generated_at', 'url', 'result']) ? $request->input('sort_by') : 'id';
        $sort = in_array($request->input('sort'), ['asc', 'desc']) ? $request->input('sort') : 'desc';

        $reports = Report::where('user_id', $request->user()->id)
            ->when($search, function ($query) use ($search, $searchBy) {
                return $query->searchUrl($search);
            })
            ->when($result, function ($query) use ($result) {
                return $query->ofResult($result);
            })
            ->orderBy($sortBy, $sort)
            ->get();

        $content = CSV\Writer::createFromFileObject(new \SplTempFileObject);

        // Generate the header
        $content->insertOne([__('Type'), __('Reports')]);
        $content->insertOne([__('Date'), $now->tz($request->user()->timezone ?? config('app.timezone'))->format(__('Y-m-d')) . ' ' . $now->tz($request->user()->timezone ?? config('app.timezone'))->format('H:i:s') . ' (' . $now->tz($request->user()->timezone ?? config('app.timezone'))->getOffsetString() . ')']);
        $content->insertOne([__('URL'), $request->fullUrl()]);
        $content->insertOne([__(' ')]);

        // Generate the content
        $content->insertOne([__('ID'), __('URL'), __('Result'), __('Generated at'), __('Created at')]);
        foreach ($reports as $report) {
            $content->insertOne([$report->id, $report->url, $report->result, $report->generated_at->tz($request->user()->timezone ?? config('app.timezone'))->format(__('Y-m-d')), $report->created_at->tz($request->user()->timezone ?? config('app.timezone'))->format(__('Y-m-d'))]);
        }

        return response((string) $content, 200, [
            'Content-Type' => 'text/csv',
            'Content-Transfer-Encoding' => 'binary',
            'Content-Disposition' => 'attachment; filename="' . formatTitle(([__('Reports'), config('settings.title')])) . '.csv"',
        ]);
    }

    /**
     * Validate the Report's password.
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

    /**
     * Guard the Report.
     *
     * @param $report
     * @return bool
     */
    private function guard($report)
    {
        // If the model is not set to public
        if ($report->privacy !== 0) {
            $user = Auth::user();

            // If the model's privacy is set to private
            if ($report->privacy == 1) {
                // If the user is not authenticated
                // Or if the user is not the owner of the link and not an admin
                if ($user == null || $user->id != $report->user_id && $user->role != 1) {
                    abort(403);
                }
            }

            // If the model's privacy is set to password
            if ($report->privacy == 2) {
                // If there's no password validation in the current session
                if (!session(md5($report->id))) {
                    // If the user is not authenticated
                    // Or if the user is not the owner of the link and not an admin
                    if ($user == null || $user->id != $report->user_id && $user->role != 1) {
                        return true;
                    }
                }
            }
        }

        return false;
    }


    /**
     * List the Reports.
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

        return view('reports.new');
    }


    public function storeData(StoreReportRequest $request)
    {

        $fields = $request->input('field');
        $seo_value = $request->input('seo_value');
        $reportid = $request->input('reportid');
        $result = $request->input('result');


        // Loop through each field
        foreach ($fields as $index => $fieldName) {
            // You can retrieve points and comments for each field
            $inputData = $request->input("{$fieldName}");  // Get the input data

            // For 'points', make sure to check if it's an array and convert it to a string or number if needed
            $points = isset($inputData['points'])
                ? (is_array($inputData['points']) ? implode(", ", $inputData['points']) : $inputData['points'])
                :0;

            // For 'comments', ensure it's a string or handle array case if comments might be an array
            $comments = isset($inputData['comments'])
                ? (is_array($inputData['comments']) ? implode(", ", $inputData['comments']) : $inputData['comments'])
                : "";

            $reportData = new ReportData();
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
        if ($reportid) {
            $reports = Report::where('id', $reportid)->first();
            if (!$reports) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or reports id.',
                ], 200);
            }
            if ($request->input('currentStep') == 5) {
                $reports->result = $result;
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
    public function syncLinks(StoreReportRequest $request)
    {
        $reports = $this->reportsSyncLinks($request);
        // Return success response
        return response()->json([
            'success' => true,
            'data' => $reports
        ]);
    }
    public function checklink(StoreReportRequest $request)
    {
        $data = $this->checkSyncLink($request);
        // Return success response
        return response()->json([
            'success' => true,
            'data' => $data
        ]);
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
        $score = $report->result;                     // User's score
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
        $score = $report->result;                     // User's score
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
        $performance_fields = [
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
            'strong_keyword' => ['name' => 'Strong keywords on the site for SEO', 'points' => 5]
        ];

        $uix_fields = [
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
        ];

        $content_fields = [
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
        ];

        $engagement_fields = [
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
        ];

        // Calculate section totals and percentages
        $sections = [
            ['id' => 'performance', 'title' => 'Website Functionality and Performance', 'fields' => $performance_fields],
            ['id' => 'UIX', 'title' => 'User Experience (UIX) and Design', 'fields' => $uix_fields],
            ['id' => 'content', 'title' => 'Content and Messaging', 'fields' => $content_fields],
            ['id' => 'engagement', 'title' => 'Conversion and Engagement Tools', 'fields' => $engagement_fields]
        ];
        // $totalPoints=0; 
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

                        // Only update possiblePoints and totalPoints once per field
                        if (!isset($fieldData['points'])) {
                            // Assuming $fieldData['points'] contains the static point value per field
                            $fieldData['points'] = $fieldData['points'] ?? 0;  // Default to 0 if not defined
                        }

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


        $data = [
            'report' => $report,
            'report_letter' => $report_letter,
            'sections' => $sections,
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
        // return view('reports.pdf', $data); 
        return $path;
    }
}
