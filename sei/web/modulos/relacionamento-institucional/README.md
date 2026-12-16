# Módulo de Controle de Demandas

A partir da versão 3.0.0, o antigo Módulo de Relacionamento Institucional passa a se chamar Módulo de Controle de Demandas. A pasta "/sei/web/modulos/relacionamento-institucional", a classe "RelacionamentoInstitucionalIntegracao", os nomes dos scripts de banco e este repositório continuam com os nomes anteriores.

## Requisitos
- Requisito Mínimo é o SEI 5.0.3 instalado/atualizado - Não é compatível com versões anteriores e em versões mais recentes é necessário conferir antes se possui compatibilidade.
   - Verificar valor da constante de versão no arquivo /sei/web/SEI.php ou, após logado no sistema, parando o mouse sobre a logo do SEI no canto superior esquerdo.
- Antes de executar os scripts de instalação/atualização, o usuário de acesso aos bancos de dados do SEI e do SIP, constante nos arquivos ConfiguracaoSEI.php e ConfiguracaoSip.php, deverá ter permissão de acesso total ao banco de dados, permitindo, por exemplo, criação e exclusão de tabelas.
- Os códigos-fonte do Módulo podem ser baixados a partir do link a seguir, devendo sempre utilizar a versão mais recente: [https://github.com/anatelgovbr/mod-sei-relacionamento-institucional/releases](https://github.com/anatelgovbr/mod-sei-relacionamento-institucional/releases "Clique e acesse")
- Se já tiver instalado versão principal com a execução dos scripts de banco do módulo no SEI e no SIP, **em versões intermediárias basta sobrescrever os códigos** e não precisa executar os scripts de banco novamente.
   - Atualizações apenas de código são identificadas com o incremento apenas do terceiro dígito da versão (p. ex. v4.1.1, v4.1.2) e não envolve execução de scripts de banco.

## Procedimentos para Instalação
1. Fazer backup dos bancos de dados do SEI e do SIP.
2. Carregar no servidor os arquivos do módulo nas pastas correspondentes nos servidores do SEI e do SIP.
   - **Caso se trate de atualização de versão anterior do Módulo**, antes de copiar os códigos-fontes para a pasta "/sei/web/modulos/relacionamento-institucional", é necessário excluir os arquivos anteriores pré existentes na mencionada pasta, para não manter arquivos de códigos que foram renomeados ou descontinuados.
3. Editar o arquivo "/sei/config/ConfiguracaoSEI.php", tomando o cuidado de usar editor que não altere o charset do arquivo, para adicionar a referência à classe de integração do módulo e seu caminho relativo dentro da pasta "/sei/web/modulos" na array 'Modulos' da chave 'SEI':

		'SEI' => array(
			...
			'Modulos' => array(
				'RelacionamentoInstitucionalIntegracao' => 'relacionamento-institucional',
				),
			),

4. Antes de seguir para os próximos passos, é importante conferir se o Módulo foi corretamente declarado no arquivo "/sei/config/ConfiguracaoSEI.php". Acesse o menu **Infra > Módulos** e confira se consta a linha correspondente ao Módulo, pois, realizando os passos anteriores da forma correta, independente da execução do script de banco, o Módulo já deve ser reconhecido na tela aberta pelo menu indicado.
5. Rodar o script de banco "/sip/scripts/sip_atualizar_versao_modulo_relacionamento_institucional.php" em linha de comando no servidor do SIP, verificando se não houve erro em sua execução, em que ao final do log deverá ser informado "FIM". Exemplo de comando de execução:

		/usr/bin/php -c /etc/php.ini /opt/sip/scripts/sip_atualizar_versao_modulo_relacionamento_institucional.php 2>&1 > atualizacao_relacionamento_institucional_sip.log

6. Rodar o script de banco "/sei/scripts/sei_atualizar_versao_modulo_relacionamento_institucional.php" em linha de comando no servidor do SEI, verificando se não houve erro em sua execução, em que ao final do log deverá ser informado "FIM". Exemplo de comando de execução:

		/usr/bin/php -c /etc/php.ini /opt/sei/scripts/sei_atualizar_versao_modulo_relacionamento_institucional.php 2>&1 > atualizacao_modulo_relacionamento_institucional_sei.log

   - Na atualização a partir da versão 2.x, este script para na versão 3.0.0 com a mensagem "A MIGRAÇÃO DE DADOS DA VERSÃO 3.0.0 AINDA NÃO FOI EXECUTADA", sem o termo "FIM". Isso é o esperado: siga para o item 7, sem recuperar o backup.
   - Na atualização para a versão 3.1.0, o script converte cada Solicitação em um Controle sobre a Demanda do mesmo cadastro, com o documento, as respostas e as Informações Adicionais da Solicitação. A Solicitação sem unidade própria herda as Unidades Responsáveis do Controle pai. A Solicitação respondida gera Controle concluído, com a data da última resposta e a Situação ativa que conclui o fluxo, de menor ordem, no Tipo de Controle; o log informa quantos Controles ficaram concluídos sem essa Situação, porque o Tipo de Controle não tem nenhuma. Depois, o script exclui a chave estrangeira de `md_ri_tipo_reiteracao`. As tabelas de Solicitação, os dados e as demais chaves estrangeiras ficam no banco até a versão 3.2.0, que as exclui, e o módulo só apaga as linhas delas na exclusão de Demanda e de Controle sobre a Demanda (ADR-RI-005). Não exclua essas tabelas manualmente.
7. **Somente na atualização a partir da versão 2.x do Módulo**, logo após o script do item anterior e na mesma janela de manutenção, rodar o script de migração de dados "/sei/scripts/sei_script_migracao_dados_modulo_ri_3_0_0.php" em linha de comando no servidor do SEI. Ele converte os dados da versão anterior para a nova estrutura, e sem ele os cadastros já existentes não são exibidos corretamente. Ao final do log deverá ser informado "VALIDAÇÃO FINAL CONCLUÍDA COM SUCESSO". Em instalação nova, a migração não é necessária. Exemplo de comando de execução:

		/usr/bin/php -c /etc/php.ini /opt/sei/scripts/sei_script_migracao_dados_modulo_ri_3_0_0.php 2>&1 > migracao_dados_controle_demandas_sei.log

   - O script de migração só funciona depois do script do SEI do item anterior. Se alguma tabela da nova estrutura não existir, ele para sem gravar dados e informa a tabela que falta.
   - O script de migração pode ser executado novamente com segurança: cada fase calcula o que ainda falta migrar, e uma execução interrompida continua de onde parou.
   - O tempo de execução depende da quantidade de cadastros e da latência entre o servidor e o banco de dados. Execute o script no servidor do SEI, na mesma rede do banco, e não por túnel ou conexão remota.
   - As tabelas legadas de Critérios para Cadastro e de local (UF, Cidade e Localidade) são a origem da migração. O script do SEI só as exclui na versão 3.1.0, depois que a migração tiver rodado. Não exclua essas tabelas manualmente.
   - Depois da migração concluída com sucesso, rodar de novo o script do SEI do item 6. Ele conclui a versão 3.1.0 e exclui as tabelas legadas, e ao final do log deverá ser informado "FIM".
8. **IMPORTANTE**: Na execução dos scripts de banco do SIP e do SEI acima, ao final deve constar o termo "FIM", o "TEMPO TOTAL DE EXECUÇÃO" e a informação de que a instalação/atualização foi realizada com sucesso na base de dados correspondente (SEM ERROS). Do contrário, o script não foi executado até o final e algum dado não foi inserido/atualizado no respectivo banco de dados, devendo recuperar o backup do banco e repetir o procedimento.
   - Constando ao final da execução do script as informações indicadas, pode logar no SEI e SIP e verificar no menu **Infra > Parâmetros** dos dois sistemas se consta o parâmetro "VERSAO_MODULO_CONTROLE_DE_DEMANDAS" com o valor da última versão do módulo.
   - Na atualização a partir da versão 2.x, os scripts substituem o parâmetro antigo "VERSAO_MODULO_RELACIONAMENTO_INSTITUCIONAL" pelo novo e excluem o antigo automaticamente.
9. Em caso de erro durante a execução do script, verificar (lendo as mensagens de erro e no menu Infra > Log do SEI e do SIP) se a causa é algum problema na infraestrutura local ou ajustes indevidos na estrutura de banco do core do sistema. Neste caso, após a correção, deve recuperar o backup do banco pertinente e repetir o procedimento, especialmente a execução dos scripts de banco indicados acima.
10. Após a execução com sucesso, com um usuário com permissão de Administrador no SEI, seguir os passos dispostos no tópico "Orientações Negociais" mais abaixo.
	
## Orientações Negociais
1. Imediatamente após a instalação com sucesso, com usuário com permissão de "Administrador" do SEI, acessar os menus de administração do Módulo pelo seguinte caminho: Administração > Controle de Demandas.
   - Na atualização a partir da versão 2.x, revisar o Tipo de Controle de Demandas "Controle de demandas Externo", o Grupo de Parametrização "Parametrização Padrão para Exibição de Campos" e as Situações criados pelo script de migração de dados.
   - No cadastro do Tipo de Controle de Demandas, o campo "Ocultar botões na tela de Cadastro" define se o botão "Referências" aparece para o usuário interno na tela de Cadastro do Controle de Demandas. Marcado, o botão some da tela e a tela de Referências deixa de abrir para os cadastros desse Tipo.
2. O script de banco do SIP já cria todos os Recursos e Menus e os associam automaticamente ao Perfil "Básico" ou ao Perfil "Administrador", e cria o Perfil "Gestor de Controle de Demandas".
	- Caso tenha interesse em descentralizar a Administração do Módulo para a área responsável pelo Controle de Demandas no órgão (coordenação de respostas às Demandas Externas de outros órgãos ou instituições), vincule os usuários dessa área ao Perfil "Gestor de Controle de Demandas" e indique-os como gestores no Tipo de Controle de Demandas correspondente. O Gestor altera os Tipos de Controle de Demandas em que consta como gestor e as tabelas de apoio desses Tipos. Criar, excluir, desativar e reativar Tipos de Controle de Demandas continua exclusivo do Perfil "Administrador".
	- Independente da criação de outros Perfis, os recursos indicados para o Perfil "Básico" ou "Administrador" devem manter correspondência com os Perfis dos Usuários internos que utilizarão o Módulo e dos Usuários Administradores do Módulo.
	- Tão quanto ocorre com as atualizações do SEI, versões futuras deste Módulo continuarão a atualizar e criar Recursos e associá-los apenas aos Perfis "Básico" e "Administrador".
	- Todos os recursos do Módulo iniciam pelo sufix **"md_ri_"**.
3. Acesse o [Manual de Administração](https://docs.google.com/document/d/e/2PACX-1vT5UelbUpJbVYFVlk0KnU9Jfc_l2igsvkW_G4wEceDIf7rQMDzhVLPTF5vFZ5HivP1qqVLg4YuIdCev/pub) do módulo.
4. Acesse o [Manual do Usuário](https://docs.google.com/document/d/e/2PACX-1vRBe72KVSlCzoJP617O3-nwwp34kVoVL9zgk227s6e1_zZLno9obfLSIcUJPjxslDfn3e1kafNzqCCL/pub) do módulo.
5. **IMPORTANTE**:
    - Este Módulo tem por finalidade adicionar aos Processos afetos a Relacionamento Institucional (Demanda Externa, Acompanhamento Legislativo etc) telas para o Cadastro da Demanda, de seus Controles e de suas Respostas, agregando aos mencionados processos dados para controle das demandas institucionais dentro do SEI.
    - Para o adequado uso do Módulo o órgão já deve possuir organizado seu processo afeto a Relacionamento Institucional, com processo mapeado, competências bem definidas e procedimentos estabelecidos, especialmente por meio do envolvimento da área que coordene o assunto como um todo dentro do órgão.
    - A falta do entendimento da finalidade do Módulo e baixa maturidade sobre o tratamento de demandas de Relacionamento Institucional poderá comprometer a qualidade do seu uso, pois o processo relacionado é mais importante do que qualquer ferramenta que lhe dê suporte.
    - Destacamos a necessidade do órgão que pretender utilizar este Módulo possuir ferramenta de _dashboards_ e relatório (BI), para construção de painéis sobre os dados que os Usuários preencherão em cada processo sob o controle do Módulo, com vistas a ter dados consolidados e sobre pendências afetos ao uso do Módulo.

## Erros ou Sugestões
1. [Abrir Issue](https://github.com/anatelgovbr/mod-sei-relacionamento-institucional/issues) no repositório do GitHub do módulo se ocorrer erro na execução dos scripts de banco do módulo no SEI ou no SIP acima.
2. [Abrir Issue](https://github.com/anatelgovbr/mod-sei-relacionamento-institucional/issues) no repositório do GitHub do módulo se ocorrer erro na operação do módulo.
3. Na abertura da Issue utilizar o modelo **"1 - Reportar Erro"**.
