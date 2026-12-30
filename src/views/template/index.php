<?php

use yii\grid\GridView;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel xpbl4\mail\models\MailTemplateSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $notifier xpbl4\mail\Notifier */

$this->title = Yii::t('xpbl4/mail', 'Templates');
$this->params['breadcrumbs'][] = $this->title;
?>
<?= $this->render('../_folders') ?>
<div class="panel panel-default mail-template-index">
	<div class="panel-body"><?= Html::a(Yii::t('xpbl4/mail', 'New template'), ['create'], ['class' => 'btn btn-success']) ?></div>
	<?= GridView::widget([
		'dataProvider' => $dataProvider,
		'filterModel' => $searchModel,
		'columns' => [
			['attribute' => 'name', 'format' => 'raw', 'value' => function ($model) { return Html::a(Html::encode($model->name), ['update', 'id' => $model->id]); }],
			['attribute' => 'type', 'value' => 'typeLabel', 'filter' => \xpbl4\mail\models\MailTemplate::typeLabels()],
			['attribute' => 'event', 'value' => 'eventLabel', 'filter' => $notifier->getEventLabels()],
			'subject',
			['attribute' => 'recipients', 'value' => 'recipientsText', 'filter' => false, 'enableSorting' => false],
			['attribute' => 'active', 'format' => 'boolean', 'filter' => [1 => Yii::$app->formatter->asBoolean(1), 0 => Yii::$app->formatter->asBoolean(0)]],
			'updated_at:datetime',
		],
	]) ?>
</div>
