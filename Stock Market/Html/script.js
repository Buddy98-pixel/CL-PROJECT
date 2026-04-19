// StockVault - Shared JavaScript

// ===== Mobile Menu =====
function initMobileMenu() {
    const btn = document.getElementById('mobileMenuBtn');
    const menu = document.getElementById('mobileMenu');
    if (btn && menu) {
        btn.addEventListener('click', () => {
            menu.classList.toggle('hidden');
        });
    }
}

// ===== Stock Data =====
const STOCK_DATA = {
    AAPL: { name: 'Apple Inc.', price: 178.50, change: 1.82, volume: 54200000, marketCap: 2800000000000, sector: 'Technology' },
    MSFT: { name: 'Microsoft Corp.', price: 342.15, change: 2.45, volume: 23400000, marketCap: 2540000000000, sector: 'Technology' },
    GOOGL: { name: 'Alphabet Inc.', price: 132.40, change: -0.87, volume: 28700000, marketCap: 1650000000000, sector: 'Technology' },
    AMZN: { name: 'Amazon.com Inc.', price: 148.60, change: 1.23, volume: 45600000, marketCap: 1530000000000, sector: 'Consumer' },
    NVDA: { name: 'NVIDIA Corp.', price: 520.80, change: 4.56, volume: 41200000, marketCap: 1280000000000, sector: 'Technology' },
    TSLA: { name: 'Tesla Inc.', price: 218.30, change: -2.34, volume: 89300000, marketCap: 692000000000, sector: 'Consumer' },
    META: { name: 'Meta Platforms', price: 375.20, change: 2.45, volume: 18900000, marketCap: 962000000000, sector: 'Technology' },
    JPM: { name: 'JPMorgan Chase', price: 168.40, change: 0.92, volume: 9800000, marketCap: 488000000000, sector: 'Finance' },
    V: { name: 'Visa Inc.', price: 262.50, change: 0.65, volume: 7200000, marketCap: 535000000000, sector: 'Finance' },
    JNJ: { name: 'Johnson & Johnson', price: 158.20, change: -1.15, volume: 6500000, marketCap: 381000000000, sector: 'Healthcare' },
};

// ===== Index Data =====
const INDEX_DATA = [
    { name: 'S&P 500', value: 4783.45, change: 0.82, icon: 'bar-chart-3' },
    { name: 'NASDAQ', value: 15023.17, change: 1.24, icon: 'cpu' },
    { name: 'DOW JONES', value: 37825.63, change: -0.31, icon: 'building-2' },
    { name: 'RUSSELL 2000', value: 2045.82, change: 0.56, icon: 'trending-up' },
];

// ===== Render Market Indices =====
function renderIndices() {
    const grid = document.getElementById('indicesGrid');
    if (!grid) return;
    grid.innerHTML = INDEX_DATA.map(idx => {
        const isGain = idx.change >= 0;
        return `
            <div class="bg-dark-800 border border-white/5 rounded-2xl p-4 hover:border-primary/20 transition">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-gray-400 text-sm font-medium">${idx.name}</span>
                    <div class="w-7 h-7 ${isGain ? 'bg-gain/10' : 'bg-loss/10'} rounded-lg flex items-center justify-center">
                        <i data-lucide="${idx.icon}" class="w-3.5 h-3.5 ${isGain ? 'text-gain' : 'text-loss'}"></i>
                    </div>
                </div>
                <div class="text-xl font-bold">${idx.value.toLocaleString('en-US', {minimumFractionDigits: 2})}</div>
                <div class="text-sm mt-1 ${isGain ? 'text-gain' : 'text-loss'} flex items-center gap-1">
                    <i data-lucide="${isGain ? 'trending-up' : 'trending-down'}" class="w-3.5 h-3.5"></i>
                    ${isGain ? '+' : ''}${idx.change.toFixed(2)}%
                </div>
            </div>
        `;
    }).join('');
    lucide.createIcons();
}

// ===== Render Market Chart =====
function renderMarketChart() {
    const ctx = document.getElementById('marketChart');
    if (!ctx) return;
    const data = generateChartData(30, 4600, 4800);
    new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            labels: data.map((_, i) => `Day ${i+1}`),
            datasets: [{
                data,
                borderColor: '#6366f1',
                backgroundColor: (context) => {
                    const chart = context.chart;
                    const {ctx: c, chartArea} = chart;
                    if (!chartArea) return 'rgba(99,102,241,0.1)';
                    const gradient = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    gradient.addColorStop(0, 'rgba(99,102,241,0.2)');
                    gradient.addColorStop(1, 'rgba(99,102,241,0)');
                    return gradient;
                },
                fill: true,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: '#6366f1',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2,
                borderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1e293b',
                    borderColor: 'rgba(255,255,255,0.1)',
                    borderWidth: 1,
                    titleColor: '#9ca3af',
                    bodyColor: '#fff',
                    bodyFont: { weight: 'bold' },
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        label: (c) => '$' + c.parsed.y.toFixed(2)
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255,255,255,0.03)', drawBorder: false },
                    ticks: { color: '#6b7280', font: { size: 11 }, maxTicksLimit: 8 }
                },
                y: {
                    grid: { color: 'rgba(255,255,255,0.03)', drawBorder: false },
                    ticks: { color: '#6b7280', font: { size: 11 }, callback: v => '$' + v.toFixed(0) }
                }
            }
        }
    });
}

// ===== Render Trending Stocks =====
function renderTrendingStocks() {
    const grid = document.getElementById('trendingGrid');
    if (!grid) return;
    const trending = Object.entries(STOCK_DATA).slice(0, 6);
    grid.innerHTML = trending.map(([symbol, s]) => {
        const isGain = s.change >= 0;
        return `
            <a href="stock-detail.html?symbol=${symbol}" class="bg-dark-800 border border-white/5 rounded-2xl p-5 hover:border-primary/20 transition group block">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-dark-600 rounded-xl flex items-center justify-center font-bold text-sm text-gray-300 group-hover:bg-primary/10 group-hover:text-primary transition">
                            ${symbol.slice(0,2)}
                        </div>
                        <div>
                            <div class="font-semibold group-hover:text-primary transition">${symbol}</div>
                            <div class="text-gray-500 text-xs">${s.name}</div>
                        </div>
                    </div>
                    <span class="${isGain ? 'bg-gain/10 text-gain' : 'bg-loss/10 text-loss'} text-xs font-semibold px-2.5 py-1 rounded-lg">
                        ${isGain ? '▲' : '▼'} ${Math.abs(s.change).toFixed(2)}%
                    </span>
                </div>
                <div class="flex items-end justify-between">
                    <span class="text-xl font-bold">$${s.price.toFixed(2)}</span>
                    <span class="text-gray-500 text-xs">Vol: ${(s.volume/1000000).toFixed(1)}M</span>
                </div>
            </a>
        `;
    }).join('');
    lucide.createIcons();
}

// ===== Chart Time Range Buttons =====
function initChartRangeButtons() {
    const container = document.getElementById('chartTimeRange');
    if (!container) return;
    container.querySelectorAll('button').forEach(btn => {
        btn.addEventListener('click', () => {
            container.querySelectorAll('button').forEach(b => {
                b.className = 'px-3 py-1 rounded-lg text-sm font-medium text-gray-400 hover:bg-white/5';
            });
            btn.className = 'px-3 py-1 rounded-lg text-sm font-medium bg-primary/10 text-primary';
        });
    });
}

// ===== Utility Functions =====
function generateChartData(points, min, max) {
    const data = [];
    let value = min + (max - min) / 2;
    for (let i = 0; i < points; i++) {
        value += (Math.random() - 0.48) * ((max - min) / points);
        value = Math.max(min, Math.min(max, value));
        data.push(parseFloat(value.toFixed(2)));
    }
    return data;
}

function formatNumber(num) {
    if (num >= 1e12) return (num / 1e12).toFixed(2) + 'T';
    if (num >= 1e9) return (num / 1e9).toFixed(2) + 'B';
    if (num >= 1e6) return (num / 1e6).toFixed(2) + 'M';
    if (num >= 1e3) return (num / 1e3).toFixed(2) + 'K';
    return num.toFixed(2);
}

function formatCurrency(num) {
    return '$' + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ===== Simulated Real-time Price Updates =====
function simulatePriceUpdates() {
    setInterval(() => {
        Object.keys(STOCK_DATA).forEach(symbol => {
            const stock = STOCK_DATA[symbol];
            const fluctuation = (Math.random() - 0.5) * 0.5;
            stock.price = parseFloat((stock.price + fluctuation).toFixed(2));
            stock.change = parseFloat((stock.change + (Math.random() - 0.5) * 0.1).toFixed(2));
        });
    }, 5000);
}

// Initialize price simulation
simulatePriceUpdates();