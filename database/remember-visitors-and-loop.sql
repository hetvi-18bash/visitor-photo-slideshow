ALTER TABLE visitors
    CHANGE COLUMN return_code_hash browser_identity_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    RENAME INDEX return_code_hash TO browser_identity_hash;

ALTER TABLE slideshow_state
    ADD COLUMN loop_photo_id INT UNSIGNED NULL,
    ADD COLUMN loop_ends_at DATETIME(6) NULL,
    ADD CONSTRAINT state_loop_photo_fk FOREIGN KEY (loop_photo_id) REFERENCES photos(id) ON DELETE SET NULL;

ALTER TABLE slideshow_queue ADD COLUMN is_new_upload BOOLEAN NOT NULL DEFAULT TRUE;
