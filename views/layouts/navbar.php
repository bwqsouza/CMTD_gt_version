<?php

/** @var \yii\web\View $this */
/** @var string $content */

use yii\helpers\Html;
use app\assets\TesteAsset;
use yii\bootstrap\ButtonDropdown;
use yii\bootstrap\Alert;

TesteAsset::register($this);

?>

<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">

<head>

  <meta charset="<?= Yii::$app->charset ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <?= Html::csrfMetaTags() ?>

  <!--  <title>Business Frontpage - Start Bootstrap Template</title> -->
  <title><?= Html::encode($this->title) ?></title>
  <?php $this->head() ?>

</head>

<body>
  <?php $this->beginBody() ?>
  <div class="container">
    <div class="row">
      <ul class="navigation">
        <li>
          <a href="home">Home</a>
        </li>
        <li>
        <?php
          echo ButtonDropdown::widget([
            'label' => 'Estado Estável',
            'options' => [
              'class' => 'btn btn-primary',
            ],
            'dropdown' => [
              'items' => [
                ['label' => 'Previsão do dia seguinte', 'url' => 'steady-state-predict'],
                ['label' => 'Previsão de maiores intervalos', 'url' => 'steady-state-test'],
              ],
            ],
          ]);
        ?>
        </li>
        <li>
        <?php
          echo ButtonDropdown::widget([
            'label' => 'Método com 3 estados',
            'options' => [
              'class' => 'btn btn-primary',
            ],
            'dropdown' => [
              'items' => [
                ['label' => 'Previsão de Grandes Intervalos', 'url' => 'predict-three-states-test'],
              ],
            ],
          ]);
        ?>
        </li>
        <li>
          <a href="teste">Previsão de Intervalos</a>
        </li>
        <li>
          <a href="first-passage-time">Tempo de primeira passagem</a>
        </li>
        <li>
          <a href="steady-state-automatic">Estado Estável Automátizado</a>
        </li>
        <li>
          <a href="import" style="color:#f0ad4e; font-weight:600;">
            <span class="glyphicon glyphicon-cloud-download"></span> Importar Dados
          </a>
        </li>
      </ul>
    </div>
  </div>

  <?php foreach (['error' => 'danger', 'warning' => 'warning', 'success' => 'success', 'info' => 'info'] as $type => $class): ?>
    <?php if (Yii::$app->session->hasFlash($type)): ?>
      <div class="container" style="margin-top:10px;">
        <div class="alert alert-<?= $class ?> alert-dismissible" role="alert">
          <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
          <?= Html::encode(Yii::$app->session->getFlash($type)) ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endforeach; ?>

  <?= $content ?>

  <?php $this->endBody() ?>
</body>

</html>
<?php $this->endPage() ?>