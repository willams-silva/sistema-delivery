CREATE TABLE IF NOT EXISTS compras_pedidos (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 cotacao BIGINT UNSIGNED NOT NULL,
 proposta BIGINT UNSIGNED NOT NULL,
 fornecedor INT NOT NULL,
 criado_por INT NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 status ENUM('Emitido','Parcial','Recebido','Cancelado') NOT NULL DEFAULT 'Emitido',
 frete DECIMAL(15,2) NOT NULL DEFAULT 0,
 desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
 condicao_pagamento VARCHAR(255) NULL,
 prazo_entrega_dias INT UNSIGNED NULL,
 PRIMARY KEY(id),
 UNIQUE KEY uk_pedido_cotacao(cotacao),
 KEY idx_pedido_empresa(empresa,status),
 FOREIGN KEY(cotacao) REFERENCES compras_cotacoes(id),
 FOREIGN KEY(proposta) REFERENCES compras_cotacoes_propostas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS compras_pedidos_itens (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 pedido BIGINT UNSIGNED NOT NULL,
 produto INT NOT NULL,
 quantidade DECIMAL(15,3) NOT NULL,
 unidade VARCHAR(30) NOT NULL,
 valor_unitario DECIMAL(15,4) NOT NULL,
 PRIMARY KEY(id),
 UNIQUE KEY uk_pedido_produto(pedido,produto),
 FOREIGN KEY(pedido) REFERENCES compras_pedidos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
