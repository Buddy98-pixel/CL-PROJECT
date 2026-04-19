-- StockVault Database Schema
-- Run this SQL to create the database and tables

CREATE DATABASE IF NOT EXISTS stockvault_db 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE stockvault_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(500) DEFAULT NULL,
    last_login DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- Portfolios table
CREATE TABLE IF NOT EXISTS portfolios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    name VARCHAR(100) NOT NULL DEFAULT 'Main Portfolio',
    cash_balance DECIMAL(15, 2) NOT NULL DEFAULT 100000.00,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Stocks table
CREATE TABLE IF NOT EXISTS stocks (
    symbol VARCHAR(10) PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    sector VARCHAR(100) DEFAULT NULL,
    current_price DECIMAL(12, 2) NOT NULL DEFAULT 0,
    change_percent DECIMAL(8, 4) NOT NULL DEFAULT 0,
    volume BIGINT DEFAULT 0,
    market_cap BIGINT DEFAULT 0,
    pe_ratio DECIMAL(10, 2) DEFAULT NULL,
    eps DECIMAL(10, 4) DEFAULT NULL,
    dividend_yield DECIMAL(6, 4) DEFAULT NULL,
    high_52week DECIMAL(12, 2) DEFAULT NULL,
    low_52week DECIMAL(12, 2) DEFAULT NULL,
    avg_volume BIGINT DEFAULT 0,
    about TEXT DEFAULT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_sector (sector),
    INDEX idx_change (change_percent)
) ENGINE=InnoDB;

-- Holdings table (user's stock positions)
CREATE TABLE IF NOT EXISTS holdings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    portfolio_id INT NOT NULL,
    symbol VARCHAR(10) NOT NULL,
    shares INT NOT NULL DEFAULT 0,
    avg_cost DECIMAL(12, 4) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (portfolio_id) REFERENCES portfolios(id) ON DELETE CASCADE,
    UNIQUE KEY unique_holding (portfolio_id, symbol),
    INDEX idx_portfolio (portfolio_id)
) ENGINE=InnoDB;

-- Transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    portfolio_id INT NOT NULL,
    symbol VARCHAR(10) NOT NULL,
    type ENUM('buy', 'sell', 'dividend') NOT NULL,
    shares INT NOT NULL DEFAULT 0,
    price DECIMAL(12, 4) NOT NULL DEFAULT 0,
    total DECIMAL(15, 2) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (portfolio_id) REFERENCES portfolios(id) ON DELETE CASCADE,
    INDEX idx_portfolio (portfolio_id),
    INDEX idx_symbol (symbol),
    INDEX idx_date (created_at)
) ENGINE=InnoDB;

-- Watchlist table
CREATE TABLE IF NOT EXISTS watchlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) NOT NULL,
    symbol VARCHAR(10) NOT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_watch (user_id, symbol),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Stock Prices table (historical data)
CREATE TABLE IF NOT EXISTS stock_prices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    symbol VARCHAR(10) NOT NULL,
    date DATE NOT NULL,
    open DECIMAL(12, 4) NOT NULL,
    high DECIMAL(12, 4) NOT NULL,
    low DECIMAL(12, 4) NOT NULL,
    close DECIMAL(12, 4) NOT NULL,
    volume BIGINT DEFAULT 0,
    
    FOREIGN KEY (symbol) REFERENCES stocks(symbol) ON DELETE CASCADE,
    UNIQUE KEY unique_price (symbol, date),
    INDEX idx_symbol_date (symbol, date)
) ENGINE=InnoDB;

-- News table
CREATE TABLE IF NOT EXISTS news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    symbol VARCHAR(10) DEFAULT NULL,
    title VARCHAR(500) NOT NULL,
    content TEXT DEFAULT NULL,
    source VARCHAR(100) DEFAULT NULL,
    url VARCHAR(1000) DEFAULT NULL,
    published_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_symbol (symbol),
    INDEX idx_published (published_at)
) ENGINE=InnoDB;

-- Insert sample stock data
INSERT IGNORE INTO stocks (symbol, name, sector, current_price, change_percent, volume, market_cap, pe_ratio, eps, dividend_yield, about) VALUES
('AAPL', 'Apple Inc.', 'Technology', 178.50, 1.82, 54200000, 2800000000000, 28.50, 6.26, 0.52, 'Apple Inc. designs, manufactures, and markets smartphones, personal computers, tablets, wearables, and accessories worldwide.'),
('MSFT', 'Microsoft Corp.', 'Technology', 342.15, 2.45, 23400000, 2540000000000, 32.80, 10.43, 0.82, 'Microsoft Corporation develops, licenses, and supports software, services, devices, and solutions worldwide.'),
('GOOGL', 'Alphabet Inc.', 'Technology', 132.40, -0.87, 28700000, 1650000000000, 24.10, 5.50, 0.00, 'Alphabet Inc. offers various products and platforms including Google Search, YouTube, and Cloud.'),
('AMZN', 'Amazon.com Inc.', 'Consumer', 148.60, 1.23, 45600000, 1530000000000, 58.20, 2.55, 0.00, 'Amazon.com, Inc. engages in the retail sale of consumer products and subscription services.'),
('NVDA', 'NVIDIA Corp.', 'Technology', 520.80, 4.56, 41200000, 1280000000000, 65.30, 7.97, 0.04, 'NVIDIA Corporation provides graphics, compute, and networking solutions.'),
('TSLA', 'Tesla Inc.', 'Consumer', 218.30, -2.34, 89300000, 692000000000, 72.10, 3.03, 0.00, 'Tesla, Inc. designs, develops, manufactures, and sells electric vehicles and energy systems.'),
('META', 'Meta Platforms', 'Technology', 375.20, 2.45, 18900000, 962000000000, 23.60, 15.90, 0.42, 'Meta Platforms develops products that enable people to connect through social media and VR.'),
('JPM', 'JPMorgan Chase