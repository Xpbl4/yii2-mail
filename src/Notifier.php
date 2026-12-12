<?php

namespace xpbl4\mail;

use xpbl4\mail\jobs\SendJob;
use xpbl4\mail\models\MailMessage;
use xpbl4\mail\models\MailTemplate;
use Yii;
use yii\base\Component;
use yii\di\Instance;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\mail\MailerInterface;

/**
 * Sends the email templates of an application event.
 *
 * ```php
 * 'notifier' => [
 *     'class' => \xpbl4\mail\Notifier::class,
 *     'sender' => ['noreply@example.com' => 'Example'],
 *     'events' => [
 *         'user.created' => [
 *             'label' => 'User created',
 *             'placeholders' => ['user.name' => 'User name', 'user.email' => ['label' => 'User email', 'example' => 'john@example.com']],
 *         ],
 *     ],
 *     'recipients' => [
 *         'user' => ['label' => 'The user', 'value' => function ($params) { return [$params['user']->email => $params['user']->name]; }],
 *     ],
 * ],
 *
 * Yii::$app->notifier->notify('user.created', ['user' => $user]);
 * ```
 *
 * Every active template of the event is rendered with the event's parameters and one message is
 * saved and sent to each of its recipients. Placeholders `{name}` are read from the parameters
 * with [[ArrayHelper::getValue()]], so `{user.name}` is `$params['user']->name`.
 */
class Notifier extends Component
{
	/**
	 * @var array [name => ['label' => string, 'placeholders' => [key => label or ['label' => string, 'example' => string]]]]
	 * the events the application sends
	 */
	public $events = [];

	/**
	 * @var array [key => ['label' => string, 'value' => callable(array $params): array]] the recipients a template may choose;
	 * `value` returns the addresses for the event's parameters: [email => name] or [email]
	 */
	public $recipients = [];

	/** @var string|array|callable the sender: email, [email => name], or a callable that returns one of them */
	public $sender;

	/** @var MailerInterface|string|array */
	public $mailer = 'mailer';

	/**
	 * @var string|null the mail view that wraps the body of every template (header, signature, styles), rendered
	 * by the mailer with its HTML layout; it gets `$body` (the rendered template) and `$params` (the event's parameters).
	 * Null sends the body as it is.
	 */
	public $view;

	/** @var \yii\queue\Queue|string|array|false the queue the messages are sent through; false sends them at once */
	public $queue = 'queue';

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		Module::registerTranslations();
	}

	/**
	 * Saves and sends the messages of the active templates of an event.
	 * @param string $event
	 * @param array $params
	 * @return MailMessage[]
	 */
	public function notify($event, array $params = [])
	{
		if (!MailTemplate::isAvailable()) return [];

		$messages = [];
		$templates = MailTemplate::find()->where(['event' => $event, 'active' => 1])->orderBy(['id' => SORT_ASC])->all();
		foreach ($templates as $template) {
			$subject = $this->render($template->subject, $params, false);
			$body = $this->wrap($this->render($template->body, $params, true), $params);
			foreach ($this->getAddresses($template, $params) as $email => $name) {
				$message = new MailMessage([
					'template_id' => $template->id,
					'event' => $event,
					'recipient' => $email,
					'recipient_name' => $name === $email ? null : $name,
					'subject' => $subject,
					'body' => $body,
					'status' => MailMessage::STATUS_QUEUED,
				]);
				if (!$message->save()) {
					Yii::error(['message' => 'The message is not saved', 'errors' => $message->errors], __METHOD__);
					continue;
				}
				$this->push($message);
				$messages[] = $message;
			}
		}

		return $messages;
	}

	/**
	 * Sends a saved message through the queue, or at once when there is no queue.
	 * @param MailMessage $message
	 */
	public function push(MailMessage $message)
	{
		if ($this->queue === false) {
			$this->send($message);
			return;
		}

		/** @var \yii\queue\Queue $queue */
		$queue = Instance::ensure($this->queue, \yii\queue\Queue::class);
		$queue->push(new SendJob(['id' => $message->id]));
	}

	/**
	 * @param MailMessage $message
	 * @return bool
	 */
	public function send(MailMessage $message)
	{
		$to = $message->recipient_name ? [$message->recipient => $message->recipient_name] : $message->recipient;

		$message->error = null;
		try {
			/** @var MailerInterface $mailer */
			$mailer = Instance::ensure($this->mailer, MailerInterface::class);
			$sent = $mailer->compose()
				->setFrom($this->getSender())
				->setTo($to)
				->setSubject($message->subject)
				->setHtmlBody($message->body)
				->send();
			if (!$sent) $message->error = Yii::t('xpbl4/mail', 'The mailer did not send the message.');
		} catch (\Throwable $e) {
			$message->error = get_class($e).': '.$e->getMessage();
		}

		$message->status = $message->error === null ? MailMessage::STATUS_SENT : MailMessage::STATUS_FAILED;
		$message->sent_at = $message->error === null ? time() : null;
		$message->save(false, ['status', 'error', 'sent_at']);

		return $message->error === null;
	}

	/**
	 * Replaces the placeholders `{key}` with the values of the parameters; a placeholder with no value is left as it is.
	 * In a link the HTML filter encodes the braces, so `%7Bkey%7D` is a placeholder too.
	 * @param string $text
	 * @param array $params
	 * @param bool $encode whether the values are HTML-encoded
	 * @return string
	 */
	public function render($text, array $params, $encode)
	{
		return preg_replace_callback('/(?:\{|%7B)([\w.\-]+)(?:\}|%7D)/i', function ($matches) use ($params, $encode) {
			$value = ArrayHelper::getValue($params, $matches[1]);
			if ($value === null || is_array($value) || (is_object($value) && !method_exists($value, '__toString'))) return $matches[0];

			return $encode ? Html::encode((string)$value) : (string)$value;
		}, (string)$text);
	}

	/**
	 * Puts a rendered body into [[view]], so the message is saved and sent as the recipient sees it.
	 * @param string $body
	 * @param array $params
	 * @return string
	 */
	public function wrap($body, array $params)
	{
		if ($this->view === null) return $body;

		/** @var \yii\mail\BaseMailer $mailer */
		$mailer = Instance::ensure($this->mailer, MailerInterface::class);

		return $mailer->render($this->view, ['body' => $body, 'params' => $params], $mailer->htmlLayout);
	}

	/**
	 * @param string $event
	 * @return array [key => ['label' => string, 'example' => string|null]]
	 */
	public function getPlaceholders($event)
	{
		$placeholders = [];
		foreach (ArrayHelper::getValue($this->events, [$event, 'placeholders'], []) as $key => $placeholder) {
			$placeholders[$key] = is_array($placeholder)
				? ['label' => ArrayHelper::getValue($placeholder, 'label', $key), 'example' => ArrayHelper::getValue($placeholder, 'example')]
				: ['label' => $placeholder, 'example' => null];
		}

		return $placeholders;
	}

	/**
	 * Renders a template with the examples of its event's placeholders; a placeholder with no example shows its label.
	 * @param MailTemplate $template
	 * @return array ['subject' => string, 'body' => string]
	 */
	public function preview(MailTemplate $template)
	{
		$params = [];
		foreach ($this->getPlaceholders($template->event) as $key => $placeholder) {
			ArrayHelper::setValue($params, $key, $placeholder['example'] !== null ? $placeholder['example'] : '['.$placeholder['label'].']');
		}

		return [
			'subject' => $this->render($template->subject, $params, false),
			'body' => $this->wrap($this->render($template->body, $params, true), $params),
		];
	}

	/**
	 * @return array [name => label]
	 */
	public function getEventLabels()
	{
		return array_map(function ($event) { return ArrayHelper::getValue($event, 'label'); }, $this->events);
	}

	/**
	 * @return array [key => label]
	 */
	public function getRecipientLabels()
	{
		return array_map(function ($recipient) { return ArrayHelper::getValue($recipient, 'label'); }, $this->recipients);
	}

	/**
	 * @param MailTemplate $template
	 * @param array $params
	 * @return array [email => name], each address once
	 */
	public function getAddresses(MailTemplate $template, array $params)
	{
		$addresses = [];
		foreach ((array)$template->recipients as $key) {
			$value = ArrayHelper::getValue($this->recipients, [$key, 'value']);
			if (!is_callable($value)) continue;
			foreach ((array)call_user_func($value, $params, $this) as $email => $name) {
				if (is_int($email)) $email = $name;
				if (!empty($email)) $addresses[strtolower(trim($email))] = $name ?: $email;
			}
		}
		foreach ((array)$template->addresses as $email) {
			$addresses[strtolower(trim($email))] = $email;
		}

		return $addresses;
	}

	/**
	 * @return string the sender for people: `Name <email>`
	 */
	public function getSenderText()
	{
		$sender = $this->getSender();
		if (!is_array($sender)) return (string)$sender;
		$email = key($sender);
		$name = current($sender);

		return is_int($email) ? (string)$name : ($name ? $name.' <'.$email.'>' : $email);
	}

	/**
	 * @return string|array
	 */
	public function getSender()
	{
		return is_callable($this->sender) ? call_user_func($this->sender) : $this->sender;
	}
}
