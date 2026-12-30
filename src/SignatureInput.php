<?php

namespace xpbl4\mail;

use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\InputWidget;

/**
 * The editor of a signature: bold, italic, a link and a picture.
 *
 * ```php
 * $form->field($model, 'signature')->widget(SignatureInput::class)
 * ```
 */
class SignatureInput extends InputWidget
{
	/**
	 * {@inheritdoc}
	 */
	public function run()
	{
		MailEditorAsset::register($this->view);
		$this->view->registerJs('xpbl4MailEditor.signature('.Json::htmlEncode('#'.$this->options['id']).');');

		return $this->hasModel() ? Html::activeTextarea($this->model, $this->attribute, $this->options) : Html::textarea($this->name, $this->value, $this->options);
	}
}
