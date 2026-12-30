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
use yii\helpers\HtmlPurifier;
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
	 * the events the application sends.
	 * An event with `system` => true is a message the application needs (a password reset): `recipient` is a callable that
	 * returns [email => name] for the event's parameters, `subject` and `body` are the text used when no template is saved.
	 * It is sent at once and its text is not kept in the log, because it may hold a password or a one-time link.
	 */
	public $events = [];

	/**
	 * @var array [key => ['label' => string, 'value' => callable(array $params): array]] the recipients a template may choose;
	 * `value` returns the addresses for the event's parameters: [email => name] or [email]
	 */
	public $recipients = [];

	/**
	 * @var array|callable [id => name] the groups (offices, teams) whose shared templates the current user may use;
	 * a callable returns the list
	 */
	public $groups = [];

	/** @var string what a group is called */
	public $groupLabel = 'Group';

	/** @var callable|null `function (string $search): array` returns [email => name], the people offered in the "To" field of a new message */
	public $contacts;

	/** @var array|callable [email => `Name <email>`] who a new message may be from: the answers go there and the recipient sees the name; the first one by default */
	public $replyTo = [];

	/** @var array|callable [email => text] the saved signatures of the people in [[replyTo]]; the others get [[defaultSignature()]] */
	public $signatures = [];

	/** @var callable|null `function (int $id): string|null` returns the name of the user who wrote a message */
	public $authorName;

	/** @var array the lists returned by the callables of this request */
	private $_lists = [];

	/** @var string|array|callable the sender: email, [email => name], or a callable that returns one of them */
	public $sender;

	/** @var MailerInterface|string|array */
	public $mailer = 'mailer';

	/**
	 * @var string|null the mail view that wraps the body of every template (header, signature, styles), rendered
	 * by the mailer with its HTML layout; it gets `$body` (the rendered template) and `$params` (the event's parameters;
	 * `signature` is the HTML of the signature, null when the view signs the message itself).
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
		if ($this->isSystemEvent($event)) return $this->notifySystem($event, $params);
		if (!MailTemplate::isAvailable()) return [];

		$messages = [];
		$templates = MailTemplate::find()->where(['type' => MailTemplate::TYPE_AUTO, 'event' => $event, 'active' => 1])->orderBy(['id' => SORT_ASC])->all();
		foreach ($templates as $template) {
			$known = array_keys($this->getPlaceholders($event));
			$subject = $this->render($template->subject, $params, false, $known);
			$body = $this->wrap($this->render($template->body, $params, true, $known), $params + ['signature' => $this->getEventSignature($event, $params)]);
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
	 * Sends a message the application needs, at once and without keeping its text.
	 * @param string $event
	 * @param array $params
	 * @return MailMessage[]
	 */
	protected function notifySystem($event, array $params)
	{
		$template = MailTemplate::isAvailable() ? MailTemplate::findOne(['type' => MailTemplate::TYPE_SYSTEM, 'event' => $event]) : null;
		if ($template === null) $template = $this->createSystemTemplate($event);

		$messages = [];
		$known = array_keys($this->getPlaceholders($event));
		foreach ((array)call_user_func($this->events[$event]['recipient'], $params) as $email => $name) {
			$message = new MailMessage([
				'template_id' => $template->id,
				'event' => $event,
				'recipient' => $email,
				'recipient_name' => $name ?: null,
				'subject' => $this->render($template->subject, $params, false, $known),
				'status' => MailMessage::STATUS_QUEUED,
			]);
			if (!$message->save()) {
				Yii::error(['message' => 'The message is not saved', 'errors' => $message->errors], __METHOD__);
				continue;
			}
			$message->body = $this->wrap($this->render($template->body, $params, true, $known), $params);
			$this->send($message);
			$messages[] = $message;
		}

		return $messages;
	}

	/**
	 * @param string $event
	 * @return MailTemplate a new template with the default text of a system event
	 */
	public function createSystemTemplate($event)
	{
		return new MailTemplate([
			'notifier' => $this,
			'type' => MailTemplate::TYPE_SYSTEM,
			'event' => $event,
			'name' => $this->events[$event]['label'],
			'subject' => $this->events[$event]['subject'],
			'body' => $this->events[$event]['body'],
		]);
	}

	/**
	 * @param string $event
	 * @return bool
	 */
	public function isSystemEvent($event)
	{
		return (bool)ArrayHelper::getValue($this->events, [$event, 'system'], false);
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
			$mail = $mailer->compose()
				->setFrom($this->getSender($message->reply_to_name))
				->setTo($to)
				->setSubject($message->subject);
			$mail->setHtmlBody($this->embedImages($message->body, $mail));
			if ($message->reply_to) $mail->setReplyTo($message->reply_to);
			if (!$mail->send()) $message->error = Yii::t('xpbl4/mail', 'The mailer did not send the message.');
		} catch (\Throwable $e) {
			$message->error = get_class($e).': '.$e->getMessage();
		}

		$message->status = $message->error === null ? MailMessage::STATUS_SENT : MailMessage::STATUS_FAILED;
		$message->sent_at = $message->error === null ? time() : null;
		$message->save(false, ['status', 'error', 'sent_at']);

		return $message->error === null;
	}

	/**
	 * Attaches the pictures of the text to the mail: mail programs do not show a picture written in the HTML itself.
	 * @param string $body
	 * @param \yii\mail\MessageInterface $mail
	 * @return string
	 */
	protected function embedImages($body, $mail)
	{
		$images = [];

		return preg_replace_callback('~(<img\b[^>]*?\bsrc=")data:image/(png|jpeg|gif);base64,([^"]++)~i', function ($matches) use ($mail, &$images) {
			$key = md5($matches[3]);
			if (!isset($images[$key])) {
				$images[$key] = $mail->embedContent(base64_decode(rawurldecode($matches[3])), ['fileName' => $key.'.'.strtolower($matches[2]), 'contentType' => 'image/'.strtolower($matches[2])]);
			}

			return $matches[1].$images[$key];
		}, (string)$body);
	}

	/**
	 * Replaces the placeholders `{key}` with the values of the parameters; an unknown placeholder is left as it is.
	 * In a link the HTML filter encodes the braces, so `%7Bkey%7D` is a placeholder too.
	 * @param string $text
	 * @param array $params
	 * @param bool $encode whether the values are HTML-encoded
	 * @param string[] $known the placeholders that become empty when they have no value
	 * @return string
	 */
	public function render($text, array $params, $encode, array $known = [])
	{
		return preg_replace_callback('/(?:\{|%7B)([\w.\-]+)(?:\}|%7D)/i', function ($matches) use ($params, $encode, $known) {
			$value = ArrayHelper::getValue($params, $matches[1]);
			if ($value === null || is_array($value) || (is_object($value) && !method_exists($value, '__toString'))) return in_array($matches[1], $known, true) ? '' : $matches[0];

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

		if ($template->isComposable()) {
			$email = key($this->getReplyToList());
			$params['signature'] = $this->getSignature($email);
		}

		return [
			'subject' => $this->render($template->subject, $params, false),
			'body' => $this->wrap($this->render($template->body, $params, true), $params),
		];
	}

	/**
	 * @param bool|null $system true: only the system events, false: without them, null: all
	 * @return array [name => label]
	 */
	public function getEventLabels($system = null)
	{
		$labels = [];
		foreach ($this->events as $name => $event) {
			if ($system === null || $system === $this->isSystemEvent($name)) $labels[$name] = ArrayHelper::getValue($event, 'label');
		}

		return $labels;
	}

	/**
	 * @return array [id => name] the groups of the current user
	 */
	public function getGroupList()
	{
		return $this->getList('groups');
	}

	/**
	 * @return array [email => label] where the answers may go
	 */
	public function getReplyToList()
	{
		return $this->getList('replyTo');
	}

	/**
	 * @param string|null $email
	 * @return string|null the name from [[replyTo]]
	 */
	public function getReplyToName($email)
	{
		$label = ArrayHelper::getValue($this->getReplyToList(), [$email]);

		return $label === null ? null : (trim(str_replace('<'.$email.'>', '', $label)) ?: null);
	}

	/**
	 * @param string $name
	 * @return string HTML, the signature of a person or a group that has not saved one
	 */
	public function defaultSignature($name)
	{
		return static::purify('<p>'.Yii::t('xpbl4/mail', 'Warm regards,<br>{name}', ['name' => Html::encode($name)]).'</p>');
	}

	/**
	 * @param string|null $signature a saved signature; one saved as plain text keeps its lines
	 * @return string HTML
	 */
	public function formatSignature($signature)
	{
		$signature = (string)$signature;

		return static::purify(strip_tags($signature) === $signature ? nl2br($signature) : $signature);
	}

	/**
	 * @param string|null $signature from [[SignatureInput]]
	 * @param string $name whose signature it is
	 * @return string|null HTML to save; null when it is empty or the default one, which follows the name
	 */
	public function filterSignature($signature, $name)
	{
		$signature = $this->formatSignature($signature);

		return static::isBlank($signature) || $signature === $this->defaultSignature($name) ? null : $signature;
	}

	/**
	 * @param string $html
	 * @return string safe HTML; the pictures inserted in the editor stay
	 */
	public static function purify($html)
	{
		return HtmlPurifier::process((string)$html, [
			'URI.AllowedSchemes' => ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true, 'data' => true],
			'Attr.DefaultImageAlt' => '', // otherwise the end of the picture's data
		]);
	}

	/**
	 * @param string $html
	 * @return bool whether there is no text and no picture: an empty editor leaves an empty paragraph
	 */
	public static function isBlank($html)
	{
		return trim(html_entity_decode(strip_tags((string)$html, '<img>')), " \t\r\n\xC2\xA0") === '';
	}

	/**
	 * @param string|null $email one of [[replyTo]]
	 * @return string HTML
	 */
	public function getSignature($email)
	{
		$signature = ArrayHelper::getValue($this->getList('signatures'), [$email]);

		return $signature ? $this->formatSignature($signature) : $this->defaultSignature($this->getReplyToName($email));
	}

	/**
	 * @param string $event
	 * @param array $params
	 * @return string|null the text returned by `signature` of the event: `function (array $params): string|null`
	 */
	protected function getEventSignature($event, array $params)
	{
		$signature = ArrayHelper::getValue($this->events, [$event, 'signature']);

		$signature = is_callable($signature) ? call_user_func($signature, $params) : null;

		return $signature ? $this->formatSignature($signature) : null;
	}

	/**
	 * @param string $search
	 * @return array [email => name]
	 */
	public function findContacts($search)
	{
		return $this->contacts === null ? [] : (array)call_user_func($this->contacts, $search);
	}

	/**
	 * @param int|null $id
	 * @return string|null the name of the user who wrote a message
	 */
	public function getAuthorName($id)
	{
		if (!$id || $this->authorName === null) return null;
		if (!isset($this->_lists['author'][$id])) $this->_lists['author'][$id] = (string)call_user_func($this->authorName, $id);

		return $this->_lists['author'][$id] ?: null;
	}

	/**
	 * @param string $property a property that holds a list or a callable
	 * @return array
	 */
	private function getList($property)
	{
		if (!is_callable($this->$property)) return (array)$this->$property;
		if (!isset($this->_lists[$property])) $this->_lists[$property] = (array)call_user_func($this->$property);

		return $this->_lists[$property];
	}

	/**
	 * @return array [key => label], with the group: `Sending office: Office Admin`
	 */
	public function getRecipientLabels()
	{
		return array_map(function ($recipient) {
			$group = ArrayHelper::getValue($recipient, 'group');

			return ($group ? $group.': ' : '').ArrayHelper::getValue($recipient, 'label');
		}, $this->recipients);
	}

	/**
	 * @return array [group => [key => label]]; the recipients without a group come first
	 */
	public function getRecipientGroups()
	{
		$people = Yii::t('xpbl4/mail', 'People');
		$groups = [$people => []];
		foreach ($this->recipients as $key => $recipient) $groups[ArrayHelper::getValue($recipient, 'group') ?: $people][$key] = ArrayHelper::getValue($recipient, 'label');

		return array_filter($groups);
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
	 * @param string|null $name shown to the recipient instead of the configured name; the address stays
	 * @return string|array
	 */
	public function getSender($name = null)
	{
		$sender = is_callable($this->sender) ? call_user_func($this->sender) : $this->sender;
		if (!$name) return $sender;
		$email = is_array($sender) ? key($sender) : $sender;

		return [is_int($email) ? current($sender) : $email => $name];
	}
}
