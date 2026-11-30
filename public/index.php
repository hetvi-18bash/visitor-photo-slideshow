<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/uploads.php';

sendPageHeaders();
session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Strict',
    'cache_limiter' => '',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$receipt = $_SESSION['receipt'] ?? null;
unset($_SESSION['receipt']);
$name = '';
$code = '';
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $submittedCode = $_POST['return_code'] ?? '';
    $code = is_string($submittedCode) ? strtoupper(trim($submittedCode)) : '';
    $validCode = $code === '' || preg_match('/\A[A-F0-9]{24}\z/', $code) === 1;

    try {
        $bodyLimit = ini_parse_quantity((string) ini_get('post_max_size'));
        if ($bodyLimit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $bodyLimit) {
            throw new UploadError('The upload was too large. Choose up to three photos of 5 MiB each.');
        }
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
            throw new UploadError('This form has expired. Please select your photos and try again.');
        }
        if ($name === '' || preg_match('/\A[^\p{C}]{1,80}\z/u', $name) !== 1) {
            throw new UploadError('Enter a name with 1 to 80 characters.');
        }
        if (!is_string($submittedCode) || !$validCode) {
            throw new UploadError('Enter the 24-character return code, or leave it blank for a first visit.');
        }
        if (($_POST['consent'] ?? null) !== 'yes') {
            throw new UploadError('Consent is required before photos can be shown.');
        }

        $photos = normalizePhotos($_FILES['photos'] ?? []);
        $_SESSION['receipt'] = saveUpload(db(), $name, $code, $photos);
        unset($_SESSION['csrf']);
        session_write_close();
        header('Location: ./', true, 303);
        exit;
    } catch (UploadError $error) {
        http_response_code(422);
        $errorMessage = $error->getMessage();
        if (!$validCode) {
            $code = '';
        }
    } catch (Throwable $error) {
        logFailure($error);
        http_response_code(503);
        $errorMessage = 'The upload service is unavailable. Ask the event operator to check the setup.';
    }
}
session_write_close();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upload photos | Visitor Photo Slideshow</title>
    <?php require __DIR__ . '/../app/styles.php'; ?>
</head>
<body>
    <div class="shell">
        <header class="top">
            <strong>Visitor Photo Slideshow</strong>
            <a href="display.php" target="_blank" rel="noopener">Open display<span aria-hidden="true"> ↗</span></a>
        </header>
        <main class="card">
            <h1>Add your photos</h1>
            <p class="intro">Share up to three photos to appear on the event screen.</p>
            <?php if ($errorMessage !== null): ?>
                <p class="notice error" role="alert"><?= escape($errorMessage) ?></p>
            <?php elseif ($receipt !== null): ?>
                <div class="notice" role="status">
                    <p><strong><?= $receipt['photo_count'] === 1 ? 'Photo queued' : $receipt['photo_count'] . ' photos queued' ?>.</strong>
                    <?php if ($receipt['previous_count'] > 0): ?>
                        <?= $receipt['previous_count'] ?> from your earlier visits will follow.
                    <?php endif; ?>
                    </p>
                    <?php if ($receipt['return_code'] !== null): ?>
                        <p>Save this private code for your next visit.</p>
                        <p><code><?= escape($receipt['return_code']) ?></code></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                <div class="field">
                    <label for="name">Your name</label>
                    <input id="name" name="name" autocomplete="name" value="<?= escape($name) ?>" required>
                </div>
                <div class="field">
                    <label for="return_code">Return code <span class="optional">(optional)</span></label>
                    <input id="return_code" name="return_code" autocomplete="off" maxlength="24" spellcheck="false" value="<?= escape($code) ?>" aria-describedby="code-hint">
                    <p class="hint" id="code-hint">Enter your code to include photos from earlier visits.</p>
                </div>
                <div class="field">
                    <label for="photos">Photos</label>
                    <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png" multiple required aria-describedby="photo-hint">
                    <p class="hint" id="photo-hint">JPEG or PNG, up to 5 MiB per photo.</p>
                </div>
                <label class="consent">
                    <input type="checkbox" name="consent" value="yes" required>
                    <span>I have permission from everyone pictured and agree to show my new and previous photos on the public event screen. I can ask the operator to remove them.</span>
                </label>
                <button type="submit">Upload photos</button>
            </form>
        </main>
    </div>
</body>
</html>
