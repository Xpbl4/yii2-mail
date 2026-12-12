<?php

use yii\db\Migration;

/**
 * The email templates of xpbl4\mail\Notifier.
 */
class m261212_190000_mail_template extends Migration
{
	public function safeUp()
	{
		$this->createTable('{{%mail_template}}', [
			'id' => $this->primaryKey(),
			'event' => $this->string(64)->notNull(),
			'name' => $this->string(255)->notNull(),
			'subject' => $this->string(255)->notNull(),
			'body' => $this->db->driverName === 'mysql' ? 'MEDIUMTEXT' : $this->text(),
			'recipients' => $this->text(),
			'addresses' => $this->text(),
			'active' => $this->boolean()->notNull()->defaultValue(true),
			'created_at' => $this->integer()->notNull(),
			'updated_at' => $this->integer()->notNull(),
		]);
		$this->createIndex('idx-mail_template-event', '{{%mail_template}}', ['event', 'active']);
	}

	public function safeDown()
	{
		$this->dropTable('{{%mail_template}}');
	}
}
