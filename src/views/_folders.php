<?php

/* @var $this yii\web\View */

$_current = $this->context->id === 'template' ? 'drafts' : $this->context->action->id;
echo \yii\bootstrap\Nav::widget([
	'options' => ['class' => 'nav nav-tabs'],
	'items' => [
		['label' => Yii::t('xpbl4/mail', 'Queue'), 'url' => ['message/queue'], 'active' => $_current === 'queue'],
		['label' => Yii::t('xpbl4/mail', 'Sent'), 'url' => ['message/index'], 'active' => $_current === 'index'],
		['label' => Yii::t('xpbl4/mail', 'Drafts'), 'url' => ['template/index'], 'active' => $_current === 'drafts'],
	],
]);
