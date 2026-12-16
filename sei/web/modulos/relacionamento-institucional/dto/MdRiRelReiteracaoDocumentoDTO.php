<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

/**
 * DTO minimo da Solicitacao antiga (md_ri_rel_reit_doc), usado so na exclusao de Demanda e de Controle sobre a Demanda
 *
 * TODO: remover na 3.2.0, junto com as tabelas de Solicitacao (ADR-RI-005).
 */
class MdRiRelReiteracaoDocumentoDTO extends InfraDTO
{
    /**
     * @return string
     */
    public function getStrNomeTabela(): string
    {
        return 'md_ri_rel_reit_doc';
    }

    /**
     * @return void
     */
    public function montar(): void
    {
        $this->adicionarAtributoTabela(InfraDTO::$PREFIXO_NUM, 'IdMdRiRelReitDoc', 'id_md_ri_rel_reit_doc');
        $this->adicionarAtributoTabela(InfraDTO::$PREFIXO_NUM, 'IdMdRiCadastro', 'id_md_ri_cadastro');
        $this->adicionarAtributoTabela(InfraDTO::$PREFIXO_NUM, 'IdMdRiCtrlDemanda', 'id_md_ri_ctrl_demanda');

        $this->configurarPK('IdMdRiRelReitDoc', InfraDTO::$TIPO_PK_NATIVA);
    }
}
