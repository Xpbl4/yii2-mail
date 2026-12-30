<?php

namespace xpbl4\mail;

use Yii;

/**
 * Admin screens: the email templates (edit, preview) and the log of the sent mail (view, send again).
 *
 * ```php
 * 'modules' => [
 *     'mail' => [
 *         'class' => \xpbl4\mail\Module::class,
 *         'roles' => ['admin'],
 *     ],
 * ],
 * ```
 */
class Module extends \yii\base\Module
{
	/** @var string id of the notifier component */
	public $notifier = 'notifier';

	/** @var array roles allowed to use the screens */
	public $roles = ['@'];

	/** @var array|null roles allowed to see and edit the system templates; null allows everyone who may use the screens */
	public $systemRoles;

	/** @var string */
	public $defaultRoute = 'template';

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		static::registerTranslations();
	}

	/**
	 * Registers the message category `xpbl4/mail`.
	 */
	public static function registerTranslations()
	{
		$i18n = Yii::$app->getI18n();
		if (!isset($i18n->translations['xpbl4/mail'])) {
			$i18n->translations['xpbl4/mail'] = [
				'class' => \yii\i18n\PhpMessageSource::class,
				'sourceLanguage' => 'en-US',
				'basePath' => '@xpbl4/mail/messages',
			];
		}
	}

	/**
	 * @return bool whether the current user may see and edit the system templates
	 */
	public function canManageSystem()
	{
		if ($this->systemRoles === null) return true;
		foreach ($this->systemRoles as $role) {
			if (Yii::$app->user->can($role)) return true;
		}

		return false;
	}

	/**
	 * @return Notifier
	 */
	public function getNotifier()
	{
		return \yii\di\Instance::ensure($this->notifier, Notifier::class);
	}
}
