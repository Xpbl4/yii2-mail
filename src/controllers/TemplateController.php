<?php

namespace xpbl4\mail\controllers;

use xpbl4\mail\models\MailTemplate;
use xpbl4\mail\models\MailTemplateSearch;
use Yii;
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
			'dataProvider' => $searchModel->search(Yii::$app->request->queryParams),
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
		if ($model->load(Yii::$app->request->post()) && $model->save()) return $this->redirect(['update', 'id' => $model->id]);

		return $this->render('update', ['model' => $model, 'notifier' => $this->module->getNotifier()]);
	}

	/**
	 * @param int $id
	 * @return Response
	 */
	public function actionDelete($id)
	{
		$this->findModel($id)->delete();

		return $this->redirect(['index']);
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
		$model = MailTemplate::findOne($id);
		if ($model === null) throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));
		$model->notifier = $this->module->getNotifier();

		return $model;
	}
}
