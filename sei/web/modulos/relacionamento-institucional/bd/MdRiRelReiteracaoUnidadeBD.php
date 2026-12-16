<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

/**
 * Camada de acesso a dados das unidades da Solicitacao antiga
 *
 * TODO: remover na 3.2.0, junto com as tabelas de Solicitacao (ADR-RI-005).
 */
class MdRiRelReiteracaoUnidadeBD extends InfraBD
{
	/**
	 * @param InfraIBanco $objInfraIBanco
	 */
    public function __construct(InfraIBanco $objInfraIBanco)
    {
        parent::__construct($objInfraIBanco);
    }
}
