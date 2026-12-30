<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model xpbl4\mail\models\MailMessage */
/* @var $notifier xpbl4\mail\Notifier */

$this->title = $model->subject;
$this->params['breadcrumbs'][] = ['label' => Yii::t('xpbl4/mail', 'Messages'), 'url' => [$model->canCancel() ? 'queue' : 'index']];
$this->params['breadcrumbs'][] = '#'.$model->id;
?>
<div class="panel panel-default mail-message-view">
	<div class="panel-heading">
		<?php if ($model->canResend()) echo Html::a(Yii::t('xpbl4/mail', 'Send again'), ['resend', 'id' => $model->id], ['class' => 'btn btn-primary btn-sm pull-right', 'data-method' => 'post']) ?>
		<?php if ($model->canCancel()) echo Html::a(Yii::t('xpbl4/mail', 'Cancel'), ['cancel', 'id' => $model->id], ['class' => 'btn btn-default btn-sm pull-right', 'data-method' => 'post']) ?>
		<h3 class="panel-title"><?= Html::encode($model->subject) ?></h3>
		<div class="clearfix"></div>
	</div>
	<?= DetailView::widget([
		'model' => $model,
		'attributes' => [
			'to',
			'statusLabel:text:'.$model->getAttributeLabel('status'),
			['attribute' => 'error', 'format' => 'ntext', 'visible' => (bool)$model->error],
			$model->sent_at ? 'sent_at:datetime' : 'created_at:datetime',
			['attribute' => 'from', 'visible' => $model->reply_to !== null],
			['attribute' => 'created_by', 'value' => $notifier->getAuthorName($model->created_by), 'visible' => $model->created_by !== null],
			['attribute' => 'event', 'visible' => $model->event !== null, 'value' => ($labels = $notifier->getEventLabels()) && isset($labels[$model->event]) ? $labels[$model->event] : $model->event],
			['attribute' => 'template_id', 'format' => 'raw', 'visible' => $model->template !== null, 'value' => $model->template ? Html::a(Html::encode($model->template->name), ['template/update', 'id' => $model->template_id]) : null],
		],
	]) ?>
	<div class="panel-body">
		<?php if ($model->body === null): ?>
			<p class="text-muted"><?= Yii::t('xpbl4/mail', 'The text is not kept: it may hold a password or a one-time link.') ?></p>
		<?php else: ?>
			<iframe sandbox="" srcdoc="<?= Html::encode($model->body) ?>" style="width: 100%; height: 60vh; border: 1px solid #ddd;"></iframe>
		<?php endif; ?>
	</div>
</div>
