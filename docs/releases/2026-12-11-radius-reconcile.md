# Reconciliação RADIUS — 11/12/2026

## Comportamento

O worker consulta as sessões abertas em lote por NAS e preserva a comparação SQL anterior para collations ou identificadores não suportados. Uma ausência no snapshot é reconsultada antes de qualquer decisão de correção, para cobrir contabilização concorrente. Nomes nulos e IDs grandes são tratados sem conversão indevida.

O atualizador reconhece os formatos conhecidos e o bloco exato BF-RADIUS-PERFORMANCE-V2.5 por hash. Substitui o bloco de consulta completo para não manter uma consulta individual antes do lote. Configurações, agendamentos e implementações desconhecidas são preservados; um formato não reconhecido exige revisão.

A confirmação offline mantém snapshot válido, proteção contra ausência em massa, duas observações, mínimo de 120 segundos, identidade/timestamps iguais, backup e UPDATE condicional. Para um cron root reconhecido a cada dez minutos, a validade da observação anterior passa a 720 segundos, cobrindo atraso limitado de execução. Ciclo perdido reinicia a confirmação. Cron desconhecido mantém600s; timestamps futuros são rejeitados. Não altera a frequência de um cron já existente.

Backups preservam bytes fora de UTF-8 por serialização/base64. Autenticação RouterOS trata challenge legado antes de considerar !done como login e rejeita respostas !trap/!fatal. Nenhum comando de desconexão foi adicionado.

## Instalador

A integração central usa ensure-radius-reconcile.py: valida os artefatos, salva backup com metadados, preserva cron existente e não executa o reconciliador durante a instalação. Agendamento ausente recebe distribuição estável a cada dez minutos. Crons ambíguos, desativados ou desconhecidos são recusados para revisão.

O endpoint de status usa autenticação administrativa e resolve o bootstrap tanto no Dashboard quanto no alias nativo, quando esse alias já existe. Não cria um novo alias nativo. Endpoint customizado desconhecido permanece preservado com aviso. O instalador standalone histórico é separado da integração central e mantém sua execução inicial já existente; não deve ser confundido com ensure-radius-reconcile.py.

## Resultados reais e limites

- Leitura nos dois NAS RouterOS7 do provedor piloto;24 comparações com SQL original,sem divergência.
- Shadow completo com banco em modo somente leitura:2.618 sessões,0,904s,seis consultas,zero correções previstas.
- Execução natural do cron preservado:2.619 sessões,0,966s,seis consultas,zero erros,zero inserções/reaberturas/fechamentos.
- 14 casos de proteção offline,protocolos de autenticação moderno e challenge legado,instalação/idempotência,normalização,concorrência do snapshot e identidades sintéticas de500a20.000.
- Regressões em PHP7.1.1/7.3.31/8.0.30;fixtures SQL anteriores em TokuDB e InnoDB.

O shadow inicial atingiu40s porque a primeira tentativa de atualização mantinha a consulta individual do patch BF antes do lote; a composição foi corrigida e testada. Isso não mede o tempo completo do worker antigo. Não se afirma um ganho percentual de carga total. RouterOS6 físico não foi homologado; seu protocolo challenge foi testado em loopback. Carga completa de20.000 clientes reais/múltiplos funcionários continua fora destes resultados.

## Recuperação

Preservar o backup da instalação e artifacts-before.json. Restaurar worker e guard juntos,sob o mesmo flock do reconciliador,e preservar proprietário/modo. Não restaurar radacct em massa:correções individuais possuem backup de linha e exigem análise por sessão. A atualização central não cria índices nem modifica triggers,tuning global do MariaDB ou sessões PPPoE.
