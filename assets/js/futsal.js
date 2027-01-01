/* ⚽ رفتارهای فرم نظرسنجی سومین دوره المپیاد فوتسال آقایان */
(function () {
	'use strict';

	function syncRow(input) {
		if (!input || !input.closest) return;
		var row = input.closest('.pz-hr-kpi');
		if (!row) return;

		var answered = false;
		if (input.type === 'radio') {
			answered = !!row.querySelector('input[type="radio"]:checked');
		} else if (input.type === 'checkbox') {
			answered = !!row.querySelector('input[type="checkbox"]:checked');
		} else if (input.matches('textarea, input[type="text"]')) {
			answered = input.value.trim() !== '';
		}
		row.classList.toggle('done', answered);
	}

	document.addEventListener('change', function (event) {
		syncRow(event.target);
	});
	document.addEventListener('input', function (event) {
		if (event.target.matches('textarea, input[type="text"]')) syncRow(event.target);
	});

	function init() {
		document.querySelectorAll('.pz-hr-kpi input, .pz-hr-kpi textarea').forEach(syncRow);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
