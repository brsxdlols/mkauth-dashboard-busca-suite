# Recuperação de sessão entre versões do MK-AUTH

Revisão de 17/12/2026. Uma sessão com identificação nativa ainda presente, mas prazo expirado, pode fazer o login nativo voltar ao início e o início voltar à Dashboard. A Suite rejeita corretamente o prazo expirado, porém esse retorno precisa passar pela saída nativa do próprio navegador antes de mostrar o login.

A recuperação agora reconhece as três identificações administrativas já aceitas pelo validador: `MKA_Logado`, `mka_logado` e `MM_Usuario`. Mantém o cookie esperado desta instalação, aceita os layouts nativos `.hhvm` e `.php` e não amplia prazo nem altera permissões. O caminho de saída é escolhido somente quando a sessão ativa pertence ao cookie esperado e está expirada. A saída e sua auditoria continuam sendo executadas pelo código nativo. A API devolve 401 JSON sem redirecionamento HTTP.

Os testes de HTTP reproduzem o ciclo com o código anterior e exercitam seis combinações de identificação/cookie, conferindo chegada ao formulário de login, proteção da API, comportamento sem cookie e preservação de outro navegador. A matriz da Suite executa esses testes em PHP 7.1, 7.3 e 8.0.

O instalador oficial copia o diretório `addons/shared` do pacote em instalações novas e atualizações, incluindo este helper. Servidores que permanecem com um pacote anterior à correção precisam ser atualizados; não basta recarregar o navegador para atualizar o código do servidor. Uma instalação de 14/12 foi identificada durante a análise, anterior à correção inicial publicada em 16/12. O arquivo foi atualizado e o ciclo expirado deixou de voltar ao login/início repetidamente.

Não limpar diretórios de sessões, aumentar artificialmente a validade ou desativar autenticação para resolver esse sintoma. Se o ciclo persistir com o código atual, verificar o fluxo real e o diagnóstico de sessão sem registrar cookies ou IDs de sessão.
