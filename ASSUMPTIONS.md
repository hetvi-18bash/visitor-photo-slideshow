# Design assumptions

| Gap | Decision and reason |
| --- | --- |
| Presentation environment | Run PHP and MySQL or MariaDB on the presentation computer. phpMyAdmin manages the same database. Open the upload form and the display on that computer, using a second screen or a mirrored TV for the display. This lets the demo run without an internet connection. |
| Returning visitors | Give each new visitor a random return code. The code identifies the visitor across browsers and avoids mixing up people with the same name. The visitor provides a name on every upload. A lost code means starting a new profile. |
| Showing a photo | Each slide runs for five seconds. An idle screen checks for new slides once per second. When busy, it completes the current slide and accepts batches in the order their database transactions acquire the queue lock. This avoids interrupting slides or losing a batch. |
| Batch order | Show the current upload in form order, followed by the visitor’s previous photos from oldest to newest. Slides leave the queue once displayed so the screen can return to its waiting state. |
| Display count | One active slideshow, optionally mirrored to a TV. Multiple tabs on the display URL share the same server-side queue and current slide. |
| Public display | Ask the uploader to have permission from anyone pictured. Require consent to show the visitor’s name, optional city and visit note with current and previous photos. A return visit replaces the display details for all their photos. Blank optional fields remove those details. Existing photo-only consent leaves the caption hidden until the visitor submits the updated form. Store no original file names and remove image metadata when re-encoding photos. |
| Retention and withdrawal | Keep photos in the local database across visits for the event. An operator can delete a visitor through phpMyAdmin on request, and clears visitor records after the event. Related photos and queued slides are deleted with the visitor. An image already loaded can remain on screen until the next refresh. |
| Upload limits | Accept one to three JPEG or PNG files per batch, up to 5 MiB and 16 megapixels each. Re-encode to JPEG with a maximum side of 1,600 pixels. These limits keep decoding and display transfers manageable. Reject the whole batch if any file fails validation. |
