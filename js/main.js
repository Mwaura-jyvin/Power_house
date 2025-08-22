// Lightweight helper for POSTing form data (AJAX)
async function postForm(url, data) {
	const formData = new FormData();
	Object.entries(data).forEach(([k, v]) => formData.append(k, v));
	const res = await fetch(url, { method: 'POST', body: formData });
	const ct = res.headers.get('content-type') || '';
	if (ct.includes('application/json')) return res.json();
	return res.text();
}

// Animate elements with data-animate attribute
document.addEventListener('DOMContentLoaded', () => {
	document.querySelectorAll('[data-animate]')?.forEach(el => {
		const cls = el.getAttribute('data-animate');
		el.classList.add('animate__animated', cls);
	});
});

