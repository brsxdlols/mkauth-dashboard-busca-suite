# Lembretes de visitas na Dashboard

Acesse Configurações da Dashboard e use o atalho **Lembretes de visitas** no topo. Escolha Sim ou Não em **Exibir lembretes de chamados?** e **Exibir lembretes de instalações?**. Cada tipo também possui antecedência de 10 minutos, 5 minutos ou na hora exata.

As alterações são salvas automaticamente para o usuário conectado e são as mesmas usadas pelas centrais. Não desativam o agendamento, nem alteram preferências de outros usuários. Não é necessário usar o botão geral de salvar a Dashboard para essas preferências.

Se a consulta falhar, os controles permanecem desabilitados e oferecem uma nova tentativa. Falhas na gravação restauram os valores confirmados. A API existente aplica autenticação administrativa, CSRF e as permissões de chamados/instalações.

Teste de navegador opcional: `node scripts/test-visit-reminder-preferences.cjs`, com puppeteer-core disponível via PUPPETEER_MODULE_PATH e o executável de teste via CONTRACT_TEST_BROWSER. A fixture usa somente dados sintéticos em servidor local e valida as duas larguras, persistência, separação de tipos, falha na gravação e falta de permissão.
