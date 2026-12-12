<?php

namespace xpbl4\mail;

use yii\web\AssetBundle;

/**
 * Summernote, the HTML editor of the template body (Bootstrap 3 build).
 */
class EditorAsset extends AssetBundle
{
	public $sourcePath = '@npm/summernote/dist';
	public $css = ['summernote.min.css'];
	public $js = ['summernote.min.js'];
	public $depends = [
		\yii\web\JqueryAsset::class,
		\yii\bootstrap\BootstrapPluginAsset::class,
	];
}
