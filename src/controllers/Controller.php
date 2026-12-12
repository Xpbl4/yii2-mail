<?php

namespace xpbl4\mail\controllers;

use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * @property \xpbl4\mail\Module $module
 */
abstract class Controller extends \yii\web\Controller
{
	/** @var array actions that change data */
	protected $postActions = [];

	/**
	 * {@inheritdoc}
	 */
	public function behaviors()
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [['allow' => true, 'roles' => $this->module->roles]],
			],
			'verbs' => [
				'class' => VerbFilter::class,
				'actions' => array_fill_keys($this->postActions, ['POST']),
			],
		];
	}
}
