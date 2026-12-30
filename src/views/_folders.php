<?php

/* @var $this yii\web\View */

echo \yii\helpers\Html::tag('p', \yii\helpers\Html::a(Yii::t('xpbl4/mail', 'New message'), ['message/create'], ['class' => 'btn btn-success']));

$_current = $this->context->id === 'template' ? 'templates' : $this->context->action->id;
echo \yii\bootstrap\Nav::widget([
	'options' => ['class' => 'nav nav-tabs'],
	'items' => [
		['label' => Yii::t('xpbl4/mail', 'Outbox'), 'url' => ['message/queue'], 'active' => $_current === 'queue'],
		['label' => Yii::t('xpbl4/mail', 'History'), 'url' => ['message/index'], 'active' => $_current === 'index'],
		['label' => Yii::t('xpbl4/mail', 'Templates'), 'url' => ['template/index'], 'active' => $_current === 'templates'],
	],
]);
