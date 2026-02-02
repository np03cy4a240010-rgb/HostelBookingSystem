// AJAX Room Search with Autocomplete
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('room-search');
    
    if (searchInput) {
        let timeout = null;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(timeout);
            const query = this.value;
            
            // Clear results if query is too short
            if (query.length < 2) {
                clearAutocomplete();
                return;
            }
            
            // Debounce the search
            timeout = setTimeout(() => {
                searchRooms(query);
            }, 300);
        });
        
        // Close autocomplete when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-box')) {
                clearAutocomplete();
            }
        });
    }
});

function searchRooms(query) {
    fetch('search-ajax.php?q=' + encodeURIComponent(query))
        .then(response => response.json())
        .then(data => {
            displayAutocomplete(data);
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

function displayAutocomplete(results) {
    clearAutocomplete();
    
    if (results.length === 0) {
        return;
    }
    
    const searchBox = document.querySelector('.search-box');
    const resultsDiv = document.createElement('div');
    resultsDiv.className = 'autocomplete-results';
    
    results.forEach(room => {
        const item = document.createElement('div');
        item.className = 'autocomplete-item';
        item.innerHTML = `
            <strong>Room ${escapeHtml(room.room_number)}</strong> - 
            ${escapeHtml(room.room_type)} - 
            NPR ${room.price_per_month}/month
        `;
        item.onclick = () => {
            window.location.href = 'book.php?room_id=' + room.id;
        };
        resultsDiv.appendChild(item);
    });
    
    searchBox.appendChild(resultsDiv);
}

function clearAutocomplete() {
    const existing = document.querySelector('.autocomplete-results');
    if (existing) {
        existing.remove();
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Live Email Validation
const emailInput = document.getElementById('email');
if (emailInput) {
    emailInput.addEventListener('blur', function() {
        const email = this.value;
        const errorDiv = document.getElementById('email-error');
        
        if (email.length === 0) {
            return;
        }
        
        // Check if email format is valid
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            if (errorDiv) {
                errorDiv.textContent = 'Please enter a valid email address';
                errorDiv.style.display = 'block';
            }
            return;
        }
        
        // Check if email already exists (for registration)
        if (this.hasAttribute('data-check-exists')) {
            checkEmailExists(email);
        }
    });
}

function checkEmailExists(email) {
    fetch('check-email.php?email=' + encodeURIComponent(email))
        .then(response => response.json())
        .then(data => {
            const errorDiv = document.getElementById('email-error');
            if (errorDiv) {
                if (data.exists) {
                    errorDiv.textContent = 'This email is already registered';
                    errorDiv.style.display = 'block';
                } else {
                    errorDiv.style.display = 'none';
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
}

// Calculate total price when dates change
const checkInInput = document.getElementById('check_in_date');
const checkOutInput = document.getElementById('check_out_date');
const pricePerNight = document.getElementById('price-per-night');

if (checkInInput && checkOutInput && pricePerNight) {
    checkInInput.addEventListener('change', calculateTotal);
    checkOutInput.addEventListener('change', calculateTotal);
}

function calculateTotal() {
    const checkIn = new Date(checkInInput.value);
    const checkOut = new Date(checkOutInput.value);
    const price = parseFloat(pricePerNight.dataset.price);
    
    if (checkIn && checkOut && checkOut > checkIn) {
        const nights = Math.ceil((checkOut - checkIn) / (1000 * 60 * 60 * 24));
        const total = nights * price;
        
        const totalDiv = document.getElementById('total-amount');
        if (totalDiv) {
            totalDiv.innerHTML = `
                <strong>Total:</strong> ${nights} night(s) × $${price} = $${total.toFixed(2)}
            `;
        }
    }
}

// Confirm delete
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

// Form validation
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        const requiredFields = this.querySelectorAll('[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.style.borderColor = 'red';
            } else {
                field.style.borderColor = '#ddd';
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });
});

// Set minimum date for date inputs to today
const dateInputs = document.querySelectorAll('input[type="date"]');
dateInputs.forEach(input => {
    const today = new Date().toISOString().split('T')[0];
    input.min = today;
});
