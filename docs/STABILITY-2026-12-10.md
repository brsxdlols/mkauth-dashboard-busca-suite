> Revisão posterior da autenticação: [ADMIN-SESSION-RECOVERY-2026-12-10.md](ADMIN-SESSION-RECOVERY-2026-12-10.md). A validação antecipada descrita abaixo foi substituída.

# Estabilidade — 10/12/2026

Dashboard 2.1.1 e Busca 7.86.

## Instalações

O instalador não acrescenta mais código a executar_instalacao.hhvm/php. Remove exclusivamente os prefixos exatos MKA-INSTALLATION-DELETE-GUARD-v1 e BF-INSTALLATION-FIX-v1 quando o restante tem a assinatura nativa esperada, preservando todos os bytes restantes. Arquivos já restaurados não são regravados. Prefixos desconhecidos interrompem a etapa para auditoria. Não altera triggers nem banco.

A proteção adicional utiliza auto_prepend_file no Apache, limitada ao nome executar_instalacao.hhvm/php. Inclui mod_php e PHP-FPM via PHP_VALUE. O helper retorna imediatamente fora de del.instalar, sem abrir sessão. Exclusão exige POST e autorização de senha vinculada a operador, solicitação e prazo, de uso único. O handler nativo continua responsável por suas permissões. O instalador valida GET/POST em um executor de teste descartável, sem executar operações nos cadastros. Se o hook não funcionar, restaura a configuração Apache anterior e interrompe a etapa; nunca reaplica o prefixo problemático.

Backup em codex-install/<data>/installation-delete-guard: executor anterior, quando recuperado, e .htaccess anterior. Para rollback da configuração, restaurar somente .htaccess. Não restaurar um executor cujo backup contenha o prefixo que causou a regressão. Helpers da suíte seguem o backup geral do instalador. Nenhum reinício de serviço é necessário.

## JSON

Camada compartilhada json_compat.php em 33 arquivos: flags compatíveis, substituição UTF-8 no PHP 7.1, escape HTML preservado e erros de resposta controlados em HTTP 500. Falhas diferentes de UTF-8 não são mascaradas como sucesso. Snapshots mantêm o SHA-256 da mesma serialização; falha de codificação aborta, evitando hash de conteúdo vazio. A etapa final reconhece e migra o patch emergencial, além dos arquivos do pacote RADIUS independente, inclusive snapshots, preservando seus controles próprios. A atualização substitui os dois endpoints emergenciais BF-JSON-COMPAT-FIX-v1 pelas versões oficiais compatíveis; backups são mantidos pelo instalador.

## Sessões e Busca

Seleção compartilhada do cookie administrativo existente, sem fallback para PHPSESSID quando o cookie administrativo estiver ausente ou ambíguo. A verificação ocorre antes do carregador nativo, que criava um cookie administrativo vazio mesmo em consultas sem autenticação. Fixtures HTTP confirmam 403 sem Set-Cookie nem redirecionamento nos endpoints de pagamentos, visitas e PDF. Sessões nativas já abertas são preservadas. Caminho de login no Dashboard passa a ser absoluto. Exportação do cliente deixa de iniciar a sessão padrão antes do bootstrap e respeita o filtro de grupos. Busca trata componentes ausentes e compara corretamente desativado; rodapé opcional só é incluído se existir.

A incompatibilidade JSON e a seleção de sessão são defeitos confirmados de código. Não foi reproduzida uma causa definitiva para as desconexões intermitentes relatadas. Nenhuma mudança no tempo de sessão, política de acessos simultâneos, sesid, AppArmor, sessões PPPoE ou registros financeiros foi feita. Consultas e contagens permanecem sem remoção de sessão; o encerramento administrativo conserva confirmação, permissão, motivo e auditoria.

## Homologação

Fixtures de recuperação dos quatro estados, idempotência, prefixo desconhecido, conflito de prepend e rollback HTTP. JSON com acentos, todos os pares de bytes altos e 10 mil sequências pseudoaleatórias, erros, escape HTML e preservação de HTTP. GET/POST fora da exclusão, exclusão sem autorização e concessão de uso único em sessões CLI isoladas. PHP 7.1.1, PHP 7.3 e PHP 8.0.30 reais; Apache apache2handler e fpm-fcgi em fixtures descartáveis. Não cria instalações reais nem sessões de funcionários para teste. Uso prolongado com usuários reais continua dependente da observação operacional após atualização.
