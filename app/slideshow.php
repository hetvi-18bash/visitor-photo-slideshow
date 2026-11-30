<?php

declare(strict_types=1);

function currentSlide(PDO $db): array
{
    $db->beginTransaction();
    try {
        $state = $db->query(
            'SELECT current_queue_id, slideshow_queue.photo_id, loop_photo_id,
                    TIMESTAMPDIFF(MICROSECOND, NOW(6), ends_at) AS remaining,
                    TIMESTAMPDIFF(MICROSECOND, NOW(6), loop_ends_at) AS loop_remaining
             FROM slideshow_state
             LEFT JOIN slideshow_queue ON slideshow_queue.id = slideshow_state.current_queue_id
             WHERE slideshow_state.id = 1 FOR UPDATE'
        )->fetch();
        if ($state === false) {
            throw new RuntimeException('The slideshow state is missing. Import the schema.');
        }

        $queueId = $state['current_queue_id'];
        $photoId = $state['photo_id'];
        $remaining = (int) $state['remaining'];
        if ($queueId !== null && $remaining <= 0) {
            $remove = $db->prepare('DELETE FROM slideshow_queue WHERE id = ?');
            $remove->execute([$queueId]);
            $queueId = null;
            $photoId = null;
        }
        $seconds = SLIDE_SECONDS;
        $refresh = (int) ceil($remaining / 1_000_000);
        if ($queueId === null) {
            $next = $db->query(
                'SELECT id, photo_id FROM slideshow_queue ORDER BY is_new_upload DESC, id LIMIT 1 FOR UPDATE'
            )->fetch();
            if ($next !== false) {
                $start = $db->prepare(
                    "UPDATE slideshow_state
                     SET current_queue_id = ?, ends_at = DATE_ADD(NOW(6), INTERVAL $seconds SECOND), loop_ends_at = NULL
                     WHERE id = 1"
                );
                $start->execute([$next['id']]);
                $photoId = $next['photo_id'];
                $refresh = $seconds;
            } else {
                $photoId = loopPhoto($db, $state);
                $refresh = 1;
            }
        }
        if ($photoId === null) {
            $db->commit();
            return ['jpeg' => null, 'refresh' => 1];
        }

        $photo = $db->prepare(
            'SELECT photos.jpeg,
                    IF(visitors.display_consent, visitors.name, NULL) AS name,
                    IF(visitors.display_consent, visitors.city, NULL) AS city,
                    IF(visitors.display_consent, visitors.visit_note, NULL) AS visit_note
             FROM photos
             JOIN visitors ON visitors.id = photos.visitor_id
             WHERE photos.id = ?'
        );
        $photo->execute([$photoId]);
        $slide = $photo->fetch();
        $db->commit();
        return ($slide === false ? ['jpeg' => null] : $slide)
            + ['refresh' => $refresh];
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function loopPhoto(PDO $db, array $state): ?int
{
    $lastId = $state['loop_photo_id'];
    if ($lastId !== null && (int) $state['loop_remaining'] > 0) {
        return (int) $lastId;
    }

    $next = $db->prepare('SELECT id FROM photos WHERE id > ? ORDER BY id LIMIT 1');
    $next->execute([$lastId ?? 0]);
    $photoId = $next->fetchColumn();
    if ($photoId === false && $lastId !== null) {
        $photoId = $db->query('SELECT id FROM photos ORDER BY id LIMIT 1')->fetchColumn();
    }
    if ($photoId === false) {
        return null;
    }

    $seconds = SLIDE_SECONDS;
    $start = $db->prepare(
        "UPDATE slideshow_state SET loop_photo_id = ?, loop_ends_at = DATE_ADD(NOW(6), INTERVAL $seconds SECOND)
         WHERE id = 1"
    );
    $start->execute([$photoId]);
    return (int) $photoId;
}
