document.addEventListener('DOMContentLoaded', function () {
    const sidebarLinks = document.querySelectorAll('.main-sidebar a.nav-link[href]:not([href="#"]):not([target="_blank"])');
    let lastNavAt = 0;

    sidebarLinks.forEach(link => {
        link.addEventListener('click', function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (typeof e.button === 'number' && e.button !== 0)) {
                return;
            }

            const now = Date.now();
            if (now - lastNavAt < 1200) {
                e.preventDefault();
                return;
            }

            lastNavAt = now;
            document.body.style.cursor = 'wait';
            this.style.opacity = '0.65';

            setTimeout(() => {
                document.body.style.cursor = '';
                this.style.opacity = '';
            }, 1200);
        });
    });
});
