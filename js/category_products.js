// Category Products Display and Filtering System

document.addEventListener('DOMContentLoaded', function() {
    // Get current page category - must match exactly with database values
    const currentPage = window.location.pathname.split('/').pop();
    let currentCategory = '';
    
    if (currentPage === 'medicines.php') {
        currentCategory = 'Medicine';
    } else if (currentPage === 'supplies.php') {
        currentCategory = 'Supplies';
    } else if (currentPage === 'equipment.php') {
        currentCategory = 'Equipment';
    }
    
    console.log('Loading products for category:', currentCategory); // Debug log
    
    // Store all products for filtering
    let allProducts = [];
    let filteredProducts = [];
    
    // DOM Elements
    const productGrid = document.getElementById('productGrid');
    const searchInput = document.getElementById('searchInput');
    const filterSelect = document.getElementById('filterSelect');
    const statusFilter = document.getElementById('statusFilter');
    
    // Stats elements
    const totalProductsEl = document.getElementById('totalProducts');
    const lowStockEl = document.getElementById('lowStock');
    const outStockEl = document.getElementById('outStock');
    const expiredEl = document.getElementById('expired');
    
    // Load products on page load
    loadProducts();
    
    // Search functionality
    searchInput.addEventListener('input', debounce(applyFilters, 300));
    
    // Filter functionality
    filterSelect.addEventListener('change', applyFilters);
    statusFilter.addEventListener('change', applyFilters);
    
    // Debounce function for search
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Load products from database
    function loadProducts() {
        const formData = new FormData();
        formData.append('action', 'get_all');
        formData.append('category', currentCategory);
        
        console.log('Fetching products with category:', currentCategory); // Debug
        
        fetch('crud_products.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Response from server:', data); // Debug
            if (data.success) {
                allProducts = data.data;
                filteredProducts = [...allProducts];
                console.log('Total products loaded:', allProducts.length); // Debug
                updateStats();
                displayProducts(filteredProducts);
            } else {
                console.error('Error loading products:', data.message);
                showNoProducts();
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            showNoProducts();
        });
    }
    
    // Update statistics
    function updateStats() {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        const stats = {
            total: allProducts.length,
            lowStock: 0,
            outOfStock: 0,
            expired: 0
        };
        
        allProducts.forEach(product => {
            const quantity = parseInt(product.quantity) || 0;
            const expiryDate = product.expiration_date ? new Date(product.expiration_date) : null;
            
            // Count low stock (quantity between 1-10, not expired)
            if (quantity > 0 && quantity <= 10) {
                if (!expiryDate || expiryDate >= today) {
                    stats.lowStock++;
                }
            }
            
            // Count out of stock
            if (quantity === 0) {
                stats.outOfStock++;
            }
            
            // Count expired
            if (expiryDate && expiryDate < today) {
                stats.expired++;
            }
        });
        
        totalProductsEl.textContent = stats.total;
        lowStockEl.textContent = stats.lowStock;
        outStockEl.textContent = stats.outOfStock;
        expiredEl.textContent = stats.expired;
    }
    
    // Apply all filters
    function applyFilters() {
        const searchTerm = searchInput.value.toLowerCase().trim();
        const selectedFilter = filterSelect.value;
        const selectedStatus = statusFilter.value;
        
        // Start with all products
        filteredProducts = [...allProducts];
        
        // Apply search filter
        if (searchTerm) {
            filteredProducts = filteredProducts.filter(product => {
                return product.product_name.toLowerCase().includes(searchTerm) ||
                       product.barcode.toLowerCase().includes(searchTerm) ||
                       product.product_type.toLowerCase().includes(searchTerm);
            });
        }
        
        // Apply product type filter
        if (selectedFilter && selectedFilter !== 'Recently Added' && 
            !selectedFilter.includes('Quantity')) {
            filteredProducts = filteredProducts.filter(product => 
                product.product_type === selectedFilter
            );
        }
        
        // Apply status filter
        if (selectedStatus) {
            filteredProducts = filteredProducts.filter(product => 
                product.status === selectedStatus
            );
        }
        
        // Apply sorting
        if (selectedFilter === 'Recently Added') {
            filteredProducts.sort((a, b) => 
                new Date(b.created_at) - new Date(a.created_at)
            );
        } else if (selectedFilter === 'Quantity (High-Low)') {
            filteredProducts.sort((a, b) => 
                parseInt(b.quantity) - parseInt(a.quantity)
            );
        } else if (selectedFilter === 'Quantity (Low-High)') {
            filteredProducts.sort((a, b) => 
                parseInt(a.quantity) - parseInt(b.quantity)
            );
        }
        
        displayProducts(filteredProducts);
    }
    
    // Display products in grid
    function displayProducts(products) {
        if (products.length === 0) {
            showNoProducts();
            return;
        }
        
        productGrid.innerHTML = products.map(product => createProductCard(product)).join('');
    }
    
    // Create product card HTML
    function createProductCard(product) {
        const quantity = parseInt(product.quantity) || 0;
        const expiryDate = product.expiration_date ? new Date(product.expiration_date) : null;
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        // Calculate status
        let statusText = 'In Stock';
        let statusClass = 'stock-high';
        let stockTextClass = 'text-green-600';
        let cardOpacity = '';
        
        if (expiryDate && expiryDate < today) {
            statusText = 'Expired';
            statusClass = 'stock-expired';
            stockTextClass = 'text-red-600';
            cardOpacity = 'opacity-75';
        } else if (expiryDate) {
            const diffTime = expiryDate - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            if (diffDays <= 30 && diffDays >= 0) {
                statusText = 'Expiring';
                statusClass = 'stock-nearly-expired';
                stockTextClass = 'text-orange-600';
            }
        }
        
        if (quantity === 0) {
            statusText = 'Out of Stock';
            statusClass = 'stock-out';
            stockTextClass = 'text-gray-600';
        } else if (quantity <= 10 && statusText === 'In Stock') {
            statusText = 'Low Stock';
            statusClass = 'stock-low';
            stockTextClass = 'text-yellow-600';
        }
        
        // Handle image display
        let imageHTML = '';
        if (product.product_image && product.product_image.trim() !== '') {
            imageHTML = `<img src="${product.product_image}" 
                             alt="${product.product_name}" 
                             class="w-full h-full object-cover rounded">`;
        } else {
            imageHTML = `<div class="w-full h-full flex items-center justify-center text-gray-400 text-xs text-center">
                            No Image
                         </div>`;
        }
        
        return `
            <div class="product-card bg-white rounded-lg border shadow-md p-6 relative transition duration-300 hover:shadow-lg ${cardOpacity}" 
                 data-product-id="${product.id}">
                
                <!-- Status Badge -->
                <span class="status-badge ${statusClass}">${statusText}</span>
                
                <!-- Product Image Container -->
                <div class="w-full bg-gray-100 border border-gray-200 rounded-lg overflow-hidden mb-2" style="aspect-ratio: 1 / 1; display: flex; align-items: center; justify-content: center;">
                    ${imageHTML}
                </div>

                <!-- Product Info -->
                <div class="space-y-0.5 p-1">
                    <h3 class="font-semibold text-sm text-gray-800 truncate" title="${product.product_name}">
                        ${product.product_name}
                    </h3>
                    <p class="text-sm text-gray-600 truncate" title="${product.product_type}">
                        ${product.product_type}
                    </p>
                    <p class="text-sm ${stockTextClass} truncate">
                        Stock: <span class="font-bold">${quantity}</span>
                    </p>
                    <p class="text-sm text-gray-500 font-mono truncate" title="${product.barcode}">
                        ${product.barcode || 'N/A'}
                    </p>
                </div>
            </div>
        `;
    }
    
    // Show no products message
    function showNoProducts() {
        productGrid.innerHTML = `
            <div class="col-span-full text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                          d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">No products found</h3>
                <p class="mt-1 text-sm text-gray-500">
                    ${searchInput.value || filterSelect.value || statusFilter.value ? 
                      'Try adjusting your filters' : 
                      'Get started by adding a new product'}
                </p>
            </div>
        `;
    }
    
    // Product card click handler to show details modal
    productGrid.addEventListener('click', function(e) {
        const card = e.target.closest('.product-card');
        if (card) {
            const productId = card.dataset.productId;
            showProductDetailsModal(productId);
        }
    });
    
    // Function to show product details modal
    function showProductDetailsModal(productId) {
        const formData = new FormData();
        formData.append('action', 'get');
        formData.append('id', productId);
        
        fetch('crud_products.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                displayProductDetailsModal(data.data);
            } else {
                console.error('Error loading product details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Function to display the modal with product details
    function displayProductDetailsModal(product) {
        // Remove existing modal if any
        const existingModal = document.getElementById('productDetailsModal');
        if (existingModal) {
            existingModal.remove();
        }
        
        // Format expiration date
        const expiryDate = product.expiration_date 
            ? new Date(product.expiration_date).toLocaleDateString('en-US', {
                month: '2-digit',
                day: '2-digit',
                year: 'numeric'
              })
            : 'N/A';
        
        // Get batch number
        const batchNo = product.batch_no || 'N/A';
        
        // Get status info
        const statusInfo = getStatusInfo(product.status);
        
        // Get stock color based on status
        const stockColor = getStockColor(product.status, product.quantity);
        
        // Create modal HTML
        const modalHTML = `
            <div id="productDetailsModal" class="fixed inset-0 custom-overlay-gray flex items-center justify-center z-[9999] opacity-0 transition-opacity duration-300">
                <div class="bg-white rounded-xl shadow-lg w-full max-w-sm mx-4 transform scale-95 transition-transform duration-300">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between p-4 border-b border-gray-200">
                        <h2 class="text-lg font-bold text-gray-900">PRODUCT DETAILS</h2>
                        <button onclick="closeProductDetailsModal()" class="text-gray-500 hover:text-gray-700">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Modal Body -->
                    <div class="p-6 space-y-3">
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Product Name:</span>
                            <span class="text-sm text-gray-900 font-medium flex-1">${product.product_name}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Category:</span>
                            <span class="text-sm text-gray-900 flex-1">${product.category}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Type:</span>
                            <span class="text-sm text-gray-900 flex-1">${product.product_type}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Barcode:</span>
                            <span class="text-sm text-gray-900 font-mono flex-1">${product.barcode || 'N/A'}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Batch No:</span>
                            <span class="text-sm text-gray-900 flex-1">${batchNo}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Stock:</span>
                            <span class="text-sm ${stockColor} font-bold flex-1">${product.quantity}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Status:</span>
                            <span class="text-sm ${statusInfo.textColor} font-semibold flex-1">${statusInfo.text}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Location:</span>
                            <span class="text-sm text-gray-900 flex-1">Storage ${product.storage_location}</span>
                        </div>
                        
                        <div class="flex">
                            <span class="text-sm font-medium text-gray-600 w-32">Expiry Date:</span>
                            <span class="text-sm text-gray-900 flex-1">${expiryDate}</span>
                        </div>
                    </div>
                    
                    <!-- Modal Footer -->
                    <div class="p-4 border-t border-gray-200 flex justify-center">
                        <a href="inventory.php?highlight=${product.id}" 
                           class="text-blue-500 hover:text-blue-600 text-sm font-medium">
                            view in inventory
                        </a>
                    </div>
                </div>
            </div>
        `;
        
        // Add modal to body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        // Trigger animation
        setTimeout(() => {
            const modal = document.getElementById('productDetailsModal');
            modal.classList.remove('opacity-0');
            modal.querySelector('.bg-white').classList.remove('scale-95');
            modal.querySelector('.bg-white').classList.add('scale-100');
        }, 10);
        
        // Close on outside click
        document.getElementById('productDetailsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeProductDetailsModal();
            }
        });
    }
    
    // Helper function to get stock color based on status and quantity
    function getStockColor(status, quantity) {
        if (quantity === 0) {
            return 'text-gray-600';
        } else if (status === 'expired') {
            return 'text-red-600';
        } else if (status === 'nearly-expired') {
            return 'text-orange-600';
        } else if (status === 'low-stock' || quantity <= 10) {
            return 'text-yellow-600';
        } else {
            return 'text-green-600';
        }
    }
    
    // Helper function to get status info (text only, no background)
    function getStatusInfo(status) {
        switch(status) {
            case 'in-stock':
                return { text: 'In Stock', textColor: 'text-green-600' };
            case 'low-stock':
                return { text: 'Low Stock', textColor: 'text-yellow-600' };
            case 'nearly-expired':
                return { text: 'Expiring', textColor: 'text-orange-600' };
            case 'expired':
                return { text: 'Expired', textColor: 'text-red-600' };
            case 'out-of-stock':
                return { text: 'Out of Stock', textColor: 'text-gray-600' };
            default:
                return { text: status, textColor: 'text-gray-600' };
        }
    }
    
    // Global function to close modal
    window.closeProductDetailsModal = function() {
        const modal = document.getElementById('productDetailsModal');
        if (modal) {
            modal.classList.add('opacity-0');
            modal.querySelector('.bg-white').classList.remove('scale-100');
            modal.querySelector('.bg-white').classList.add('scale-95');
            
            setTimeout(() => {
                modal.remove();
            }, 300);
        }
    };

    
});