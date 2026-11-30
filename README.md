# Visitor Photo Slideshow

A local PHP application that displays visitor photos with the visitor’s name and any city or visit note they choose to share. Returning visitors use the same name and browser to bring back their earlier photos. Saved photos loop between uploads.

## Stack

- PHP 8.2 or later with PDO MySQL, GD, mbstring, and EXIF.
- MySQL or MariaDB with InnoDB. phpMyAdmin is used for database setup and administration.
- Browser-rendered HTML and CSS. The slideshow refreshes without JavaScript.

## Run locally on Windows

1. Install [XAMPP for Windows](https://www.apachefriends.org/download.html) if you need PHP, MariaDB, and phpMyAdmin. Open its control panel and start **Apache** and **MySQL**. Keep this repository outside the Apache web root.
2. Open [phpMyAdmin](http://localhost/phpmyadmin/). Create a database named `visitor_slideshow`. Select it, open **Import**, and import `database/schema.sql`. Then create a database account with a password and grant it **SELECT**, **INSERT**, **UPDATE**, and **DELETE** on this database.
3. In the repository folder, copy `.env.example` to `.env` and enter the database credentials, host, and port. These are read as INI values. Enclose a password containing spaces or semicolons in double quotes. To keep the config elsewhere, set `VISITOR_SLIDESHOW_CONFIG` to its absolute path before starting PHP.
4. In the PHP configuration, enable PDO MySQL, GD, mbstring, and EXIF. Load mbstring before EXIF on Windows. Set the following values.

   ~~~ini
   upload_max_filesize = 5M
   post_max_size = 18M
   max_file_uploads = 20
   memory_limit = 256M
   display_errors = Off
   ~~~

5. From PowerShell in the repository folder, start the app. Adjust the PHP executable path if XAMPP was installed elsewhere.

   ~~~powershell
   & 'C:\xampp\php\php.exe' -S 127.0.0.1:8000 -t public
   ~~~

6. Open the [upload form](http://localhost:8000/) and select **Open display**. Move the display tab to the TV or second monitor and enter full screen. Leave the server running for the session.

For a database created with release versions that used return codes, select it in phpMyAdmin. If it predates public captions, import `database/add-display-details.sql` first. Then import `database/remember-visitors-and-loop.sql` once. New installations only need `database/schema.sql`. Existing photos join the saved-photo loop. Automatic visit matching starts with the first upload under the new design because the earlier version did not record a browser identity.

## Demo

1. Upload a JPEG or PNG with your name, an optional city and visit note, and consent.
2. Watch the photo and its caption on the event display for five seconds. With an empty upload queue, the display starts looping saved photos.
3. Upload a different photo with the same name in the same browser. It takes priority over the loop, and your earlier photo plays after it. During an active upload batch, the current slide finishes before the next one begins.
4. In phpMyAdmin, open the database to see how visitor, photo, and queue records are related.

For a clean rehearsal, use a separate test database and sample images you have permission to display. To remove a visitor, delete their row from the **visitors** table in phpMyAdmin. The database removes their photos and queued slides automatically. After the event, remove the event’s visitor rows.

## Verification

Run the PHP checks against an empty test database initialized with the schema and selected in `.env`.

~~~powershell
& 'C:\xampp\php\php.exe' tests/run.php
~~~

Local verification used PHP 8.4.28 and MariaDB 11.4.10.

| Check | Result |
| --- | --- |
| PHP integration checks | 23 passed, covering image conversion, browser-based matching, queue priority, caption consent, continuous playback, and withdrawal. |
| Browser playback | Edge verified a first upload, recognition across sessions in the same browser, play order, and continuous looping. A new photo interrupted the loop 227 ms after the upload receipt in the measured run. The form was also checked at 390 px wide. |
| Concurrent uploads | Two PHP server processes accepted overlapping submissions. Both batches were queued and visitors with the same name remained separate. |
| Invalid requests | The server rejected missing consent, an expired form, invalid image contents, an oversized file, and an oversized request. A mixed batch left no saved photos. |
| Desktop browser and phpMyAdmin | Edge opened the upload form and display, submitted a test photo, and rendered it automatically. A phpMyAdmin login showed the assignment database. |
| Public captions | Edge rendered the photo with the name, city, and visit note. A request from the earlier photo-only form was rejected. |
| Physical TV or second monitor | Rehearse full-screen playback on the presentation hardware. |
