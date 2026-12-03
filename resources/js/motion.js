/**
 * Apparitions au défilement, sobres et respectueuses de « prefers-reduced-motion ».
 *
 * <div data-reveal>…</div>                 → apparaît quand il entre à l'écran
 * <div data-reveal-group> <x data-reveal>… → les enfants apparaissent en cascade
 */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function initReveal(root = document) {
    const items = root.querySelectorAll('[data-reveal]:not(.is-visible)');
    if (!items.length) return;

    root.querySelectorAll('[data-reveal-group]').forEach((group) => {
        const step = Number(group.dataset.revealGroup) || 70;
        group.querySelectorAll('[data-reveal]').forEach((el, i) => {
            el.style.setProperty('--reveal-delay', String(i * step));
        });
    });

    if (reduceMotion || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
    );

    items.forEach((el) => observer.observe(el));
}

/**
 * Compteur animé : <span data-count-to="1250000" data-count-suffix=" FCFA">0</span>
 */
export function initCounters(root = document) {
    const nf = new Intl.NumberFormat('fr-FR');
    // Espace classique : l'espace fine insécable n'existe pas dans toutes les polices.
    const fmt = { format: (n) => nf.format(n).replace(/[  ]/g, ' ') };

    root.querySelectorAll('[data-count-to]').forEach((el) => {
        const target = Number(el.dataset.countTo) || 0;
        const suffix = el.dataset.countSuffix || '';

        if (reduceMotion || target === 0) {
            el.textContent = fmt.format(target) + suffix;
            return;
        }

        const duration = 900;
        let start;
        const tick = (t) => {
            start ??= t;
            const p = Math.min(1, (t - start) / duration);
            const eased = 1 - Math.pow(1 - p, 4);
            el.textContent = fmt.format(Math.round(target * eased)) + suffix;
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
}
