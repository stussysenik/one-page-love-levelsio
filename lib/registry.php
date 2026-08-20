<?php
/**
 * Valoric Registry — App Management Layer
 * SQLite-backed. Same interface as the TS version.
 * set, get, findByBrief, list, listByUser, count, delete, + get_user.
 */

declare(strict_types=1);

class Registry {
    private SQLite3 $db;

    public function __construct() {
        $this->db = ValoricDb::connection();
    }

    public function set(array $entry): void {
        $stmt = $this->db->prepare(<<<SQL
            INSERT INTO apps (id, user_id, team_id, brief, brief_hash, ir_hash, html_hash, signature, slug, html, status, deployed_url, created_at, updated_at)
            VALUES (:id, :user_id, :team_id, :brief, :brief_hash, :ir_hash, :html_hash, :signature, :slug, :html, :status, :deployed_url, :created_at, :updated_at)
            ON CONFLICT(id) DO UPDATE SET
                team_id = excluded.team_id,
                slug = excluded.slug,
                status = excluded.status,
                deployed_url = excluded.deployed_url,
                updated_at = excluded.updated_at
        SQL);
        $stmt->bindValue(':id', $entry['app_id'], SQLITE3_TEXT);
        $stmt->bindValue(':user_id', $entry['user_id'], SQLITE3_TEXT);
        $stmt->bindValue(':team_id', $entry['team_id'], SQLITE3_TEXT);
        $stmt->bindValue(':brief', $entry['brief'], SQLITE3_TEXT);
        $stmt->bindValue(':brief_hash', $entry['brief_hash'], SQLITE3_TEXT);
        $stmt->bindValue(':ir_hash', $entry['ir_hash'], SQLITE3_TEXT);
        $stmt->bindValue(':html_hash', $entry['html_hash'], SQLITE3_TEXT);
        $stmt->bindValue(':signature', $entry['signature'], SQLITE3_TEXT);
        $stmt->bindValue(':slug', $entry['slug'], SQLITE3_TEXT);
        $stmt->bindValue(':html', $entry['html'], SQLITE3_TEXT);
        $stmt->bindValue(':status', $entry['status'], SQLITE3_TEXT);
        $deployedUrl = (isset($entry['url']) && str_starts_with($entry['url'], 'http')) ? $entry['url'] : null;
        $stmt->bindValue(':deployed_url', $deployedUrl, SQLITE3_TEXT);
        $stmt->bindValue(':created_at', $entry['created_at'], SQLITE3_INTEGER);
        $stmt->bindValue(':updated_at', (int)(microtime(true) * 1000), SQLITE3_INTEGER);
        $stmt->execute();
    }

    public function get(string $appId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM apps WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $appId, SQLITE3_TEXT);
        $res = $stmt->execute();
        $row = $res->fetchArray(SQLITE3_ASSOC);
        return $row ?: null;
    }

    public function findByBrief(string $briefHash): array {
        $stmt = $this->db->prepare('SELECT * FROM apps WHERE brief_hash = :bh');
        $stmt->bindValue(':bh', $briefHash, SQLITE3_TEXT);
        $res = $stmt->execute();
        $out = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $out[] = $row;
        return $out;
    }

    public function list(int $limit = 100): array {
        $stmt = $this->db->prepare('SELECT * FROM apps ORDER BY created_at DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $out = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $out[] = $row;
        return $out;
    }

    public function listByUser(string $userId, int $limit = 100): array {
        $stmt = $this->db->prepare('SELECT * FROM apps WHERE user_id = :uid ORDER BY created_at DESC LIMIT :lim');
        $stmt->bindValue(':uid', $userId, SQLITE3_TEXT);
        $stmt->bindValue(':lim', $limit, SQLITE3_INTEGER);
        $res = $stmt->execute();
        $out = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) $out[] = $row;
        return $out;
    }

    public function count(): int {
        $res = $this->db->query('SELECT COUNT(*) FROM apps');
        $row = $res->fetchArray(SQLITE3_NUM);
        return (int) $row[0];
    }

    public function delete(string $appId): bool {
        $stmt = $this->db->prepare('DELETE FROM apps WHERE id = :id');
        $stmt->bindValue(':id', $appId, SQLITE3_TEXT);
        $stmt->execute();
        return $this->db->changes() > 0;
    }

    public function findBySlug(string $slug): ?array {
        $stmt = $this->db->prepare('SELECT * FROM apps WHERE slug = :slug LIMIT 1');
        $stmt->bindValue(':slug', $slug, SQLITE3_TEXT);
        $res = $stmt->execute();
        $row = $res->fetchArray(SQLITE3_ASSOC);
        return $row ?: null;
    }

    // === User lookups (auth support) ===
    public function get_user(string $userId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $userId, SQLITE3_TEXT);
        $res = $stmt->execute();
        $user = $res->fetchArray(SQLITE3_ASSOC);
        if (!$user) return null;
        // attach plan from owning team
        $team = $this->db->querySingle(
            "SELECT id, plan FROM teams WHERE owner_id = '{$this->db->escapeString($userId)}' LIMIT 1",
            true
        );
        $user['plan'] = ($team && ($team['plan'] ?? '') === 'pro') ? 'pro' : 'free';
        $user['team_id'] = $team['id'] ?? null;
        return $user;
    }

    public function get_user_by_email(string $email): ?array {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->bindValue(':email', strtolower(trim($email)), SQLITE3_TEXT);
        $res = $stmt->execute();
        return $res->fetchArray(SQLITE3_ASSOC) ?: null;
    }
}
