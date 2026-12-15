document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Menu Toggle
    const hamburger = document.getElementById('hamburger');
    const navMenu = document.getElementById('nav-menu');
    const hamburgerIcon = hamburger.querySelector('i');

    hamburger.addEventListener('click', () => {
        navMenu.classList.toggle('active');
        if (navMenu.classList.contains('active')) {
            hamburgerIcon.classList.remove('fa-bars');
            hamburgerIcon.classList.add('fa-xmark');
        } else {
            hamburgerIcon.classList.remove('fa-xmark');
            hamburgerIcon.classList.add('fa-bars');
        }
    });

    // Close mobile menu when clicking a link
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            navMenu.classList.remove('active');
            hamburgerIcon.classList.remove('fa-xmark');
            hamburgerIcon.classList.add('fa-bars');
        });
    });

    // 2. Sticky Header Effect
    const header = document.getElementById('header');
    window.addEventListener('scroll', () => {
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });

    // 3. Scroll Reveal Animation
    const revealElements = document.querySelectorAll('.reveal');

    const revealOnScroll = () => {
        const windowHeight = window.innerHeight;
        revealElements.forEach(el => {
            const elementTop = el.getBoundingClientRect().top;
            const revealPoint = 100;

            if (elementTop < windowHeight - revealPoint) {
                el.classList.add('active');
            }
        });
    };

    window.addEventListener('scroll', revealOnScroll);
    revealOnScroll(); // Trigger once on load

    // 4. Counter Animation for Stats
    const statNumbers = document.querySelectorAll('.stat-number');
    let animated = false;

    const startCounters = () => {
        const aboutSection = document.getElementById('about');
        const sectionPos = aboutSection?.getBoundingClientRect().top;
        const screenPos = window.innerHeight;

        if (sectionPos < screenPos && !animated) {
            animated = true;
            statNumbers.forEach(counter => {
                const target = +counter.getAttribute('data-target');
                let count = 0;
                const speed = target / 50;

                const updateCounter = () => {
                    count += speed;
                    if (count < target) {
                        counter.innerText = Math.ceil(count) + (target === 98 ? '%' : '+');
                        setTimeout(updateCounter, 30);
                    } else {
                        counter.innerText = target + (target === 98 ? '%' : '+');
                    }
                };

                updateCounter();
            });
        }
    };

    window.addEventListener('scroll', startCounters);

    // 5. Simple Form Handling
    const form = document.getElementById('subscribeForm');
    if(form) {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const input = form.querySelector('input');
            if (input.value) {
                // Custom non-alert notification
                const btn = form.querySelector('button');
                const originalText = btn.innerHTML;
                btn.style.background = '#10b981';
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Đã đăng ký!';
                input.value = '';

                setTimeout(() => {
                    btn.style.background = '';
                    btn.innerHTML = originalText;
                }, 3000);
            }
        });
    }
});