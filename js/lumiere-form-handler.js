// js/lumiere-form-handler.js - Обработчик ВСЕХ форм для Lumiere Clinic
// Подключается ОДИН раз, работает со ВСЕМИ формами на сайте

document.addEventListener('DOMContentLoaded', function() {
    console.log('🔄 Инициализация обработчика форм Lumiere Clinic...');
    
    const forms = document.querySelectorAll('form');
    console.log(`📋 Найдено ${forms.length} форм на странице`);
    
    forms.forEach(form => {
        setupLumiereForm(form);
    });
    
    console.log('✅ Обработчик форм Lumiere Clinic инициализирован');
});

function setupLumiereForm(form) {
    const formId = form.id || 'form-' + Math.random().toString(36).substr(2, 9);
    const formType = form.getAttribute('data-form-type') || 
                    (form.id.includes('consultation') ? 'consultation' : 'callback');
    
    console.log(`🔧 Настройка формы: ${formId} (тип: ${formType})`);
    
    const phoneInputs = form.querySelectorAll('input[type="tel"]');
    phoneInputs.forEach(input => {
        setupPhoneMask(input);
    });
    
    form.addEventListener('submit', async function(event) {
        event.preventDefault();
        await handleLumiereFormSubmit(this, formType);
    });
}

function setupPhoneMask(input) {
    input.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        
        if (value.startsWith('7') || value.startsWith('8')) {
            value = '7' + value.substring(1);
        } else if (value.startsWith('9') && value.length === 10) {
            value = '7' + value;
        }
        
        let formatted = '+7';
        if (value.length > 1) formatted += ' (' + value.substring(1, 4);
        if (value.length >= 4) formatted += ') ' + value.substring(4, 7);
        if (value.length >= 7) formatted += '-' + value.substring(7, 9);
        if (value.length >= 9) formatted += '-' + value.substring(9, 11);
        
        this.value = formatted.substring(0, 18);
    });
}

async function handleLumiereFormSubmit(form, formType) {
    const submitButton = form.querySelector('button[type="submit"]');
    
    if (!submitButton) {
        console.error('❌ Не найдена кнопка отправки в форме');
        return;
    }
    
    const originalText = submitButton.textContent;
    const originalColor = window.getComputedStyle(submitButton).backgroundColor;
    
    submitButton.disabled = true;
    submitButton.textContent = 'Отправка...';
    
    try {
        const formData = new FormData(form);
        
        if (!formData.has('form_type')) {
            formData.append('form_type', formType);
        }
        
        console.log('📤 Отправка формы Lumiere Clinic:', {
            type: formType,
            data: Object.fromEntries(formData.entries())
        });
        
        const response = await fetch('process_appointment.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ошибка: ${response.status}`);
        }
        
        const result = await response.json();
        console.log('📥 Ответ сервера:', result);
        
        if (result.success) {
            const message = formType === 'consultation' 
                ? 'Консультация заказана! Мы свяжемся с вами в ближайшее время.'
                : 'Заявка отправлена! Мы перезвоним вам в течение 15 минут.';
            
            alert('✅ ' + message);
            
            submitButton.textContent = '✓ Успешно!';
            submitButton.style.backgroundColor = '#4CAF50';
            
            setTimeout(() => {
                form.reset();
            }, 100);
            
        } else {
            throw new Error(result.message || 'Ошибка сервера');
        }
        
    } catch (error) {
        console.error('❌ Ошибка отправки формы:', error);
        alert('❌ Ошибка: ' + (error.message || 'Неизвестная ошибка. Попробуйте позже.'));
        
    } finally {
        setTimeout(() => {
            submitButton.disabled = false;
            submitButton.textContent = originalText;
            submitButton.style.backgroundColor = originalColor;
        }, 3000);
    }
}

function showFormSuccess(form, button, formType) {
    const originalColor = button.style.backgroundColor;
    
    const originalText = button.textContent;
    button.textContent = '✓ Успешно!';
    button.style.backgroundColor = '#4CAF50';

    const message = formType === 'consultation' 
        ? 'Консультация заказана! Мы свяжемся с вами в ближайшее время.'
        : 'Заявка отправлена! Мы перезвоним вам в течение 15 минут.';
    
    alert('✅ ' + message);
    
    setTimeout(() => {
        button.textContent = originalText;
        button.style.backgroundColor = originalColor || '';
    }, 3000);
}

function showFormError(form, errorText) {
    const errorMessage = `❌ Ошибка: ${errorText || 'Неизвестная ошибка. Попробуйте позже.'}`;
    alert(errorMessage);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'lumiere-error-message';
    errorDiv.textContent = errorMessage;
    errorDiv.style.cssText = `
        margin-top: 15px;
        padding: 12px 20px;
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
        border-radius: 8px;
        text-align: center;
        font-size: 14px;
    `;
    
    const button = form.querySelector('button[type="submit"]');
    if (button) {
        button.parentNode.insertBefore(errorDiv, button.nextSibling);
        
        setTimeout(() => {
            if (errorDiv.parentNode) {
                errorDiv.parentNode.removeChild(errorDiv);
            }
        }, 5000);
    }
}

window.LumiereFormHandler = {
    setupForm: setupLumiereForm,
    handleSubmit: handleLumiereFormSubmit
};