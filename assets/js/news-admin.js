jQuery(function ($) {
	var frame;
	$('#pz-news-select-image').on('click', function (event) {
		event.preventDefault();
		if (frame) { frame.open(); return; }
		frame = wp.media({ title: 'انتخاب تصویر خبر', button: { text: 'استفاده از تصویر' }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var image = frame.state().get('selection').first().toJSON();
			$('#pz-news-image-id').val(image.id);
			$('#pz-news-image-preview').html($('<img>', { src: image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url, alt: 'پیش‌نمایش تصویر خبر' })).prop('hidden', false);
			$('#pz-news-remove-image').prop('hidden', false);
		});
		frame.open();
	});
	$('#pz-news-remove-image').on('click', function (event) {
		event.preventDefault();
		$('#pz-news-image-id').val('0');
		$('#pz-news-image-preview').empty().prop('hidden', true);
		$(this).prop('hidden', true);
	});
});
