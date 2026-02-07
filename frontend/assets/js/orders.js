// Сервис для работы с заявками
class OrdersService {
    // Получение заявок пользователя
    static async getUserOrders() {
        try {
            const response = await ApiService.getUserOrders();
            return response.orders || [];
        } catch (error) {
            console.error('Error fetching orders:', error);
            throw error;
        }
    }

    // Отображение заявок
    static displayOrders(orders, containerId = 'ordersContainer') {
        const container = document.getElementById(containerId);
        
        if (!orders || orders.length === 0) {
            container.innerHTML = '<p class="empty">У вас пока нет заявок</p>';
            return;
        }
        
        const ordersHtml = orders.map(order => this.createOrderCard(order)).join('');
        container.innerHTML = `
            <div class="orders-grid">
                ${ordersHtml}
            </div>
        `;
    }

    // Создание карточки заявки
    static createOrderCard(order) {
        const serviceTypes = {
            'general': 'Общий клининг',
            'deep': 'Генеральная уборка',
            'post_construction': 'Послестроительная уборка',
            'carpet_cleaning': 'Химчистка ковров и мебели',
            'other': 'Иная услуга'
        };
        
        const statuses = {
            'new': 'Новая',
            'in_progress': 'В работе',
            'completed': 'Выполнена',
            'cancelled': 'Отменена'
        };
        
        const serviceName = serviceTypes[order.service_type] || order.service_type;
        const statusName = statuses[order.status] || order.status;
        
        return `
            <div class="order-card">
                <div class="order-header">
                    <span class="order-id">Заявка #${order.id}</span>
                    <span class="status-badge ${order.status}">${statusName}</span>
                </div>
                
                <div class="order-details">
                    <p><strong>Услуга:</strong> ${serviceName}</p>
                    ${order.service_type === 'other' && order.other_service_description ? 
                      `<p><strong>Описание:</strong> ${order.other_service_description}</p>` : ''}
                    <p><strong>Дата:</strong> ${formatDate(order.service_date)}</p>
                    <p><strong>Время:</strong> ${formatTime(order.service_time)}</p>
                    <p><strong>Адрес:</strong> ${order.address}</p>
                    <p><strong>Оплата:</strong> ${order.payment_type === 'cash' ? 'Наличные' : 'Карта'}</p>
                    
                    ${order.status === 'cancelled' && order.cancellation_reason ? 
                      `<p><strong>Причина отмены:</strong> ${order.cancellation_reason}</p>` : ''}
                </div>
                
                <div class="order-footer">
                    Создана: ${formatDate(order.created_at)} ${formatTime(order.created_at)}
                </div>
            </div>
        `;
    }

    // Отображение заявок в таблице (для админки)
    static displayOrdersTable(orders, containerId = 'ordersTable') {
        const container = document.getElementById(containerId);
        
        if (!orders || orders.length === 0) {
            container.innerHTML = '<p class="empty">Заявки не найдены</p>';
            return;
        }
        
        const tableHtml = `
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ФИО</th>
                        <th>Телефон</th>
                        <th>Адрес</th>
                        <th>Услуга</th>
                        <th>Дата/Время</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    ${orders.map(order => this.createTableRow(order)).join('')}
                </tbody>
            </table>
        `;
        
        container.innerHTML = tableHtml;
    }

    // Создание строки таблицы
    static createTableRow(order) {
        const serviceTypes = {
            'general': 'Общий клининг',
            'deep': 'Генеральная',
            'post_construction': 'Послестроительная',
            'carpet_cleaning': 'Химчистка',
            'other': 'Иная'
        };
        
        const serviceName = serviceTypes[order.service_type] || order.service_type;
        const shortServiceName = order.service_type === 'other' && order.other_service_description ?
            'Иная: ' + order.other_service_description.substring(0, 30) + '...' : serviceName;
        
        return `
            <tr>
                <td>${order.id}</td>
                <td>${order.full_name || ''}</td>
                <td>${order.contact_phone || order.user_phone || ''}</td>
                <td>${order.address.substring(0, 30)}${order.address.length > 30 ? '...' : ''}</td>
                <td>${shortServiceName}</td>
                <td>${formatDate(order.service_date)}<br>${formatTime(order.service_time)}</td>
                <td><span class="status-badge ${order.status}">${this.getStatusText(order.status)}</span></td>
                <td>
                    <button class="action-btn" onclick="openStatusModal(${order.id}, '${order.status}')">
                        Изменить
                    </button>
                </td>
            </tr>
        `;
    }

    // Получение текста статуса
    static getStatusText(status) {
        const statuses = {
            'new': 'Новая',
            'in_progress': 'В работе',
            'completed': 'Выполнена',
            'cancelled': 'Отменена'
        };
        return statuses[status] || status;
    }
}

// Глобальные функции для работы с модальными окнами
function openStatusModal(orderId, currentStatus) {
    document.getElementById('modalOrderId').textContent = orderId;
    document.getElementById('modalOrderIdInput').value = orderId;
    document.getElementById('newStatus').value = currentStatus;
    document.getElementById('cancellationReason').value = '';
    
    // Показать/скрыть поле причины в зависимости от текущего статуса
    const reasonField = document.getElementById('reasonField');
    reasonField.style.display = currentStatus === 'cancelled' ? 'block' : 'none';
    
    document.getElementById('statusModal').style.display = 'block';
}

// Экспорт
window.OrdersService = OrdersService;
window.openStatusModal = openStatusModal;