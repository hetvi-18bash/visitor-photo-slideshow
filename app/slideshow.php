<?php

declare(strict_types=1);

function currentSlide(PDO $db): array
{
    $db->beginTransaction();
    try {
        $state = $db->query(
            'SELECT current_queue_id,
                    TIMESTAMPDIFF(MICROSECOND, NOW(6), ends_at) AS remaining
             FROM slideshow_state WHERE id = 1 FOR UPDATE'
        )->fetch();
        if ($state === false) {
            throw new RuntimeException('The slideshow state is missing. Import the schema.');
        }

        $queueId = $state['current_queue_id'];
        $remaining = (int) $state['remaining'];
        if ($queueId !== null && $remaining <= 0) {
            $remove = $db->prepare('DELETE FROM slideshow_queue WHERE id = ?');
            $remove->execute([$queueId]);
            $queueId = null;
        }
        if ($queueId === null) {
            $next = $db->query('SELECT id FROM slideshow_queue ORDER BY id LIMIT 1 FOR UPDATE')->fetchColumn();
            if ($next === false) {
                $db->commit();
                return ['jpeg' => null, 'refresh' => 1];
            }

            $queueId = $next;
            $seconds = SLIDE_SECONDS;
            $start = $db->prepare(
                "UPDATE slideshow_state
                 SET current_queue_id = ?, ends_at = DATE_ADD(NOW(6), INTERVAL $seconds SECOND)
                 WHERE id = 1"
            );
            $start->execute([$queueId]);
            $remaining = $seconds * 1_000_000;
        }

        $photo = $db->prepare(
            'SELECT photos.jpeg,
                    IF(visitors.display_consent, visitors.name, NULL) AS name,
                    IF(visitors.display_consent, visitors.city, NULL) AS city,
                    IF(visitors.display_consent, visitors.visit_note, NULL) AS visit_note
             FROM slideshow_queue
             JOIN photos ON photos.id = slideshow_queue.photo_id
             JOIN visitors ON visitors.id = photos.visitor_id
             WHERE slideshow_queue.id = ?'
        );
        $photo->execute([$queueId]);
        $slide = $photo->fetch();
        $db->commit();
        return ($slide === false ? ['jpeg' => null] : $slide)
            + ['refresh' => (int) ceil($remaining / 1_000_000)];
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}
