<?php

declare(strict_types=1);

final class UploadError extends RuntimeException
{
}

function normalizePhotos(array $files): array
{
    $errors = $files['error'] ?? [];
    if ($errors === [] || $errors === [UPLOAD_ERR_NO_FILE]) {
        throw new UploadError('Choose at least one photo.');
    }
    if (!is_array($errors) || count($errors) > MAX_PHOTOS) {
        throw new UploadError('Choose up to three photos.');
    }

    $photos = [];
    foreach ($errors as $index => $error) {
        $label = 'Photo ' . (count($photos) + 1);
        $path = $files['tmp_name'][$index] ?? null;
        $size = $files['size'][$index] ?? null;
        if ($error === UPLOAD_ERR_INI_SIZE || (is_int($size) && $size > MAX_FILE_BYTES)) {
            throw new UploadError("$label exceeds the 5 MiB limit.");
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)) {
            throw new UploadError("$label could not be uploaded. Please try again.");
        }
        $photos[] = normalizePhoto($path, $label);
    }
    return $photos;
}

function normalizePhoto(string $path, string $label): string
{
    $info = @getimagesize($path);
    if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        throw new UploadError("$label must be a JPEG or PNG image.");
    }
    if ($info[0] * $info[1] > MAX_IMAGE_PIXELS) {
        throw new UploadError("$label exceeds the 16 megapixel limit.");
    }

    $source = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG => @imagecreatefrompng($path),
    };
    if ($source === false) {
        throw new UploadError("$label could not be read. Choose an undamaged JPEG or PNG.");
    }

    if ($info[2] === IMAGETYPE_JPEG) {
        $metadata = @exif_read_data($path);
        $orientation = (int) ($metadata['Orientation'] ?? 1);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($source, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        if ($angle !== 0) {
            $rotated = imagerotate($source, $angle, 0);
            if ($rotated === false) {
                throw new RuntimeException('Could not rotate the photo.');
            }
            $source = $rotated;
        }
    }

    $width = imagesx($source);
    $height = imagesy($source);
    $scale = min(1, MAX_IMAGE_SIDE / max($width, $height));
    $newWidth = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));
    $output = imagecreatetruecolor($newWidth, $newHeight);
    if ($output === false) {
        throw new RuntimeException('Could not create the display image.');
    }
    imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
    imagecopyresampled($output, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    ob_start();
    try {
        $encoded = imagejpeg($output, null, 85);
        $jpeg = ob_get_contents();
    } finally {
        ob_end_clean();
    }
    if (!$encoded || $jpeg === false || $jpeg === '') {
        throw new RuntimeException('Could not encode the display image.');
    }
    return $jpeg;
}

function saveUpload(
    PDO $db,
    string $name,
    string $returnCode,
    array $photos,
    ?string $city = null,
    ?string $visitNote = null
): array {
    $newVisitor = $returnCode === '';
    if ($newVisitor) {
        $returnCode = strtoupper(bin2hex(random_bytes(12)));
    }
    $hash = hash('sha256', $returnCode);

    $db->beginTransaction();
    try {
        $stateId = $db->query('SELECT id FROM slideshow_state WHERE id = 1 FOR UPDATE')->fetchColumn();
        if ($stateId === false) {
            throw new RuntimeException('The slideshow state is missing. Import the schema.');
        }
        if ($newVisitor) {
            $create = $db->prepare(
                'INSERT INTO visitors (name, city, visit_note, return_code_hash, display_consent) VALUES (?, ?, ?, ?, TRUE)'
            );
            $create->execute([$name, $city, $visitNote, $hash]);
            $visitorId = (int) $db->lastInsertId();
        } else {
            $lookup = $db->prepare('SELECT id FROM visitors WHERE return_code_hash = ? FOR UPDATE');
            $lookup->execute([$hash]);
            $visitorId = $lookup->fetchColumn();
            if ($visitorId === false) {
                throw new UploadError('That return code was not found. Check it and try again.');
            }
            $update = $db->prepare(
                'UPDATE visitors SET name = ?, city = ?, visit_note = ?, display_consent = TRUE WHERE id = ?'
            );
            $update->execute([$name, $city, $visitNote, $visitorId]);
        }

        $insert = $db->prepare('INSERT INTO photos (visitor_id, jpeg) VALUES (?, ?)');
        $queue = $db->prepare('INSERT INTO slideshow_queue (photo_id) VALUES (?)');
        $firstPhotoId = null;
        foreach ($photos as $jpeg) {
            $insert->bindValue(1, $visitorId, PDO::PARAM_INT);
            $insert->bindValue(2, $jpeg, PDO::PARAM_LOB);
            $insert->execute();
            $photoId = (int) $db->lastInsertId();
            $firstPhotoId ??= $photoId;
            $queue->execute([$photoId]);
        }

        $previousCount = 0;
        if (!$newVisitor) {
            $previous = $db->prepare(
                'INSERT INTO slideshow_queue (photo_id)
                 SELECT id FROM photos WHERE visitor_id = ? AND id < ? ORDER BY id'
            );
            $previous->execute([$visitorId, $firstPhotoId]);
            $previousCount = $previous->rowCount();
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }

    return [
        'photo_count' => count($photos),
        'previous_count' => $previousCount,
        'return_code' => $newVisitor ? $returnCode : null,
    ];
}
