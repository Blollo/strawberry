-- Run once after upgrade-book-categories.sql.
ALTER TABLE books ADD COLUMN sort INT NOT NULL DEFAULT 0;
-- Preserve the previous newest-first order for existing books.
-- Future books are appended by the API to their category.
SET @book_order_max_id = (SELECT COALESCE(MAX(id), 0) FROM books);
UPDATE books SET sort = @book_order_max_id - id + 1;
