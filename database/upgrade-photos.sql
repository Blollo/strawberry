-- Upgrade an existing installation for the Photos section and image placement.
-- Run once; new installations get these from schema.sql.
ALTER TABLE books ADD cover_fit VARCHAR(12) NOT NULL DEFAULT 'contain', ADD cover_focus VARCHAR(16) NOT NULL DEFAULT '50% 50%';
CREATE TABLE photo_categories (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, description TEXT NOT NULL, cover VARCHAR(255) NOT NULL DEFAULT '', cover_fit VARCHAR(12) NOT NULL DEFAULT 'cover', cover_focus VARCHAR(16) NOT NULL DEFAULT '50% 50%', visible BOOLEAN NOT NULL DEFAULT FALSE, sort INT NOT NULL DEFAULT 0, photos JSON NOT NULL);
