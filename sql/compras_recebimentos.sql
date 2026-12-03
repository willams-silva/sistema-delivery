CREATE TABLE IF NOT EXISTS compras_recebimentos (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 pedido BIGINT UNSIGNED NOT NULL,
 empresa INT NOT NULL,
 recebido_por INT NOT NULL,
 recebido_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 documento VARCHAR(100) NULL,
 observacao TEXT NULL,
 PRIMARY KEY(id),
 KEY idx_recebimento_pedido(pedido),
 KEY idx_recebimento_empresa(empresa,recebido_em),
 FOREIGN KEY(pedido) REFERENCES compras_pedidos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS compras_recebimentos_itens (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 recebimento BIGINT UNSIGNED NOT NULL,
 pedido_item BIGINT UNSIGNED NOT NULL,
 quantidade DECIMAL(15,3) NOT NULL,
 PRIMARY KEY(id),
 UNIQUE KEY uk_recebimento_item(recebimento,pedido_item),
 KEY idx_recebimento_item(pedido_item),
 FOREIGN KEY(recebimento) REFERENCES compras_recebimentos(id),
 FOREIGN KEY(pedido_item) REFERENCES compras_pedidos_itens(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
