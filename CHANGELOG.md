# Change Log

## 1.1.0

- New message (`message/create`): a person writes an email to people or typed addresses, empty or from a template. Each recipient gets a separate message; the recipient sees the name chosen in "From" as the sender, and the answers go to that person. The log keeps the author.
- Template types: system, automatic (the templates of 1.0), personal and group. `Notifier::$groups` lists the groups of the user.
- System events (`system` => true): sent at once, without keeping the text; the default text is in the event's config. `Module::$systemRoles` limits who edits them.
- Signatures: `Notifier::$signatures` for new messages, `signature` of an event for automatic ones.
- `SignatureInput`: the editor of a signature with bold, italic, links and pictures.
- A picture inserted in the editor is scaled down and attached to the mail; it was lost before.
- A placeholder of the event with no value becomes empty: the recipient saw `{history.fromStatus.name}` before.
- `group` of a recipient: the template form shows the recipients in columns.
- `Notifier::$contacts`, `$replyTo`, `$authorName`, `$groupLabel`.
- The folders are "Outbox", "History" and "Templates" (were "Queue", "Sent" and "Drafts").
- Migration `m261230_100000_mail_compose`.

## 1.0.0

- `Notifier`: email templates of application events, placeholders `{key}` read from the event's parameters, recipients chosen from the ones the application lists, plus fixed addresses.
- `Notifier::$view`: a mail view that frames every message (styles, signature).
- One message per recipient, saved to the log (`mail_message`) and sent through the queue (`SendJob`) or at once.
- `Module`: admin screens for the templates (Summernote editor, placeholder menu, preview with examples) and the log (filters, view, send again).
- Migrations of the tables `mail_template` and `mail_message`.
