# Financeiro de clientes

Na Busca, o botão **Faturamento** abre `/admin/addons/graf_faturamento/`.
No Faturamento, **Caixa** abre o Relatório de Caixa existente; **Financeiro de
clientes** abre a conferência em `clientes.php`. O fundo geral é branco.

A conferência exige sessão administrativa e as permissões nativas `perm_relFat`
e `perm_clifin`. Todas as consultas, contagens, páginas e exportações respeitam os
grupos de clientes do operador. Não é necessário outro addon, tabela ou cron.

## Filtros e resultados

- Mês inicial/final, até 12 meses consecutivos, incluindo a virada do ano.
- Nome ou login, título/carnê, vencimento ou referência da mensalidade.
- **Mensalidades não lançadas:** falta em algum mês ou em todos os selecionados.
  As colunas mostram lançada, não lançada ou cadastro posterior ao mês.
- **Títulos/carnês a finalizar:** o último vencimento lançado está no período e
  não há mensalidade válida com vencimento posterior. É uma conferência de
  continuidade das cobranças, não de cancelamento do contrato nem de pagamento.
- **Títulos do período:** mensalidades pagas, abertas ou vencidas, com filtro de
  situação, referência, vencimento e valor original, sem cálculo de juros.

Considera somente clientes ativos e não isentos e títulos do tipo `mensalidade`.
Mensalidades pagas contam como lançadas. Cobranças avulsas, títulos excluídos e
situações diferentes de `aberto`, `vencido` e `pago` ficam fora da conferência.
Referência reconhece `DEZ/2026`, `12/2026` e `2026-12` (equivalentes em cada mês).
Referência vazia/desconhecida não comprova lançamento. A base padrão é vencimento.
Cadastro sem data conhecida é considerado elegível; não se inventa uma data.

As consultas são agrupadas por cliente e paginadas em 50 registros, sem uma
consulta por cliente/mês. CSV respeita os mesmos filtros, limita a exportação a
10.000 registros e protege células de texto contra fórmulas de planilha.

O relatório é somente leitura. Não gera mensalidades, recebe pagamentos,
finaliza carnês ou altera títulos. **Abrir cliente** leva à Busca existente.
