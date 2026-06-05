// js/calculator.js
document.addEventListener('DOMContentLoaded', () => {
    loadMasters();
    loadStyles();
    loadBodyParts();
    
    document.getElementById('calculatorForm')?.addEventListener('submit', calculatePrice);
});

async function loadMasters() {
    const response = await fetch('http://localhost/tattoo-studio/api/masters.php');
    const result = await response.json();
    
    const select = document.getElementById('master');
    if (result.success && result.data) {
        select.innerHTML = '<option value="">Выберите мастера</option>' + 
            result.data.map(m => `<option value="${m.id}" data-rate="${m.hourly_rate}">${m.full_name} - ${m.hourly_rate}₽/час</option>`).join('');
    }
}

async function loadStyles() {
    const response = await fetch('http://localhost/tattoo-studio/api/styles.php');
    const result = await response.json();
    
    const select = document.getElementById('style');
    if (result.success && result.data) {
        select.innerHTML = '<option value="">Выберите стиль</option>' + 
            result.data.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
    }
}

async function loadBodyParts() {
    const response = await fetch('http://localhost/tattoo-studio/api/body-parts.php');
    const result = await response.json();
    
    const select = document.getElementById('bodyPart');
    if (result.success && result.data) {
        select.innerHTML = '<option value="">Выберите часть тела</option>' + 
            result.data.map(b => `<option value="${b.id}" data-factor="${b.complexity_factor}">${b.name}</option>`).join('');
    }
}

async function calculatePrice(e) {
    e.preventDefault();
    
    const data = {
        master_id: document.getElementById('master').value,
        style_id: document.getElementById('style').value,
        body_part_id: document.getElementById('bodyPart').value,
        size_sq_cm: parseInt(document.getElementById('size').value) || 0,
        complexity_level: document.getElementById('complexity').value
    };
    
    if (!data.master_id || !data.style_id || !data.body_part_id) {
        alert('Пожалуйста, заполните все поля');
        return;
    }
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/calculate.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (result.success) {
            displayResult(result);
            
            // Сохраняем для страницы записи
            localStorage.setItem('bookingData', JSON.stringify({
                master_id: data.master_id,
                style_id: data.style_id,
                body_part_id: data.body_part_id,
                size_sq_cm: data.size_sq_cm,
                complexity_level: data.complexity_level,
                estimated_price: result.estimated_price
            }));
        } else {
            alert('Ошибка при расчете');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Произошла ошибка при расчете');
    }
}

function displayResult(result) {
    const resultCard = document.getElementById('resultCard');
    const resultDiv = document.getElementById('result');
    
    resultDiv.innerHTML = `
        <div style="margin-top: 1rem; padding: 1rem; background: var(--bg-secondary); border-radius: 16px;">
            <p><strong>💰 Примерная стоимость:</strong> ${result.estimated_price.toLocaleString()} ₽</p>
            <p><strong>💎 Депозит для бронирования:</strong> ${result.deposit_amount.toLocaleString()} ₽</p>
            <p><strong>⏱ Примерное время работы:</strong> ${result.hours} часов</p>
            <hr style="margin: 1rem 0; border-color: var(--border-color);">
            <p style="font-size: 0.85rem; color: var(--text-muted);">
                * Итоговая стоимость может быть скорректирована мастером после консультации
            </p>
        </div>
    `;
    
    resultCard.style.display = 'block';
    resultCard.scrollIntoView({ behavior: 'smooth' });
}

function proceedToBooking() {
    window.location.href = 'booking.html';
}