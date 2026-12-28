## Preparação de log maior que o espaço livre

- Antes do logrotate, detecta quando a cópia copytruncate do log técnico do reconciliador não cabe no disco.
- Separa o inode antigo, cria um log ativo com proprietário e permissões preservados e compacta o arquivo fechado, sem exigir uma segunda cópia integral.
- Verifica hash e tamanho após descompactação antes de remover o arquivo antigo. Arquivos ainda abertos ou alterados permanecem preservados para nova tentativa.
- Arquivos recuperados ficam no diretório privado /var/log/mka-suite-reconcile-recovery; não há truncagem cega, alteração de accounting ou reinício de serviços.
- A preparação também acompanha o helper periódico para evitar que a mesma situação bloqueie atualizações futuras.

## Lembretes globais para todos os usuários

- A configuração da Dashboard agora vale para usuários atuais e novos do provedor, com controle separado para chamados e instalações.
- Botão Aplicar para todos permite promover os valores já selecionados. As preferências individuais não sobrescrevem uma regra global.
- Edição global exige perm_config e CSRF; ativar lembretes não amplia as permissões de acesso aos atendimentos.
- Reutiliza a tabela própria existente e preserva as preferências anteriores até a aplicação explícita da regra global.

## Lembretes de visitas nas configurações da Dashboard

- Nova seção e atalho no topo para ativar ou desativar separadamente os pop-ups de chamados e instalações.
- Antecedência de 10 minutos, 5 minutos ou no horário da visita, com salvamento automático por usuário.
- Usa a mesma API e as mesmas preferências das centrais, preservando CSRF e permissões nativas. Nenhuma alteração no banco ou nos agendamentos.
- Falhas ao salvar restauram o último valor confirmado; usuários sem permissão não podem alterar a preferência correspondente.

## Controle de Contratos homologado na Quality

- A instalação e atualização da Suite usam o mesmo instalador oficial e a mesma referência estável do addon independente.
- A referência estável foi promovida ao pacote 1.6.3, interface 2.6.5, consolidando confirmação de contato, atendimento assistido, selfie, responsividade e visualização/download/impressão.
- O bootstrap e a referência estável são consultados sem cache antigo. Configuração local, modelos, PDFs, anexos e assinaturas existentes são preservados.

## Retenção técnica antes da instalação

- Executa a manutenção controlada da Suite antes da checagem de espaço, dos backups e das instalações.
- Remove rollbacks vencidos somente após validar conteúdo, retenção, arquivo estável e ausência de leitores/escritores; não cria uma cópia compactada desnecessária dos arquivos que já venceram.
- Compacta com verificação de integridade os rollbacks que ainda estão dentro da retenção; preserva o dia ativo do produtor e no mínimo sete dias.
- Respeita os limites de duração e volume por rodada, mantém três snapshots válidos e preserva arquivos desconhecidos, banco, backups nativos e Docker.
- Mantém a manutenção diária e a checagem final; se não houver espaço suficiente após a manutenção, impede o início dos backups.

## Preparação do instalador e rotação do log PPP

- Executa a rotação do log técnico do reconciliador antes da verificação de espaço e dos backups.
- Isola a política literal desse log, preservando sua retenção e usando o estado global quando já existe uma regra do provedor.
- Entradas duplicadas de serviços externos no logrotate global não são executadas nem alteradas por essa etapa.
- Políticas com scripts ou regras agrupadas não reconhecidas são recusadas com mensagem explícita; não há truncagem incondicional.

## Correção dos indicadores e alertas com AppArmor

- Instalação e atualização autorizam as travas privadas da Suite nos perfis PHP e Apache administrativo, evitando contadores e resumo financeiro indisponíveis.
- Corrige acentos em diagnósticos antigos e novos de ramais.
- Mantém a política ativa, valida antes de recarregar e inclui backup e rollback.
- Validado na SN Telecom e com testes de regressão.

# Dashboard: logs e notificações

- Log RADIUS em modal, com filtros, busca por nome/login nos eventos carregados e seleção de linhas; SQL desmarcado inicialmente.
- Consulta histórica por login limitada aos arquivos disponíveis, sem inventar registros de autenticação.
- Avisos de pagamento por usuário, modo simplificado/detalhado e duração de 1 a 30 segundos (padrão: 3).
- Controles Limpar e Não mostrar mais nos cards; instrução para reativar nas configurações.
- Cards de atendimento sem percentuais e alinhamento do campo de busca.
- Anexo de contrato continua incluído na busca e na instalação.

O instalador preserva a página principal de um addon Radius Logs já instalado.
Atualize as abas com Ctrl+F5 após instalar, para recarregar os scripts.

Teste visual sem registrar pagamentos: no servidor, execute `php /root/test-payment-notification.php USUARIO_ADMIN` mantendo uma aba aberta com esse usuário. O evento de demonstração expira; não altera cobranças.

Preferências de pagamento são salvas automaticamente por usuário. O modo simplificado mostra apenas o nome e o valor, além do título do aviso. Os logs periódicos só são consultados enquanto o modal está aberto.
