const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#navigation');
const dropdowns = navigation.querySelectorAll('.dropdown');
const contactForm = document.querySelector('.contact-form');

document.documentElement.classList.add('js');

function setMenu(open) {
  navigation.classList.toggle('is-open', open);
  menuButton.setAttribute('aria-expanded', String(open));
  if (!open) {
    for (const dropdown of dropdowns) dropdown.open = false;
  }
}

menuButton.addEventListener('click', () => {
  setMenu(!navigation.classList.contains('is-open'));
});

navigation.addEventListener('click', (event) => {
  if (event.target.closest('a')) setMenu(false);
});

document.addEventListener('click', (event) => {
  for (const dropdown of dropdowns) {
    if (!dropdown.contains(event.target)) dropdown.open = false;
  }
});

document.addEventListener('keydown', (event) => {
  if (event.key !== 'Escape') return;

  const openDropdown = navigation.querySelector('.dropdown[open]');
  if (openDropdown) {
    openDropdown.open = false;
    openDropdown.querySelector('summary').focus();
  } else if (navigation.classList.contains('is-open')) {
    setMenu(false);
    menuButton.focus();
  }
});

if (contactForm) {
  const sendButton = contactForm.querySelector('button[type="submit"]');
  const status = contactForm.querySelector('.form-status');

  contactForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (sendButton.disabled) return;

    sendButton.disabled = true;
    status.textContent = 'Sending…';

    try {
      const response = await fetch(contactForm.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(contactForm),
      });
      const result = await response.json();
      status.textContent = result.message;
      if (response.ok) contactForm.reset();
    } catch {
      status.textContent = 'Your message could not be sent. Please try again.';
    } finally {
      sendButton.disabled = false;
    }
  });
}

