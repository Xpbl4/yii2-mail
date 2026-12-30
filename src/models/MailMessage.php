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
 * @property string|null $event null when a person wrote the message
 * @property string $recipient
 * @property string|null $recipient_name
 * @property string|null $reply_to the person the message is from: the answers go to this email
 * @property string|null $reply_to_name the recipient sees this name as the sender
 * @property string $subject
 * @property string|null $body
 * @property int $status
 * @property string|null $error
 * @property int $created_at
 * @property int|null $created_by the user who wrote the message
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
			[['recipient', 'subject', 'status'], 'required'],
			[['template_id', 'status', 'created_by'], 'integer'],
			[['recipient', 'reply_to'], 'email'],
			[['event', 'recipient', 'recipient_name', 'reply_to_name', 'subject'], 'string', 'max' => 255],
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
			'reply_to' => Yii::t('xpbl4/mail', 'From'),
			'from' => Yii::t('xpbl4/mail', 'From'),
			'subject' => Yii::t('xpbl4/mail', 'Subject'),
			'body' => Yii::t('xpbl4/mail', 'Body'),
			'status' => Yii::t('xpbl4/mail', 'Status'),
			'error' => Yii::t('xpbl4/mail', 'Error'),
			'created_at' => Yii::t('xpbl4/mail', 'Created'),
			'created_by' => Yii::t('xpbl4/mail', 'Written by'),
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
	 * @return string|null the person the message is from: `Name <email>`, or the email when there is no name
	 */
	public function getFrom()
	{
		return $this->reply_to_name ? $this->reply_to_name.' <'.$this->reply_to.'>' : $this->reply_to;
	}

	/**
	 * @return bool whether the message waits in the queue and may be cancelled
	 */
	public function canCancel()
	{
		return (int)$this->status === self::STATUS_QUEUED;
	}

	/**
	 * @return bool whether the message may be sent again; the text of a system message is not kept
	 */
	public function canResend()
	{
		return (int)$this->status !== self::STATUS_QUEUED && $this->body !== null;
	}

	/**
	 * @return \yii\db\ActiveQuery
	 */
	public function getTemplate()
	{
		return $this->hasOne(MailTemplate::class, ['id' => 'template_id']);
	}
}
