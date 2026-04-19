<?php
/**
 * StockVault - Stocks API
 * GET /php/api/stocks.php - Get stock list
 * GET /php/api/stocks.php?symbol=AAPL - Get specific stock
 */

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

try {
    $db = Database::getInstance()->getConnection();
    $symbol = sanitize($_GET['symbol'] ?? '');
    $search = sanitize($_GET['search'] ?? '');
    $sector = sanitize($_GET['sector'] ?? '');
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = min(50, max(1, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;

    if ($symbol) {
        // Get specific stock
        $stmt = $db->prepare("
            SELECT s.*, 
                   (SELECT COUNT(*) FROM watchlist w WHERE w.symbol = s.symbol) as watchers
            FROM stocks s 
            WHERE s.symbol = ?
        ");
        $stmt->execute([$symbol]);
        $stock = $stmt->fetch();

        if (!$stock) {
            jsonResponse(['success' => false, 'message' => 'Stock not found'], 404);
        }

        // Get price history (last 30 days)
        $stmt = $db->prepare("
            SELECT date, open, high, low, close, volume 
            FROM stock_prices 
            WHERE symbol = ? 
            ORDER BY date DESC 
            LIMIT 30
        ");
        $stmt->execute([$symbol]);
        $priceHistory = $stmt->fetchAll();

        // Get related news
        $stmt = $db->prepare("
            SELECT * FROM news 
            WHERE symbol = ? 
            ORDER BY published_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$symbol]);
        $news = $stmt->fetchAll();

        jsonResponse([
            'success' => true,
            'stock' => $stock,
            'priceHistory' => array_reverse($priceHistory),
            'news' => $news,
        ]);

    } else {
        // Get stock list with filters
        $where = [];
        $params = [];

        if ($search) {
            $where[] = "(s.symbol LIKE ? OR s.name LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        if ($sector) {
            $where[] = "s.sector = ?";
            $params[] = $sector;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        // Get total count
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM stocks s $whereClause");
        $stmt->execute($params);
        $total = $stmt->fetch()['total'];

        // Get stocks
        $stmt = $db->prepare("
            SELECT s.symbol, s.name, s.current_price, s.change_percent, s.volume, s.market_cap, s.sector 
            FROM stocks s 
            $whereClause
            ORDER BY s.volume DESC 
            LIMIT $limit OFFSET $offset
        ");
        $stmt->execute($params);
        $stocks = $stmt->fetchAll();

        jsonResponse([
            'success' => true,
            'stocks' => $stocks,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit),
            ]
        ]);
    }

} catch (PDOException $e) {
    error_log("Stocks API error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An error occurred'], 500);
}