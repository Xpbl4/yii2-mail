<?php

namespace xpbl4\mail\models;

use xpbl4\mail\Notifier;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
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
 * @property-read string $typeLabel
 * @property-read array $typeList
 * @property-read string|null $eventLabel
 * @property-read string $recipientsText
 */
class MailTemplate extends ActiveRecord
{
	/** the application needs the message (password reset): always active, sent to the person it concerns, one per event */
	const TYPE_SYSTEM = 'system';
	/** sent by the application on an event, to the recipients of the template */
	const TYPE_AUTO = 'auto';
	/** a person starts an email from it; only its author sees it */
	const TYPE_PERSONAL = 'personal';
	/** a person starts an email from it; everyone of the group sees it, see [[Notifier::$groups]] */
	const TYPE_GROUP = 'group';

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
		if ($this->isNewRecord && $this->type === null) $this->type = self::TYPE_PERSONAL;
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
			[['type', 'name', 'subject'], 'required'],
			[['type'], 'in', 'range' => function ($model) { return array_keys($model->getTypeList()); }, 'when' => function ($model) { return $model->isNewRecord; }],
			[['event'], 'required', 'when' => function ($model) { return !$model->isComposable(); }, 'enableClientValidation' => false],
			[['event'], 'in', 'range' => array_keys($this->notifier ? $this->notifier->getEventLabels($this->isSystem()) : []), 'when' => function ($model) { return !$model->isComposable(); }],
			[['event'], 'unique', 'targetAttribute' => ['event', 'type'], 'when' => function ($model) { return $model->isSystem(); }],
			[['group_id'], 'required', 'when' => function ($model) { return $model->type === self::TYPE_GROUP; }, 'enableClientValidation' => false],
			[['group_id'], 'in', 'range' => function ($model) { return array_keys($model->notifier ? $model->notifier->getGroupList() : []); }, 'when' => function ($model) { return $model->type === self::TYPE_GROUP; }],
			[['name', 'subject'], 'string', 'max' => 255],
			[['body'], 'string'],
			// no scripts or event handlers: the body is shown in the editor of every administrator
			[['body'], 'filter', 'filter' => [Notifier::class, 'purify']],
			[['active'], 'boolean'],
			[['recipients'], 'each', 'rule' => ['in', 'range' => array_keys($this->notifier ? $this->notifier->recipients : [])]],
			[['addresses'], 'filter', 'filter' => [$this, 'splitAddresses']],
			[['addresses'], 'each', 'rule' => ['email']],
			[['recipients'], 'required', 'when' => function ($model) { return $model->type === self::TYPE_AUTO && empty($model->addresses); }, 'enableClientValidation' => false, 'message' => Yii::t('xpbl4/mail', 'Choose a recipient or enter an address.')],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function attributeLabels()
	{
		return [
			'id' => Yii::t('xpbl4/mail', 'ID'),
			'type' => Yii::t('xpbl4/mail', 'Type'),
			'group_id' => $this->notifier ? $this->notifier->groupLabel : Yii::t('xpbl4/mail', 'Group'),
			'event' => Yii::t('xpbl4/mail', 'Sent when'),
			'name' => Yii::t('xpbl4/mail', 'Name'),
			'subject' => Yii::t('xpbl4/mail', 'Subject'),
			'body' => Yii::t('xpbl4/mail', 'Message'),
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
		if ($insert && $this->isComposable() && $this->owner_id === null && Yii::$app->has('user')) $this->owner_id = Yii::$app->user->id;
		// only the fields of the type are kept
		if ($this->isComposable()) $this->event = null;
		if ($this->type !== self::TYPE_GROUP) $this->group_id = null;
		if ($this->type !== self::TYPE_AUTO) $this->recipients = $this->addresses = [];
		if ($this->isSystem()) $this->active = 1;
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
	 * @return bool whether a person may start an email from the template
	 */
	public function isComposable()
	{
		return in_array($this->type, [self::TYPE_PERSONAL, self::TYPE_GROUP], true);
	}

	/**
	 * @return bool
	 */
	public function isSystem()
	{
		return $this->type === self::TYPE_SYSTEM;
	}

	/**
	 * @return array [type => label]
	 */
	public static function typeLabels()
	{
		return [
			self::TYPE_SYSTEM => Yii::t('xpbl4/mail', 'System'),
			self::TYPE_AUTO => Yii::t('xpbl4/mail', 'Automatic'),
			self::TYPE_PERSONAL => Yii::t('xpbl4/mail', 'Personal'),
			self::TYPE_GROUP => Yii::t('xpbl4/mail', 'Group'),
		];
	}

	/**
	 * @return array [type => label] the types of a new template; the system templates come with the application
	 */
	public function getTypeList()
	{
		$labels = static::typeLabels();
		$list = [self::TYPE_PERSONAL => $labels[self::TYPE_PERSONAL]];
		if ($this->notifier && $this->notifier->getGroupList()) $list[self::TYPE_GROUP] = $this->notifier->groupLabel;
		if ($this->notifier && $this->notifier->getEventLabels(false)) $list[self::TYPE_AUTO] = $labels[self::TYPE_AUTO];

		return $list;
	}

	/**
	 * @return string the type for people; a group template shows its group
	 */
	public function getTypeLabel()
	{
		$labels = static::typeLabels();
		if ($this->type !== self::TYPE_GROUP || !$this->notifier) return isset($labels[$this->type]) ? $labels[$this->type] : (string)$this->type;
		$groups = $this->notifier->getGroupList();

		return $this->notifier->groupLabel.(isset($groups[$this->group_id]) ? ': '.$groups[$this->group_id] : '');
	}

	/**
	 * The templates the current user may see: the automatic ones, their own and those of their groups.
	 * @param Notifier $notifier
	 * @param bool $system with the system templates
	 * @return \yii\db\ActiveQuery
	 */
	public static function findVisible(Notifier $notifier, $system)
	{
		return static::find()->where(['or',
			['type' => $system ? [self::TYPE_AUTO, self::TYPE_SYSTEM] : self::TYPE_AUTO],
			['type' => self::TYPE_PERSONAL, 'owner_id' => Yii::$app->user->id],
			['type' => self::TYPE_GROUP, 'group_id' => array_keys($notifier->getGroupList())],
		]);
	}

	/**
	 * The active templates the current user may start an email from.
	 * @param Notifier $notifier
	 * @return \yii\db\ActiveQuery
	 */
	public static function findComposable(Notifier $notifier)
	{
		return static::findVisible($notifier, false)
			->andWhere(['type' => [self::TYPE_PERSONAL, self::TYPE_GROUP], 'active' => 1])
			->orderBy(['name' => SORT_ASC]);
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
