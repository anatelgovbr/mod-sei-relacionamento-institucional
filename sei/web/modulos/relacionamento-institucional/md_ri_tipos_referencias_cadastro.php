<?php

require_once dirname(__FILE__) . '/../../SEI.php';

session_start();
SessaoSEI::getInstance()->validarLink();
PaginaSEI::getInstance()->setTipoPagina(InfraPagina::$TIPO_PAGINA_SIMPLES);

$strAcao = isset($_GET['acao']) ? (string)$_GET['acao'] : '';
$bolSomenteLeitura = ($strAcao === 'md_ri_tipos_referencias_consultar');
// A acao nao e recurso do SIP: vale o recurso do Cadastro
SessaoSEI::getInstance()->validarPermissao($bolSomenteLeitura ? 'md_ri_cadastro_consultar' : 'md_ri_cadastro_cadastrar');

$idProcedimento = 0;
if (isset($_GET['id_procedimento']) && $_GET['id_procedimento'] !== '') {
	$idProcedimento = (int)$_GET['id_procedimento'];
} elseif (isset($_POST['hdnIdProcedimento']) && $_POST['hdnIdProcedimento'] !== '') {
	$idProcedimento = (int)$_POST['hdnIdProcedimento'];
} elseif (isset($_POST['hdnIdProcedimentoArvore']) && $_POST['hdnIdProcedimentoArvore'] !== '') {
	$idProcedimento = (int)$_POST['hdnIdProcedimentoArvore'];
}

$strUrlTiposReferenciasModal = SessaoSEI::getInstance()->assinarLink('controlador.php?acao=md_ri_tipos_referencias_modal');
$strUrlTiposReferenciasCtxSet = SessaoSEI::getInstance()->assinarLink('controlador_ajax.php?acao_ajax=md_ri_tipos_referencias_ctx_set');
$strUrlTiposReferenciasIncluir = SessaoSEI::getInstance()->assinarLink('controlador_ajax.php?acao_ajax=md_ri_tipos_referencias_incluir');
$strUrlTiposReferenciasAlterar = SessaoSEI::getInstance()->assinarLink('controlador_ajax.php?acao_ajax=md_ri_tipos_referencias_alterar');
$strUrlTiposReferenciasExcluir = SessaoSEI::getInstance()->assinarLink('controlador_ajax.php?acao_ajax=md_ri_tipos_referencias_excluir');

$strUrlCancelar = SessaoSEI::getInstance()->assinarLink('controlador.php?acao=arvore_visualizar&acao_origem=' . $strAcao . '&id_procedimento=' . $idProcedimento);
$strUrlRecarregarArvore = SessaoSEI::getInstance()->assinarLink(
	'controlador.php?acao=procedimento_visualizar&acao_origem=' . $strAcao . '&id_procedimento=' . $idProcedimento . '&montar_visualizacao=0'
);

$numIdMdRiCadastro = 0;
if (isset($_GET['id_md_ri_demanda_externa']) && $_GET['id_md_ri_demanda_externa'] !== '') {
	$numIdMdRiCadastro = (int)$_GET['id_md_ri_demanda_externa'];
} elseif (isset($_POST['hdnIdMdRiCadastro']) && $_POST['hdnIdMdRiCadastro'] !== '') {
	$numIdMdRiCadastro = (int)$_POST['hdnIdMdRiCadastro'];
}

$objDemandaExternaRN = new MdRiCadastroRN();
$objDemandaExternaDTO = $objDemandaExternaRN->resolverCadastroProcesso([
	'idProcedimento' => $idProcedimento,
	'idMdRiCadastro' => $numIdMdRiCadastro
]);

$idDemandaExterna = 0;
if ($objDemandaExternaDTO instanceof MdRiCadastroDTO) {
	$idDemandaExterna = (int)$objDemandaExternaDTO->getNumIdMdRiCadastro();
}

if ($idDemandaExterna <= 0) {
	throw new InfraException('Cadastro do Controle de Demandas nao encontrado para o processo informado');
}

$arrBotoesOcultos = MdRiTipoControleDemandaRN::getInstance()->obterBotoesOcultos((int)$objDemandaExternaDTO->getNumIdTipoControleDemanda());

if ($arrBotoesOcultos['referencias']) {
	throw new InfraException('A tela de Referências está oculta para o Tipo de Controle de Demandas deste cadastro.');
}

$strUrlCadastroDemandaExterna = SessaoSEI::getInstance()->assinarLink('controlador.php?acao=md_ri_cadastro_cadastrar&id_md_ri_demanda_externa=' . $idDemandaExterna . '&id_procedimento=' . $idProcedimento . '&acao_origem=' . $strAcao);

$arrComandos = [];

$arrComandos[] = '<button type="button" accesskey="S" id="btnSalvar" onclick="changeTela(\'D\')" class="infraButton md-ri-botao-comando"'.$strStyleBotoesComando.'>
								C<span class="infraTeclaAtalho">a</span>dastro
						</button>';

$arrComandos[] = '<button type="button" accesskey="C" id="btnCancelar" onclick="cancelar()" class="infraButton"><span class="infraTeclaAtalho">C</span>ancelar</button>';

$strTitulo = 'Controle de Demandas - Referencias';

$arrTiposReferenciasMap = [];
try {
	$objRelDTO = new MdRiRelCadastroTipoControleDTO();
	$objRelDTO->setNumIdMdRiCadastro($idDemandaExterna);
	$objRelDTO->retNumIdTipoControleRelacionamentoInstitucional();
	$objRelDTO->retStrNumero();
	$objRelDTO->retStrNomeTipoControle();
	$objRelDTO->setOrd('Numero', InfraDTO::$TIPO_ORDENACAO_ASC);
	$arrRel = (new MdRiRelCadastroTipoControleRN())->listar($objRelDTO);

	if (is_array($arrRel)) {
		$intIdx = 1;
		foreach ($arrRel as $objRel) {
			if (!($objRel instanceof MdRiRelCadastroTipoControleDTO)) {
				continue;
			}
			$numIdTipoControle = (int)$objRel->getNumIdTipoControleRelacionamentoInstitucional();
			$strNumero = $objRel->isSetStrNumero() ? trim((string)$objRel->getStrNumero()) : '';
			$strNomeTipo = $objRel->isSetStrNomeTipoControle() ? trim((string)$objRel->getStrNomeTipoControle()) : '';
			if ($numIdTipoControle <= 0 || $strNumero === '') {
				continue;
			}

			$strChave = 'row_' . $intIdx;
			$intIdx++;

			$arrTiposReferenciasMap[$strChave] = [
				'numero' => utf8_encode($strNumero),
				'idTipoControle' => $numIdTipoControle,
				'tipoControleNome' => utf8_encode($strNomeTipo),
			];
		}
	}
} catch (Exception $eInit) {
	$arrTiposReferenciasMap = [];
}

$strTiposReferenciasJson = json_encode(['tipos_referencias' => (object)$arrTiposReferenciasMap]);

PaginaSEI::getInstance()->montarDocType();
PaginaSEI::getInstance()->abrirHtml();
PaginaSEI::getInstance()->abrirHead();
PaginaSEI::getInstance()->montarMeta();
PaginaSEI::getInstance()->montarTitle(PaginaSEI::getInstance()->getStrNomeSistema() . ' - ' . $strTitulo);
PaginaSEI::getInstance()->montarStyle();
PaginaSEI::getInstance()->abrirStyle();
?>
.row div{ padding-top: 2px}
<?php
PaginaSEI::getInstance()->fecharStyle();
PaginaSEI::getInstance()->montarJavaScript();
PaginaSEI::getInstance()->adicionarJavaScript('modulos/relacionamento-institucional/js/controle-demanda.js');
PaginaSEI::getInstance()->fecharHead();
PaginaSEI::getInstance()->abrirBody($strTitulo, 'onload="mdRiTiposRefTelaInit();"');
?>

<form id="frmTiposReferenciasCadastro" method="post" action="<?= PaginaSEI::getInstance()->formatarXHTML(SessaoSEI::getInstance()->assinarLink('controlador.php?acao=' . $strAcao . '&acao_origem=' . $strAcao)) ?>">
	<?php PaginaSEI::getInstance()->montarBarraComandosSuperior($arrComandos); ?>
	<?php PaginaSEI::getInstance()->abrirAreaDados(); ?>

	<div class="clear">&nbsp;</div>
	<div class="bloco" style="width: 280px;"></div>
	<div class="clear">&nbsp;</div>

	<div class="row linha">
		<div class="col-12">
			<fieldset id="fldTiposReferencias" class="infraFieldset form-control">
				<legend class="infraLegend">&nbsp;Referencias&nbsp;</legend>
				<?php if (!$bolSomenteLeitura) { ?>
				<div class="row mb-2">
					<div class="col-12 text-end">
						<button type="button" accesskey="A" id="btnAdicionarTipoReferencia" onclick="mdRiTiposRefAbrirModalInclusao();" class="infraButton">
							<span class="infraTeclaAtalho">A</span>dicionar nova referencia
						</button>
					</div>
				</div>
				<?php } ?>
				<div class="row">
					<div class="col-12">
						<table class="infraTable table" summary="Referencias" id="tbTiposReferencias" style="display:none">
							<thead>
							<tr>
								<th class="infraTh" width="30%">Numero</th>
								<th class="infraTh" width="55%">Tipo de Referencia</th>
								<th class="infraTh" width="15%" style="white-space:nowrap">Acoes</th>
							</tr>
							</thead>
							<tbody></tbody>
						</table>
					</div>
				</div>
			</fieldset>
		</div>
	</div>

	<input type="hidden" id="hdnSomenteLeitura" value="<?= $bolSomenteLeitura ? 'S' : 'N' ?>" />
	<input type="hidden" id="hdnIdMdRiCadastro" name="hdnIdMdRiCadastro" value="<?= (int)$idDemandaExterna ?>" />
	<input type="hidden" id="hdnIdProcedimento" name="hdnIdProcedimento" value="<?= (int)$idProcedimento ?>" />
	<input type="hidden" id="hdnTiposReferenciasJson" name="hdnTiposReferenciasJson" value="<?= PaginaSEI::tratarHTML((string)$strTiposReferenciasJson) ?>" />
	<input type="hidden" id="hdnUrlTiposReferenciasModal" value="<?= PaginaSEI::tratarHTML((string)$strUrlTiposReferenciasModal) ?>" />
	<input type="hidden" id="hdnUrlTiposReferenciasCtxSet" value="<?= PaginaSEI::tratarHTML((string)$strUrlTiposReferenciasCtxSet) ?>" />
	<input type="hidden" id="hdnUrlTiposReferenciasIncluir" value="<?= PaginaSEI::tratarHTML((string)$strUrlTiposReferenciasIncluir) ?>" />
	<input type="hidden" id="hdnUrlTiposReferenciasAlterar" value="<?= PaginaSEI::tratarHTML((string)$strUrlTiposReferenciasAlterar) ?>" />
	<input type="hidden" id="hdnUrlTiposReferenciasExcluir" value="<?= PaginaSEI::tratarHTML((string)$strUrlTiposReferenciasExcluir) ?>" />
	<input type="hidden" id="hdnLinkCadastro" value="<?= PaginaSEI::tratarHTML((string)$strUrlCadastroDemandaExterna) ?>" />
	<input type="hidden" id="hdnUrlCancelar" value="<?= PaginaSEI::tratarHTML((string)$strUrlCancelar) ?>" />
	<input type="hidden" id="hdnIdDocumentoArvore" name="hdnIdDocumentoArvore" value="<?= isset($_GET['id_documento']) ? (int)$_GET['id_documento'] : (isset($_POST['hdnIdDocumentoArvore']) ? (int)$_POST['hdnIdDocumentoArvore'] : 0) ?>" />
	<input type="hidden" id="hdnIdProcedimentoArvore" name="hdnIdProcedimentoArvore" value="<?= isset($_GET['id_procedimento']) ? (int)$_GET['id_procedimento'] : (isset($_POST['hdnIdProcedimentoArvore']) ? (int)$_POST['hdnIdProcedimentoArvore'] : 0) ?>" />
	<input type="hidden" id="hdnRecarregarArvore" value="N" />
	<input type="hidden" id="hdnUrlRecarregarArvore" value="<?= PaginaSEI::tratarHTML((string)$strUrlRecarregarArvore) ?>" />

	<?php PaginaSEI::getInstance()->fecharAreaDados(); ?>
</form>

<?php
PaginaSEI::getInstance()->fecharBody();
PaginaSEI::getInstance()->fecharHtml();
require_once 'md_ri_tipos_referencias_cadastro_modal_js.php';
?>

