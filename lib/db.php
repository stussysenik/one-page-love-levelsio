<?php
/**
 * Valoric — SQLite Database Layer
 * Mirrors the Drizzle schema: users, teams, team_members, apps, usage.
 */

declare(strict_types=1);

class ValoricDb {
    private static ?SQLite3 $instance = null;

    public static function connection(): SQLite3 {
        if (self::$instance) return self::$instance;

        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $db = new SQLite3(DB_PATH);
        $db->busyTimeout(5000);
        $db->exec('PRAGMA journal_mode=WAL;');
        $db->exec('PRAGMA foreign_keys=ON;');
        self::$instance = $db;
        return $db;
    }

    /** Idempotent schema install. Safe to call on every bootstrap. */
    public static function install(): void {
        $db = self::connection();
        $db->exec(<<<SQL
            CREATE TABLE IF NOT EXISTS users (
                id TEXT PRIMARY KEY,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                name TEXT,
                email_verified INTEGER NOT NULL DEFAULT 0,
                created_at INTEGER NOT NULL DEFAULT (strftime('%s','now') * 1000),
                updated_at INTEGER NOT NULL DEFAULT (strftime('%s','now') * 1000)
            );

            CREATE TABLE IF NOT EXISTS teams (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                owner_id TEXT NOT NULL REFERENCES users(id),
                plan TEXT NOT NULL DEFAULT 'free',
                stripe_customer_id TEXT,
                stripe_subscription_id TEXT,
                seats INTEGER NOT NULL DEFAULT 1,
                created_at INTEGER NOT NULL DEFAULT (strftime('%s','now') * 1000)
            );

            CREATE TABLE IF NOT EXISTS team_members (
                id TEXT PRIMARY KEY,
                team_id TEXT NOT NULL REFERENCES teams(id),
                user_id TEXT NOT NULL REFERENCES users(id),
                role TEXT NOT NULL DEFAULT 'member',
                invited_at INTEGER NOT NULL DEFAULT (strftime('%s','now') * 1000),
                joined_at INTEGER
            );
            CREATE UNIQUE INDEX IF NOT EXISTS idx_team_members_team_user
                ON team_members(team_id, user_id);

            CREATE TABLE IF NOT EXISTS apps (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL REFERENCES users(id),
                team_id TEXT REFERENCES teams(id),
                slug TEXT UNIQUE,
                brief TEXT NOT NULL,
                brief_hash TEXT NOT NULL,
                ir_hash TEXT NOT NULL,
                html_hash TEXT NOT NULL,
                signature TEXT NOT NULL,
                html TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'draft',
                deployed_url TEXT,
                created_at INTEGER NOT NULL DEFAULT (strftime('%s','now') * 1000),
                updated_at INTEGER NOT NULL DEFAULT (strftime('%s','now') * 1000)
            );
            CREATE UNIQUE INDEX IF NOT EXISTS idx_apps_slug ON apps(slug);
            CREATE INDEX IF NOT EXISTS idx_apps_user ON apps(user_id);
            CREATE INDEX IF NOT EXISTS idx_apps_brief_hash ON apps(brief_hash);

            CREATE TABLE IF NOT EXISTS usage (
                id TEXT PRIMARY KEY,
                user_id TEXT NOT NULL REFERENCES users(id),
                month TEXT NOT NULL,
                generations INTEGER NOT NULL DEFAULT 0,
                deployments INTEGER NOT NULL DEFAULT 0
            );
            CREATE UNIQUE INDEX IF NOT EXISTS idx_usage_user_month
                ON usage(user_id, month);
        SQL);
    }
}
