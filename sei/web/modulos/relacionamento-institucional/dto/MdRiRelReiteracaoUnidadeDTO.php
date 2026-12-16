<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

/**
 * DTO minimo das unidades da Solicitacao antiga (md_ri_rel_reit_unid), usado so na exclusao de Demanda e de Controle sobre a Demanda
 *
 * TODO: remover na 3.2.0, junto com as tabelas de Solicitacao (ADR-RI-005).
 */
class MdRiRelReiteracaoUnidadeDTO extends InfraDTO
{
    /**
     * @return string
     */
    public function getStrNomeTabela(): string
    {
        return 'md_ri_rel_reit_unid';
    }

    /**
     * @return void
     */
    public function montar(): void
    {
        $this->adicionarAtributoTabela(InfraDTO::$PREFIXO_NUM, 'IdMdRiRelReitUnid', 'id_md_ri_rel_reit_unid');
        $this->adicionarAtributoTabela(InfraDTO::$PREFIXO_NUM, 'IdMdRiRelReitDoc', 'id_md_ri_rel_reit_doc');

        $this->configurarPK('IdMdRiRelReitUnid', InfraDTO::$TIPO_PK_NATIVA);
    }
}
