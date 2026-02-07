// Вспомогательные функции
const API_BASE_URL = '/api';  // Базовый URL API

// Загрузка компонентов
function loadComponent(elementId, componentPath) {
    fetch(componentPath)
        .then(response => {
            if (!response.ok) throw new Error('Компонент не найден');
            return response.text();
        })
        .then(html => {
            document.getElementById(elementId).innerHTML = html;
        })
        .catch(error => {
            console.error('Ошибка загрузки компонента:', error);
        });
}

// Форматирование даты
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ru-RU', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

// Форматирование времени
function formatTime(timeString) {
    return timeString.substring(0, 5);
}

// Форматирование телефона
function formatPhone(input) {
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
}

// Проверка авторизации
function checkAuth() {
    const user = localStorage.getItem('user');
    const currentPath = window.location.pathname;
    const authPages = ['login.html', 'register.html'];
    const protectedPages = ['dashboard.html', 'create-order.html', 'admin.html'];
    
    const isAuthPage = authPages.some(page => currentPath.includes(page));
    const isProtectedPage = protectedPages.some(page => currentPath.includes(page));
    
    if (!user && isProtectedPage) {
        window.location.href = 'login.html';
    } else if (user && isAuthPage) {
        window.location.href = 'dashboard.html';
    }
}

// Экспорт функций
window.loadComponent = loadComponent;
window.formatDate = formatDate;
window.formatTime = formatTime;
window.formatPhone = formatPhone;
window.showNotification = showNotification;
window.checkAuth = checkAuth;