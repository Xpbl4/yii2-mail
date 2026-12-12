<?php

namespace xpbl4\mail\jobs;

use xpbl4\mail\models\MailMessage;
use xpbl4\mail\Notifier;
use Yii;
use yii\base\BaseObject;
use yii\base\Exception;
use yii\di\Instance;

/**
 * Sends a saved message; a failed send fails the job, so the queue log shows it.
 */
class SendJob extends BaseObject implements \yii\queue\JobInterface
{
	/** @var int id of the MailMessage */
	public $id;

	/** @var string id of the notifier component */
	public $notifier = 'notifier';

	/**
	 * @return string what the job sends, for the job log: `Email to <recipient>: <subject>`
	 */
	public function getTitle()
	{
		$message = MailMessage::find()->select(['recipient', 'subject'])->where(['id' => $this->id])->one();

		return $message === null ? '' : Yii::t('xpbl4/mail', 'Email to {recipient}: {subject}', ['recipient' => $message->recipient, 'subject' => $message->subject]);
	}

	/**
	 * {@inheritdoc}
	 */
	public function execute($queue)
	{
		$message = MailMessage::findOne($this->id);
		if ($message === null || (int)$message->status !== MailMessage::STATUS_QUEUED) return; // sent or cancelled

		/** @var Notifier $notifier */
		$notifier = Instance::ensure($this->notifier, Notifier::class);
		if (!$notifier->send($message)) throw new Exception($message->error);
	}
}
