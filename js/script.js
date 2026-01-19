// js/script.js - все скрипты сайта Lumiere Clinic (очищенный от кода форм)

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Загрузка скриптов Lumiere Clinic...');
    
    // Инициализация всех модулей
    initMobileMenu();        // Мобильное меню-бургер (НОВОЕ!)
    initScrollAnimation();   // Анимация проблем
    initCasesSlider();       // Слайдер кейсов
    initPhotoModal();        // Модальное окно фото
    initProceduresFilter();  // Фильтр процедур
    initProcedureModals();   // Модалки для процедур
    initInteriorSlider();    // Слайдер интерьеров
    initReviewModal();       // Модальное окно для отзывов
    initSmoothScroll();      // Плавная прокрутка
    
    console.log('✅ Скрипты Lumiere Clinic загружены');
});

// ==================== 1. МОБИЛЬНОЕ МЕНЮ (БУРГЕР) ====================
function initMobileMenu() {
    const burger = document.querySelector('.header__burger');
    const nav = document.querySelector('.header__nav');
    const body = document.body;

    if (!burger || !nav) {
        console.log('🍔 Бургер-меню не найдено на странице');
        return;
    }

    console.log('🍔 Инициализация мобильного меню...');

    burger.addEventListener('click', function() {
        this.classList.toggle('active');
        nav.classList.toggle('active');
        body.style.overflow = nav.classList.contains('active') ? 'hidden' : '';
        
        console.log('🍔 Меню ' + (nav.classList.contains('active') ? 'открыто' : 'закрыто'));
    });

    const menuLinks = document.querySelectorAll('.header__nav-link, .header__mobile-tel-link, .header__mobile-record-btn');
    menuLinks.forEach(link => {
        link.addEventListener('click', () => {
            burger.classList.remove('active');
            nav.classList.remove('active');
            body.style.overflow = '';
            console.log('🍔 Меню закрыто (клик по ссылке)');
        });
    });

    document.addEventListener('click', (e) => {
        if (!nav.contains(e.target) && !burger.contains(e.target) && nav.classList.contains('active')) {
            burger.classList.remove('active');
            nav.classList.remove('active');
            body.style.overflow = '';
            console.log('🍔 Меню закрыто (клик вне меню)');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && nav.classList.contains('active')) {
            burger.classList.remove('active');
            nav.classList.remove('active');
            body.style.overflow = '';
            console.log('🍔 Меню закрыто (клавиша Escape)');
        }
    });

    console.log('✅ Мобильное меню инициализировано');
}

// ==================== 2. АНИМАЦИЯ ПРОБЛЕМ ====================
function initScrollAnimation() {
    const problemsSection = document.querySelector('.problems');
    if (!problemsSection) return;
    
    const problemsGrid = problemsSection.querySelector('.problems__grid');
    const problemItems = problemsSection.querySelectorAll('.problems__item');
    
    function isElementInViewport(element) {
        const rect = element.getBoundingClientRect();
        const windowHeight = window.innerHeight || document.documentElement.clientHeight;
        return rect.top <= windowHeight * 0.8;
    }
    
    function showProblemsWithAnimation() {
        if (!problemsGrid) return;
        
        if (isElementInViewport(problemsGrid)) {
            problemItems.forEach((item, index) => {
                setTimeout(() => {
                    item.classList.add('problems__item--visible');
                }, index * 100);
            });
            
            window.removeEventListener('scroll', showProblemsWithAnimation);
            window.removeEventListener('resize', showProblemsWithAnimation);
        }
    }
    
    function initScrollAnimation() {
        showProblemsWithAnimation();
        window.addEventListener('scroll', showProblemsWithAnimation);
        window.addEventListener('resize', showProblemsWithAnimation);
    }
    
    initScrollAnimation();
}

// ==================== 3. СЛАЙДЕР КЕЙСОВ ====================
function initCasesSlider() {
    const casesSection = document.querySelector('.cases');
    if (!casesSection) return;
    
    const filterButtons = casesSection.querySelectorAll('.cases__filter-btn');
    const slides = casesSection.querySelectorAll('.cases__slide');
    
    function showSlideByFilter(filter) {
        slides.forEach(slide => {
            slide.classList.remove('active');
        });
        
        let found = false;
        slides.forEach(slide => {
            const categories = slide.getAttribute('data-category');
            if (categories === filter && !found) {
                slide.classList.add('active');
                found = true;
            }
        });
        
        if (!found && slides.length > 0) {
            slides[0].classList.add('active');
        }
    }
    
    showSlideByFilter('lips');
    
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            const filter = this.getAttribute('data-filter');
            showSlideByFilter(filter);
        });
    });
}

// ==================== 4. МОДАЛЬНОЕ ОКНО ФОТО ====================
function initPhotoModal() {
    const modal = document.getElementById('photoModal');
    if (!modal) return;
    
    const modalImage = modal.querySelector('.photo-modal__image');
    const modalBadge = modal.querySelector('.photo-modal__badge');
    const modalText = modal.querySelector('.photo-modal__text');
    const closeBtn = modal.querySelector('.photo-modal__close');
    const prevBtn = modal.querySelector('.photo-modal__nav--prev');
    const nextBtn = modal.querySelector('.photo-modal__nav--next');
    
    let currentPhotos = [];
    let currentIndex = 0;
    
    function initPhotos() {
        const photoContainers = document.querySelectorAll('.photo-container');
        currentPhotos = [];
        
        photoContainers.forEach(container => {
            const img = container.querySelector('.photo-image');
            const badge = container.querySelector('.photo-badge');
            
            if (img && badge) {
                currentPhotos.push({
                    src: img.src,
                    alt: img.alt,
                    type: badge.classList.contains('photo-badge--before') ? 'before' : 'after',
                    badgeText: badge.textContent
                });
            }
        });
        
        photoContainers.forEach((container, index) => {
            container.style.cursor = 'pointer';
            container.addEventListener('click', () => openModal(index));
        });
    }
    
    function openModal(index) {
        if (currentPhotos.length === 0) return;
        
        currentIndex = index;
        updateModal();
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
    
    function updateModal() {
        const photo = currentPhotos[currentIndex];
        
        modalImage.src = photo.src;
        modalImage.alt = photo.alt;
        modalBadge.textContent = photo.badgeText;
        modalBadge.setAttribute('data-type', photo.type);
        modalText.textContent = photo.alt;
        
        prevBtn.disabled = currentIndex === 0;
        nextBtn.disabled = currentIndex === currentPhotos.length - 1;
    }
    
    function nextPhoto() {
        if (currentIndex < currentPhotos.length - 1) {
            currentIndex++;
            updateModal();
        }
    }
    
    function prevPhoto() {
        if (currentIndex > 0) {
            currentIndex--;
            updateModal();
        }
    }
    
    function handleOverlayClick(e) {
        if (e.target === modal || e.target.classList.contains('photo-modal__overlay')) {
            closeModal();
        }
    }
    
    function handleEscapeKey(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) {
            closeModal();
        }
    }
    
    initPhotos();
    
    closeBtn.addEventListener('click', closeModal);
    prevBtn.addEventListener('click', prevPhoto);
    nextBtn.addEventListener('click', nextPhoto);
    modal.addEventListener('click', handleOverlayClick);
    document.addEventListener('keydown', handleEscapeKey);
    
    const observer = new MutationObserver(initPhotos);
    const slider = document.querySelector('.cases__slider');
    if (slider) {
        observer.observe(slider, { childList: true, subtree: true });
    }
}

// ==================== 5. ФИЛЬТР ПРОЦЕДУР ====================
function initProceduresFilter() {
    const filterButtons = document.querySelectorAll('.filter-btn');
    const allProcedureCards = document.querySelectorAll('.procedure-card');
    
    if (filterButtons.length === 0) return;
    
    function showCardsByFilter(filter) {
        allProcedureCards.forEach(card => {
            const cardCategory = card.getAttribute('data-category');
            
            if (cardCategory === filter) {
                card.classList.remove('hidden');
            } else {
                card.classList.add('hidden');
            }
        });
    }
    
    filterButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            filterButtons.forEach(btn => {
                btn.classList.remove('active');
            });
            
            this.classList.add('active');
            const selectedFilter = this.getAttribute('data-filter');
            showCardsByFilter(selectedFilter);
        });
    });
    
    setTimeout(() => {
        let activeButton = document.querySelector('.filter-btn.active');
        
        if (!activeButton) {
            activeButton = document.querySelector('.filter-btn[data-filter="consultation"]') || 
                          filterButtons[0];
        }
        
        if (activeButton) {
            activeButton.classList.add('active');
            const filter = activeButton.getAttribute('data-filter');
            showCardsByFilter(filter);
        }
    }, 100);
}

// ==================== 6. МОДАЛКИ ДЛЯ ПРОЦЕДУР ====================
function initProcedureModals() {
    const detailButtons = document.querySelectorAll('.procedure-card-btn');
    
    detailButtons.forEach(button => {
        button.addEventListener('click', function() {
            const card = this.closest('.procedure-card');
            const title = card.querySelector('.procedure-card-title').textContent;
            const time = card.querySelector('.procedure-card-time').textContent;
            
            const modal = document.createElement('div');
            modal.className = 'procedure-modal';
            modal.innerHTML = `
                <div class="modal-overlay"></div>
                <div class="modal-content">
                    <button class="modal-close">&times;</button>
                    <h3>${title}</h3>
                    <div class="modal-time">${time}</div>
                    <div class="modal-description">
                        <h4>Что включает процедура:</h4>
                        <ul>
                            ${Array.from(card.querySelectorAll('.procedure-card-list li'))
                                .map(li => `<li>${li.textContent}</li>`)
                                .join('')}
                        </ul>
                        <p><strong>Рекомендуемый курс:</strong> 3-5 процедур с интервалом 2-4 недели</p>
                    </div>
                    <button class="modal-book-btn" data-service="${title}">Записаться на процедуру</button>
                </div>
            `;
            
            document.body.appendChild(modal);
            document.body.style.overflow = 'hidden';
            
            function closeModal() {
                modal.style.opacity = '0';
                setTimeout(() => {
                    modal.remove();
                    document.body.style.overflow = '';
                }, 300);
            }
            
            modal.querySelector('.modal-close').addEventListener('click', closeModal);
            modal.querySelector('.modal-overlay').addEventListener('click', closeModal);
            
            modal.querySelector('.modal-book-btn').addEventListener('click', function() {
                const serviceTitle = this.getAttribute('data-service');
                closeModal();
                
                setTimeout(() => {
                    const consultationBlock = document.getElementById('consultation');
                    if (consultationBlock) {
                        consultationBlock.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                        
                        setTimeout(() => {
                            const serviceInput = document.querySelector('input[name="service"], input[data-service]');
                            if (serviceInput) {
                                serviceInput.value = serviceTitle;
                                serviceInput.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                            
                            const firstInput = consultationBlock.querySelector('input[name="name"], input[name="phone"], input:not([type="hidden"])');
                            if (firstInput) {
                                firstInput.focus();
                            }
                            
                            consultationBlock.style.transition = 'box-shadow 0.5s ease';
                            consultationBlock.style.boxShadow = '0 0 0 3px rgba(74, 144, 226, 0.3)';
                            
                            setTimeout(() => {
                                consultationBlock.style.boxShadow = '';
                            }, 2000);
                            
                        }, 500);
                    } else {
                        alert(`Вы выбрали процедуру: "${serviceTitle}". Для записи заполните форму внизу страницы.`);
                    }
                }, 350);
            });
            
            setTimeout(() => {
                modal.style.opacity = '1';
            }, 10);
        });
    });
}

// ==================== 7. СЛАЙДЕР ИНТЕРЬЕРОВ ====================
function initInteriorSlider() {
    const slider = document.querySelector('.interior-slider');
    if (!slider) return;
    
    const slides = slider.querySelectorAll('.slide');
    const dots = slider.querySelectorAll('.nav-dot');
    const currentSlideSpan = slider.querySelector('.current-slide');
    const totalSlidesSpan = slider.querySelector('.total-slides');
    
    let currentIndex = 0;
    let slideInterval;
    const totalSlides = slides.length;
    
    totalSlidesSpan.textContent = totalSlides;
    
    function goToSlide(index) {
        slides.forEach(slide => {
            slide.classList.remove('active');
        });
        
        dots.forEach(dot => {
            dot.classList.remove('active');
        });
        
        slides[index].classList.add('active');
        dots[index].classList.add('active');
        
        currentSlideSpan.textContent = index + 1;
        currentIndex = index;
    }
    
    function startInterval() {
        slideInterval = setInterval(() => {
            let nextIndex = (currentIndex + 1) % totalSlides;
            goToSlide(nextIndex);
        }, 5000);
    }
    
    function resetInterval() {
        clearInterval(slideInterval);
        startInterval();
    }
    
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            goToSlide(index);
            resetInterval();
        });
    });
    
    startInterval();
    
    slider.addEventListener('mouseenter', () => {
        clearInterval(slideInterval);
    });
    
    slider.addEventListener('mouseleave', () => {
        startInterval();
    });
}

// ==================== 8. МОДАЛЬНОЕ ОКНО ДЛЯ ОТЗЫВОВ ====================
function initReviewModal() {
    if (!document.querySelector('.read-more-btn') && !document.getElementById('showAllReviews')) return;
    
    const modal = document.createElement('div');
    modal.className = 'review-modal';
    modal.innerHTML = `
        <div class="review-modal-content">
            <button class="review-modal-close">&times;</button>
            <div class="review-modal-text"></div>
        </div>
    `;
    document.body.appendChild(modal);
    
    const modalText = modal.querySelector('.review-modal-text');
    const modalClose = modal.querySelector('.review-modal-close');
    
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('read-more-btn')) {
            const fullText = e.target.getAttribute('data-full-text');
            modalText.textContent = fullText;
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    });
    
    modalClose.addEventListener('click', function() {
        modal.classList.remove('active');
        document.body.style.overflow = 'auto';
    });
    
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
    });
    
    const showAllBtn = document.getElementById('showAllReviews');
    if (showAllBtn) {
        showAllBtn.addEventListener('click', function() {
            alert('Для просмотра всех отзывов перейдите в соответствующий раздел сайта');
        });
    }
}

// ==================== 9. ПЛАВНАЯ ПРОКРУТКА К ЯКОРЯМ ====================
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            
            if (href === '#' || href === '#!') return;
            
            const targetElement = document.querySelector(href);
            if (targetElement) {
                e.preventDefault();
                
                // Рассчитываем оффсет для фиксированного header
                const headerHeight = document.querySelector('header')?.offsetHeight || 80;
                const targetPosition = targetElement.getBoundingClientRect().top + window.pageYOffset - headerHeight;
                
                window.scrollTo({
                    top: targetPosition,
                    behavior: 'smooth'
                });
                
                // Обновляем URL без перезагрузки
                history.pushState(null, null, href);
            }
        });
    });
}