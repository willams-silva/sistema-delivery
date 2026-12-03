INSERT INTO acessos (nome,chave,grupo,pagina)
SELECT n.nome,n.chave,COALESCE((SELECT grupo FROM acessos WHERE chave='compras' ORDER BY id LIMIT 1),0),'Não'
FROM (
 SELECT 'Gerar cotação' nome,'compras_cot_criar' chave
 UNION ALL SELECT 'Vincular fornecedores à cotação','compras_cot_fornecedores'
 UNION ALL SELECT 'Registrar propostas comerciais','compras_cot_propostas'
 UNION ALL SELECT 'Escolher fornecedor e encerrar cotação','compras_cot_decidir'
) n
WHERE NOT EXISTS (SELECT 1 FROM acessos a WHERE a.chave=n.chave);
