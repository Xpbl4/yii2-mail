<?php

namespace xpbl4\mail;

use yii\web\AssetBundle;

/**
 * The form of a new message: the editor and the choice of a template.
 */
class ComposeFormAsset extends AssetBundle
{
	public $sourcePath = '@xpbl4/mail/assets';
	public $js = ['js/compose-form.js'];
	public $depends = [MailEditorAsset::class, \yii\web\YiiAsset::class];
}
