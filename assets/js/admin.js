(function ($) {
	'use strict';

	function toggleLayoutOptions() {
		var template = $('#printora_pdf_template').val();

		$('.printora-layout-dep').each(function () {
			var $wrap = $(this);
			var $row = $wrap.closest('tr');
			var show = $wrap.data('layout') === template;

			$row.toggle(show);
		});
	}

	$(function () {
		$('.printora-color-field').wpColorPicker();
		toggleLayoutOptions();
		$('#printora_pdf_template').on('change', toggleLayoutOptions);
	});
})(jQuery);
