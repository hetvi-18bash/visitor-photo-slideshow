<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/uploads.php';

sendPageHeaders();
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_secure' => $secure,
    'cookie_samesite' => 'Strict',
    'cache_limiter' => '',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
$receipt = $_SESSION['receipt'] ?? null;
unset($_SESSION['receipt']);
$name = '';
$city = '';
$visitNote = '';
$errorMessage = null;
$browserKey = $_COOKIE['visitor_browser'] ?? '';
if (!is_string($browserKey) || preg_match('/\A[a-f0-9]{64}\z/', $browserKey) !== 1) {
    // Keep the same identity on open form tabs until the browser receives its cookie.
    $browserKey = $_SESSION['browser_key'] ??= bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $city = is_string($_POST['city'] ?? null) ? trim($_POST['city']) : '';
    $visitNote = is_string($_POST['visit_note'] ?? null) ? trim($_POST['visit_note']) : '';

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
        if (preg_match('/\A[^\p{C}]{0,60}\z/u', $city) !== 1) {
            throw new UploadError('Enter a city with up to 60 characters.');
        }
        if (preg_match('/\A[^\p{C}]{0,140}\z/u', $visitNote) !== 1) {
            throw new UploadError('Enter a visit note with up to 140 characters.');
        }
        if (($_POST['consent'] ?? null) !== 'photos-and-details') {
            throw new UploadError('Review the consent below and agree before uploading photos.');
        }

        $photos = normalizePhotos($_FILES['photos'] ?? []);
        $_SESSION['receipt'] = saveUpload(
            db(), $name, $browserKey, $photos, $city === '' ? null : $city, $visitNote === '' ? null : $visitNote
        );
        setcookie('visitor_browser', $browserKey, [
            'expires' => time() + 365 * 24 * 60 * 60,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        unset($_SESSION['csrf']);
        session_write_close();
        header('Location: ./', true, 303);
        exit;
    } catch (UploadError $error) {
        http_response_code(422);
        $errorMessage = $error->getMessage();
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
            <a class="display-link" href="display.php" target="_blank" rel="noopener">Open display<span aria-hidden="true"> ↗</span></a>
        </header>
        <main class="layout" aria-labelledby="page-title">
            <div class="intro">
                <h1 id="page-title">Share your<br class="wide-break"> photos.</h1>
                <p>Send up to three photos to the event screen. New uploads go to the queue, and saved photos keep playing between uploads.</p>
                <div class="returning">
                    <h2>Been here before?</h2>
                    <p>Use the same name in this browser to play your earlier photos after your new ones.</p>
                </div>
            </div>
            <section class="card" aria-label="Photo upload">
                <?php if ($errorMessage !== null): ?>
                    <p class="notice error" role="alert"><?= escape($errorMessage) ?> Select your photos again before retrying.</p>
                <?php elseif ($receipt !== null): ?>
                    <div class="notice" role="status">
                        <p><strong><?= $receipt['photo_count'] === 1 ? 'Photo queued' : $receipt['photo_count'] . ' photos queued' ?>.</strong>
                        <?php if ($receipt['previous_count'] > 0): ?>
                            <?= $receipt['previous_count'] ?> from your earlier visits will follow.
                        <?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                    <div class="field">
                        <label for="name">Your name</label>
                        <input id="name" name="name" autocomplete="name" value="<?= escape($name) ?>" required>
                    </div>
                    <div class="field">
                        <label for="photos">Photos</label>
                        <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png" multiple required aria-describedby="photo-hint">
                        <p class="hint" id="photo-hint">Up to 3 JPG or PNG files, 5 MB each.</p>
                    </div>
                    <fieldset class="details">
                        <legend>Public details <span class="optional">(optional)</span></legend>
                        <div class="detail-fields">
                            <div class="field">
                                <label for="city">City</label>
                                <input id="city" name="city" autocomplete="off" value="<?= escape($city) ?>">
                            </div>
                            <div class="field">
                                <label for="visit_note">Visit note</label>
                                <input id="visit_note" name="visit_note" autocomplete="off" value="<?= escape($visitNote) ?>" aria-describedby="note-hint">
                                <p class="hint" id="note-hint">Up to 140 characters.</p>
                            </div>
                        </div>
                    </fieldset>
                    <label class="consent">
                        <input type="checkbox" name="consent" value="photos-and-details" required>
                        <span>Everyone pictured has given me permission. I agree to show my new and earlier photos, name, and any details I enter in the public slideshow. I can ask the operator to remove them.</span>
                    </label>
                    <button type="submit">Upload photos</button>
                </form>
            </section>
        </main>
    </div>
</body>
</html>
