-- Run once after upgrade-photos.sql. Existing books remain unassigned and accessible.
CREATE TABLE book_categories (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, description TEXT NOT NULL, cover VARCHAR(255) NOT NULL DEFAULT '', cover_fit VARCHAR(12) NOT NULL DEFAULT 'cover', cover_focus VARCHAR(16) NOT NULL DEFAULT '50% 50%', visible BOOLEAN NOT NULL DEFAULT FALSE, sort INT NOT NULL DEFAULT 0);
ALTER TABLE books ADD COLUMN category_id INT NULL, ADD CONSTRAINT books_category_fk FOREIGN KEY (category_id) REFERENCES book_categories(id) ON DELETE SET NULL;
INSERT INTO book_categories (title, description, visible, sort) VALUES ('Narrativa', '', TRUE, 1), ('Horror', '', TRUE, 2), ('Romanzi', '', TRUE, 3);
