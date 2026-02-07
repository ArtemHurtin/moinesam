// Валидация форм
const ValidationService = {
    // Валидация логина
    validateLogin(login) {
        if (!login || login.length < 3) {
            return 'Логин должен содержать минимум 3 символа';
        }
        if (login.length > 50) {
            return 'Логин не должен превышать 50 символов';
        }
        return null;
    },

    // Валидация пароля
    validatePassword(password) {
        if (!password || password.length < 8) {
            return 'Пароль должен содержать минимум 8 символов';
        }
        if (password.length > 100) {
            return 'Пароль не должен превышать 100 символов';
        }
        return null;
    },

    // Валидация ФИО
    validateFullName(fullName) {
        if (!fullName || fullName.trim().length < 2) {
            return 'ФИО должно содержать минимум 2 символа';
        }
        if (!/^[А-Яа-яЁё\s]+$/u.test(fullName)) {
            return 'ФИО должно содержать только кириллицу и пробелы';
        }
        return null;
    },

    // Валидация телефона
    validatePhone(phone) {
        const phoneRegex = /^\+7\(\d{3}\)-\d{3}-\d{2}-\d{2}$/;
        if (!phoneRegex.test(phone)) {
            return 'Телефон должен быть в формате +7(XXX)-XXX-XX-XX';
        }
        return null;
    },

    // Валидация email
    validateEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            return 'Введите корректный email адрес';
        }
        return null;
    },

    // Валидация всей формы регистрации
    validateRegistration(data) {
        const errors = {};
        
        errors.login = this.validateLogin(data.login);
        errors.password = this.validatePassword(data.password);
        errors.confirm_password = data.password !== data.confirm_password ? 
            'Пароли не совпадают' : null;
        errors.full_name = this.validateFullName(data.full_name);
        errors.phone = this.validatePhone(data.phone);
        errors.email = this.validateEmail(data.email);
        
        // Очистка пустых ошибок
        Object.keys(errors).forEach(key => {
            if (!errors[key]) delete errors[key];
        });
        
        return Object.keys(errors).length === 0 ? null : errors;
    },

    // Валидация заявки
    validateOrder(data) {
        const errors = {};
        
        if (!data.address || data.address.trim().length < 5) {
            errors.address = 'Адрес должен содержать минимум 5 символов';
        }
        
        if (!data.contact_phone) {
            errors.phone = 'Укажите контактный телефон';
        } else {
            const phoneError = this.validatePhone(data.contact_phone);
            if (phoneError) errors.phone = phoneError;
        }
        
        if (!data.service_type) {
            errors.service_type = 'Выберите тип услуги';
        } else if (data.service_type === 'other' && (!data.other_service || data.other_service.trim().length < 10)) {
            errors.other_service = 'Опишите иную услугу (минимум 10 символов)';
        }
        
        if (!data.service_date) {
            errors.service_date = 'Укажите дату';
        } else if (new Date(data.service_date) < new Date().setHours(0,0,0,0)) {
            errors.service_date = 'Дата не может быть в прошлом';
        }
        
        if (!data.service_time) {
            errors.service_time = 'Укажите время';
        }
        
        if (!data.payment_type) {
            errors.payment_type = 'Выберите тип оплаты';
        }
        
        // Отображение ошибок
        this.displayErrors(errors);
        
        return Object.keys(errors).length === 0;
    },

    // Отображение ошибок
    displayErrors(errors) {
        // Скрыть все предыдущие ошибки
        document.querySelectorAll('.error-text').forEach(el => {
            el.textContent = '';
        });
        
        // Показать новые ошибки
        Object.keys(errors).forEach(field => {
            const errorElement = document.getElementById(`${field}Error`);
            if (errorElement) {
                errorElement.textContent = errors[field];
            }
        });
    }
};

// Глобальные функции для реальной валидации
function validateRegistration(data) {
    const errors = ValidationService.validateRegistration(data);
    if (errors) {
        ValidationService.displayErrors(errors);
        return false;
    }
    return true;
}

function validateOrder(data) {
    return ValidationService.validateOrder(data);
}

// Валидация в реальном времени
function validatePasswordLive(input) {
    const error = ValidationService.validatePassword(input.value);
    const errorElement = document.getElementById('passwordError');
    if (errorElement) {
        errorElement.textContent = error || '';
    }
}

function validateConfirmPassword(input) {
    const password = document.getElementById('reg_password').value;
    const errorElement = document.getElementById('confirmError');
    if (errorElement) {
        errorElement.textContent = password !== input.value ? 'Пароли не совпадают' : '';
    }
}

// Экспорт
window.ValidationService = ValidationService;
window.validateRegistration = validateRegistration;
window.validateOrder = validateOrder;
window.validatePasswordLive = validatePasswordLive;
window.validateConfirmPassword = validateConfirmPassword;