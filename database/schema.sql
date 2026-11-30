CREATE TABLE IF NOT EXISTS visitors (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    city VARCHAR(60) NULL,
    visit_note VARCHAR(140) NULL,
    display_consent BOOLEAN NOT NULL DEFAULT FALSE,
    return_code_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visitor_id INT UNSIGNED NOT NULL,
    jpeg MEDIUMBLOB NOT NULL,
    CONSTRAINT photos_visitor_fk FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
    INDEX photos_visitor_order (visitor_id, id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS slideshow_queue (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    photo_id INT UNSIGNED NOT NULL,
    CONSTRAINT queue_photo_fk FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS slideshow_state (
    id TINYINT UNSIGNED PRIMARY KEY,
    current_queue_id BIGINT UNSIGNED NULL,
    ends_at DATETIME(6) NULL,
    CONSTRAINT state_queue_fk FOREIGN KEY (current_queue_id) REFERENCES slideshow_queue(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO slideshow_state (id) VALUES (1);
