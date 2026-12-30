<?php

use xpbl4\mail\models\MailTemplate;
use xpbl4\mail\TemplateFormAsset;
use yii\bootstrap\ActiveForm;
use yii\bootstrap\ButtonDropdown;
use yii\bootstrap\Html;
use yii\bootstrap\Modal;

/* @var $this yii\web\View */
/* @var $model xpbl4\mail\models\MailTemplate */
/* @var $notifier xpbl4\mail\Notifier */

TemplateFormAsset::register($this);

$_hints = [
	MailTemplate::TYPE_PERSONAL => Yii::t('xpbl4/mail', 'Only you can use it when writing a message.'),
	MailTemplate::TYPE_GROUP => Yii::t('xpbl4/mail', 'Your colleagues see it when they write a message.'),
	MailTemplate::TYPE_AUTO => Yii::t('xpbl4/mail', 'Sent automatically when the event below happens.'),
	MailTemplate::TYPE_SYSTEM => Yii::t('xpbl4/mail', 'Always on. Sent only to the person it concerns.'),
];
?>
<?php $form = ActiveForm::begin(['options' => ['class' => 'js-mail-template-form']]); ?>
<div class="row">
	<div class="col-sm-4">
		<?php if ($model->isNewRecord): ?>
			<?= $form->field($model, 'type')->dropDownList($model->getTypeList(), ['class' => 'form-control js-mail-type']) ?>
		<?php else: ?>
			<?= $form->field($model, 'type')->staticControl(['value' => $model->getTypeLabel()]) ?>
			<?= Html::hiddenInput(null, $model->type, ['class' => 'js-mail-type']) ?>
		<?php endif; ?>
		<?php foreach ($_hints as $_type => $_hint): ?>
			<p class="help-block" data-mail-type="<?= $_type ?>"><?= Html::encode($_hint) ?></p>
		<?php endforeach; ?>
	</div>
	<div class="col-sm-6"><?= $form->field($model, 'name')->textInput(['maxlength' => true]) ?></div>
	<?php if (!$model->isSystem()): ?>
		<div class="col-sm-2"><?= $form->field($model, 'active')->checkbox(['label' => Html::tag('span', Yii::t('xpbl4/mail', 'Send automatically'), ['data-mail-type' => MailTemplate::TYPE_AUTO]).Html::tag('span', Yii::t('xpbl4/mail', 'Show in my templates'), ['data-mail-type' => MailTemplate::TYPE_PERSONAL]).Html::tag('span', Yii::t('xpbl4/mail', 'Make available to this {group}', ['group' => mb_strtolower($notifier->groupLabel)]), ['data-mail-type' => MailTemplate::TYPE_GROUP])]) ?></div>
	<?php endif; ?>
</div>
<div class="row" data-mail-type="<?= MailTemplate::TYPE_GROUP ?>">
	<div class="col-sm-4"><?= $form->field($model, 'group_id')->dropDownList($notifier->getGroupList(), ['prompt' => '']) ?></div>
</div>
<?php if ($model->isSystem()): ?>
	<?= Html::hiddenInput(null, $model->event, ['class' => 'js-mail-event']) ?>
<?php else: ?>
	<div class="row" data-mail-type="<?= MailTemplate::TYPE_AUTO ?>">
		<div class="col-sm-4"><?= $form->field($model, 'event')->dropDownList($notifier->getEventLabels(false), ['prompt' => '', 'class' => 'form-control js-mail-event']) ?></div>
	</div>
<?php endif; ?>
<div data-mail-type="<?= MailTemplate::TYPE_AUTO ?>">
	<?php
	$_groups = $notifier->getRecipientGroups();
	$_name = Html::getInputName($model, 'recipients');
	$_columns = '';
	foreach ($_groups as $_group => $_items) {
		$_columns .= Html::tag('div', Html::tag('p', Html::encode($_group), ['class' => 'text-muted']).Html::checkboxList($_name, $model->recipients, $_items), ['class' => 'col-sm-'.max(3, (int)(12 / count($_groups)))]);
	}
	$_field = $form->field($model, 'recipients', ['enableClientValidation' => false]);
	$_field->parts['{input}'] = Html::hiddenInput($_name, '').Html::tag('div', $_columns, ['class' => 'row', 'id' => Html::getInputId($model, 'recipients')]);
	echo $_field;
	?>
	<?= $form->field($model, 'addresses')->textarea(['rows' => 2, 'value' => implode("\n", (array)$model->addresses)]) ?>
</div>
<?= $form->field($model, 'subject')->textInput(['maxlength' => true, 'class' => 'form-control js-mail-subject']) ?>
<div class="form-group js-mail-placeholders" data-mail-type="<?= MailTemplate::TYPE_AUTO.' '.MailTemplate::TYPE_SYSTEM ?>">
	<?php foreach ($notifier->events as $event => $config): ?>
		<?php $items = []; foreach ($notifier->getPlaceholders($event) as $key => $placeholder) $items[] = ['label' => $placeholder['label'].' {'.$key.'}', 'url' => '#', 'linkOptions' => ['data-placeholder' => '{'.$key.'}']]; ?>
		<?php if ($items): ?>
			<div data-event="<?= Html::encode($event) ?>" style="display: none;">
				<?= ButtonDropdown::widget(['label' => $notifier->isSystemEvent($event) ? Yii::t('xpbl4/mail', 'Insert name, link…') : Yii::t('xpbl4/mail', 'Insert name, status…'), 'dropdown' => ['items' => $items], 'options' => ['class' => 'btn btn-default btn-sm']]) ?>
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
