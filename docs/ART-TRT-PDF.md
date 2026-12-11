# Exportação ART/TRT

Em Ativações e Cancelamentos, selecione o mês/ano (ou ano inteiro) e use **Baixar PDF ART/TRT**. Exporta todas as instalações do período, sem limitar à página visível, respeitando busca por nome/login e, na aba Por região e equipe, o filtro selecionado. O card de cancelamentos/reativações não muda o conteúdo: o botão é exclusivo das instalações.

A4 horizontal com as nove colunas do modelo mensal: nome, CPF/CNPJ, endereço completo, CEP, UF, data de instalação, adesão, mensalidade e tecnologia. Endereço residencial/da instalação quando preenchido; caso contrário, endereço principal. Adesão do cadastro; mensalidade atual do plano menos desconto mais acréscimo. Não reconstrói valores históricos nem soma faturas/serviços. Dados ausentes não viram valores zero. Códigos de tecnologia traduzidos conforme o formulário nativo. Clientes posteriormente desativados continuam na lista se instalados no período. Novos adicionais não são instalações titulares nesta planilha.

Usa autenticação nativa, permissão `perm_relFat` e os mesmos grupos do relatório. Consulta parametrizada, sem alterações no banco. Dados escapados antes de renderizar; JavaScript e acesso local do renderer desativados; arquivos temporários privados fora do diretório público e removidos ao final. Download privado sem cache, sessão liberada antes da consulta/conversão. Navegação sem autenticação segue o login nativo.

O instalador central copia os novos arquivos e verifica/instala `wkhtmltopdf` quando ausente. Se o pacote não puder ser instalado, emite aviso e preserva o restante da instalação; o endpoint informa a dependência ausente com HTTP 503.

Validação: `php scripts/test-art-trt-report.php`; renderização de 75 linhas com nomes/endereços longos, acentos e caracteres HTML; verificação de páginas seguintes e período vazio. Não emite ART/TRT no conselho: gera a planilha de apoio para envio.
