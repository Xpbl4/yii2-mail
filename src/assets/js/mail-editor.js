/**
 * What the Summernote editors of xpbl4/yii2-mail share.
 */
window.xpbl4MailEditor = (function ($) {
	'use strict';

	/**
	 * Inserts the chosen files, scaled down: a photo from a phone is too large for an email.
	 */
	function insertImages($editor, files, maxWidth) {
		$.each(files, function (i, file) {
			if (!/^image\//.test(file.type)) return;
			var url = URL.createObjectURL(file);
			var image = new Image();
			image.onload = function () {
				var scale = Math.min(1, maxWidth / image.naturalWidth);
				var canvas = document.createElement('canvas');
				canvas.width = Math.round(image.naturalWidth * scale);
				canvas.height = Math.round(image.naturalHeight * scale);
				canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
				URL.revokeObjectURL(url);
				$editor.summernote('insertImage', file.type === 'image/jpeg' ? canvas.toDataURL('image/jpeg', 0.85) : canvas.toDataURL('image/png'));
			};
			image.src = url;
		});
	}

	function signature(selector) {
		var $editor = $(selector);

		$editor.summernote({
			height: 120,
			toolbar: [['style', ['bold', 'italic']], ['insert', ['link', 'picture']]],
			dialogsInBody: true, // the field may be in a modal
			callbacks: {
				onChange: function (contents) { $editor.val(contents); },
				onImageUpload: function (files) { insertImages($editor, files, 300); }
			}
		});
	}

	// the page behind scrolls instead of the modal when a dialog of the editor closes above it
	$(document).on('hidden.bs.modal', '.note-modal', function () {
		if ($('.modal.in').length) $('body').addClass('modal-open');
	});

	return {insertImages: insertImages, signature: signature};
})(jQuery);
