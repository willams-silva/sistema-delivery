-- Composição de sabores por item do carrinho. Não altera pedidos existentes.
CREATE TABLE IF NOT EXISTS producao_venda_sabores (
 empresa INT NOT NULL,
 carrinho INT NOT NULL,
 posicao SMALLINT UNSIGNED NOT NULL,
 produto INT NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (empresa,carrinho,posicao),
 KEY idx_producao_sabor_produto (empresa,produto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
