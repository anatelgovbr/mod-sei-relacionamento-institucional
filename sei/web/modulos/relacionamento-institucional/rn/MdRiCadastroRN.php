<?php
require_once dirname(__FILE__) . '/../../../SEI.php';

class MdRiCadastroRN extends InfraRN
{

	public function __construct()
	{
		parent::__construct();
	}

	protected function inicializarObjInfraIBanco()
	{
		return BancoSEI::getInstance();
	}

	public static function getInstance(): self
	{
		return new MdRiCadastroRN();
	}

	private $arrCacheRegrasGrupoParam = [];
	private $arrCacheTipoContatoDemandantePermitidos = [];
	private $arrCacheValidacoesDemandante = [];

	private function getArrCodigosValidacaoDemandante(int $numIdGrupoParam): array
	{
		if ($numIdGrupoParam <= 0) {
			return [];
		}

		if (array_key_exists($numIdGrupoParam, $this->arrCacheValidacoesDemandante)) {
			return $this->arrCacheValidacoesDemandante[$numIdGrupoParam];
		}

		$objRegraDTO = new MdRiGrupoParamRegraDTO();
		$objRegraDTO->retNumIdMdRiGrupoParamRegra();
		$objRegraDTO->retStrNomeCampoSei();
		$objRegraDTO->retStrSinExibir();
		$objRegraDTO->setNumIdMdRiGrupoParametrizacao($numIdGrupoParam);
		$objRegraDTO->setStrNomeCampoSei(MdRiGrupoParamRegraDTO::CAMPO_TIPO_CONT_DEMANDANTE);
		$objRegraDTO->retArrObjMdRiRelGrupoParamRegraValidacaoDTO();

		$objRegra = MdRiGrupoParamRegraRN::getInstance()->consultar($objRegraDTO);
		if (is_null($objRegra)) {
			$this->arrCacheValidacoesDemandante[$numIdGrupoParam] = [];
			return [];
		}
		if ((string)$objRegra->getStrSinExibir() !== 'S') {
			$this->arrCacheValidacoesDemandante[$numIdGrupoParam] = [];
			return [];
		}

		$arrCodigos = [];
		$arrRel = $objRegra->getArrObjMdRiRelGrupoParamRegraValidacaoDTO();
		if (is_array($arrRel)) {
			foreach ($arrRel as $objRel) {
				if ($objRel instanceof MdRiRelGrupoParamRegraValidacaoDTO) {
					$strCodigo = (string)$objRel->getStrCodigoValidacao();
					if ($strCodigo !== '') {
						$arrCodigos[] = $strCodigo;
					}
				}
			}
		}

		$arrCodigos = array_values(array_unique($arrCodigos));
		$this->arrCacheValidacoesDemandante[$numIdGrupoParam] = $arrCodigos;
		return $arrCodigos;
	}

	private function getArrIdsTipoContatoDemandantePermitidos(int $numIdGrupoParam): array
	{
		if ($numIdGrupoParam <= 0) {
			return [];
		}

		if (array_key_exists($numIdGrupoParam, $this->arrCacheTipoContatoDemandantePermitidos)) {
			return $this->arrCacheTipoContatoDemandantePermitidos[$numIdGrupoParam];
		}

		$objRegraDTO = new MdRiGrupoParamRegraDTO();
		$objRegraDTO->retNumIdMdRiGrupoParamRegra();
		$objRegraDTO->retStrNomeCampoSei();
		$objRegraDTO->setNumIdMdRiGrupoParametrizacao($numIdGrupoParam);
		$objRegraDTO->setStrNomeCampoSei(MdRiGrupoParamRegraDTO::CAMPO_TIPO_CONT_DEMANDANTE);
		$objRegraDTO->retArrObjMdRiRelGrupoParamTipoContatoDemandanteDTO();

		$objRegra = MdRiGrupoParamRegraRN::getInstance()->consultar($objRegraDTO);
		if (is_null($objRegra)) {
			$this->arrCacheTipoContatoDemandantePermitidos[$numIdGrupoParam] = [];
			return [];
		}

		$arrIds = [];
		$arrRel = $objRegra->getArrObjMdRiRelGrupoParamTipoContatoDemandanteDTO();
		if (is_array($arrRel)) {
			foreach ($arrRel as $objRel) {
				if ($objRel instanceof MdRiRelGrupoParamTipoContatoDemandanteDTO) {
					$numIdTipoContato = (int)$objRel->getNumIdTipoContato();
					if ($numIdTipoContato > 0) {
						$arrIds[] = $numIdTipoContato;
					}
				}
			}
		}

		$arrIds = array_values(array_unique($arrIds));
		$this->arrCacheTipoContatoDemandantePermitidos[$numIdGrupoParam] = $arrIds;
		return $arrIds;
	}

	private function consultarRegraGrupoParam($numIdGrupoParam, $strCampo)
	{
		$numIdGrupoParam = (int)$numIdGrupoParam;
		$strCampo = (string)$strCampo;

		if ($numIdGrupoParam <= 0 || InfraString::isBolVazia($strCampo)) {
			return null;
		}

		if (!isset($this->arrCacheRegrasGrupoParam[$numIdGrupoParam])) {
			$this->arrCacheRegrasGrupoParam[$numIdGrupoParam] = [];
		}

		if (array_key_exists($strCampo, $this->arrCacheRegrasGrupoParam[$numIdGrupoParam])) {
			return $this->arrCacheRegrasGrupoParam[$numIdGrupoParam][$strCampo];
		}

		$objRegraDTO = new MdRiGrupoParamRegraDTO();
		$objRegraDTO->retStrNomeCampoSei();
		$objRegraDTO->retStrSinExibir();
		$objRegraDTO->retStrSinObrigatorio();
		$objRegraDTO->setNumIdMdRiGrupoParametrizacao($numIdGrupoParam);
		$objRegraDTO->setStrNomeCampoSei($strCampo);

		$objRegraRN = MdRiGrupoParamRegraRN::getInstance();
		$objRet = $objRegraRN->consultar($objRegraDTO);

		$this->arrCacheRegrasGrupoParam[$numIdGrupoParam][$strCampo] = $objRet;
		return $objRet;
	}

	private function campoObrigatorioConformeGrupoParam(MdRiCadastroDTO $objDTO, $strCampo)
	{
		$numIdGrupoParam = 0;
		if ($objDTO->isSetNumIdGrupoParam()) {
			$numIdGrupoParam = (int)$objDTO->getNumIdGrupoParam();
		}

		// Sem grupo parametrizado: mantem comportamento antigo (campos obrigatorios)
		if ($numIdGrupoParam <= 0) {
			return true;
		}

		$objRegra = $this->consultarRegraGrupoParam($numIdGrupoParam, $strCampo);
		if (is_null($objRegra)) {
			// Sem regra: por padrão não obriga
			return false;
		}

		return $objRegra->getStrSinExibir() === 'S' && $objRegra->getStrSinObrigatorio() === 'S';
	}

	protected function listarConectado(MdRiCadastroDTO $objDTO)
	{
		try {
			$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());
			return $objBD->listar($objDTO);

		} catch (Exception $objException) {
			throw new InfraException('Erro ao listar Demanda Externa', $objException);
		}
	}

	protected function consultarConectado(MdRiCadastroDTO $objDTO)
	{
		try {
			$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());
			return $objBD->consultar($objDTO);

		} catch (Exception $objException) {
			throw new InfraException('Erro ao consultar Demanda Externa', $objException);
		}
	}

	/**
	 * Resolve o cadastro de Controle de Demandas de um processo
	 *
	 * @param array $arrParametros ['idProcedimento' => int, 'idMdRiCadastro' => int]
	 * @return MdRiCadastroDTO|null
	 */
	protected function resolverCadastroProcessoConectado(array $arrParametros): ?MdRiCadastroDTO
	{
		$numIdProcedimento = isset($arrParametros['idProcedimento']) ? (int)$arrParametros['idProcedimento'] : 0;
		$numIdMdRiCadastro = isset($arrParametros['idMdRiCadastro']) ? (int)$arrParametros['idMdRiCadastro'] : 0;

		if ($numIdProcedimento <= 0) {
			return null;
		}

		$objDTO = new MdRiCadastroDTO();
		$objDTO->retNumIdMdRiCadastro();
		$objDTO->retDblIdProcedimento();
		$objDTO->retNumIdGrupoParam();
		$objDTO->retNumIdTipoControleDemanda();
		$objDTO->setDblIdProcedimento($numIdProcedimento);

		if ($numIdMdRiCadastro > 0) {
			$objDTO->setNumIdMdRiCadastro($numIdMdRiCadastro);
		}

		$arrObjCadastroDTO = $this->listarConectado($objDTO);

		if (!is_array($arrObjCadastroDTO) || count($arrObjCadastroDTO) === 0) {
			return null;
		}

		if (count($arrObjCadastroDTO) > 1) {
			throw new InfraException('O processo possui mais de um Controle de Demandas. Abra o controle desejado pela listagem de Controles de Demandas do processo.');
		}

		return $arrObjCadastroDTO[0];
	}

	protected function cadastrarControlado(MdRiCadastroDTO $objDTO)
	{
		try {
			SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_cadastrar', __METHOD__, $objDTO);
			$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());

			// Regras de Negocio
			$objInfraException = new InfraException();
			$this->_validarEstado($objDTO, $objInfraException);
			$this->_validarCidade($objDTO, $objInfraException);
			$this->_validarLocal($objDTO, $objInfraException);
			$this->_validarEntidade($objDTO, $objInfraException);
			$this->_validarServico($objDTO, $objInfraException);
			$this->_validarClassificacao($objDTO, $objInfraException);
			$this->_validarUnidade($objDTO, $objInfraException);
			$this->_validarTipoContatoDemandantePermitido($objDTO, $objInfraException);
			$this->_validarDadosDemandante($objDTO, $objInfraException);
			$this->_validarUnicidadeTipoControle($objDTO, $objInfraException);

			// validação dupla no tamanho de caracteres do campo informações complementares
			$this->_validarInformacoesComplementares($objDTO, $objInfraException);

			$objInfraException->lancarValidacoes();

			$objDTO = $objBD->cadastrar($objDTO);
			$this->_cadastrarRelacionamentos($objDTO);

			return $objDTO;

		} catch (Exception $objException) {
			throw new InfraException('Erro ao cadastrar Demanda Externa', $objException);
		}
	}

	private function _cadastrarRelacionamentos(MdRiCadastroDTO $objDTO): void
	{
		$numIdCadastro = (int)$objDTO->getNumIdMdRiCadastro();

		// Lista de documentos vinculados a demanda (N:N)
		$arrDocumentos = $objDTO->isSetArrMdRiRelCadastroDocumentoDTO() ? $objDTO->getArrMdRiRelCadastroDocumentoDTO() : null;

		// Novo modelo: tabela unica md_ri_rel_cad_local (UF + Cidade + Local)
		$arrLocal = $objDTO->isSetArrMdRiRelCadastroLocalDTO() ? $objDTO->getArrMdRiRelCadastroLocalDTO() : null;

		// Lista de tipos de contato (entidades reclamadas)
		$arrContato = $objDTO->isSetArrMdRiRelCadastroContatoDTO() ? $objDTO->getArrMdRiRelCadastroContatoDTO() : null;

		// Lista de servicos
		$arrServicos = $objDTO->isSetArrMdRiRelCadastroServicoDTO() ? $objDTO->getArrMdRiRelCadastroServicoDTO() : null;

		// Lista de classificacao
		$arrClassificacao = $objDTO->isSetArrMdRiRelCadastroClassificacaoTemaDTO() ? $objDTO->getArrMdRiRelCadastroClassificacaoTemaDTO() : null;

		// Lista de unidades responsaveis
		$arrUnidades = $objDTO->isSetArrMdRiRelCadastroUnidadeDTO() ? $objDTO->getArrMdRiRelCadastroUnidadeDTO() : null;

		// Grid de tipos de controle
		$arrTipoControle = $objDTO->isSetArrMdRiRelCadastroTipoControleDTO() ? $objDTO->getArrMdRiRelCadastroTipoControleDTO() : null;

		// Grid de tipo de processo
		$arrTipoProcesso = $objDTO->isSetArrMdRiRelCadastroTipoProcessoDTO() ? $objDTO->getArrMdRiRelCadastroTipoProcessoDTO() : null;

		// Documentos vinculados a demanda (dedup por id_documento)
		if (is_array($arrDocumentos) && count($arrDocumentos) > 0) {
			$objRelCadastroDocumentoRN = new MdRiRelCadastroDocumentoRN();
			$arrIdDocGravados = [];
			foreach ($arrDocumentos as $objItemDocumento) {
				$numIdDocumento = (int)$objItemDocumento->getDblIdDocumento();
				if ($numIdDocumento <= 0 || in_array($numIdDocumento, $arrIdDocGravados, true)) {
					continue;
				}
				$objRelCadastroDocumentoDTO = new MdRiRelCadastroDocumentoDTO();
				$objRelCadastroDocumentoDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroDocumentoDTO->setDblIdDocumento($numIdDocumento);
				$objRelCadastroDocumentoRN->cadastrar($objRelCadastroDocumentoDTO);
				$arrIdDocGravados[] = $numIdDocumento;
			}
		}

		// Novo modelo: grid unificado (UF/Cidade/Local)
		if (is_array($arrLocal) && count($arrLocal) > 0) {
			$objRelCadastroLocalRN = new MdRiRelCadastroLocalRN();
			foreach ($arrLocal as $objItemLocal) {
				$objRelCadastroLocalDTO = new MdRiRelCadastroLocalDTO();
				$objRelCadastroLocalDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroLocalDTO->setNumIdUf($objItemLocal->getNumIdUf());
				if ($objItemLocal->isSetNumIdCidade() && (int)$objItemLocal->getNumIdCidade() > 0) {
					$objRelCadastroLocalDTO->setNumIdCidade($objItemLocal->getNumIdCidade());
				}
				if ($objItemLocal->isSetStrLocal() && trim((string)$objItemLocal->getStrLocal()) !== '') {
					$objRelCadastroLocalDTO->setStrLocal($objItemLocal->getStrLocal());
				}
				$objRelCadastroLocalRN->cadastrar($objRelCadastroLocalDTO);
			}
		}

		// selCompEntidade
		if (is_array($arrContato) && count($arrContato) > 0) {
			$objRelCadastroContatoRN = new MdRiRelCadastroContatoRN();
			foreach ($arrContato as $objItemContato) {
				$objRelCadastroContatoDTO = new MdRiRelCadastroContatoDTO();
				$objRelCadastroContatoDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroContatoDTO->setNumIdContato($objItemContato->getNumIdContato());
				$objRelCadastroContatoRN->cadastrar($objRelCadastroContatoDTO);
			}
		}

		// selCompServico
		if (is_array($arrServicos) && count($arrServicos) > 0) {
			$objRelCadastroServicoRN = new MdRiRelCadastroServicoRN();
			foreach ($arrServicos as $objItemServico) {
				$objRelCadastroServicoDTO = new MdRiRelCadastroServicoDTO();
				$objRelCadastroServicoDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroServicoDTO->setNumIdServicoRI($objItemServico->getNumIdServicoRI());
				$objRelCadastroServicoRN->cadastrar($objRelCadastroServicoDTO);
			}
		}

		// selCompClassificacaoTema
		if (is_array($arrClassificacao) && count($arrClassificacao) > 0) {
			$objRelCadastroClassificacaoTemaRN = new MdRiRelCadastroClassificacaoTemaRN();
			foreach ($arrClassificacao as $objItemClassificacao) {
				$objRelCadastroClassificacaoTemaDTO = new MdRiRelCadastroClassificacaoTemaDTO();
				$objRelCadastroClassificacaoTemaDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroClassificacaoTemaDTO->setNumIdClassificacaoTema($objItemClassificacao->getNumIdClassificacaoTema());
				$objRelCadastroClassificacaoTemaDTO->setNumIdSubtema($objItemClassificacao->getNumIdSubtema());
				$objRelCadastroClassificacaoTemaRN->cadastrar($objRelCadastroClassificacaoTemaDTO);
			}
		}

		// selCompUnidade
		if (is_array($arrUnidades) && count($arrUnidades) > 0) {
			$objRelCadastroUnidadeRN = new MdRiRelCadastroUnidadeRN();
			foreach ($arrUnidades as $objItemUnidade) {
				$objRelCadastroUnidadeDTO = new MdRiRelCadastroUnidadeDTO();
				$objRelCadastroUnidadeDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroUnidadeDTO->setNumIdUnidade($objItemUnidade->getNumIdUnidade());
				$objRelCadastroUnidadeRN->cadastrar($objRelCadastroUnidadeDTO);
			}
		}

		if (is_array($arrTipoControle) && count($arrTipoControle) > 0) {
			$objRelCadastroTipoControleRN = new MdRiRelCadastroTipoControleRN();
			foreach ($arrTipoControle as $objItemTipoControle) {
				$objRelCadastroTipoControleDTO = new MdRiRelCadastroTipoControleDTO();
				$objRelCadastroTipoControleDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroTipoControleDTO->setNumIdTipoControleRelacionamentoInstitucional($objItemTipoControle->getNumIdTipoControleRelacionamentoInstitucional());
				$objRelCadastroTipoControleDTO->setStrNumero($objItemTipoControle->getStrNumero());
				$objRelCadastroTipoControleRN->cadastrar($objRelCadastroTipoControleDTO);
			}
		}

		if (is_array($arrTipoProcesso) && count($arrTipoProcesso) > 0) {
			$objRelCadastroTipoProcessoRN = new MdRiRelCadastroTipoProcessoRN();
			foreach ($arrTipoProcesso as $objItemTipoProcesso) {
				$objRelCadastroTipoProcessoDTO = new MdRiRelCadastroTipoProcessoDTO();
				$objRelCadastroTipoProcessoDTO->setNumIdMdRiCadastro($numIdCadastro);
				$objRelCadastroTipoProcessoDTO->setNumIdTipoProcessoRelacionamentoInstitucional($objItemTipoProcesso->getNumIdTipoProcessoRelacionamentoInstitucional());
				$objRelCadastroTipoProcessoDTO->setStrNumero($objItemTipoProcesso->getStrNumero());
				$objRelCadastroTipoProcessoRN->cadastrar($objRelCadastroTipoProcessoDTO);
			}
		}
	}

	private function _validarEstado(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if (!$this->campoObrigatorioConformeGrupoParam($objDTO, MdRiGrupoParamRegraDTO::CAMPO_UF)) {
			return;
		}

		$arrLocal = $this->_getArrLocal($objDTO);
		if (is_null($arrLocal) || (is_array($arrLocal) && count($arrLocal) == 0)) {
			$objInfraException->adicionarValidacao('Unidade Federativa (UF) não informada');
			return;
		}

		$bolTemUf = false;
		foreach ($arrLocal as $objLocal) {
			if ($objLocal instanceof MdRiRelCadastroLocalDTO && $objLocal->isSetNumIdUf() && (int)$objLocal->getNumIdUf() > 0) {
				$bolTemUf = true;
				break;
			}
		}
		if (!$bolTemUf) {
			$objInfraException->adicionarValidacao('Unidade Federativa (UF) não informada');
		}
	}

	private function _validarCidade(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if (!$this->campoObrigatorioConformeGrupoParam($objDTO, MdRiGrupoParamRegraDTO::CAMPO_CIDADE)) {
			return;
		}

		$arrLocal = $this->_getArrLocal($objDTO);
		$bolTemCidade = false;
		if (is_array($arrLocal)) {
			foreach ($arrLocal as $objLocal) {
				if ($objLocal instanceof MdRiRelCadastroLocalDTO && $objLocal->isSetNumIdCidade() && (int)$objLocal->getNumIdCidade() > 0) {
					$bolTemCidade = true;
					break;
				}
			}
		}
		if (!$bolTemCidade) {
			$objInfraException->adicionarValidacao('Cidade não informada');
		}
	}

	private function _validarLocal(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if (!$this->campoObrigatorioConformeGrupoParam($objDTO, MdRiGrupoParamRegraDTO::CAMPO_LOCALIDADE)) {
			return;
		}

		$arrLocal = $this->_getArrLocal($objDTO);
		$bolTemLocal = false;
		if (is_array($arrLocal)) {
			foreach ($arrLocal as $objLocal) {
				if ($objLocal instanceof MdRiRelCadastroLocalDTO && $objLocal->isSetStrLocal() && trim((string)$objLocal->getStrLocal()) != '') {
					$bolTemLocal = true;
					break;
				}
			}
		}
		if (!$bolTemLocal) {
			$objInfraException->adicionarValidacao('Local não informado');
		}
	}

	private function _getArrLocal(MdRiCadastroDTO $objDTO)
	{
		if ($objDTO->isSetArrMdRiRelCadastroLocalDTO()) {
			return $objDTO->getArrMdRiRelCadastroLocalDTO();
		}
		return null;
	}

	private function _validarEntidade(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if (!$this->campoObrigatorioConformeGrupoParam($objDTO, MdRiGrupoParamRegraDTO::CAMPO_ENTIDADES_REL)) {
			return;
		}

		// Novo modelo: entidades reclamadas por Tipo de Contato
		$arrContato = null;
		if ($objDTO->isSetArrMdRiRelCadastroContatoDTO()) {
			$arrContato = $objDTO->getArrMdRiRelCadastroContatoDTO();
		}

		$bolVazioTipoContato = is_null($arrContato) || (is_array($arrContato) && count($arrContato) == 0);

		if ($bolVazioTipoContato) {
			$objInfraException->adicionarValidacao('Entidades não informadas');
		}
	}

	private function _validarServico(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if (!$this->campoObrigatorioConformeGrupoParam($objDTO, MdRiGrupoParamRegraDTO::CAMPO_SERVICOS)) {
			return;
		}

		if (is_null($objDTO->getArrMdRiRelCadastroServicoDTO()) ||
			(is_array($objDTO->getArrMdRiRelCadastroServicoDTO()) &&
				count($objDTO->getArrMdRiRelCadastroServicoDTO()) == 0)) {
			$objInfraException->adicionarValidacao('Serviços não informados');
		}
	}

	private function _validarClassificacao(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if (!$objDTO->isSetArrMdRiRelCadastroClassificacaoTemaDTO() ||
			is_null($objDTO->getArrMdRiRelCadastroClassificacaoTemaDTO()) ||
			(is_array($objDTO->getArrMdRiRelCadastroClassificacaoTemaDTO()) &&
				count($objDTO->getArrMdRiRelCadastroClassificacaoTemaDTO()) == 0)) {
			$objInfraException->adicionarValidacao('Classificação por Temas não informada');
		}
	}

	private function _validarUnidade(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if (!$objDTO->isSetStrSinPossuiCtrlDemanda() || $objDTO->getStrSinPossuiCtrlDemanda() != 'S') {
			return;
		}

		if (!$objDTO->isSetArrMdRiRelCadastroUnidadeDTO() ||
			is_null($objDTO->getArrMdRiRelCadastroUnidadeDTO()) ||
			(is_array($objDTO->getArrMdRiRelCadastroUnidadeDTO()) &&
				count($objDTO->getArrMdRiRelCadastroUnidadeDTO()) == 0)) {
			$objInfraException->adicionarValidacao('Unidades Responsáveis não informadas');
		}
	}

	private function _validarInformacoesComplementares(MdRiCadastroDTO $objDTO, InfraException $objInfraException)
	{
		if ( !InfraString::isBolVazia($objDTO->getStrInformacoesComplementares()) && strlen($objDTO->getStrInformacoesComplementares()) > 1000) {
			$objInfraException->adicionarValidacao('Informações complementares possui tamanho superior a 1000 caracteres');
		}

	}

	/**
	 * Confere ao salvar o Tipo de Contato de todos os Demandantes do grid, Remetentes dos documentos externos e
	 * Interessados dos documentos internos, contra os Tipos de Contato permitidos no Grupo de Parametrização.
	 * Só documento externo sem Remetente gera a mensagem de Demandante não identificado.
	 *
	 * @param MdRiCadastroDTO $objDTO
	 * @param InfraException $objInfraException
	 * @return void
	 */
	private function _validarTipoContatoDemandantePermitido(MdRiCadastroDTO $objDTO, InfraException $objInfraException): void
	{
		$numIdGrupoParam = $objDTO->isSetNumIdGrupoParam() ? (int)$objDTO->getNumIdGrupoParam() : 0;
		if ($numIdGrupoParam <= 0) {
			return;
		}

		$arrIdsPermitidos = $this->getArrIdsTipoContatoDemandantePermitidos($numIdGrupoParam);
		if (!is_array($arrIdsPermitidos) || count($arrIdsPermitidos) === 0) {
			return;
		}

		$arrDemandantesPorDocumento = $this->_listarDemandantesPorDocumento($this->_listarIdDocumentosDemanda($objDTO));
		$arrDemandantesExternos = array_filter($arrDemandantesPorDocumento, static fn(array $arrDocumento) => $arrDocumento['bolExterno']);
		if (in_array([], array_column($arrDemandantesExternos, 'arrIdContato'), true)) {
			$objInfraException->adicionarValidacao('Demandante (Remetente do Documento Externo) não identificado');
		}

		$arrIdContato = $this->_unirIdContatoDemandantes($arrDemandantesPorDocumento);
		if (count($arrIdContato) === 0) {
			return;
		}

		$objContatoDTO = new ContatoDTO();
		$objContatoDTO->retNumIdContato();
		$objContatoDTO->retNumIdTipoContato();
		$objContatoDTO->retStrNome();
		$objContatoDTO->setNumIdContato($arrIdContato, InfraDTO::$OPER_IN);
		$objContatoDTO->setOrdStrNome(InfraDTO::$TIPO_ORDENACAO_ASC);
		$arrObjContatoDTO = (new ContatoRN())->listarRN0325($objContatoDTO);

		if (count($arrObjContatoDTO) < count($arrIdContato)) {
			$objInfraException->adicionarValidacao('Demandante não encontrado');
		}

		foreach ($arrObjContatoDTO as $objContatoDemandanteDTO) {
			$numIdTipoContatoDemandante = (int)$objContatoDemandanteDTO->getNumIdTipoContato();
			$strDemandante = 'Demandante "' . $objContatoDemandanteDTO->getStrNome() . '"';
			if ($numIdTipoContatoDemandante <= 0) {
				$objInfraException->adicionarValidacao($strDemandante . ' sem Tipo de Contato');
				continue;
			}

			if (!in_array($numIdTipoContatoDemandante, $arrIdsPermitidos, true)) {
				$objInfraException->adicionarValidacao($strDemandante . ' com Tipo de Contato não permitido para o Grupo de Parametrização selecionado');
			}
		}
	}

	/**
	 * Confere ao salvar os Demandantes de todos os documentos da Demanda contra as validações do Grupo de Parametrização.
	 * Os Demandantes são os mesmos do grid da tela: Remetentes dos documentos externos e Interessados dos documentos internos.
	 *
	 * @param MdRiCadastroDTO $objDTO
	 * @param InfraException $objInfraException
	 * @return void
	 */
	private function _validarDadosDemandante(MdRiCadastroDTO $objDTO, InfraException $objInfraException): void
	{
		$numIdGrupoParam = $objDTO->isSetNumIdGrupoParam() ? (int)$objDTO->getNumIdGrupoParam() : 0;
		$arrIdDocumento = $this->_listarIdDocumentosDemanda($objDTO);
		if ($numIdGrupoParam <= 0 || count($arrIdDocumento) === 0) {
			return;
		}

		$arrCodigosValidacao = $this->getArrCodigosValidacaoDemandante($numIdGrupoParam);
		if (count($arrCodigosValidacao) === 0) {
			return;
		}

		$arrIdContato = $this->_unirIdContatoDemandantes($this->_listarDemandantesPorDocumento($arrIdDocumento));
		if (count($arrIdContato) === 0) {
			return;
		}

		foreach ($this->montarMensagensDemandantes($arrIdContato, $arrCodigosValidacao, []) as $strMensagem) {
			$objInfraException->adicionarValidacao($strMensagem);
		}
	}

	/**
	 * Documentos da Demanda: o principal, da coluna legada, e os da grid de documentos, sem repetir.
	 *
	 * @param MdRiCadastroDTO $objDTO
	 * @return int[]
	 */
	private function _listarIdDocumentosDemanda(MdRiCadastroDTO $objDTO): array
	{
		$arrIdDocumento = $objDTO->isSetDblIdDocumento() ? [(int)$objDTO->getDblIdDocumento()] : [];
		if ($objDTO->isSetArrMdRiRelCadastroDocumentoDTO() && is_array($objDTO->getArrMdRiRelCadastroDocumentoDTO())) {
			foreach ($objDTO->getArrMdRiRelCadastroDocumentoDTO() as $objRelCadastroDocumentoDTO) {
				$arrIdDocumento[] = (int)$objRelCadastroDocumentoDTO->getDblIdDocumento();
			}
		}

		return array_values(array_unique(array_filter($arrIdDocumento, static fn(int $numId) => $numId > 0)));
	}

	/**
	 * Demandantes de cada documento, na ordem dos documentos: Remetentes do documento externo e Interessados do
	 * documento interno, em ordem de sequência. Consulta documentos e participantes uma vez cada, em lote.
	 *
	 * @param int[] $arrIdDocumento
	 * @return array<int, array{bolExterno: bool, arrIdContato: int[]}> indexado pelo id do documento
	 */
	private function _listarDemandantesPorDocumento(array $arrIdDocumento): array
	{
		if (count($arrIdDocumento) === 0) {
			return [];
		}

		$objDocumentoDTO = new DocumentoDTO();
		$objDocumentoDTO->setDblIdDocumento($arrIdDocumento, InfraDTO::$OPER_IN);
		$objDocumentoDTO->retDblIdDocumento();
		$objDocumentoDTO->retStrStaProtocoloProtocolo();
		$arrStaDocumento = [];
		foreach ((new DocumentoRN())->listarRN0008($objDocumentoDTO) as $objDocumentoDTO) {
			$arrStaDocumento[(int)$objDocumentoDTO->getDblIdDocumento()] = $objDocumentoDTO->getStrStaProtocoloProtocolo();
		}

		$objParticipanteDTO = new ParticipanteDTO();
		$objParticipanteDTO->setDblIdProtocolo($arrIdDocumento, InfraDTO::$OPER_IN);
		$objParticipanteDTO->setStrStaParticipacao([ParticipanteRN::$TP_REMETENTE, ParticipanteRN::$TP_INTERESSADO], InfraDTO::$OPER_IN);
		$objParticipanteDTO->retDblIdProtocolo();
		$objParticipanteDTO->retNumIdContato();
		$objParticipanteDTO->retStrStaParticipacao();
		$objParticipanteDTO->setOrdNumSequencia(InfraDTO::$TIPO_ORDENACAO_ASC);
		$arrIdContatoPorDocumento = [];
		foreach ((new ParticipanteRN())->listarRN0189($objParticipanteDTO) as $objParticipanteDTO) {
			$arrIdContatoPorDocumento[(int)$objParticipanteDTO->getDblIdProtocolo()][$objParticipanteDTO->getStrStaParticipacao()][] = (int)$objParticipanteDTO->getNumIdContato();
		}

		$arrDemandantesPorDocumento = [];
		foreach ($arrIdDocumento as $numIdDocumento) {
			$bolExterno = ($arrStaDocumento[$numIdDocumento] ?? null) === ProtocoloRN::$TP_DOCUMENTO_RECEBIDO;
			$strStaParticipacao = $bolExterno ? ParticipanteRN::$TP_REMETENTE : ParticipanteRN::$TP_INTERESSADO;
			$arrDemandantesPorDocumento[$numIdDocumento] = [
				'bolExterno' => $bolExterno,
				'arrIdContato' => $arrIdContatoPorDocumento[$numIdDocumento][$strStaParticipacao] ?? [],
			];
		}

		return $arrDemandantesPorDocumento;
	}

	/**
	 * União dos Demandantes dos documentos, na ordem dos documentos, sem repetir contato.
	 *
	 * @param array<int, array{bolExterno: bool, arrIdContato: int[]}> $arrDemandantesPorDocumento
	 * @return int[]
	 */
	private function _unirIdContatoDemandantes(array $arrDemandantesPorDocumento): array
	{
		return array_values(array_unique(array_merge([], ...array_values(array_column($arrDemandantesPorDocumento, 'arrIdContato')))));
	}

	/**
	 * Confere, no clique em Salvar, todos os Demandantes do grid contra as validações do Grupo de Parametrização da sessão.
	 *
	 * @param int[] $arrIdContato
	 * @return string[] uma mensagem por Demandante com pendência
	 */
	protected function validarDemandantesConectado(array $arrIdContato): array
	{
		if (count($arrIdContato) === 0 || !SessaoSEI::getInstance()->isSetAtributo('md_ri_ctx_id_gp_param')) {
			return [];
		}

		$numIdGrupoParam = (int)SessaoSEI::getInstance()->getAtributo('md_ri_ctx_id_gp_param');
		$arrCodigosValidacao = $this->getArrCodigosValidacaoDemandante($numIdGrupoParam);
		if (count($arrCodigosValidacao) === 0) {
			return [];
		}

		return $this->montarMensagensDemandantes($arrIdContato, $arrCodigosValidacao, $this->getArrIdsTipoContatoDemandantePermitidos($numIdGrupoParam));
	}

	/**
	 * Mensagens dos Demandantes que não atendem às validações, em ordem de nome, carregados em uma consulta.
	 * Tipo de Contato fora dos permitidos gera só a mensagem do Tipo de Contato; lista de permitidos vazia dispensa essa conferência.
	 *
	 * @param int[] $arrIdContato
	 * @param string[] $arrCodigosValidacao
	 * @param int[] $arrIdsTipoContatoPermitidos
	 * @return string[]
	 */
	private function montarMensagensDemandantes(array $arrIdContato, array $arrCodigosValidacao, array $arrIdsTipoContatoPermitidos): array
	{
		$objContatoDTO = new ContatoDTO();
		$objContatoDTO->retTodos(true);
		$objContatoDTO->setNumIdContato($arrIdContato, InfraDTO::$OPER_IN);
		$objContatoDTO->setOrdStrNome(InfraDTO::$TIPO_ORDENACAO_ASC);

		$arrMensagens = [];
		foreach ((new ContatoRN())->listarRN0325($objContatoDTO) as $objContatoDemandanteDTO) {
			$numIdTipoContato = (int)$objContatoDemandanteDTO->getNumIdTipoContato();
			if (count($arrIdsTipoContatoPermitidos) > 0 && $numIdTipoContato > 0 && !in_array($numIdTipoContato, $arrIdsTipoContatoPermitidos, true)) {
				$arrMensagens[] = 'O Tipo de Contato do Demandante (' . $objContatoDemandanteDTO->getStrNomeTipoContato() . ') não é permitido para este Tipo de Controle de Demanda.';
				continue;
			}

			$arrPendencias = $this->listarPendenciasDemandante($objContatoDemandanteDTO, $arrCodigosValidacao);
			if (count($arrPendencias) > 0) {
				$arrMensagens[] = $this->montarMensagemPendenciasDemandante($objContatoDemandanteDTO, $arrPendencias);
			}
		}

		return $arrMensagens;
	}

	protected function alterarControlado(MdRiCadastroDTO $objDTO)
	{
		try {
			SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_alterar', __METHOD__, $objDTO);
			// @todo limpando as tabelas relacionais da demanda externa para depois recadastrar os novos itens selecionados

			// Regras de Negocio
			$objInfraException = new InfraException();
			$this->_validarEstado($objDTO, $objInfraException);
			$this->_validarCidade($objDTO, $objInfraException);
			$this->_validarLocal($objDTO, $objInfraException);
			$this->_validarEntidade($objDTO, $objInfraException);
			$this->_validarServico($objDTO, $objInfraException);
			$this->_validarClassificacao($objDTO, $objInfraException);
			$this->_validarUnidade($objDTO, $objInfraException);
			$this->_validarTipoContatoDemandantePermitido($objDTO, $objInfraException);
			$this->_validarDadosDemandante($objDTO, $objInfraException);
			$this->_validarUnicidadeTipoControle($objDTO, $objInfraException);

			// validação dupla no tamanho de caracteres do campo informações complementares
			$this->_validarInformacoesComplementares($objDTO, $objInfraException);

			$objInfraException->lancarValidacoes();

			// A tela de Referencias grava cada Referencia na hora: o alterar so as substitui quando o DTO traz a lista
			if ($objDTO->isSetArrMdRiRelCadastroTipoControleDTO() && $objDTO->getArrMdRiRelCadastroTipoControleDTO() !== null) {
				$this->_excluirReferenciasPorCadastro((int)$objDTO->getNumIdMdRiCadastro());
			}

			$this->limparRelacionamentosDemandaExternaControlado($objDTO);
			$this->_cadastrarRelacionamentos($objDTO);

			// Autor, unidade e data de criacao sao do primeiro cadastro: a alteracao nao os troca
			$objDTO->unSetNumIdUsuario();
			$objDTO->unSetNumIdUnidade();
			$objDTO->unSetDthDataCriacao();

			$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());
			return $objBD->alterar($objDTO);

		} catch (Exception $objException) {
			throw new InfraException('Erro ao alterar Demanda Externa', $objException);
		}
	}

	protected function excluirControlado(array $arrObjDTO)
	{
		try {
			SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_excluir', __METHOD__, $arrObjDTO);
			$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());

			foreach ($arrObjDTO as $objDTO) {
				$objBD->excluir($objDTO);
			}

		} catch (Exception $objException) {
			throw new InfraException('Erro ao excluir', $objException);
		}
	}

	protected function limparRelacionamentosDemandaExternaControlado(MdRiCadastroDTO $objDTO): void
	{
		$numIdCadastro = (int)$objDTO->getNumIdMdRiCadastro();

		// Excluindo Relacionamentos da Demanda Externa e Documento
		$objRelDTO = new MdRiRelCadastroDocumentoDTO();
		$objRelRN = new MdRiRelCadastroDocumentoRN();
		$this->_excluirRelDemandaExterna($objRelDTO, $objRelRN, $numIdCadastro);

		//Excluindo Relacionamentos da Demanda Externa e Tipo de Contato
		$objRelDTO = new MdRiRelCadastroContatoDTO();
		$objRelRN = new MdRiRelCadastroContatoRN();
		$this->_excluirRelDemandaExterna($objRelDTO, $objRelRN, $numIdCadastro);

		// Excluindo Relacionamentos da Demanda Externa e Serviço
		$objRelDTO = new MdRiRelCadastroServicoDTO();
		$objRelRN = new MdRiRelCadastroServicoRN();
		$this->_excluirRelDemandaExterna($objRelDTO, $objRelRN, $numIdCadastro);

		// Excluindo Relacionamentos da Demanda Externa e Classificação por Tema
		// Exclusao em lote por cadastro para tambem remover temas sem subtema (id_md_ri_subtema NULL).
		(new MdRiRelCadastroClassificacaoTemaRN())->excluirPorCadastro($numIdCadastro);

		//Excluindo Relacionamentos da Demanda Externa e Unidade
		$objRelDTO = new MdRiRelCadastroUnidadeDTO();
		$objRelRN = new MdRiRelCadastroUnidadeRN();
		$this->_excluirRelDemandaExterna($objRelDTO, $objRelRN, $numIdCadastro);

		//Excluindo Relacionamentos da Demanda Externa e Tipo de Processo
		$objRelDTO = new MdRiRelCadastroTipoProcessoDTO();
		$objRelRN = new MdRiRelCadastroTipoProcessoRN();
		$this->_excluirRelDemandaExterna($objRelDTO, $objRelRN, $numIdCadastro);

		// Excluindo Relacionamentos da Demanda Externa e Local (novo)
		$objRelDTO = new MdRiRelCadastroLocalDTO();
		$objRelRN = new MdRiRelCadastroLocalRN();
		$this->_excluirRelDemandaExterna($objRelDTO, $objRelRN, $numIdCadastro);

		// Informações Adicionais (novo modelo): precisa limpar antes do md_ri_cadastro
		try {
			MdRiCadInfoAddRegistroRN::getInstance()->excluirPorCadastro($numIdCadastro);
		} catch (Exception $objExceptionInfoAdd) {
			// Ignora para manter compatibilidade em instalações sem as tabelas
		}
	}

	/**
	 * Apaga as Referencias do cadastro. Fica fora da limpeza do alterar, que preserva as Referencias.
	 *
	 * @param int $numIdCadastro
	 * @return void
	 */
	private function _excluirReferenciasPorCadastro(int $numIdCadastro): void
	{
		$this->_excluirRelDemandaExterna(new MdRiRelCadastroTipoControleDTO(), new MdRiRelCadastroTipoControleRN(), $numIdCadastro);
	}

	private function _excluirRelDemandaExterna($objDTO, $objRN, int $numIdCadastro): void
	{
		$objDTO->retTodos(true);
		$objDTO->setNumIdMdRiCadastro((int)$numIdCadastro);
		$arrObjDTO = $objRN->listar($objDTO);
		if (is_array($arrObjDTO) && count($arrObjDTO) > 0) {
			$objRN->excluir($arrObjDTO);
		}
	}

	protected function contarConectado(MdRiCadastroDTO $objDTO)
	{
		try {
			$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());
			return $objBD->contar($objDTO);

		} catch (Exception $objException) {
			throw new InfraException('Erro ao contar a Demanda Externa', $objException);
		}
	}


	/**
	 * Demandantes do grid do Cadastro: união dos Remetentes dos documentos externos e dos Interessados dos documentos
	 * internos, na ordem dos documentos, sem repetir contato.
	 *
	 * @param array $arrDados [0] id do documento ou lista de ids; [1] true para saída em HTML
	 * @return array lista de demandantes; com Tipo de Contato nao permitido, ['msgErro' => uma mensagem por demandante, 'demandantes' => os permitidos]
	 */
	protected function preencherDadosDemandanteConectado(array $arrDados): array
	{
		$arrIdDocumento = array_values(array_unique(array_filter(array_map('intval', (array)($arrDados[0] ?? [])), static fn(int $numId) => $numId > 0)));
		$bolHtml = isset($arrDados[1]) ? (bool)$arrDados[1] : false;

		if (count($arrIdDocumento) === 0) {
			return [];
		}

		$arrIdContato = $this->_unirIdContatoDemandantes($this->_listarDemandantesPorDocumento($arrIdDocumento));

		if (count($arrIdContato) === 0) {
			return [];
		}

		$objContatoDTO = new ContatoDTO();
		$objContatoDTO->setNumIdContato(array_values($arrIdContato), InfraDTO::$OPER_IN);
		$objContatoDTO->retTodos(true);
		$arrObjContatoDTO = InfraArray::indexarArrInfraDTO((new ContatoRN())->listarRN0325($objContatoDTO), 'IdContato');

		$numIdGrupoParam = 0;
		if (SessaoSEI::getInstance()->isSetAtributo('md_ri_ctx_id_gp_param')) {
			$numIdGrupoParam = (int)SessaoSEI::getInstance()->getAtributo('md_ri_ctx_id_gp_param');
		}

		$arrIdsPermitidos = [];
		if ($numIdGrupoParam > 0) {
			$arrIdsPermitidos = $this->getArrIdsTipoContatoDemandantePermitidos($numIdGrupoParam);
		}

		$fnFormatar = static fn($strValor) => $bolHtml ? utf8_encode(htmlentities((string)$strValor)) : $strValor;

		$arrRetorno = [];
		$arrMensagens = [];
		foreach ($arrIdContato as $numIdContato) {
			if (!isset($arrObjContatoDTO[$numIdContato])) {
				continue;
			}
			$objContatoDTO = $arrObjContatoDTO[$numIdContato];

			if (is_array($arrIdsPermitidos) && count($arrIdsPermitidos) > 0) {
				$numIdTipoContatoDemandante = (int)$objContatoDTO->getNumIdTipoContato();
				if ($numIdTipoContatoDemandante > 0 && !in_array($numIdTipoContatoDemandante, $arrIdsPermitidos, true)) {
					$strMsg = 'O Tipo de Contato do Demandante "' . $objContatoDTO->getStrNome() . '" (' . $objContatoDTO->getStrNomeTipoContato() . ') não é permitido para este Tipo de Controle de Demanda.';
					// Um demandante nao permitido nao esconde os demais do grid
					$arrMensagens[] = $strMsg;
					continue;
				}
			}

			$bolEnderecoProprio = (string)$objContatoDTO->getStrSinEnderecoAssociado() === 'N';
			$strCidadeContato = $bolEnderecoProprio ? $objContatoDTO->getStrNomeCidade() : $objContatoDTO->getStrNomeCidadeContatoAssociado();
			$strUfContato = $bolEnderecoProprio ? $objContatoDTO->getStrSiglaUf() : $objContatoDTO->getStrSiglaUfContatoAssociado();

			$strPj = '';
			if (!is_null($objContatoDTO->getNumIdContatoAssociado()) && $objContatoDTO->getNumIdContato() != $objContatoDTO->getNumIdContatoAssociado()) {
				$strPj = $fnFormatar($objContatoDTO->getStrNomeContatoAssociado());
			}

			$strUrl = SessaoSEI::getInstance()->assinarLink('controlador.php?acao=contato_alterar&id_contato=' . $objContatoDTO->getNumIdContato());
			$arrRetorno[] = [
				'idContato' => $objContatoDTO->getNumIdContato(),
				'tipoContato' => $fnFormatar($objContatoDTO->getStrNomeTipoContato()),
				'PJ' => $strPj,
				'nomeContato' => $fnFormatar($objContatoDTO->getStrNome()),
				'ufContato' => $fnFormatar($strUfContato),
				'municipioContato' => $fnFormatar($strCidadeContato),
				'urlDemandante' => htmlentities($strUrl),
			];
		}

		if (count($arrMensagens) > 0) {
			return ['msgErro' => implode("\n", $arrMensagens), 'demandantes' => $arrRetorno];
		}

		return $arrRetorno;
	}

	/**
	 * Lista as pendências do cadastro do Demandante para as validações marcadas no Tipo de Controle de Demanda.
	 * Natureza Pessoa Jurídica aceita Pessoa Física associada a uma Pessoa Jurídica.
	 *
	 * @param ContatoDTO $objContatoDTO
	 * @param string[] $arrCodigosValidacao
	 * @return string[]
	 */
	private function listarPendenciasDemandante(ContatoDTO $objContatoDTO, array $arrCodigosValidacao): array
	{
		$bolPessoaJuridica = (string)$objContatoDTO->getStrStaNatureza() === ContatoRN::$TN_PESSOA_JURIDICA;
		// Contato sem associação tem o próprio id como contato associado.
		$numIdContatoAssociado = (int)$objContatoDTO->getNumIdContatoAssociado();
		$bolPossuiPjAssociada = $numIdContatoAssociado > 0
			&& $numIdContatoAssociado !== (int)$objContatoDTO->getNumIdContato()
			&& (string)$objContatoDTO->getStrStaNaturezaContatoAssociado() === ContatoRN::$TN_PESSOA_JURIDICA;
		$bolPessoaFisicaSemPj = !$bolPessoaJuridica && !$bolPossuiPjAssociada;

		$arrPendencias = [];
		if ($bolPessoaFisicaSemPj && in_array(MdRiGrupoParamRegraDTO::VALIDACAO_DEMANDANTE_NATUREZA_PESSOA_JURIDICA, $arrCodigosValidacao, true)) {
			$arrPendencias[] = 'A Natureza do Contato deve ser Pessoa Jurídica ou Pessoa Física associada a uma Pessoa Jurídica.';
		} elseif ($bolPessoaFisicaSemPj && in_array(MdRiGrupoParamRegraDTO::VALIDACAO_DEMANDANTE_PESSOA_JURIDICA_ASSOCIADA, $arrCodigosValidacao, true)) {
			$arrPendencias[] = 'Pessoa Jurídica associada não informada.';
		}

		if (in_array(MdRiGrupoParamRegraDTO::VALIDACAO_DEMANDANTE_ENDERECO_COMPLETO, $arrCodigosValidacao, true)) {
			$arrCamposFaltantes = $this->listarCamposEnderecoFaltantes($objContatoDTO);
			$numCamposFaltantes = count($arrCamposFaltantes);
			if ($numCamposFaltantes > 0) {
				$strUltimoCampo = array_pop($arrCamposFaltantes);
				$strCampos = $numCamposFaltantes === 1 ? $strUltimoCampo : implode(', ', $arrCamposFaltantes) . ' e ' . $strUltimoCampo;
				$arrPendencias[] = 'Endereço incompleto: ' . ($numCamposFaltantes === 1 ? 'falta ' : 'faltam ') . $strCampos . '.';
			}
		}

		if (!$bolPessoaJuridica && (int)$objContatoDTO->getNumIdCargo() <= 0 && in_array(MdRiGrupoParamRegraDTO::VALIDACAO_DEMANDANTE_CARGO, $arrCodigosValidacao, true)) {
			$arrPendencias[] = 'Cargo não informado.';
		}

		return $arrPendencias;
	}

	/**
	 * Mensagem de cadastro incompleto ou incorreto do Demandante, com o nome do contato e uma linha por pendência.
	 *
	 * @param ContatoDTO $objContatoDTO
	 * @param string[] $arrPendencias
	 * @return string
	 */
	private function montarMensagemPendenciasDemandante(ContatoDTO $objContatoDTO, array $arrPendencias): string
	{
		$strMsg = 'O cadastro do Demandante "' . $objContatoDTO->getStrNome() . "\" está incompleto ou incorreto. Na seção Demandante, use a ação 'Consultar/Alterar Dados do Demandante' para corrigir o cadastro e depois salve novamente.\n\nPendências:\n";
		foreach ($arrPendencias as $strPendencia) {
			$strMsg .= '- ' . $strPendencia . "\n";
		}

		return $strMsg;
	}

	/**
	 * Rótulos, como na tela de contato do SEI, dos campos de endereço vazios do Demandante.
	 *
	 * @param ContatoDTO $objContatoDTO
	 * @return string[]
	 */
	private function listarCamposEnderecoFaltantes(ContatoDTO $objContatoDTO): array
	{
		$bolEnderecoProprio = (string)$objContatoDTO->getStrSinEnderecoAssociado() === 'N';
		$arrCampos = [
			'Endereço' => $bolEnderecoProprio ? $objContatoDTO->getStrEndereco() : $objContatoDTO->getStrEnderecoContatoAssociado(),
			'Bairro' => $bolEnderecoProprio ? $objContatoDTO->getStrBairro() : $objContatoDTO->getStrBairroContatoAssociado(),
			'Estado' => $bolEnderecoProprio ? $objContatoDTO->getStrSiglaUf() : $objContatoDTO->getStrSiglaUfContatoAssociado(),
			'Cidade' => $bolEnderecoProprio ? $objContatoDTO->getStrNomeCidade() : $objContatoDTO->getStrNomeCidadeContatoAssociado(),
			'CEP' => $bolEnderecoProprio ? $objContatoDTO->getStrCep() : $objContatoDTO->getStrCepContatoAssociado(),
		];

		return array_keys(array_filter($arrCampos, static fn($strValor) => InfraString::isBolVazia((string)$strValor)));
	}

	private function _retornaTipoContatoPorId(int $numIdTipoContato)
	{
		$objTipoContatoDTO = new TipoContatoDTO();
		$objTipoContatoRN = new TipoContatoRN();
		$objTipoContatoDTO->setNumIdTipoContato($numIdTipoContato);
		$objTipoContatoDTO->retTodos(true);
		return $objTipoContatoRN->consultarRN0336($objTipoContatoDTO);

	}

	protected function possuiVinculoCadastroRIConectado(array $arrDados)
	{
		$numIdDocumento = isset($arrDados[0]) ? (int)$arrDados[0] : 0;
		$numIdMdRiCadastro = isset($arrDados[1]) ? (int)$arrDados[1] : 0;
		$numIdProcedimento = isset($arrDados[2]) ? (int)$arrDados[2] : 0;

		$objMdRiCadastroDTO = new MdRiCadastroDTO();

		if ($numIdDocumento > 0) {
			$objMdRiCadastroDTO->setDblIdDocumento($numIdDocumento);
		}

		if ($numIdMdRiCadastro > 0) {
			$objMdRiCadastroDTO->setNumIdMdRiCadastro($numIdMdRiCadastro);
		}

		if ($numIdProcedimento > 0) {
			$objMdRiCadastroDTO->setDblIdProcedimento($numIdProcedimento);
		}

		$objMdRiCadastroRN = new MdRiCadastroRN();
		$numQtd = (int)$objMdRiCadastroRN->contar($objMdRiCadastroDTO);

		return $numQtd > 0;
	}

	protected function verificarVinculosDocumentoConectado(array $arrDados)
	{
		$objMdRiRespostaRN = new MdRiRespostaRN();

		$strMsg = '';
		$strMsg = $this->possuiVinculoCadastroRIConectado($arrDados) ? 'Cadastro' : '';
		$strMsg = ($strMsg == '' && $objMdRiRespostaRN->possuiVinculoResposta($arrDados)) ? 'Resposta' : $strMsg;

		return $strMsg;
	}

	protected function possuiVinculosProcessoConectado(array $arrDados)
	{
		$objMdRiRespostaRN = new MdRiRespostaRN();
		$numIdProcedimento = isset($arrDados[2]) ? (int)$arrDados[2] : 0;

		$strInitMsg = 'Não é permitido realizar a anexação do processo informado, pois ele está registrado como ';
		$strMsg = '';

		$strMsg = $this->possuiVinculoCadastroRIConectado($arrDados) ? 'Cadastro' : '';

		if ($strMsg != '') {
			$objMdRiCadDTO = new MdRiCadastroDTO();
			$objMdRiCadDTO->setDblIdProcedimento($numIdProcedimento);
			$objMdRiCadDTO->retNumIdMdRiCadastro();
			$arrObjMdRiCadDTO = $this->listarConectado($objMdRiCadDTO);

			$bolPossuiResp = false;

			foreach ((array)$arrObjMdRiCadDTO as $objCadDTO) {
				$arrDadosCad = array(null, (int)$objCadDTO->getNumIdMdRiCadastro(), null);

				$bolPossuiResp = $bolPossuiResp || $objMdRiRespostaRN->possuiVinculoResposta($arrDadosCad);
			}

			if ($bolPossuiResp) {
				$strMsg .= ' e Resposta';
			}

			$strMsg .= ' do Controle de Demandas correspondente\n\nCaso seja de fato necessário anexar o processo, antes deve remover o registro correspondente no âmbito do Controle de Demandas';

			$strMsgFim = $strMsg;
			$strMsg = $strInitMsg . $strMsg;
		}

		return $strMsg;
	}

	/**
	 * Exclui o cadastro de Controle de Demandas do processo
	 *
	 * @param array $arrParametros [0 => idProcedimento, 1 => idMdRiCadastro (opcional)]
	 * @return void
	 */
	protected function excluirCadastroRIControlado(array $arrParametros): void
	{
		$numIdProcedimento = isset($arrParametros[0]) ? (int)$arrParametros[0] : 0;
		$numIdMdRiCadastro = isset($arrParametros[1]) ? (int)$arrParametros[1] : 0;
		if ($numIdProcedimento <= 0) {
			throw new InfraException('Procedimento não informado para exclusão');
		}

		$objMdRiCadastroDTO = $this->resolverCadastroProcessoConectado([
			'idProcedimento' => $numIdProcedimento,
			'idMdRiCadastro' => $numIdMdRiCadastro
		]);

		if ($objMdRiCadastroDTO == null) {
			throw new InfraException('Cadastro do Controle de Demandas não encontrado para o procedimento informado');
		}

		$numIdMdRiCadastro = (int)$objMdRiCadastroDTO->getNumIdMdRiCadastro();

		$objInfraException = new InfraException();
		$arrDados = array(null, $numIdMdRiCadastro);
		$strMsg = $this->possuiVinculosRIConectado($arrDados);

		if ($strMsg != '') {
			$objInfraException->adicionarValidacao($strMsg);
			$objInfraException->lancarValidacoes();
		}

		// A alteração preserva os itens do Controle sobre a Demanda; só a exclusão do cadastro os remove
		MdRiCtrlDemandaRN::getInstance()->excluirPorCadastro($numIdMdRiCadastro);
		$this->_excluirReferenciasPorCadastro($numIdMdRiCadastro);

		$this->limparRelacionamentosDemandaExternaControlado($objMdRiCadastroDTO);

		$this->excluirControlado(array($objMdRiCadastroDTO));
	}

	/**
	 * Exclui definitivamente os dados do cadastro de Controle de Demandas vinculados ao procedimento
	 *
	 * @param array $arrParametros [0 => idProcedimento, 1 => idMdRiCadastro (opcional), 2 => idTipoControleDemanda (opcional)]
	 * @return void
	 */
	protected function excluirCadastroRIDefinitivoPorProcedimentoControlado(array $arrParametros): void
	{
		$numIdProcedimento = isset($arrParametros[0]) ? (int)$arrParametros[0] : 0;
		$numIdMdRiCadastro = isset($arrParametros[1]) ? (int)$arrParametros[1] : 0;
		$numIdTipoControleDemanda = isset($arrParametros[2]) ? (int)$arrParametros[2] : 0;

		if ($numIdProcedimento <= 0) {
			throw new InfraException('Procedimento não informado para exclusão definitiva');
		}

		SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_excluir', __METHOD__, $arrParametros);

		$objMdRiCadastroDTO = $this->resolverCadastroProcessoConectado([
			'idProcedimento' => $numIdProcedimento,
			'idMdRiCadastro' => $numIdMdRiCadastro
		]);

		if (!($objMdRiCadastroDTO instanceof MdRiCadastroDTO)) {
			throw new InfraException('Cadastro do Controle de Demandas não encontrado para o procedimento informado');
		}

		if ($numIdTipoControleDemanda > 0
			&& (int)$objMdRiCadastroDTO->getNumIdTipoControleDemanda() !== $numIdTipoControleDemanda) {
			throw new InfraException('Cadastro do Controle de Demandas nao pertence ao Tipo de Controle informado');
		}

		$numIdMdRiCadastro = (int)$objMdRiCadastroDTO->getNumIdMdRiCadastro();

		if ($numIdMdRiCadastro <= 0) {
			throw new InfraException('Cadastro do Controle de Demandas não encontrado para o procedimento informado');
		}

		try {
			// TODO: remover na 3.2.0 a limpeza das Solicitacoes antigas (ADR-RI-005).
			(new MdRiSolicitacaoLegadaRN())->excluirPorCadastro($numIdMdRiCadastro);
			$this->_excluirRespostasPorCadastro($numIdMdRiCadastro);
			$this->_excluirControleDemandaPorCadastro($numIdMdRiCadastro);
			$this->_excluirInfoAddPorCadastro($numIdMdRiCadastro);
			$this->_excluirReferenciasPorCadastro($numIdMdRiCadastro);
			$this->limparRelacionamentosDemandaExternaControlado($objMdRiCadastroDTO);
			$this->excluirControlado([$objMdRiCadastroDTO]);
		} catch (Exception $objException) {
			throw new InfraException('Erro ao excluir definitivamente o Cadastro do Controle de Demandas', $objException);
		}
	}

	/**
	 * Exclui definitivamente os dados do modulo de varios processos numa unica transacao
	 *
	 * @param array $arrParametros [0 => idMdRiCadastro[], 1 => idTipoControleDemanda]
	 * @return int Quantidade de cadastros excluidos
	 */
	protected function excluirCadastroRIDefinitivoEmLoteControlado(array $arrParametros): int
	{
		$arrIdMdRiCadastro = (isset($arrParametros[0]) && is_array($arrParametros[0])) ? $arrParametros[0] : [];
		$numIdTipoControleDemanda = isset($arrParametros[1]) ? (int)$arrParametros[1] : 0;

		$arrIdMdRiCadastro = array_values(array_unique(array_filter(array_map('intval', $arrIdMdRiCadastro))));

		if (count($arrIdMdRiCadastro) === 0) {
			$objInfraException = new InfraException();
			$objInfraException->adicionarValidacao('Nenhum processo selecionado para exclusao.');
			$objInfraException->lancarValidacoes();
		}

		// O checkbox carrega o id do cadastro; o id do processo vem daqui, numa consulta so
		$objDTO = new MdRiCadastroDTO();
		$objDTO->retNumIdMdRiCadastro();
		$objDTO->retDblIdProcedimento();
		$objDTO->setNumIdMdRiCadastro($arrIdMdRiCadastro, InfraDTO::$OPER_IN);

		$arrObjCadastroDTO = $this->listarConectado($objDTO);

		if (count($arrObjCadastroDTO) !== count($arrIdMdRiCadastro)) {
			$objInfraException = new InfraException();
			$objInfraException->adicionarValidacao('Um ou mais Controles de Demandas selecionados nao foram encontrados. Atualize a listagem e tente novamente.');
			$objInfraException->lancarValidacoes();
		}

		// Chamada direta ao *Controlado: mantem tudo na transacao ja aberta por este metodo
		foreach ($arrObjCadastroDTO as $objCadastroDTO) {
			$this->excluirCadastroRIDefinitivoPorProcedimentoControlado([
				$objCadastroDTO->getDblIdProcedimento(),
				(int)$objCadastroDTO->getNumIdMdRiCadastro(),
				$numIdTipoControleDemanda
			]);
		}

		return count($arrObjCadastroDTO);
	}

	/**
	 * Exclui as respostas vinculadas ao cadastro
	 *
	 * @param int $numIdMdRiCadastro
	 * @return void
	 */
	private function _excluirRespostasPorCadastro(int $numIdMdRiCadastro): void
	{
		$objRespostaRN = new MdRiRespostaRN();
		$objRespostaDTO = new MdRiRespostaDTO();
		$objRespostaDTO->setNumIdMdRiCadastro($numIdMdRiCadastro);
		$objRespostaDTO->retTodos();
		$arrObjRespostaDTO = $objRespostaRN->listar($objRespostaDTO);

		if (is_array($arrObjRespostaDTO) && count($arrObjRespostaDTO) > 0) {
			$objRespostaRN->excluir($arrObjRespostaDTO);
		}
	}

	/**
	 * Exclui os controles sobre a demanda e suas unidades vinculados ao cadastro
	 *
	 * @param int $numIdMdRiCadastro
	 * @return void
	 */
	private function _excluirControleDemandaPorCadastro(int $numIdMdRiCadastro): void
	{
		$objCtrlDemandaRN = new MdRiCtrlDemandaRN();
		$objCtrlDemandaDTO = new MdRiCtrlDemandaDTO();
		$objCtrlDemandaDTO->setNumIdMdRiCadastro($numIdMdRiCadastro);
		$objCtrlDemandaDTO->retNumIdMdRiCtrlDemanda();
		$arrObjCtrlDemandaDTO = $objCtrlDemandaRN->listar($objCtrlDemandaDTO);

		if (!is_array($arrObjCtrlDemandaDTO) || count($arrObjCtrlDemandaDTO) === 0) {
			return;
		}

		$objRelCtrlDemUnidRN = new MdRiRelCtrlDemUnidRN();
		foreach ($arrObjCtrlDemandaDTO as $objCtrlDemandaItemDTO) {
			if (!($objCtrlDemandaItemDTO instanceof MdRiCtrlDemandaDTO)) {
				continue;
			}

			$numIdCtrlDemanda = (int)$objCtrlDemandaItemDTO->getNumIdMdRiCtrlDemanda();
			if ($numIdCtrlDemanda <= 0) {
				continue;
			}

			$objRelCtrlDemUnidDTO = new MdRiRelCtrlDemUnidDTO();
			$objRelCtrlDemUnidDTO->setNumIdMdRiCtrlDemanda($numIdCtrlDemanda);
			$objRelCtrlDemUnidDTO->retTodos(true);
			$arrObjRelCtrlDemUnidDTO = $objRelCtrlDemUnidRN->listar($objRelCtrlDemUnidDTO);

			if (is_array($arrObjRelCtrlDemUnidDTO) && count($arrObjRelCtrlDemUnidDTO) > 0) {
				foreach ($arrObjRelCtrlDemUnidDTO as $objRelCtrlDemUnidItemDTO) {
					if (!($objRelCtrlDemUnidItemDTO instanceof MdRiRelCtrlDemUnidDTO)) {
						continue;
					}

					$objRelExcluirDTO = new MdRiRelCtrlDemUnidDTO();
					$objRelExcluirDTO->setNumIdMdRiCtrlDemanda($numIdCtrlDemanda);
					$objRelExcluirDTO->setNumIdUnidade((int)$objRelCtrlDemUnidItemDTO->getNumIdUnidade());
					$objRelCtrlDemUnidRN->excluir($objRelExcluirDTO);
				}
			}
		}

		$objCtrlDemandaRN->excluir($arrObjCtrlDemandaDTO);
	}

	/**
	 * Exclui os registros de informações adicionais vinculados ao cadastro
	 *
	 * @param int $numIdMdRiCadastro
	 * @return void
	 */
	private function _excluirInfoAddPorCadastro(int $numIdMdRiCadastro): void
	{
		$objInfoAddRN = new MdRiCadInfoAddRegistroRN();
		$objInfoAddDTO = new MdRiCadInfoAddRegistroDTO();
		$objInfoAddDTO->setNumIdMdRiCadastro($numIdMdRiCadastro);
		$objInfoAddDTO->retNumIdMdRiCadInfoAddRegistro();
		$arrObjInfoAddDTO = $objInfoAddRN->listar($objInfoAddDTO);

		if (!is_array($arrObjInfoAddDTO) || count($arrObjInfoAddDTO) === 0) {
			return;
		}

		$objValBD = new MdRiCadInfoAddValorBD($this->getObjInfraIBanco());
		$objOpcBD = new MdRiCadInfoAddValorOpcaoBD($this->getObjInfraIBanco());
		foreach ($arrObjInfoAddDTO as $objInfoAddItemDTO) {
			if (!($objInfoAddItemDTO instanceof MdRiCadInfoAddRegistroDTO)) {
				continue;
			}

			$numIdRegistro = (int)$objInfoAddItemDTO->getNumIdMdRiCadInfoAddRegistro();
			if ($numIdRegistro <= 0) {
				continue;
			}

			$objOpcFiltroDTO = new MdRiCadInfoAddValorOpcaoDTO();
			$objOpcFiltroDTO->setNumIdMdRiCadInfoAddRegistro($numIdRegistro);
			$objOpcFiltroDTO->retNumIdMdRiCadInfoAddRegistro();
			$objOpcFiltroDTO->retNumIdMdRiGpParamInfoAddCampo();
			$objOpcFiltroDTO->retNumIdMdRiGpParamInfoAddOpcao();
			$arrObjOpcDTO = $objOpcBD->listar($objOpcFiltroDTO);
			if (is_array($arrObjOpcDTO) && count($arrObjOpcDTO) > 0) {
				foreach ($arrObjOpcDTO as $objOpcDTO) {
					if ($objOpcDTO instanceof MdRiCadInfoAddValorOpcaoDTO) {
						$objOpcBD->excluir($objOpcDTO);
					}
				}
			}

			$objValFiltroDTO = new MdRiCadInfoAddValorDTO();
			$objValFiltroDTO->setNumIdMdRiCadInfoAddRegistro($numIdRegistro);
			$objValFiltroDTO->retNumIdMdRiCadInfoAddValor();
			$arrObjValDTO = $objValBD->listar($objValFiltroDTO);
			if (is_array($arrObjValDTO) && count($arrObjValDTO) > 0) {
				foreach ($arrObjValDTO as $objValDTO) {
					if ($objValDTO instanceof MdRiCadInfoAddValorDTO) {
						$objValBD->excluir($objValDTO);
					}
				}
			}

			$objInfoAddRN->excluir([$objInfoAddItemDTO]);
		}
	}

	protected function possuiVinculosRIConectado(array $arrDados): string
	{
		$objMdRiRespostaRN = new MdRiRespostaRN();

		$strMsg = '';

		if ($objMdRiRespostaRN->possuiVinculoResposta($arrDados)) {
			$strMsg .= "Não é possível remover, pois a Demanda já foi respondida\n\n";
			$strMsg .= "Caso seja de fato necessário remover a Demanda, antes deve remover as respostas existentes no fieldset \"Respostas à Demanda\" da tela \"Controle de Demandas - Cadastro\"";
		}

		return $strMsg;
	}

	/* Método auxiliar aos ícones de ponto de extensão do RI, para montar lista de unidades responsáveis por uma demanda cadastrada */
	protected function getListaUnidadesResponsaveisPorDemandaConectado(int $numIdDemanda): string
	{
		$strListaUnidadesResponsaveis = '';
		$objUnidadeDTO = new MdRiRelCadastroUnidadeDTO();
		$objUnidadeRN = new MdRiRelCadastroUnidadeRN();
		$objUnidadeDTO->retTodos();
		$objUnidadeDTO->retStrSiglaUnidade();
		$objUnidadeDTO->setNumIdMdRiCadastro($numIdDemanda);
		$arrDtoUnidade = $objUnidadeRN->listar($objUnidadeDTO);

		if (is_array($arrDtoUnidade) && count($arrDtoUnidade) > 0) {
			foreach ($arrDtoUnidade as $objItemDTOUnidade) {
				if ($strListaUnidadesResponsaveis === '') {
					$strListaUnidadesResponsaveis = $objItemDTOUnidade->getStrSiglaUnidade();
				} else {
					$strListaUnidadesResponsaveis .= ', ' . $objItemDTOUnidade->getStrSiglaUnidade();
				}
			}
		}

		return $strListaUnidadesResponsaveis;
	}

	/* Método auxiliar responsável por verificar (e retornar) se a demanda cadastrada está com Resposta pendente ou existente, para uso em ícone de ponto de extensão */
	protected function getStatusRespostaDemandaConectado(int $numIdDemanda)
	{
		$strStatus = MdRiRespostaRN::$RESPOSTA_PENDENTE;

		$objRespostaRN = new MdRiRespostaRN();
		$objRespostaDTO = new MdRiRespostaDTO();
		$objRespostaDTO->retNumIdMdRiCadastro();
		$objRespostaDTO->retStrSinMerito();
		$objRespostaDTO->setNumIdMdRiCadastro($numIdDemanda);
		$objRespostaDTO->setStrSinMerito('S');

		$arrObjRespostaDTO = $objRespostaRN->listar($objRespostaDTO);
		if (is_array($arrObjRespostaDTO) && count($arrObjRespostaDTO) > 0) {
			$strStatus = MdRiRespostaRN::$RESPOSTA_EXISTENTE;
		}

		return $strStatus;
	}

	/**
	 * Indica se a Demanda foi marcada como sem prazo de resposta
	 *
	 * @param MdRiCtrlDemandaDTO $objCtrlDemandaDTO
	 * @return bool
	 */
	private function _isDemandaSemPrazoResposta(MdRiCtrlDemandaDTO $objCtrlDemandaDTO): bool
	{
		if (!$objCtrlDemandaDTO->isSetStrSinPrazoResposta()) {
			return false;
		}

		return strtoupper(trim((string)$objCtrlDemandaDTO->getStrSinPrazoResposta())) === 'N';
	}

	/**
	 * Consolida a situação de respostas e pendências de um processo no módulo
	 *
	 * @param MdRiCadastroDTO[] $arrObjCadastroDTO
	 * @return array
	 */
	protected function getResumoSituacaoIconesProcessoConectado(array $arrObjCadastroDTO): array
	{
		$arrResumo = [
			'bolExisteRespostaMerito' => false,
			'bolExistePendencia' => false,
			'bolExistePendenciaVencida' => false,
			'bolExistePendenciaVigente' => false,
			'bolExisteDemandaSemPrazoSemResposta' => false,
			'numTotalDemandas' => 0,
			'numDemandasRespondidas' => 0,
			'numDemandasPendentes' => 0,
			'numDemandasPendentesVencidas' => 0,
			'numDemandasPendentesVigentes' => 0,
			'arrUnidadesDemanda' => []
		];

		$datHoje = InfraData::getStrDataAtual();
		$arrCtrlDemandaPorCadastro = [];

		foreach ($arrObjCadastroDTO as $objCadastroDTO) {
			if (!($objCadastroDTO instanceof MdRiCadastroDTO)) {
				continue;
			}

			$numIdMdRiCadastro = (int)$objCadastroDTO->getNumIdMdRiCadastro();
			if ($numIdMdRiCadastro <= 0) {
				continue;
			}

			$arrCtrlDemandaPorCadastro[] = [$objCadastroDTO, $this->_listarDemandasProcessoParaIcone($numIdMdRiCadastro)];
		}

		$arrIdCtrlComRespostaMerito = $this->_listarIdsCtrlDemandaComRespostaMerito($arrCtrlDemandaPorCadastro);
		$arrIdTipoParcialMesmoDocumento = $this->_listarIdsTipoControleParcialMesmoDocumento($arrCtrlDemandaPorCadastro);

		foreach ($arrCtrlDemandaPorCadastro as [$objCadastroDTO, $arrObjCtrlDemandaDTO]) {
			if (count($arrObjCtrlDemandaDTO) === 0) {
				$this->_agregarDemandaCadastroLegadoResumo($arrResumo, $objCadastroDTO, $datHoje);
				continue;
			}

			$arrIdRespondidoPorDocumento = [];
			foreach ($arrObjCtrlDemandaDTO as $objCtrlDemandaDTO) {
				$numIdCtrlDemanda = (int)$objCtrlDemandaDTO->getNumIdMdRiCtrlDemanda();
				$numIdDocumento = (int)$objCtrlDemandaDTO->getDblIdDocumento();
				if ($numIdDocumento > 0 && isset($arrIdCtrlComRespostaMerito[$numIdCtrlDemanda])) {
					$arrIdRespondidoPorDocumento[$numIdDocumento][] = $numIdCtrlDemanda;
				}
			}

			foreach ($arrObjCtrlDemandaDTO as $objCtrlDemandaDTO) {
				$numIdCtrlDemanda = (int)$objCtrlDemandaDTO->getNumIdMdRiCtrlDemanda();
				$bolRespostaMerito = isset($arrIdCtrlComRespostaMerito[$numIdCtrlDemanda]);
				$strClassificacao = $this->_agregarDemandaControleResumo($arrResumo, $objCtrlDemandaDTO, $bolRespostaMerito, $datHoje);

				if (!isset($arrIdTipoParcialMesmoDocumento[(int)$objCtrlDemandaDTO->getNumIdTipoControleDemandaCadastro()])) {
					$arrResumo['bolExisteRespostaMerito'] = $arrResumo['bolExisteRespostaMerito'] || $bolRespostaMerito;
					continue;
				}

				// Tipo com resposta parcial só no mesmo documento: item pendente com irmã do mesmo documento respondida
				$arrIdIrmaRespondida = array_diff($arrIdRespondidoPorDocumento[(int)$objCtrlDemandaDTO->getDblIdDocumento()] ?? [], [$numIdCtrlDemanda]);
				$arrResumo['bolExisteRespostaMerito'] = $arrResumo['bolExisteRespostaMerito'] || ($strClassificacao === self::ITEM_ICONE_PENDENTE && count($arrIdIrmaRespondida) > 0);
			}
		}

		$arrResumo['strResumoDemandas'] = $arrResumo['numDemandasRespondidas'] . '/' . $arrResumo['numTotalDemandas'];
		$arrResumo['strUnidadesDemanda'] = implode(', ', array_keys($arrResumo['arrUnidadesDemanda']));
		$arrResumo['bolProcessoConcluido'] = (
			$arrResumo['numTotalDemandas'] > 0 &&
			$arrResumo['numDemandasPendentes'] === 0
		);

		return $arrResumo;
	}

	/**
	 * Retorna o texto consolidado dos próximos prazos pendentes do processo
	 *
	 * @param MdRiCadastroDTO[] $arrObjCadastroDTO
	 * @return string
	 */
	protected function getTextoProximosPrazosTooltipProcessoConectado(array $arrObjCadastroDTO): string
	{
		$arrItensPrazo = $this->_coletarItensPrazoTooltipProcesso($arrObjCadastroDTO);
		if (count($arrItensPrazo) === 0) {
			return '';
		}

		usort($arrItensPrazo, static function (array $arrItemA, array $arrItemB): int {
			return strcmp((string)$arrItemA['datPrazo'], (string)$arrItemB['datPrazo']);
		});

		$arrLinhas = ["\nPróximo(s) Prazo(s):"];
		$numMaxItens = min(5, count($arrItensPrazo));
		for ($i = 0; $i < $numMaxItens; $i++) {
			$arrLinhas[] = $this->_formatarLinhaPrazoTooltip($arrItensPrazo[$i]);
		}

		if (count($arrItensPrazo) > 5) {
			$arrLinhas[] = '...';
		}

		return implode("\n", $arrLinhas);
	}

	/**
	 * Retorna os blocos de próximos prazos, um por Controle de Demandas do processo
	 *
	 * O separador entre blocos fica a cargo de quem exibe: a árvore usa o title nativo
	 * do browser, que é texto puro, e a listagem usa tooltip que renderiza HTML
	 *
	 * @param MdRiCadastroDTO[] $arrObjCadastroDTO
	 * @return string[]
	 */
	protected function getBlocosPrazoTooltipProcessoConectado(array $arrObjCadastroDTO): array
	{
		$arrObjCadastroValidoDTO = [];
		foreach ($arrObjCadastroDTO as $objCadastroDTO) {
			if ($objCadastroDTO instanceof MdRiCadastroDTO) {
				$arrObjCadastroValidoDTO[] = $objCadastroDTO;
			}
		}

		// Com um único controle o título do tooltip ja identifica qual e, sem repetir o nome
		$bolIdentificarBloco = count($arrObjCadastroValidoDTO) > 1;

		$arrBlocos = [];
		foreach ($arrObjCadastroValidoDTO as $objCadastroDTO) {
			$arrBlocos[] = $this->_montarBlocoPrazoTooltipCadastro($objCadastroDTO, $bolIdentificarBloco);
		}

		return $arrBlocos;
	}

	/**
	 * Monta o bloco de tooltip de um Controle de Demandas
	 *
	 * @param MdRiCadastroDTO $objCadastroDTO
	 * @param bool $bolIdentificar Prefixa o bloco com o nome do Tipo de Controle
	 * @return string
	 */
	private function _montarBlocoPrazoTooltipCadastro(MdRiCadastroDTO $objCadastroDTO, bool $bolIdentificar): string
	{
		$arrLinhas = [];

		if ($bolIdentificar) {
			$strNome = '';
			if ($objCadastroDTO->isSetStrNomeTipoControleDemanda()) {
				$strNome = trim((string)$objCadastroDTO->getStrNomeTipoControleDemanda());
			}

			$arrLinhas[] = $strNome !== '' ? 'Controle de Demandas: ' . $strNome : 'Controle de Demandas';
		}

		$arrLinhas[] = 'Próximo(s) Prazo(s):';

		$arrItensPrazo = $this->_coletarItensPrazoTooltipProcesso([$objCadastroDTO]);
		if (count($arrItensPrazo) === 0) {
			$arrLinhas[] = 'Nenhum prazo pendente';
			return implode("\n", $arrLinhas);
		}

		usort($arrItensPrazo, static function (array $arrItemA, array $arrItemB): int {
			return strcmp((string)$arrItemA['datPrazo'], (string)$arrItemB['datPrazo']);
		});

		$numMaxItens = min(3, count($arrItensPrazo));
		for ($i = 0; $i < $numMaxItens; $i++) {
			$arrLinhas[] = $this->_formatarLinhaPrazoTooltip($arrItensPrazo[$i]);
		}

		if (count($arrItensPrazo) > 3) {
			$arrLinhas[] = '...';
		}

		return implode("\n", $arrLinhas);
	}

	/**
	 * Adiciona itens únicos em um resumo textual separado por vírgulas
	 *
	 * @param array $arrDestino
	 * @param string $strLista
	 * @return void
	 */
	private function _adicionarItensResumo(array &$arrDestino, string $strLista): void
	{
		$arrItens = explode(',', $strLista);
		foreach ($arrItens as $strItem) {
			$strItem = trim($strItem);
			if ($strItem !== '') {
				$arrDestino[$strItem] = true;
			}
		}
	}

	/**
	 * Coleta os itens de prazo pendente do processo para exibição no tooltip
	 *
	 * @param MdRiCadastroDTO[] $arrObjCadastroDTO
	 * @return array
	 */
	private function _coletarItensPrazoTooltipProcesso(array $arrObjCadastroDTO): array
	{
		$arrItensPrazo = [];
		$datHoje = InfraData::getStrDataAtual();
		$arrCtrlDemandaPorCadastro = [];

		foreach ($arrObjCadastroDTO as $objCadastroDTO) {
			if (!($objCadastroDTO instanceof MdRiCadastroDTO) || !$objCadastroDTO->isSetNumIdMdRiCadastro()) {
				continue;
			}

			$numIdMdRiCadastro = (int)$objCadastroDTO->getNumIdMdRiCadastro();
			if ($numIdMdRiCadastro <= 0) {
				continue;
			}

			$arrCtrlDemandaPorCadastro[] = [$objCadastroDTO, $this->_listarDemandasProcessoParaIcone($numIdMdRiCadastro)];
		}

		$arrNumeroPorDocumento = $this->_listarNumerosDocumentoCtrlDemanda($arrCtrlDemandaPorCadastro);
		$arrIdCtrlComRespostaMerito = $this->_listarIdsCtrlDemandaComRespostaMerito($arrCtrlDemandaPorCadastro);

		foreach ($arrCtrlDemandaPorCadastro as [$objCadastroDTO, $arrObjCtrlDemandaDTO]) {
			if (count($arrObjCtrlDemandaDTO) === 0) {
				$this->_coletarPrazoCadastroLegado($arrItensPrazo, $objCadastroDTO, $datHoje);
				continue;
			}

			foreach ($arrObjCtrlDemandaDTO as $objCtrlDemandaDTO) {
				if ($objCtrlDemandaDTO instanceof MdRiCtrlDemandaDTO) {
					$strDocumento = $arrNumeroPorDocumento[(int)$objCtrlDemandaDTO->getDblIdDocumento()] ?? '';
					$bolRespostaMerito = isset($arrIdCtrlComRespostaMerito[(int)$objCtrlDemandaDTO->getNumIdMdRiCtrlDemanda()]);
					$this->_coletarPrazoDemandaControle($arrItensPrazo, $objCtrlDemandaDTO, $bolRespostaMerito, $strDocumento, $datHoje);
				}
			}
		}

		return $arrItensPrazo;
	}

	private function _listarDemandasProcessoParaIcone(int $numIdMdRiCadastro): array
	{
		$objCtrlDemandaRN = new MdRiCtrlDemandaRN();
		return $objCtrlDemandaRN->listarPorCadastro($numIdMdRiCadastro);
	}

	private function _coletarPrazoCadastroLegado(array &$arrItensPrazo, MdRiCadastroDTO $objCadastroDTO, string $datHoje): void
	{
		$numIdMdRiCadastro = (int)$objCadastroDTO->getNumIdMdRiCadastro();
		if ($this->getStatusRespostaDemanda($numIdMdRiCadastro) !== MdRiRespostaRN::$RESPOSTA_EXISTENTE) {
			$this->_adicionarItemPrazoTooltip(
				$arrItensPrazo,
				(string)$objCadastroDTO->getDtaDataPrazo(),
				'Demanda',
				trim($this->getListaUnidadesResponsaveisPorDemanda($numIdMdRiCadastro)),
				$datHoje
			);
		}
	}

	private function _coletarPrazoDemandaControle(array &$arrItensPrazo, MdRiCtrlDemandaDTO $objCtrlDemandaDTO, bool $bolRespostaMerito, string $strDocumento, string $datHoje): void
	{
		$numIdCtrlDemanda = (int)$objCtrlDemandaDTO->getNumIdMdRiCtrlDemanda();
		if ($numIdCtrlDemanda <= 0 || $this->_classificarItemControleIcone($objCtrlDemandaDTO, $bolRespostaMerito) !== self::ITEM_ICONE_PENDENTE) {
			return;
		}

		$this->_adicionarItemPrazoTooltip(
			$arrItensPrazo,
			(string)$objCtrlDemandaDTO->getDthDataFinalResposta(),
			$this->_prefixarDocumentoIdentificador($strDocumento, $this->_getIdentificadorDemandaControle($objCtrlDemandaDTO)),
			$this->_getListaUnidadesResponsaveisPorCtrlDemanda($numIdCtrlDemanda),
			$datHoje
		);
	}

	private function _adicionarItemPrazoTooltip(array &$arrItensPrazo, string $strPrazoBruto, string $strIdentificador, string $strUnidades, string $datHoje): void
	{
		$datPrazo = substr(trim($strPrazoBruto), 0, 10);
		if ($datPrazo === '') {
			return;
		}

		$numDiasDiferenca = InfraData::compararDatas($datPrazo, $datHoje);
		$strSituacao = '';
		$numDiasExibicao = abs((int)$numDiasDiferenca);
		if ($numDiasDiferenca > 0) {
			$strSituacao = 'atrasado ' . $numDiasExibicao . 'd';
		} elseif ($numDiasExibicao <= 10) {
			$strSituacao = 'restante ' . $numDiasExibicao . 'd';
		}

		$arrItensPrazo[] = [
			'datPrazo' => $datPrazo,
			'strIdentificador' => trim($strIdentificador),
			'strUnidades' => trim($strUnidades),
			'strSituacao' => $strSituacao
		];
	}

	private function _formatarLinhaPrazoTooltip(array $arrItemPrazo): string
	{
		$strDataFormatada = substr(trim((string)$arrItemPrazo['datPrazo']), 0, 10);
		$strIdentificador = trim((string)$arrItemPrazo['strIdentificador']);
		$strUnidades = trim((string)$arrItemPrazo['strUnidades']);
		$strLinha = $strDataFormatada . ' (';
		if ($strIdentificador !== '') {
			$strLinha .= $strIdentificador;
			if ($strUnidades !== '') {
				$strLinha .= ': ';
			}
		}
		$strLinha .= $strUnidades;
		$strLinha .= ')';
		if (trim((string)$arrItemPrazo['strSituacao']) !== '') {
			$strLinha .= ' ' . trim((string)$arrItemPrazo['strSituacao']);
		}
		return $strLinha;
	}

	private function _getIdentificadorDemandaControle(MdRiCtrlDemandaDTO $objCtrlDemandaDTO): string
	{
		if ($objCtrlDemandaDTO->isSetStrIdentificacao() && trim((string)$objCtrlDemandaDTO->getStrIdentificacao()) !== '') {
			return trim((string)$objCtrlDemandaDTO->getStrIdentificacao());
		}
		if ($objCtrlDemandaDTO->isSetStrNomeTipoDemanda() && trim((string)$objCtrlDemandaDTO->getStrNomeTipoDemanda()) !== '') {
			return trim((string)$objCtrlDemandaDTO->getStrNomeTipoDemanda());
		}
		if ($objCtrlDemandaDTO->isSetStrResumo() && trim((string)$objCtrlDemandaDTO->getStrResumo()) !== '') {
			return trim((string)$objCtrlDemandaDTO->getStrResumo());
		}
		return 'Demanda';
	}

	/**
	 * Busca de uma vez o número SEI dos documentos dos controles, indexado pelo id do documento
	 *
	 * @param array $arrCtrlDemandaPorCadastro Pares [MdRiCadastroDTO, MdRiCtrlDemandaDTO[]]
	 * @return array<int, string>
	 */
	private function _listarNumerosDocumentoCtrlDemanda(array $arrCtrlDemandaPorCadastro): array
	{
		$arrIdsDocumento = [];
		foreach ($arrCtrlDemandaPorCadastro as [, $arrObjCtrlDemandaDTO]) {
			foreach ($arrObjCtrlDemandaDTO as $objCtrlDemandaDTO) {
				if ($objCtrlDemandaDTO instanceof MdRiCtrlDemandaDTO && (int)$objCtrlDemandaDTO->getDblIdDocumento() > 0) {
					$arrIdsDocumento[(int)$objCtrlDemandaDTO->getDblIdDocumento()] = true;
				}
			}
		}

		if (count($arrIdsDocumento) === 0) {
			return [];
		}

		$objDocumentoDTO = new DocumentoDTO();
		$objDocumentoDTO->retDblIdDocumento();
		$objDocumentoDTO->retStrProtocoloDocumentoFormatado();
		$objDocumentoDTO->setDblIdDocumento(array_keys($arrIdsDocumento), InfraDTO::$OPER_IN);

		$arrNumeroPorDocumento = [];
		foreach ((new DocumentoRN())->listarRN0008($objDocumentoDTO) as $objDocumentoItemDTO) {
			$arrNumeroPorDocumento[(int)$objDocumentoItemDTO->getDblIdDocumento()] = trim((string)$objDocumentoItemDTO->getStrProtocoloDocumentoFormatado());
		}

		return $arrNumeroPorDocumento;
	}

	/**
	 * Monta o identificador do prazo no formato "Documento - Identificação"
	 *
	 * @param string $strDocumento Número SEI do documento do controle, vazio quando não encontrado
	 * @param string $strIdentificador
	 * @return string
	 */
	private function _prefixarDocumentoIdentificador(string $strDocumento, string $strIdentificador): string
	{
		if ($strDocumento === '') {
			return $strIdentificador;
		}

		return $strDocumento . ' - ' . $strIdentificador;
	}

	private function _agregarDemandaCadastroLegadoResumo(array &$arrResumo, MdRiCadastroDTO $objCadastroDTO, string $datHoje): void
	{
		$numIdMdRiCadastro = (int)$objCadastroDTO->getNumIdMdRiCadastro();
		$arrResumo['numTotalDemandas']++;
		$strStatusResposta = $this->getStatusRespostaDemanda($numIdMdRiCadastro);
		if ($strStatusResposta === MdRiRespostaRN::$RESPOSTA_EXISTENTE) {
			$arrResumo['bolExisteRespostaMerito'] = true;
			$arrResumo['numDemandasRespondidas']++;
		} else {
			$arrResumo['bolExistePendencia'] = true;
			$arrResumo['numDemandasPendentes']++;
			$this->_adicionarItensResumo($arrResumo['arrUnidadesDemanda'], trim($this->getListaUnidadesResponsaveisPorDemanda($numIdMdRiCadastro)));
			$datPrazoDemanda = $objCadastroDTO->getDtaDataPrazo();
			if (!empty($datPrazoDemanda)) {
				$numIntervaloDemanda = InfraData::compararDatas($datPrazoDemanda, $datHoje);
				if ($numIntervaloDemanda > 0) {
					$arrResumo['bolExistePendenciaVencida'] = true;
					$arrResumo['numDemandasPendentesVencidas']++;
				} else {
					$arrResumo['bolExistePendenciaVigente'] = true;
					$arrResumo['numDemandasPendentesVigentes']++;
				}
			}
		}
	}

	/**
	 * Soma o item do Controle sobre a Demanda nos contadores do resumo do ícone
	 *
	 * @return string Classificação do item, uma das constantes ITEM_ICONE_*
	 */
	private function _agregarDemandaControleResumo(array &$arrResumo, MdRiCtrlDemandaDTO $objCtrlDemandaDTO, bool $bolRespostaMerito, string $datHoje): string
	{
		$numIdCtrlDemanda = (int)$objCtrlDemandaDTO->getNumIdMdRiCtrlDemanda();
		$arrResumo['numTotalDemandas']++;

		$strClassificacao = $this->_classificarItemControleIcone($objCtrlDemandaDTO, $bolRespostaMerito);
		if ($strClassificacao === self::ITEM_ICONE_RESPONDIDO) {
			$arrResumo['numDemandasRespondidas']++;
			return $strClassificacao;
		}

		if ($strClassificacao === self::ITEM_ICONE_SEM_PRAZO) {
			// Sem prazo de resposta conta como respondida, sem marcar resposta de mérito
			$arrResumo['numDemandasRespondidas']++;
			$arrResumo['bolExisteDemandaSemPrazoSemResposta'] = true;
			return $strClassificacao;
		}

		$arrResumo['bolExistePendencia'] = true;
		$arrResumo['numDemandasPendentes']++;
		$this->_adicionarItensResumo($arrResumo['arrUnidadesDemanda'], $this->_getListaUnidadesResponsaveisPorCtrlDemanda($numIdCtrlDemanda));
		$datPrazoDemanda = $objCtrlDemandaDTO->getDthDataFinalResposta();
		if (!empty($datPrazoDemanda) && InfraData::compararDatas(substr($datPrazoDemanda, 0, 10), $datHoje) > 0) {
			$arrResumo['bolExistePendenciaVencida'] = true;
			$arrResumo['numDemandasPendentesVencidas']++;
			return $strClassificacao;
		}

		// Pendente sem data de prazo também fica no prazo
		$arrResumo['bolExistePendenciaVigente'] = true;
		$arrResumo['numDemandasPendentesVigentes']++;
		return $strClassificacao;
	}

	private const ITEM_ICONE_RESPONDIDO = 'RESPONDIDO';
	private const ITEM_ICONE_SEM_PRAZO = 'SEM_PRAZO';
	private const ITEM_ICONE_PENDENTE = 'PENDENTE';

	/**
	 * Classifica o item do Controle sobre a Demanda para o ícone e o tooltip de prazos
	 *
	 * Vale a resposta de mérito e depois a falta de prazo. A Situação do item não muda o ícone.
	 *
	 * @param MdRiCtrlDemandaDTO $objCtrlDemandaDTO
	 * @param bool $bolRespostaMerito
	 * @return string Uma das constantes ITEM_ICONE_*
	 */
	private function _classificarItemControleIcone(MdRiCtrlDemandaDTO $objCtrlDemandaDTO, bool $bolRespostaMerito): string
	{
		if ($bolRespostaMerito) {
			return self::ITEM_ICONE_RESPONDIDO;
		}

		return $this->_isDemandaSemPrazoResposta($objCtrlDemandaDTO) ? self::ITEM_ICONE_SEM_PRAZO : self::ITEM_ICONE_PENDENTE;
	}

	/**
	 * Ids dos Tipos de Controle dos itens que indicam resposta parcial só entre demandas do mesmo documento, em uma consulta só
	 *
	 * @param array $arrCtrlDemandaPorCadastro Pares [MdRiCadastroDTO, MdRiCtrlDemandaDTO[]]
	 * @return array<int, true>
	 */
	private function _listarIdsTipoControleParcialMesmoDocumento(array $arrCtrlDemandaPorCadastro): array
	{
		$arrIdTipoControle = [];
		foreach ($arrCtrlDemandaPorCadastro as [, $arrObjCtrlDemandaDTO]) {
			foreach ($arrObjCtrlDemandaDTO as $objCtrlDemandaDTO) {
				if ($objCtrlDemandaDTO instanceof MdRiCtrlDemandaDTO && (int)$objCtrlDemandaDTO->getNumIdTipoControleDemandaCadastro() > 0) {
					$arrIdTipoControle[] = (int)$objCtrlDemandaDTO->getNumIdTipoControleDemandaCadastro();
				}
			}
		}
		if (count($arrIdTipoControle) === 0) {
			return [];
		}

		$objTipoControleDTO = new MdRiTipoControleDemandaDTO();
		$objTipoControleDTO->setNumIdTipoControleDemanda(array_values(array_unique($arrIdTipoControle)), InfraDTO::$OPER_IN);
		$objTipoControleDTO->setStrParcialMesmoDocumento('S');
		$objTipoControleDTO->retNumIdTipoControleDemanda();

		$arrRet = [];
		foreach (MdRiTipoControleDemandaRN::getInstance()->listar($objTipoControleDTO) as $objTipoControleDTO) {
			$arrRet[(int)$objTipoControleDTO->getNumIdTipoControleDemanda()] = true;
		}
		return $arrRet;
	}

	/**
	 * Ids dos Controles sobre a Demanda com resposta de mérito, em uma consulta só
	 *
	 * @param array $arrCtrlDemandaPorCadastro Pares [MdRiCadastroDTO, MdRiCtrlDemandaDTO[]]
	 * @return array<int, true>
	 */
	private function _listarIdsCtrlDemandaComRespostaMerito(array $arrCtrlDemandaPorCadastro): array
	{
		$arrIdCtrlDemanda = [];
		foreach ($arrCtrlDemandaPorCadastro as [, $arrObjCtrlDemandaDTO]) {
			foreach ($arrObjCtrlDemandaDTO as $objCtrlDemandaDTO) {
				if ($objCtrlDemandaDTO instanceof MdRiCtrlDemandaDTO) {
					$arrIdCtrlDemanda[] = (int)$objCtrlDemandaDTO->getNumIdMdRiCtrlDemanda();
				}
			}
		}
		if (count($arrIdCtrlDemanda) === 0) {
			return [];
		}

		$objRespostaDTO = new MdRiRespostaDTO();
		$objRespostaDTO->setNumIdMdRiCtrlDemanda(array_values(array_unique($arrIdCtrlDemanda)), InfraDTO::$OPER_IN);
		$objRespostaDTO->setStrSinMerito('S');
		$objRespostaDTO->retNumIdMdRiCtrlDemanda();

		$arrRet = [];
		foreach ((new MdRiRespostaRN())->listar($objRespostaDTO) as $objRespostaDTO) {
			$arrRet[(int)$objRespostaDTO->getNumIdMdRiCtrlDemanda()] = true;
		}
		return $arrRet;
	}

	private function _getListaUnidadesResponsaveisPorCtrlDemanda(int $numIdCtrlDemanda): string
	{
		$objRelCtrlDemUnidRN = new MdRiRelCtrlDemUnidRN();
		$objRelCtrlDemUnidDTO = new MdRiRelCtrlDemUnidDTO();
		$objRelCtrlDemUnidDTO->setNumIdMdRiCtrlDemanda($numIdCtrlDemanda);
		$objRelCtrlDemUnidDTO->retStrSiglaUnidade();
		$arrObjRelCtrlDemUnidDTO = $objRelCtrlDemUnidRN->listar($objRelCtrlDemUnidDTO);
		$arrSigla = [];
		foreach ($arrObjRelCtrlDemUnidDTO as $objRelCtrlDemUnidDTO) {
			if ($objRelCtrlDemUnidDTO instanceof MdRiRelCtrlDemUnidDTO) {
				$arrSigla[] = $objRelCtrlDemUnidDTO->getStrSiglaUnidade();
			}
		}
		return implode(', ', array_unique($arrSigla));
	}

	public const SITUACAO_CONCLUIDA = 'CONCLUIDA';
	public const SITUACAO_PARCIAL_VENCIDA = 'PARCIAL_VENCIDA';
	public const SITUACAO_PARCIAL_VIGENTE = 'PARCIAL_VIGENTE';
	public const SITUACAO_PENDENTE_VENCIDA = 'PENDENTE_VENCIDA';
	public const SITUACAO_PENDENTE_VIGENTE = 'PENDENTE_VIGENTE';
	public const SITUACAO_PENDENTE_SEM_PRAZO = 'PENDENTE_SEM_PRAZO';
	public const SITUACAO_SEM_SOLICITACAO = 'SEM_SOLICITACAO';
	public const SITUACAO_AGUARDANDO_RESPOSTA = 'AGUARDANDO_RESPOSTA';
	public const SITUACAO_PARCIAL_SEM_PRAZO = 'PARCIAL_SEM_PRAZO';

	/**
	 * Deriva o estado consolidado da situação a partir do resumo dos ícones
	 *
	 * @param array $arrResumo Retorno de getResumoSituacaoIconesProcesso()
	 * @return string Uma das constantes SITUACAO_*
	 */
	public static function obterEstadoSituacao(array $arrResumo): string
	{
		if (!empty($arrResumo['bolProcessoConcluido'])) {
			if (empty($arrResumo['bolExisteDemandaSemPrazoSemResposta'])) {
				return self::SITUACAO_CONCLUIDA;
			}
			return !empty($arrResumo['bolExisteRespostaMerito']) ? self::SITUACAO_PARCIAL_SEM_PRAZO : self::SITUACAO_AGUARDANDO_RESPOSTA;
		}

		if (!empty($arrResumo['bolExistePendenciaVencida']) && !empty($arrResumo['bolExisteRespostaMerito'])) {
			return self::SITUACAO_PARCIAL_VENCIDA;
		}

		if (!empty($arrResumo['bolExistePendenciaVigente']) && !empty($arrResumo['bolExisteRespostaMerito'])) {
			return self::SITUACAO_PARCIAL_VIGENTE;
		}

		if (!empty($arrResumo['bolExistePendenciaVencida'])) {
			return self::SITUACAO_PENDENTE_VENCIDA;
		}

		if (!empty($arrResumo['bolExistePendenciaVigente'])) {
			return self::SITUACAO_PENDENTE_VIGENTE;
		}

		return self::SITUACAO_PENDENTE_SEM_PRAZO;
	}

	/**
	 * Texto da coluna Situação na listagem de Controles de Demandas do Processo
	 *
	 * @param string $strEstado Constante SITUACAO_*
	 * @return string
	 */
	public static function obterTextoSituacao(string $strEstado): string
	{
		switch ($strEstado) {
			case self::SITUACAO_CONCLUIDA:
				return 'Respondida';

			case self::SITUACAO_PARCIAL_VENCIDA:
			case self::SITUACAO_PARCIAL_VIGENTE:
			case self::SITUACAO_PARCIAL_SEM_PRAZO:
				return 'Parcialmente Respondida';

			case self::SITUACAO_AGUARDANDO_RESPOSTA:
				return 'Aguardando Resposta';

			case self::SITUACAO_SEM_SOLICITACAO:
				return 'Sem solicitações';

			default:
				return 'Não Respondida';
		}
	}

	/**
	 * Lista os Controles de Demandas do processo visíveis para o usuário logado,
	 * já com Documentos Principais da Demanda e Situação preenchidos
	 *
	 * @param array $arrParametros ['idProcedimento' => int]
	 * @return MdRiCadastroDTO[]
	 */
	protected function listarControlesProcessoConectado(array $arrParametros): array
	{
		$numIdProcedimento = isset($arrParametros['idProcedimento']) ? (int)$arrParametros['idProcedimento'] : 0;

		$objDTO = new MdRiCadastroDTO();
		$objDTO->retNumIdMdRiCadastro();
		$objDTO->retDblIdProcedimento();
		$objDTO->retDblIdDocumento();
		$objDTO->retDtaDataPrazo();
		$objDTO->retNumIdTipoControleDemanda();
		$objDTO->retStrNomeTipoControleDemanda();
		$objDTO->setDblIdProcedimento($numIdProcedimento);
		$objDTO->setOrdStrNomeTipoControleDemanda(InfraDTO::$TIPO_ORDENACAO_ASC);

		SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_listar', __METHOD__, $objDTO);

		if ($numIdProcedimento <= 0) {
			return [];
		}

		$this->_aplicarFiltroVisibilidadeControles($objDTO);

		$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());
		$arrObjCadastroDTO = $objBD->listar($objDTO);

		if (!is_array($arrObjCadastroDTO)) {
			return [];
		}

		$arrRotulosDocumentos = $this->_montarRotulosDocumentosPrincipais($arrObjCadastroDTO);

		foreach ($arrObjCadastroDTO as $objCadastroDTO) {
			$numIdMdRiCadastro = (int)$objCadastroDTO->getNumIdMdRiCadastro();
			$arrObjSolicitacaoDTO = $this->_listarDemandasProcessoParaIcone($numIdMdRiCadastro);
			$objCadastroDTO->setStrDocumentosDemanda($arrRotulosDocumentos[$numIdMdRiCadastro] ?? '');
			$objCadastroDTO->setStrSituacaoDemanda($this->_montarTextoSituacaoCadastro($objCadastroDTO, count($arrObjSolicitacaoDTO)));
		}

		return $arrObjCadastroDTO;
	}

	/**
	 * Restringe a listagem aos cadastros visíveis para o usuário logado
	 *
	 * @param MdRiCadastroDTO $objDTO
	 * @return void
	 */
	private function _aplicarFiltroVisibilidadeControles(MdRiCadastroDTO $objDTO): void
	{
		$objTipoControleRN = MdRiTipoControleDemandaRN::getInstance();

		if ($objTipoControleRN->isUsuarioAdministrador()) {
			return;
		}

		$numIdUnidadeAtual = (int)SessaoSEI::getInstance()->getNumIdUnidadeAtual();
		$numIdUsuario = (int)SessaoSEI::getInstance()->getNumIdUsuario();

		// Acesso por unidade vinculada ao Tipo de Controle (mesma regra do ícone do processo)
		$arrCondicoes = [];
		$arrCondicoes[] = 'md_ri_cadastro.id_md_ri_tp_ctrl_demanda IN ('
			. 'SELECT ru.id_md_ri_tp_ctrl_demanda FROM md_ri_rel_tp_ctrl_dmd_unid ru'
			. ' WHERE ru.id_unidade = ' . $numIdUnidadeAtual . ')';

		// Acesso por ser unidade responsável do cadastro (a demanda foi enviada para ela)
		$arrCondicoes[] = 'EXISTS ('
			. 'SELECT 1 FROM md_ri_rel_cad_unidade cu'
			. ' WHERE cu.id_md_ri_cadastro = md_ri_cadastro.id_md_ri_cadastro'
			. ' AND cu.id_unidade = ' . $numIdUnidadeAtual . ')';

		// Acesso por gestão do Tipo de Controle
		$arrIdsGestor = $objTipoControleRN->listarIdsGestor($numIdUsuario);

		if (is_array($arrIdsGestor) && count($arrIdsGestor) > 0) {
			$arrIdsGestor = array_map('intval', $arrIdsGestor);
			$arrCondicoes[] = 'md_ri_cadastro.id_md_ri_tp_ctrl_demanda IN (' . implode(',', $arrIdsGestor) . ')';
		}

		$objDTO->adicionarCriterioSqlNativo('(' . implode(' OR ', $arrCondicoes) . ')');
	}

	/**
	 * Monta o rótulo dos Documentos Principais da Demanda de cada cadastro, na ordem da tela de cadastro
	 *
	 * @param MdRiCadastroDTO[] $arrObjCadastroDTO
	 * @return string[] Rótulo indexado pelo id do cadastro
	 */
	private function _montarRotulosDocumentosPrincipais(array $arrObjCadastroDTO): array
	{
		$arrIdsDocumentoPorCadastro = [];

		// Documento da coluna legada md_ri_cadastro.id_documento sempre primeiro
		foreach ($arrObjCadastroDTO as $objCadastroDTO) {
			$arrIdsDocumentoPorCadastro[(int)$objCadastroDTO->getNumIdMdRiCadastro()] = [(int)$objCadastroDTO->getDblIdDocumento()];
		}

		if (count($arrIdsDocumentoPorCadastro) === 0) {
			return [];
		}

		$objRelDocumentoDTO = new MdRiRelCadastroDocumentoDTO();
		$objRelDocumentoDTO->retNumIdMdRiCadastro();
		$objRelDocumentoDTO->retDblIdDocumento();
		$objRelDocumentoDTO->setNumIdMdRiCadastro(array_keys($arrIdsDocumentoPorCadastro), InfraDTO::$OPER_IN);
		$objRelDocumentoDTO->setOrdDblIdDocumento(InfraDTO::$TIPO_ORDENACAO_ASC);

		foreach ((new MdRiRelCadastroDocumentoRN())->listar($objRelDocumentoDTO) as $objRelDocumentoItemDTO) {
			$arrIdsDocumentoPorCadastro[(int)$objRelDocumentoItemDTO->getNumIdMdRiCadastro()][] = (int)$objRelDocumentoItemDTO->getDblIdDocumento();
		}

		$arrIdsDocumento = array_unique(array_filter(array_merge(...array_values($arrIdsDocumentoPorCadastro))));
		$arrRotuloPorDocumento = [];

		if (count($arrIdsDocumento) > 0) {
			$objDocumentoDTO = new DocumentoDTO();
			$objDocumentoDTO->retDblIdDocumento();
			$objDocumentoDTO->retStrProtocoloDocumentoFormatado();
			$objDocumentoDTO->retStrNomeSerie();
			$objDocumentoDTO->setDblIdDocumento(array_values($arrIdsDocumento), InfraDTO::$OPER_IN);

			foreach ((new DocumentoRN())->listarRN0008($objDocumentoDTO) as $objDocumentoItemDTO) {
				$strNumero = trim((string)$objDocumentoItemDTO->getStrProtocoloDocumentoFormatado());
				$strSerie = trim((string)$objDocumentoItemDTO->getStrNomeSerie());

				if ($strNumero === '') {
					continue;
				}

				$arrRotuloPorDocumento[(int)$objDocumentoItemDTO->getDblIdDocumento()] = ($strSerie !== '') ? ($strNumero . ' - ' . $strSerie) : $strNumero;
			}
		}

		$arrRotulos = [];

		foreach ($arrIdsDocumentoPorCadastro as $numIdMdRiCadastro => $arrIdsDocumentoCadastro) {
			$arrRotulosCadastro = [];

			foreach (array_unique($arrIdsDocumentoCadastro) as $numIdDocumento) {
				if (isset($arrRotuloPorDocumento[$numIdDocumento])) {
					$arrRotulosCadastro[] = $arrRotuloPorDocumento[$numIdDocumento];
				}
			}

			$arrRotulos[$numIdMdRiCadastro] = implode(' / ', $arrRotulosCadastro);
		}

		return $arrRotulos;
	}

	/**
	 * Resolve o texto da coluna Situação para um cadastro
	 *
	 * @param MdRiCadastroDTO $objCadastroDTO
	 * @param int $numSolicitacoes Quantidade de solicitações do cadastro
	 * @return string
	 */
	private function _montarTextoSituacaoCadastro(MdRiCadastroDTO $objCadastroDTO, int $numSolicitacoes): string
	{
		$arrResumo = $this->getResumoSituacaoIconesProcesso([$objCadastroDTO]);
		$strEstado = self::obterEstadoSituacao($arrResumo);

		if ($numSolicitacoes === 0 && $strEstado === self::SITUACAO_PENDENTE_SEM_PRAZO) {
			$strEstado = self::SITUACAO_SEM_SOLICITACAO;
		}

		return self::obterTextoSituacao($strEstado);
	}

	/**
	 * Impede mais de um Controle de Demandas do mesmo Tipo no mesmo processo
	 *
	 * @param MdRiCadastroDTO $objDTO
	 * @param InfraException $objInfraException
	 * @return void
	 */
	private function _validarUnicidadeTipoControle(MdRiCadastroDTO $objDTO, InfraException $objInfraException): void
	{
		if (!$objDTO->isSetDblIdProcedimento() || !$objDTO->isSetNumIdTipoControleDemanda()) {
			return;
		}

		$dblIdProcedimento = $objDTO->getDblIdProcedimento();
		$numIdTipoControleDemanda = (int)$objDTO->getNumIdTipoControleDemanda();

		if (empty($dblIdProcedimento) || $numIdTipoControleDemanda <= 0) {
			return;
		}

		$objFiltroDTO = new MdRiCadastroDTO();
		$objFiltroDTO->setDblIdProcedimento($dblIdProcedimento);
		$objFiltroDTO->setNumIdTipoControleDemanda($numIdTipoControleDemanda);

		// Na alteração o próprio registro não conta
		if ($objDTO->isSetNumIdMdRiCadastro() && (int)$objDTO->getNumIdMdRiCadastro() > 0) {
			$objFiltroDTO->setNumIdMdRiCadastro((int)$objDTO->getNumIdMdRiCadastro(), InfraDTO::$OPER_DIFERENTE);
		}

		$objBD = new MdRiCadastroBD($this->getObjInfraIBanco());

		if ($objBD->contar($objFiltroDTO) > 0) {
			$objInfraException->adicionarValidacao('Já existe um Controle de Demandas deste Tipo neste processo.');
		}
	}
}
