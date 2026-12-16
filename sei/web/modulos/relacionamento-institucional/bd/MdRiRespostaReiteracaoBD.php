<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

/**
 * Camada de acesso a dados das respostas da Solicitacao antiga
 *
 * TODO: remover na 3.2.0, junto com as tabelas de Solicitacao (ADR-RI-005).
 */
class MdRiRespostaReiteracaoBD extends InfraBD
{
	/**
	 * @param InfraIBanco $objInfraIBanco
	 */
    public function __construct(InfraIBanco $objInfraIBanco)
    {
        parent::__construct($objInfraIBanco);
    }
}
