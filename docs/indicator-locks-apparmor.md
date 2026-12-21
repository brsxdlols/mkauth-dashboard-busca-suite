# Contadores e alertas em MK-AUTH com AppArmor

O instalador central autoriza as travas privadas de admissão e cache da Suite nos perfis PHP e no subperfil administrativo do Apache. Isso atende instalações novas e atualizações, inclusive MK-AUTH 25.03 sem perfil PHP separado.

A política permanece ativa. As regras usam `owner` e caminhos próprios da Suite, sem autorização de rede ou execução. Os perfis são validados antes da recarga; falhas restauram a configuração anterior. O backup do instalador inclui `rollback-apache-indicator-locks.sh` para o ajuste Apache.

O helper do alerta corrige os diagnósticos antigos com acentos corrompidos, preserva texto UTF-8 correto e mantém o escape de HTML. O gerador também grava os diagnósticos novos corretamente. Nenhuma reconciliação de RADIUS é executada por essa correção de apresentação.

Validação: contadores e alerta confirmados na SN Telecom; regressões de instalação repetida, política rejeitada, preservação das regras nativas e texto com escape de HTML.
