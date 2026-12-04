# Usuários conectados e sessões administrativas

O cabeçalho mostra dois números distintos: **Usuários conectados** conta os usuários
diferentes da lista administrativa nativa; **Minhas sessões** conta somente os
acessos do operador atual. Esses indicadores não são conexões de clientes PPPoE.

O primeiro atalho abre os cartões nativos com `scope=all`, mostrando os acessos de
todos os usuários com sistema, navegador, horário e IP. O segundo usa o mesmo
layout com `scope=mine`, filtrado no servidor
pelo usuário da sessão autenticada, sem aceitar um nome de usuário pela URL.
A confirmação de encerramento é feita pela suíte em ambas as listas. O contador de usuários é
distinto, embora uma pessoa com vários acessos tenha mais de um cartão na lista.

O contador usa o mesmo diretório, decodificador e chave `MKA_Usuario` da lista
nativa. Atualiza a cada 30 segundos enquanto a página estiver visível e ao voltar
para a janela. Os números refletem as sessões mantidas pelo MK-Auth; a expiração
continua sob controle nativo. Quando a leitura não está disponível, não é exibido
um número fictício como 01.

A atualização SSE nativa de sessões do operador atual não sobrescreve esse total.
O popup usa URL absoluta e versão de atualização para evitar uma página antiga
em cache. O campo Usuário é produzido pelo controlador nativo com o complemento
instalado pela suíte. Nenhuma sessão é removida ou encerrada para contar acessos.

O botao Deslogar exige motivo de 3 a 1000 caracteres. Cancelar nao envia
requisicao. O servidor valida novamente motivo, CSRF, permissao, proprietario
e identidade do arquivo; a propria sessao atual nao pode ser encerrada.

Antes de encerrar, grava em `sis_ativ`, historico nativo que compoe `vtab_ativ`,
um registro para o responsavel e outro para o usuario afetado. Inclui responsavel,
usuario, data/hora com fuso, motivo, referencia e resultado. Nao registra cookies
nem identificadores de sessao. Se a gravacao inicial falhar, a sessao e preservada.
Uma falha posterior na atualizacao do resultado mantem o registro inicial e informa
a pendencia ao operador.

Links antigos em `executar_sessao.hhvm`/`.php` passam por uma protecao antes do
codigo nativo: GET direciona a confirmacao com motivo; POST direto e recusado.
Os demais comandos nativos sao preservados. A lista usa o controlador autenticado
da suite para oferecer essa confirmacao em todas as versoes homologadas.

A homologacao usa arquivos isolados e um banco temporario exclusivo, removido no
fim. Nenhuma sessao real e encerrada nos testes.
