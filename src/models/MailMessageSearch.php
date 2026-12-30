<?php

namespace xpbl4\mail\models;

use yii\data\ActiveDataProvider;

/**
 * Search in the log of the sent mail.
 */
class MailMessageSearch extends MailMessage
{
	use DateFilterTrait;

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['id', 'template_id', 'status'], 'integer'],
			[['event', 'recipient', 'subject'], 'safe'],
			[['created_at', 'sent_at'], 'validateDate'],
		];
	}

	/**
	 * @param array $params
	 * @param int|int[]|null $status the statuses of the folder
	 * @return ActiveDataProvider
	 */
	public function search($params, $status = null)
	{
		$query = MailMessage::find()->andFilterWhere(['status' => $status])->select(['id', 'template_id', 'event', 'recipient', 'recipient_name', 'subject', 'status', 'created_at', 'created_by', 'sent_at'])->with('template');
		$dataProvider = new ActiveDataProvider([
			'query' => $query,
			'sort' => ['defaultOrder' => ['id' => SORT_DESC], 'attributes' => ['id', 'recipient', 'subject', 'status', 'created_at', 'sent_at', 'date' => ['asc' => ['id' => SORT_ASC], 'desc' => ['id' => SORT_DESC]]]],
		]);

		if (!($this->load($params) && $this->validate())) return $dataProvider;

		$query->andFilterWhere(['id' => $this->id, 'template_id' => $this->template_id, 'event' => $this->event, 'status' => $this->status])
			->andFilterWhere(['or', ['like', 'recipient', $this->recipient], ['like', 'recipient_name', $this->recipient]])
			->andFilterWhere(['like', 'subject', $this->subject]);
		foreach (['created_at', 'sent_at'] as $attribute) {
			if (($range = static::dateRange($this->$attribute)) !== null) $query->andWhere(['between', $attribute, $range[0], $range[1]]);
		}

		return $dataProvider;
	}
}
