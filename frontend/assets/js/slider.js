// Слайдер изображений
class Slider {
    constructor(containerSelector, options = {}) {
        this.container = document.querySelector(containerSelector);
        if (!this.container) return;
        
        this.slider = this.container.querySelector('.slider');
        this.slides = this.slider?.querySelectorAll('.slide') || [];
        this.prevBtn = this.container.querySelector('.slider-btn.prev');
        this.nextBtn = this.container.querySelector('.slider-btn.next');
        
        this.currentIndex = 0;
        this.interval = options.interval || 3000;
        this.autoPlay = options.autoPlay !== false;
        this.intervalId = null;
        
        this.init();
    }
    
    init() {
        if (this.slides.length === 0) return;
        
        // Инициализация кнопок
        if (this.prevBtn) {
            this.prevBtn.addEventListener('click', () => this.prev());
        }
        
        if (this.nextBtn) {
            this.nextBtn.addEventListener('click', () => this.next());
        }
        
        // Запуск автопрокрутки
        if (this.autoPlay) {
            this.startAutoPlay();
        }
        
        // Пауза при наведении
        this.container.addEventListener('mouseenter', () => {
            if (this.intervalId) {
                clearInterval(this.intervalId);
                this.intervalId = null;
            }
        });
        
        this.container.addEventListener('mouseleave', () => {
            if (this.autoPlay && !this.intervalId) {
                this.startAutoPlay();
            }
        });
        
        // Свайпы для мобильных устройств
        this.setupTouchEvents();
    }
    
    startAutoPlay() {
        if (this.intervalId) clearInterval(this.intervalId);
        
        this.intervalId = setInterval(() => {
            this.next();
        }, this.interval);
    }
    
    prev() {
        this.currentIndex = (this.currentIndex - 1 + this.slides.length) % this.slides.length;
        this.updateSlider();
        this.resetAutoPlay();
    }
    
    next() {
        this.currentIndex = (this.currentIndex + 1) % this.slides.length;
        this.updateSlider();
        this.resetAutoPlay();
    }
    
    goTo(index) {
        if (index >= 0 && index < this.slides.length) {
            this.currentIndex = index;
            this.updateSlider();
            this.resetAutoPlay();
        }
    }
    
    updateSlider() {
        // Обновление позиции слайдера
        if (this.slider) {
            this.slider.style.transform = `translateX(-${this.currentIndex * 100}%)`;
        }
        
        // Обновление активного класса
        this.slides.forEach((slide, index) => {
            slide.classList.toggle('active', index === this.currentIndex);
        });
    }
    
    resetAutoPlay() {
        if (this.autoPlay) {
            this.startAutoPlay();
        }
    }
    
    setupTouchEvents() {
        let touchStartX = 0;
        let touchEndX = 0;
        
        this.container.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        });
        
        this.container.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            this.handleSwipe(touchStartX, touchEndX);
        });
    }
    
    handleSwipe(startX, endX) {
        const threshold = 50; // Минимальная дистанция свайпа
        
        if (startX - endX > threshold) {
            // Свайп влево - следующий слайд
            this.next();
        } else if (endX - startX > threshold) {
            // Свайп вправо - предыдущий слайд
            this.prev();
        }
    }
}

// Инициализация слайдера при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    const sliderContainer = document.querySelector('.slider-container');
    if (sliderContainer) {
        window.slider = new Slider('.slider-container', {
            interval: 3000,
            autoPlay: true
        });
    }
});