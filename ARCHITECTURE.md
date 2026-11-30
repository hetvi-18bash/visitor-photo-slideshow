# Architecture

The upload and display pages run in PHP. PHP sessions protect the upload form and carry the one-time receipt. GD validates decoded content, applies JPEG orientation, resizes large images, and writes a fresh JPEG without the original metadata. MySQL or MariaDB stores the images and the playback queue. InnoDB row locks and foreign keys keep queue updates atomic and cascade deletions.

The development server serves only `public/`. Application code, database credentials, and schema files stay outside the document root. phpMyAdmin connects to the database separately for import and event administration.

## Request flow

~~~mermaid
flowchart LR
    V[Visitor browser] -->|Name, photos, consent, return code| U[PHP upload form]
    U --> G[PHP image validation and conversion]
    G -->|Single transaction| DB[(MySQL or MariaDB)]
    D[PHP slideshow] -->|Claim or retrieve current slide| DB
    D -->|Photo and refresh interval| S[TV or computer browser]
    A[Operator in phpMyAdmin] -->|Import schema or remove visitor| DB
~~~

## Data model

| Table | Purpose |
| --- | --- |
| `visitors` | A visitor ID, current display name and optional city and note, consent to show those details, and the SHA-256 hash of the private return code |
| `photos` | A visitor ID and the normalized JPEG bytes for each accepted photo |
| `slideshow_queue` | An ordered list of photo IDs awaiting playback. The same photo can appear again on another visit. |
| `slideshow_state` | One row holding the current queue ID and its end time. Upload and display transactions acquire this row first. |

An upload decodes and validates its entire batch before opening the transaction. The transaction finds or creates the visitor, saves their display details and photos, and inserts the new and previous photos in playback order. The display transaction keeps the current slide until its deadline, removes expired entries, and starts the next queued photo. It only returns a caption if the visitor has consented to share their details. With an empty queue it returns a one-second refresh interval.
