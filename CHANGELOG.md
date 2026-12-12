# Change Log

## 1.0.0

- `Notifier`: email templates of application events, placeholders `{key}` read from the event's parameters, recipients chosen from the ones the application lists, plus fixed addresses.
- `Notifier::$view`: a mail view that frames every message (styles, signature).
- One message per recipient, saved to the log (`mail_message`) and sent through the queue (`SendJob`) or at once.
- `Module`: admin screens for the templates (Summernote editor, placeholder menu, preview with examples) and the log (filters, view, send again).
- Migrations of the tables `mail_template` and `mail_message`.
