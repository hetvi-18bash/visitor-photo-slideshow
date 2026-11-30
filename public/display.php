<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/slideshow.php';

sendPageHeaders();
$available = true;
try {
    $slide = currentSlide(db());
} catch (Throwable $error) {
    $available = false;
    logFailure($error);
    http_response_code(503);
    $slide = ['jpeg' => null, 'refresh' => 3];
}
?>
<!doctype html>
<html lang="en" class="screen">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="<?= $slide['refresh'] ?>">
    <title>Slideshow display | Visitor Photo Slideshow</title>
    <?php require __DIR__ . '/../app/styles.php'; ?>
</head>
<body>
    <?php if ($slide['jpeg'] !== null): ?>
        <figure class="slide">
            <img alt="Photo shared by a visitor" src="data:image/jpeg;base64,<?= base64_encode($slide['jpeg']) ?>">
            <?php if ($slide['name'] !== null): ?>
                <figcaption class="slide-caption">
                    <h1><?= escape($slide['name']) ?></h1>
                    <?php if ($slide['city'] !== null): ?>
                        <p class="slide-city"><?= escape($slide['city']) ?></p>
                    <?php endif; ?>
                    <?php if ($slide['visit_note'] !== null): ?>
                        <p class="slide-note"><?= escape($slide['visit_note']) ?></p>
                    <?php endif; ?>
                </figcaption>
            <?php endif; ?>
        </figure>
    <?php else: ?>
        <main class="waiting">
            <h1><?= $available ? 'Visitor Photo Slideshow' : 'Slideshow unavailable' ?></h1>
            <p><?= $available ? 'Waiting for photos' : 'Reconnecting to the database…' ?></p>
        </main>
    <?php endif; ?>
</body>
</html>
