document.addEventListener('DOMContentLoaded', function() {

    // --- 1. LOGIN POPUP (MODAL) LOGIC ---
    const logoutLink = document.querySelector('.nav-link-logout');
    const isLoggedIn = logoutLink !== null;
    const modal = document.getElementById('login-modal');

    if (modal) {
        const closeModalBtn = modal.querySelector('.modal-close-btn');
        const quizGrid = document.querySelector('.quiz-grid');

        if (quizGrid) {
            quizGrid.addEventListener('click', function(event) {
                const takeQuizBtn = event.target.closest('.take-quiz-btn');
                if (takeQuizBtn && !isLoggedIn) {
                    event.preventDefault(); // Stop the link if user is not logged in
                    modal.style.display = 'block'; // Show the login popup
                }
            });
        }

        const closeModal = () => {
            modal.style.display = 'none';
        };

        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', closeModal);
        }

        window.addEventListener('click', function(event) {
            if (event.target == modal) {
                closeModal();
            }
        });
    }


    // --- 2. HERO CAROUSEL LOGIC ---
    const carousel = document.querySelector('.hero-carousel');
    if (carousel) {
        const track = carousel.querySelector('.carousel-track');
        const slides = Array.from(track.children);
        const nav = carousel.querySelector('.carousel-nav');
        let autoPlayInterval;
        let currentSlide = 0;
        const slideCount = slides.length;

        // Create navigation dots
        slides.forEach((slide, index) => {
            const dot = document.createElement('button');
            dot.classList.add('carousel-dot');
            if (index === 0) dot.classList.add('active');
            nav.appendChild(dot);
        });
        const dots = Array.from(nav.children);

        const goToSlide = (slideIndex) => {
            track.style.transition = 'transform 0.5s ease-in-out';
            track.style.transform = 'translateX(-' + slideIndex * 100 + '%)';
            dots.forEach(dot => dot.classList.remove('active'));
            dots[slideIndex].classList.add('active');
            currentSlide = slideIndex;
        };

        const startAutoPlay = () => {
            clearInterval(autoPlayInterval);
            autoPlayInterval = setInterval(() => {
                const nextSlide = (currentSlide + 1) % slideCount;
                goToSlide(nextSlide);
            }, 4000);
        };

        const stopAutoPlay = () => {
            clearInterval(autoPlayInterval);
        };

        // Event listener for dot navigation
        nav.addEventListener('click', e => {
            const targetDot = e.target.closest('button');
            if (!targetDot) return;
            const targetIndex = dots.findIndex(dot => dot === targetDot);
            goToSlide(targetIndex);
            stopAutoPlay();
        });

        // Event listeners for pause on hover
        carousel.addEventListener('mouseenter', stopAutoPlay);
        carousel.addEventListener('mouseleave', startAutoPlay);

        // Swipe/Drag Functionality
        let isDown = false;
        let startX;
        let walk = 0;

        track.addEventListener('mousedown', (e) => {
            isDown = true;
            startX = e.pageX - track.offsetLeft;
            stopAutoPlay();
            track.style.transition = 'none';
        });

        track.addEventListener('mouseleave', () => {
            if (!isDown) return;
            isDown = false;
            handleSwipe();
        });

        track.addEventListener('mouseup', () => {
            if (!isDown) return;
            isDown = false;
            handleSwipe();
        });

        track.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - track.offsetLeft;
            walk = (x - startX) * 2;
            track.style.transform = `translateX(${-currentSlide * 100}% + ${walk}px)`;
        });

        const handleSwipe = () => {
            const threshold = track.offsetWidth / 4;
            if (walk < -threshold) {
                goToSlide(Math.min(currentSlide + 1, slideCount - 1));
            } else if (walk > threshold) {
                goToSlide(Math.max(currentSlide - 1, 0));
            } else {
                goToSlide(currentSlide);
            }
            walk = 0;
        };

        track.querySelectorAll('img, a').forEach(el => {
            el.addEventListener('dragstart', (e) => e.preventDefault());
        });

        startAutoPlay();
    }
});