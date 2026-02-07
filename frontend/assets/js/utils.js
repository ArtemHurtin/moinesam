/// Вспомогательные функции
const API_BASE_URL = '/api';

// Загрузка компонентов
function loadComponent(elementId, componentPath) {
    if (!elementId || !componentPath) {
        console.error('loadComponent: Не указаны параметры elementId или componentPath');
        return;
    }
    
    fetch(componentPath)
        .then(response => {
            if (!response.ok) {
                throw new Error(`Компонент ${componentPath} не найден (${response.status})`);
            }
            return response.text();
        })
        .then(html => {
            const element = document.getElementById(elementId);
            if (element) {
                element.innerHTML = html;
                // Выполняем скрипты внутри загруженного компонента
                executeScripts(element);
            } else {
                console.error(`Элемент с id "${elementId}" не найден`);
            }
        })
        .catch(error => {
            console.error('Ошибка загрузки компонента:', error.message);
            // Показываем fallback для навигации
            if (elementId === 'header') {
                document.getElementById(elementId).innerHTML = `
                    <header>
                        <nav>
                            <a href="index.html" class="logo">Мой Не Сам</a>
                            <div class="nav-links">
                                <a href="index.html">Главная</a>
                                <a href="login.html">Вход</a>
                                <a href="register.html">Регистрация</a>
                            </div>
                        </nav>
                    </header>
                `;
            }
        });
}

// Выполнение скриптов внутри компонента
function executeScripts(element) {
    const scripts = element.querySelectorAll('script');
    scripts.forEach(oldScript => {
        const newScript = document.createElement('script');
        
        // Копируем атрибуты
        Array.from(oldScript.attributes).forEach(attr => {
            newScript.setAttribute(attr.name, attr.value);
        });
        
        // Копируем содержимое
        if (oldScript.src) {
            newScript.src = oldScript.src;
        } else {
            newScript.textContent = oldScript.textContent;
        }
        
        // Заменяем старый скрипт новым
        oldScript.parentNode.replaceChild(newScript, oldScript);
    });
}

// Форматирование даты
function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

// Форматирование времени
function formatTime(timeString) {
    if (!timeString) return '';
    return timeString.substring(0, 5);
}

// Форматирование телефона
function formatPhone(input) {
    if (!input) return;
    let value = input.value.replace(/\D/g, '');
    
    if (value.length > 0) {
        if (value.startsWith('7') || value.startsWith('8')) {
            value = '+7(' + value.substring(1, 4) + ')-' + 
                    value.substring(4, 7) + '-' + 
                    value.substring(7, 9) + '-' + 
                    value.substring(9, 11);
        }
    }
    
    input.value = value.substring(0, 18);
}

// Показать/скрыть уведомление
function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    // Стили для уведомления
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'success' ? '#d4edda' : type === 'error' ? '#f8d7da' : '#d1ecf1'};
        color: ${type === 'success' ? '#155724' : type === 'error' ? '#721c24' : '#0c5460'};
        padding: 1rem;
        border-radius: 4px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        z-index: 10000;
        max-width: 400px;
    `;
    
    document.body.appendChild(notification);
    
    // Автоматическое скрытие
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, duration);
    
    return notification;
}

// Проверка авторизации и перенаправление
function checkAuth() {
    try {
        const user = localStorage.getItem('user');
        const currentPath = window.location.pathname;
        const currentPage = currentPath.split('/').pop();
        
        const authPages = ['login.html', 'register.html'];
        const protectedPages = ['dashboard.html', 'create-order.html', 'admin.html'];
        
        const isAuthPage = authPages.includes(currentPage);
        const isProtectedPage = protectedPages.includes(currentPage);
        
        // Если неавторизован и пытается зайти на защищенную страницу
        if (!user && isProtectedPage) {
            window.location.href = 'login.html';
            return false;
        }
        
        // Если авторизован и пытается зайти на страницу входа/регистрации
        if (user && isAuthPage) {
            const userData = JSON.parse(user);
            if (userData.is_admin) {
                window.location.href = 'admin.html';
            } else {
                window.location.href = 'dashboard.html';
            }
            return false;
        }
        
        return true;
    } catch (error) {
        console.error('Ошибка при проверке авторизации:', error);
        return false;
    }
}

// Проверка, авторизован ли пользователь
function isAuthenticated() {
    try {
        const user = localStorage.getItem('user');
        const token = localStorage.getItem('token');
        return !!(user && token);
    } catch {
        return false;
    }
}

// Проверка администратора
function isAdmin() {
    try {
        const user = localStorage.getItem('user');
        if (!user) return false;
        const userData = JSON.parse(user);
        return userData.is_admin === true;
    } catch {
        return false;
    }
}

// Получение текущего пользователя
function getCurrentUser() {
    try {
        const userStr = localStorage.getItem('user');
        return userStr ? JSON.parse(userStr) : null;
    } catch {
        return null;
    }
}

// Проверка и обновление навигации
function updateNavigation() {
    const navContainer = document.querySelector('.nav-links');
    if (!navContainer) return;
    
    const user = getCurrentUser();
    
    if (user) {
        if (user.is_admin) {
            navContainer.innerHTML = `
                <a href="index.html">Главная</a>
                <a href="admin.html">Админ-панель</a>
                <a href="#" onclick="logout()">Выход</a>
            `;
        } else {
            navContainer.innerHTML = `
                <a href="index.html">Главная</a>
                <a href="dashboard.html">Личный кабинет</a>
                <a href="create-order.html">Новая заявка</a>
                <a href="#" onclick="logout()">Выход</a>
            `;
        }
    } else {
        navContainer.innerHTML = `
            <a href="index.html">Главная</a>
            <a href="login.html">Вход</a>
            <a href="register.html">Регистрация</a>
        `;
    }
}

// Выход из системы
function logout() {
    localStorage.removeItem('user');
    localStorage.removeItem('token');
    window.location.href = 'index.html';
}

// Инициализация приложения
function initApp() {
    // Проверка авторизации
    checkAuth();
    
    // Обновление навигации, если компоненты загружены
    setTimeout(updateNavigation, 100);
    
    // Добавляем обработчик для кнопок выхода
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-logout]')) {
            e.preventDefault();
            logout();
        }
    });
}

// Экспорт функций в глобальную область видимости
window.API_BASE_URL = API_BASE_URL;
window.loadComponent = loadComponent;
window.formatDate = formatDate;
window.formatTime = formatTime;
window.formatPhone = formatPhone;
window.showNotification = showNotification;
window.checkAuth = checkAuth;
window.isAuthenticated = isAuthenticated;
window.isAdmin = isAdmin;
window.getCurrentUser = getCurrentUser;
window.updateNavigation = updateNavigation;
window.logout = logout;
window.initApp = initApp;

// Автоматическая инициализация при загрузке
document.addEventListener('DOMContentLoaded', initApp);