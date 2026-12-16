<?php

require_once dirname(__FILE__) . '/../../../SEI.php';

class MdRiRelCadastroTipoControleINT
{
	public const OPERACAO_INCLUIR = 'incluir';
	public const OPERACAO_ALTERAR = 'alterar';
	public const OPERACAO_EXCLUIR = 'excluir';

	/**
	 * Grava na hora a Referencia enviada pela tela de Referencias e retorna o XML esperado pelo Ajax.
	 *
	 * @param string $strOperacao incluir, alterar ou excluir
	 * @param array{id_procedimento: int, id_md_ri_cadastro: int, numero: string, id_tipo_controle: int, numero_anterior?: string, id_tipo_controle_anterior?: int} $arrReferencia
	 * @return string XML
	 * @throws InfraException
	 */
	public static function gerarXmlGravarReferencia(string $strOperacao, array $arrReferencia): string
	{
		$objCadastroDTO = (new MdRiCadastroRN())->resolverCadastroProcesso([
			'idProcedimento' => $arrReferencia['id_procedimento'],
			'idMdRiCadastro' => $arrReferencia['id_md_ri_cadastro'],
		]);

		if ($objCadastroDTO === null || (int)$arrReferencia['id_md_ri_cadastro'] <= 0) {
			throw new InfraException('Cadastro do Controle de Demandas nao encontrado para o processo informado.');
		}

		$numIdCadastro = (int)$objCadastroDTO->getNumIdMdRiCadastro();
		$objReferenciaDTO = self::montarReferencia($numIdCadastro, $arrReferencia['numero'], $arrReferencia['id_tipo_controle']);
		$objRN = new MdRiRelCadastroTipoControleRN();

		switch ($strOperacao) {
			case self::OPERACAO_INCLUIR:
				$objRN->incluirReferencia($objReferenciaDTO);
				break;

			case self::OPERACAO_ALTERAR:
				$objRN->alterarReferencia([
					'anterior' => self::montarReferencia($numIdCadastro, $arrReferencia['numero_anterior'] ?? '', $arrReferencia['id_tipo_controle_anterior'] ?? 0),
					'nova' => $objReferenciaDTO,
				]);
				break;

			case self::OPERACAO_EXCLUIR:
				$objRN->excluirReferencia($objReferenciaDTO);
				break;

			default:
				throw new InfraException('Operacao de Referencia invalida.');
		}

		return '<resultado>1</resultado>';
	}

	private static function montarReferencia(int $numIdCadastro, string $strNumero, int $numIdTipoControle): MdRiRelCadastroTipoControleDTO
	{
		$objDTO = new MdRiRelCadastroTipoControleDTO();
		$objDTO->setNumIdMdRiCadastro($numIdCadastro);
		$objDTO->setStrNumero($strNumero);
		$objDTO->setNumIdTipoControleRelacionamentoInstitucional($numIdTipoControle);

		return $objDTO;
	}
}
