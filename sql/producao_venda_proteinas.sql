CREATE TABLE IF NOT EXISTS producao_venda_proteinas (
 empresa INT NOT NULL,
 carrinho INT NOT NULL,
 adicional_cat INT NOT NULL,
 quantidade DECIMAL(18,6) NOT NULL DEFAULT 1,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (empresa,carrinho,adicional_cat),
 KEY idx_producao_proteina (empresa,adicional_cat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
