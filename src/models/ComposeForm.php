<?php

namespace xpbl4\mail\models;

use xpbl4\mail\Notifier;
use Yii;
use yii\base\Model;
use yii\validators\EmailValidator;

/**
 * An email written by a person. Each recipient gets a separate message.
 */
class ComposeForm extends Model
{
	/** @var int|null the template the text was taken from */
	public $template_id;

	/** @var string[]|string `Name <email>` or `email`; a string is split by commas, semicolons and lines */
	public $to = [];

	/** @var string|null the email the answers go to, one of [[Notifier::getReplyToList()]] */
	public $replyTo;

	/** @var string */
	public $subject;

	/** @var string */
	public $body;

	/** @var string|null HTML, for this message only; null: the signature of [[replyTo]] */
	public $signature;

	/** @var Notifier */
	public $notifier;

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		if ($this->replyTo === null) $this->replyTo = key($this->notifier->getReplyToList());
	}

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['to'], 'filter', 'filter' => [$this, 'splitRecipients']],
			[['to'], 'required', 'message' => Yii::t('xpbl4/mail', 'Add at least one person or email address.')],
			[['to'], 'validateRecipients'],
			[['subject', 'body'], 'trim'],
			[['signature'], 'trim', 'skipOnEmpty' => true],
			[['signature'], 'string'],
			[['signature'], 'filter', 'skipOnEmpty' => true, 'filter' => function ($value) { return Notifier::isBlank($value) ? '' : $this->notifier->formatSignature($value); }],
			[['body'], 'filter', 'filter' => [Notifier::class, 'purify']],
			[['body'], 'filter', 'filter' => function ($value) { return Notifier::isBlank($value) ? '' : $value; }],
			[['subject', 'body'], 'required'],
			[['subject'], 'string', 'max' => 255],
			[['replyTo'], 'in', 'range' => array_keys($this->notifier->getReplyToList())],
			[['template_id'], 'in', 'range' => array_keys($this->getTemplateList())],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'template_id' => Yii::t('xpbl4/mail', 'Template'),
			'to' => Yii::t('xpbl4/mail', 'To'),
			'replyTo' => Yii::t('xpbl4/mail', 'From'),
			'subject' => Yii::t('xpbl4/mail', 'Subject'),
			'body' => Yii::t('xpbl4/mail', 'Message'),
			'signature' => Yii::t('xpbl4/mail', 'Signature'),
		];
	}

	/**
	 * @param string|string[] $value
	 * @return string[]
	 */
	public function splitRecipients($value)
	{
		if (!is_array($value)) $value = preg_split('/[,;\r\n]+/', (string)$value);

		return array_values(array_filter(array_map('trim', array_filter($value, 'is_string')), 'strlen'));
	}

	/**
	 * @param string $attribute
	 */
	public function validateRecipients($attribute)
	{
		$validator = new EmailValidator();
		foreach ($this->$attribute as $recipient) {
			[$email] = static::parseRecipient($recipient);
			if (!$validator->validate($email)) $this->addError($attribute, Yii::t('xpbl4/mail', '"{email}" is not an email address.', ['email' => $recipient]));
		}
	}

	/**
	 * @param string $recipient `Name <email>` or `email`
	 * @return array [email, name or null]
	 */
	public static function parseRecipient($recipient)
	{
		if (preg_match('/^(.*)<([^<>]+)>$/', $recipient, $matches)) return [trim($matches[2]), trim($matches[1]) ?: null];

		return [$recipient, null];
	}

	/**
	 * @return string the text of the "Signature" field
	 */
	public function getSignatureText()
	{
		return $this->signature === null ? $this->notifier->getSignature($this->replyTo) : $this->signature;
	}

	/**
	 * @return array [id => name] the templates the current user may start from
	 */
	public function getTemplateList()
	{
		$list = [];
		foreach (MailTemplate::findComposable($this->notifier)->all() as $template) $list[$template->id] = $template->name;

		return $list;
	}

	/**
	 * Saves a message for each recipient and sends it.
	 * @return MailMessage[]|false
	 */
	public function send()
	{
		if (!$this->validate()) return false;

		$messages = [];
		$from = $this->notifier->getReplyToName($this->replyTo);
		$body = $this->notifier->wrap($this->body, ['signature' => $this->getSignatureText()]);
		foreach ($this->to as $recipient) {
			[$email, $name] = static::parseRecipient($recipient);
			$key = strtolower($email);
			if (isset($messages[$key])) continue;

			$messages[$key] = new MailMessage([
				'template_id' => $this->template_id ?: null,
				'recipient' => $email,
				'recipient_name' => $name,
				'reply_to' => $this->replyTo ?: null,
				'reply_to_name' => $from,
				'subject' => $this->subject,
				'body' => $body,
				'status' => MailMessage::STATUS_QUEUED,
				'created_by' => Yii::$app->user->id,
			]);
		}

		// all or nothing: a half-saved list would be sent twice when the person tries again
		$saved = MailMessage::getDb()->transaction(function ($db) use ($messages) {
			foreach ($messages as $message) {
				if ($message->save()) continue;
				$this->addErrors(['to' => $message->getFirstErrors()]);
				$db->getTransaction()->rollBack();
				return false;
			}
			return true;
		});
		if (!$saved) return false;

		foreach ($messages as $message) $this->notifier->push($message);

		return array_values($messages);
	}
}
