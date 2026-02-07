// Базовый сервис для API запросов
class ApiService {
    // Базовый запрос
    static async request(endpoint, method = 'GET', data = null) {
        try {
            const apiUrl = window.API_BASE_URL || '/api';
            const url = `${apiUrl}/${endpoint}`;
            const token = AuthService.getToken();
            
            const options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    ...(token && { 'Authorization': `Bearer ${token}` })
                }
            };
            
            if (data) {
                options.body = JSON.stringify(data);
            }
            
            const response = await fetch(url, options);
            
            // Проверяем, что ответ есть
            if (!response) {
                throw new Error('Нет ответа от сервера');
            }
            
            // Проверяем статус ответа
            if (!response.ok) {
                if (response.status === 401) {
                    // Если 401 - разлогиниваем
                    AuthService.logout();
                    throw new Error('Сессия истекла. Пожалуйста, войдите снова.');
                }
                throw new Error(`Ошибка ${response.status}`);
            }
            
            const result = await response.json();
            
            // Проверяем успешность операции
            if (result && result.success === false) {
                throw new Error(result.message || 'Ошибка операции');
            }
            
            return result;
        } catch (error) {
            console.error(`API Error (${method} ${endpoint}):`, error);
            throw error;
        }
    }

    // Создание заявки
    static async createOrder(orderData) {
        return this.request('orders.php', 'POST', orderData);
    }

    // Получение заявок пользователя
    static async getUserOrders() {
        return this.request('orders.php', 'GET');
    }

    // Получение всех заявок (админ)
    static async getAllOrders(filters = {}) {
        const query = new URLSearchParams(filters).toString();
        return this.request(`admin.php${query ? '?' + query : ''}`, 'GET');
    }

    // Обновление статуса заявки
    static async updateOrderStatus(orderId, status, reason = '') {
        return this.request('admin.php', 'PUT', {
            order_id: orderId,
            status: status,
            cancellation_reason: reason
        });
    }

    // Получение статистики (админ)
    static async getStats() {
        return this.request('admin.php?action=stats', 'GET');
    }
}

// Экспорт класса
window.ApiService = ApiService;