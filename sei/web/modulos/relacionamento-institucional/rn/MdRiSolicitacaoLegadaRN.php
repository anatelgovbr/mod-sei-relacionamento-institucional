<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

/**
 * Apaga as linhas das Solicitacoes antigas antes da exclusao de Demanda e de Controle sobre a Demanda
 *
 * As tabelas de Solicitacao ficam com os dados e as FKs ate a 3.2.0 (ADR-RI-005), e as FKs barrariam a exclusao.
 * Roda na transacao de quem chama, que ja validou a permissao.
 *
 * TODO: remover na 3.2.0, junto com as tabelas de Solicitacao.
 */
class MdRiSolicitacaoLegadaRN extends InfraRN
{
	/**
	 * @return InfraIBanco
	 */
    protected function inicializarObjInfraIBanco()
    {
        return BancoSEI::getInstance();
    }

	/**
	 * @param int $numIdMdRiCadastro
	 * @return void
	 */
    public function excluirPorCadastro(int $numIdMdRiCadastro): void
    {
        $objFiltroDTO = new MdRiRelReiteracaoDocumentoDTO();
        $objFiltroDTO->setNumIdMdRiCadastro($numIdMdRiCadastro);
        $this->_excluirSolicitacoes($objFiltroDTO);
    }

	/**
	 * @param list<int> $arrIdMdRiCtrlDemanda
	 * @return void
	 */
    public function excluirPorControle(array $arrIdMdRiCtrlDemanda): void
    {
        if (count($arrIdMdRiCtrlDemanda) === 0) {
            return;
        }

        $objFiltroDTO = new MdRiRelReiteracaoDocumentoDTO();
        $objFiltroDTO->setNumIdMdRiCtrlDemanda($arrIdMdRiCtrlDemanda, InfraDTO::$OPER_IN);
        $this->_excluirSolicitacoes($objFiltroDTO);
    }

	/**
	 * Apaga as respostas, as unidades e as Solicitacoes do filtro, nessa ordem por causa das FKs
	 *
	 * @param MdRiRelReiteracaoDocumentoDTO $objFiltroDTO
	 * @return void
	 */
    private function _excluirSolicitacoes(MdRiRelReiteracaoDocumentoDTO $objFiltroDTO): void
    {
        $objSolicitacaoBD = new MdRiRelReiteracaoDocumentoBD($this->getObjInfraIBanco());
        $objFiltroDTO->retNumIdMdRiRelReitDoc();
        $arrObjSolicitacaoDTO = $objSolicitacaoBD->listar($objFiltroDTO);
        if (count($arrObjSolicitacaoDTO) === 0) {
            return;
        }

        $arrIdSolicitacao = InfraArray::converterArrInfraDTO($arrObjSolicitacaoDTO, 'IdMdRiRelReitDoc');

        $objRespostaDTO = new MdRiRespostaReiteracaoDTO();
        $objRespostaDTO->retNumIdMdRiRespostaReiteracao();
        $objRespostaDTO->setNumIdMdRiRelReitDoc($arrIdSolicitacao, InfraDTO::$OPER_IN);
        $this->_excluirLinhas(new MdRiRespostaReiteracaoBD($this->getObjInfraIBanco()), $objRespostaDTO);

        $objUnidadeDTO = new MdRiRelReiteracaoUnidadeDTO();
        $objUnidadeDTO->retNumIdMdRiRelReitUnid();
        $objUnidadeDTO->setNumIdMdRiRelReitDoc($arrIdSolicitacao, InfraDTO::$OPER_IN);
        $this->_excluirLinhas(new MdRiRelReiteracaoUnidadeBD($this->getObjInfraIBanco()), $objUnidadeDTO);

        foreach ($arrObjSolicitacaoDTO as $objSolicitacaoDTO) {
            $objSolicitacaoBD->excluir($objSolicitacaoDTO);
        }
    }

	/**
	 * @param InfraBD $objBD
	 * @param InfraDTO $objFiltroDTO
	 * @return void
	 */
    private function _excluirLinhas(InfraBD $objBD, InfraDTO $objFiltroDTO): void
    {
        foreach ($objBD->listar($objFiltroDTO) as $objDTO) {
            $objBD->excluir($objDTO);
        }
    }
}
