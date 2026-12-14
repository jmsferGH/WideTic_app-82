<?php
$dataFile = __DIR__ . '/links.json';

// Initialize JSON storage if it doesn't exist
if (!file_exists($dataFile)) {
    file_put_contents($dataFile, json_encode([], JSON_PRETTY_PRINT));
}

$links = json_decode(file_get_contents($dataFile), true) ?? [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($title !== '' && $url !== '') {
            $links[] = [
                'id' => uniqid(),
                'title' => $title,
                'url' => $url,
                'notes' => $notes,
                'added' => date('Y-m-d H:i')
            ];
            file_put_contents($dataFile, json_encode($links, JSON_PRETTY_PRINT));
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        $links = array_values(array_filter($links, fn($item) => $item['id'] !== $id));
        file_put_contents($dataFile, json_encode($links, JSON_PRETTY_PRINT));
    }

    // Redirect to prevent form resubmission on refresh
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Site Hub</title>
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #3b82f6;
            --accent-hover: #2563eb;
            --danger: #ef4444;
            --border: #334155;
        }
        * { box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; }
        body {
            background: var(--bg);
            color: var(--text);
            max-width: 900px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        h1 { margin-bottom: 1.5rem; font-size: 1.75rem; }
        .form-card {
            background: var(--card);
            padding: 1.25rem;
            border-radius: 8px;
            border: 1px solid var(--border);
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr 1.5fr auto;
            gap: 0.75rem;
            align-items: end;
        }
        @media (max-width: 768px) {
            .form-card { grid-template-columns: 1fr; }
        }
        label { display: block; font-size: 0.8rem; color: var(--muted); margin-bottom: 0.3rem; }
        input {
            width: 100%;
            padding: 0.6rem;
            border-radius: 6px;
            border: 1px solid var(--border);
            background: var(--bg);
            color: var(--text);
        }
        button {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 6px;
            background: var(--accent);
            color: white;
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: var(--accent-hover); }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1rem;
        }
        .link-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .link-card a {
            color: var(--accent);
            font-size: 1.15rem;
            font-weight: 600;
            text-decoration: none;
            word-break: break-word;
        }
        .link-card a:hover { text-decoration: underline; }
        .url-preview { font-size: 0.8rem; color: var(--muted); margin: 0.25rem 0 0.75rem; }
        .notes { font-size: 0.9rem; margin-bottom: 1rem; color: #cbd5e1; }
        .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid var(--border);
            padding-top: 0.75rem;
            font-size: 0.75rem;
            color: var(--muted);
        }
        .btn-delete {
            background: transparent;
            color: var(--danger);
            padding: 0.2rem 0.5rem;
            font-size: 0.75rem;
        }
        .btn-delete:hover { background: rgba(239, 68, 68, 0.15); }
    </style>
</head>
<body>

    <h1>🧪 Test Environment Hub</h1>

    <form method="POST" class="form-card">
        <input type="hidden" name="action" value="add">
        <div>
            <label for="title">Feature / Page Name</label>
            <input type="text" id="title" name="title" placeholder="e.g., Auth Flow v2" required>
        </div>
        <div>
            <label for="url">Relative Path or URL</label>
            <input type="text" id="url" name="url" placeholder="e.g., /tests/login.php" required>
        </div>
        <div>
            <label for="notes">Notes (Optional)</label>
            <input type="text" id="notes" name="notes" placeholder="Testing session timeout...">
        </div>
        <button type="submit">+ Add Link</button>
    </form>

    <?php if (empty($links)): ?>
        <p style="color: var(--muted);">No test subpages added yet. Use the form above to add one.</p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($links as $item): ?>
                <div class="link-card">
                    <div>
                        <a href="<?= htmlspecialchars($item['url']) ?>" target="_blank">
                            <?= htmlspecialchars($item['title']) ?> ↗
                        </a>
                        <div class="url-preview"><?= htmlspecialchars($item['url']) ?></div>
                        <?php if (!empty($item['notes'])): ?>
                            <div class="notes"><?= htmlspecialchars($item['notes']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <span>Added <?= htmlspecialchars($item['added']) ?></span>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">
                            <button type="submit" class="btn-delete">Remove</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</body>
</html>

