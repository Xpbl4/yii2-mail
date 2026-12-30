<?php

namespace xpbl4\mail;

use yii\web\AssetBundle;

/**
 * What the editors of the plugin share: the pictures and the signature field.
 */
class MailEditorAsset extends AssetBundle
{
	public $sourcePath = '@xpbl4/mail/assets';
	public $js = ['js/mail-editor.js'];
	public $depends = [EditorAsset::class];
}
