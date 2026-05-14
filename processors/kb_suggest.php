<?php
// processors/kb_suggest.php
// Returns JSON with knowledge-base suggestions from public sources (Wikipedia + YouTube)
// GET params: q (query string built from device + issue)

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($q === '') {
    http_response_code(400);
    echo json_encode(['error' => 'missing_query']);
    exit;
}

function http_get_json(string $url, int $timeout = 6) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_USERAGENT => 'PMCTEMO-KB/1.0 (+https://example.local)'
    ]);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($resp === false || $code >= 400) {
        return null;
    }
    $data = json_decode($resp, true);
    return $data ?: null;
}

// 1) Wikipedia: find best matching page title
$wikiTitle = null;
$wikiSummary = null;
$wikiUrl = null;
try {
    $searchUrl = 'https://en.wikipedia.org/w/rest.php/v1/search/title?q=' . urlencode($q) . '&limit=1';
    $search = http_get_json($searchUrl);
    if ($search && isset($search['pages'][0]['title'])) {
        $wikiTitle = $search['pages'][0]['title'];
        $summaryUrl = 'https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($wikiTitle);
        $sum = http_get_json($summaryUrl);
        if ($sum) {
            $wikiSummary = $sum['extract'] ?? null;
            $wikiUrl = $sum['content_urls']['desktop']['page'] ?? ('https://en.wikipedia.org/wiki/' . rawurlencode($wikiTitle));
        }
    }
} catch (Throwable $e) {
    // ignore wiki failures
}

// 2) YouTube: try Data API if API key exists, else provide search URL only
$ytApiKey = getenv('YOUTUBE_API_KEY');
$videoEmbed = null;
$videoSearchUrl = 'https://www.youtube.com/results?search_query=' . urlencode($q);
try {
    if ($ytApiKey) {
        $ytUrl = 'https://www.googleapis.com/youtube/v3/search?part=snippet&type=video&maxResults=1&q=' . urlencode($q) . '&key=' . urlencode($ytApiKey);
        $yt = http_get_json($ytUrl);
        if ($yt && !empty($yt['items'][0]['id']['videoId'])) {
            $vid = $yt['items'][0]['id']['videoId'];
            $videoEmbed = 'https://www.youtube.com/embed/' . $vid;
            $videoSearchUrl = 'https://www.youtube.com/watch?v=' . $vid;
        }
    }
} catch (Throwable $e) {
    // ignore youtube failures
}

$result = [
    'query' => $q,
    'summary' => $wikiSummary,
    'wiki_url' => $wikiUrl,
    'video_embed' => $videoEmbed,
    'youtube_url' => $videoSearchUrl
];

echo json_encode($result);
