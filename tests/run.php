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
    $firstReceipt = saveUpload($db, 'Slideshow test visitor', '', [$first], 'Surat', 'Open day');
    $code = $firstReceipt['return_code'];
    $record = $db->query('SELECT id, return_code_hash FROM visitors')->fetch();
    $visitorId = $record['id'];
    check(preg_match('/\A[A-F0-9]{24}\z/', $code) === 1, 'New visitor receives a return code');
    check(hash('sha256', $code) === $record['return_code_hash'], 'Database stores the return code hash');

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
    $returnReceipt = saveUpload($db, 'Returning test visitor', $code, [$second], null, 'Back for the demo');
    check($returnReceipt === ['photo_count' => 1, 'previous_count' => 1, 'return_code' => null], 'Returning visit queues the previous photo');
    check(currentSlide($db)['jpeg'] === $first, 'New upload does not interrupt the active photo');

    $expire = 'UPDATE slideshow_state SET ends_at = NOW(6) WHERE id = 1';
    $db->exec($expire);
    check(currentSlide($db)['jpeg'] === $second, 'New photo plays next');
    $db->exec($expire);
    $previous = currentSlide($db);
    check($previous['jpeg'] === $first, 'Previous photo follows');
    check(
        $previous['name'] === 'Returning test visitor' && $previous['city'] === null
            && $previous['visit_note'] === 'Back for the demo',
        'Previous photos use the updated details and omit a cleared field'
    );

    try {
        $unknownCode = str_repeat($code[0] === 'A' ? 'B' : 'A', 24);
        saveUpload($db, 'Unknown visitor', $unknownCode, [$second]);
        check(false, 'Reject unknown return code without queuing photos');
    } catch (UploadError) {
        $count = (int) $db->query('SELECT COUNT(*) FROM slideshow_queue')->fetchColumn();
        check($count === 1, 'Reject unknown return code without queuing photos');
    }

    $db->prepare('DELETE FROM visitors WHERE id = ?')->execute([$visitorId]);
    $visitorId = null;
    check((int) $db->query('SELECT COUNT(*) FROM photos')->fetchColumn() === 0, 'Withdrawal removes stored photos');
    check(currentSlide($db) === ['jpeg' => null, 'refresh' => 1], 'Withdrawal removes queued and active slides');
} finally {
    if ($visitorId !== null) {
        $db->prepare('DELETE FROM visitors WHERE id = ?')->execute([$visitorId]);
    }
    unlink($path);
}
