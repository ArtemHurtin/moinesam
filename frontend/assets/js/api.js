// Базовый сервис для API запросов
class ApiService {
    // Базовый запрос
    static async request(endpoint, method = 'GET', data = null) {
        const url = `${API_BASE_URL}/${endpoint}`;
        const token = AuthService.getToken();
        
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                ...(token && { 'Authorization': `Bearer ${token}` })
            },
            credentials: 'include'
        };
        
        if (data) {
            options.body = JSON.stringify(data);
        }
        
        try {
            const response = await fetch(url, options);
            const result = await response.json();
            
            if (!response.ok) {
                // Если 401 - разлогиниваем
                if (response.status === 401) {
                    AuthService.logout();
                }
                throw new Error(result.message || `Ошибка ${response.status}`);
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
        return this.request(`admin/orders.php${query ? '?' + query : ''}`, 'GET');
    }

    // Обновление статуса заявки
    static async updateOrderStatus(orderId, status, reason = '') {
        return this.request('admin/orders.php', 'PUT', {
            order_id: orderId,
            status: status,
            cancellation_reason: reason
        });
    }

    // Получение статистики (админ)
    static async getStats() {
        return this.request('admin/stats.php', 'GET');
    }
}

// Экспорт класса
window.ApiService = ApiService;