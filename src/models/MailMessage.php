<?php

namespace xpbl4\mail\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * A message sent to one recipient: the log of the sent mail.
 *
 * @property int $id
 * @property int|null $template_id
 * @property string $event
 * @property string $recipient
 * @property string|null $recipient_name
 * @property string $subject
 * @property string|null $body
 * @property int $status
 * @property string|null $error
 * @property int $created_at
 * @property int|null $sent_at
 *
 * @property MailTemplate|null $template
 * @property-read string $statusLabel
 * @property-read string $to `Name <email>`
 */
class MailMessage extends ActiveRecord
{
	const STATUS_QUEUED = 1;
	const STATUS_SENT = 2;
	const STATUS_FAILED = 3;
	const STATUS_CANCELLED = 4;

	/**
	 * {@inheritdoc}
	 */
	public static function tableName()
	{
		return '{{%mail_message}}';
	}

	/**
	 * {@inheritdoc}
	 */
	public function behaviors()
	{
		return [['class' => TimestampBehavior::class, 'updatedAtAttribute' => false]];
	}

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['event', 'recipient', 'subject', 'status'], 'required'],
			[['template_id', 'status'], 'integer'],
			[['recipient'], 'email'],
			[['event', 'recipient', 'recipient_name', 'subject'], 'string', 'max' => 255],
			[['body', 'error'], 'string'],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'id' => Yii::t('xpbl4/mail', 'ID'),
			'template_id' => Yii::t('xpbl4/mail', 'Template'),
			'event' => Yii::t('xpbl4/mail', 'Event'),
			'recipient' => Yii::t('xpbl4/mail', 'To'),
			'to' => Yii::t('xpbl4/mail', 'To'),
			'recipient_name' => Yii::t('xpbl4/mail', 'Recipient name'),
			'subject' => Yii::t('xpbl4/mail', 'Subject'),
			'body' => Yii::t('xpbl4/mail', 'Body'),
			'status' => Yii::t('xpbl4/mail', 'Status'),
			'error' => Yii::t('xpbl4/mail', 'Error'),
			'created_at' => Yii::t('xpbl4/mail', 'Created'),
			'sent_at' => Yii::t('xpbl4/mail', 'Sent'),
		];
	}

	/**
	 * @return array
	 */
	public static function statusLabels()
	{
		return [
			self::STATUS_QUEUED => Yii::t('xpbl4/mail', 'Queued'),
			self::STATUS_SENT => Yii::t('xpbl4/mail', 'Sent'),
			self::STATUS_FAILED => Yii::t('xpbl4/mail', 'Failed'),
			self::STATUS_CANCELLED => Yii::t('xpbl4/mail', 'Cancelled'),
		];
	}

	/**
	 * @return string
	 */
	public function getStatusLabel()
	{
		$labels = static::statusLabels();

		return isset($labels[$this->status]) ? $labels[$this->status] : (string)$this->status;
	}

	/**
	 * @return string `Name <email>`, or the email when there is no name
	 */
	public function getTo()
	{
		return $this->recipient_name ? $this->recipient_name.' <'.$this->recipient.'>' : $this->recipient;
	}

	/**
	 * @return bool whether the message waits in the queue and may be cancelled
	 */
	public function canCancel()
	{
		return (int)$this->status === self::STATUS_QUEUED;
	}

	/**
	 * @return bool whether the message may be sent again
	 */
	public function canResend()
	{
		return (int)$this->status !== self::STATUS_QUEUED;
	}

	/**
	 * @return \yii\db\ActiveQuery
	 */
	public function getTemplate()
	{
		return $this->hasOne(MailTemplate::class, ['id' => 'template_id']);
	}
}
