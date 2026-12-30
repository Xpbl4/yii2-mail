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

A placeholder `{user.name}` is read from the parameters with `ArrayHelper::getValue()`. Values are HTML-encoded in the body; a placeholder of the event with no value becomes empty, an unknown one is left as it is.
The template body is filtered with `HtmlPurifier` when it is saved.

## Template types

- `auto` – sent by the application on an event, to the recipients of the template.
- `personal` – a person starts a new message from it; only its author sees it.
- `group` – the same, shared with a group (an office, a team).
- `system` – a message the application needs, for example a password reset. It is always active, goes only to the person it concerns, is sent at once, and its text is not kept in the log.

A system event has its own recipient and default text, so it works without a saved template:

```php
'user.password-reset' => [
    'label' => 'Password reset',
    'system' => true,
    'recipient' => function (array $params) { return [$params['user']->email => $params['user']->name]; },
    'subject' => 'Password reset',
    'body' => '<p>Reset your password: <a href="{link}">{link}</a></p>',
    'placeholders' => ['link' => 'Link'],
],
```

## New message

```php
'contacts' => function ($search) { /* [email => name] offered in "To" */ },
'replyTo' => function () { /* [email => 'Name <email>'] the choices of "From": the recipient sees the name, the answers go to the email; the first one by default */ },
'signatures' => function () { /* [email => text] the saved signatures of the choices of "From"; without one: "Warm regards" and the name */ },
'groups' => function () { /* [id => name] the groups of the current user */ },
'groupLabel' => 'Office',
'authorName' => function ($id) { /* the name of the user who wrote a message */ },
```

The signature is HTML: bold, italic, links and pictures. The form shows it under the message, and the person may change it for this message.
A settings form edits it with `$form->field($model, 'signature')->widget(\xpbl4\mail\SignatureInput::class)`; `Notifier::filterSignature()` returns the text to save, null for an empty or the default one. A picture needs a column larger than `TEXT`.
The pictures of a message are attached to the mail, so mail programs show them. The view of the notifier gets it as `$params['signature']`.
An event may have its own one: `'signature' => function (array $params) { /* text or null */ }`.
A recipient with a `group` is shown in the column of its group in the template form.

## Admin screens

```php
'modules' => [
    'mail' => [
        'class' => \xpbl4\mail\Module::class,
        'roles' => ['admin'],
    ],
],
```

Routes: `mail/template` (templates: create, edit, preview, delete), `mail/message` (the log: view, send again) and `mail/message/create` (a new message).
`systemRoles` limits who may see and edit the system templates.
Set the module's `viewPath` to use your own views.
