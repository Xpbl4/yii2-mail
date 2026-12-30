<?php

use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $model xpbl4\mail\models\MailTemplate */
/* @var $notifier xpbl4\mail\Notifier */

$this->title = $model->name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('xpbl4/mail', 'Templates'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<?= $this->render('../_folders') ?>
<div class="panel panel-default mail-template-update">
	<div class="panel-heading">
		<?php if (!$model->isSystem()) echo Html::a(Yii::t('xpbl4/mail', 'Delete'), ['delete', 'id' => $model->id], ['class' => 'btn btn-danger btn-sm pull-right', 'data' => ['method' => 'post', 'confirm' => Yii::t('xpbl4/mail', 'Delete this template?')]]) ?>
		<h3 class="panel-title"><?= Html::encode($model->name) ?></h3>
		<div class="clearfix"></div>
	</div>
	<div class="panel-body"><?= $this->render('_form', ['model' => $model, 'notifier' => $notifier]) ?></div>
</div>
