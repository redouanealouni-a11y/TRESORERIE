<?php

/**
 * Classe Database adaptée pour supporter SQLite en mode test
 */
class Database
{
    /**
     * @var Database|null The single instance of the Database class.
     */
    private static $instance = null;

    /**
     * @var PDO The PDO connection object.
     */
    private $connection;

    /**
     * Private constructor to prevent direct instantiation.
     * Establishes the database connection.
     */
    private function __construct()
    {
        try {
            // Vérifier si nous sommes en mode test (fichier config_test.php inclus)
            if (defined('DB_TYPE') && DB_TYPE === 'sqlite') {
                $dsn = "sqlite:" . DB_PATH;
                $this->connection = new PDO($dsn, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } else {
                // Configuration PostgreSQL normale
                $dsn = sprintf(
                    "pgsql:host=%s;port=%s;dbname=%s",
                    DB_HOST,
                    DB_PORT,
                    DB_NAME
                );

                $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);

                $this->connection->exec("SET search_path TO public");
            }

        } catch (PDOException $e) {
            // In a real app, you might want a more sophisticated error page.
            // For this API, dying is acceptable for a fatal DB connection error.
            handleError("Erreur de connexion à la base de données : " . $e->getMessage(), 503);
        }
    }

    /**
     * Gets the single instance of the Database class.
     *
     * @return Database The singleton instance.
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Gets the PDO connection object.
     *
     * @return PDO The PDO connection object.
     */
    public function getConnection()
    {
        return $this->connection;
    }

    /**
     * Executes a query and returns the result.
     *
     * @param string $query The SQL query to execute.
     * @param array $params The parameters to bind to the query.
     * @return PDOStatement The result of the query.
     */
    public function query($query, $params = [])
    {
        try {
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            handleError("Erreur de requête SQL : " . $e->getMessage(), 500);
        }
    }

    /**
     * Executes a query and returns all results.
     *
     * @param string $query The SQL query to execute.
     * @param array $params The parameters to bind to the query.
     * @return array All results from the query.
     */
    public function queryAll($query, $params = [])
    {
        return $this->query($query, $params)->fetchAll();
    }

    /**
     * Executes a query and returns the first result.
     *
     * @param string $query The SQL query to execute.
     * @param array $params The parameters to bind to the query.
     * @return array|false The first result from the query or false if no result.
     */
    public function queryOne($query, $params = [])
    {
        return $this->query($query, $params)->fetch();
    }

    /**
     * Executes an INSERT query and returns the last insert ID.
     *
     * @param string $query The SQL query to execute.
     * @param array $params The parameters to bind to the query.
     * @return string The last insert ID.
     */
    public function insert($query, $params = [])
    {
        $this->query($query, $params);
        return $this->connection->lastInsertId();
    }

    /**
     * Executes an UPDATE or DELETE query and returns the number of affected rows.
     *
     * @param string $query The SQL query to execute.
     * @param array $params The parameters to bind to the query.
     * @return int The number of affected rows.
     */
    public function execute($query, $params = [])
    {
        return $this->query($query, $params)->rowCount();
    }

    /**
     * Starts a database transaction.
     *
     * @return bool True if the transaction was started successfully.
     */
    public function beginTransaction()
    {
        return $this->connection->beginTransaction();
    }

    /**
     * Commits a database transaction.
     *
     * @return bool True if the transaction was committed successfully.
     */
    public function commit()
    {
        return $this->connection->commit();
    }

    /**
     * Rolls back a database transaction.
     *
     * @return bool True if the transaction was rolled back successfully.
     */
    public function rollback()
    {
        return $this->connection->rollback();
    }

    /**
     * Checks if a table exists in the database.
     *
     * @param string $tableName The name of the table to check.
     * @return bool True if the table exists, false otherwise.
     */
    public function tableExists($tableName)
    {
        try {
            if (defined('DB_TYPE') && DB_TYPE === 'sqlite') {
                $query = "SELECT name FROM sqlite_master WHERE type='table' AND name=?";
            } else {
                $query = "SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = ?)";
            }
            
            $result = $this->queryOne($query, [$tableName]);
            
            if (defined('DB_TYPE') && DB_TYPE === 'sqlite') {
                return $result !== false;
            } else {
                return $result['exists'] ?? false;
            }
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Gets the list of tables in the database.
     *
     * @return array The list of tables.
     */
    public function getTables()
    {
        try {
            if (defined('DB_TYPE') && DB_TYPE === 'sqlite') {
                $query = "SELECT name FROM sqlite_master WHERE type='table' ORDER BY name";
                $tables = $this->queryAll($query);
                return array_column($tables, 'name');
            } else {
                $query = "SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' ORDER BY table_name";
                $tables = $this->queryAll($query);
                return array_column($tables, 'table_name');
            }
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Prevents cloning of the instance.
     */
    private function __clone() {}

    /**
     * Prevents unserialization of the instance.
     */
    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize a singleton.");
    }
}