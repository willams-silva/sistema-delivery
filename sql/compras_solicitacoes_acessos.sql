-- Catálogo global; não concede permissões a usuários ou cargos.
START TRANSACTION;
INSERT INTO acessos (nome,chave,grupo,pagina)
SELECT n.nome,n.chave,COALESCE((SELECT grupo FROM acessos WHERE chave='compras' ORDER BY id LIMIT 1),0),'Não'
FROM (SELECT 'Criar solicitações de compra' nome,'compras_solic_criar' chave UNION ALL SELECT 'Aprovar e rejeitar solicitações de compra','compras_solic_aprovar' UNION ALL SELECT 'Cancelar solicitações de compra','compras_solic_cancelar') n
WHERE NOT EXISTS (SELECT 1 FROM acessos a WHERE a.chave=n.chave);
COMMIT;
