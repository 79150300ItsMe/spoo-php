<?php
/**
 * URL CRUD functions
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Create a shortened URL
 */
function createUrl(array $data, ?int $ownerId = null): array {
    $db = getDB();
    $longUrl = $data['long_url'] ?? $data['url'] ?? '';
    $alias = $data['alias'] ?? null;
    $password = $data['password'] ?? null;
    $blockBots = !empty($data['block_bots']) ? 1 : 0;
    $maxClicks = isset($data['max_clicks']) && $data['max_clicks'] > 0 ? (int)$data['max_clicks'] : null;
    $expireAfter = $data['expire_after'] ?? null;
    $privateStats = isset($data['private_stats']) ? ($data['private_stats'] ? 1 : 0) : ($ownerId ? 1 : 0);

    // Validate URL
    if (empty($longUrl) || !isValidUrl($longUrl)) {
        throw new InvalidArgumentException('URL is not allowed or invalid');
    }
    if (isSelfLink($longUrl)) {
        throw new InvalidArgumentException('Cannot shorten links to this domain');
    }

    // Handle alias
    if (!empty($alias)) {
        if (!isValidAlias($alias)) {
            throw new InvalidArgumentException('Alias contains invalid characters (use a-z, 0-9, _, -)');
        }
        $stmt = $db->prepare('SELECT COUNT(*) FROM urls WHERE alias = ?');
        $stmt->execute([$alias]);
        if ($stmt->fetchColumn() > 0) {
            throw new RuntimeException('Alias is already in use');
        }
    } else {
        $alias = generateUniqueAlias($db);
    }

    // Hash password
    $passwordHash = null;
    if (!empty($password)) {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters');
        }
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    }

    // Parse expiration
    $expireDt = null;
    if (!empty($expireAfter)) {
        if (is_numeric($expireAfter)) {
            $expireDt = date('Y-m-d H:i:s', (int)$expireAfter);
        } else {
            $expireDt = date('Y-m-d H:i:s', strtotime($expireAfter));
        }
        if ($expireDt && strtotime($expireDt) <= time()) {
            throw new InvalidArgumentException('Expiration must be in the future');
        }
    }

    $stmt = $db->prepare('
        INSERT INTO urls (alias, long_url, owner_id, password_hash, block_bots, max_clicks, expire_after, status, private_stats, creation_ip)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $alias, $longUrl, $ownerId, $passwordHash, $blockBots,
        $maxClicks, $expireDt, 'ACTIVE', $privateStats, getClientIP()
    ]);

    return [
        'id' => (int)$db->lastInsertId(),
        'alias' => $alias,
        'short_url' => APP_URL . '/' . $alias,
        'long_url' => $longUrl,
        'status' => 'ACTIVE',
        'created_at' => date('Y-m-d\TH:i:s\Z'),
    ];
}

/**
 * Find URL by alias
 */
function findUrlByAlias(string $alias): ?array {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM urls WHERE alias = ? LIMIT 1');
    $stmt->execute([$alias]);
    return $stmt->fetch() ?: null;
}

/**
 * Find URL by ID
 */
function findUrlById(int $id): ?array {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM urls WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * List URLs by owner with pagination
 */
function listUrlsByOwner(int $ownerId, array $params = []): array {
    $db = getDB();
    $page = max(1, (int)($params['page'] ?? 1));
    $pageSize = min(100, max(1, (int)($params['pageSize'] ?? 20)));
    $sortBy = in_array($params['sortBy'] ?? '', ['created_at', 'last_click', 'total_clicks']) ? $params['sortBy'] : 'created_at';
    $sortOrder = strtolower($params['sortOrder'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
    $offset = ($page - 1) * $pageSize;

    $where = ['owner_id = ?'];
    $binds = [$ownerId];

    // Filters
    $filter = [];
    if (!empty($params['filter'])) {
        $filter = is_string($params['filter']) ? json_decode($params['filter'], true) : $params['filter'];
    }
    if (!empty($filter['status'])) {
        $where[] = 'status = ?';
        $binds[] = $filter['status'];
    }
    if (!empty($filter['search'])) {
        $where[] = '(alias LIKE ? OR long_url LIKE ?)';
        $binds[] = '%' . $filter['search'] . '%';
        $binds[] = '%' . $filter['search'] . '%';
    }
    if (isset($filter['passwordSet'])) {
        $where[] = $filter['passwordSet'] ? 'password_hash IS NOT NULL' : 'password_hash IS NULL';
    }

    $whereSQL = implode(' AND ', $where);

    // Count
    $stmt = $db->prepare("SELECT COUNT(*) FROM urls WHERE $whereSQL");
    $stmt->execute($binds);
    $total = (int)$stmt->fetchColumn();

    // Fetch — need explicit int binding for LIMIT/OFFSET
    $stmt = $db->prepare("SELECT * FROM urls WHERE $whereSQL ORDER BY `$sortBy` $sortOrder LIMIT ? OFFSET ?");
    $paramIdx = 1;
    foreach ($binds as $b) {
        $stmt->bindValue($paramIdx++, $b);
    }
    $stmt->bindValue($paramIdx++, $pageSize, PDO::PARAM_INT);
    $stmt->bindValue($paramIdx++, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll();

    return [
        'items' => array_map(function($row) {
            $row['password_set'] = !empty($row['password_hash']);
            unset($row['password_hash'], $row['creation_ip']);
            return $row;
        }, $items),
        'page' => $page,
        'pageSize' => $pageSize,
        'total' => $total,
        'hasNext' => ($offset + count($items)) < $total,
        'sortBy' => $sortBy,
        'sortOrder' => strtolower($sortOrder) === 'asc' ? 'ascending' : 'descending',
    ];
}

/**
 * Update a URL
 */
function updateUrl(int $id, int $ownerId, array $data): array {
    $db = getDB();
    $existing = findUrlById($id);
    if (!$existing) throw new RuntimeException('URL not found');
    if ($existing['owner_id'] != $ownerId) throw new RuntimeException('Access denied');
    if ($existing['status'] === 'BLOCKED') throw new RuntimeException('Cannot modify a blocked URL');

    $sets = [];
    $binds = [];

    if (isset($data['long_url']) && isValidUrl($data['long_url'])) {
        $sets[] = 'long_url = ?'; $binds[] = $data['long_url'];
    }
    if (isset($data['alias']) && $data['alias'] !== $existing['alias']) {
        if (!isValidAlias($data['alias'])) throw new InvalidArgumentException('Invalid alias');
        $check = $db->prepare('SELECT COUNT(*) FROM urls WHERE alias = ? AND id != ?');
        $check->execute([$data['alias'], $id]);
        if ($check->fetchColumn() > 0) throw new RuntimeException('Alias already in use');
        $sets[] = 'alias = ?'; $binds[] = $data['alias'];
    }
    if (array_key_exists('password', $data)) {
        if (empty($data['password'])) {
            $sets[] = 'password_hash = NULL';
        } else {
            $sets[] = 'password_hash = ?'; $binds[] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
    }
    if (isset($data['max_clicks'])) {
        $val = (int)$data['max_clicks'];
        if ($val <= 0) { $sets[] = 'max_clicks = NULL'; }
        else { $sets[] = 'max_clicks = ?'; $binds[] = $val; }
    }
    if (isset($data['expire_after'])) {
        if (empty($data['expire_after'])) { $sets[] = 'expire_after = NULL'; }
        else { $sets[] = 'expire_after = ?'; $binds[] = date('Y-m-d H:i:s', strtotime($data['expire_after'])); }
    }
    if (isset($data['block_bots'])) {
        $sets[] = 'block_bots = ?'; $binds[] = $data['block_bots'] ? 1 : 0;
    }
    if (isset($data['private_stats'])) {
        $sets[] = 'private_stats = ?'; $binds[] = $data['private_stats'] ? 1 : 0;
    }
    if (isset($data['status']) && in_array($data['status'], ['ACTIVE', 'INACTIVE'])) {
        $sets[] = 'status = ?'; $binds[] = $data['status'];
    }

    if (empty($sets)) return $existing;

    $binds[] = $id;
    $db->prepare('UPDATE urls SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($binds);
    return findUrlById($id);
}

/**
 * Delete a URL
 */
function deleteUrl(int $id, int $ownerId): void {
    $db = getDB();
    $existing = findUrlById($id);
    if (!$existing) throw new RuntimeException('URL not found');
    if ($existing['owner_id'] != $ownerId) throw new RuntimeException('Access denied');
    if ($existing['status'] === 'BLOCKED') throw new RuntimeException('Cannot delete a blocked URL');
    $db->prepare('DELETE FROM urls WHERE id = ?')->execute([$id]);
}

/**
 * Record a click and update URL stats
 */
function recordClick(int $urlId, string $ip, string $userAgent, ?string $referer): void {
    $db = getDB();
    $parsed = parseUserAgent($userAgent);

    $db->prepare('
        INSERT INTO clicks (url_id, ip_address, user_agent, referer, browser, os, device_type)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ')->execute([$urlId, $ip, $userAgent, $referer, $parsed['browser'], $parsed['os'], $parsed['device_type']]);

    $db->prepare('UPDATE urls SET total_clicks = total_clicks + 1, last_click = NOW() WHERE id = ?')->execute([$urlId]);
}

/**
 * Check if URL is expired (time or clicks)
 */
function checkUrlExpiry(array $url): bool {
    if ($url['status'] !== 'ACTIVE') return true;
    if (!empty($url['expire_after']) && strtotime($url['expire_after']) <= time()) {
        $db = getDB();
        $db->prepare("UPDATE urls SET status = 'EXPIRED' WHERE id = ?")->execute([$url['id']]);
        return true;
    }
    if (!empty($url['max_clicks']) && $url['total_clicks'] >= $url['max_clicks']) {
        $db = getDB();
        $db->prepare("UPDATE urls SET status = 'EXPIRED' WHERE id = ?")->execute([$url['id']]);
        return true;
    }
    return false;
}
