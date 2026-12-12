<?php

namespace xpbl4\mail\models;

use Yii;

/**
 * Date filters of the search models: one date or a range "<from> - <to>".
 */
trait DateFilterTrait
{
	/**
	 * @param string $attribute
	 */
	public function validateDate($attribute)
	{
		if (static::dateRange($this->$attribute) === false) {
			$this->addError($attribute, Yii::t('yii', 'The format of {attribute} is invalid.', ['attribute' => $this->getAttributeLabel($attribute)]));
		}
	}

	/**
	 * @param string|null $value one date or a range "<from> - <to>"
	 * @return array|false|null [from, to] timestamps of whole days, false for an invalid value, null for no filter
	 */
	public static function dateRange($value)
	{
		if ($value === null || trim($value) === '') return null;

		$dates = array_map('trim', explode(' - ', $value, 2));
		$from = strtotime($dates[0]);
		$to = strtotime(isset($dates[1]) ? $dates[1] : $dates[0]);
		if ($from === false || $to === false) return false;

		return [strtotime('today', $from), strtotime('tomorrow', $to) - 1];
	}
}
