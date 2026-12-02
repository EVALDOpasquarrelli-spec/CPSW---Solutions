-- Reverte 002_multi_category_requests. Os pedidos mantêm customer_requests.category_id (categoria principal).
-- Atenção: as categorias adicionais escolhidas em pedidos com várias categorias deixam de estar registadas.
ALTER TABLE request_assignments DROP FOREIGN KEY fk_assignments_category, DROP INDEX idx_assignments_category, DROP COLUMN category_id;
DROP TABLE IF EXISTS customer_request_categories;
DELETE FROM schema_migrations WHERE version = '002_multi_category_requests';
