<?php

namespace xpbl4\mail\models;

use xpbl4\mail\Notifier;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\helpers\HtmlPurifier;
use yii\helpers\Json;

/**
 * An email template of an event.
 *
 * @property int $id
 * @property string $event
 * @property string $name
 * @property string $subject
 * @property string|null $body
 * @property array $recipients keys of [[Notifier::$recipients]]
 * @property array $addresses fixed addresses
 * @property int $active
 * @property int $created_at
 * @property int $updated_at
 *
 * @property-read string|null $eventLabel
 * @property-read string $recipientsText
 */
class MailTemplate extends ActiveRecord
{
	/** @var Notifier the notifier whose events and recipients the template uses */
	public $notifier;

	/**
	 * {@inheritdoc}
	 */
	public static function tableName()
	{
		return '{{%mail_template}}';
	}

	/**
	 * @return bool whether the table exists
	 */
	public static function isAvailable()
	{
		return static::getDb()->getTableSchema(static::tableName(), true) !== null;
	}

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		if ($this->notifier === null && Yii::$app->has('notifier')) $this->notifier = Yii::$app->get('notifier');
		if ($this->isNewRecord) $this->active = 1;
	}

	/**
	 * {@inheritdoc}
	 */
	public function behaviors()
	{
		return [TimestampBehavior::class];
	}

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['event', 'name', 'subject'], 'required'],
			[['event'], 'in', 'range' => array_keys($this->notifier ? $this->notifier->events : [])],
			[['name', 'subject'], 'string', 'max' => 255],
			[['body'], 'string'],
			// no scripts or event handlers: the body is shown in the editor of every administrator
			[['body'], 'filter', 'filter' => [HtmlPurifier::class, 'process']],
			[['active'], 'boolean'],
			[['recipients'], 'each', 'rule' => ['in', 'range' => array_keys($this->notifier ? $this->notifier->recipients : [])]],
			[['addresses'], 'filter', 'filter' => [$this, 'splitAddresses']],
			[['addresses'], 'each', 'rule' => ['email']],
			[['recipients'], 'required', 'when' => function ($model) { return empty($model->addresses); }, 'message' => Yii::t('xpbl4/mail', 'Choose a recipient or enter an address.')],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'id' => Yii::t('xpbl4/mail', 'ID'),
			'event' => Yii::t('xpbl4/mail', 'Event'),
			'name' => Yii::t('xpbl4/mail', 'Name'),
			'subject' => Yii::t('xpbl4/mail', 'Subject'),
			'body' => Yii::t('xpbl4/mail', 'Body'),
			'recipients' => Yii::t('xpbl4/mail', 'Recipients'),
			'addresses' => Yii::t('xpbl4/mail', 'Other addresses'),
			'active' => Yii::t('xpbl4/mail', 'Active'),
			'created_at' => Yii::t('xpbl4/mail', 'Created'),
			'updated_at' => Yii::t('xpbl4/mail', 'Updated'),
		];
	}

	/**
	 * @param string|array $value addresses separated by commas, semicolons, spaces or lines
	 * @return array
	 */
	public function splitAddresses($value)
	{
		if (is_array($value)) return array_values(array_filter(array_map('trim', $value)));

		return preg_split('/[\s,;]+/', (string)$value, -1, PREG_SPLIT_NO_EMPTY);
	}

	/**
	 * {@inheritdoc}
	 */
	public function afterFind()
	{
		parent::afterFind();
		$this->recipients = $this->recipients ? Json::decode($this->recipients) : [];
		$this->addresses = $this->addresses ? Json::decode($this->addresses) : [];
	}

	/**
	 * {@inheritdoc}
	 */
	public function beforeSave($insert)
	{
		if (!parent::beforeSave($insert)) return false;
		$this->recipients = Json::encode(array_values((array)$this->recipients));
		$this->addresses = Json::encode(array_values((array)$this->addresses));

		return true;
	}

	/**
	 * {@inheritdoc}
	 */
	public function afterSave($insert, $changedAttributes)
	{
		parent::afterSave($insert, $changedAttributes);
		$this->recipients = Json::decode($this->recipients);
		$this->addresses = Json::decode($this->addresses);
	}

	/**
	 * @return string who gets the email: the labels of the chosen recipients and the other addresses
	 */
	public function getRecipientsText()
	{
		$labels = $this->notifier ? $this->notifier->getRecipientLabels() : [];
		$names = [];
		foreach ((array)$this->recipients as $key) $names[] = isset($labels[$key]) ? $labels[$key] : $key;

		return implode(', ', array_merge($names, (array)$this->addresses));
	}

	/**
	 * @return string|null
	 */
	public function getEventLabel()
	{
		$labels = $this->notifier ? $this->notifier->getEventLabels() : [];

		return isset($labels[$this->event]) ? $labels[$this->event] : $this->event;
	}
}
