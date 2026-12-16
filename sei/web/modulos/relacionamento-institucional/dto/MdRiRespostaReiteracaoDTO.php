<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

/**
 * DTO minimo das respostas da Solicitacao antiga (md_ri_resposta_reiteracao), usado so na exclusao de Demanda e de Controle sobre a Demanda
 *
 * TODO: remover na 3.2.0, junto com as tabelas de Solicitacao (ADR-RI-005).
 */
class MdRiRespostaReiteracaoDTO extends InfraDTO
{
    /**
     * @return string
     */
    public function getStrNomeTabela(): string
    {
        return 'md_ri_resposta_reiteracao';
    }

    /**
     * @return void
     */
    public function montar(): void
    {
        $this->adicionarAtributoTabela(InfraDTO::$PREFIXO_NUM, 'IdMdRiRespostaReiteracao', 'id_md_ri_resposta_reiteracao');
        $this->adicionarAtributoTabela(InfraDTO::$PREFIXO_NUM, 'IdMdRiRelReitDoc', 'id_md_ri_rel_reit_doc');

        $this->configurarPK('IdMdRiRespostaReiteracao', InfraDTO::$TIPO_PK_NATIVA);
    }
}
