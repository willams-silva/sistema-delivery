-- Base de fichas técnicas. Executar após backup.
-- Insumos referenciam produtos existentes para reaproveitar compras e estoque.
CREATE TABLE IF NOT EXISTS producao_insumos (
 empresa INT NOT NULL,
 produto INT NOT NULL,
 unidade_base ENUM('g','ml','un') NOT NULL,
 quantidade_base_por_unidade DECIMAL(18,6) NOT NULL,
 PRIMARY KEY (empresa,produto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS producao_fichas_itens (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 origem ENUM('produto','adicional','adicional_cat') NOT NULL,
 referencia INT NOT NULL,
 insumo INT NOT NULL,
 quantidade_base DECIMAL(18,6) NOT NULL,
 PRIMARY KEY(id),
 UNIQUE KEY uq_ficha_insumo(empresa,origem,referencia,insumo),
 KEY idx_insumo(empresa,insumo),
 CONSTRAINT fk_producao_insumo FOREIGN KEY(empresa,insumo)
 REFERENCES producao_insumos(empresa,produto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Custo da porção = quantidade_base / quantidade_base_por_unidade * produtos.valor_compra.
-- Nenhuma alteração em estoque, preços ou registros existentes.
