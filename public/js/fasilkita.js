(function () {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Hero Live Preview Looping Sequence
    const heroPreview = document.getElementById('heroLivePreview');
    if (heroPreview && !reducedMotion) {
        const nodes = Array.from(heroPreview.querySelectorAll('[data-hero-step]'));
        const rows = Array.from(heroPreview.querySelectorAll('[data-hero-row]'));
        const feeds = Array.from(heroPreview.querySelectorAll('[data-hero-feed]'));
        const primaryStatus = heroPreview.querySelector('[data-hero-status="0"]');

        let step = 0;
        function applyHeroStep(idx) {
            nodes.forEach((n, i) => n.classList.toggle('is-focus', i === idx));
            rows.forEach((r, i) => r.classList.toggle('is-focus', i === idx));
            feeds.forEach((f, i) => f.classList.toggle('is-active', i <= idx));

            if (primaryStatus) {
                if (idx === 2) {
                    primaryStatus.classList.remove('is-running');
                    primaryStatus.classList.add('is-done');
                    primaryStatus.innerHTML = '<i class="bi bi-check2"></i><span class="hero-status-text">Disetujui</span>';
                } else {
                    primaryStatus.classList.remove('is-done');
                    primaryStatus.classList.add('is-running');
                    primaryStatus.innerHTML = '<span class="hero-spinner"></span><span class="hero-status-text">' + (idx === 0 ? 'Memeriksa' : 'Mengunci') + '</span>';
                }
            }
        }

        applyHeroStep(0);
        setInterval(() => {
            step = (step + 1) % 3;
            applyHeroStep(step);
        }, 2200);
    }

    // 2. Attio-Style Sticky Scroll Showcase (4 Systems)
    const showcase = document.getElementById('scrollShowcase');
    if (showcase) {
        const steps = Array.from(showcase.querySelectorAll('[data-sc-step]'));
        const panes = Array.from(showcase.querySelectorAll('[data-sc-pane]'));
        const winTitle = document.getElementById('scWindowTitle');
        const winBadge = document.getElementById('scWindowBadge');

        const meta = [
            { title: 'Fakultas Teknik ULM / Jadwal & Kunci', badge: 'SISTEM 01 / 04' },
            { title: 'Fakultas Teknik ULM / Inventaris Alat', badge: 'SISTEM 02 / 04' },
            { title: 'Fakultas Teknik ULM / Alur Persetujuan', badge: 'SISTEM 03 / 04' },
            { title: 'FasilKita / Isolasi Multi-Tenant', badge: 'SISTEM 04 / 04' },
        ];

        let activeIndex = 0;
        let initialized = false;
        let stageTimer = null;
        let ignoreScrollUntil = 0;

        function runStageAnimation(idx) {
            if (stageTimer) {
                clearInterval(stageTimer);
                stageTimer = null;
            }
            if (reducedMotion) return;

            const pane = panes[idx];
            if (!pane) return;

            if (idx === 0) {
                // Sistem 1: Bentrok -> Alihkan ke slot kosong -> Terkunci
                const conflict = pane.querySelector('[data-s1-conflict]');
                const locked = pane.querySelector('[data-s1-locked]');
                const banner = pane.querySelector('[data-s1-banner]');
                let tick = 0;
                const updateS1 = () => {
                    if (tick % 2 === 0) {
                        conflict?.classList.add('is-pulse');
                        locked?.classList.remove('is-locked');
                        if (banner) {
                            banner.className = 'fk-badge fk-badge-ditolak';
                            banner.textContent = '09:00 Bentrok';
                        }
                    } else {
                        conflict?.classList.remove('is-pulse');
                        locked?.classList.add('is-locked');
                        if (banner) {
                            banner.className = 'fk-badge fk-badge-disetujui';
                            banner.textContent = '11:00 Terkunci';
                        }
                    }
                    tick++;
                };
                updateS1();
                stageTimer = setInterval(updateS1, 1900);
            } else if (idx === 1) {
                // Sistem 2: Counter Flip 4/5 -> 3/5 Dipinjam
                const row = pane.querySelector('[data-s2-row]');
                const count = pane.querySelector('[data-s2-count]');
                const badge = pane.querySelector('[data-s2-badge]');
                const bar = pane.querySelector('[data-s2-bar]');
                let borrowed = false;
                const updateS2 = () => {
                    borrowed = !borrowed;
                    row?.classList.toggle('is-active-flash', borrowed);
                    if (count) count.textContent = borrowed ? '3 / 5 tersedia' : '4 / 5 tersedia';
                    if (bar) bar.style.width = borrowed ? '60%' : '80%';
                    if (badge) {
                        badge.className = borrowed ? 'fk-badge fk-badge-selesai' : 'fk-badge fk-badge-disetujui';
                        badge.textContent = borrowed ? 'Dipinjam' : 'Tersedia';
                    }
                };
                stageTimer = setInterval(updateS2, 2000);
            } else if (idx === 2) {
                // Sistem 3: Menunggu -> Disetujui -> Notifikasi Terkirim + Shimmer
                const wfItems = Array.from(pane.querySelectorAll('[data-s3-step]'));
                let wfStep = 0;
                const updateS3 = () => {
                    wfItems.forEach((el, i) => {
                        el.classList.toggle('is-done', i <= wfStep);
                        el.classList.toggle('is-shimmer', i === wfStep);
                    });
                    wfStep = (wfStep + 1) % wfItems.length;
                };
                updateS3();
                stageTimer = setInterval(updateS3, 1700);
            }
        }

        function setActiveStep(idx) {
            if (initialized && idx === activeIndex) return;
            initialized = true;
            activeIndex = idx;
            steps.forEach((s, i) => s.classList.toggle('is-active', i === idx));
            panes.forEach((p, i) => p.classList.toggle('is-active', i === idx));
            if (winTitle && meta[idx]) winTitle.textContent = meta[idx].title;
            if (winBadge && meta[idx]) winBadge.textContent = meta[idx].badge;
            runStageAnimation(idx);
        }

        steps.forEach((stepEl, idx) => {
            stepEl.addEventListener('click', () => {
                if (window.innerWidth >= 992) {
                    const rect = showcase.getBoundingClientRect();
                    const trackTop = window.scrollY + rect.top;
                    const scrollable = Math.max(1, showcase.offsetHeight - window.innerHeight);
                    const targetY = Math.round(trackTop + scrollable * ((idx + 0.5) / steps.length));

                    ignoreScrollUntil = performance.now() + 120;
                    setActiveStep(idx);
                    window.scrollTo({ top: targetY, behavior: 'instant' });
                }
            });
        });

        let ticking = false;
        function syncActiveFromScroll() {
            ticking = false;
            if (window.innerWidth < 992) return;
            if (performance.now() < ignoreScrollUntil) return;

            const rect = showcase.getBoundingClientRect();
            const scrollable = showcase.offsetHeight - window.innerHeight;
            if (scrollable <= 0) return;

            const progress = Math.min(0.999, Math.max(0, -rect.top / scrollable));
            const idx = Math.min(steps.length - 1, Math.floor(progress * steps.length));
            setActiveStep(idx);
        }

        function onScroll() {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(syncActiveFromScroll);
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        syncActiveFromScroll();
        if (!initialized) setActiveStep(0);
    }

    // 3. Staggered Bento Reveal (Animate Once)
    const bentoCards = document.querySelectorAll('.bento-card');
    if (bentoCards.length > 0 && 'IntersectionObserver' in window && !reducedMotion) {
        const bentoObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    const delay = entry.target.getAttribute('data-bento-delay') || '0';
                    entry.target.style.transitionDelay = delay + 'ms';
                    entry.target.classList.add('is-visible');
                    bentoObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        bentoCards.forEach((card) => bentoObserver.observe(card));
    } else {
        bentoCards.forEach((card) => card.classList.add('is-visible'));
    }
})();
