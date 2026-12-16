<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

/**
 * Camada de interface (INT) do Cadastro de Controle de Demandas.
 */
class MdRiCadastroINT extends InfraINT
{

    /**
     * Autocomplete de UF
     *
     * @param string $strPalavrasPesquisa Termo de pesquisa
     * @return UfDTO[]|UfDTO
     */
    public static function autoCompletarUf(?string $strPalavrasPesquisa)
    {

        $objUfDTO = new UfDTO();
        $objUfDTO->retNumIdUf();
        $objUfDTO->retStrSigla();
        $objUfDTO->retStrNome();
        $objUfDTO->retStrPais();
        $objUfDTO->retNumCodigoIbge();
        $objUfDTO->setOrdStrNome(InfraDTO::$TIPO_ORDENACAO_ASC);

        $objUfRN     = new UfRN();
        $arrObjUfDTO = $objUfRN->listarRN0401($objUfDTO);

        $strPalavrasPesquisa = trim($strPalavrasPesquisa);
        if ($strPalavrasPesquisa != '') {
            $ret                 = [];
            $strPalavrasPesquisa = strtolower($strPalavrasPesquisa);
            foreach ($arrObjUfDTO as $objUfDTO) {
                if (strpos(strtolower(self::formatarEstadoSigla($objUfDTO->getStrNome(), $objUfDTO->getStrSigla())), $strPalavrasPesquisa) !== false) {
                    $objUfDTO->setStrSigla(self::formatarEstadoSigla($objUfDTO->getStrNome(), $objUfDTO->getStrSigla()));
                    $ret[] = $objUfDTO;
                }
            }
        } else {
            $ret = $objUfDTO;
        }

        return $ret;
    }

    /**
     * Formata o texto exibido no autocomplete de UF
     *
     * @param string $estado Nome do estado
     * @param string $sigla Sigla da UF
     * @return string
     */
    public static function formatarEstadoSigla(string $estado, string $sigla): string
    {
        return $estado . ' (' . $sigla . ')';
    }

    /**
	 * Autocomplete de município (CidadeRN)
     *
     * @param string $strPalavrasPesquisa Termo de pesquisa
	 * @param string $estados Lista de ids de UF separados por vírgula
     * @return CidadeDTO[]|CidadeDTO|null
     */
    public static function municipioAutoCompletar(?string $strPalavrasPesquisa, ?string $estados)
    {
        $objCidadeDTO = new CidadeDTO();
        $objCidadeDTO->retNumIdCidade();
        $objCidadeDTO->retStrNome();
        $objCidadeDTO->retStrSiglaUf();

        $strEstados = trim((string)$estados);
        if ($strEstados === '') {
            return null;
        }

        $arrEstados = explode(',', $strEstados);
        $arrEstadosTmp = [];
        foreach ($arrEstados as $numIdUf) {
            $numIdUf = (int)$numIdUf;
            if ($numIdUf > 0) {
                $arrEstadosTmp[] = $numIdUf;
            }
        }
        $arrEstadosTmp = array_values(array_unique($arrEstadosTmp));
        if (count($arrEstadosTmp) === 0) {
            return null;
        }
        $objCidadeDTO->setNumIdUf($arrEstadosTmp, InfraDTO::$OPER_IN);

        $objCidadeRN     = new CidadeRN();
        $objCidadeDTO->setOrd('Nome', InfraDTO::$TIPO_ORDENACAO_ASC);
        $arrObjCidadeDTO = $objCidadeRN->listarRN0410($objCidadeDTO);

        $strPalavrasPesquisa = trim($strPalavrasPesquisa);
        if ($strPalavrasPesquisa != '') {
            $ret                 = [];
            $strPalavrasPesquisa = strtolower($strPalavrasPesquisa);
            foreach ($arrObjCidadeDTO as $objCidadeDTO) {
                if (strpos(strtolower($objCidadeDTO->getStrNome()), $strPalavrasPesquisa) !== false) {
                    $objCidadeDTO->setStrNome( $objCidadeDTO->getStrNome() . ' (' . $objCidadeDTO->getStrSiglaUf(). ')');
                    $ret[] = $objCidadeDTO;
                }
            }
        } else {
            $objCidadeDTO->setStrNome( $objCidadeDTO->getStrNome() . ' (' . $objCidadeDTO->getStrSiglaUf(). ')');
            $ret = $objCidadeDTO;
        }

        return $ret;

    }

    /**
     * Lista cidades por UF
     *
     * @param int $numIdUf
     * @return CidadeDTO[]
     */
    public static function listarCidadesPorUf(int $numIdUf): array
    {
        if ($numIdUf <= 0) {
            return [];
        }

        $objCidadeDTO = new CidadeDTO();
        $objCidadeDTO->retNumIdCidade();
        $objCidadeDTO->retStrNome();
        $objCidadeDTO->setNumIdUf($numIdUf);
        $objCidadeDTO->setOrdStrSinCapital(InfraDTO::$TIPO_ORDENACAO_DESC);
        $objCidadeDTO->setOrd('Nome', InfraDTO::$TIPO_ORDENACAO_ASC);

        $objCidadeRN = new CidadeRN();
        $arrObjCidadeDTO = $objCidadeRN->listarRN0410($objCidadeDTO);
        return is_array($arrObjCidadeDTO) ? $arrObjCidadeDTO : [];
    }

    /**
	 * Salva ids de UF na sessão para filtro no frontend.
     *
     * @param string $estados
     * @return string XML
     */
    public static function salvarEstadosSessao(?string $estados): string
    {
        $estados = (string)$estados;
        SessaoSEI::getInstance()->setAtributo('ri_estados_demanda_externa', $estados);
        $xml = '<Documento>\n';
        $xml .= '<Success>';
        $xml .= 'S';
        $xml .= '</Success>\n';
        $xml .= '</Documento>';

        return $xml;

    }

    /**
     * Monta select dos Tipos de Contato vinculados ao Tipo de Controle de Demandas
     *
     * @param string $strPrimeiroItemValor
     * @param string $strPrimeiroItemDescricao
     * @param string|int|null $strValorItemSelecionado
     * @param int $numIdTipoControleDemanda
     * @return string
     */
    public static function montarSelectTipoContato(?string $strPrimeiroItemValor, ?string $strPrimeiroItemDescricao, $strValorItemSelecionado, int $numIdTipoControleDemanda): string
    {
        $strPrimeiroItemValor = (string)$strPrimeiroItemValor;
        $strPrimeiroItemDescricao = (string)$strPrimeiroItemDescricao;

        $arrObjRelTipoControleContDTO = [];
        if ($numIdTipoControleDemanda > 0) {
            $objRelTipoControleContDTO = new MdRiRelTipoControleDemandaContDTO();
            $objRelTipoControleContDTO->retNumIdTipoContato();
            $objRelTipoControleContDTO->retStrNomeContato();
            $objRelTipoControleContDTO->setNumIdTipoControleDemanda($numIdTipoControleDemanda);
            $objRelTipoControleContDTO->setOrdStrNomeContato(InfraDTO::$TIPO_ORDENACAO_ASC);
            $arrObjRelTipoControleContDTO = MdRiRelTipoControleDemandaContRN::getInstance()->listar($objRelTipoControleContDTO);
        }

        return parent::montarSelectArrInfraDTO($strPrimeiroItemValor, $strPrimeiroItemDescricao, $strValorItemSelecionado, $arrObjRelTipoControleContDTO, 'IdTipoContato', 'NomeContato');

    }

    /**
     * Gera XML com os demandantes de todos os documentos do grid, sem repetir contato
     *
     * @param array $arrIdDocumento ids de documento recebidos do POST
     * @return string XML
     */
    public static function gerarXmlDadosDemandante(array $arrIdDocumento): string
    {
        $arrIdDocumento = array_values(array_unique(array_filter(array_map(static fn($valor) => is_scalar($valor) ? (int)$valor : 0, $arrIdDocumento), static fn(int $numIdDocumento) => $numIdDocumento > 0)));
        $dados = [$arrIdDocumento, false, false];
        $arrDadosGridDemandante = [];

        $objDemandaExternaRIRN  = new MdRiCadastroRN();
        $arrDadosGridDemandante = $objDemandaExternaRIRN->preencherDadosDemandante($dados);

        $xml = '<Dados>';
        if (is_array($arrDadosGridDemandante) && isset($arrDadosGridDemandante['msgErro']) && trim((string)$arrDadosGridDemandante['msgErro']) !== '') {
            $xml .= '<Mensagem>' . PaginaSEI::tratarHTML((string)$arrDadosGridDemandante['msgErro']) . '</Mensagem>';
            $arrDadosGridDemandante = $arrDadosGridDemandante['demandantes'] ?? [];
        }
        if (is_array($arrDadosGridDemandante) && count($arrDadosGridDemandante) > 0) {
            foreach ($arrDadosGridDemandante as $arrDados) {
                // Envelopando cada registro com a tag <Demandante>
                $xml .= '<Demandante>';
                $xml .= '<IdContato>' . $arrDados['idContato'] . '</IdContato>';
                $xml .= '<PJ>' . $arrDados['PJ'] . '</PJ>';
                $xml .= '<TipoContato>' . $arrDados['tipoContato'] . '</TipoContato>';
                $xml .= '<NomeContato>' . $arrDados['nomeContato'] . '</NomeContato>';
                $xml .= '<UfContato>' . $arrDados['ufContato'] . '</UfContato>';
                $xml .= '<MunicipioContato>' . $arrDados['municipioContato'] . '</MunicipioContato>';
                $xml .= '<UrlDemandante>' . $arrDados['urlDemandante'] . '</UrlDemandante>';
                $xml .= '</Demandante>';
            }
        }
        $xml .= '</Dados>';

        return $xml;
    }

    /**
     * Valida todos os demandantes do grid e retorna XML com uma mensagem por demandante com pendência
     *
     * @param array $arrIdContato ids de contato recebidos do POST
     * @return string XML
     */
    public static function retornaXmlValidarDemandantes(array $arrIdContato): string
    {
        $arrIdContato = array_values(array_unique(array_filter(array_map(static fn($valor) => is_scalar($valor) ? (int)$valor : 0, $arrIdContato), static fn(int $numIdContato) => $numIdContato > 0)));
        $arrMensagens = (new MdRiCadastroRN())->validarDemandantes($arrIdContato);

        $xml = '<Dados>';
        if (count($arrMensagens) > 0) {
            $xml .= '<Mensagem>' . PaginaSEI::tratarHTML(implode("\n\n", array_map('rtrim', $arrMensagens))) . '</Mensagem>';
        }
        $xml .= '</Dados>';

        return $xml;
    }
    
    /**
	 * Retorna mensagem padrão usada para bloquear operações em documentos vinculados ao módulo.
     *
     * @param string $dadosMsg
     * @param string $acao
     * @return string
     */
    public static function retornaMsgPadraoEventosRI(?string $dadosMsg, ?string $acao): string
    {
        $dadosMsg = (string)$dadosMsg;
        $acao = (string)$acao;

            $msg = 'Não é permitido ' . $acao . ' este documento, pois ele está registrado como ' . $dadosMsg . ' do Controle de Demandas correspondente.\n\n';
            $msg .= 'Caso seja de fato necessário ' . $acao . ' o documento, antes, deve remover o registro correspondente no âmbito do Controle de Demandas.';
        return $msg;
    }

    /**
     * Valida exclusao do cadastro verificando vinculos
    *
    * @param int $idMdRiCadastro
    * @return string XML
    */
    public static function validarExclusaoDadosDemanda(?int $idMdRiCadastro): string
    {
        $arr = array(null, (int)$idMdRiCadastro);

        $objMdRiCadastroRN  = new MdRiCadastroRN();
        $msg = $objMdRiCadastroRN->possuiVinculosRI($arr);

        $dadosRet = '<Dados>';
        if($msg != ''){
            $dadosRet .= '<Msg>'.$msg.'</Msg>';
        }
        $dadosRet .= '</Dados>';

        return $dadosRet;
    }
    
    /**
     * Retorna dados de UF a partir do id de cidade
    *
    * @param int $idCidade
    * @return CidadeDTO[]
    */
    public static function getUfPorCidade(?int $idCidade): array
    {
        $idCidade = (int)$idCidade;
        $objCidadeDTO = new CidadeDTO();
        $objCidadeDTO->retNumIdCidade();
        $objCidadeDTO->retStrNome();
        $objCidadeDTO->retStrNomeUf();
        $objCidadeDTO->retStrSiglaUf();
        $objCidadeDTO->retNumIdUf();
        $objCidadeDTO->setNumIdCidade($idCidade);

        $objCidadeRN = new CidadeRN();
        $objCidadeDTO->setOrd('Nome', InfraDTO::$TIPO_ORDENACAO_ASC);
        return $objCidadeRN->listarRN0410($objCidadeDTO);
            
    }

    /**
     * Gera o JSON (UTF-8) com dados de UF a partir do id de cidade
     *
     * Mantem o contrato atual do endpoint md_ri_uf_por_cidade
     *
     * @param int|null $idCidade
     * @return string JSON (objeto) ou 'null'
     */
    public static function gerarJsonUfPorCidade(?int $idCidade): string
    {
        $arrCidadeDTO = self::getUfPorCidade($idCidade);
        if (is_array($arrCidadeDTO) && count($arrCidadeDTO) > 0 && ($arrCidadeDTO[0] instanceof CidadeDTO)) {
            $objCidadeDTO = $arrCidadeDTO[0];

            $objRet = new stdClass();
            $objRet->cidade_nome = utf8_encode((string)$objCidadeDTO->getStrNome());
            $objRet->uf_nome = utf8_encode((string)PaginaSEI::tratarHTML($objCidadeDTO->getStrNomeUf()));
            $objRet->uf_sigla = utf8_encode((string)PaginaSEI::tratarHTML($objCidadeDTO->getStrSiglaUf()));
            $objRet->uf_id = (int)$objCidadeDTO->getNumIdUf();

            return (string)json_encode($objRet, JSON_FORCE_OBJECT);
        }

        return 'null';
    }

    /**
     * Retorna o Numero SEI do documento informado, desde que ele pertenca ao processo
     *
     * @param int|null $idDocumento
     * @param int|null $idProcedimento
     * @return string
     */
    public static function obterNumeroSeiDocumentoProcesso(?int $idDocumento, ?int $idProcedimento): string
    {
        $idDocumento = (int)$idDocumento;
        $idProcedimento = (int)$idProcedimento;

        if ($idDocumento <= 0 || $idProcedimento <= 0) {
            return '';
        }

        $objDocumentoDTO = new DocumentoDTO();
        $objDocumentoDTO->retStrProtocoloDocumentoFormatado();
        $objDocumentoDTO->setDblIdDocumento($idDocumento);
        $objDocumentoDTO->setDblIdProcedimento($idProcedimento);
        $objDocumentoDTO->setStrStaEstadoProtocolo(ProtocoloRN::$TE_DOCUMENTO_CANCELADO, InfraDTO::$OPER_DIFERENTE);

        $objDocumentoRN = new DocumentoRN();
        $objDocumentoDTO = $objDocumentoRN->consultarRN0005($objDocumentoDTO);

        return $objDocumentoDTO !== null ? (string)$objDocumentoDTO->getStrProtocoloDocumentoFormatado() : '';
    }

    /**
     * Gera o XML da validacao do Numero SEI (AJAX md_ri_validar_numero_sei)
     *
     * @param array $arrParamentros
     * @return string
     */
    public static function gerarXMLValidacaoNumeroSEI($arrParamentros)
    {
        $objNumeroSeiValidacaoRN = new MdRiNumeroSeiValidacaoRN();
        $retorno = $objNumeroSeiValidacaoRN->validarNumeroSei($arrParamentros);
        $objDocumentoDTO = $retorno['objDocumentoDTO'];
        $demandaExt = isset($arrParamentros['tela']) && $arrParamentros['tela'] == MdRiNumeroSeiValidacaoRN::TELA_DEMANDA_EXTERNA;
        $arrayDemandantes = [];

        $xml = '<Documento>\n';

        if (!InfraString::isBolVazia($retorno['msg'])) {
            $xml .= '<MsgErro>' . $retorno['msg'] . '</MsgErro>\n';
        }

        if ($retorno['valido']) {
            $xml .= '<NomeTipoDocumento>' . $objDocumentoDTO->getStrNomeSerie() . '</NomeTipoDocumento>\n';
            $xml .= '<IdTipoDocumento>' . $objDocumentoDTO->getNumIdSerie() . '</IdTipoDocumento>\n';
            $xml .= '<StaProtocoloDocumento>' . $objDocumentoDTO->getStrStaProtocoloProtocolo() . '</StaProtocoloDocumento>\n';
            $xml .= '<DataDocumento>' . $objDocumentoDTO->getDtaGeracaoProtocolo() . '</DataDocumento>\n';
            $xml .= '<IdDocumento>' . $objDocumentoDTO->getDblIdDocumento() . '</IdDocumento>\n';

            if ($demandaExt) {
                $objDemandaExternaRIRN = new MdRiCadastroRN();
                $arrayDados = [$objDocumentoDTO->getDblIdDocumento(), false, false];
                $arrayDemandantes = $objDemandaExternaRIRN->preencherDadosDemandante($arrayDados);

                if (is_array($arrayDemandantes) && isset($arrayDemandantes['msgErro']) && trim((string)$arrayDemandantes['msgErro']) !== '') {
                    $xml .= '<MsgErro>' . PaginaSEI::tratarHTML((string)$arrayDemandantes['msgErro']) . '</MsgErro>\n';
                    $arrayDemandantes = [];
                }
            }

            if (is_array($arrayDemandantes) && count($arrayDemandantes) > 0) {
                foreach ($arrayDemandantes as $arrayDemandante) {
                    $xml .= '<Demandante>';
                    $xml .= '<IdContato>' . $arrayDemandante['idContato'] . '</IdContato>\n';
                    $xml .= '<PJ>' . $arrayDemandante['PJ'] . '</PJ>\n';
                    $xml .= '<TipoContato>' . $arrayDemandante['tipoContato'] . '</TipoContato>\n';
                    $xml .= '<NomeContato>' . $arrayDemandante['nomeContato'] . '</NomeContato>\n';
                    $xml .= '<UfContato>' . $arrayDemandante['ufContato'] . '</UfContato>\n';
                    $xml .= '<MunicipioContato>' . $arrayDemandante['municipioContato'] . '</MunicipioContato>\n';
                    $xml .= '<UrlDemandante>' . $arrayDemandante['urlDemandante'] . '</UrlDemandante>\n';
                    $xml .= '</Demandante>';
                }
            }
        }

        $xml .= '</Documento>';

        return $xml;
    }

    /**
     * Gera o XML da data calculada (AJAX md_ri_calcular_dias_uteis)
     *
     * @param string|null $data
     * @return string
     */
    public static function gerarXMLDataCalculada($data): string
    {
        $xml = '<Documento>\n';
        $xml .= '<DataCalculada>' . $data . '</DataCalculada>\n';
        $xml .= '</Documento>';

        return $xml;
    }

}

