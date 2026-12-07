<?php

namespace App\Traits;

use App\Models\Report;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\TransferStats;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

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
        return $this->model($request, $report, $report->fullUrl);
    }

    private function model($request, $report, $url)
    {
        // If the request is to generate or update a report
        if ($request->input('url') || $request->input('update')) {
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

            // Get the page text
            $pageText = cleanTagText($domDocument->getElementsByTagName('body')->item(0)->textContent ?? null);

            // Filter the words
            $bodyKeywords = array_filter(explode(' ', preg_replace('/[^\w]/ui', ' ', mb_strtolower($pageText))));

            // DOCTYPE
            $docType = $domDocument->doctype->nodeName ?? '';

            // Title
            $title = null;
            $titleTagsCount = 0;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('title') as $titleNode) {
                    $title .= cleanTagText($titleNode->textContent);
                    $titleTagsCount++;
                }
            }

            // Meta description
            $metaDescription = null;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('meta') as $node) {
                    if (strtolower($node->getAttribute('name')) == 'description' && cleanTagText($node->getAttribute('content'))) {
                        $metaDescription = cleanTagText($node->getAttribute('content'));
                    }
                }
            }

            // Headings
            $headings = [];
            foreach (['h1', 'h2', 'h3', 'h4', 'h5', 'h6'] as $heading) {
                foreach ($domDocument->getElementsByTagName($heading) as $node) {
                    $headings[$heading][] = cleanTagText($node->textContent);
                }
            }

            // Content keywords
            $titleKeywords = array_filter(explode(' ', preg_replace('/[^\w]/ui', ' ', mb_strtolower($title))));

            // Image keywords
            $imageAlts = [];
            foreach ($domDocument->getElementsByTagName('img') as $node) {
                // If the node contains a src attribute
                if (!empty($node->getAttribute('src'))) {
                    // If the image does not have an alt attribute set
                    if (empty($node->getAttribute('alt'))) {
                        $imageAlts[] = [
                            'url' => $this->url($node->getAttribute('src')),
                            'text' => cleanTagText($node->getAttribute('alt'))
                        ];
                    }
                }
            }

            // Get all the link nodes
            $pageLinks = [];
            foreach ($domDocument->getElementsByTagName('a') as $node) {
                if (!empty($node->getAttribute('href')) && mb_substr($node->getAttribute('href'), 0, 1) != '#') {
                    if ($this->isInternalUrl($this->url($node->getAttribute('href')))) {
                        $pageLinks['Internals'][] = [
                            'url' => $this->url($node->getAttribute('href')),
                            'text' => cleanTagText($node->textContent),
                        ];
                    } else {
                        $pageLinks['Externals'][] = [
                            'url' => $this->url($node->getAttribute('href')),
                            'text' => cleanTagText($node->textContent),
                        ];
                    }
                }
            }

            // HTTPS encryption
            $httpScheme = parse_url($this->url, PHP_URL_SCHEME);

            // 404 page
            if (!isset($this->cachedNotFoundPage)) {
                $notFoundPage = false;
                $notFoundUrl = parse_url($this->url, PHP_URL_SCHEME) . '://' . parse_url($this->url, PHP_URL_HOST) . '/404-' . md5(uniqid());
                try {
                    $httpClient = new HttpClient();
                    $httpClient->get($notFoundUrl, [
                        'version' => config('settings.request_http_version'),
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
                            $notFoundPage = $notFoundUrl;
                        }
                    }
                } catch (\Exception $e) {}

                $this->cachedNotFoundPage = $notFoundPage;
            } else {
                $notFoundPage = $this->cachedNotFoundPage;
            }

            // Robots & Sitemaps
            $sitemaps = [];
            $robotsRulesFailed = [];
            $robots = true;

            if (!isset($this->cachedRobotsRequest)) {
                $robotsUrl = parse_url($this->url, PHP_URL_SCHEME) . '://' . parse_url($this->url, PHP_URL_HOST) . '/robots.txt';

                try {
                    $httpClient = new HttpClient();
                    $this->cachedRobotsRequest = $httpClient->get($robotsUrl, [
                        'version' => config('settings.request_http_version'),
                        'proxy' => [
                            'http' => getRequestProxy(),
                            'https' => getRequestProxy()
                        ],
                        'timeout' => config('settings.request_timeout'),
                        'headers' => [
                            'User-Agent' => config('settings.request_user_agent')
                        ]
                    ]);
                } catch (\Exception $e) {}

                $robotsRequest = $this->cachedRobotsRequest;
            } else {
                $robotsRequest = $this->cachedRobotsRequest;
            }

            if ($robotsRequest) {
                $robotsRules = preg_split('/\n|\r/', $robotsRequest->getBody()->getContents(), -1, PREG_SPLIT_NO_EMPTY);
            } else {
                $robotsRules = [];
            }

            foreach ($robotsRules as $robotsRule) {
                $rule = explode(':', $robotsRule, 2);

                $directive = trim(strtolower($rule[0] ?? null));
                $value = trim($rule[1] ?? null);

                if ($directive == 'disallow' && $value) {
                    if (preg_match($this->formatRobotsRule($value), $this->url)) {
                        $robotsRulesFailed[] = $value;
                        $robots = false;
                    }
                }

                if ($directive == 'sitemap') {
                    // If the sitemap rule has a value
                    if ($value) {
                        $sitemaps[] = $value;
                    }
                }
            }

            // Noindex
            $noIndex = null;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('meta') as $node) {
                    if (strtolower($node->getAttribute('name')) == 'robots' || strtolower($node->getAttribute('name')) == 'googlebot') {
                        if (preg_match('/\bnoindex\b/', $node->getAttribute('content'))) {
                            $noIndex = $node->getAttribute('content');
                        }
                    }
                }
            }

            // Language
            $language = null;
            foreach ($domDocument->getElementsByTagName('html') as $node) {
                if ($node->getAttribute('lang')) {
                    $language = $node->getAttribute('lang');
                }
            }

            // Favicon
            $favicon = null;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('link') as $node) {
                    if (preg_match('/\bicon\b/i', $node->getAttribute('rel'))) {
                        $favicon = $this->url($node->getAttribute('href'));
                    }
                }
            }

            // Mixed content
            $mixedContent = [];
            // If the webpage was loaded over HTTPS
            if (str_starts_with($this->url, 'https://')) {
                foreach ($domDocument->getElementsByTagName('script') as $node) {
                    // If the script has a source
                    if ($node->getAttribute('src') && str_starts_with($node->getAttribute('src'), 'http://')) {
                        $mixedContent['JavaScripts'][] = $this->url($node->getAttribute('src'));
                    }
                }
                foreach ($domDocument->getElementsByTagName('link') as $node) {
                    // If the link is a stylesheet
                    if (preg_match('/\bstylesheet\b/', $node->getAttribute('rel')) && str_starts_with($node->getAttribute('href'), 'http://')) {
                        $mixedContent['CSS'][] = $this->url($node->getAttribute('href'));
                    }
                }
                foreach ($domDocument->getElementsByTagName('img') as $node) {
                    if (!empty($node->getAttribute('src')) && str_starts_with($node->getAttribute('src'), 'http://')) {
                        $mixedContent['Images'][] = $this->url($node->getAttribute('src'));
                    }
                }
                foreach ($domDocument->getElementsByTagName('source') as $node) {
                    if (!empty($node->getAttribute('src')) && str_starts_with($node->getAttribute('type'), 'audio/') && str_starts_with($node->getAttribute('src'), 'http://')) {
                        $mixedContent['Audios'][] = $this->url($node->getAttribute('src'));
                    }
                }
                foreach ($domDocument->getElementsByTagName('source') as $node) {
                    if (!empty($node->getAttribute('src')) && str_starts_with($node->getAttribute('type'), 'video/') && str_starts_with($node->getAttribute('src'), 'http://')) {
                        $mixedContent['Videos'][] = $this->url($node->getAttribute('src'));
                    }
                }
                foreach ($domDocument->getElementsByTagName('iframe') as $node) {
                    if (!empty($node->getAttribute('src')) && str_starts_with($node->getAttribute('src'), 'http://')) {
                        $mixedContent['Iframes'][] = $this->url($node->getAttribute('src'));
                    }
                }
            }

            // Unsafe cross-origin links
            $unsafeCrossOriginLinks = [];
            foreach ($domDocument->getElementsByTagName('a') as $node) {
                if (!$this->isInternalUrl($this->url($node->getAttribute('href')))) {
                    if ($node->getAttribute('target') == '_blank') {
                        if (!str_contains(strtolower($node->getAttribute('rel')), 'noopener') && !str_contains(strtolower($node->getAttribute('rel')), 'nofollow')) {
                            $unsafeCrossOriginLinks[] = $this->url($node->getAttribute('href'));
                        }
                    }
                }
            }

            // Plaintext email
            $plaintextEmails = [];
            preg_match_all('/([a-zA-Z0-9._-]+@[a-zA-Z0-9._-]+\.[a-zA-Z0-9_-]+)/i', $reportResponse, $plaintextEmails, PREG_UNMATCHED_AS_NULL);

            if (isset($plaintextEmails[0])) {
                // Validate the email address
                $plaintextEmails[0] = array_filter($plaintextEmails[0], function ($email) { return filter_var($email, FILTER_VALIDATE_EMAIL); });
            }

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

            // Image format
            $imageFormats = [];
            foreach ($domDocument->getElementsByTagName('img') as $node) {
                // If the node contains a src attribute
                if (!empty($node->getAttribute('src'))) {
                    // If the image is not in a next-gen format or an SVG
                    if (!in_array(mb_strtolower(pathinfo($this->url, PATHINFO_EXTENSION)), array_map('strtolower', preg_split('/\n|\r/', config('settings.report_limit_image_formats'), -1, PREG_SPLIT_NO_EMPTY))) && mb_strtolower(pathinfo($this->url($node->getAttribute('src')), PATHINFO_EXTENSION)) != 'svg') {
                        // Work-around for: https://bugs.php.net/bug.php?id=73175
                        $search = '\/';
                        foreach (preg_split('/\n|\r/', config('settings.report_limit_image_formats'), -1, PREG_SPLIT_NO_EMPTY) as $format) {
                            $search .= preg_quote(pathinfo($node->getAttribute('src'), PATHINFO_FILENAME)) . '\.' . strtolower(preg_quote($format)) . '\"|\/';
                        }
                        if (!preg_match('/' . mb_substr($search, 0, -3) . '/', $reportResponse)) {
                            $imageFormats[] = [
                                'url' => $this->url($node->getAttribute('src')),
                                'text' => cleanTagText($node->getAttribute('alt'))
                            ];
                        }
                    }
                }
            }

            // Defer JavaScript
            $deferJavaScript = [];
            foreach ($domDocument->getElementsByTagName('script') as $node) {
                // If the script has a source
                if ($node->getAttribute('src') && !$node->hasAttribute('defer')) {
                    $deferJavaScript[] = $this->url($node->getAttribute('src'));
                }
            }

            // DOM size
            $domNodesCount = count($domDocument->getElementsByTagName('*'));

            // Structured data
            $structuredData = [];
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('meta') as $node) {
                    if (preg_match('/\bog:\b/', $node->getAttribute('property')) && $node->getAttribute('content')) {
                        $structuredData['Open Graph'][$node->getAttribute('property')] = cleanTagText($node->getAttribute('content'));
                    }

                    if (preg_match('/\btwitter:\b/', $node->getAttribute('name')) && $node->getAttribute('content')) {
                        $structuredData['Twitter'][$node->getAttribute('name')] = cleanTagText($node->getAttribute('content'));
                    }
                }

                foreach ($domDocument->getElementsByTagName('script') as $node) {
                    if (strtolower($node->getAttribute('type')) == 'application/ld+json') {
                        $data = json_decode($node->nodeValue, true);

                        if (isset($data['@context']) && is_string($data['@context']) && in_array(mb_strtolower($data['@context']), ['https://schema.org', 'http://schema.org'])) {
                            $structuredData['Schema.org'] = $data;
                        }
                    }
                }
            }

            // Meta viewport
            $metaViewport = null;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('meta') as $node) {
                    if (strtolower($node->getAttribute('name')) == 'viewport') {
                        $metaViewport = cleanTagText($node->getAttribute('content'));
                    }
                }
            }

            // Charset
            $charset = null;
            foreach ($domDocument->getElementsByTagName('head') as $headNode) {
                foreach ($headNode->getElementsByTagName('meta') as $node) {
                    if ($node->getAttribute('charset')) {
                        $charset = cleanTagText($node->getAttribute('charset'));
                    }
                }
            }

            // Text to HTML ratio
            $textRatio = round(((!empty($reportResponse) && !empty($pageText)) ? (mb_strlen($pageText) / mb_strlen($reportResponse) * 100) : 0));

            // Deprecated HTML
            $deprecatedHtmlTags = [];
            foreach (preg_split('/\n|\r/', config('settings.report_limit_deprecated_html_tags'), -1, PREG_SPLIT_NO_EMPTY) as $tagName) {
                foreach ($domDocument->getElementsByTagName($tagName) as $node) {
                    if (isset($deprecatedHtmlTags[$node->nodeName])) {
                        $deprecatedHtmlTags[$node->nodeName] += 1;
                    } else {
                        $deprecatedHtmlTags[$node->nodeName] = 1;
                    }
                }
            }

            // Social
            $social = [];
            foreach ($domDocument->getElementsByTagName('a') as $node) {
                if (!empty($node->getAttribute('href')) && mb_substr($node->getAttribute('href'), 0, 1) != '#') {
                    if (!$this->isInternalUrl($this->url($node->getAttribute('href')))) {
                        $socials = ['twitter.com' => 'Twitter', 'www.twitter.com' => 'Twitter', 'facebook.com' => 'Facebook', 'www.facebook.com' => 'Facebook', 'instagram.com' => 'Instagram', 'www.instagram.com' => 'Instagram', 'youtube.com' => 'YouTube', 'www.youtube.com' => 'YouTube', 'linkedin.com' => 'LinkedIn', 'www.linkedin.com' => 'LinkedIn'];

                        $host = parse_url($this->url($node->getAttribute('href')), PHP_URL_HOST);

                        if (!empty($host) && array_key_exists($host, $socials)) {
                            $social[$socials[$host]][] = [
                                'url' => $this->url($node->getAttribute('href')),
                                'text' => cleanTagText($node->textContent),
                            ];
                        }
                    }
                }
            }

            // Inline CSS
            $inlineCss = [];
            foreach ($domDocument->getElementsByTagName('*') as $node) {
                if ($node->nodeName != 'svg' && !empty($node->getAttribute('style'))) {
                    $inlineCss[] = $node->getAttribute('style');
                }
            }

            // Title
            $data['results']['title'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $title
            ];

            // If there's no title
            if (!$title) {
                $data['results']['title']['passed'] = false;
                $data['results']['title']['errors']['missing'] = null;
            }

            // If the title length is incorrect
            if (mb_strlen($title) < config('settings.report_limit_min_title') || mb_strlen($title) > config('settings.report_limit_max_title')) {
                $data['results']['title']['passed'] = false;
                $data['results']['title']['errors']['length'] = ['min' => config('settings.report_limit_min_title'), 'max' => config('settings.report_limit_max_title')];
            }

            if ($titleTagsCount > 1) {
                $data['results']['title']['passed'] = false;
                $data['results']['title']['errors']['too_many'] = null;
            }

            // Meta description
            $data['results']['meta_description'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $metaDescription
            ];

            // If there's no meta description
            if (!$metaDescription) {
                $data['results']['meta_description']['passed'] = false;
                $data['results']['meta_description']['errors']['missing'] = null;
            }

            // Headings
            $data['results']['headings'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $headings
            ];

            // If there's no h1 tag
            if (!isset($headings['h1'])) {
                $data['results']['headings']['passed'] = false;
                $data['results']['headings']['errors']['missing'] = null;
            }

            // If there's more than one h1 tag on the page
            if (isset($headings['h1']) && count($headings['h1']) > 1) {
                $data['results']['headings']['passed'] = false;
                $data['results']['headings']['errors']['too_many'] = null;
            }

            // If the h1 tag is the same with the title tag
            if (isset($headings['h1'][0]) && $headings['h1'][0] == $title) {
                $data['results']['headings']['passed'] = false;
                $data['results']['headings']['errors']['duplicate'] = null;
            }

            // Content keywords
            $data['results']['content_keywords'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => array_intersect($titleKeywords, $bodyKeywords)
            ];

            // If the content keywords are not found in the title
            if (!array_intersect($titleKeywords, $bodyKeywords)) {
                $data['results']['content_keywords']['passed'] = false;
                $data['results']['content_keywords']['errors']['missing'] = $titleKeywords;
            }

            // Image keywords
            $data['results']['image_keywords'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => null
            ];

            // If there are images with no alt attribute set
            if (count($imageAlts) > 0) {
                $data['results']['image_keywords']['passed'] = false;
                $data['results']['image_keywords']['errors']['missing'] = $imageAlts;
            }

            // Image format
            $data['results']['image_format'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => preg_split('/\n|\r/', config('settings.report_limit_image_formats'), -1, PREG_SPLIT_NO_EMPTY)
            ];

            // If there are images that are not in WebP format
            if (count($imageFormats) > 0) {
                $data['results']['image_format']['passed'] = false;
                $data['results']['image_format']['errors']['bad_format'] = $imageFormats;
            }

            // In-page links
            $data['results']['in_page_links'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $pageLinks
            ];

            // If there are too many links
            if (array_sum(array_map('count', $pageLinks)) > config('settings.report_limit_max_links')) {
                $data['results']['in_page_links']['passed'] = false;
                $data['results']['in_page_links']['errors']['too_many'] = ['max' => config('settings.report_limit_max_links')];
            }

            // Load time
            $data['results']['load_time'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $urlRequest['stats']['total_time']
            ];

            // If the load time exceeds the limit
            if ($urlRequest['stats']['total_time'] > config('settings.report_limit_load_time')) {
                $data['results']['load_time']['passed'] = false;
                $data['results']['load_time']['errors']['too_slow'] = ['max' => config('settings.report_limit_load_time')];
            }

            // Page size
            $data['results']['page_size'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $urlRequest['stats']['size_download']
            ];

            // If the page size exceeds the limit
            if ($urlRequest['stats']['size_download'] > config('settings.report_limit_page_size')) {
                $data['results']['page_size']['passed'] = false;
                $data['results']['page_size']['errors']['too_large'] = ['max' => config('settings.report_limit_page_size')];
            }

            // HTTP requests
            $data['results']['http_requests'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $httpRequests
            ];

            // If there are too many HTTP requests
            if (array_sum(array_map('count', $httpRequests)) > config('settings.report_limit_http_requests')) {
                $data['results']['http_requests']['passed'] = false;
                $data['results']['http_requests']['errors']['too_many'] = ['max' => config('settings.report_limit_http_requests')];
            }

            // Defer JavaScript
            $data['results']['defer_javascript'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => null
            ];

            // If there are resources without the defer attribute
            if (count($deferJavaScript) > 0) {
                $data['results']['defer_javascript']['passed'] = false;
                $data['results']['defer_javascript']['errors']['missing'] = $deferJavaScript;
            }

            // DOM size
            $data['results']['dom_size'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => $domNodesCount
            ];

            // DOM size
            if ($domNodesCount > config('settings.report_limit_max_dom_nodes')) {
                $data['results']['dom_size']['passed'] = false;
                $data['results']['dom_size']['errors']['too_many'] = ['max' => config('settings.report_limit_max_dom_nodes')];
            }

            // DOCTYPE
            $data['results']['doctype'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $docType
            ];

            // If there is no doctype set
            if (!$docType) {
                $data['results']['doctype']['passed'] = false;
                $data['results']['doctype']['errors']['missing'] = null;
            }

            // Text compression
            $data['results']['text_compression'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $urlRequest['stats']['size_download'],
            ];

            // If the page is not text_compression compressed
            if (!in_array('gzip', $urlRequest['response']->getHeader('x-encoded-content-encoding'))) {
                $data['results']['text_compression']['passed'] = false;
                $data['results']['text_compression']['errors']['missing'] = null;
            }

            // Structured data
            $data['results']['structured_data'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $structuredData
            ];

            // If there's no structured data
            if (empty($structuredData)) {
                $data['results']['structured_data']['passed'] = false;
                $data['results']['structured_data']['errors']['missing'] = null;
            }

            // Meta viewport
            $data['results']['meta_viewport'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $metaViewport
            ];

            // If the page does not have a meta viewport set
            if (!$metaViewport) {
                $data['results']['meta_viewport']['passed'] = false;
                $data['results']['meta_viewport']['errors']['missing'] = null;
            }

            // HTTPS encryption
            $data['results']['https_encryption'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $urlRequest['stats']['url']
            ];

            // If the page is not served over HTTPS
            if (strtolower($httpScheme) != 'https') {
                $data['results']['https_encryption']['passed'] = false;
                $data['results']['https_encryption']['errors']['missing'] = 'https';
            }

            // SEO friendly URL
            $data['results']['seo_friendly_url'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $urlRequest['stats']['url']
            ];

            // If the URL contains characters that are not considered friendly (?=_%, )
            if (preg_match('/[\?\=\_\%\,\ ]/ui', $urlRequest['stats']['url'])) {
                $data['results']['seo_friendly_url']['passed'] = false;
                $data['results']['seo_friendly_url']['errors']['bad_format'] = null;
            }

            // If the title keywords are not found in URL keywords
            if (empty(array_filter($titleKeywords, function ($keyword) { if (strpos(mb_strtolower($this->url), mb_strtolower($keyword)) !== false) { return true; } return false; }))) {
                $data['results']['seo_friendly_url']['passed'] = false;
                $data['results']['seo_friendly_url']['errors']['missing'] = null;
            }

            // Language
            $data['results']['language'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $language
            ];

            // If the page doesn't have a language set
            if (!$language) {
                $data['results']['language']['passed'] = false;
                $data['results']['language']['errors']['missing'] = null;
            }

            // Favicon
            $data['results']['favicon'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $favicon
            ];

            // If the page doesn't have a favicon
            if (!$favicon) {
                $data['results']['favicon']['passed'] = false;
                $data['results']['favicon']['errors']['missing'] = null;
            }

            // Content length
            $data['results']['content_length'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => count($bodyKeywords)
            ];

            // If there are not enough words on the page
            if (count($bodyKeywords) < config('settings.report_limit_min_words')) {
                $data['results']['content_length']['passed'] = false;
                $data['results']['content_length']['errors']['too_few'] = ['min' => config('settings.report_limit_min_words')];
            }

            // Text to HTML ratio
            $data['results']['text_html_ratio'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => $textRatio
            ];

            // If the text ratio is less than the minimum ratio
            if ($textRatio < config('settings.report_limit_min_text_ratio')) {
                $data['results']['text_html_ratio']['passed'] = false;
                $data['results']['text_html_ratio']['errors']['too_small'] = ['min' => config('settings.report_limit_min_text_ratio')];
            }

            // Charset
            $data['results']['charset'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $charset
            ];

            // If the page doesn't have a charset set
            if (!$charset) {
                $data['results']['charset']['passed'] = false;
                $data['results']['charset']['errors']['missing'] = null;
            }

            // Deprecated HTML tags
            $data['results']['deprecated_html_tags'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => null
            ];

            // If the page has deprecated HTML tags
            if (count($deprecatedHtmlTags) > 1) {
                $data['results']['deprecated_html_tags']['passed'] = false;
                $data['results']['deprecated_html_tags']['errors']['bad_tags'] = $deprecatedHtmlTags;
            }

            // 404 page
            $data['results']['404_page'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $notFoundPage
            ];

            // If the website does not have a 404 page
            if (!$notFoundPage) {
                $data['results']['404_page']['passed'] = false;
                $data['results']['404_page']['errors']['missing'] = null;
            }

            // Noindex
            $data['results']['noindex'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => $noIndex
            ];

            // If the website has noindex
            if ($noIndex) {
                $data['results']['noindex']['passed'] = false;
                $data['results']['noindex']['errors']['missing'] = null;
            }

            // Robots
            $data['results']['robots'] = [
                'passed' => true,
                'importance' => 'high',
                'value' => null
            ];

            // If the page is blocked by robots.txt rule
            if (!$robots) {
                $data['results']['robots']['passed'] = false;
                $data['results']['robots']['errors']['failed'] = $robotsRulesFailed;
            }

            // Sitemap
            $data['results']['sitemap'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => $sitemaps
            ];

            // If the website does not have sitemaps
            if (empty($sitemaps)) {
                $data['results']['sitemap']['passed'] = false;
                $data['results']['sitemap']['errors']['failed'] = null;
            }

            // Mixed content
            $data['results']['mixed_content'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => null
            ];

            // If there are mixed content resources
            if (!empty($mixedContent)) {
                $data['results']['mixed_content']['passed'] = false;
                $data['results']['mixed_content']['errors']['failed'] = $mixedContent;
            }

            // Server signature
            $data['results']['server_signature'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => $urlRequest['response']->getHeader('server'),
            ];

            // If the page has a server signature
            if (!empty($urlRequest['response']->getHeader('server'))) {
                $data['results']['server_signature']['passed'] = false;
                $data['results']['server_signature']['errors']['failed'] = null;
            }

            if (config('settings.request_http_version') == '2') {
                // HTTP2
                $data['results']['http2'] = [
                    'passed' => true,
                    'importance' => 'medium',
                    'value' => $urlRequest['response']->getProtocolVersion(),
                ];
            }

            if (config('settings.request_http_version') == '2') {
                // If the page does not use the HTTP2 protocol
                if ($urlRequest['response']->getProtocolVersion() != 2) {
                    $data['results']['http2']['passed'] = false;
                    $data['results']['http2']['errors']['failed'] = null;
                }
            }

            // HTST
            $data['results']['htst'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => $urlRequest['response']->getHeader('strict-transport-security'),
            ];

            // If the page does not use HTST
            if (empty($urlRequest['response']->getHeader('strict-transport-security'))) {
                $data['results']['htst']['passed'] = false;
                $data['results']['htst']['errors']['missing'] = null;
            }

            // Unsafe cross-origin links
            $data['results']['unsafe_cross_origin_links'] = [
                'passed' => true,
                'importance' => 'medium',
                'value' => null
            ];

            // If there are unsafe cross-origin links
            if (count($unsafeCrossOriginLinks) > 0) {
                $data['results']['unsafe_cross_origin_links']['passed'] = false;
                $data['results']['unsafe_cross_origin_links']['errors']['failed'] = $unsafeCrossOriginLinks;
            }

            // Plaintext email
            $data['results']['plaintext_email'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => null
            ];

            // If there are plaintext emails
            if (isset($plaintextEmails[0]) && !empty($plaintextEmails[0])) {
                $data['results']['plaintext_email']['passed'] = false;
                $data['results']['plaintext_email']['errors']['failed'] = $plaintextEmails[0];
            }

            // Structured data
            $data['results']['social'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => $social
            ];

            // If there's no social links
            if (empty($social)) {
                $data['results']['social']['passed'] = false;
                $data['results']['social']['errors']['missing'] = null;
            }

            // Inline CSS
            $data['results']['inline_css'] = [
                'passed' => true,
                'importance' => 'low',
                'value' => null
            ];

            // If the page has inline CSS
            if (count($inlineCss) > 1) {
                $data['results']['inline_css']['passed'] = false;
                $data['results']['inline_css']['errors']['failed'] = $inlineCss;
            }

            $totalPoints = 0;
            $resultPoints = 0;
            foreach ($data['results'] as $key => $value) {
                $totalPoints = $totalPoints + config('settings.report_score_' . $value['importance']);

                if ($value['passed']) {
                    $resultPoints += config('settings.report_score_' . $value['importance']);
                }
            }

            // If there's no report
            if (!$report->id) {
                $report->url = $this->url;
                $report->user_id = ($request->user()->id ?? 0);
            }

            $report->results = mb_convert_encoding($data['results'], 'UTF-8', 'UTF-8');
            $report->project = $report->fullUrl;
            $report->score = (($report->reportScore / $report->totalScore) * 100);
            $report->generated_at = Carbon::now();
        }

        if ($request->has('privacy')) {
            $report->privacy = $request->input('privacy');
        }

        if ($request->has('password')) {
            $report->password = $request->input('password');
        }

        // Crayonweb custom fields, from the old report form. The v17 form
        // and insert omit them, but the live reports table had company and
        // contact_name NOT NULL with no default, so a new report failed
        // with SQLSTATE 1364. The 2026-12-07 migration makes them
        // nullable; also set a safe empty default here so a report saves
        // even before that migration has run. On update, only overwrite a
        // field when the request actually carries it, so an edit form
        // without these fields keeps the stored values.
        if ($request->has('company')) {
            $report->company = $request->input('company');
        } elseif (!$report->id) {
            $report->company = '';
        }

        if ($request->has('contact_name')) {
            $report->contact_name = $request->input('contact_name');
        } elseif (!$report->id) {
            $report->contact_name = '';
        }

        if ($request->has('website_type')) {
            $websiteType = $request->input('website_type');
            $report->web_type = is_array($websiteType) ? implode(',', $websiteType) : $websiteType;
        }

        if ($request->has('website_goals')) {
            $websiteGoals = $request->input('website_goals');
            $report->web_goals = is_array($websiteGoals) ? implode(',', $websiteGoals) : $websiteGoals;
        }

        if ($request->has('comment')) {
            $report->comments = $request->input('comment');
        }

        $report->save();

        return $report;
    }

    /**
     * Manual audit auto-prefill (restored from the old app, ReportTrait
     * model() lines 118-380). Fetches the URL once and computes the
     * values automation can fill in for the manual 5-step wizard:
     * ssl_domain, responsive, gtag, ganalytics, seo (title 2 / meta
     * description 1 / meta keywords 3), page_speed (5 down to 1 on
     * load-time thresholds 2, 3, 4, 5, 6 seconds), page_404, alt_tags
     * and favicon, plus the extra data (fullUrl, load_time, page_size,
     * http_requests, https_encryption) stored on the report. GTM/GA
     * detection looks for gtag.js, googletagmanager.com and
     * analytics.js, as before. The automated v17 checks in model()
     * are untouched; this only feeds the wizard form, and the user can
     * change every prefilled value before saving.
     *
     * @param string $url
     * @return array ['data' => [...], 'extradata' => [...]]
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    protected function manualPrefill($url)
    {
        $urlRequest = $this->fetchUrl($url);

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
        foreach ($domDocument->getElementsByTagName('head') as $headNode) {
            foreach ($headNode->getElementsByTagName('title') as $titleNode) {
                $title = cleanTagText($titleNode->textContent) ? 2 : 0;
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
                'version' => config('settings.request_http_version'),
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

        return [
            'data' => $data,
            'extradata' => $extradata,
        ];
    }

    /**
     * List all links on a page (broken-link checker, restored from the
     * old app). Used by the manual wizard's broken_links field: the
     * wizard lists the links, then checks each one with checkSyncLink().
     *
     * @param Request $request
     * @return array
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    protected function reportsSyncLinks($request)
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
            'allLinks' => $filteredLinks ?? [],
            'brokenLinks' => $brokenLinks
        ];
    }

    /**
     * Check one link with cURL (broken-link checker, restored from the
     * old app). Marks the link broken when it answers 404, and removes
     * it from the remaining list.
     *
     * @param Request $request
     * @return array
     */
    protected function checkSyncLink($request)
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
            'version' => config('settings.request_http_version'),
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
            return parse_url($this->url, PHP_URL_SCHEME).'://'.trim($url, '/');
        }

        if (mb_strpos($url, '/') === 0) {
            return rtrim(parse_url($this->url, PHP_URL_SCHEME).'://'.parse_url($this->url, PHP_URL_HOST), '/').'/'.ltrim($url, '/');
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

        return rtrim(parse_url($this->url, PHP_URL_SCHEME).'://'.parse_url($this->url, PHP_URL_HOST), '/').'/'.ltrim($url, '/');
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
}
