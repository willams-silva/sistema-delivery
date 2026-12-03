CREATE TABLE IF NOT EXISTS compras_recebimentos_estoque (
 recebimento_item BIGINT UNSIGNED NOT NULL,
 empresa INT NOT NULL,
 produto INT NOT NULL,
 quantidade DECIMAL(15,3) NOT NULL,
 estoque_anterior DECIMAL(18,3) NOT NULL,
 estoque_posterior DECIMAL(18,3) NOT NULL,
 custo_anterior DECIMAL(18,6) NOT NULL,
 custo_posterior DECIMAL(18,6) NOT NULL,
 registrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(recebimento_item),
 KEY idx_receb_estoque_produto(empresa,produto),
 FOREIGN KEY(recebimento_item) REFERENCES compras_recebimentos_itens(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
