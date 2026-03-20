document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
    const searchForm = document.getElementById('searchForm');
    if (searchForm) {
        initializeSearch();
    }
});

//Get base path for AJAX calls
function getBasePath() {
    const path = window.location.pathname;
    if (path.includes('/admin/') || path.includes('/user/')) {
        return '../';
    }
    return '';
}

function updateCartCount() {
    const basePath = getBasePath();
    fetch(basePath + 'ajax/updateCart.php?action=count')
        .then(response => response.json())
        .then(data => {
            const cartCount = document.getElementById('cart-count');
            if (cartCount) {
                cartCount.textContent = '(' + data.count + ')';
            }
        })
        .catch(error => console.error('Error:', error));
}

function addToCart(itemId) {
    const basePath = getBasePath();
    const formData = new FormData();
    formData.append('item_id', itemId);
    formData.append('quantity', 1);
    
    fetch(basePath + 'ajax/addToCart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Item added to cart!', 'success');
            updateCartCount();
        } else {
            showNotification(data.message || 'Error adding item', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding item to cart', 'error');
    });
}

function updateQuantity(cartId, change) {
    const basePath = getBasePath();
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('change', change);
    formData.append('action', 'update');
    
    fetch(basePath + 'ajax/updateCart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showNotification(data.message || 'Error updating cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating cart', 'error');
    });
}

function removeFromCart(cartId) {
    if (!confirm('Remove this item from cart?')) return;
    
    const basePath = getBasePath();
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('action', 'remove');
    
    fetch(basePath + 'ajax/updateCart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showNotification(data.message || 'Error removing item', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error removing item', 'error');
    });
}

function initializeSearch() {
    const searchForm = document.getElementById('searchForm');
    const menuContainer = document.getElementById('menuContainer');
    
    if (!searchForm || !menuContainer) return;
    
    //Form submission
    searchForm.addEventListener('submit', function(e) {
        e.preventDefault();
        performSearch();
    });
    
    const inputs = searchForm.querySelectorAll('input, select');
    inputs.forEach(input => {
        input.addEventListener('change', performSearch);
    });
}

function performSearch() {
    const basePath = getBasePath();
    const searchForm = document.getElementById('searchForm');
    const menuContainer = document.getElementById('menuContainer');
    
    if (!searchForm || !menuContainer) return;
    
    const formData = new FormData(searchForm);
    const params = new URLSearchParams(formData).toString();
    
    menuContainer.innerHTML = '<div class="empty-state"><div class="loading"></div><p>Searching...</p></div>';
    
    fetch(basePath + 'ajax/search.php?' + params)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.items.length > 0) {
                displayMenuItems(data.items);
            } else {
                menuContainer.innerHTML = '<div class="empty-state"><p>No items found matching your criteria.</p></div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            menuContainer.innerHTML = '<div class="empty-state"><p>Error loading items.</p></div>';
        });
}

function displayMenuItems(items) {
    const menuContainer = document.getElementById('menuContainer');
    menuContainer.innerHTML = '';
    
    items.forEach(item => {
        const availabilityClass = item.availability === 'available' ? 'available' : 'unavailable';
        const isAvailable = item.availability === 'available';
        
        const itemHTML = `
            <div class="menu-item">
                <div class="menu-item-image">
                    ${item.image ? `<img src="../${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}">` : ''}
                </div>
                <div class="menu-item-content">
                    <h3>${escapeHtml(item.name)}</h3>
                    <p>${escapeHtml(item.description || '')}</p>
                    <p class="menu-item-price">$${parseFloat(item.price).toFixed(2)}</p>
                    <div class="menu-item-meta">
                        <span class="cuisine-tag">${escapeHtml(item.cuisine || 'General')}</span>
                        <span class="availability-tag ${availabilityClass}">${item.availability}</span>
                    </div>
                    ${isAvailable ? `
                        <button class="btn btn-primary btn-sm" style="width: 100%; margin-top: 1rem;" onclick="addToCart(${item.id})">
                            Add to Cart
                        </button>
                    ` : ''}
                </div>
            </div>
        `;
        menuContainer.innerHTML += itemHTML;
    });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showNotification(message, type) {
    //Remove existing notifications
    const existing = document.querySelector('.notification');
    if (existing) existing.remove();
    
    const notification = document.createElement('div');
    notification.className = `notification alert alert-${type === 'success' ? 'success' : 'danger'}`;
    notification.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 250px;';
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}
