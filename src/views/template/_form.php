<?php

use xpbl4\mail\TemplateFormAsset;
use yii\bootstrap\ActiveForm;
use yii\bootstrap\ButtonDropdown;
use yii\bootstrap\Html;
use yii\bootstrap\Modal;

/* @var $this yii\web\View */
/* @var $model xpbl4\mail\models\MailTemplate */
/* @var $notifier xpbl4\mail\Notifier */

TemplateFormAsset::register($this);
?>
<?php $form = ActiveForm::begin(['options' => ['class' => 'js-mail-template-form']]); ?>
<div class="row">
	<div class="col-sm-4"><?= $form->field($model, 'event')->dropDownList($notifier->getEventLabels(), ['prompt' => '', 'class' => 'form-control js-mail-event']) ?></div>
	<div class="col-sm-6"><?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?></div>
	<div class="col-sm-2"><?= $form->field($model, 'active')->checkbox() ?></div>
</div>
<div class="row">
	<div class="col-sm-6"><?= $form->field($model, 'recipients')->checkboxList($notifier->getRecipientLabels()) ?></div>
	<div class="col-sm-6"><?= $form->field($model, 'addresses')->textarea(['rows' => 3, 'value' => implode("\n", (array)$model->addresses)]) ?></div>
</div>
<?= $form->field($model, 'subject')->textInput(['maxlength' => true, 'class' => 'form-control js-mail-subject']) ?>
<div class="form-group js-mail-placeholders">
	<?php foreach ($notifier->events as $event => $config): ?>
		<?php $items = []; foreach ($notifier->getPlaceholders($event) as $key => $placeholder) $items[] = ['label' => $placeholder['label'].' {'.$key.'}', 'url' => '#', 'linkOptions' => ['data-placeholder' => '{'.$key.'}']]; ?>
		<?php if ($items): ?>
			<div data-event="<?= Html::encode($event) ?>" style="display: none;">
				<?= ButtonDropdown::widget(['label' => Yii::t('xpbl4/mail', 'Insert placeholder'), 'dropdown' => ['items' => $items], 'options' => ['class' => 'btn btn-default btn-sm']]) ?>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
<?= $form->field($model, 'body')->textarea(['class' => 'form-control js-mail-editor']) ?>
<div class="form-group">
	<?= Html::submitButton(Yii::t('xpbl4/mail', 'Save'), ['class' => 'btn btn-success']) ?>
	<?= Html::button(Yii::t('xpbl4/mail', 'Preview'), ['class' => 'btn btn-default', 'data-mail-preview' => true, 'data-url' => \yii\helpers\Url::to(['preview']), 'data-target' => '#mail-preview-modal']) ?>
</div>
<?php ActiveForm::end(); ?>

<?php Modal::begin(['id' => 'mail-preview-modal', 'size' => Modal::SIZE_LARGE, 'header' => Html::tag('h4', '', ['class' => 'modal-title js-mail-preview-subject'])]); ?>
<iframe class="js-mail-preview-body" sandbox="" style="width: 100%; height: 60vh; border: 0;"></iframe>
<?php Modal::end(); ?>
