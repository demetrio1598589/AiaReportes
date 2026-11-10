const profileArea = document.getElementById('profileArea');
const profileDropdown = document.getElementById('profileDropdown');

if (profileArea && profileDropdown) {
    const toggleDropdown = (event) => {
        event.stopPropagation();
        const visible = profileDropdown.classList.toggle('visible');
        profileDropdown.setAttribute('aria-hidden', visible ? 'false' : 'true');
        profileArea.setAttribute('aria-expanded', visible ? 'true' : 'false');
    };

    profileArea.addEventListener('click', toggleDropdown);
    profileArea.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            toggleDropdown(event);
        }
    });

    document.addEventListener('click', (event) => {
        const clickInside = profileDropdown.contains(event.target) || profileArea.contains(event.target);
        if (!clickInside) {
            profileDropdown.classList.remove('visible');
            profileDropdown.setAttribute('aria-hidden', 'true');
            profileArea.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            profileDropdown.classList.remove('visible');
            profileDropdown.setAttribute('aria-hidden', 'true');
            profileArea.setAttribute('aria-expanded', 'false');
        }
    });
}
