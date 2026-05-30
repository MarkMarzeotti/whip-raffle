const blockHubspotForms = document.querySelectorAll<HTMLElement>('[data-hubspot-form]');
blockHubspotForms.forEach((el) => {
	window.hbspt.forms.create({
		portalId: el.getAttribute('data-hubspot-portal-id'),
		formId: el.getAttribute('data-hubspot-form'),
		target: '#' + el.id,
		cssRequired: '',
		css: '',
		locale: document.documentElement.getAttribute('lang'),
	});
});

window.addEventListener('message', function (event) {
	if (
		event.data.type === 'hsFormCallback' &&
		event.data.eventName === 'onFormSubmitted' &&
		window.dataLayer
	) {
		window.dataLayer.push({
			event: 'hubspot-form-success',
			'hs-form-guid': event.data.id,
		});
	}
});
