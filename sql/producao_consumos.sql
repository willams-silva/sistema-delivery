-- Registro de consumo por evento de venda; não movimenta estoque nesta migração.
CREATE TABLE IF NOT EXISTS producao_consumos (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 origem_venda VARCHAR(32) NOT NULL,
 referencia_venda VARCHAR(100) NOT NULL,
 materia_prima INT UNSIGNED NOT NULL,
 quantidade_base DECIMAL(18,6) NOT NULL,
 custo_unitario_base DECIMAL(24,12) NOT NULL,
 custo_total DECIMAL(24,6) NOT NULL,
 estoque_anterior DECIMAL(18,6) NOT NULL,
 estoque_posterior DECIMAL(18,6) NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),
 UNIQUE KEY uq_consumo_venda_insumo(empresa,origem_venda,referencia_venda,materia_prima),
 CONSTRAINT fk_consumo_materia FOREIGN KEY(empresa,materia_prima)
 REFERENCES producao_materias_primas(empresa,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS producao_consumos_eventos (
 empresa INT NOT NULL,
 origem_venda VARCHAR(32) NOT NULL,
 referencia_venda VARCHAR(100) NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(empresa,origem_venda,referencia_venda)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
