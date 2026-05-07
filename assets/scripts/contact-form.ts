(function () {
  const form = document.querySelector<HTMLFormElement>('form[name="form_contact"]');
  const successEl = document.getElementById('contact-success');
  const errorEl = document.getElementById('contact-error');

  if (!form || !successEl || !errorEl) {
    return;
  }

  const contactForm = form;

  const submitBtn = contactForm.querySelector<HTMLButtonElement>('button[type="submit"]');

  function buildJsonPayload(): Record<string, string | boolean> {
    const payload: Record<string, string | boolean> = {};
    const fields = contactForm.querySelectorAll<
      HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement
    >('[name^="form_contact["]');

    fields.forEach((field) => {
      if (field.disabled || !field.name) {
        return;
      }

      const match = field.name.match(/^form_contact\[(.+)]$/);

      if (!match) {
        return;
      }

      const fieldName = match[1];

      if (field instanceof HTMLInputElement) {
        if (field.type === 'checkbox') {
          payload[fieldName] = field.checked;

          return;
        }

        if (field.type === 'radio') {
          if (field.checked) {
            payload[fieldName] = field.value;
          }

          return;
        }
      }

      payload[fieldName] = field.value;
    });

    return payload;
  }

  function showAlert(
    el: HTMLElement,
    message: string,
    cls: 'alert-success' | 'alert-danger'
  ): void {
    el.classList.remove('visually-hidden', 'd-none', 'alert-success', 'alert-danger');
    el.classList.add('alert', cls, 'mb-3');
    el.setAttribute('aria-hidden', 'false');
    el.innerHTML = message;

    const otherEl = el === successEl ? errorEl : successEl;

    if (otherEl) {
      otherEl.classList.add('visually-hidden', 'd-none');
      otherEl.classList.remove('alert-success', 'alert-danger');
      otherEl.innerHTML = '';
    }

    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function clearAlerts(): void {
    successEl?.classList.add('visually-hidden', 'd-none');
    errorEl?.classList.add('visually-hidden', 'd-none');
    // Scope invalid-state cleanup to this form only.
    contactForm.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    contactForm.querySelectorAll('.invalid-feedback').forEach((el) => el.remove());
  }

  contactForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();

    clearAlerts();

    const originalText = submitBtn?.textContent ?? '';

    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Wird gesendet...';
    }

    const restoreBtn = (): void => {
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
      }
    };

    const endpoint = contactForm.action || '/api/contact';
    const payload = { form_contact: buildJsonPayload() };

    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        body: JSON.stringify(payload),
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json',
        },
      });

      const responseText = await response.text();
      let data: {
        status?: string;
        message?: string;
        errors?: Record<string, string[]>;
      } = {};

      if (responseText.trim() !== '') {
        try {
          data = JSON.parse(responseText) as typeof data;
        } catch {
          data = {
            status: 'error',
            message: responseText,
          };
        }
      }

      if (response.ok && data.status === 'success') {
        showAlert(
          successEl,
          data.message || 'Vielen Dank! Ihre Nachricht wurde erfolgreich gesendet.',
          'alert-success'
        );
        contactForm.reset();
        contactForm.classList.remove('was-validated');
      } else {
        const msg = data.message || 'Ein unbekannter Fehler ist aufgetreten.';
        showAlert(errorEl, msg, 'alert-danger');

        if (data.errors) {
          Object.entries(data.errors).forEach(([field, messages]) => {
            if (field === 'global') return;

            const input = contactForm.querySelector(`[name="form_contact[${field}]"]`);

            if (input) {
              input.classList.add('is-invalid');
              const errorDiv = document.createElement('div');
              errorDiv.className = 'invalid-feedback d-block';
              errorDiv.innerText = (messages as string[]).join(' ');
              input.parentElement?.appendChild(errorDiv);
            }
          });
        }
      }
    } catch (e) {
      showAlert(
        errorEl,
        'Verbindungsfehler. Bitte versuchen Sie es später erneut.',
        'alert-danger'
      );
    } finally {
      restoreBtn();
    }
  });
})();
