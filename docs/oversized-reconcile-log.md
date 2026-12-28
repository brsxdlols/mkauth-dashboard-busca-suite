# Log técnico maior que o espaço disponível

O logrotate com copytruncate precisa de espaço para uma cópia integral antes de esvaziar o log ativo. Um log legado de 11 GB com apenas 3,8 GB livres impede essa operação.

A preparação da Suite detecta essa situação antes de chamar o logrotate. Ela move o inode antigo para um diretório privado e instala um novo arquivo ativo sem sobrescrever um arquivo que um produtor concorrente tenha criado. Escritores já abertos podem terminar normalmente no arquivo antigo; arquivos abertos não são compactados nem removidos.

A compactação usa pouco espaço temporário, respeita uma reserva de 64 MiB e valida tamanho e SHA-256 do conteúdo descompactado. Só remove o arquivo antigo se ele continuar estável, não estiver em uso e a verificação for idêntica. Falhas deixam o original separado intacto; novas execuções retomam os arquivos pendentes.

Os arquivos de recuperação ficam em `/var/log/mka-suite-reconcile-recovery`, acessível somente ao root, para revisão e recuperação. Eles não são backups nativos nem accounting de clientes. A política normal de logrotate do provedor permanece preservada.

Testes isolados verificam arquivo íntegro, log ativo novo, produtor concorrente, arquivo ainda aberto, retomada, falta de espaço, falha de integridade e rejeição de links simbólicos.
