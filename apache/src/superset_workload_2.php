
<?php
// =========================================================================
// 1. CONFIGURATION
// =========================================================================
$supersetDomain = 'http://15.235.101.53:8088';
$dashboardUuid  = '1af81d14-a802-4444-9e02-34500a752a91';
$filtersKey     = 'vcXH_G7agYY';

$supersetInternalUrl = 'http://superset_app:8088';

// Service account credentials on Superset (must have 'can_grant_guest_token' permission)
$supersetUser   = 'admin';
$supersetPass   = 'SuperSetAdminPass#01';

// =========================================================================
// 2. BACKEND API ENDPOINT FOR GUEST TOKEN (?action=token)
// =========================================================================

if (isset($_GET['action']) && $_GET['action'] === 'token') {
    header('Content-Type: application/json');

    // Use $supersetInternalUrl if set, otherwise fallback to $supersetDomain
    $apiBase = $supersetInternalUrl ?? $supersetDomain;
    $cookieFile = tempnam(sys_get_temp_dir(), 'superset_cookie_');

    // Step A: Log in to Superset to get an access_token
    $loginPayload = json_encode([
        'username' => $supersetUser,
        'password' => $supersetPass,
        'provider' => 'db',
        'refresh'  => true
    ]);

    $ch = curl_init("$apiBase/api/v1/security/login");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $loginPayload,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_TIMEOUT        => 15
    ]);
    $loginResponse = curl_exec($ch);
    $loginHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError     = curl_error($ch);
    curl_close($ch);

    if ($curlError || $loginHttpCode !== 200) {
        @unlink($cookieFile);
        http_response_code(502);
        echo json_encode([
            'error'   => 'Failed to authenticate with Superset',
            'details' => $curlError ?: $loginResponse
        ]);
        exit;
    }

    $accessToken = json_decode($loginResponse, true)['access_token'] ?? '';

    // Step B: Fetch CSRF token & bind session cookie
    $ch = curl_init("$apiBase/api/v1/security/csrf_token/");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            "Authorization: Bearer $accessToken"
        ],
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_TIMEOUT        => 15
    ]);
    $csrfResponse = curl_exec($ch);
    $csrfHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $csrfToken = json_decode($csrfResponse, true)['result'] ?? '';

    if ($csrfHttpCode !== 200 || empty($csrfToken)) {
        @unlink($cookieFile);
        http_response_code(502);
        echo json_encode([
            'error'   => 'Failed to fetch CSRF token',
            'details' => $csrfResponse
        ]);
        exit;
    }

    // Step C: Request Guest Token using Bearer JWT + X-CSRFToken + Session Cookie
    $guestPayload = json_encode([
        'user' => [
            'username'   => 'guest_tester',
            'first_name' => 'Test',
            'last_name'  => 'User'
        ],
        'resources' => [
            [
                'type' => 'dashboard',
                'id'   => $dashboardUuid
            ]
        ],
        'rls' => []
    ]);

    $ch = curl_init("$apiBase/api/v1/security/guest_token/");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $guestPayload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            "Authorization: Bearer $accessToken",
            "X-CSRFToken: $csrfToken",
            "Referer: $apiBase"
        ],
        CURLOPT_COOKIEJAR      => $cookieFile,
        CURLOPT_COOKIEFILE     => $cookieFile,
        CURLOPT_TIMEOUT        => 15
    ]);
    $guestResponse = curl_exec($ch);
    $guestHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    @unlink($cookieFile);

    if ($guestHttpCode !== 200) {
        http_response_code(502);
        echo json_encode([
            'error'   => 'Failed to fetch guest token',
            'details' => $guestResponse
        ]);
        exit;
    }

    echo $guestResponse;
    exit;
}

// =========================================================================
// 3. SIMULATED CONTENT WORKLOAD DATA
// =========================================================================
$simulatedMetrics = [
    ['label' => 'Active Nodes', 'value' => '142 / 150', 'delta' => '+4.2%'],
    ['label' => 'Avg Query Latency', 'value' => '184 ms', 'delta' => '-12 ms'],
    ['label' => 'Ingestion Rate', 'value' => '18.4k rows/s', 'delta' => '+1.1k'],
    ['label' => 'Cache Hit Ratio', 'value' => '94.8%', 'delta' => '+0.6%'],
];

$simulatedLogs = [
    ['time' => '10:11:04', 'service' => 'worker-eu-west-1', 'msg' => 'Batch aggregation completed in 412ms'],
    ['time' => '10:09:51', 'service' => 'superset-cache',   'msg' => 'Warm-up triggered for dashboard ID 11'],
    ['time' => '10:07:22', 'service' => 'auth-proxy',       'msg' => 'Issued guest JWT for embedded session'],
    ['time' => '10:04:19', 'service' => 'ingest-pipeline',  'msg' => 'Partition 2026-12-10 synced without errors'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Workload Simulation</title>
    <!-- Load Superset Embedded SDK from unpkg CDN -->
    <script src="superset-embedded-sdk.min.js"></script>
    <script>window.supersetEmbeddedSdk || document.write('<script src="https://cdn.jsdelivr.net/npm/@superset-ui/embedded-sdk"><\/script>')</script>

    <style>
        :root {
            --bg: #0f172a;
            --surface: #1e293b;
            --border: #334155;
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --success: #10b981;
            --danger: #ef4444;
        }
        * { box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; }
        body {
            background: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 1.5rem;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .badge {
            background: rgba(59, 130, 246, 0.15);
            color: var(--accent);
            padding: 0.35rem 0.75rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        /* Simulated KPI Grid */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1.25rem;
        }
        .kpi-label { color: var(--muted); font-size: 0.85rem; }
        .kpi-val { font-size: 1.6rem; font-weight: 700; margin: 0.4rem 0; }
        .kpi-delta { color: var(--success); font-size: 0.8rem; }

        /* Embedded Superset Container */
        .embed-wrapper {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        .embed-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.75rem;
            font-size: 0.9rem;
            color: var(--muted);
        }
        #superset-container {
            width: 100%;
            height: 750px;
            background: #ffffff;
            border-radius: 6px;
            overflow: hidden;
        }
        /* Force the SDK-injected iframe to fill the container */
        #superset-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        .error-box {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid var(--danger);
            color: #fca5a5;
            padding: 1rem;
            border-radius: 6px;
            display: none;
            margin-bottom: 1rem;
        }

        /* Simulated Workload Table */
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td {
            text-align: left;
            padding: 0.75rem;
            border-bottom: 1px solid var(--border);
        }
        th { color: var(--muted); font-weight: 600; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <div>
            <h1 style="margin:0; font-size:1.5rem;">📊 Operational Workload &amp; BI Portal</h1>
            <small style="color: var(--muted);">Simulated host application embedding Superset Dashboard #11</small>
        </div>
        <span class="badge">Environment: Staging / Test</span>
    </header>

    <!-- Simulated Top Workload Widgets -->
    <div class="kpi-grid">
        <?php foreach ($simulatedMetrics as $kpi): ?>
            <div class="card">
                <div class="kpi-label"><?= htmlspecialchars($kpi['label']) ?></div>
                <div class="kpi-val"><?= htmlspecialchars($kpi['value']) ?></div>
                <div class="kpi-delta"><?= htmlspecialchars($kpi['delta']) ?> vs last hour</div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Error Banner if Token Fetch Fails -->
    <div id="error-banner" class="error-box"></div>

    <!-- Superset Dashboard Mount Point -->
    <div class="embed-wrapper">
        <div class="embed-header">
            <span><strong>Embedded Superset View</strong> (UUID: <code><?= htmlspecialchars($dashboardUuid) ?></code>)</span>
            <span id="status-text">Initializing SDK...</span>
        </div>
        <div id="superset-container"></div>
    </div>

    <!-- Simulated Bottom Workload Logs -->
    <div class="card">
        <h3 style="margin-top:0; font-size:1.1rem;">Simulated Background Workload Events</h3>
        <table>
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Service</th>
                    <th>Event Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($simulatedLogs as $log): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($log['time']) ?></code></td>
                        <td><?= htmlspecialchars($log['service']) ?></td>
                        <td><?= htmlspecialchars($log['msg']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>


<script>
    const statusText  = document.getElementById('status-text');
    const errorBanner = document.getElementById('error-banner');

    function showError(msg) {
        errorBanner.textContent = msg;
        errorBanner.style.display = 'block';
        statusText.textContent = 'Failed';
    }

    async function fetchGuestTokenFromBackend() {
        statusText.textContent = 'Requesting guest token...';
        const response = await fetch('?action=token');
        const data = await response.json();

        if (!response.ok || !data.token) {
            const msg = data.error ? `${data.error}: ${data.details || ''}` : 'Invalid token response';
            showError('Superset Auth Error — ' + msg);
            throw new Error(msg);
        }

        statusText.textContent = 'Authenticated (Guest Token Active)';
        return data.token;
    }

    if (typeof supersetEmbeddedSdk === 'undefined') {
        showError('SDK Load Error — Could not load @superset-ui/embedded-sdk from unpkg.com');
    } else {
        supersetEmbeddedSdk.embedDashboard({
            id: <?= json_encode($dashboardUuid) ?>,
            supersetDomain: <?= json_encode($supersetDomain) ?>,
            mountPoint: document.getElementById('superset-container'),
            fetchGuestToken: () => fetchGuestTokenFromBackend(),
            dashboardUiConfig: {
                hideTitle: false,
                filters: {
                    expanded: true
                },
                urlParams: {
                    native_filters_key: <?= json_encode($filtersKey) ?>
                }
            }
        });
    }
</script>
</body>
</html>

