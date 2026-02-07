// Основной скрипт для инициализации приложения
document.addEventListener('DOMContentLoaded', () => {
    // Инициализация глобальных обработчиков
    initGlobalHandlers();
    
    // Обновление навигации в зависимости от авторизации
    updateNavigation();
    
    // Инициализация компонентов
    initComponents();
});

// Инициализация глобальных обработчиков
function initGlobalHandlers() {
    // Обработчик для кнопок выхода
    document.addEventListener('click', (e) => {
        if (e.target.matches('[data-logout]') || e.target.closest('[data-logout]')) {
            e.preventDefault();
            AuthService.logout();
        }
    });
    
    // Обработчик для ссылок, требующих авторизации
    document.addEventListener('click', (e) => {
        if (e.target.matches('[data-auth-required]') || e.target.closest('[data-auth-required]')) {
            if (!AuthService.isAuthenticated()) {
                e.preventDefault();
                window.location.href = 'login.html';
            }
        }
    });
    
    // Обработчик для ссылок, доступных только администраторам
    document.addEventListener('click', (e) => {
        if (e.target.matches('[data-admin-required]') || e.target.closest('[data-admin-required]')) {
            if (!AuthService.isAdmin()) {
                e.preventDefault();
                alert('Доступ разрешен только администраторам');
                window.location.href = 'index.html';
            }
        }
    });
}

// Обновление навигации
function updateNavigation() {
    const navContainer = document.querySelector('.nav-links');
    if (!navContainer) return;
    
    const user = AuthService.getCurrentUser();
    const isAuthenticated = AuthService.isAuthenticated();
    const isAdmin = AuthService.isAdmin();
    
    let navHtml = '';
    
    if (isAuthenticated) {
        if (isAdmin) {
            navHtml = `
                <a href="admin.html">Панель администратора</a>
                <a href="#" data-logout>Выход</a>
            `;
        } else {
            navHtml = `
                <a href="dashboard.html">Личный кабинет</a>
                <a href="create-order.html">Новая заявка</a>
                <a href="#" data-logout>Выход</a>
            `;
        }
    } else {
        navHtml = `
            <a href="login.html">Вход</a>
            <a href="register.html">Регистрация</a>
        `;
    }
    
    navContainer.innerHTML = navHtml;
}

// Инициализация компонентов
function initComponents() {
    // Инициализация всех слайдеров на странице
    const sliders = document.querySelectorAll('.slider-container');
    sliders.forEach((container, index) => {
        if (!container.dataset.initialized) {
            new Slider(container, {
                interval: 3000,
                autoPlay: true
            });
            container.dataset.initialized = 'true';
        }
    });
    
    // Инициализация форм с валидацией
    initForms();
    
    // Инициализация табов, если есть
    initTabs();
}

// Инициализация форм
function initForms() {
    // Автоматическая валидация форм с классом .validate-on-submit
    document.querySelectorAll('form.validate-on-submit').forEach(form => {
        form.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    isValid = false;
                    input.classList.add('invalid');
                    
                    // Создаем сообщение об ошибке, если его нет
                    if (!input.nextElementSibling?.classList.contains('error-text')) {
                        const error = document.createElement('div');
                        error.className = 'error-text';
                        error.textContent = 'Это поле обязательно для заполнения';
                        input.parentNode.insertBefore(error, input.nextSibling);
                    }
                } else {
                    input.classList.remove('invalid');
                    const error = input.nextElementSibling;
                    if (error?.classList.contains('error-text')) {
                        error.remove();
                    }
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                showNotification('Заполните все обязательные поля', 'error');
            }
        });
    });
}

// Инициализация табов
function initTabs() {
    const tabContainers = document.querySelectorAll('.tabs');
    
    tabContainers.forEach(container => {
        const tabButtons = container.querySelectorAll('.tab-button');
        const tabContents = container.querySelectorAll('.tab-content');
        
        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                const tabId = button.dataset.tab;
                
                // Обновление активных кнопок
                tabButtons.forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');
                
                // Показ активного контента
                tabContents.forEach(content => {
                    content.classList.remove('active');
                    if (content.id === tabId) {
                        content.classList.add('active');
                    }
                });
            });
        });
        
        // Активация первой вкладки по умолчанию
        if (tabButtons.length > 0) {
            tabButtons[0].click();
        }
    });
}

// Глобальные утилиты
window.App = {
    init: function() {
        updateNavigation();
        initComponents();
    },
    
    refresh: function() {
        location.reload();
    }
};