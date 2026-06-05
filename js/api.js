// js/api.js
const API_URL = 'http://localhost/tattoo-studio/api';

class API {
    static async request(endpoint, options = {}) {
        const token = localStorage.getItem('token');
        const headers = {
            'Content-Type': 'application/json',
            ...options.headers
        };
        
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        
        const response = await fetch(`${API_URL}/${endpoint}`, {
            ...options,
            headers
        });
        
        return response.json();
    }
    
    static async login(email, password) {
        return this.request('login.php', {
            method: 'POST',
            body: JSON.stringify({ email, password })
        });
    }
    
    static async register(userData) {
        return this.request('register.php', {
            method: 'POST',
            body: JSON.stringify(userData)
        });
    }
    
    static async getPortfolio(filters = {}) {
        const query = new URLSearchParams(filters).toString();
        return this.request(`portfolio.php?${query}`);
    }
    
    static async addToFavorites(portfolioId) {
        return this.request('favorites.php', {
            method: 'POST',
            body: JSON.stringify({ portfolio_id: portfolioId })
        });
    }
    
    static async getFavorites() {
        return this.request('favorites.php');
    }
    
    static async createBooking(bookingData) {
        return this.request('bookings.php', {
            method: 'POST',
            body: JSON.stringify(bookingData)
        });
    }
    
    static async getAvailableSlots(masterId, date) {
        const query = new URLSearchParams({ master_id: masterId, date }).toString();
        return this.request(`slots.php?${query}`);
    }
    
    static async calculatePrice(params) {
        return this.request('calculate.php', {
            method: 'POST',
            body: JSON.stringify(params)
        });
    }
}