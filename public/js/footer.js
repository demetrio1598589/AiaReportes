const socialLinks = document.querySelectorAll('.social-link');
if (socialLinks.length > 0) {
    socialLinks.forEach(link => {
        link.addEventListener('click', (event) => {
            // efecto de expansión breve antes de abrir nueva pestaña
            link.classList.add('subiendo');
            setTimeout(() => {
                link.classList.remove('subiendo');
            }, 180);
        });
    });
}
