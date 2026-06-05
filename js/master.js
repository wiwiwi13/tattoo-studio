// js/master.js - Панель мастера
let currentMasterId = null;

document.addEventListener('DOMContentLoaded', async () => {
    await checkMasterAuth();
    await loadMySchedule();
    await loadMyBookings();
    await loadMyPortfolio();
    await loadMySlots();
    setupTabs();
});

async function checkMasterAuth() {
    const token = localStorage.getItem('token');
    if (!token) {
        window.location.href = 'login.html';
        return;
    }
    
    try {
        const userData = JSON.parse(atob(token.split('.')[1]));
        if (userData.role !== 'master') {
            alert('Доступ запрещен. Требуются права мастера.');
            window.location.href = 'index.html';
            return;
        }
        currentMasterId = userData.user_id;
        document.querySelector('.logo').textContent = `✖ Привет, ${userData.name || 'Master'}`;
    } catch (error) {
        console.error('Auth error:', error);
        window.location.href = 'login.html';
    }
}

async function loadMySchedule() {
    const container = document.getElementById('scheduleCalendar');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch(`http://localhost/tattoo-studio/api/master/schedule.php?master_id=${currentMasterId}`, {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        });
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            // Группировка по датам
            const grouped = {};
            result.data.forEach(booking => {
                const date = new Date(booking.booking_datetime).toLocaleDateString();
                if (!grouped[date]) grouped[date] = [];
                grouped[date].push(booking);
            });
            
            container.innerHTML = Object.entries(grouped).map(([date, bookings]) => `
                <div class="card">
                    <h3>📅 ${date}</h3>
                    ${bookings.map(booking => `
                        <div style="padding: 0.5rem; border-left: 3px solid var(--accent-primary); margin-top: 0.5rem;">
                            <p><strong>⏰ Время:</strong> ${new Date(booking.booking_datetime).toLocaleTimeString()}</p>
                            <p><strong>👤 Клиент:</strong> ${booking.client_name}</p>
                            <p><strong>🎨 Стиль:</strong> ${booking.style_name}</p>
                            <p><strong>📍 Часть тела:</strong> ${booking.body_part_name}</p>
                            <p><strong>📏 Размер:</strong> ${booking.size_sq_cm} см²</p>
                            ${booking.reference_image_url ? `<a href="${booking.reference_image_url}" target="_blank" class="btn btn-secondary" style="margin-top: 0.5rem;">📷 Смотреть референс</a>` : ''}
                        </div>
                    `).join('')}
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="card" style="text-align: center;">Нет записей в расписании</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="card" style="text-align: center; color: var(--error);">Ошибка загрузки расписания</div>';
    }
}

async function loadMyBookings() {
    const container = document.getElementById('myBookingsList');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch(`http://localhost/tattoo-studio/api/master/bookings.php?master_id=${currentMasterId}`, {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        });
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(booking => `
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap;">
                        <div>
                            <p><strong>👤 Клиент:</strong> ${booking.client_name}</p>
                            <p><strong>📞 Телефон:</strong> ${booking.client_phone || 'Не указан'}</p>
                            <p><strong>🎨 Стиль:</strong> ${booking.style_name}</p>
                            <p><strong>📍 Часть тела:</strong> ${booking.body_part_name}</p>
                            <p><strong>📏 Размер:</strong> ${booking.size_sq_cm} см²</p>
                            <p><strong>📅 Дата:</strong> ${new Date(booking.booking_datetime).toLocaleString()}</p>
                            <p><strong>💰 Стоимость:</strong> ${booking.estimated_price.toLocaleString()} ₽</p>
                            <p><strong>📝 Пожелания:</strong> ${booking.notes || 'Нет'}</p>
                        </div>
                        <div>
                            <select onchange="updateBookingStatus(${booking.id}, this.value)" class="status-select">
                                <option value="pending" ${booking.status === 'pending' ? 'selected' : ''}>Ожидает</option>
                                <option value="confirmed" ${booking.status === 'confirmed' ? 'selected' : ''}>Подтвердить</option>
                                <option value="completed" ${booking.status === 'completed' ? 'selected' : ''}>Выполнено</option>
                                <option value="cancelled" ${booking.status === 'cancelled' ? 'selected' : ''}>Отменить</option>
                            </select>
                        </div>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="card" style="text-align: center;">Нет записей</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="card" style="text-align: center; color: var(--error);">Ошибка загрузки</div>';
    }
}

async function loadMyPortfolio() {
    const container = document.getElementById('myPortfolioGrid');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch(`http://localhost/tattoo-studio/api/portfolio.php?master_id=${currentMasterId}`);
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(item => `
                <div class="portfolio-item">
                    <div class="portfolio-image">
                        <img src="${item.image_url}" alt="${item.description}">
                    </div>
                    <div class="portfolio-info">
                        <h3>${item.description || 'Работа'}</h3>
                        <p>Стиль: ${item.style_name}</p>
                        <p>Часть тела: ${item.body_part_name}</p>
                        <button onclick="deleteWork(${item.id})" class="btn btn-secondary">🗑 Удалить</button>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="card" style="text-align: center;">У вас пока нет работ в портфолио</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="card" style="text-align: center; color: var(--error);">Ошибка загрузки</div>';
    }
}

async function loadMySlots() {
    const container = document.getElementById('slotsList');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch(`http://localhost/tattoo-studio/api/master/slots.php?master_id=${currentMasterId}`, {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        });
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(slot => `
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <p><strong>📅 Дата и время:</strong> ${new Date(slot.slot_datetime).toLocaleString()}</p>
                            <p><strong>Статус:</strong> ${slot.is_available ? '🟢 Доступен' : '🔴 Занят'}</p>
                        </div>
                        ${slot.is_available ? `<button onclick="deleteSlot(${slot.id})" class="btn btn-secondary">🗑 Удалить</button>` : ''}
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="card" style="text-align: center;">Нет настроенных слотов</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="card" style="text-align: center; color: var(--error);">Ошибка загрузки</div>';
    }
}

function setupTabs() {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.tab;
            
            document.querySelectorAll('.tab-content').forEach(content => {
                content.style.display = 'none';
            });
            document.getElementById(`${tab}Tab`).style.display = 'block';
            
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            // Обновляем данные при переключении вкладок
            if (tab === 'schedule') loadMySchedule();
            if (tab === 'bookings') loadMyBookings();
            if (tab === 'portfolio') loadMyPortfolio();
            if (tab === 'slots') loadMySlots();
        });
    });
}

window.updateBookingStatus = async (bookingId, status) => {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/master/update-booking-status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ booking_id: bookingId, status: status })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Статус обновлен');
            await loadMyBookings();
            await loadMySchedule();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при обновлении статуса');
    }
};

window.deleteWork = async (portfolioId) => {
    if (!confirm('Удалить работу из портфолио?')) return;
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/master/delete-portfolio.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ portfolio_id: portfolioId })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Работа удалена');
            await loadMyPortfolio();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при удалении');
    }
};

window.addTimeSlot = async () => {
    const slotDateTime = document.getElementById('newSlot').value;
    if (!slotDateTime) {
        alert('Выберите дату и время');
        return;
    }
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/master/add-slot.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ master_id: currentMasterId, slot_datetime: slotDateTime })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Слот добавлен');
            document.getElementById('newSlot').value = '';
            await loadMySlots();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при добавлении слота');
    }
};

window.deleteSlot = async (slotId) => {
    if (!confirm('Удалить этот слот?')) return;
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/master/delete-slot.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ slot_id: slotId })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Слот удален');
            await loadMySlots();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при удалении слота');
    }
};

window.showAddWorkModal = () => {
    const imageUrl = prompt('Введите URL изображения:');
    if (!imageUrl) return;
    
    const styleId = prompt('ID стиля (1-Реализм, 2-Графика, 3-Олдскул, 4-Минимализм):');
    const bodyPartId = prompt('ID части тела (1-Рука, 2-Нога, 3-Спина, 4-Грудь, 5-Ребро, 6-Шея):');
    const description = prompt('Описание работы:');
    
    if (imageUrl && styleId && bodyPartId) {
        addWorkToPortfolio(imageUrl, styleId, bodyPartId, description);
    }
};

async function addWorkToPortfolio(imageUrl, styleId, bodyPartId, description) {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/master/add-portfolio.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({
                master_id: currentMasterId,
                style_id: styleId,
                body_part_id: bodyPartId,
                image_url: imageUrl,
                description: description
            })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Работа добавлена в портфолио');
            await loadMyPortfolio();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при добавлении работы');
    }
}