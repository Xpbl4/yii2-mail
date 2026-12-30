/**
 * The form of a new message of xpbl4/yii2-mail.
 *
 * - `.js-mail-editor`: the body textarea, turned into the Summernote editor;
 * - `.js-mail-template`: the template; its `data-url` returns the subject and the body. A text the person
 *   has written is replaced only after a confirmation (`data-confirm-replace`);
 * - `.js-mail-from`: the sender; `data-signature-url` returns the signature of each one;
 * - `.js-mail-signature`: the signature of this message. It follows the sender; a changed one comes back with its sender.
 */
(function ($) {
	'use strict';

	function init($form) {
		var $editor = $form.find('.js-mail-editor');
		var $subject = $form.find('.js-mail-subject');
		var $template = $form.find('.js-mail-template');
		var current = $template.val();

		$editor.summernote({
			height: 300,
			callbacks: {
				onChange: function (contents) { $editor.val(contents); },
				onImageUpload: function (files) { xpbl4MailEditor.insertImages($editor, files, 600); }
			}
		});

		function text() {
			return $subject.val() + '\n' + $editor.summernote('code');
		}
		// the text that came with the page or with a template: it is not lost when another template is chosen
		var original = $form.data('mail-written') ? null : text();

		function isWritten() {
			return text() !== original && ($.trim($subject.val()) !== '' || !$editor.summernote('isEmpty'));
		}

		function apply(id) {
			$.getJSON($template.data('url'), {id: id}).done(function (data) {
				$subject.val(data.subject);
				$editor.summernote('code', data.body);
				$editor.val(data.body);
				original = text();
				current = id;
			}).fail(function () { $template.val(current); });
		}

		var $from = $form.find('.js-mail-from');
		var $signature = $form.find('.js-mail-signature');
		var $submit = $form.find('[type=submit]');
		var signatures = {};
		var sender = $from.val();

		function sign() {
			$signature.summernote('code', signatures[sender]);
			$signature.val(signatures[sender]);
			$submit.prop('disabled', false);
		}

		$from.on('change', function () {
			// while the signature is loading the field still shows the one of the previous sender
			if (!$submit.prop('disabled')) signatures[sender] = $signature.val();
			var email = sender = $from.val();
			if (signatures[email] !== undefined) return sign();

			$submit.prop('disabled', true);
			$.getJSON($from.data('signature-url'), {email: email}).done(function (data) {
				if (signatures[email] === undefined) signatures[email] = data.signature;
				if (sender === email) sign();
			}).fail(function () { if (sender === email) $submit.prop('disabled', false); });
		});

		$template.on('change', function () {
			var id = $template.val();
			if (!id) {
				current = id; // the text stays
			} else if (isWritten()) {
				yii.confirm($template.data('confirm-replace'), function () { apply(id); }, function () { $template.val(current); });
			} else {
				apply(id);
			}
		});
	}

	$(function () {
		$('.js-mail-compose-form').each(function () { init($(this)); });
	});
})(jQuery);
