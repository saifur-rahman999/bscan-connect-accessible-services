<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>B-SCAN Connect preview</title>
</head>
<body>
    <main>
        <h1>B-SCAN Connect preview</h1>
        <p id="preview-status" role="status">Opening the directory…</p>
        <noscript><p>Enable JavaScript and open the original preview link again.</p></noscript>
        <form id="preview-link" method="post" action="{{ route('tester-preview.redeem', absolute: false) }}" hidden>
            @csrf
            <input type="hidden" name="token">
        </form>
    </main>
    <script>
        const token = window.location.hash.slice(1);
        if (/^[a-f0-9]{64}$/.test(token)) {
            const form = document.getElementById('preview-link');
            form.elements.token.value = token;
            window.history.replaceState(null, '', window.location.pathname);
            form.requestSubmit();
        } else {
            document.getElementById('preview-status').textContent = 'Open the full preview link you received.';
        }
    </script>
</body>
</html>
