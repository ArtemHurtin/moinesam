// Сервис для работы с аутентификацией
class AuthService {
    // Вход в систему
    static async login(login, password) {
        try {
            const response = await fetch(`${API_BASE_URL}/auth.php`, {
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
            
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Ошибка авторизации');
            }
            
            // Сохраняем данные пользователя
            localStorage.setItem('user', JSON.stringify(data.user));
            localStorage.setItem('token', data.token);
            
            // Перенаправление
            if (data.user.is_admin) {
                window.location.href = 'admin.html';
            } else {
                window.location.href = 'dashboard.html';
            }
            
            return true;
        } catch (error) {
            console.error('Auth error:', error);
            throw error;
        }
    }

    // Регистрация
    static async register(userData) {
        try {
            const response = await fetch(`${API_BASE_URL}/auth.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'register',
                    ...userData
                })
            });
            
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

    // Выход
    static logout() {
        fetch(`${API_BASE_URL}/logout.php`, {
            method: 'POST',
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            }
        }).catch(() => {}); // Игнорируем ошибки при выходе
        
        localStorage.removeItem('user');
        localStorage.removeItem('token');
        window.location.href = 'index.html';
    }

    // Проверка авторизации
    static isAuthenticated() {
        const user = localStorage.getItem('user');
        const token = localStorage.getItem('token');
        
        if (!user || !token) {
            return false;
        }
        
        // Проверка срока действия токена (простая реализация)
        try {
            const tokenData = JSON.parse(atob(token.split('.')[1]));
            if (tokenData.exp < Date.now() / 1000) {
                this.logout();
                return false;
            }
        } catch {
            return false;
        }
        
        return true;
    }

    // Проверка администратора
    static isAdmin() {
        const user = this.getCurrentUser();
        return user && user.is_admin === true;
    }

    // Получение текущего пользователя
    static getCurrentUser() {
        const userStr = localStorage.getItem('user');
        return userStr ? JSON.parse(userStr) : null;
    }

    // Получение токена
    static getToken() {
        return localStorage.getItem('token');
    }
}

// Экспорт класса
window.AuthService = AuthService;