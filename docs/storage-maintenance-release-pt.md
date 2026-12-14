# Armazenamento da Suite — versão 1.0.0

Relatório para revisão antes da distribuição central. Evidências coletadas em 13 e 14/12/2026; os horários detalhados dos artefatos seguem o relógio do servidor piloto.

## Diagnóstico e correções

O reconciliador considerava sessões PPP de todos os assinantes dos concentradores configurados como locais. Em concentrador compartilhado, isso inseria/reabria registros de outros provedores. Uma captura limitada confirmou 94 encerramentos Lost-Service, sendo 91 de usuários externos. O ciclo de encerramento nativo e reabertura pela Suite gerava repetição de rollbacks. A captura foi encerrada e a configuração de log geral do banco restaurada.

Agora a Suite consulta em lote os cadastros nativos principal/adicional, exige vínculo adicional válido e recusa alterações quando não consegue validar a titularidade. Não depende de prefixos de login ou nomes de provedores. Registros históricos externos não são apagados nem reescritos em massa.

Outra fonte de crescimento era registrar antes do UPDATE condicional, inclusive quando nenhuma linha mudava. O novo protocolo grava intenção privada sincronizada em disco antes do SQL, confirma no histórico apenas uma alteração efetiva e preserva intenção em resultado incerto. Falta de espaço, falha de sincronização ou recuperação pendente impedem novas correções. O lock existente continua obrigatório.

A manutenção integrada mantém o dia corrente descompactado, verifica bytes/CRC/esquema antes de substituir arquivos antigos por gzip e aplica retenção técnica configurável de pelo menos sete dias. Recuperação aceita JSONL e JSONL.GZ. O cron diário existente é reutilizado. Não há limpeza Docker, de dados nativos ou de backups de terceiros.

Backups Codex novos recebem manifesto após sucesso completo. Retenção de três sucessos válidos preserva falhas, arquivos modificados, backups com banco, marcadores de proteção e snapshots não classificados. Conteúdo idêntico pode compartilhar dados apenas com backup anterior privado; nunca com arquivos ativos. Pré-validação verifica espaço antes de download, extração e backup.

Logs PHP reconhecidos usam 20 MiB e sete rotações comprimidas, configuráveis. Políticas personalizadas são preservadas. No piloto havia política global de diagnóstico: foi mantida sem duplicação, substituindo apenas o helper antigo que truncava o log incondicionalmente.

## Migrações

Não há ALTER TABLE nem migração de UID RADIUS. A migração é de arquivos técnicos e dos componentes da Suite. O instalador aplica manutenção somente após sucesso; falhas não eliminam backups anteriores. Instalações existentes recebem a mesma migração de arquivos acumulados, dentro dos limites de tempo/volume.

## Testes efetivamente executados

* Linux/Python 3.7: 21 casos de armazenamento; oito do sincronizador; nove de provisionamento; nove de desempenho do reconciliador; cinco do patch de escopo; sete de limpeza e testes de conflito/rollback de logs PHP.
* PHP 5.4.45, 7.1.1 e 8.0.30: sintaxe do produtor/guard, escopo, journal e consultas preparadas reais de titularidade com tabelas temporárias de sessão.
* MariaDB/TokuDB e InnoDB: tabelas exclusivas de teste, removidas ao final; corrida de accounting, UPDATE sem efeito, alteração efetiva e repetição idempotente.
* Instalação nova, repetição, mudança de configuração, cron personalizado e atualização de cópia da versão instalada, sem executar reconciliação no instalador.
* Quality: 21 casos de armazenamento e dois de rotação em diretório isolado, sem alterar componentes de produção.

A matriz final do GitHub deve estar verde antes de mover a main. Testes em memória com até 20 mil linhas não são benchmarks completos de 20 mil clientes. EXT4 e todas as combinações de provedores não foram homologados.

## Resultado real do piloto

A primeira compactação preservou 1.609.417 registros: 2.254.131.677 bytes passaram a 175.749.783 bytes gzip. A ocupação caiu de 75,15% para 65,90% durante a execução.

Após instalar a versão final e o módulo integrado, a retenção compactou mais dois arquivos e expirou 50 arquivos técnicos elegíveis, preservando pelo menos sete dias. Nessa execução a ocupação mudou de 64,51% para 63,51%, com 209.522.688 bytes livres adicionais. Variações do sistema durante os testes afetam os deltas de disco.

Auditoria desde a implantação do filtro: 770 registros locais, nenhum externo, inválido ou com ID de operação duplicado. Ainda ocorrem correções legítimas de sessões locais; não foi alegado que todos os problemas de entrega nativa de accounting foram resolvidos. O produtor final executou pelo cron com zero erros, configuração e agendamento preservados. Nenhum serviço foi reiniciado e nenhum comando de desconexão PPP foi executado.

## Riscos, pendências e recuperação

O ambiente precisa de Python 3.7+ e proc_open no PHP CLI para o sincronizador durável; ausência causa recusa segura. Copytruncate possui pequena janela de corrida e logs diagnósticos não substituem histórico contábil. Arquivos técnicos expirados só podem ser recuperados de cópia externa. Snapshots não classificados permanecem ocupando disco por segurança.

Permanece investigação separada da entrega de accounting de usuários locais. Um auth.log excluído ainda aberto pelo rsyslog foi preservado para recuperação de evidência, sem sinalizar ou reiniciar o serviço. Branding, Hotsite, Cloud e outros repositórios precisam de suas próprias políticas; aqui há apenas inventário.

Para desativar a manutenção, preservar configuração/arquivos e desabilitar o wrapper diário existente até revisão. O install-cleanup.py aceita --restore com o manifesto do backup. Produtor, guard e sincronizador devem ser restaurados como conjunto compatível sob o run.lock; não restaurar a versão antiga sem isolamento de assinantes em NAS compartilhado. Não restaurar a limpeza antiga que apagava backups nativos ou executava Docker prune. Gzip pode ser lido com gzip -dc; replay de registros no banco exige revisão condicional, nunca aplicação cega.

## Changelog

1.0.0: isolamento nativo de assinantes, journal durável aplicado, retenção/compressão verificada, migração imediata após sucesso, snapshots seguros, preflight de disco, inventário limitado, diagnóstico de arquivos excluídos abertos, logs com rotação e preservação de políticas locais.

## Arquivos alterados

* `.github/workflows/dashboard-corrections.yml`
* `.github/workflows/radius-reconcile.yml`
* `docs/storage-maintenance-release-pt.md`
* `docs/storage-maintenance.md`
* `install-from-github.sh`
* `install.sh`
* `scripts/cleanup-worker.py`
* `scripts/ensure-radius-reconcile.py`
* `scripts/install-cleanup.py`
* `scripts/install-php-log-retention.py`
* `scripts/install-radius-log-cleanup.sh`
* `scripts/install-radius-reconcile.sh`
* `scripts/mkauth_radius_journal_sync.py`
* `scripts/reconcile_journal.py`
* `scripts/reconcile_scope.py`
* `scripts/storage-maintenance.py`
* `scripts/test-offline-guard.php`
* `scripts/test-offline-install-config.py`
* `scripts/test-php-log-retention.py`
* `scripts/test-reconcile-journal-database.php`
* `scripts/test-reconcile-journal-patch.py`
* `scripts/test-reconcile-journal-sync.py`
* `scripts/test-reconcile-journal.php`
* `scripts/test-reconcile-log-retention.py`
* `scripts/test-reconcile-scope-database.php`
* `scripts/test-reconcile-scope-patch.py`
* `scripts/test-reconcile-scope.php`
* `scripts/test-storage-maintenance.py`
* `scripts/upgrade-offline-confirmation.py`

## Atualização oficial após publicação

O comando oficial install-from-github.sh permanece igual. A execução da main deve ocorrer somente após a publicação e confirmação dos testes finais.
