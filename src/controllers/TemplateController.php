<?php

namespace xpbl4\mail\controllers;

use xpbl4\mail\models\MailTemplate;
use xpbl4\mail\models\MailTemplateSearch;
use Yii;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * The email templates.
 */
class TemplateController extends Controller
{
	protected $postActions = ['delete', 'preview'];

	/**
	 * @return string
	 */
	public function actionIndex()
	{
		$searchModel = new MailTemplateSearch(['notifier' => $this->module->getNotifier()]);

		return $this->render('index', [
			'searchModel' => $searchModel,
			'dataProvider' => $searchModel->search(Yii::$app->request->queryParams, $this->module->canManageSystem()),
			'notifier' => $this->module->getNotifier(),
		]);
	}

	/**
	 * @return string|Response
	 */
	public function actionCreate()
	{
		$model = new MailTemplate(['notifier' => $this->module->getNotifier()]);
		if ($model->load(Yii::$app->request->post()) && $model->save()) return $this->redirect(['update', 'id' => $model->id]);

		return $this->render('create', ['model' => $model, 'notifier' => $this->module->getNotifier()]);
	}

	/**
	 * @param int $id
	 * @return string|Response
	 */
	public function actionUpdate($id)
	{
		$model = $this->findModel($id);
		if ($model->load(Yii::$app->request->post())) {
			// the type of a template and the event of a system one are chosen once
			$model->type = $model->getOldAttribute('type');
			if ($model->isSystem()) $model->event = $model->getOldAttribute('event');
			if ($model->save()) return $this->redirect(['update', 'id' => $model->id]);
		}

		return $this->render('update', ['model' => $model, 'notifier' => $this->module->getNotifier()]);
	}

	/**
	 * @param int $id
	 * @return Response
	 */
	public function actionDelete($id)
	{
		$model = $this->findModel($id);
		if ($model->isSystem()) throw new ForbiddenHttpException(Yii::t('xpbl4/mail', 'A system template cannot be deleted.'));
		$model->delete();

		return $this->redirect(['index']);
	}

	/**
	 * The text of a template, for the form of a new message.
	 * @param int $id
	 * @return array ['subject' => string, 'body' => string]
	 * @throws NotFoundHttpException
	 */
	public function actionContent($id)
	{
		Yii::$app->response->format = Response::FORMAT_JSON;
		$model = MailTemplate::findComposable($this->module->getNotifier())->andWhere(['id' => $id])->one();
		if ($model === null) throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));

		return ['subject' => $model->subject, 'body' => (string)$model->body];
	}

	/**
	 * Renders the posted template with the examples of its event's placeholders.
	 * @return array ['subject' => string, 'body' => string]
	 */
	public function actionPreview()
	{
		Yii::$app->response->format = Response::FORMAT_JSON;
		$model = new MailTemplate(['notifier' => $this->module->getNotifier()]);
		$model->load(Yii::$app->request->post());

		return $this->module->getNotifier()->preview($model);
	}

	/**
	 * @param int $id
	 * @return MailTemplate
	 * @throws NotFoundHttpException
	 */
	protected function findModel($id)
	{
		$model = MailTemplate::findVisible($this->module->getNotifier(), $this->module->canManageSystem())->andWhere(['id' => $id])->one();
		if ($model === null) throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
		$model->notifier = $this->module->getNotifier();

		return $model;
	}
}
