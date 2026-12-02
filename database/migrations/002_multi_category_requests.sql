-- Pedidos com várias categorias.
-- customer_requests.category_id mantém-se como categoria principal (a primeira escolhida) para compatibilidade.
CREATE TABLE IF NOT EXISTS customer_request_categories (
  request_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (request_id, category_id),
  INDEX idx_request_categories_category (category_id),
  CONSTRAINT fk_request_categories_request FOREIGN KEY (request_id) REFERENCES customer_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_request_categories_category FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pedidos antigos: a categoria única passa a ser a sua única linha na nova tabela.
INSERT IGNORE INTO customer_request_categories (request_id, category_id, position) SELECT id, category_id, 0 FROM customer_requests;

-- Cada atribuição passa a registar a categoria (tarefa) do pedido que o fornecedor vai cumprir.
ALTER TABLE request_assignments ADD COLUMN category_id BIGINT UNSIGNED NULL AFTER provider_id;

-- Atribuições antigas: a tarefa era a categoria única do pedido.
UPDATE request_assignments ra JOIN customer_requests cr ON cr.id = ra.request_id SET ra.category_id = cr.category_id WHERE ra.category_id IS NULL;

ALTER TABLE request_assignments ADD INDEX idx_assignments_category (category_id), ADD CONSTRAINT fk_assignments_category FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE RESTRICT;
