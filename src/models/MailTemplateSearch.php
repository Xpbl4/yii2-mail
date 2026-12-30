<?php

namespace xpbl4\mail\models;

use yii\data\ActiveDataProvider;

/**
 * Search in the email templates.
 */
class MailTemplateSearch extends MailTemplate
{
	use DateFilterTrait;

	/**
	 * {@inheritdoc}
	 */
	public function init()
	{
		parent::init();
		$this->active = $this->type = null;
	}

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['id', 'active'], 'integer'],
			[['type', 'event', 'name', 'subject'], 'safe'],
			[['updated_at'], 'validateDate'],
		];
	}

	/**
	 * @param array $params
	 * @param bool $system with the system templates
	 * @return ActiveDataProvider
	 */
	public function search($params, $system = false)
	{
		$query = MailTemplate::findVisible($this->notifier, $system);
		$dataProvider = new ActiveDataProvider([
			'query' => $query,
			'sort' => ['defaultOrder' => ['type' => SORT_ASC, 'name' => SORT_ASC]],
		]);

		if (!($this->load($params) && $this->validate())) return $dataProvider;

		$query->andFilterWhere(['id' => $this->id, 'type' => $this->type, 'event' => $this->event, 'active' => $this->active])
			->andFilterWhere(['like', 'name', $this->name])
			->andFilterWhere(['like', 'subject', $this->subject]);
		if (($range = static::dateRange($this->updated_at)) !== null) $query->andWhere(['between', 'updated_at', $range[0], $range[1]]);

		return $dataProvider;
	}
}
