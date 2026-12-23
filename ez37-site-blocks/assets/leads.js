/* EZ37 lead forms: brochure request (Home, footer) and ICE2028 interest (Home pop-up). Posts to the Site Blocks REST routes. */
(function () {
	'use strict';
	var cfg = window.ez37Leads || {};

	function send(form) {
		var msg = form.querySelector('.ezlead__msg');
		var btn = form.querySelector('button[type="submit"]');
		var name = form.elements.name.value.trim();
		var email = form.elements.email.value.trim();
		function say(t, ok) { if (msg) { msg.textContent = t; msg.className = 'ezlead__msg ' + (ok ? 'is-ok' : 'is-err'); } }
		if (!name) { say('Please enter your name.', false); form.elements.name.focus(); return; }
		if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { say('Please enter a valid email address.', false); form.elements.email.focus(); return; }
		if (form.getAttribute('data-ez37-lead') === 'invoice') {
			if (!form.elements.org.value.trim()) { say('Please enter your organisation.', false); form.elements.org.focus(); return; }
			if (!form.elements.programme.value) { say('Please choose a programme.', false); form.elements.programme.focus(); return; }
			var n = form.elements.people.value.trim();
			if (!/^[0-9]+$/.test(n) || +n < 1 || +n > 500) { say('Please enter how many people will attend (1 to 500).', false); form.elements.people.focus(); return; }
		}
		var src = form.elements.source;
		if (src) {
			if (!src.value) { say('Please tell us how you heard about us.', false); src.focus(); return; }
			if (src.value === 'Referral' && (!form.elements.ref_first.value.trim() || !form.elements.ref_last.value.trim())) { say('Please enter the first and last name of the person who referred you.', false); form.elements.ref_first.focus(); return; }
			if (src.value === 'Other' && !form.elements.source_other.value.trim()) { say('Please tell us how you heard about us.', false); form.elements.source_other.focus(); return; }
		}
		if (!cfg.rest) { say('This form is not available right now.', false); return; }
		var fd = new FormData(form);
		var body = new URLSearchParams();
		fd.forEach(function (v, k) { body.append(k, v); });
		if (form.elements.consent && !form.elements.consent.checked) { body.set('consent', '0'); }
		body.set('page', location.pathname);
		var q = new URLSearchParams(location.search);
		['utm_source', 'utm_medium', 'utm_campaign'].forEach(function (k) { if (q.get(k)) { body.set(k, q.get(k)); } });
		btn.disabled = true;
		say('Sending...', true);
		fetch(cfg.rest + form.getAttribute('data-ez37-lead'), { method: 'POST', body: body })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j.ok !== false, j: j }; }); })
			.then(function (res) {
				say((res.j && res.j.message) || (res.ok ? 'Thank you.' : 'Something went wrong. Please try again.'), res.ok);
				if (res.ok) { form.reset(); toggle(form); }
			})
			.catch(function () { say('Something went wrong. Please check your connection and try again.', false); })
			.then(function () { btn.disabled = false; });
	}

	/* Lead source: Referral asks who referred you, Other opens a text box. */
	function toggle(form) {
		var sel = form.elements.source;
		if (!sel) { return; }
		form.querySelectorAll('.ezlead__more').forEach(function (b) { b.hidden = b.getAttribute('data-for') !== sel.value; });
	}
	document.addEventListener('change', function (e) {
		if (e.target && e.target.name === 'source' && e.target.form) { toggle(e.target.form); }
	});

	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (f && f.matches && f.matches('form[data-ez37-lead]')) { e.preventDefault(); send(f); }
	});

	/* Pop-up (ICE2028 interest) */
	function modal(id) { return document.getElementById(id); }
	function openModal(m) {
		if (!m) { return; }
		if (m.parentNode !== document.body) { document.body.appendChild(m); }
		m.hidden = false;
		document.documentElement.classList.add('ez37-modal-open');
		var i = m.querySelector('input[name="name"]');
		if (i) { setTimeout(function () { i.focus(); }, 30); }
	}
	function closeModal(m) {
		if (!m) { return; }
		m.hidden = true;
		document.documentElement.classList.remove('ez37-modal-open');
	}
	document.addEventListener('click', function (e) {
		var o = e.target.closest && e.target.closest('[data-ez37-open]');
		if (o) { e.preventDefault(); openModal(modal(o.getAttribute('data-ez37-open'))); return; }
		var c = e.target.closest && e.target.closest('[data-ez37-close]');
		if (c) { closeModal(c.closest('.ez37-modal')); return; }
		if (e.target.classList && e.target.classList.contains('ez37-modal')) { closeModal(e.target); }
	});
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { var m = document.querySelector('.ez37-modal:not([hidden])'); if (m) { closeModal(m); } }
	});
})();
