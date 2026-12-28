# Lembretes globais de visitas

Em Configurações da Dashboard, abra **Lembretes de visitas**. A regra vale para todos os usuários atuais e futuros do provedor, independentemente das preferências individuais anteriores. Chamados e instalações continuam separados.

Escolha Sim ou Não e a antecedência. Alterações são salvas automaticamente. Para aplicar os valores já exibidos sem trocar a seleção, use **Aplicar para todos** em cada tipo de lembrete. Antes da primeira aplicação global, os valores do usuário conectado servem apenas como sugestão; a tela informa que ainda precisam ser aplicados.

Somente usuários com a permissão nativa `perm_config` podem alterar a regra global. Depois de criada, as centrais exibem a regra global em modo de consulta. Preferências pessoais não conseguem sobrescrevê-la. A ativação global nunca concede acesso a chamados ou instalações sem as permissões nativas correspondentes.

A preferência global usa duas linhas reservadas na tabela própria existente, sem alteração estrutural ou sobrescrita das preferências individuais. A atualização preserva as regras globais e os registros de visitas. As demais sessões recebem a alteração nas consultas periódicas, sem exigir novo login.

Validação: testes SQL isolados em PHP 7.1 cobrem usuários existentes e novos, permissão de configuração, bloqueio de sobrescrita, persistência e separação dos tipos. A fixture de navegador cobre as larguras 390/1440, CSRF, aplicação explícita, persistência, falha de gravação e ausência de permissão.
