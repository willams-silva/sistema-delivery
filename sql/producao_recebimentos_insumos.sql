-- Estrutura inicial para recebimentos independentes de matérias-primas.
-- Não altera compras ou saldos existentes.
CREATE TABLE IF NOT EXISTS producao_recebimentos_insumos (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 materia_prima INT UNSIGNED NOT NULL,
 fornecedor INT NOT NULL,
 usuario INT NOT NULL,
 chave_operacao CHAR(64) NOT NULL,
 quantidade_compra DECIMAL(18,6) NOT NULL,
 fator_conversao DECIMAL(18,6) NOT NULL,
 quantidade_base DECIMAL(18,6) NOT NULL,
 valor_total DECIMAL(18,2) NOT NULL,
 estoque_anterior DECIMAL(18,6) NOT NULL,
 estoque_posterior DECIMAL(18,6) NOT NULL,
 custo_anterior DECIMAL(18,6) NOT NULL,
 custo_posterior DECIMAL(18,6) NOT NULL,
 pagar_id INT DEFAULT NULL,
 documento VARCHAR(100) DEFAULT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),
 UNIQUE KEY uq_recebimento_insumo_operacao(empresa,chave_operacao),
 KEY idx_recebimento_insumo(empresa,materia_prima),
 CONSTRAINT fk_recebimento_insumo_materia FOREIGN KEY(empresa,materia_prima)
 REFERENCES producao_materias_primas(empresa,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
