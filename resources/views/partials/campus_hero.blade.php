@if(($tab ?? 'dashboard') === 'dashboard')
<!-- HERO BANNER KAMPUS SIANG & MALAM (KHUSUS HALAMAN DASHBOARD) -->
<section class="dosen-campus-hero" aria-label="Kampus Politeknik Negeri Bengkalis">
    <div class="dosen-hero-layer dosen-hero-day" aria-hidden="true"></div>
    <div class="dosen-hero-layer dosen-hero-night" aria-hidden="true"></div>
    <div class="dosen-hero-gradient dosen-hero-gradient-light" aria-hidden="true"></div>
    <div class="dosen-hero-gradient dosen-hero-gradient-dark" aria-hidden="true"></div>

    <div class="dosen-hero-content">
        <h1 class="dosen-hero-greeting" aria-live="polite">
            <span id="dosen-greeting-text">Halo!</span><span id="dosen-greeting-cursor" class="dosen-hero-cursor" aria-hidden="true"></span>
        </h1>
        <p class="dosen-hero-name">{{ auth()->user()->full_name }}</p>
    </div>
</section>

<script>
(function initCampusGreeting() {
    const textEl = document.getElementById('dosen-greeting-text');
    const cursorEl = document.getElementById('dosen-greeting-cursor');
    if (!textEl || textEl.dataset.initialized === '1') return;
    textEl.dataset.initialized = '1';

    function getTimeGreeting() {
        const hour = new Date().getHours();
        if (hour >= 4 && hour < 11) return 'Selamat Pagi.';
        if (hour >= 11 && hour < 15) return 'Selamat Siang.';
        if (hour >= 15 && hour < 18) return 'Selamat Sore.';
        return 'Selamat Malam.';
    }

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        textEl.textContent = getTimeGreeting();
        if (cursorEl) cursorEl.classList.add('done');
        return;
    }

    textEl.textContent = '';

    function typeText(str, speed, onDone) {
        let idx = 0;
        function step() {
            idx++;
            textEl.textContent = str.slice(0, idx);
            if (idx < str.length) {
                setTimeout(step, speed);
            } else if (onDone) {
                onDone();
            }
        }
        step();
    }

    function eraseText(speed, onDone) {
        function step() {
            const cur = textEl.textContent;
            if (cur.length > 0) {
                textEl.textContent = cur.slice(0, -1);
                setTimeout(step, speed);
            } else if (onDone) {
                onDone();
            }
        }
        step();
    }

    function runCycle() {
        typeText('Halo!', 90, () => {
            setTimeout(() => {
                eraseText(55, () => {
                    setTimeout(() => {
                        typeText(getTimeGreeting(), 75, () => {
                            setTimeout(() => {
                                eraseText(48, () => {
                                    setTimeout(runCycle, 350);
                                });
                            }, 2500);
                        });
                    }, 350);
                });
            }, 1700);
        });
    }

    setTimeout(runCycle, 250);
})();
</script>
@endif
