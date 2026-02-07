// Сервис для админ-функций
class AdminService {
    // Получение всех заявок с фильтрами
    static async getAllOrders(filters = {}) {
        try {
            const response = await ApiService.getAllOrders(filters);
            return response.orders || [];
        } catch (error) {
            console.error('Error fetching admin orders:', error);
            throw error;
        }
    }

    // Получение статистики
    static async getStats() {
        try {
            const response = await ApiService.getStats();
            return response.stats || {};
        } catch (error) {
            console.error('Error fetching stats:', error);
            return {
                new: 0,
                in_progress: 0,
                completed: 0,
                cancelled: 0
            };
        }
    }

    // Обновление статуса заявки
    static async updateOrderStatus(orderId, status, reason = '') {
        try {
            const response = await ApiService.updateOrderStatus(orderId, status, reason);
            return response;
        } catch (error) {
            console.error('Error updating order status:', error);
            throw error;
        }
    }

    // Отображение статистики
    static displayStats(stats) {
        document.getElementById('newCount').textContent = stats.new || 0;
        document.getElementById('inProgressCount').textContent = stats.in_progress || 0;
        document.getElementById('completedCount').textContent = stats.completed || 0;
        document.getElementById('cancelledCount').textContent = stats.cancelled || 0;
    }

    // Применение фильтров
    static getFilters() {
        return {
            status: document.getElementById('statusFilter').value,
            search: document.getElementById('searchFilter').value,
            date_from: document.getElementById('dateFrom').value,
            date_to: document.getElementById('dateTo').value
        };
    }

    // Сброс фильтров
    static resetFilters() {
        document.getElementById('statusFilter').value = '';
        document.getElementById('searchFilter').value = '';
        document.getElementById('dateFrom').value = '';
        document.getElementById('dateTo').value = '';
        this.applyFilters();
    }

    // Применение фильтров
    static async applyFilters() {
        const filters = this.getFilters();
        try {
            const orders = await this.getAllOrders(filters);
            OrdersService.displayOrdersTable(orders);
        } catch (error) {
            console.error('Error applying filters:', error);
        }
    }
}

// Загрузка данных для админ-панели
async function loadAdminData() {
    try {
        // Загрузка статистики
        const stats = await AdminService.getStats();
        AdminService.displayStats(stats);
        
        // Загрузка заявок
        const orders = await AdminService.getAllOrders();
        OrdersService.displayOrdersTable(orders);
    } catch (error) {
        console.error('Error loading admin data:', error);
        document.getElementById('ordersTable').innerHTML = 
            `<div class="error">Ошибка загрузки данных: ${error.message}</div>`;
    }
}

// Глобальные функции
function applyFilters() {
    AdminService.applyFilters();
}

function resetFilters() {
    AdminService.resetFilters();
}

// Экспорт
window.AdminService = AdminService;
window.applyFilters = applyFilters;
window.resetFilters = resetFilters;