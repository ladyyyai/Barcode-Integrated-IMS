// Chart instances
let charts = {};

  // Mobile sidebar functionality
  const menuBtn = document.getElementById("menuBtn");
  const mobileSidebar = document.getElementById("mobileSidebar");
  const overlay = document.querySelector(".custom-overlay-gray");
  const userMenuBtn = document.getElementById('userMenuBtn');
  const userDropdown = document.getElementById('userDropdown');
  const notificationBtn = document.getElementById('notificationBtn');
  const notificationDropdown = document.getElementById('notificationDropdown');

  function closeMobileSidebar() {
    mobileSidebar.classList.add("hidden");
  }

  if (menuBtn && mobileSidebar) {
    // Open sidebar
    menuBtn.addEventListener("click", () => {
      mobileSidebar.classList.remove("hidden");
    });

    // Close when clicking overlay
    if (overlay) {
      overlay.addEventListener("click", closeMobileSidebar);
    }

    // Close when clicking navigation links
    const sidebarLinks = mobileSidebar.querySelectorAll("a");
    sidebarLinks.forEach(link => {
      link.addEventListener("click", closeMobileSidebar);
    });

    // Close when clicking outside the sidebar content
    mobileSidebar.addEventListener("click", (e) => {
      if (e.target === mobileSidebar) {
        closeMobileSidebar();
      }
    });
  }

  // User dropdown functionality
  if (userMenuBtn && userDropdown) {
    userMenuBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      // Close notification dropdown when opening user dropdown
      if (notificationDropdown) {
        notificationDropdown.classList.add('hidden');
      }
      userDropdown.classList.toggle('hidden');
    });
  }

  // Notification dropdown functionality
  if (notificationBtn && notificationDropdown) {
    notificationBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      // Close user dropdown when opening notification dropdown
      if (userDropdown) {
        userDropdown.classList.add('hidden');
      }
      notificationDropdown.classList.toggle('hidden');
    });
  }

  // Close both dropdowns when clicking outside
  document.addEventListener('click', function(e) {
    if (userMenuBtn && userDropdown && !userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
      userDropdown.classList.add('hidden');
    }
    
    if (notificationBtn && notificationDropdown && !notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
      notificationDropdown.classList.add('hidden');
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    // Desktop category toggle
    const categoryToggle = document.getElementById('categoryToggle');
    const categoryMenu = document.getElementById('categoryMenu');
    const categoryArrow = document.getElementById('categoryArrow');

    if (categoryToggle) {
      categoryToggle.addEventListener('click', () => {
        categoryMenu.classList.toggle('hidden');
        categoryArrow.classList.toggle('rotate-180');
      });
    }

    // Mobile category toggle
    const mcategoryToggle = document.getElementById('mcategoryToggle');
    const mcategoryMenu = document.getElementById('mcategoryMenu');
    const mcategoryArrow = document.getElementById('mcategoryArrow');

    if (mcategoryToggle) {
      mcategoryToggle.addEventListener('click', () => {
        mcategoryMenu.classList.toggle('hidden');
        mcategoryArrow.classList.toggle('rotate-180');
      });
    }
  });

  function confirmLogout(event) {
    event.preventDefault();

    const modal = document.getElementById('logoutModal');
    modal.classList.remove('hidden');

    // Delay the opacity transition so it fades in
    setTimeout(() => {
      modal.classList.add('opacity-100');
      modal.firstElementChild.classList.remove('scale-95');
      modal.firstElementChild.classList.add('scale-100');
    }, 10);
  }

  function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');
    modal.classList.remove('opacity-100');
    modal.firstElementChild.classList.remove('scale-100');
    modal.firstElementChild.classList.add('scale-95');

    // Wait for fade-out transition before hiding completely
    setTimeout(() => {
      modal.classList.add('hidden');
    }, 300);
  }

  // Click outside to close
  const logoutModal = document.getElementById('logoutModal');
  if (logoutModal) {
    logoutModal.addEventListener('click', (e) => {
      if (e.target.id === 'logoutModal') {
        closeLogoutModal();
      }
    });
  }

  // Cancel button closes modal
  const cancelLogoutBtn = document.getElementById('cancelLogoutBtn');
  if (cancelLogoutBtn) {
    cancelLogoutBtn.addEventListener('click', closeLogoutModal);
  }

  // Confirm logout button
  const confirmLogoutBtn = document.getElementById('confirmLogoutBtn');
  if (confirmLogoutBtn) {
    confirmLogoutBtn.addEventListener('click', () => {
      document.querySelector('form[action="logout.php"]').submit();
    });
  }

  // Load initial data with 'monthly' as default
  loadAnalytics('monthly');

// Tab switching
const tabs = document.querySelectorAll('.tab');
const tabPanes = document.querySelectorAll('.tab-pane');

tabs.forEach((tab) => {
  tab.addEventListener('click', () => {
    const tabIndex = parseInt(tab.getAttribute('data-tab'));
    tabs.forEach(t => t.classList.remove('active'));
    tabPanes.forEach(pane => pane.classList.add('hidden'));
    tab.classList.add('active');
    tabPanes[tabIndex].classList.remove('hidden');
  });
});

// Filter change
document.getElementById('reportFilter').addEventListener('change', (e) => {
  loadAnalytics(e.target.value);
});

// Load analytics data
function loadAnalytics(period) {
  const formData = new FormData();
  formData.append('action', 'get_analytics');
  formData.append('period', period);

  fetch('crud_products.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(result => {
    if (result.success) {
      updateSummaryCards(result.data.summary, period);
      updateCharts(result.data, period);
    } else {
      console.error('Error loading analytics:', result.message);
    }
  })
  .catch(error => {
    console.error('Fetch error:', error);
  });
}

// Update summary cards
function updateSummaryCards(summary, period) {
  document.getElementById('totalItems').textContent = summary.totalItems.toLocaleString();
  document.getElementById('stockReceived').textContent = summary.stockReceived.toLocaleString();
  document.getElementById('stockDispensed').textContent = summary.stockDispensed.toLocaleString();
  document.getElementById('expiredItems').textContent = summary.expiredItems.toLocaleString();
  
  const periodText = {
    'weekly': 'Last Week',
    'monthly': 'Last Month',
    'quarterly': 'Last Quarter',
    'halfyear': 'Last Half Year',
    'yearly': ''
  };
  
  const comparisonText = periodText[period];
  
  if (comparisonText) {
    document.querySelectorAll('.comparison-text').forEach((el, index) => {
      const percentage = summary.comparisons ? summary.comparisons[index] : 12;
      const sign = percentage >= 0 ? '+' : '';
      el.textContent = `${sign} ${percentage}% Compared to ${comparisonText}`;
      el.className = percentage >= 0 ? 'text-green-600 mt-1 block text-xs comparison-text' : 'text-red-600 mt-1 block text-xs comparison-text';
    });
  } else {
    document.querySelectorAll('.comparison-text').forEach(el => {
      el.textContent = '';
    });
  }
}

// Update all charts
function updatePeriodLabel(canvasId, periodLabel) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const container = canvas.closest('.bg-white');
  if (!container) return;

  const label = container.querySelector('.period-label');
  if (label) {
    label.textContent = periodLabel;
  }
}

//Main function that updates all charts
function updateCharts(data, period) {
  const periodLabel = getPeriodLabel(period);

  // Inventory Analytics
  updatePieChart('stockDistributionChart', {
    labels: data.stockDistribution.labels,
    datasets: [{
      data: data.stockDistribution.data,
      backgroundColor: ['#22c55e', '#3b82f6', '#facc15']
    }]
  }, periodLabel);

  updateTopItemsByCategoryChart('lowExpiredChart', data.topItemsByCategory, periodLabel);

  updateLineChart('inventoryLevelChart', {
    labels: data.inventoryLevel.labels,
    datasets: [{
      label: 'Stock Level',
      data: data.inventoryLevel.data,
      borderColor: '#10b981',
      backgroundColor: 'rgba(16, 185, 129, 0.1)',
      tension: 0.4,
      fill: true
    }]
  }, periodLabel);

  // Top Items
  updateProgressBar('topStockedChart', data.topStocked, periodLabel);

  // Product Performance
  updateProgressBar('frequentlyDispensedChart', data.frequentlyDispensed, periodLabel);

  updateLineChart('dispensingTrendChart', {
    labels: data.dispensingTrend.labels,
    datasets: [{
      label: 'Items Dispensed',
      data: data.dispensingTrend.data,
      borderColor: '#3b82f6',
      backgroundColor: 'rgba(59, 130, 246, 0.1)',
      tension: 0.4,
      fill: true
    }]
  }, periodLabel);

  updateChart('performanceComparisonChart', 'bar', {
    labels: data.performanceComparison.labels,
    datasets: [{
      label: 'Quantity',
      data: data.performanceComparison.data,
      backgroundColor: data.performanceComparison.colors || ['#22c55e', '#ef4444'],
      borderRadius: 3,
      hoverBackgroundColor: data.performanceComparison.colors || ['#16a34a', '#dc2626'],
    }]
  }, {
    responsive: true,
  maintainAspectRatio: false,
  indexAxis: 'x',
  plugins: {
    legend: {
      display: true,
      position: 'top',
      labels: {
        generateLabels: function(chart) {
          return [
            {
              text: 'Top Moving',
              fillStyle: '#22c55e',
              strokeStyle: '#22c55e',
              lineWidth: 1,
              hidden: false,
              index: 0
            },
            {
              text: 'Slow Moving',
              fillStyle: '#ef4444',
              strokeStyle: '#ef4444',
              lineWidth: 1,
              hidden: false,
              index: 1
            }
          ];
        },
        usePointStyle: true,
        pointStyle: 'rectRounded',
        padding: 10,
        font: {
          size: 12,
          weight: '500'
        },
      }
    },
    tooltip: {
      backgroundColor: 'rgba(17, 24, 39, 0.9)',
      titleFont: { size: 13, weight: 'bold' },
      bodyFont: { size: 12 },
      padding: 10,
      cornerRadius: 8,
      displayColors: false
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      grid: {
        color: '#f3f4f6'
      },
      ticks: {
        font: { size: 11 },
        stepSize: 1
      }
    },
    x: {
      grid: {
        display: false
      },
      ticks: {
        font: { size: 11 }
      }
    }
  },
  animation: {
    duration: 1000,
    easing: 'easeOutQuart'
  }
});

  // Stock Trends
  updateLineChart('stockInOutChart', {
    labels: data.stockInOut.labels,
    datasets: [
      {
        label: 'Stock In',
        data: data.stockInOut.stockIn,
        borderColor: '#22c55e',
        backgroundColor: 'rgba(34, 197, 94, 0.1)',
        tension: 0.4,
        fill: true
      },
      {
        label: 'Stock Out',
        data: data.stockInOut.stockOut,
        borderColor: '#ef4444',
        backgroundColor: 'rgba(239, 68, 68, 0.1)',
        tension: 0.4,
        fill: true
      }
    ]
  }, periodLabel);

  updateChart('categoryStockTrendChart', 'bar', {
    labels: data.categoryTrend.labels,
    datasets: [
      {
        label: 'Medicines',
        data: data.categoryTrend.medicine,
        backgroundColor: '#7c3aed',
        borderRadius: 4
      },
      {
        label: 'Supplies',
        data: data.categoryTrend.supplies,
        backgroundColor: '#10b981',
        borderRadius: 4
      },
      {
        label: 'Equipment',
        data: data.categoryTrend.equipment,
        backgroundColor: '#fbbf24',
        borderRadius: 4
      }
    ]
  }, {
    responsive: true,
    maintainAspectRatio: false,
  });

  //Update period labels for all chart containers
  [
    'stockDistributionChart',
    'lowExpiredChart',
    'inventoryLevelChart',
    'topStockedChart',
    'frequentlyDispensedChart',
    'dispensingTrendChart',
    'performanceComparisonChart',
    'stockInOutChart',
    'categoryStockTrendChart'
  ].forEach(id => updatePeriodLabel(id, periodLabel));
}


// Update Top Items by Category Chart (Horizontal Bar Chart)
function updateTopItemsByCategoryChart(canvasId, data, periodLabel) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  
  const container = canvas.closest('.bg-white');
  if (!container) return;
  
  const existingLabel = container.querySelector('.period-label');
  if (existingLabel) existingLabel.remove();
  
  const label = document.createElement('div');
  label.className = 'period-label absolute top-6 right-6 text-sm text-gray-500';
  label.textContent = periodLabel;
  container.style.position = 'relative';
  container.appendChild(label);

  // Destroy old chart if exists
  if (charts[canvasId]) {
    charts[canvasId].destroy();
  }

  // Create new chart
  charts[canvasId] = new Chart(canvas, {
    type: 'bar',
    data: {
      labels: data.labels || [],
      datasets: [
        {
          label: 'Medicine',
          data: data.medicine || [],
          backgroundColor: '#06b6d4',
          borderRadius: 4,
          barPercentage: 1,
          categoryPercentage: 0.6
        },
        {
          label: 'Supplies',
          data: data.supplies || [],
          backgroundColor: '#ec4899',
          borderRadius: 4,
          barPercentage: 1,
          categoryPercentage: 0.6
        },
        {
          label: 'Equipment',
          data: data.equipment || [],
          backgroundColor: '#8b5cf6',
          borderRadius: 4,
          barPercentage: 1,
          categoryPercentage: 0.6
        }
      ]
    },

    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 1500,
        easing: 'easeInOutQuart'
      },
      plugins: {
        legend: {
          display: true,
          position: 'top',
          labels: {
            padding: 15,
            usePointStyle: true,
            font: {
              size: 12
            }
          }
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              return `${context.dataset.label}: ${context.parsed.x} pcs`;
            }
          }
        }
      },
      scales: {
        x: {
          stacked: true,
          beginAtZero: true,
          title: {
            display: false,
          },
          ticks: {
            font: {
              size: 10
            }
          }
        },
        y: {
          stacked: true,
          ticks: {
            font: {
              size: 12
            }
          }
        }
      }
    }
  });
}

// Get period label
function getPeriodLabel(period) {
  const labels = {
    'weekly': 'This week',
    'monthly': 'This month',
    'quarterly': 'This quarter',
    'halfyear': 'Half year',
    'yearly': 'This year'
  };
  return labels[period] || 'This month';
}

// Update pie chart
function updatePieChart(canvasId, data, periodLabel) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  
  const container = canvas.closest('.bg-white');
  if (!container) return;
  
  const existingLabel = container.querySelector('.period-label');
  if (existingLabel) existingLabel.remove();
  
  const label = document.createElement('div');
  label.className = 'period-label absolute top-6 right-6 text-sm text-gray-500';
  label.textContent = periodLabel;
  container.style.position = 'relative';
  container.appendChild(label);

  // Destroy previous chart instance if exists
  if (charts[canvasId]) {
    charts[canvasId].destroy();
  }

  // Create new chart
  charts[canvasId] = new Chart(document.getElementById(canvasId), {
    type: 'doughnut',
    data: data,
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        animateRotate: true,
        animateScale: true,
        duration: 1500,
        easing: 'easeInOutQuart'
      },
      layout: {
        padding: 10
      },
      plugins: {
        legend: {
          display: true,
          position: 'right',
          labels: {
            generateLabels: function(chart) {
              const datasets = chart.data.datasets;
              const total = datasets[0].data.reduce((a, b) => a + b, 0);
              return chart.data.labels.map((label, i) => {
                const value = datasets[0].data[i];
                const percentage = total > 0 ? ((value / total) * 100).toFixed(0) : 0;
                return {
                  text: `${label}\n${percentage}%`,
                  fillStyle: datasets[0].backgroundColor[i],
                  hidden: false,
                  index: i
                };
              });
            },
            padding: 30,
            font: {
              size: 12
            }
          }
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              return `${context.label}: ${context.parsed} pcs`;
            }
          }
        }
      }
    }
  });
}

// Update line chart with progressive drawing
function updateLineChart(canvasId, data, periodLabel) {
  // Get the parent container (the one with bg-white and padding)
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  
  const container = canvas.closest('.bg-white');
  if (!container) return;
  
  const existingLabel = container.querySelector('.period-label');
  if (existingLabel) existingLabel.remove();
  
  const label = document.createElement('div');
  label.className = 'period-label absolute top-6 right-6 text-sm text-gray-500';
  label.textContent = periodLabel;
  container.style.position = 'relative';
  container.appendChild(label);

  if (charts[canvasId]) {
    charts[canvasId].destroy();
  }

  charts[canvasId] = new Chart(canvas, {
    type: 'line',
    data: data,
    options: {
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 2000,
        easing: 'easeInOutQuart',
        x: {
          type: 'number',
          easing: 'linear',
          duration: 2000,
          from: 0
        },
        y: {
          type: 'number',
          easing: 'easeInOutQuart',
          duration: 2000,
          from: (ctx) => {
            if (ctx.type === 'data') {
              return 0;
            }
          }
        }
      },
      plugins: {
        legend: {
          display: true,
          position: 'bottom',
          labels: {
            padding: 15
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true
        }
      }
    }
  });
}

function updateProgressBar(canvasId, data, periodLabel) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  const container = canvas.closest('.bg-white');
  if (!container) return;

  // Update period label if exists
  const labelDiv = container.querySelector('.period-label');
  if (labelDiv) {
    labelDiv.textContent = periodLabel;
  }

  // Destroy existing chart if any
  if (charts[canvasId]) {
    charts[canvasId].destroy();
  }

  // Replace canvas to avoid overlapping
  const newCanvas = document.createElement('canvas');
  newCanvas.id = canvasId;
  const oldCanvas = container.querySelector(`#${canvasId}`);
  if (oldCanvas) {
    oldCanvas.replaceWith(newCanvas);
  } else {
    container.appendChild(newCanvas);
  }

  // If the canvasId contains "stocked" → vertical bars
  // If the canvasId contains "dispensed" → horizontal bars
  const isHorizontal = canvasId.toLowerCase().includes('dispensed');

  // Create chart
  charts[canvasId] = new Chart(newCanvas, {
    type: 'bar',
    data: {
      labels: data.labels || [],
      datasets: [{
        data: data.data || [],
        backgroundColor: isHorizontal
          ? 'rgba(59, 130, 246, 0.8)' // blue for dispensed (horizontal)
          : 'rgba(59, 130, 246, 0.8)', // blue for stocked (vertical)
        borderRadius: 3,
        borderSkipped: false
      }]
    },
    options: {
      indexAxis: isHorizontal ? 'y' : 'x',
      responsive: true,
      maintainAspectRatio: false,
      animation: {
        duration: 1200,
        easing: 'easeOutQuart'
      },
      plugins: {
        legend: {
          display: false
        },
        tooltip: {
          callbacks: {
            label: function (context) {
              return `Quantity: ${context.parsed.y || context.parsed.x}`;
            }
          }
        }
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: { color: '#f1f5f9' },
          ticks: { font: { size: 11 } },
          title: isHorizontal ? undefined : {
            display: false,
            font: { size: 12, weight: '500' }
          }
        },
        y: {
          grid: { display: false },
          ticks: { font: { size: 12, weight: '500' } },
          title: isHorizontal ? {
            display: false,
            font: { size: 12, weight: '500' }
          } : undefined
        }
      }
    }
  });
}

// Helper function to update or create charts
function updateChart(canvasId, type, data, options = {}, periodLabel = '') {
  const container = document.getElementById(canvasId)?.parentElement;
  if (container && periodLabel) {
    const existingLabel = container.querySelector('.period-label');
    if (existingLabel) existingLabel.remove();
    
    const label = document.createElement('div');
    label.className = 'period-label absolute top-6 right-6 text-sm text-gray-500';
    label.textContent = periodLabel;
    container.style.position = 'relative';
    container.appendChild(label);
  }
  
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;

  if (charts[canvasId]) {
    charts[canvasId].destroy();
  }

  charts[canvasId] = new Chart(canvas, {
    type: type,
    data: data,
    options: {
      ...options,
      animation: {
        duration: 1500,
        easing: 'easeInOutQuart'
      },
      plugins: {
        ...options.plugins,
        legend: options.plugins?.legend || {
          display: true,
          position: 'bottom',
          labels: {
            padding: 20
          }
        }
      }
    }
  });
}

// Export functionality
document.getElementById('exportBtn').addEventListener('click', (e) => {
  e.preventDefault();
  
  const period = document.getElementById('reportFilter').value;
  
  const exportBtn = document.getElementById('exportBtn');
  const originalText = exportBtn.innerHTML;
  exportBtn.innerHTML = '<svg class="animate-spin h-4 w-4 mr-2 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Exporting...';
  exportBtn.disabled = true;
  
  window.location.href = `export_report.php?period=${period}`;
  
  setTimeout(() => {
    exportBtn.innerHTML = originalText;
    exportBtn.disabled = false;
  }, 2000);
});