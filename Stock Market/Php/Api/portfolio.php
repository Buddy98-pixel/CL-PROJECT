<?php
/**
 * StockVault - Portfolio API
 * GET /php/api/portfolio.php - Get user portfolio
 * POST /php/api/portfolio.php - Add trade to portfolio
 */

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// Authenticate user
$userId = getAuthenticatedUser();
if (!$userId) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

try {
    $db = Database::getInstance()->getConnection();

    if ($method === 'GET') {
        // Get portfolio summary
        $stmt = $db->prepare("
            SELECT p.*, 
                   (SELECT SUM(h.shares * h.avg_cost) FROM holdings h WHERE h.portfolio_id = p.id) as total_invested,
                   (SELECT SUM(h.shares) FROM holdings h WHERE h.portfolio_id = p.id) as total_shares
            FROM portfolios p 
            WHERE p.user_id = ?
        ");
        $stmt->execute([$userId]);
        $portfolio = $stmt->fetch();

        // Get holdings
        $stmt = $db->prepare("
            SELECT h.*, s.name as stock_name, s.current_price, s.change_percent
            FROM holdings h
            LEFT JOIN stocks s ON h.symbol = s.symbol
            WHERE h.portfolio_id = ?
            ORDER BY h.created_at DESC
        ");
        $stmt->execute([$portfolio['id']]);
        $holdings = $stmt->fetchAll();

        // Get recent transactions
        $stmt = $db->prepare("
            SELECT * FROM transactions 
            WHERE portfolio_id = ? 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$portfolio['id']]);
        $transactions = $stmt->fetchAll();

        jsonResponse([
            'success' => true,
            'portfolio' => $portfolio,
            'holdings' => $holdings,
            'transactions' => $transactions,
        ]);

    } elseif ($method === 'POST') {
        // Add a trade
        $input = json_decode(file_get_contents('php://input'), true);
        
        $symbol = strtoupper(sanitize($input['symbol'] ?? ''));
        $type = sanitize($input['type'] ?? ''); // 'buy' or 'sell'
        $shares = intval($input['shares'] ?? 0);
        $price = floatval($input['price'] ?? 0);

        if (empty($symbol) || !in_array($type, ['buy', 'sell']) || $shares <= 0 || $price <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid trade data'], 400);
        }

        $total = $shares * $price;

        // Get portfolio
        $stmt = $db->prepare("SELECT * FROM portfolios WHERE user_id = ?");
        $stmt->execute([$userId]);
        $portfolio = $stmt->fetch();

        if ($type === 'buy') {
            // Check if enough cash
            if ($portfolio['cash_balance'] < $total) {
                jsonResponse(['success' => false, 'message' => 'Insufficient cash balance'], 400);
            }

            // Deduct cash
            $stmt = $db->prepare("UPDATE portfolios SET cash_balance = cash_balance - ? WHERE id = ?");
            $stmt->execute([$total, $portfolio['id']]);

            // Update or create holding
            $stmt = $db->prepare("SELECT * FROM holdings WHERE portfolio_id = ? AND symbol = ?");
            $stmt->execute([$portfolio['id'], $symbol]);
            $existing = $stmt->fetch();

            if ($existing) {
                $newShares = $existing['shares'] + $shares;
                $newAvgCost = (($existing['shares'] * $existing['avg_cost']) + $total) / $newShares;
                $stmt = $db->prepare("UPDATE holdings SET shares = ?, avg_cost = ? WHERE id = ?");
                $stmt->execute([$newShares, $newAvgCost, $existing['id']]);
            } else {
                $stmt = $db->prepare("
                    INSERT INTO holdings (portfolio_id, symbol, shares, avg_cost, created_at) 
                    VALUES (?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$portfolio['id'], $symbol, $shares, $price]);
            }

        } elseif ($type === 'sell') {
            // Check if enough shares
            $stmt = $db->prepare("SELECT * FROM holdings WHERE portfolio_id = ? AND symbol = ?");
            $stmt->execute([$portfolio['id'], $symbol]);
            $holding = $stmt->fetch();

            if (!$holding || $holding['shares'] < $shares) {
                jsonResponse(['success' => false, 'message' => 'Insufficient shares'], 400);
            }

            // Add cash
            $stmt = $db->prepare("UPDATE portfolios SET cash_balance = cash_balance + ? WHERE id = ?");
            $stmt->execute([$total, $portfolio['id']]);

            // Update holding
            $newShares = $holding['shares'] - $shares;
            if ($newShares === 0) {
                $stmt = $db->prepare("DELETE FROM holdings WHERE id = ?");
                $stmt->execute([$holding['id']]);
            } else {
                $stmt = $db->prepare("UPDATE holdings SET shares = ? WHERE id = ?");
                $stmt->execute([$newShares, $holding['id']]);
            }
        }

        // Record transaction
        $stmt = $db->prepare("
            INSERT INTO transactions (portfolio_id, symbol, type, shares, price, total, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$portfolio['id'], $symbol, $type, $shares, $price, $total]);

        jsonResponse([
            'success' => true,
            'message' => ucfirst($type) . " order executed successfully",
            'transaction' => [
                'symbol' => $symbol,
                'type' => $type,
                'shares' => $shares,
                'price' => $price,
                'total' => $total,
            ]
        ]);

    } else {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }

} catch (PDOException $e) {
    error_log("Portfolio error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An error occurred'], 500);
}