<?php
require_once 'config.php';

// Gunakan CockroachDB sebagai database utama
require_once 'database_cockroach.php';

class Database {
    private static $instance = null;
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = CockroachDB::getInstance();
        }
        return self::$instance;
    }
    
    // Proxy methods ke CockroachDB
    public static function __callStatic($name, $arguments) {
        $instance = self::getInstance();
        return call_user_func_array([$instance, $name], $arguments);
    }
}

// Helper functions untuk backward compatibility
function db_query($sql, $params = []) {
    return Database::getInstance()->query($sql, $params);
}

function db_fetch_all($sql, $params = []) {
    return Database::getInstance()->fetchAll($sql, $params);
}

function db_fetch_one($sql, $params = []) {
    return Database::getInstance()->fetchOne($sql, $params);
}

function db_insert($table, $data) {
    return Database::getInstance()->insert($table, $data);
}

function db_update($table, $data, $where, $where_params = []) {
    return Database::getInstance()->update($table, $data, $where, $where_params);
}

function db_delete($table, $where, $params = []) {
    return Database::getInstance()->delete($table, $where, $params);
}
?>