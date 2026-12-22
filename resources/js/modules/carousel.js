/**
 * Carrousel accessible (motif WAI-ARIA « Carousel »).
 * - flèches, indicateurs de position, clavier (← →), balayage tactile ;
 * - défilement automatique optionnel (data-autoplay), mis en pause au survol,
 *   au focus, onglet masqué, et désactivé si l'utilisateur réduit les animations ;
 * - bouton pause/lecture ; diapositives hors champ rendues inertes.
 * Sans JavaScript, le carrousel devient une bande défilante horizontale.
 */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

export function initCarousels() {
    document.querySelectorAll('[data-carousel]').forEach((root) => new Carousel(root));
}

class Carousel {
    constructor(root) {
        this.root = root;
        this.track = root.querySelector('.carousel-track');
        this.slides = [...root.querySelectorAll('.carousel-slide')];
        this.dotsBox = root.querySelector('.carousel-dots');
        this.toggle = root.querySelector('[data-carousel-toggle]');
        this.live = root.querySelector('[data-carousel-status]');
        this.index = 0;
        this.timer = null;
        this.userPaused = false;
        this.hovered = false;
        this.focused = false;
        if (this.slides.length < 2) { root.classList.add('is-ready', 'is-static'); return; }

        this.interval = parseInt(getComputedStyle(root).getPropertyValue('--carousel-interval'), 10) || 6500;
        this.autoplay = root.dataset.autoplay === 'true' && !reducedMotion.matches;
        root.classList.add('is-ready');
        this.buildDots();
        this.bind();
        this.go(0, false);
        if (!this.autoplay && this.toggle) this.toggle.hidden = true;
        this.schedule();
    }

    perView() {
        const viewport = this.root.querySelector('.carousel-viewport');
        return Math.max(1, Math.round(viewport.clientWidth / this.slides[0].getBoundingClientRect().width));
    }

    maxIndex() { return Math.max(0, this.slides.length - this.perView()); }

    buildDots() {
        if (!this.dotsBox) return;
        this.dotsBox.innerHTML = '';
        this.dots = [];
        for (let i = 0; i <= this.maxIndex(); i++) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'carousel-dot';
            dot.setAttribute('aria-label', `Afficher l'élément ${i + 1}`);
            dot.addEventListener('click', () => { this.go(i); });
            this.dotsBox.appendChild(dot);
            this.dots.push(dot);
        }
    }

    bind() {
        this.root.querySelector('[data-carousel-prev]')?.addEventListener('click', () => this.go(this.index - 1));
        this.root.querySelector('[data-carousel-next]')?.addEventListener('click', () => this.go(this.index + 1));
        this.toggle?.addEventListener('click', () => { this.userPaused = !this.userPaused; this.schedule(); });
        this.root.addEventListener('keydown', (e) => {
            if (e.target.closest('input, textarea')) return;
            if (e.key === 'ArrowLeft') { e.preventDefault(); this.go(this.index - 1); }
            if (e.key === 'ArrowRight') { e.preventDefault(); this.go(this.index + 1); }
        });
        this.root.addEventListener('mouseenter', () => { this.hovered = true; this.schedule(); });
        this.root.addEventListener('mouseleave', () => { this.hovered = false; this.schedule(); });
        this.root.addEventListener('focusin', () => { this.focused = true; this.schedule(); });
        this.root.addEventListener('focusout', (e) => { if (!this.root.contains(e.relatedTarget)) { this.focused = false; this.schedule(); } });
        document.addEventListener('visibilitychange', () => this.schedule());

        let startX = null;
        this.track.addEventListener('pointerdown', (e) => { startX = e.clientX; });
        this.track.addEventListener('pointerup', (e) => {
            if (startX === null) return;
            const dx = e.clientX - startX;
            if (Math.abs(dx) > 40) this.go(this.index + (dx < 0 ? 1 : -1));
            startX = null;
        });

        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => { this.buildDots(); this.go(Math.min(this.index, this.maxIndex()), false); }, 150);
        });
    }

    go(target, announce = true) {
        const max = this.maxIndex();
        this.index = target < 0 ? max : target > max ? 0 : target;
        const offset = this.slides[this.index].offsetLeft - this.slides[0].offsetLeft;
        this.track.style.transform = `translateX(${-offset}px)`;

        const visible = this.perView();
        this.slides.forEach((slide, i) => {
            const shown = i >= this.index && i < this.index + visible;
            slide.toggleAttribute('inert', !shown);
            slide.setAttribute('aria-hidden', String(!shown));
        });
        this.dots?.forEach((d, i) => d.setAttribute('aria-current', String(i === this.index)));
        if (announce && this.live) this.live.textContent = `Élément ${this.index + 1} sur ${this.slides.length}`;
        this.schedule();
    }

    schedule() {
        clearTimeout(this.timer);
        const running = this.autoplay && !this.userPaused && !this.hovered && !this.focused && !document.hidden;
        if (this.toggle) {
            this.toggle.setAttribute('aria-label', this.userPaused ? 'Reprendre le défilement automatique' : 'Mettre en pause le défilement automatique');
            this.toggle.querySelector('[data-icon-pause]')?.toggleAttribute('hidden', this.userPaused);
            this.toggle.querySelector('[data-icon-play]')?.toggleAttribute('hidden', !this.userPaused);
        }
        // Le carrousel n'annonce pas les changements pendant la lecture automatique.
        this.live?.setAttribute('aria-live', running ? 'off' : 'polite');
        if (running) this.timer = setTimeout(() => this.go(this.index + 1, false), this.interval);
    }
}
