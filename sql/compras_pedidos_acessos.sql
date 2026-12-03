INSERT INTO acessos (nome,chave,grupo,pagina)
SELECT n.nome,n.chave,COALESCE((SELECT grupo FROM acessos WHERE chave='compras' ORDER BY id LIMIT 1),0),'Não'
FROM (
 SELECT 'Emitir pedido de compra' nome,'compras_ped_emitir' chave
 UNION ALL SELECT 'Cancelar pedido de compra','compras_ped_cancelar'
 UNION ALL SELECT 'Registrar recebimento de compra','compras_ped_receber'
) n
WHERE NOT EXISTS (SELECT 1 FROM acessos a WHERE a.chave=n.chave);
