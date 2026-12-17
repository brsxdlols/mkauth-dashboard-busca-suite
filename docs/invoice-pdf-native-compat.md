# Compatibilidade do download nativo de boletos

Correção de 17/12/2026. O boleto HTML abria, mas o download não reconhecia uma terceira família da classe nativa `MKAC_PDF`. O adaptador passa a reconhecer essa família, mantendo as duas anteriores, o ID inteiro do título, o layout `boleto`, o arquivo nativo e as verificações de autorização e integridade do PDF. Erros de diretório e de gerador não reconhecido passam a ter mensagens separadas.

O teste no PHP-FPM também comprovou uma negação AppArmor `file_lock` (`k`) para os arquivos `.suite.lock` do diretório de boletos. A política integrada ao instalador autoriza somente `owner /opt/mk-auth/print_pdf/boletos/**.suite.lock rwk,` nos perfis PHP já atendidos pela rotina de compatibilidade. Não desativa o AppArmor, não concede execução e não altera permissões genéricas do diretório.

Foram executadas regressões isoladas das três famílias, incluindo parâmetros nativos, autorização, PDF completo e reaproveitamento de cache. O código anterior reproduziu a falha na terceira família. A matriz de CI cobre PHP 7.1, 7.3 e 8.0. Na Consultoria, o PDF foi gerado pelo PHP-FPM 8.0 com cabeçalho e finalização válidos; os campos financeiros da fatura usada no teste permaneceram iguais. O responsável confirmou que o download passou a funcionar.

A alteração não baixa títulos, não modifica valores ou pagamentos e mantém o filtro de faturas abertas/vencidas. Os documentos continuam sendo produzidos pelo gerador nativo do MK-AUTH. A correção está incluída na instalação nova e nas atualizações da Suite; a rotina AppArmor valida os perfis antes da recarga e preserva backup para retorno.
