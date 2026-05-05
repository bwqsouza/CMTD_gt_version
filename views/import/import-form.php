<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = 'Importar Dados';
?>

<div class="container" style="max-width: 640px; margin-top: 40px;">

  <div class="panel panel-default">
    <div class="panel-heading">
      <h3 class="panel-title" style="font-size:18px;">
        <span class="glyphicon glyphicon-download-alt"></span>
        &nbsp;Importar Dados Históricos da B3
      </h3>
    </div>
    <div class="panel-body">

      <p class="text-muted">
        Os dados são baixados diretamente do portal da B3 (COTAHIST). Selecione o tipo e o período desejado.
        O processo pode levar alguns minutos dependendo do tamanho do arquivo.
      </p>

      <div class="alert alert-info" style="font-size:13px;">
        <strong>Dica:</strong> Para rodar previsões, importe ao menos <strong>1 ano completo</strong>.
        Após importar, o sistema estará pronto para uso.
      </div>

      <form id="import-form">
        <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

        <div class="form-group">
          <label for="type">Tipo de importação</label>
          <select class="form-control" id="type" name="type">
            <option value="year">Anual (recomendado)</option>
            <option value="day">Diário</option>
          </select>
        </div>

        <div class="form-group" id="field-year">
          <label for="startDate-year">Ano</label>
          <input type="number" class="form-control" id="startDate-year"
                 min="2000" max="<?= date('Y') ?>" value="<?= date('Y') - 1 ?>"
                 placeholder="Ex: 2020">
          <span class="help-block">Informe o ano que deseja importar (ex: 2020, 2021, 2022).</span>
        </div>

        <div class="form-group" id="field-day" style="display:none;">
          <label for="startDate-day">Data</label>
          <input type="date" class="form-control" id="startDate-day">
          <span class="help-block">Informe a data exata do pregão.</span>
        </div>

        <button type="submit" class="btn btn-primary btn-block" id="btn-import">
          <span class="glyphicon glyphicon-cloud-download"></span>
          &nbsp;Iniciar Importação
        </button>
      </form>

      <!-- Progress area (oculto inicialmente) -->
      <div id="import-progress" style="display:none; margin-top:24px;">
        <hr>
        <p id="progress-label" class="text-center text-muted" style="margin-bottom:8px;">
          Baixando arquivo da B3...
        </p>
        <div class="progress" style="height:22px; border-radius:4px;">
          <div id="progress-bar"
               class="progress-bar progress-bar-striped active"
               role="progressbar"
               style="width:100%; font-size:13px; line-height:22px;">
            Processando...
          </div>
        </div>
        <p class="text-center text-muted" style="font-size:12px; margin-top:6px;">
          Não feche esta aba. O download e processamento podem demorar alguns minutos.
        </p>
      </div>

      <!-- Resultado (oculto inicialmente) -->
      <div id="import-result" style="display:none; margin-top:24px;"></div>

    </div>
  </div>

  <!-- Histórico de importações na sessão -->
  <?php if (!empty($importHistory)): ?>
  <div class="panel panel-default">
    <div class="panel-heading"><h4 class="panel-title">Importações desta sessão</h4></div>
    <ul class="list-group">
      <?php foreach ($importHistory as $h): ?>
        <li class="list-group-item">
          <span class="glyphicon glyphicon-ok text-success"></span>
          &nbsp;<strong><?= Html::encode($h['label']) ?></strong>
          &mdash; <?= number_format($h['count'], 0, ',', '.') ?> registros
          <small class="text-muted pull-right"><?= Html::encode($h['at']) ?></small>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

</div>

<script>
(function () {
  var typeSelect    = document.getElementById('type');
  var fieldYear     = document.getElementById('field-year');
  var fieldDay      = document.getElementById('field-day');
  var form          = document.getElementById('import-form');
  var progressArea  = document.getElementById('import-progress');
  var progressBar   = document.getElementById('progress-bar');
  var progressLabel = document.getElementById('progress-label');
  var resultArea    = document.getElementById('import-result');
  var btnImport     = document.getElementById('btn-import');

  // Alterna campos conforme tipo
  typeSelect.addEventListener('change', function () {
    if (this.value === 'year') {
      fieldYear.style.display = '';
      fieldDay.style.display  = 'none';
    } else {
      fieldYear.style.display = 'none';
      fieldDay.style.display  = '';
    }
  });

  // Fases exibidas durante o loading
  var phases = [
    'Conectando à B3...',
    'Baixando arquivo COTAHIST...',
    'Extraindo dados...',
    'Processando registros...',
    'Salvando no banco de dados...',
  ];
  var phaseIndex = 0;
  var phaseTimer = null;

  function startPhaseRotation() {
    phaseIndex = 0;
    progressLabel.textContent = phases[0];
    phaseTimer = setInterval(function () {
      phaseIndex = (phaseIndex + 1) % phases.length;
      progressLabel.textContent = phases[phaseIndex];
    }, 8000);
  }

  function stopPhaseRotation() {
    if (phaseTimer) clearInterval(phaseTimer);
  }

  function showResult(isSuccess, message) {
    stopPhaseRotation();
    progressArea.style.display = 'none';
    resultArea.style.display   = '';

    if (isSuccess) {
      resultArea.innerHTML =
        '<div class="alert alert-success">' +
        '<span class="glyphicon glyphicon-ok-circle"></span> ' +
        '<strong>Importação concluída!</strong> ' + escHtml(message) +
        '</div>' +
        '<p class="text-center">' +
        '<a href="home" class="btn btn-default">' +
        '<span class="glyphicon glyphicon-home"></span> Ir para o início' +
        '</a>' +
        '</p>';
    } else {
      resultArea.innerHTML =
        '<div class="alert alert-danger">' +
        '<span class="glyphicon glyphicon-exclamation-sign"></span> ' +
        '<strong>Erro na importação:</strong> ' + escHtml(message) +
        '</div>' +
        '<p class="text-muted" style="font-size:13px;">' +
        'Verifique se o ano informado possui dados disponíveis na B3 e tente novamente.' +
        '</p>' +
        '<button class="btn btn-default btn-sm" onclick="resetForm()">' +
        '<span class="glyphicon glyphicon-repeat"></span> Tentar novamente' +
        '</button>';
    }
  }

  window.resetForm = function () {
    resultArea.style.display   = 'none';
    progressArea.style.display = 'none';
    btnImport.disabled         = false;
    btnImport.innerHTML        = '<span class="glyphicon glyphicon-cloud-download"></span>&nbsp;Iniciar Importação';
    progressBar.className      = 'progress-bar progress-bar-striped active';
    progressBar.style.width    = '100%';
    progressBar.textContent    = 'Processando...';
  };

  function escHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    var type      = typeSelect.value;
    var startDate = type === 'year'
      ? document.getElementById('startDate-year').value.trim()
      : document.getElementById('startDate-day').value.trim().replace(/-/g, '').replace(/^(\d{4})(\d{2})(\d{2})$/, '$3$2$1');

    if (!startDate) {
      alert('Por favor, preencha o campo de data.');
      return;
    }

    // UI de loading
    btnImport.disabled      = true;
    btnImport.innerHTML     = '<span class="glyphicon glyphicon-refresh glyphicon-spin"></span>&nbsp;Importando...';
    resultArea.style.display   = 'none';
    progressArea.style.display = '';
    progressBar.className      = 'progress-bar progress-bar-striped active';
    progressBar.style.width    = '100%';
    progressBar.textContent    = 'Processando...';
    startPhaseRotation();

    var url = '<?= Url::to(['import/import-data']) ?>?startDate=' + encodeURIComponent(startDate) + '&type=' + type;

    var xhr = new XMLHttpRequest();
    xhr.open('GET', url, true);
    xhr.timeout = 900000; // 15 min
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    xhr.onload = function () {
      if (xhr.status === 200) {
        var resp;
        try { resp = JSON.parse(xhr.responseText); } catch(ex) {
          showResult(false, 'Resposta inesperada do servidor.');
          return;
        }
        if (resp.status === 'success') {
          progressBar.className   = 'progress-bar progress-bar-success';
          progressBar.textContent = '100%';
          showResult(true, resp.message);
        } else {
          showResult(false, resp.message || 'Erro desconhecido.');
        }
      } else {
        showResult(false, 'Erro HTTP ' + xhr.status + '. Tente novamente.');
      }
    };

    xhr.ontimeout = function () {
      showResult(false, 'Tempo limite atingido. O servidor demorou muito para responder.');
    };

    xhr.onerror = function () {
      showResult(false, 'Falha de conexão com o servidor.');
    };

    xhr.send();
  });
}());
</script>
