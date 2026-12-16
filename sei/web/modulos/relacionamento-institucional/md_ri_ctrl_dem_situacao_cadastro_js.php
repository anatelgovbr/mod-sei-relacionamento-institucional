<script type="text/javascript">

$(document).ready(function () {
	// Selecao automatica na resposta so vale para situacao que conclui o fluxo
	var $rdoConcluiFluxo = $('input[name="rdoConcluiFluxo"]');
	var $rdoRespostaAutomatica = $('input[name="rdoRespostaAutomatica"]');
	if (!$('#optConcluiFluxoSim').prop('disabled')) {
		$rdoConcluiFluxo.on('change', function () {
			var bolConcluiFluxo = $('#optConcluiFluxoSim').prop('checked');
			$rdoRespostaAutomatica.prop('disabled', !bolConcluiFluxo);
			if (!bolConcluiFluxo) {
				$('#optRespostaAutomaticaNao').prop('checked', true);
			}
		});
	}

	var $txtNome = $('#txtNome');
	if ($txtNome.length && !$txtNome.prop('disabled')) {
		$txtNome.focus();
		return;
	}

	var $btnFechar = $('#btnFechar');
	if ($btnFechar.length) {
		$btnFechar.focus();
	}
});

</script>
