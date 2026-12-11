# Suíte: polling e sessões de APIs — 11/12/2026

Esta publicação contém as melhorias dos addons homologadas em um provedor selecionado: abertura rápida, recebimento normal e cadastro sem problema aparente, conforme teste do operador. Não representa conclusão da auditoria integral.

## Alterações

- Coordenador de polling com fila, pausa em abas ocultas, backoff, circuit breaker e coordenação entre abas; sem disparar novas consultas para substituir PHP ainda pendente.
- Gate não bloqueante por sessão para consultas automáticas, preservando autenticação nativa e respostas 401 para APIs e redirecionamento de navegação ao login.
- Bootstrap mínimo de oito APIs, liberação antecipada da sessão após as escritas necessárias e preservação do CSRF.
- Cache privado de agregados, autorização atual a cada requisição e compartilhamento efêmero isolado por sessão.
- Relógio local, sugestões com debounce, suporte sob demanda e lembretes com recuperação limitada após pausa.
- Migração aditiva da configuração pequena da suíte retirada das requisições web. Sem índice automático em tabela nativa.
- Auditor preventivo manual root, sem novo cron ou alterações automáticas, com backup e rollback.
- Assets versionados e atualização dos carregadores pelo instalador.

## Validação

22 verificações isoladas passaram em cada PHP 7.1.1, 7.3.31 e 8.0.30. Fixtures de navegador passaram para polling, pagamentos, contagens e financeiro. O teste composto de bootstrap usa carregador nativo simulado e não substitui teste funcional real.

No piloto: 44 arquivos dos addons conferidos por hash, preservando modos/proprietários e com backup. HTTP real confirmou HTML 302 para login e APIs 401. Seis amostras curtas de produção não detectaram espera por locks de sessão PHP ou banco; Apache tinha 1–2 trabalhadores ocupados e 8–9 livres. São observações pontuais, sem benchmark completo ou atribuição exclusiva de ganho à publicação.

## Instalação e recuperação

O comando central permanece o mesmo. O instalador faz seus backups habituais e executa a migração explícita da configuração da suíte. Colunas adicionadas são compatíveis com os arquivos anteriores; rollback de código não requer remover essas colunas. Preservar o backup individual da instalação e usar os mecanismos de restauração dos componentes instalados. Não restaurar sessões nem banco nativo em massa.

## Fora desta publicação

Reconciliador PPPoE/RADIUS candidato, índice financeiro opcional, alterações de HOSTSITE e mudanças no código nativo de atividade não integram este commit. Agendamentos RADIUS existentes permanecem no código já publicado. Auditoria integral de SQL/CRON/Guardian, testes operacionais RouterOS v6/v7 e carga completa de 500–20.000 clientes continuam pendentes.
