<?php

use xpbl4\mail\ComposeFormAsset;
use yii\bootstrap\ActiveForm;
use yii\bootstrap\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $model xpbl4\mail\models\ComposeForm */
/* @var $notifier xpbl4\mail\Notifier */

ComposeFormAsset::register($this);
$this->title = Yii::t('xpbl4/mail', 'New message');
$this->params['breadcrumbs'][] = ['label' => Yii::t('xpbl4/mail', 'Messages'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$_templates = $model->getTemplateList();
$_replyTo = $notifier->getReplyToList();
?>
<?= $this->render('../_folders') ?>
<div class="panel panel-default mail-message-create">
	<div class="panel-body">
		<?php $form = ActiveForm::begin(['options' => ['class' => 'js-mail-compose-form', 'data-mail-written' => Yii::$app->request->isPost]]); ?>
		<?php if ($_templates) echo $form->field($model, 'template_id')->dropDownList($_templates, ['prompt' => Yii::t('xpbl4/mail', 'No template'), 'class' => 'form-control js-mail-template', 'data-url' => Url::to(['template/content']), 'data-confirm-replace' => Yii::t('xpbl4/mail', 'Replace the subject and the message with the template?')]) ?>
		<?= $form->field($model, 'to')->textInput(['value' => implode(', ', (array)$model->to)])->hint(Yii::t('xpbl4/mail', "Separate the addresses with commas. Each person gets their own email and won't see the others.")) ?>
		<?php if ($_replyTo) echo $form->field($model, 'replyTo')->dropDownList($_replyTo, ['class' => 'form-control js-mail-from', 'data-signature-url' => Url::to(['signature'])]) ?>
		<?= $form->field($model, 'subject')->textInput(['maxlength' => true, 'class' => 'form-control js-mail-subject']) ?>
		<?= $form->field($model, 'body')->textarea(['class' => 'form-control js-mail-editor']) ?>
		<?= $form->field($model, 'signature')->widget(SignatureInput::class, ['options' => ['class' => 'form-control js-mail-signature', 'value' => $model->getSignatureText()]])->hint(Yii::t('xpbl4/mail', 'Changes here affect only this message.')) ?>
		<?= Html::submitButton(Yii::t('xpbl4/mail', 'Send'), ['class' => 'btn btn-success']) ?>
		<?php ActiveForm::end(); ?>
	</div>
</div>
