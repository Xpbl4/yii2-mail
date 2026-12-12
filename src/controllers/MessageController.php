<?php

namespace xpbl4\mail\controllers;

use xpbl4\mail\models\MailMessage;
use xpbl4\mail\models\MailMessageSearch;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * The sent mail and the mail in the queue, as folders of a mailbox.
 */
class MessageController extends Controller
{
	protected $postActions = ['resend', 'cancel'];

	/**
	 * Sent: the messages that left the queue (sent, failed, cancelled).
	 * @return string
	 */
	public function actionIndex()
	{
		return $this->renderFolder([MailMessage::STATUS_SENT, MailMessage::STATUS_FAILED, MailMessage::STATUS_CANCELLED]);
	}

	/**
	 * Queue: the messages that wait to be sent.
	 * @return string
	 */
	public function actionQueue()
	{
		return $this->renderFolder(MailMessage::STATUS_QUEUED);
	}

	/**
	 * @param int $id
	 * @return string
	 */
	public function actionView($id)
	{
		return $this->render('view', ['model' => $this->findModel($id), 'notifier' => $this->module->getNotifier()]);
	}

	/**
	 * Puts the message back to the queue.
	 * @param int $id
	 * @return Response
	 */
	public function actionResend($id)
	{
		$message = $this->findModel($id);
		if ($message->canResend()) {
			$message->setAttributes(['status' => MailMessage::STATUS_QUEUED, 'error' => null, 'sent_at' => null], false);
			$message->save(false, ['status', 'error', 'sent_at']);
			$this->module->getNotifier()->push($message);
		}

		return $this->redirect(['view', 'id' => $message->id]);
	}

	/**
	 * Takes a waiting message out of the queue: its job finds it cancelled and does not send it.
	 * @param int $id
	 * @return Response
	 */
	public function actionCancel($id)
	{
		$message = $this->findModel($id);
		if ($message->canCancel()) {
			$message->status = MailMessage::STATUS_CANCELLED;
			$message->save(false, ['status']);
		}

		return $this->redirect(['view', 'id' => $message->id]);
	}

	/**
	 * @param int|int[] $status
	 * @return string
	 */
	protected function renderFolder($status)
	{
		$searchModel = new MailMessageSearch();

		return $this->render('index', [
			'searchModel' => $searchModel,
			'dataProvider' => $searchModel->search(Yii::$app->request->queryParams, $status),
			'notifier' => $this->module->getNotifier(),
		]);
	}

	/**
	 * @param int $id
	 * @return MailMessage
	 * @throws NotFoundHttpException
	 */
	protected function findModel($id)
	{
		$model = MailMessage::findOne($id);
		if ($model === null) throw new NotFoundHttpException(Yii::t('yii', 'Page not found.'));

		return $model;
	}
}
