// js/booking.js
let selectedPrice = 0;
let selectedDeposit = 0;

document.addEventListener('DOMContentLoaded', async () => {
    await loadMasters();
    await loadStyles();
    await loadBodyParts();
    checkAuth();
    setupEventListeners();
    
    // Восстанавливаем данные из калькулятора
    const savedData = localStorage.getItem('bookingData');
    if (savedData) {
        const data = JSON.parse(savedData);
        if (data.master_id) document.getElementById('bookingMaster').value = data.master_id;
        if (data.style_id) document.getElementById('bookingStyle').value = data.style_id;
        if (data.body_part_id) document.getElementById('bookingBodyPart').value = data.body_part_id;
        if (data.size_sq_cm) document.getElementById('bookingSize').value = data.size_sq_cm;
        if (data.complexity_level) document.getElementById('complexityLevel').value = data.complexity_level;
        updatePricePreview();
    }
});

async function loadMasters() {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/masters.php');
        const result = await response.json();
        
        const select = document.getElementById('bookingMaster');
        if (result.success && result.data) {
            select.innerHTML = '<option value="">Выберите мастера</option>' + 
                result.data.map(m => `<option value="${m.id}">${m.full_name} - ${m.hourly_rate}₽/час</option>`).join('');
        }
    } catch(e) {
        console.error('Error loading masters:', e);
    }
}

async function loadStyles() {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/styles.php');
        const result = await response.json();
        
        const select = document.getElementById('bookingStyle');
        if (result.success && result.data) {
            select.innerHTML = '<option value="">Выберите стиль</option>' + 
                result.data.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
        }
    } catch(e) {
        console.error('Error loading styles:', e);
    }
}

async function loadBodyParts() {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/body-parts.php');
        const result = await response.json();
        
        const select = document.getElementById('bookingBodyPart');
        if (result.success && result.data) {
            select.innerHTML = '<option value="">Выберите часть тела</option>' + 
                result.data.map(b => `<option value="${b.id}">${b.name}</option>`).join('');
        }
    } catch(e) {
        console.error('Error loading body parts:', e);
    }
}

function checkAuth() {
    const token = localStorage.getItem('token');
    const warning = document.getElementById('authWarning');
    const form = document.getElementById('bookingForm');
    
    if (!token && warning) {
        warning.style.display = 'block';
        if (form) {
            form.style.opacity = '0.5';
            form.style.pointerEvents = 'none';
        }
    } else if (warning) {
        warning.style.display = 'none';
        if (form) {
            form.style.opacity = '1';
            form.style.pointerEvents = 'auto';
        }
    }
}

function setupEventListeners() {
    const inputs = ['bookingMaster', 'bookingStyle', 'bookingBodyPart', 'bookingSize', 'complexityLevel'];
    inputs.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', updatePricePreview);
            el.addEventListener('input', updatePricePreview);
        }
    });
    
    const form = document.getElementById('bookingForm');
    if (form) {
        form.addEventListener('submit', submitBooking);
    }
}

async function updatePricePreview() {
    const masterId = document.getElementById('bookingMaster')?.value;
    const styleId = document.getElementById('bookingStyle')?.value;
    const bodyPartId = document.getElementById('bookingBodyPart')?.value;
    const size = parseInt(document.getElementById('bookingSize')?.value) || 0;
    const complexity = document.getElementById('complexityLevel')?.value;
    
    if (!masterId || !styleId || !bodyPartId || !complexity) return;
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/calculate.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                master_id: masterId, 
                style_id: styleId, 
                body_part_id: bodyPartId, 
                size_sq_cm: size, 
                complexity_level: complexity 
            })
        });
        
        const result = await response.json();
        if (result.success) {
            selectedPrice = result.estimated_price;
            selectedDeposit = result.deposit_amount;
            
            const preview = document.getElementById('pricePreview');
            if (preview) {
                preview.style.display = 'block';
                document.getElementById('previewPrice').textContent = selectedPrice.toLocaleString();
                document.getElementById('previewDeposit').textContent = selectedDeposit.toLocaleString();
            }
        }
    } catch (error) {
        console.error('Error calculating price:', error);
    }
}

async function submitBooking(e) {
    e.preventDefault();
    
    const token = localStorage.getItem('token');
    if (!token) {
        alert('Пожалуйста, войдите в систему');
        window.location.href = 'login.html';
        return;
    }
    
    // Собираем данные из формы
    const bookingData = {
        master_id: document.getElementById('bookingMaster').value,
        style_id: document.getElementById('bookingStyle').value,
        body_part_id: document.getElementById('bookingBodyPart').value,
        size_sq_cm: parseInt(document.getElementById('bookingSize').value) || 0,
        complexity_level: document.getElementById('complexityLevel').value,
        reference_image_url: document.getElementById('bookingReference').value || '',
        booking_datetime: document.getElementById('bookingDate').value,
        notes: document.getElementById('bookingNotes').value || ''
    };
    
    // Проверяем обязательные поля
    if (!bookingData.master_id) {
        alert('Пожалуйста, выберите мастера');
        return;
    }
    
    if (!bookingData.booking_datetime) {
        alert('Пожалуйста, выберите дату и время');
        return;
    }
    
    if (!bookingData.style_id) {
        alert('Пожалуйста, выберите стиль');
        return;
    }
    
    if (!bookingData.body_part_id) {
        alert('Пожалуйста, выберите часть тела');
        return;
    }
    
    console.log('Sending booking data:', bookingData);
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/bookings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify(bookingData)
        });
        
        const result = await response.json();
        console.log('Booking response:', result);
        
        if (result.success) {
            alert(`Запись создана! Депозит: ${result.deposit_amount}₽`);
            // Очищаем сохранённые данные
            localStorage.removeItem('bookingData');
            localStorage.removeItem('bookingPrefill');
            window.location.href = 'profile.html';
        } else {
            alert('Ошибка: ' + (result.error || 'Не удалось создать запись'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Произошла ошибка при создании записи');
    }
}