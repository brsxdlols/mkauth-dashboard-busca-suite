# Addon de contratos na instalacao completa

A dashboard chama `scripts/install-contract-addon.sh`, que baixa e executa o instalador oficial de `brsxdlols/mkauth-addon-contratos`. Instalacoes e atualizacoes usam o mesmo commit estavel indicado em `installers/stable-ref` naquele repositorio. Uma falha nessa dependencia interrompe a conclusao da instalacao e mostra o log privado no backup.

O addon atualiza codigo e menu, preservando configuracao, modelos editados, PDFs, anexos, assinaturas e historico. Os modelos iniciais sao inseridos apenas com proveniencia segura de primeira instalacao; um modelo anteriormente registrado e depois removido nao e recriado. Em bases antigas sem identificadores reconheciveis, a ausencia e preservada em vez de criar uma possivel duplicata.

A previa da Busca prefere o renderizador do addon oficial instalado. O fallback local continua atendendo instalacoes antigas; nao e usado para reescrever documentos assinados.

Para instalar somente o addon:

```sh
curl -fsSL https://raw.githubusercontent.com/brsxdlols/mkauth-addon-contratos/main/installers/github-install.sh | sh
```

Nao execute o utilitario de modelos separadamente. A conexao local e reaproveitada e nenhuma credencial deve ser colocada no comando.

Publicacao: validar o addon, publicar o commit de codigo e depois apontar `installers/stable-ref` para esse SHA. A dashboard e o comando avulso passarao a instalar a mesma revisao sem duplicar o pacote.

## Controle único e multicadastro — pacote 1.6.0

O atalho Contratos da Busca e os endereços antigos relcontratos.php direcionam ao addon oficial. O indicador de vigência abre o controle filtrado pelo UUID da instalação; Anexar contrato abre o fluxo manual desse mesmo addon. Não há segunda listagem completa carregando todos os clientes na Busca.

O controle oficial pesquisa nome, login, CPF/CNPJ com ou sem máscara e código. Filtros e paginação de 25/50/100 itens são aplicados antes da resposta ao navegador. Consultas de histórico são em lote; cache privado tem validade curta e limites de retenção/volume.

O link público continua /admin/addons/contratos/login.php. A consulta mostra cada instalação, sem limite de duas, e a seleção fica vinculada ao UUID durante assinatura, selfie, PDF e envio. Sessão pública e tokens não usam o cookie administrativo. Por decisão do responsável, o acesso público continua baseado apenas no CPF: isso não comprova identidade nem impede uma pessoa que conheça o CPF de iniciar o fluxo. Tokens e CSRF protegem o contexto da operação e não substituem identificação do titular.

Documentos existentes não são sobrescritos. Assinatura digital e anexação manual continuam separados, compartilhando o bloqueio de armazenamento. Falha ao registrar histórico preserva o PDF e uma intenção privada de recuperação, sem apresentar sucesso. A ausência atual de modelo não invalida automaticamente documento já existente. Instalação não recalcula vigências antigas.

Consulte o relatório de consolidação do addon para a matriz de testes, diferenças encontradas, versões e rollback. A Quality foi utilizada somente para leitura e comparação; nenhuma correção desta revisão foi aplicada nela automaticamente.
