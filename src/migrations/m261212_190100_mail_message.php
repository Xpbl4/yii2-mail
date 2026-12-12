<?php

use yii\db\Migration;

/**
 * The log of the mail sent by xpbl4\mail\Notifier.
 */
class m261212_190100_mail_message extends Migration
{
	public function safeUp()
	{
		$this->createTable('{{%mail_message}}', [
			'id' => $this->primaryKey(),
			'template_id' => $this->integer(),
			'event' => $this->string(64)->notNull(),
			'recipient' => $this->string(255)->notNull(),
			'recipient_name' => $this->string(255),
			'subject' => $this->string(255)->notNull(),
			'body' => $this->db->driverName === 'mysql' ? 'MEDIUMTEXT' : $this->text(),
			'status' => $this->smallInteger()->notNull(),
			'error' => $this->text(),
			'created_at' => $this->integer()->notNull(),
			'sent_at' => $this->integer(),
		]);
		$this->createIndex('idx-mail_message-status', '{{%mail_message}}', 'status');
		$this->createIndex('idx-mail_message-recipient', '{{%mail_message}}', 'recipient');
		$this->addForeignKey('fk-mail_message-template_id', '{{%mail_message}}', 'template_id', '{{%mail_template}}', 'id', 'SET NULL', 'CASCADE');
	}

	public function safeDown()
	{
		$this->dropTable('{{%mail_message}}');
	}
}
