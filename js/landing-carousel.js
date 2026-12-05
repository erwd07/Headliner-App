(() => {
    const carousel = document.querySelector('[data-hero-carousel]');
    if (!carousel) return;

    const image = carousel.querySelector('[data-carousel-image]');
    const controls = document.querySelector('[data-carousel-controls]');
    const dots = document.querySelector('[data-carousel-dots]');
    const previousButton = document.querySelector('[data-carousel-previous]');
    const nextButton = document.querySelector('[data-carousel-next]');
    const pauseButton = document.querySelector('[data-carousel-pause]');

    if (!image || !controls || !dots || !previousButton || !nextButton || !pauseButton) {
        console.error('The landing carousel is missing required controls.');
        return;
    }

    const slides = [
        ['FB_IMG_1765383715213.jpg', 'Campus Headliner members taking part in a campus activity'],
        ['IMG_1360.JPG', 'Campus Headliner staff gathered for a group photo'],
        ['IMG_20251210_230309.jpg', 'Campus Headliner members at an outdoor evening event'],
        ['received_1464132941363810.jpeg', 'Campus Headliner members working together at a laptop'],
        ['received_2697233990630282.jpeg', 'Campus Headliner members celebrating an achievement'],
        ['received_3283050295180688.jpeg', 'Campus Headliner members at a group gathering'],
        ['received_1630161794609097.jpeg', 'Students gathered for a campus publication meeting'],
        ['received_1197341378871080.jpeg', 'Campus Headliner members gathered outdoors'],
        ['received_1551999102823420.jpeg', 'Campus Headliner members meeting with fellow students'],
        ['received_4357279741161812.jpeg', 'Campus Headliner members together at an evening event'],
        ['received_1052903553628767.jpeg', 'Students gathered for a campus publication event'],
        ['received_3222291004618564.jpeg', 'Campus Headliner members sharing a moment together'],
        ['received_989193943331520.jpeg', 'Campus Headliner members gathered outdoors at night'],
        ['IMG_1361.JPG', 'Campus Headliner staff celebrating together'],
        ['Messenger_creation_D7CA532B-EB01-4FA0-A7C5-AC8870A97630.jpeg', 'Campus Headliner members at a university event']
    ].map(([file, alt]) => ({ src: `../assets/landing-carousel/${file}`, alt }));

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeIndex = 0;
    let timer = null;
    let requestId = 0;
    let paused = reducedMotion.matches;
    let hovered = false;
    let focused = false;

    const clearTimer = () => {
        if (timer !== null) {
            window.clearTimeout(timer);
            timer = null;
        }
    };

    const scheduleNext = () => {
        clearTimer();
        if (paused || hovered || focused || document.hidden) return;
        timer = window.setTimeout(() => showSlide(activeIndex + 1), 6500);
    };

    const updateControls = () => {
        dots.querySelectorAll('.carousel-dot').forEach((dot, index) => {
            dot.setAttribute('aria-current', String(index === activeIndex));
        });
        pauseButton.setAttribute('aria-pressed', String(paused));
        pauseButton.setAttribute('aria-label', paused ? 'Resume slideshow' : 'Pause slideshow');
        pauseButton.classList.toggle('is-paused', paused);
    };

    const showSlide = (requestedIndex) => {
        const nextIndex = (requestedIndex + slides.length) % slides.length;
        if (nextIndex === activeIndex) {
            scheduleNext();
            return;
        }

        const slide = slides[nextIndex];
        const currentRequest = ++requestId;
        const loadedImage = new Image();
        loadedImage.onload = () => {
            if (currentRequest !== requestId) return;
            image.classList.add('is-changing');
            window.setTimeout(() => {
                if (currentRequest !== requestId) return;
                image.src = loadedImage.src;
                image.alt = slide.alt;
                activeIndex = nextIndex;
                updateControls();
                window.requestAnimationFrame(() => image.classList.remove('is-changing'));
                scheduleNext();
            }, 120);
        };
        loadedImage.onerror = () => {
            if (currentRequest !== requestId) return;
            console.error(`Unable to load landing carousel photo: ${slide.src}`);
            image.classList.remove('is-changing');
            scheduleNext();
        };
        loadedImage.src = slide.src;
    };

    slides.forEach((slide, index) => {
        const dot = document.createElement('button');
        dot.className = 'carousel-dot';
        dot.type = 'button';
        dot.setAttribute('aria-label', `Show photo ${index + 1} of ${slides.length}`);
        dot.setAttribute('aria-current', String(index === activeIndex));
        dot.addEventListener('click', () => showSlide(index));
        dots.appendChild(dot);
    });

    previousButton.addEventListener('click', () => showSlide(activeIndex - 1));
    nextButton.addEventListener('click', () => showSlide(activeIndex + 1));
    pauseButton.addEventListener('click', () => {
        paused = !paused;
        updateControls();
        scheduleNext();
    });
    carousel.addEventListener('mouseenter', () => {
        hovered = true;
        clearTimer();
    });
    carousel.addEventListener('mouseleave', () => {
        hovered = false;
        scheduleNext();
    });
    carousel.addEventListener('focusin', () => {
        focused = true;
        clearTimer();
    });
    carousel.addEventListener('focusout', (event) => {
        if (!carousel.contains(event.relatedTarget)) {
            focused = false;
            scheduleNext();
        }
    });
    document.addEventListener('visibilitychange', scheduleNext);

    updateControls();
    controls.hidden = false;
    scheduleNext();
})();
