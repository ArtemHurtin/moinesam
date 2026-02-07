// Сервис для работы с аутентификацией
class AuthService {
    // Вход в систему
    static async login(login, password) {
        try {
            // Используем глобальную переменную API_BASE_URL из utils.js
            const apiUrl = window.API_BASE_URL || '/api';
            
            const response = await fetch(`${apiUrl}/auth.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'login',
                    login: login,
                    password: password
                })
            });
            
            if (!response.ok) {
                throw new Error(`Ошибка сервера: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Ошибка авторизации');
            }
            
            // Сохраняем данные пользователя
            localStorage.setItem('user', JSON.stringify(data.user));
            localStorage.setItem('token', data.token || 'session_token');
            
            // Обновляем навигацию
            if (typeof updateNavigation === 'function') {
                updateNavigation();
            }
            
            // Перенаправление
            if (data.user.is_admin) {
                window.location.href = 'admin.html';
            } else {
                window.location.href = 'dashboard.html';
            }
            
            return true;
        } catch (error) {
            console.error('Auth error:', error);
            throw new Error(error.message || 'Ошибка соединения с сервером');
        }
    }

    // Регистрация
    static async register(userData) {
        try {
            const apiUrl = window.API_BASE_URL || '/api';
            
            const response = await fetch(`${apiUrl}/auth.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'register',
                    ...userData
                })
            });
            
            if (!response.ok) {
                throw new Error(`Ошибка сервера: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Ошибка регистрации');
            }
            
            return data;
        } catch (error) {
            console.error('Registration error:', error);
            throw error;
        }
    }

    // Выход (теперь используем глобальную функцию logout из utils.js)
    static logout() {
        // Вызываем глобальную функцию logout
        if (typeof window.logout === 'function') {
            window.logout();
        } else {
            // Fallback
            localStorage.removeItem('user');
            localStorage.removeItem('token');
            window.location.href = 'index.html';
        }
    }

    // Проверка авторизации
    static isAuthenticated() {
        return window.isAuthenticated ? window.isAuthenticated() : false;
    }

    // Проверка администратора
    static isAdmin() {
        return window.isAdmin ? window.isAdmin() : false;
    }

    // Получение текущего пользователя
    static getCurrentUser() {
        return window.getCurrentUser ? window.getCurrentUser() : null;
    }

    // Получение токена
    static getToken() {
        return localStorage.getItem('token');
    }
}

// Экспорт класса
window.AuthService = AuthService;