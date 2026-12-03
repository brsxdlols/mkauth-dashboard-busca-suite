# Correções de 02/12/2026

## Atualização e retenção de logs

Ao instalar ou atualizar a suite, a política padrão do `radius.log` passa a ser
30 dias, quando não existe escolha explícita anterior. Configurações salvas pelo
administrador, inclusive política desativada ou outro prazo, são preservadas.
O instalador salva e mostra a prévia de arquivos elegíveis antes da ativação.
Configurações incompatíveis são preservadas e informadas; não se força uma regra
sobre políticas personalizadas ou duplicadas.

Configurações do Dashboard → Retenção do log RADIUS permite mudar o prazo,
consultar a prévia, ativar ou desativar a política. A rotina possui trava própria,
roda com prioridade reduzida e usa renomeação/criação/reabertura por HUP do
FreeRADIUS, sem reiniciar serviços e sem `copytruncate` neste arquivo. A exclusão
atinge somente nomes estritamente reconhecidos `radius.log.suite-*`, com prazo
vencido, identidade conferida e sem arquivo aberto. Arquivos recentes, links,
arquivos antigos da política nativa e o log ativo são preservados. Uma falha na
reabertura interrompe novas rotações e fica registrada nas configurações.

Não há limpeza de `radacct`, `radpostauth` ou outras tabelas de histórico nesta
política. Login, IP, início e fim das conexões permanecem no banco. O log
operacional recente é lido com limite de memória; não se descomprimem arquivos
antigos durante o atendimento web. A rotina também conserva uma cauda recente
para a leitura operacional após a rotação.

A rotação dos logs PHP foi consolidada separadamente: arquivos comprimidos,
limites de tamanho e revisão de regras duplicadas reconhecidas. O prazo dos
arquivos de rollback do reconciliador é configurável, sem excluir accounting.

## Interface e compatibilidade

- Dashboard reconhece os temas nativos dark/success/link/white e o espaço do menu
  fixo também nas sessões antigas. A configuração de busca continua explícita.
- Busca trata ano de cadastro ausente ou inválido no score; esse erro fatal
  interrompia a página antes de carregar o menu. Grupos usam consulta preparada,
  e avisos dos gráficos e totais foram corrigidos na origem.
- Instalações recebidas pelo site retomam as ações nativas, permissões, disposição
  móvel e navegação pelo aviso. Data/hora é registrada para novas solicitações;
  datas antigas desconhecidas não são inventadas.
- Contrato: gerador compatível com as duas famílias nativas verificadas. O PDF
  contém apenas o documento, com nome do cliente no arquivo, sem botões ou texto
  da interface. Modelos e documentos assinados são preservados.
- Boleto: compatibilidade do gerador nativo de PDF verificada; geração não registra
  recebimentos. Diagnóstico de API distingue falha de transporte, acesso recusado
  e handshake interrompido, sem afirmar senha incorreta quando pode haver filtro.
- Confirmação da senha do ramal usa a transformação do login nativo antes de
  chamar o verificador, com suporte ao token legado e sem aceitar hash como senha.
- Conexões exibem o motivo do accounting quando a sessão pode ser identificada
  pelo IP e horários. Um motivo administrativo não identifica sozinho o operador;
  User-Request também não comprova ação manual do cliente.
- Correção do caminho de recuperação de fontes Chrony sem reiniciar o daemon.
  Falha de autorização, DNS ou falta de sincronização continua sendo informada.

## PGCORTE e PGAVISO

Opção própria do Dashboard, independente do MySQL Guardian. Nas instalações
novas, a manutenção automática vem **ativada**; atualizações preservam a escolha
já salva. Triggers próprios mantêm ambos como `sim` no servidor em novos
cadastros e edições somente quando a opção nativa `pgcorte` não está como `nao`
(não exibir). Configuração ausente ou duplicada suspende a política. O Dashboard
não muda o método de bloqueio nativo nem cria controles ausentes no formulário. A interface acompanha a escolha, mas não é a
proteção definitiva. Aplicação aos existentes exige confirmação da quantidade e
preserva os dois valores anteriores em lote para rollback. A aplicação em lote
também é recusada quando o bloqueio nativo está como não exibir. A migração
reconhece apenas os triggers anteriores exatos deste módulo, guarda suas
definições e preserva triggers personalizados. Outros campos não
são atualizados. O rollback preserva clientes alterados posteriormente e exige
que a manutenção automática esteja desativada.

## Limites desta publicação

A ampliação da trava Guardian para fallback/gravações diretas no RADIUS não faz
parte desta versão: continua em auditoria separada, sem alterar triggers nativos,
endereços de clientes, política de MAC ou acessos simultâneos. A investigação
completa de corridas no accounting permanece separada. Não se apaga histórico
para esconder sessões duplicadas. Restrições de AppArmor impostas pelo host da
virtualização não são contornadas desativando a proteção. A otimização opcional
de atividades continua preservando a rotina nativa quando equivalência de
collation não pode ser comprovada.

Validação: fixtures de retenção, concorrência/configuração, rollback e permissões;
fixtures PHP para as duas famílias de contratos/PDF; testes de protocolo API;
testes de navegação e tabelas móveis; validação Linux/PHP e workflow de regressão.
