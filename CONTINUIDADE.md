# Continuidade — Dashboard e Busca MK-AUTH

## Publicação de 02/12/2026

Correções e limites estão em [docs/correcoes-2026-12-02.md](docs/correcoes-2026-12-02.md). A retenção padrão do radius.log é de 30 dias nas instalações/atualizações compatíveis, preservando escolhas explícitas e todo histórico no banco. PGCORTE/PGAVISO tem opção própria, inicialmente desativada. A ampliação do Guardian IP continua separada e não deve ser anunciada como concluída.

Resumo de 30/09/2026. Nao contem credenciais nem o historico integral da conversa.

## Ajuste separado em 13/10/2026

Versao promovida para `main` com autorizacao em 13/10/2026. A versao anterior ae4afd0 esta preservada em `backup/versao-ae4afd0`. O bootstrap padrao agora remove a protecao persistente de bloqueio manual, com backup dos triggers e arquivos antigos, e executa uma checagem online/offline somente de leitura com relatorio e limite de 45 segundos. Nenhuma limpeza de radacct ou criacao de indices e aplicada por essa checagem. Consulte BLOQUEIO-NATIVO.md para o escopo e a migracao; os registros abaixo descrevem a versao anteriormente publicada. Os ajustes de interface foram aplicados com autorizacao no Visual Net Fibra, preservando as demais diferencas locais. A lentidao da Quality Telecom continua sem solucao comprovada.

## Estado publicado

- Desempenho: instalador agora mede SQL e aplica a politica automaticamente somente com equivalencia e ganho, backup e validacao posterior; nao solicita cookies. Botao somente nas configuracoes abre modal, com analise manual iniciada por clique. No Visual Net, validacao SQL em 13/10/2026: Online 5,677s -> 0,116s; Offline 5,279s -> 0,172s (soma das medianas de listagem completa e primeira pagina). Nao confundir com tempo HTTP/renderizacao. Backup: /opt/mk-auth/backups/codex-block-forecast-20261013_114055. Sem alerta de multiplas sessoes. Consultar PERFORMANCE.md.

- Repositorio: https://github.com/brsxdlols/mkauth-dashboard-busca-suite
- Branch: main.
- Correcao de compatibilidade mais recente: 6411b79075d27bb4a49912d2857ddf0ecc8b9832.
- Dashboard com modos Legada, Nova e Multiempresas.
- Decisao final do usuario: Multiempresas usa a mesma Busca Nova completa; somente a dashboard tem apresentacao diferenciada. Nao reativar a listagem multi separada abandonada.
- Acesso rapido da Multi usa atalhos configurados, abaixo dos cards e antes dos graficos.
- Cards sem carne e sem titulos brancos com borda vermelha; desativados cinza; bloqueio manual ao lado de offline na Busca, sem carne e sem titulos ao final.

## Ultimas correcoes

- 13/10/2026: incorporada a protecao de bloqueio manual observada no servidor Primos Net. O trigger respeita NEW.observacao='sim' para permitir o desbloqueio de confianca pelo mk-bot. A rotina nativa controla o vencimento e a remocao da observacao; o historico de bloqueio manual e preservado.
- No caso analisado, as tentativas repetidas de desbloqueio terminaram em 09/10 as 18h34, apos a recriacao do trigger as 18h33. Isso e consistente com a correcao, sem constituir teste controlado. Em 13/10 o cliente estava fora de observacao e foi bloqueado por atraso. Nenhuma alteracao foi aplicada ao servidor durante esta analise.
- Validacao local: `python scripts/test-manual-block-trust.py` verifica a condicao SQL extraida do instalador em oito cenarios. Nao valida a instalacao do trigger no MariaDB nem executa o mk-bot.

- addons/dashboard/config.php e addons/busca_inteligente/config.php carregam a configuracao nativa quando necessaria e inicializam a sessao administrativa nativa na variante HHVM.
- MK-AUTH 26.03: sessao administrativa usa cookie por instalacao; nao assumir a sessao PHP padrao. Manter verificacoes de autenticacao e permissao, sem inventar identidade de operador.
- Carregar /opt/mk-auth/include/configure.php evita constante VERSAO2UPDATE ausente no topo nativo.
- Busca carrega manifest.json explicitamente para corrigir titulo e botao que mostravam apenas V (nome Inicio, versao 7.85 no manifesto usado).
- Dashboard e Busca abriram no ambiente NLZ apos ajustes; ultimo ajuste do titulo passou validacao PHP, sem confirmacao visual posterior registrada neste resumo.
- Menu Multi utiliza mkauth_dashboard_top.php.

## Pendencias e limites

- Lentidao no ambiente Quality Telecom ainda nao teve causa confirmada ou solucao comprovada. Retomar com diagnostico somente quando solicitado.
- Problema de desconexao apos troca de IP no ambiente Planalto foi separado em outra tarefa; nao misturar com mudancas de layout.
- Nao acessar nem atualizar Plusnet: usuario encerrou esse escopo apos rollback.
- Solicitar acessos por canal privado quando necessario. Nunca adicionar senhas, cookies, chaves, dumps ou historico integral ao GitHub.
- Copia antiga de trabalho possui alteracoes locais historicas e codigo abandonado. Nao publicar tudo indiscriminadamente; usar main do GitHub como base e revisar cada diferenca.

## Instalacao no servidor MK-AUTH

Executar em Bash no servidor escolhido, com autorizacao de manutencao. Altera arquivos da instalacao; nao e um comando para importar chats no notebook.

```bash
bash <(curl -fsSL -H 'Cache-Control: no-cache' "https://raw.githubusercontent.com/brsxdlols/mkauth-dashboard-busca-suite/main/install-from-github.sh?cache=$(date +%s)")
```

Revisar o instalador e confirmar backup antes de atualizar producao. Destino padrao: /opt/mk-auth/admin.

## RADIUS sem historico

O modal individual mostra o estado atual separado no topo e os ultimos cinco eventos do login, ordenados do mais recente, com atualizacao a cada tres segundos. Combina autenticacoes/erros do RADIUS com inicio/encerramento de radacct, consulta indexada por login, sem duplicar o inicio correspondente a Login OK. Mantem eventos recebidos no modal durante rotacoes. Linhas fica somente no monitor geral. Historico completo permanece em Ultimas conexoes. Exibe o periodo real dos arquivos consultados e avisa se a busca atingiu o limite. Ausencia de log por retencao nao implica Offline; falha na consulta de estado retorna indisponivel. Validado no Visual Net: cliente Online sem evento em oito arquivos.

## Novo notebook

```bash
git clone https://github.com/brsxdlols/mkauth-dashboard-busca-suite.git
```

Abrir a pasta clonada no Codex e pedir para ler este arquivo antes de continuar. GitHub preserva codigo e este resumo, nao importa a conversa original. Para preservar historicos locais, guardar backup privado do estado .codex e das pastas de projeto com o aplicativo fechado; validar a restauracao antes de apagar a maquina antiga.

## Grafico do Mapa de Clientes

Patch opcional scripts/patch-map-traffic.py para addon instalado em addons/mapa-clientes/maps.hhvm: altura do painel acompanha os dados do cliente no desktop; coordenadas SVG usam tamanho real; ultimo ponto mostra Down/Up, demais pontos mantem tooltip com ambos valores; areas translucidas nas cores azul/vermelho. Instalador aplica apenas em versao reconhecida, com backup e lint PHP; nao importa configuracao do Mapa para o repositorio. Aplicado no Visual Net; backup /opt/mk-auth/backups/codex-map-traffic-XjwxzgRk.

## Permissao Totais e rota Monitor

Dashboard e Busca (inclusive layouts legados) respeitam permissao nativa perm_totais para contagens agregadas, percentuais e quantidade de resultados. Busca preserva atalhos de filtro sem numeros e evita consultas de cards quando a permissao falta. API/tela de desempenho e perfil de metricas exigem Totais; a Dashboard Multi ja verificava essa permissao.

Monitor do Mapa: /admin/addons/mapa-clientes/monitor/ aceita ?login= para abrir um cliente especifico. Entrada delega ao index.hhvm nativo, conserva autenticacao/grupos e define base href da pasta original para assets/APIs. Patch opcional instala a entrada, atualiza AMPLIAR/menu.js e atalhos do banco, sem remover a compatibilidade com ?monitor=1. Busca usa essa rota quando instalada; conserva o monitor antigo se o Mapa nao estiver disponivel. O projeto do Mapa mantido em outro chat deve incorporar as mesmas alteracoes para nao sobrescrever o ajuste da instalacao.

### Desempenho e compatibilidade do diagnóstico (13/10/2026)
- Gráficos financeiros agregam por período, mantendo os cálculos, os grupos e os cortes de saldo existentes; incluem as datas nativas com dia zero. Sem índices permanentes ou alterações de lançamentos.
- Busca otimiza também a regra normalizada com espaços em logins, sem alterar cadastros. A comparação independente conserva a regra direta quando a instalação já a usava.
- Instalador registra timeout de baseline como limite inferior, nunca como medição completa, e só confirma a política após equivalência e validação posterior.
- Perfil de diagnóstico depende do plano privado da sessão, independentemente da permissão de quantidade de clientes.
- Diagnóstico funciona em HTTP sem crypto.randomUUID; identificador de cache não substitui o token de autorização do servidor.
- Testes: scripts/test-dashboard-finance.php, scripts/test-search-performance.php (normalizado e MKA_TEST_RAW=1), scripts/test-performance-http.js. Validados em PHP 7.3 e PHP 8.0.
