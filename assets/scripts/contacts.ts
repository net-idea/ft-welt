// Keep contact values encoded here; templates must only contain placeholders.
// Re-run after Turbo navigation so every legal/contact page receives complete links.
function renderContacts(): void {
  const d: Document = document;

  const emailUser: number[] = [112, 111, 115, 116];
  const emailDomain: number[] = [102, 116, 45, 119, 101, 108, 116, 46, 100, 101];
  const phoneNationalCharCodes: number[] = [48, 49, 53, 55, 53, 53, 52, 50, 51, 52, 51, 48];
  const whatsappNationalCharCodes: number[] = [48, 49, 55, 50, 56, 50, 54, 56, 54, 52, 48];

  function fromCodes(arr: number[]): string {
    return String.fromCharCode.apply(null, arr as unknown as number[]);
  }

  function normalizePhoneToE164Digits(raw: string, countryCallingCodeDigits: string): string {
    const cleaned = (raw || '').trim();
    if (!cleaned) return '';
    const hasPlus = cleaned.startsWith('+');
    const digitsOnly = cleaned.replace(/\D+/g, '');
    if (!digitsOnly) return '';
    if (hasPlus) return digitsOnly;
    if (digitsOnly.startsWith('00')) return digitsOnly.slice(2);
    if (digitsOnly.startsWith(countryCallingCodeDigits)) return digitsOnly;
    const national = digitsOnly.replace(/^0+/, '');
    return countryCallingCodeDigits + national;
  }

  function formatGermanDisplayFromNational(rawNational: string): string {
    const digits = (rawNational || '').replace(/\D+/g, '');
    const national = digits.replace(/^0+/, '');
    if (national.length >= 5) {
      const block1 = national.slice(0, 4);
      const rest = national.slice(4);
      return `+49 ${block1} / ${rest}`;
    }
    return `+49 ${national}`.trim();
  }

  const email: string = fromCodes(emailUser) + '@' + fromCodes(emailDomain);

  const rawPhoneNational: string = fromCodes(phoneNationalCharCodes);
  const phoneText: string = formatGermanDisplayFromNational(rawPhoneNational);
  const phoneE164Digits: string = normalizePhoneToE164Digits(rawPhoneNational, '49');
  const phoneTel: string = phoneE164Digits ? `+${phoneE164Digits}` : '';

  // WhatsApp-Nummer separat dekodieren
  const rawWhatsappNational: string = fromCodes(whatsappNationalCharCodes);
  const whatsappText: string = formatGermanDisplayFromNational(rawWhatsappNational);
  const whatsappE164Digits: string = normalizePhoneToE164Digits(rawWhatsappNational, '49');

  // Email links (supports multiple)
  const emailElements = Array.from(d.querySelectorAll<HTMLElement>('.contact-email:not([data-contact-rendered])'));
  const emailElementById = d.getElementById('contact-email');

  if (emailElements.length === 0 && emailElementById) emailElements.push(emailElementById);

  emailElements.forEach((emailElement) => {
    const a: HTMLAnchorElement = d.createElement('a');
    a.href = 'mailto:' + email;
    a.textContent = email;
    a.rel = 'nofollow';
    a.className = emailElement.className;
    a.dataset.contactRendered = 'true';
    emailElement.replaceWith(a);
  });

  // Phone links (supports multiple)
  const phoneElements = Array.from(d.querySelectorAll<HTMLElement>('.contact-phone:not([data-contact-rendered])'));
  const phoneElementById = d.getElementById('contact-phone');

  if (phoneElements.length === 0 && phoneElementById) phoneElements.push(phoneElementById);

  phoneElements.forEach((phoneElement) => {
    const a: HTMLAnchorElement = d.createElement('a');

    if (phoneTel) {
      a.href = 'tel:' + phoneTel;
    }

    a.textContent = phoneText;
    a.rel = 'nofollow';
    a.className = phoneElement.className;
    a.dataset.contactRendered = 'true';
    phoneElement.replaceWith(a);
  });

  // Agency contacts use separate encoded values; never fall back to the FT-Welt addresses.
  const agencyEmail = fromCodes([109, 97, 105, 108, 64, 110, 101, 116, 45, 105, 46, 100, 101]);
  const agencyContacts = [
    {
      selector: '.agency-email',
      href: 'mailto:' + agencyEmail,
      label: agencyEmail,
    },
    {
      selector: '.agency-phone',
      href: 'tel:' + fromCodes([43, 52, 57, 50, 49, 51, 51, 50, 50, 53, 53, 56, 54, 56]),
      label: fromCodes([43, 52, 57, 32, 40, 48, 41, 50, 49, 51, 51, 32, 47, 32, 50, 50, 32, 53, 53, 32, 56, 54, 56]),
    },
    {
      selector: '.agency-website',
      href: fromCodes([104, 116, 116, 112, 115, 58, 47, 47, 110, 101, 116, 45, 105, 46, 100, 101, 47, 105, 109, 112, 114, 101, 115, 115, 117, 109]),
      label: fromCodes([110, 101, 116, 45, 105, 46, 100, 101, 47, 105, 109, 112, 114, 101, 115, 115, 117, 109]),
    },
  ];

  agencyContacts.forEach(({ selector, href, label }) => {
    d.querySelectorAll<HTMLElement>(`${selector}:not([data-contact-rendered])`).forEach((element) => {
      const anchor = d.createElement('a');
      anchor.href = href;
      anchor.textContent = label;
      anchor.className = element.className;
      anchor.rel = 'nofollow noopener noreferrer';
      anchor.dataset.contactRendered = 'true';
      anchor.dataset.turbo = 'false';
      element.replaceWith(anchor);
    });
  });

  // WhatsApp links (supports multiple) - single known icon path
  const whatsappElements = Array.from(d.querySelectorAll<HTMLElement>('.contact-whatsapp:not([data-contact-rendered])'));
  const whatsappElementById = d.getElementById('contact-whatsapp');

  if (whatsappElements.length === 0 && whatsappElementById) {
    whatsappElements.push(whatsappElementById);
  }

  if (whatsappElements.length > 0 && whatsappE164Digits) {
    const whatsappNumber: string = whatsappE164Digits;

    // fixed icon location as requested (served from public/ as /icons/...)
    const iconPath = '/images/whatsapp.svg';

    const createAnchor = (): HTMLAnchorElement => {
      const whatsappAnchor: HTMLAnchorElement = d.createElement('a');
      whatsappAnchor.href = 'https://wa.me/' + whatsappNumber;
      whatsappAnchor.target = '_blank';
      // External navigation only: no widget, SDK, preconnect or referrer transmission.
      whatsappAnchor.rel = 'nofollow noopener noreferrer';
      whatsappAnchor.dataset.contactRendered = 'true';

      // Display as inline-flex so the icon and text are vertically centered
      whatsappAnchor.style.display = 'inline-flex';
      whatsappAnchor.style.alignItems = 'center';
      // ensure compact vertical spacing so centering works consistently
      whatsappAnchor.style.lineHeight = '1';
      // small gap between number and icon (supported in modern browsers)
      (whatsappAnchor.style as any).gap = '0.4em';

      return whatsappAnchor;
    };

    whatsappElements.forEach((whatsappElement) => {
      const whatsappAnchor = createAnchor();
      whatsappAnchor.className = whatsappElement.className;

      const label = (whatsappElement.textContent || '').trim();

      // Show the formatted WhatsApp number as text first
      if (label) {
        whatsappAnchor.appendChild(d.createTextNode(label));
      } else {
        whatsappAnchor.appendChild(d.createTextNode(whatsappText));
      }

      // then append the icon
      const img = d.createElement('img');
      img.src = iconPath;
      img.alt = 'WhatsApp';
      // Use block display and alignSelf to ensure true centering inside flex container
      img.style.display = 'block';
      img.style.alignSelf = 'center';
      // set the icon height to match the line height and avoid manual translate nudges
      img.style.height = '1.6em';
      img.style.width = 'auto';
      // gap fallback for browsers without gap on inline-flex
      img.style.marginLeft = '0';

      whatsappAnchor.appendChild(img);

      // Replace the placeholder element with the constructed anchor
      whatsappElement.replaceWith(whatsappAnchor);
    });
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', renderContacts, { once: true });
} else {
  renderContacts();
}

document.addEventListener('turbo:load', renderContacts);
