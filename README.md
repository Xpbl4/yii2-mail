# Email templates and notifications for Yii 2

Email templates are stored in the database and edited by staff. The application sends an event;
every active template of the event is rendered with the event's parameters and sent to its recipients.
Each message is saved to a log and sent through the queue.

## Installation

```
composer require xpbl4/yii2-mail
```

Apply the migrations of the plugin:

```php
// console config
'controllerMap' => [
    'migrate' => [
        'class' => \yii\console\controllers\MigrateController::class,
        'migrationPath' => ['@app/migrations', '@xpbl4/mail/migrations'],
    ],
],
```

## Configuration

The same `notifier` component in the web and console configs:

```php
'notifier' => [
    'class' => \xpbl4\mail\Notifier::class,
    'sender' => ['noreply@example.com' => 'Example'], // or a callable that returns it
    'queue' => 'queue', // a yii2-queue component; false sends at once
    'events' => [
        'user.created' => [
            'label' => 'User created',
            'placeholders' => [
                'user.name' => 'User name',
                'user.email' => ['label' => 'User email', 'example' => 'john@example.com'],
            ],
        ],
    ],
    'recipients' => [
        'user' => ['label' => 'The user', 'value' => function (array $params) {
            return [$params['user']->email => $params['user']->name];
        }],
    ],
],
```

- `events` – the events the application sends, with the placeholders a template may use. The example of a placeholder is shown in the preview; without one the preview shows its label.
- `recipients` – the recipients a template may choose. `value` gets the event's parameters and returns `[email => name]` or `[email]`.
- A template may also list fixed addresses.
- `view` – a mail view that frames every message (styles, signature). It gets `$body` (the rendered template) and `$params` (the event's parameters) and is rendered with the mailer's HTML layout. The message is saved to the log as it is sent.

Send an event:

```php
Yii::$app->notifier->notify('user.created', ['user' => $user]);
```

A placeholder `{user.name}` is read from the parameters with `ArrayHelper::getValue()`. Values are HTML-encoded in the body; a placeholder with no value is left as it is.
The template body is filtered with `HtmlPurifier` when it is saved.

## Admin screens

```php
'modules' => [
    'mail' => [
        'class' => \xpbl4\mail\Module::class,
        'roles' => ['admin'],
    ],
],
```

Routes: `mail/template` (templates: create, edit, preview, delete) and `mail/message` (the log: view, send again).
Set the module's `viewPath` to use your own views.
