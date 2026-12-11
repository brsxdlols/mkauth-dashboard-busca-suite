# Recuperação da autenticação administrativa — 10/12/2026

Dashboard 2.1.2 e Busca 7.87.

## Defeitos confirmados e correções

A validação antecipada publicada nesta suíte rejeitava qualquer requisição sem um único cookie candidato antes de carregar a configuração nativa. Isso bloqueava o acesso inicial sem cookie e podia recusar uma sessão válida quando outro cookie administrativo também era enviado. Como /admin é redirecionado ao Dashboard, o resultado era uma tela branca de HTTP 403. A regressão pertence à implementação da suíte.

A configuração nativa agora é carregada primeiro. O cookie esperado é o mesmo usado pelo carregador nativo: `_admin-` + SHA-1 de KEY2PROVEDOR + `-MKA`, ou `mka` nas versões legadas. Cookies de outros provedores não são abertos. Um metadado por instalação guarda somente esse nome público, sem valor de cookie ou identificador de sessão, para os hooks anteriores à configuração nativa.

A preparação não inicia a sessão antes do carregador nativo. O próprio addons.inc permanece responsável por inicializá-la e validar suas marcas originais. Rejeições de autenticação do carregador são tratadas por uma fase delimitada de buffering e shutdown, sem executar o carregador em escopo de função. Erros fatais continuam HTTP 500; indisponibilidade de inicialização é 503, sem redirecionar ao login. Usuários autenticados mantêm identidade, permissões e dados de sessão. Não há marcador que invalide sessões anteriores à atualização.

Navegação HTML sem autenticação vai imediatamente ao login nativo por 302, ou 303 após POST. APIs retornam JSON 401 sem Location. Permissões insuficientes continuam 403 e não encerram a sessão. O Dashboard permanece como página inicial. Um alias limitado aos módulos da suíte corrige URLs de login relativas usadas por JavaScript antigo em cache, sem alterar outros addons. A URL de login no evento nativo de encerramento também passa a ser absoluta dentro de /admin.

A mensagem vermelha de acesso encerrado vem do listener nativo de EventSource, ao receber `acesso: destroy` do avisobot.hhvm. O programa nativo emite esse evento quando a restrição de horário é violada ou quando o prazo MKA_LLogout venceu. Não é uma consequência direta da codificação JSON. Prazos e restrições nativos são preservados.

A otimização antiga dos avisos liberava o lock de sessão antes de um trecho que parecia somente leitura. Porém chamadas indiretas do código nativo incluíam session_unset, session_destroy e session_write_close. Depois do fechamento antecipado, o encerramento nativo falhava e o arquivo de uma sessão expirada podia permanecer no disco. Esse defeito foi reproduzido em fixture isolada. O instalador restaura os bytes originais verificados por SHA-256 antes de trocar o helper e passa a recusar otimização quando há chamadas indiretas cuja natureza somente leitura não pode ser provada.

Onze cabeçalhos legados da suíte passam pelo mesmo bootstrap, incluindo boletos excluídos e relatórios. A migração preserva os controles específicos dos pacotes independentes. A proteção de exclusão continua exigindo confirmação de senha, autorização de uso único e permissões nativas; após consumir a autorização, entrega a inicialização da sessão novamente ao handler nativo.

## Diagnóstico opcional

Por padrão, não há registro adicional. Para habilitar temporariamente, o administrador cria `dados/suite-session-diagnostics.json` com `enabled_until` em epoch e prepara `/var/tmp/mka-suite-session-diagnostics` com proprietário www-data e modo 0700. O arquivo de configuração deve ser legível pelo PHP e não gravável por ele. O diagnóstico expira automaticamente no horário informado.

Os eventos ficam em `events.jsonl`, modo 0600, dentro desse diretório privado. Há no máximo um evento por motivo, operador, domínio e endpoint a cada cinco minutos. Os campos registram data, operador, domínio, caminho sem query string, motivo, quantidade de cookies candidatos, estado da sessão e presença de autenticação/prazo nativo. O HTTP registrado é a decisão da fase de autenticação; controles de permissão posteriores continuam independentes. Não são registrados valores ou nomes dos cookies, identificadores de sessão, senhas, tokens, corpo das requisições ou conteúdo confidencial da sessão. O arquivo dedicado evita que o servidor acrescente Referer ou query strings à linha do diagnóstico.

## Validação e limites

Fixtures HTTP com PHP real cobrem sessão criada antes da atualização, cookie esperado entre múltiplos candidatos, cookie estrangeiro, sessão vencida, arquivo ausente, navegação HTML, API 401, permissão 403 seguida de novo acesso válido e falhas 500/503 sem logout. As sessões vivem em diretórios privados descartáveis, fora das sessões dos funcionários. A identidade e as permissões permanecem byte a byte, e uma sessão expirada não tem seu mtime renovado pela rejeição.

A regressão dos avisos é reproduzida comparando o fechamento antecipado, que deixa o arquivo vencido existente, com o handler nativo, que o remove. Recuperação, checksum, backup, recusa de original corrompido e idempotência são testados. A concorrência somente leitura continua testada, e chamadas nativas indiretas são rejeitadas pelo otimizador.

Os testes também verificam regras de login, preservação de outros hooks e cálculos financeiros com tabelas temporárias. Os avisos de variáveis financeiras são corrigidos apenas com valores iniciais ausentes; SQL, fórmulas e valores existentes são preservados. A contagem de adicionais usa teste de presença, sem alterar a definição de online.

Homologação em PHP 7.1.1, PHP 7.3 e PHP 8.0.30; navegação pelo Apache e pelo PHP-FPM. Nenhuma sessão real foi criada, apagada ou prorrogada para testes. Não há logout coletivo, alteração de sesid, mudança de AppArmor ou alteração de dados financeiros/PPPoE/RADIUS.

A auditoria de uma sessão expirada e a reprodução dos defeitos não revelam retrospectivamente todos os cabeçalhos enviados por um navegador nos incidentes anteriores. O diagnóstico temporário serve para confirmar eventual nova rejeição no ambiente real. Não se deve atribuir toda desconexão futura à correção JSON ou declarar eliminados incidentes intermitentes sem acompanhamento operacional.
