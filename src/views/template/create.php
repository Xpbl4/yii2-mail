<?php

/* @var $this yii\web\View */
/* @var $model xpbl4\mail\models\MailTemplate */
/* @var $notifier xpbl4\mail\Notifier */

$this->title = Yii::t('xpbl4/mail', 'New template');
$this->params['breadcrumbs'][] = ['label' => Yii::t('xpbl4/mail', 'Templates'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<?= $this->render('../_folders') ?>
<div class="panel panel-default mail-template-create">
	<div class="panel-body"><?= $this->render('_form', ['model' => $model, 'notifier' => $notifier]) ?></div>
</div>
