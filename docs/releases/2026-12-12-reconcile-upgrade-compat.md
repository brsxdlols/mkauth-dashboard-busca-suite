# Compatibilidade do atualizador RADIUS — 12/12/2026

Corrige a recusa de atualização de versões anteriores oficiais do worker que usam a consulta gerada por patch_session_identity() antes da introdução do campo accounting_stale. Reconhece exatamente essa consulta, sem aceitar variantes arbitrárias.

Reconhece também o cabeçalho antigo oficial sem umask, adicionando umask(0077) somente nesse formato conhecido. Um umask customizado ou uma consulta desconhecida continuam preservados com recusa de atualização.

A falha foi confirmada no log do provedor afetado como Unknown online lookup or logger. A correção preserva configuração, caminho do lock e cron; não executa reconciliação nem modifica o banco durante a atualização. Inclui testes de migração, repetição idempotente e recusa de variações não reconhecidas.
