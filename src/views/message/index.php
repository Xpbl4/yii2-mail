<?php

use xpbl4\mail\models\MailMessage;
use yii\grid\GridView;
use yii\helpers\Html;

/* @var $this yii\web\View */
/* @var $searchModel xpbl4\mail\models\MailMessageSearch */
/* @var $dataProvider yii\data\ActiveDataProvider */
/* @var $notifier xpbl4\mail\Notifier */

$this->title = Yii::t('xpbl4/mail', 'Messages');
$this->params['breadcrumbs'][] = $this->title;
?>
<?= $this->render('../_folders') ?>
<div class="panel panel-default mail-message-index">
	<?= GridView::widget([
		'dataProvider' => $dataProvider,
		'filterModel' => $searchModel,
		'columns' => [
			['attribute' => 'recipient', 'value' => 'to'],
			['attribute' => 'subject', 'format' => 'raw', 'value' => function ($model) { return Html::a(Html::encode($model->subject), ['view', 'id' => $model->id]); }],
			['label' => Yii::t('xpbl4/mail', 'Written by'), 'value' => function ($model) use ($notifier) { return $model->event === null ? $notifier->getAuthorName($model->created_by) : Yii::t('xpbl4/mail', 'Automatic'); }],
			['attribute' => 'status', 'value' => 'statusLabel', 'filter' => MailMessage::statusLabels()],
			['attribute' => 'event', 'value' => function ($model) use ($notifier) { $labels = $notifier->getEventLabels(); return isset($labels[$model->event]) ? $labels[$model->event] : $model->event; }, 'filter' => $notifier->getEventLabels()],
			'created_at:datetime',
			'sent_at:datetime',
		],
	]) ?>
</div>
