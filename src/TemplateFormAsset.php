<?php

namespace xpbl4\mail;

use yii\web\AssetBundle;

/**
 * The template form: the editor, the placeholders of the chosen event and the preview.
 */
class TemplateFormAsset extends AssetBundle
{
	public $sourcePath = '@xpbl4/mail/assets';
	public $js = ['js/template-form.js'];
	public $depends = [EditorAsset::class, \yii\web\YiiAsset::class];
}
