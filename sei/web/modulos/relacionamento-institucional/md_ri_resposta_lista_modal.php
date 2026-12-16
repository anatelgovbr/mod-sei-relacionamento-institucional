<?php

require_once dirname(__FILE__) . '/../../SEI.php';

try {
	session_start();
	SessaoSEI::getInstance()->validarLink();
	SessaoSEI::getInstance()->validarPermissao($_GET['acao']);
	PaginaSEI::getInstance()->setTipoPagina(InfraPagina::$TIPO_PAGINA_SIMPLES);

	$strTitulo = 'Respostas da Demanda';

	$arrComandos = [];
	$arrComandos[] = '<button type="button" accesskey="F" id="btnFechar" onclick="mdRiRespListaFechar();" class="infraButton"><span class="infraTeclaAtalho">F</span>echar</button>';
} catch (Exception $objException) {
	PaginaSEI::getInstance()->processarExcecao($objException);
}

PaginaSEI::getInstance()->montarDocType();
PaginaSEI::getInstance()->abrirHtml();
PaginaSEI::getInstance()->abrirHead();
PaginaSEI::getInstance()->montarMeta();
PaginaSEI::getInstance()->montarTitle(PaginaSEI::getInstance()->getStrNomeSistema() . ' - ' . $strTitulo);
PaginaSEI::getInstance()->montarStyle();
PaginaSEI::getInstance()->abrirStyle();
?>
#tbRespLista {
	width: 100%;
	table-layout: fixed;
}

#tbRespLista th, #tbRespLista td {
	vertical-align: middle;
	word-break: break-word;
	text-align: center;
}

#tbRespLista th:nth-child(3), #tbRespLista td:nth-child(3) {
	text-align: left;
}
<?php
PaginaSEI::getInstance()->fecharStyle();
PaginaSEI::getInstance()->montarJavaScript();
PaginaSEI::getInstance()->adicionarJavaScript('modulos/relacionamento-institucional/js/controle-demanda.js');
PaginaSEI::getInstance()->abrirJavaScript();
?>
	/**
	 * Janela que abriu o modal (tela do Cadastro)
	 *
	 * @returns {Window|null}
	 */
	function mdRiRespListaObterJanelaOrigem() {
		if (typeof infraObterJanelaOrigemModal === 'function') {
			return infraObterJanelaOrigemModal();
		}
		return window.opener || null;
	}

	/**
	 * Fecha o modal
	 */
	function mdRiRespListaFechar() {
		if (typeof infraFecharJanelaModal === 'function') {
			infraFecharJanelaModal();
			return;
		}
		window.close();
	}

	/**
	 * Monta a lista com as Respostas à Demanda do item, salvas ou ainda só na tela de origem
	 */
	function mdRiRespListaInit() {
		var objJanelaOrigem = mdRiRespListaObterJanelaOrigem();
		var strIdCtrl = '';
		var arrRespostas = [];
		var objCtrl = null;
		if (objJanelaOrigem && typeof objJanelaOrigem.mdRiRespostaObterCtrlListagem === 'function') {
			strIdCtrl = objJanelaOrigem.mdRiRespostaObterCtrlListagem();
			arrRespostas = objJanelaOrigem.mdRiRespostaListarPorCtrlDemanda(strIdCtrl);
			objCtrl = objJanelaOrigem.mdRiCtrlDemandaTemporarioGet(strIdCtrl);
		}

		document.getElementById('spnRespListaIdentificacao').innerText = objCtrl ? String(objCtrl.identificacao || '') : '';

		var tb = document.getElementById('tbRespLista');
		var tbody = tb.tBodies[0];
		for (var i = 0; i < arrRespostas.length; i++) {
			var it = arrRespostas[i];
			var tr = tbody.insertRow(-1);
			tr.insertCell(0).innerText = String(it.numeroSei || '');
			tr.insertCell(1).innerText = mdRiFormatarDataParaExibicao(String(it.dataDocumento || ''));
			tr.insertCell(2).innerText = String(it.tipoRespostaNome || '');
			tr.insertCell(3).innerText = String(it.dtaOperacao || '');
			tr.insertCell(4).innerText = String(it.siglaUsuario || '');
			tr.insertCell(5).innerText = String(it.siglaUnidade || '');
		}
		tb.style.display = arrRespostas.length > 0 ? '' : 'none';
		document.getElementById('divRespListaVazia').style.display = arrRespostas.length > 0 ? 'none' : '';

		document.getElementById('btnFechar').focus();
	}
<?php
PaginaSEI::getInstance()->fecharJavaScript();
PaginaSEI::getInstance()->fecharHead();
PaginaSEI::getInstance()->abrirBody($strTitulo, 'onload="mdRiRespListaInit();"');
?>

<form id="frmMdRiRespostaLista" method="post" action="#" onsubmit="return false;">
	<?php PaginaSEI::getInstance()->montarBarraComandosSuperior($arrComandos); ?>
	<?php PaginaSEI::getInstance()->abrirAreaDados(); ?>

		<div class="row mb-2">
			<div class="col-12">
				<label class="infraLabelOpcional">Identificação:</label>
				<span id="spnRespListaIdentificacao" class="infraLabelOpcional"></span>
			</div>
		</div>

		<div class="row">
			<div class="col-12">
				<table class="infraTable table" summary="Respostas da Demanda" id="tbRespLista" style="display:none">
					<thead>
					<tr>
						<th class="infraTh" width="16%">Documento</th>
						<th class="infraTh" width="14%">Data do Documento</th>
						<th class="infraTh" width="28%">Tipo de Resposta</th>
						<th class="infraTh" width="16%">Data da Operação</th>
						<th class="infraTh" width="13%">Usuário</th>
						<th class="infraTh" width="13%">Unidade</th>
					</tr>
					</thead>
					<tbody></tbody>
				</table>
				<div id="divRespListaVazia" class="infraLabelOpcional" style="display:none">Nenhuma resposta encontrada.</div>
			</div>
		</div>

	<?php PaginaSEI::getInstance()->fecharAreaDados(); ?>
</form>

<?php
PaginaSEI::getInstance()->fecharBody();
PaginaSEI::getInstance()->fecharHtml();
?>
