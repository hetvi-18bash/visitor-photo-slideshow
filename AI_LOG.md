# AI interaction log

| # | Interaction | Review and outcome |
| --- | --- | --- |
| 1 | Asked the assistant to read the assignment and record every requirement before starting. | The assistant produced a checklist covering app behavior, documentation, tests, commits, and submission. It also identified the need for a rule when an upload completes during an active slide. |
| 2 | Set project constraints for faculty review, PHP, localhost, and phpMyAdmin. | The design uses PHP for application and test code, a local database managed in phpMyAdmin, and a repository limited to the app and required deliverables. |
| 3 | Asked for the implementation to begin with a reliable presentation in mind. | The assistant proposed a return code and a transactional queue. The assumptions document records the choices and gives reasons that can be reviewed during the demo. |
| 4 | Reviewed the assistant’s first upload transaction against the display transaction. | The upload ignored the result of its locking query. A missing state row would let a batch commit without the lock the display relies on. The revised upload checks the result and rolls back if the state row is missing. |
| 5 | Walked through a returning visitor retrying an invalid photo upload. | The assistant’s first form discarded the submitted return code after an error. A visitor could submit the retry as a new profile accidentally. The form now retains a valid-format code. An HTTP test confirmed it survived the rejection and the corrected retry queued the earlier photo. |
| 6 | Checked uploads against the running PHP server with separate requests and overlapping submissions. | The checks confirmed server-side consent, whole-batch rejection, size limits, and display ordering. The first slide stayed active for 5.12 seconds in the measured run. |
| 7 | Asked for the customer’s name and some details to appear with each photo. | Added a caption with the name and optional city and visit note. The migration preserves existing uploads and waits for consent before showing a previously saved name. |
| 8 | Asked to remove return codes, remember returning customers, keep playing saved photos, and improve the interface. | Replaced manual codes with same-browser matching, added a loop that yields to new uploads, and reorganized the upload and display layouts. The migration retains all earlier photos for background playback. |
