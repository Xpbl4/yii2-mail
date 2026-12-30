<?php

use yii\db\Migration;

/**
 * Template types (system, automatic, personal, group) and messages written by people.
 */
class m261230_100000_mail_compose extends Migration
{
	public function safeUp()
	{
		$this->alterColumn('{{%mail_template}}', 'event', $this->string(64));
		$this->addColumn('{{%mail_template}}', 'type', $this->string(16)->notNull()->defaultValue('auto')->after('id'));
		$this->addColumn('{{%mail_template}}', 'owner_id', $this->integer()->after('type'));
		$this->addColumn('{{%mail_template}}', 'group_id', $this->integer()->after('owner_id'));
		$this->createIndex('idx-mail_template-type', '{{%mail_template}}', ['type', 'owner_id', 'group_id']);

		$this->alterColumn('{{%mail_message}}', 'event', $this->string(64));
		$this->addColumn('{{%mail_message}}', 'reply_to', $this->string(255)->after('recipient_name'));
		$this->addColumn('{{%mail_message}}', 'reply_to_name', $this->string(255)->after('reply_to'));
		$this->addColumn('{{%mail_message}}', 'created_by', $this->integer()->after('created_at'));
	}

	public function safeDown()
	{
		// a message or a template without an event has no place in the old tables
		$this->update('{{%mail_message}}', ['event' => ''], ['event' => null]);
		$this->dropColumn('{{%mail_message}}', 'created_by');
		$this->dropColumn('{{%mail_message}}', 'reply_to_name');
		$this->dropColumn('{{%mail_message}}', 'reply_to');
		$this->alterColumn('{{%mail_message}}', 'event', $this->string(64)->notNull());

		$this->delete('{{%mail_template}}', ['not', ['type' => 'auto']]);
		$this->dropIndex('idx-mail_template-type', '{{%mail_template}}');
		$this->dropColumn('{{%mail_template}}', 'group_id');
		$this->dropColumn('{{%mail_template}}', 'owner_id');
		$this->dropColumn('{{%mail_template}}', 'type');
		$this->alterColumn('{{%mail_template}}', 'event', $this->string(64)->notNull());
	}
}
