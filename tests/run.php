<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/uploads.php';
require __DIR__ . '/../app/slideshow.php';

function check(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('Failed: ' . $label);
    }
    echo "PASS $label\n";
}

function samplePhoto(string $path, int $red, int $width): string
{
    $image = imagecreatetruecolor($width, 120);
    imagefill($image, 0, 0, imagecolorallocate($image, $red, 90, 120));
    imagepng($image, $path);
    return normalizePhoto($path, 'Test photo');
}

$path = tempnam(sys_get_temp_dir(), 'slideshow');
if ($path === false) {
    throw new RuntimeException('Could not create a test image.');
}
$db = null;
$visitorId = null;
$otherId = null;

try {
    $first = samplePhoto($path, 50, 2400);
    $second = samplePhoto($path, 200, 160);
    $info = getimagesizefromstring($first);
    check($info !== false && $info[0] === MAX_IMAGE_SIDE && $info[2] === IMAGETYPE_JPEG, 'Resize and normalize PNG');
    file_put_contents($path, 'invalid image');
    try {
        normalizePhoto($path, 'Test photo');
        check(false, 'Reject invalid image contents');
    } catch (UploadError) {
        check(true, 'Reject invalid image contents');
    }

    $db = db();
    if ((int) $db->query('SELECT COUNT(*) FROM visitors')->fetchColumn() !== 0) {
        throw new RuntimeException('Use a separate empty database for these tests.');
    }

    check(currentSlide($db) === ['jpeg' => null, 'refresh' => 1], 'Idle screen checks again in one second');
    $browserKey = bin2hex(random_bytes(32));
    $firstReceipt = saveUpload($db, 'Slideshow test visitor', $browserKey, [$first], 'Surat', 'Open day');
    $record = $db->query('SELECT id, browser_identity_hash FROM visitors')->fetch();
    $visitorId = $record['id'];
    check($firstReceipt === ['photo_count' => 1, 'previous_count' => 0], 'First visit queues a photo and needs no return code');
    check(
        hash_hmac('sha256', 'slideshow test visitor', $browserKey) === $record['browser_identity_hash'],
        'Database stores a derived browser identity'
    );

    $slide = currentSlide($db);
    check($slide['jpeg'] === $first && $slide['refresh'] === SLIDE_SECONDS, 'First photo starts for five seconds');
    check(
        $slide['name'] === 'Slideshow test visitor' && $slide['city'] === 'Surat' && $slide['visit_note'] === 'Open day',
        'Consented name and details are paired with the photo'
    );
    $db->prepare('UPDATE visitors SET display_consent = FALSE WHERE id = ?')->execute([$visitorId]);
    $legacy = currentSlide($db);
    check(
        $legacy['jpeg'] === $first && $legacy['name'] === null && $legacy['city'] === null && $legacy['visit_note'] === null,
        'Earlier photo-only consent keeps personal details off the display'
    );
    $returnReceipt = saveUpload($db, 'Slideshow  TEST visitor', $browserKey, [$second], null, 'Back for the demo');
    check($returnReceipt === ['photo_count' => 1, 'previous_count' => 1], 'Same browser and name queue the previous photo');
    check(currentSlide($db)['jpeg'] === $first, 'New upload does not interrupt the active photo');

    $expire = 'UPDATE slideshow_state SET ends_at = NOW(6) WHERE id = 1';
    $db->exec($expire);
    check(currentSlide($db)['jpeg'] === $second, 'New photo plays next');
    $db->exec($expire);
    $previous = currentSlide($db);
    check($previous['jpeg'] === $first, 'Previous photo follows');
    check(
        $previous['name'] === 'Slideshow  TEST visitor' && $previous['city'] === null
            && $previous['visit_note'] === 'Back for the demo',
        'Previous photos use the updated details and omit a cleared field'
    );

    $db->exec($expire);
    $loop = currentSlide($db);
    check($loop['jpeg'] === $first && $loop['refresh'] === 1, 'Saved photos keep playing when the upload queue empties');
    check(currentSlide($db)['jpeg'] === $first, 'The loop keeps the photo until its slot ends');
    $expireLoop = 'UPDATE slideshow_state SET loop_ends_at = NOW(6) WHERE id = 1';
    $db->exec($expireLoop);
    check(currentSlide($db)['jpeg'] === $second, 'Loop advances to the next saved photo');
    $db->exec($expireLoop);
    check(currentSlide($db)['jpeg'] === $first, 'Loop wraps to the first photo');

    $otherReceipt = saveUpload($db, 'Slideshow test visitor', bin2hex(random_bytes(32)), [$second]);
    $otherId = $db->query('SELECT MAX(id) FROM visitors')->fetchColumn();
    check($otherReceipt['previous_count'] === 0 && $otherId !== $visitorId, 'Same name in a different browser is a separate visitor');
    $priority = currentSlide($db);
    check($priority['jpeg'] === $second && $priority['refresh'] === SLIDE_SECONDS, 'New upload interrupts the background loop');
    saveUpload($db, 'Slideshow test visitor', $browserKey, [$first]);
    $db->exec($expire);
    check(currentSlide($db)['jpeg'] === $first, 'Returning visitor’s new photo enters the queue');
    saveUpload($db, 'Slideshow test visitor', $browserKey, [$second]);
    $db->exec($expire);
    check(currentSlide($db)['jpeg'] === $second, 'New uploads take priority over earlier-photo replays');

    $db->prepare('DELETE FROM visitors WHERE id IN (?, ?)')->execute([$visitorId, $otherId]);
    $visitorId = null;
    $otherId = null;
    check((int) $db->query('SELECT COUNT(*) FROM photos')->fetchColumn() === 0, 'Withdrawal removes stored photos');
    check(currentSlide($db) === ['jpeg' => null, 'refresh' => 1], 'Withdrawal removes queued and active slides');
} finally {
    if ($visitorId !== null || $otherId !== null) {
        $db->prepare('DELETE FROM visitors WHERE id IN (?, ?)')->execute([$visitorId, $otherId]);
    }
    unlink($path);
}
