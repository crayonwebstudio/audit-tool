<?php

namespace App\Traits;

use App\Models\Report;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

trait ReportTrait
{
    /**
     * The analyzed URL.
     *
     * @var
     */
    private $url;

    /**
     * The cached Not Found Page result.
     *
     * @var
     */
    private $cachedNotFoundPage;

    /**
     * The cached Robots Request result.
     *
     * @var
     */
    private $cachedRobotsRequest;

    /**
     * Store a new Report.
     *
     * @param Request $request
     * @return Report
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    protected function reportStore(Request $request)
    {
        return $this->model($request, new Report, $request->input('url'));
    }

    protected function reportsStore(Request $request)
    {
        // Increase the maximum connection time
        if (ini_get('max_execution_time') > 0) {
            ini_set('max_execution_time', ini_get('max_execution_time') + (config('settings.sitemap_links') * config('settings.request_timeout')));
        }

        $data = [];

        $sitemapRequest = $this->fetchUrl($request->input('url'));

        // If the request contains a report request
        if ($sitemapRequest['response']) {
            $sitemapResponse = $sitemapRequest['response']->getBody()->getContents();
            $sitemapResponseStats = $sitemapRequest['stats'];

            $domDocument = new \DOMDocument();
            libxml_use_internal_errors(true);

            $domDocument->loadHTML('<?xml encoding="utf-8" ?>' . $sitemapResponse ?? null);

            $i = 1;

            foreach ($domDocument->getElementsByTagName('urlset') as $urlsetNode) {
                foreach ($urlsetNode->getElementsByTagName('loc') as $node) {
                    // If the loc node is a child of the url node
                    if ($node->parentNode->nodeName == 'url') {
                        // Reset the internal URL to the original URL
                        $this->url = $sitemapResponseStats['url'];

                        if ($this->isInternalUrl($this->url($node->nodeValue))) {
                            // If the user exceeded the reports limit
                            // or if the crawl maximum allowed links limit is reached
                            if (!$request->user()->can('create', ['App\Models\Report']) || (config('settings.sitemap_links') > 0 && $i > config('settings.sitemap_links'))) {
                                break 2;
                            }

                            try {
                                // Add a random delay before making the request
                                usleep(rand(750000, 1250000));

                                $data[] = $this->model($request, new Report, $node->nodeValue);
                            } catch (\Exception $e) {
                                continue;
                            }
                        }

                        $i++;
                    }
                }
            }
        }

        return $data;
    }

    /**
     * Update the Report.
     *
     * @param Request $request
     * @param Report $report
     * @return Report
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    protected function reportUpdate(Request $request, Report $report)
    {
        $url = $report->reportdata  ? json_decode($report->reportdata)->fullUrl : $report->url;
        return $this->model($request, $report,  $url);
    }

    private function model($request, $report, $url)
    {
        $report = Report::where('id', $request->input('reportid'))->first();
        // If the request is to generate a report
        if ($request->input('url')) {
            $urlRequest = $this->fetchUrl($url);
        }
        // If the request contains a report request
        if (isset($urlRequest) && $urlRequest['response']) {
            $reportResponse = $urlRequest['response']->getBody()->getContents();

            $this->url = $urlRequest['stats']['url'];

            $domDocument = new \DOMDocument();
            libxml_use_internal_errors(true);


            // If the file has a BOM set
            if (str_starts_with($reportResponse, "\xEF\xBB\xBF")) {
                // Remove the BOM from the report response
                $reportResponse = str_replace("\xEF\xBB\xBF", '', $reportResponse);
            }

            $domDocument->loadHTML('<?xml encoding="utf-8" ?>' . $reportResponse ?? null, LIBXML_HTML_NODEFDTD);

            // Title
            $title = 0;
            $titleTag = null;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('title') as $titleNode) {
                    $title = cleanTagText($titleNode->textContent) ? 2 : 0;
                    $titleTag .= cleanTagText($titleNode->textContent);
                }
            }

            // Meta description
            $metaDescription = 0;
            $metaKeywords = 0;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('meta') as $node) {
                    if (strtolower($node->getAttribute('name')) == 'description' && cleanTagText($node->getAttribute('content'))) {
                        $metaDescription = cleanTagText($node->getAttribute('content')) ? 1 : 0;
                    }
                    if (strtolower($node->getAttribute('name')) == 'keywords' && cleanTagText($node->getAttribute('content'))) {
                        $metaKeywords = cleanTagText($node->getAttribute('content')) ? 3 : 0;
                    }
                }
            }

            // 404 page
            $notFoundPage = 0;
            $notFoundUrl = parse_url($this->url, PHP_URL_SCHEME) . '://' . parse_url($this->url, PHP_URL_HOST) . '/404-' . md5(uniqid());
            try {
                $httpClient = new HttpClient();
                $httpClient->get($notFoundUrl, [
                    'proxy' => [
                        'http' => getRequestProxy(),
                        'https' => getRequestProxy()
                    ],
                    'timeout' => config('settings.request_timeout'),
                    'headers' => [
                        'User-Agent' => config('settings.request_user_agent')
                    ]
                ]);
            } catch (RequestException $e) {
                if ($e->hasResponse()) {
                    if ($e->getResponse()->getStatusCode() == '404') {
                        $notFoundPage = 1;
                    }
                }
            } catch (\Exception $e) {
            }


            // Favicon
            $favicon = 0;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('link') as $node) {
                    if (preg_match('/\bicon\b/i', $node->getAttribute('rel'))) {
                        $favicon = $this->url($node->getAttribute('href')) ? 1 : 0;
                    }
                }
            }

            // Image keywords
            $imageAlts = 1;
            // Loop through all <img> tags and check for missing alt attributes
            foreach ($domDocument->getElementsByTagName('img') as $node) {
                // If the node contains a src attribute
                if (!empty($node->getAttribute('src'))) {
                    // If the image does not have an alt attribute set
                    if (empty($node->getAttribute('alt'))) {
                        $imageAlts = 0; // If any image is missing an alt tag, return false
                        break;  // No need to check further once found
                    }
                }
            }

            // Default values for GTM and GA detection
            $gtmFound = 0;
            $gaFound = 0;

            // Search for script tags and check if any contain gtag.js or googletagmanager.com
            foreach ($domDocument->getElementsByTagName('script') as $script) {
                $src = $script->getAttribute('src');
                if (strpos($src, 'googletagmanager.com/gtag/js') !== false) {
                    $gtmFound = 1; // Google Tag Manager is present
                }
                if (strpos($src, 'googletagmanager.com/gtag/js') !== false || strpos($src, 'analytics.js') !== false) {
                    $gaFound = 1; // Google Analytics is present
                }
            }

            // Initialize page speed variable
            $page_speed = 1;

            // Fetch the total load time from the URL request stats
            $totalLoadTime = $urlRequest['stats']['total_time'];

            // Define the thresholds based on Google's PageSpeed Insights recommendations (LCP and overall load time)
            $pageSpeedThresholds = [
                'A' => 2,    // Load time <= 2 seconds (Good performance)
                'B' => 3,    // Load time <= 3 seconds (Needs improvement)
                'C' => 4,    // Load time <= 4 seconds (Needs improvement)
                'D' => 5,    // Load time <= 5 seconds (Poor performance)
                'F' => 6,    // Load time > 6 seconds (Very poor performance)
            ];

            // Classify the page speed based on the total load time
            if ($totalLoadTime <= $pageSpeedThresholds['A']) {
                $page_speed = 5; // Excellent performance
            } elseif ($totalLoadTime <= $pageSpeedThresholds['B']) {
                $page_speed = 4; // Good performance but room for improvement
            } elseif ($totalLoadTime <= $pageSpeedThresholds['C']) {
                $page_speed = 3; // Needs improvement
            } elseif ($totalLoadTime <= $pageSpeedThresholds['D']) {
                $page_speed = 2; // Poor performance
            } else {
                $page_speed = 1; // Very poor performance (likely to fail Core Web Vitals)
            }

            $responsive = 0;
            foreach ($domDocument->getElementsByTagName('meta') as $metaTag) {
                if ($metaTag->getAttribute('name') === 'viewport') {
                    $responsive = !empty($metaTag->getAttribute('content')) ?  1 : 0;
                }
            }

            // HTTPS encryption
            $httpScheme = parse_url($this->url, PHP_URL_SCHEME) == "https" ? 1 : 0;
            $data['ssl_domain'] = $httpScheme;
            $data['responsive'] = $responsive;
            $data['gtag'] = $gtmFound;
            $data['ganalytics'] = $gaFound;
            $data['seo'] = [$title, $metaDescription, $metaKeywords];
            $data['page_speed'] = $page_speed;
            $data['page_404'] = $notFoundPage;
            $data['alt_tags'] = $imageAlts;
            $data['favicon'] = $favicon;


            $extradata['fullUrl'] = $urlRequest['stats']['url'];
            $extradata['load_time'] = $urlRequest['stats']['total_time'];
            $extradata['page_size'] = $urlRequest['stats']['size_download'];
            // Http requests
            $httpRequests = [];


            foreach ($domDocument->getElementsByTagName('script') as $node) {
                // If the script has a source
                if ($node->getAttribute('src')) {
                    $httpRequests['JavaScripts'][] = $this->url($node->getAttribute('src'));
                }
            }
            foreach ($domDocument->getElementsByTagName('link') as $node) {
                // If the link is a stylesheet
                if (preg_match('/\bstylesheet\b/', $node->getAttribute('rel'))) {
                    $httpRequests['CSS'][] = $this->url($node->getAttribute('href'));
                }
            }
            foreach ($domDocument->getElementsByTagName('img') as $node) {
                if (!empty($node->getAttribute('src'))) {
                    if (!preg_match('/\blazy\b/', $node->getAttribute('loading')) && $node->getAttribute('src')) {
                        $httpRequests['Images'][] = $this->url($node->getAttribute('src'));
                    }
                }
            }
            foreach ($domDocument->getElementsByTagName('audio') as $audioNode) {
                if ($audioNode->getAttribute('preload') != 'none') {
                    foreach ($audioNode->getElementsByTagName('source') as $node) {
                        if (!empty($node->getAttribute('src')) && str_starts_with($node->getAttribute('type'), 'audio/')) {
                            $httpRequests['Audios'][] = $this->url($node->getAttribute('src'));
                        }
                    }
                }
            }
            foreach ($domDocument->getElementsByTagName('video') as $videoNode) {
                if ($videoNode->getAttribute('preload') != 'none') {
                    foreach ($videoNode->getElementsByTagName('source') as $node) {
                        if (!empty($node->getAttribute('src')) && str_starts_with($node->getAttribute('type'), 'video/')) {
                            $httpRequests['Videos'][] = $this->url($node->getAttribute('src'));
                        }
                    }
                }
            }
            foreach ($domDocument->getElementsByTagName('iframe') as $node) {
                if (!empty($node->getAttribute('src'))) {
                    if (!preg_match('/\blazy\b/', $node->getAttribute('loading')) && $node->getAttribute('src')) {
                        $httpRequests['Iframes'][] = $this->url($node->getAttribute('src'));
                    }
                }
            }

            $extradata['http_requests'] = $httpRequests;
            $parsedUrl = parse_url($urlRequest['stats']['url']);
            $extradata['https_encryption'] = isset($parsedUrl['scheme']) && strtolower($parsedUrl['scheme']) === 'https' ? 1 : 0;

            if ($report) {
                // Update the existing report
                $report->url = $this->url;
                $report->user_id = ($request->user()->id ?? 0);
                $report->company = $request->input('company');
                $report->contact_name = $request->input('contact_name');
                $report->web_type = $request->input('website_type') ? $request->input('website_type')[0] : "";
                $report->web_goals = $request->input('website_goals') ? $request->input('website_goals')[0] : "";
                $report->comments = $request->input('comment');
                $report->generated_at = Carbon::now();
                if ($report->reportdata == "") {
                    $report->reportdata = json_encode($extradata);
                }
                $report->save();
            } else {
                // Create a new report if the report doesn't exist
                $report = new Report();
                $report->url = $this->url;
                $report->user_id = ($request->user()->id ?? 0);
                $report->company = $request->input('company');
                $report->contact_name = $request->input('contact_name');
                $report->web_type = $request->input('website_type') ? $request->input('website_type')[0] : "";
                $report->web_goals = $request->input('website_goals') ? $request->input('website_goals')[0] : "";
                $report->comments = $request->input('comment');
                $report->status = 0;
                $report->result = 0;
                $report->generated_at = Carbon::now();
                $report->reportdata = json_encode($extradata);
                $report->save();
            }
        }


        return [
            'report' => $report,  // Include report details in the response
            'data' => $data,
        ];
    }

    /**
     * @param Request $request
     * @return array
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    private function fetchUrl($url)
    {
        $httpClient = new HttpClient();

        $reportRequestStats = null;
        $reportRequest = $httpClient->request('GET', str_replace('https://', 'http://', $url), [
            'proxy' => [
                'http' => getRequestProxy(),
                'https' => getRequestProxy()
            ],
            'timeout' => config('settings.request_timeout'),
            'allow_redirects' => [
                'max'             => 10,
                'strict'          => true,
                'referer'         => true,
                'protocols'       => ['http', 'https'],
                'track_redirects' => true
            ],
            'headers' => [
                'Accept-Encoding' => 'gzip, deflate',
                'User-Agent' => config('settings.request_user_agent')
            ],
            'on_stats' => function (TransferStats $stats) use (&$reportRequestStats) {
                if ($stats->hasResponse()) {
                    $reportRequestStats = $stats->getHandlerStats();
                }
            }
        ]);

        return [
            'response' => $reportRequest,
            'stats' => $reportRequestStats
        ];
    }

    /**
     * Returns whether the URL is internal or not.
     *
     * @param $url
     * @return bool
     */
    private function isInternalUrl($url)
    {
        if (mb_strpos(parse_url($url, PHP_URL_HOST), parse_url($this->url, PHP_URL_HOST)) === 0) {
            return true;
        }

        return false;
    }

    /**
     * Parse and format the URL.
     *
     * @param $url
     * @return array|false|string|string[]
     */
    private function url($url)
    {
        $url = str_replace(['\\?', '\\&', '\\#', '\\~', '\\;'], ['?', '&', '#', '~', ';'], $url);

        if (mb_strpos($url, '#') !== false) {
            $url = mb_substr($url, 0, mb_strpos($url, '#'));
        }

        if (mb_strpos($url, 'http://') === 0) {
            return $url;
        }

        if (mb_strpos($url, 'https://') === 0) {
            return $url;
        }

        if (mb_strpos($url, '//') === 0) {
            return parse_url($this->url, PHP_URL_SCHEME) . '://' . trim($url, '/');
        }

        if (mb_strpos($url, '/') === 0) {
            return rtrim(parse_url($this->url, PHP_URL_SCHEME) . '://' . parse_url($this->url, PHP_URL_HOST), '/') . '/' . ltrim($url, '/');
        }

        if (mb_strpos($url, 'data:image') === 0) {
            return $url;
        }

        if (mb_strpos($url, 'tel') === 0) {
            return $url;
        }

        if (mb_strpos($url, 'mailto') === 0) {
            return $url;
        }

        return rtrim(parse_url($this->url, PHP_URL_SCHEME) . '://' . parse_url($this->url, PHP_URL_HOST), '/') . '/' . ltrim($url, '/');
    }

    /**
     * Format the robots rule into regexp rule.
     *
     * @param $value
     * @return string
     */
    private function formatRobotsRule($value)
    {
        $replacementsBeforeQuote = ['*' => '_ASTERISK_WILDCARD_', '$' => '_DOLLAR_WILDCARD_'];

        $replacementsAfterQuote = ['_ASTERISK_WILDCARD_' => '.*', '_DOLLAR_WILDCARD_' => '$'];

        return '/^' . str_replace(array_keys($replacementsAfterQuote), array_values($replacementsAfterQuote), preg_quote(str_replace(array_keys($replacementsBeforeQuote), array_values($replacementsBeforeQuote), $value), '/')) . '/';
    }

    private function reportsSyncLinks($request)
    {
        $totalLinks = 0;  // Initialize total links count
        $allLinks = [];    // Array to hold all links
        $brokenLinks = [];  // Array to hold broken links

        // If the request contains a URL, fetch it
        if ($request->input('url')) {
            $urlRequest = $this->fetchUrl($request->input('url'));
        }

        // If the request contains a valid report response
        if (isset($urlRequest) && $urlRequest['response']) {
            $reportResponse = $urlRequest['response']->getBody()->getContents();
            $this->url = $urlRequest['stats']['url'];

            // Initialize the DOMDocument and handle potential BOM
            $domDocument = new \DOMDocument();
            libxml_use_internal_errors(true);

            // If the file has a BOM set, remove it
            if (str_starts_with($reportResponse, "\xEF\xBB\xBF")) {
                $reportResponse = str_replace("\xEF\xBB\xBF", '', $reportResponse);
            }

            // Load the HTML content into DOMDocument
            $domDocument->loadHTML('<?xml encoding="utf-8" ?>' . $reportResponse ?? null, LIBXML_HTML_NODEFDTD);
            $baseUrl = $request->input('url');
            $baseUrl = rtrim($baseUrl, '/');
            // Loop through each anchor tag to gather links
            foreach ($domDocument->getElementsByTagName('a') as $anchor) {
                $link = $anchor->getAttribute('href');
                if ($link) {
                    // Add link to allLinks array
                    if (strpos($link, '/') === 0) {
                        $allLinks[] = $baseUrl . $link;
                    } else {
                        $allLinks[] = $link;
                    }
                }
            }

            $filteredLinks = array_filter($allLinks, function ($link) {
                // Regular expression to match variations of javascript:void(0) and javascript:vaoid(0)
                return !preg_match('/^#/', $link) &&
                    !preg_match('/^javascript:void\(0\);?/', $link) &&
                    !preg_match('/^javascript:vaoid\(0\);?/', $link) &&
                    !preg_match('/^javascript:vaoid\(0l\);?/', $link) &&
                    strpos($link, 'tel:') !== 0 && // Exclude any tel: links
                    strpos($link, 'mailto:') !== 0; // Exclude 'mailto:' links
            });
            $filteredLinks = array_unique($filteredLinks);
            // Reindex the array to remove any gaps in the indices
            $filteredLinks = array_values($filteredLinks);
            // Set the total links count
            $totalLinks = count($filteredLinks);
        }

        // Return the result as an array containing total links and broken links
        return [
            'totalLinks' => $totalLinks,
            'allLinks' => $filteredLinks,
            'brokenLinks' => $brokenLinks
        ];
    }


    private function checkSyncLink($request)
    {

        // Fetch the URL status code
        $url = $request->input('link');
        $allLinks = $request->input('allLinks');
        $brokenLinks = $request->input('brokenLinks') ?? [];

        // Initialize cURL session
        $ch = curl_init($url);

        // Set cURL options
        curl_setopt($ch, CURLOPT_NOBODY, true);  // Do not fetch the body content
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);  // Return the transfer as a string
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);  // Follow any redirects
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);  // Set the timeout limit to 30 seconds

        // Execute cURL request
        curl_exec($ch);

        // Get HTTP status code
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        // Close cURL session
        curl_close($ch);
        // Check if the HTTP status code is 404
        if ($httpCode == 404) {
            $brokenLinks[] = $url;  // Add broken link to brokenLinks array
        }
        // print_r($brokenLinks);
        // exit();
        // Find the index of the URL in the array
        $key = array_search($url, $allLinks);

        // If the URL exists in the array, remove it
        if ($key !== false) {
            unset($allLinks[$key]);  // Remove the URL from the array
        }

        // Reindex the array to fix keys
        $_allLinks = array_values($allLinks);
        // Return the results as an array
        return [
            'allLinks' => $_allLinks,
            'brokenLinks' => $brokenLinks
        ];
    }
}
