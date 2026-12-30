/**
 * The email template form of xpbl4/yii2-mail.
 *
 * - `.js-mail-editor`: the body textarea, turned into the Summernote editor;
 * - `.js-mail-placeholders [data-event]`: the placeholder menu of each event; the menu of the chosen event is shown;
 * - `.js-mail-type`: the type of the template; `[data-mail-type]` lists the types that use the block;
 * - `[data-placeholder]`: a placeholder; a click puts it where the cursor was, in the subject or in the body;
 * - `[data-mail-preview]`: posts the form to its `data-url` and shows the answer in the modal `data-target`.
 */
(function ($) {
	'use strict';

	function init($form) {
		var $editor = $form.find('.js-mail-editor');
		var $event = $form.find('.js-mail-event');
		var target = null; // the subject input when it had the focus last, otherwise the editor

		$editor.summernote({
			height: 300,
			callbacks: {
				onFocus: function () { target = null; },
				onChange: function (contents) { $editor.val(contents); },
				onImageUpload: function (files) { xpbl4MailEditor.insertImages($editor, files, 600); }
			}
		});

		$form.on('focus', '.js-mail-subject', function () { target = this; });

		function showPlaceholders() {
			$form.find('.js-mail-placeholders [data-event]').each(function () {
				$(this).toggle($(this).data('event') === $event.val());
			});
		}
		$event.on('change', showPlaceholders);
		showPlaceholders();

		var $type = $form.find('.js-mail-type');
		function showTypeFields() {
			$form.find('[data-mail-type]').each(function () {
				$(this).toggle($(this).data('mail-type').split(' ').indexOf($type.val()) !== -1);
			});
		}
		$type.on('change', showTypeFields);
		showTypeFields();

		$form.on('click', '[data-placeholder]', function (e) {
			e.preventDefault();
			var text = $(this).data('placeholder');
			if (target) {
				var start = target.selectionStart || 0, end = target.selectionEnd || 0;
				target.value = target.value.slice(0, start) + text + target.value.slice(end);
				target.focus();
				target.setSelectionRange(start + text.length, start + text.length);
			} else {
				$editor.summernote('insertText', text); // at the last cursor position the editor keeps
			}
		});

		$form.on('click', '[data-mail-preview]', function (e) {
			e.preventDefault();
			var $modal = $($(this).data('target'));
			$editor.val($editor.summernote('code'));
			$.post($(this).data('url'), $form.serialize()).done(function (data) {
				$modal.find('.js-mail-preview-subject').text(data.subject);
				$modal.find('.js-mail-preview-body').attr('srcdoc', data.body);
				$modal.modal('show');
			});
		});
	}

	$(function () {
		$('.js-mail-template-form').each(function () { init($(this)); });
	});
})(jQuery);
