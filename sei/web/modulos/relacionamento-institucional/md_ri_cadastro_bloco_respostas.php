<?php
// Fieldsets de Respostas do Cadastro, incluídos só na edição
?>
<div class="clear">&nbsp;</div>
<div class="row linha">
    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12">
        <fieldset id="fldRespDemanda" class="infraFieldset form-control">
            <legend class="infraLegend">&nbsp;Respostas à Demanda&nbsp;</legend>

            <div class="row linha">
                <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12" style="text-align:right;">
                    <button type="button" id="btnAdicionarRespDemanda" class="infraButton" onclick="mdRiRespostaAbrirModalInclusao('D');">
                        Adicionar Resposta
                    </button>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12">
                    <table class="infraTable table" summary="Respostas à Demanda" id="tbRespostasDemanda" style="display:none">
                        <thead>
                        <tr>
                            <th class="infraTh" width="16%">Identificação</th>
                            <th class="infraTh" width="13%">Documento</th>
                            <th class="infraTh" width="11%">Data do Documento</th>
                            <th class="infraTh" width="17%">Tipo de Resposta</th>
                            <th class="infraTh" width="13%">Data da Operação</th>
                            <th class="infraTh" width="8%">Usuário</th>
                            <th class="infraTh" width="8%">Unidade</th>
                            <th class="infraTh" width="14%">Ações</th>
                        </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </fieldset>
    </div>
</div>

<input type="hidden" id="hdnRespostasDemandaJson" name="hdnRespostasDemandaJson" value="<?= PaginaSEI::tratarHTML((string)$strRespostasDemandaJson) ?>"/>
