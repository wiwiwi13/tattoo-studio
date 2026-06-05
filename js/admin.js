// js/admin.js - Панель администратора
let currentUser = null;

document.addEventListener('DOMContentLoaded', async () => {
    await checkAdminAuth();
    await loadStats();
    await loadAllBookings();
    setupTabs();
});

async function checkAdminAuth() {
    const token = localStorage.getItem('token');
    if (!token) {
        window.location.href = 'login.html';
        return;
    }
    
    try {
        const userData = JSON.parse(atob(token.split('.')[1]));
        if (userData.role !== 'admin') {
            alert('Доступ запрещен. Требуются права администратора.');
            window.location.href = 'index.html';
            return;
        }
        currentUser = userData;
        document.querySelector('.logo').textContent = `✖ Привет, ${userData.name || 'Admin'}`;
    } catch (error) {
        console.error('Auth error:', error);
        window.location.href = 'login.html';
    }
}

async function loadStats() {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/stats.php', {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        });
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('totalBookings').textContent = result.data.total_bookings || 0;
            document.getElementById('totalClients').textContent = result.data.total_clients || 0;
            document.getElementById('totalRevenue').textContent = (result.data.total_revenue || 0).toLocaleString() + ' ₽';
        }
    } catch (error) {
        console.error('Error loading stats:', error);
    }
}

async function loadAllBookings() {
    const container = document.getElementById('bookingsList');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/bookings.php', {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        });
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(booking => `
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap;">
                        <div>
                            <p><strong>Клиент:</strong> ${booking.client_name}</p>
                            <p><strong>Мастер:</strong> ${booking.master_name}</p>
                            <p><strong>Стиль:</strong> ${booking.style_name}</p>
                            <p><strong>Часть тела:</strong> ${booking.body_part_name}</p>
                            <p><strong>Размер:</strong> ${booking.size_sq_cm} см²</p>
                            <p><strong>Дата:</strong> ${new Date(booking.booking_datetime).toLocaleString()}</p>
                            <p><strong>Стоимость:</strong> ${booking.estimated_price.toLocaleString()} ₽</p>
                        </div>
                        <div>
                            <select onchange="updateBookingStatus(${booking.id}, this.value)" class="status-select">
                                <option value="pending" ${booking.status === 'pending' ? 'selected' : ''}>Ожидает</option>
                                <option value="confirmed" ${booking.status === 'confirmed' ? 'selected' : ''}>Подтверждена</option>
                                <option value="completed" ${booking.status === 'completed' ? 'selected' : ''}>Выполнена</option>
                                <option value="cancelled" ${booking.status === 'cancelled' ? 'selected' : ''}>Отменена</option>
                            </select>
                            <button onclick="deleteBooking(${booking.id})" class="btn btn-secondary" style="margin-top: 0.5rem;">🗑 Удалить</button>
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

async function loadMasters() {
    const container = document.getElementById('mastersList');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/masters.php');
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(master => `
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                        <div>
                            <h3>${master.full_name}</h3>
                            <p>${master.specialization || 'Нет специализации'}</p>
                            <p>Ставка: ${master.hourly_rate} ₽/час</p>
                        </div>
                        <div>
                            <button onclick="editMaster(${master.id})" class="btn btn-secondary">✏ Редактировать</button>
                            <button onclick="deleteMaster(${master.id})" class="btn btn-secondary" style="margin-left: 0.5rem;">🗑 Удалить</button>
                        </div>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="card" style="text-align: center;">Нет мастеров</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="card" style="text-align: center; color: var(--error);">Ошибка загрузки</div>';
    }
}

async function loadPortfolio() {
    const container = document.getElementById('portfolioList');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/portfolio.php');
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(item => `
                <div class="portfolio-item">
                    <div class="portfolio-image">
                        <img src="${item.image_url}" alt="${item.description}">
                    </div>
                    <div class="portfolio-info">
                        <h3>${item.description || 'Работа'}</h3>
                        <p>Мастер: ${item.master_name}</p>
                        <p>Стиль: ${item.style_name}</p>
                        <button onclick="deletePortfolioItem(${item.id})" class="btn btn-secondary">🗑 Удалить</button>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="card" style="text-align: center;">Нет работ в портфолио</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="card" style="text-align: center; color: var(--error);">Ошибка загрузки</div>';
    }
}

async function loadUsers() {
    const container = document.getElementById('usersList');
    container.innerHTML = '<div class="loader"></div>';
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/users.php', {
            headers: { 'Authorization': `Bearer ${localStorage.getItem('token')}` }
        });
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            container.innerHTML = result.data.map(user => `
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                        <div>
                            <h3>${user.full_name}</h3>
                            <p>Email: ${user.email}</p>
                            <p>Телефон: ${user.phone || 'Не указан'}</p>
                            <p>Роль: <span style="color: var(--accent-primary);">${user.role}</span></p>
                        </div>
                        <div>
                            <select onchange="updateUserRole(${user.id}, this.value)" class="role-select">
                                <option value="client" ${user.role === 'client' ? 'selected' : ''}>Клиент</option>
                                <option value="master" ${user.role === 'master' ? 'selected' : ''}>Мастер</option>
                                <option value="admin" ${user.role === 'admin' ? 'selected' : ''}>Админ</option>
                            </select>
                            <button onclick="deleteUser(${user.id})" class="btn btn-secondary" style="margin-top: 0.5rem;">🗑 Удалить</button>
                        </div>
                    </div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="card" style="text-align: center;">Нет пользователей</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="card" style="text-align: center; color: var(--error);">Ошибка загрузки</div>';
    }
}

function setupTabs() {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const tab = btn.dataset.tab;
            
            document.querySelectorAll('.tab-content').forEach(content => {
                content.style.display = 'none';
            });
            document.getElementById(`${tab}Tab`).style.display = 'block';
            
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            
            // Загружаем данные для активной вкладки
            if (tab === 'masters') await loadMasters();
            if (tab === 'portfolio') await loadPortfolio();
            if (tab === 'users') await loadUsers();
        });
    });
}

window.updateBookingStatus = async (bookingId, status) => {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/update-booking.php', {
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
            await loadAllBookings();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при обновлении статуса');
    }
};

window.deleteBooking = async (bookingId) => {
    if (!confirm('Удалить эту запись?')) return;
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/delete-booking.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ booking_id: bookingId })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Запись удалена');
            await loadAllBookings();
            await loadStats();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при удалении');
    }
};

window.deleteMaster = async (masterId) => {
    if (!confirm('Удалить мастера?')) return;
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/delete-master.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ master_id: masterId })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Мастер удален');
            await loadMasters();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при удалении');
    }
};

window.deletePortfolioItem = async (itemId) => {
    if (!confirm('Удалить работу из портфолио?')) return;
    
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/delete-portfolio.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ portfolio_id: itemId })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Работа удалена');
            await loadPortfolio();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при удалении');
    }
};

window.updateUserRole = async (userId, role) => {
    try {
        const response = await fetch('http://localhost/tattoo-studio/api/admin/update-user-role.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('token')}`
            },
            body: JSON.stringify({ user_id: userId, role: role })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Роль обновлена');
            await loadUsers();
        } else {
            alert('Ошибка: ' + result.error);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Ошибка при обновлении роли');
    }
};