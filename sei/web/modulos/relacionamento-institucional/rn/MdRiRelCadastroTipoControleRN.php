<?php
    require_once dirname(__FILE__) . '/../../../SEI.php';

    /**
     * @since  17/10/2016
     * @author Marcelo Bezerra <marcelo.bezerra@castgroup.com.br>
     */
    class MdRiRelCadastroTipoControleRN extends InfraRN
    {

        public function __construct()
        {
            parent::__construct();
        }

        protected function inicializarObjInfraIBanco()
        {
            return BancoSEI::getInstance();
        }

        protected function cadastrarControlado(MdRiRelCadastroTipoControleDTO $objDTO)
        {
            try {
                $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD = new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco());

                return $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD->cadastrar($objDTO);

            } catch (Exception $e) {
                throw new InfraException ('Erro ao salvar.', $e);
            }
        }


        protected function alterarControlado(MdRiRelCadastroTipoControleDTO $objDTO)
        {

            try {
                $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD = new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco());

                return $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD->alterar($objDTO);

            } catch (Exception $e) {
                throw new InfraException ('Erro ao alterar.', $e);
            }
        }


        protected function consultarConectado(MdRiRelCadastroTipoControleDTO $objDTO)
        {
            try {
                $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD = new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco());

                return $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD->consultar($objDTO);

            } catch (Exception $e) {
                throw new InfraException ('Erro ao consultar.', $e);
            }
        }

        protected function listarConectado(MdRiRelCadastroTipoControleDTO $objDTO)
        {
            try {
                $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD = new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco());

                return $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD->listar($objDTO);
            } catch (Exception $e) {
                throw new InfraException ('Erro ao listar.', $e);
            }
        }

        protected function excluirControlado($arrObjRelDemandaExternaTipoControleRelacionamentoInstitucionalDTO)
        {
            try {
                $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD = new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco());

                foreach ($arrObjRelDemandaExternaTipoControleRelacionamentoInstitucionalDTO as $objDTO) {
                    $objRelDemandaExternaTipoControleRelacionamentoInstitucionalBD->excluir($objDTO);
                }

            } catch (Exception $e) {
                throw new InfraException ('Erro ao excluir.', $e);
            }
        }

        protected function contarConectado(MdRiRelCadastroTipoControleDTO $objDTO)
        {
            try {
                $objBD = new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco());

                return $objBD->contar($objDTO);

            } catch (Exception $e) {
                throw new InfraException ('Erro ao contar .', $e);
            }
        }

        /**
         * Inclui uma Referencia no Cadastro. A tela de Referencias grava cada Referencia na hora.
         *
         * @param MdRiRelCadastroTipoControleDTO $objDTO
         * @return MdRiRelCadastroTipoControleDTO
         * @throws InfraException
         */
        protected function incluirReferenciaControlado(MdRiRelCadastroTipoControleDTO $objDTO): MdRiRelCadastroTipoControleDTO
        {
            SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_alterar', __METHOD__, $objDTO);

            $this->_validarReferencia($objDTO, null);

            return (new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco()))->cadastrar($objDTO);
        }

        /**
         * Troca uma Referencia do Cadastro por outra. A chave da tabela inclui o Numero e o Tipo: alterar e excluir e incluir.
         *
         * @param array{anterior: MdRiRelCadastroTipoControleDTO, nova: MdRiRelCadastroTipoControleDTO} $arrReferencias
         * @return MdRiRelCadastroTipoControleDTO
         * @throws InfraException
         */
        protected function alterarReferenciaControlado(array $arrReferencias): MdRiRelCadastroTipoControleDTO
        {
            $objAnteriorDTO = $arrReferencias['anterior'];
            $objNovaDTO = $arrReferencias['nova'];

            SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_alterar', __METHOD__, $objNovaDTO);

            $this->_validarReferencia($objNovaDTO, $objAnteriorDTO);

            if ($objNovaDTO->getStrNumero() === $objAnteriorDTO->getStrNumero()
                && (int)$objNovaDTO->getNumIdTipoControleRelacionamentoInstitucional() === (int)$objAnteriorDTO->getNumIdTipoControleRelacionamentoInstitucional()) {
                return $objNovaDTO;
            }

            $objBD = new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco());
            $objBD->excluir($objAnteriorDTO);

            return $objBD->cadastrar($objNovaDTO);
        }

        /**
         * Exclui uma Referencia do Cadastro.
         *
         * @param MdRiRelCadastroTipoControleDTO $objDTO
         * @return void
         * @throws InfraException
         */
        protected function excluirReferenciaControlado(MdRiRelCadastroTipoControleDTO $objDTO): void
        {
            SessaoSEI::getInstance()->validarAuditarPermissao('md_ri_cadastro_alterar', __METHOD__, $objDTO);

            $objInfraException = new InfraException();
            $this->_validarCadastroComReferencias((int)$objDTO->getNumIdMdRiCadastro(), $objInfraException);
            $this->_validarReferenciaExistente($objDTO, $objInfraException);
            $objInfraException->lancarValidacoes();

            (new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco()))->excluir($objDTO);
        }

        /**
         * Valida a Referencia que sera gravada. Na alteracao, a Referencia anterior nao conta como duplicidade.
         *
         * @param MdRiRelCadastroTipoControleDTO $objDTO
         * @param MdRiRelCadastroTipoControleDTO|null $objAnteriorDTO
         * @return void
         * @throws InfraException
         */
        private function _validarReferencia(MdRiRelCadastroTipoControleDTO $objDTO, ?MdRiRelCadastroTipoControleDTO $objAnteriorDTO): void
        {
            $objInfraException = new InfraException();
            $this->_validarCadastroComReferencias((int)$objDTO->getNumIdMdRiCadastro(), $objInfraException);

            if ($objAnteriorDTO !== null) {
                $this->_validarReferenciaExistente($objAnteriorDTO, $objInfraException);
            }

            $strNumero = trim((string)$objDTO->getStrNumero());
            if ($strNumero === '') {
                $objInfraException->adicionarValidacao('Numero nao informado.');
            } elseif (strlen($strNumero) > 50) {
                $objInfraException->adicionarValidacao('Numero possui tamanho superior a 50 caracteres.');
            }

            if ((int)$objDTO->getNumIdTipoControleRelacionamentoInstitucional() <= 0) {
                $objInfraException->adicionarValidacao('Tipo de Referencia nao informado.');
            }

            $objInfraException->lancarValidacoes();

            $objDTO->setStrNumero($strNumero);

            if ($this->_existeDuplicidade($objDTO, $objAnteriorDTO)) {
                $objInfraException->adicionarValidacao('Ja existe Referencia com o mesmo Numero e Tipo de Referencia.');
            }

            $objInfraException->lancarValidacoes();
        }

        /**
         * O Cadastro precisa existir e o Tipo de Controle de Demandas dele nao pode ocultar as Referencias.
         *
         * @param int $numIdCadastro
         * @param InfraException $objInfraException
         * @return void
         */
        private function _validarCadastroComReferencias(int $numIdCadastro, InfraException $objInfraException): void
        {
            $objCadastroDTO = new MdRiCadastroDTO();
            $objCadastroDTO->retNumIdTipoControleDemanda();
            $objCadastroDTO->setNumIdMdRiCadastro($numIdCadastro);
            $objCadastroDTO = (new MdRiCadastroRN())->consultar($objCadastroDTO);

            if ($objCadastroDTO === null) {
                $objInfraException->adicionarValidacao('Cadastro do Controle de Demandas nao encontrado.');
                return;
            }

            $arrBotoesOcultos = MdRiTipoControleDemandaRN::getInstance()->obterBotoesOcultos((int)$objCadastroDTO->getNumIdTipoControleDemanda());
            if ($arrBotoesOcultos['referencias']) {
                $objInfraException->adicionarValidacao('A tela de Referencias esta oculta para o Tipo de Controle de Demandas deste cadastro.');
            }
        }

        /**
         * @param MdRiRelCadastroTipoControleDTO $objDTO
         * @param InfraException $objInfraException
         * @return void
         */
        private function _validarReferenciaExistente(MdRiRelCadastroTipoControleDTO $objDTO, InfraException $objInfraException): void
        {
            $objPesquisaDTO = new MdRiRelCadastroTipoControleDTO();
            $objPesquisaDTO->setNumIdMdRiCadastro($objDTO->getNumIdMdRiCadastro());
            $objPesquisaDTO->setNumIdTipoControleRelacionamentoInstitucional($objDTO->getNumIdTipoControleRelacionamentoInstitucional());
            $objPesquisaDTO->setStrNumero($objDTO->getStrNumero());

            if ((new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco()))->contar($objPesquisaDTO) === 0) {
                $objInfraException->adicionarValidacao('Referencia nao encontrada. Atualize a tela e tente novamente.');
            }
        }

        /**
         * Compara o Numero sem diferenciar maiusculas e minusculas, como a tela fazia antes.
         *
         * @param MdRiRelCadastroTipoControleDTO $objDTO
         * @param MdRiRelCadastroTipoControleDTO|null $objAnteriorDTO
         * @return bool
         */
        private function _existeDuplicidade(MdRiRelCadastroTipoControleDTO $objDTO, ?MdRiRelCadastroTipoControleDTO $objAnteriorDTO): bool
        {
            $objPesquisaDTO = new MdRiRelCadastroTipoControleDTO();
            $objPesquisaDTO->retStrNumero();
            $objPesquisaDTO->setNumIdMdRiCadastro($objDTO->getNumIdMdRiCadastro());
            $objPesquisaDTO->setNumIdTipoControleRelacionamentoInstitucional($objDTO->getNumIdTipoControleRelacionamentoInstitucional());
            $arrObjGravadoDTO = (new MdRiRelCadastroTipoControleBD($this->getObjInfraIBanco()))->listar($objPesquisaDTO);

            $bolMesmoTipoDaAnterior = $objAnteriorDTO !== null
                && (int)$objAnteriorDTO->getNumIdTipoControleRelacionamentoInstitucional() === (int)$objDTO->getNumIdTipoControleRelacionamentoInstitucional();

            foreach ($arrObjGravadoDTO as $objGravadoDTO) {
                $strNumeroGravado = (string)$objGravadoDTO->getStrNumero();
                if ($bolMesmoTipoDaAnterior && $strNumeroGravado === (string)$objAnteriorDTO->getStrNumero()) {
                    continue;
                }
                if (strtolower($strNumeroGravado) === strtolower((string)$objDTO->getStrNumero())) {
                    return true;
                }
            }

            return false;
        }

    }
