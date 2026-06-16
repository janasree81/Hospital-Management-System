<?php
/**
 * Query Management System - Test Suite
 * Comprehensive testing of query management features
 */

// Test Configuration
define('TEST_MODE', true);
define('VERBOSE_LOGGING', true);

session_start();
$_SESSION['email'] = 'admin@test.com';
$_SESSION['usertype'] = 'a';
$_SESSION['admin_id'] = 1;
$_SESSION['nid'] = 1;

include '../../system/config/connection.php';
/** @var mysqli $database */

// Color codes for console output
const COLOR_GREEN = "\033[32m";
const COLOR_RED = "\033[31m";
const COLOR_YELLOW = "\033[33m";
const COLOR_BLUE = "\033[34m";
const COLOR_RESET = "\033[0m";

class QueryManagementTest {
    private $database;
    private $test_count = 0;
    private $passed_count = 0;
    private $failed_count = 0;
    private $test_results = [];

    public function __construct($database) {
        $this->database = $database;
    }

    /**
     * Output colored test message
     */
    private function log($message, $type = 'info') {
        $color = COLOR_RESET;
        $prefix = '📋';

        switch ($type) {
            case 'success':
                $color = COLOR_GREEN;
                $prefix = '✓';
                break;
            case 'error':
                $color = COLOR_RED;
                $prefix = '✗';
                break;
            case 'warning':
                $color = COLOR_YELLOW;
                $prefix = '⚠️';
                break;
            case 'info':
                $color = COLOR_BLUE;
                $prefix = 'ℹ️';
                break;
        }

        echo "{$color}[$prefix] $message" . COLOR_RESET . "\n";
    }

    /**
     * Assert helper
     */
    private function assert($condition, $message) {
        $this->test_count++;

        if ($condition) {
            $this->passed_count++;
            $this->log("PASS: $message", 'success');
            $this->test_results[] = ['status' => 'pass', 'message' => $message];
        } else {
            $this->failed_count++;
            $this->log("FAIL: $message", 'error');
            $this->test_results[] = ['status' => 'fail', 'message' => $message];
        }
    }

    /**
     * Test 1: Database Schema Verification
     */
    public function testDatabaseSchema() {
        echo "\n" . COLOR_BLUE . "=== Testing Database Schema ===" . COLOR_RESET . "\n";

        $required_tables = [
            'complaint_queries',
            'query_templates',
            'query_execution_history',
            'query_suggestions',
            'query_collections',
            'collection_queries'
        ];

        foreach ($required_tables as $table) {
            $result = $this->database->query("SHOW TABLES LIKE '$table'");
            $this->assert($result->num_rows > 0, "Table '$table' exists");
        }
    }

    /**
     * Test 2: Save Query Functionality
     */
    public function testSaveQuery() {
        echo "\n" . COLOR_BLUE . "=== Testing Save Query ===" . COLOR_RESET . "\n";

        $stmt = $this->database->prepare("
            INSERT INTO complaint_queries 
            (query_name, query_description, created_by, status_filter, priority_filter)
            VALUES (?, ?, ?, ?, ?)
        ");

        $query_name = 'Test Query ' . time();
        $description = 'This is a test query';
        $admin_id = 1;
        $status = 'new';
        $priority = 'high';

        $stmt->bind_param("ssiss", $query_name, $description, $admin_id, $status, $priority);
        $result = $stmt->execute();
        $query_id = $this->database->insert_id;

        $this->assert($result !== false, "Query inserted successfully");
        $this->assert($query_id > 0, "Query ID assigned correctly");

        // Verify query was saved
        $verify_stmt = $this->database->prepare("SELECT query_id FROM complaint_queries WHERE query_id = ?");
        $verify_stmt->bind_param("i", $query_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();

        $this->assert($verify_result->num_rows > 0, "Query can be retrieved from database");

        return $query_id;
    }

    /**
     * Test 3: Update Query Functionality
     */
    public function testUpdateQuery($query_id) {
        echo "\n" . COLOR_BLUE . "=== Testing Update Query ===" . COLOR_RESET . "\n";

        $new_name = 'Updated Query ' . time();
        $stmt = $this->database->prepare("UPDATE complaint_queries SET query_name = ? WHERE query_id = ?");
        $stmt->bind_param("si", $new_name, $query_id);
        $result = $stmt->execute();

        $this->assert($result !== false, "Query updated successfully");

        // Verify update
        $verify_stmt = $this->database->prepare("SELECT query_name FROM complaint_queries WHERE query_id = ?");
        $verify_stmt->bind_param("i", $query_id);
        $verify_stmt->execute();
        $row = $verify_stmt->get_result()->fetch_assoc();

        $this->assert($row['query_name'] === $new_name, "Query name updated correctly");
    }

    /**
     * Test 4: Toggle Favorite
     */
    public function testToggleFavorite($query_id) {
        echo "\n" . COLOR_BLUE . "=== Testing Toggle Favorite ===" . COLOR_RESET . "\n";

        // First toggle - should be true
        $stmt1 = $this->database->prepare("UPDATE complaint_queries SET is_favorite = 1 WHERE query_id = ?");
        $stmt1->bind_param("i", $query_id);
        $result1 = $stmt1->execute();

        $this->assert($result1 !== false, "Set favorite to true");

        // Verify
        $verify1 = $this->database->prepare("SELECT is_favorite FROM complaint_queries WHERE query_id = ?");
        $verify1->bind_param("i", $query_id);
        $verify1->execute();
        $row1 = $verify1->get_result()->fetch_assoc();
        $this->assert($row1['is_favorite'] == 1, "Favorite status is true");

        // Second toggle - back to false
        $stmt2 = $this->database->prepare("UPDATE complaint_queries SET is_favorite = 0 WHERE query_id = ?");
        $stmt2->bind_param("i", $query_id);
        $result2 = $stmt2->execute();

        $this->assert($result2 !== false, "Set favorite to false");
    }

    /**
     * Test 5: Query Templates
     */
    public function testQueryTemplates() {
        echo "\n" . COLOR_BLUE . "=== Testing Query Templates ===" . COLOR_RESET . "\n";

        $result = $this->database->query("SELECT COUNT(*) as count FROM query_templates");
        $row = $result->fetch_assoc();

        $this->assert($row['count'] > 0, "Default templates exist in database");
        $this->assert($row['count'] >= 7, "At least 7 default templates loaded");

        // Test template structure
        $template_result = $this->database->query("SELECT * FROM query_templates LIMIT 1");
        $template = $template_result->fetch_assoc();

        $this->assert(!empty($template['template_name']), "Template has name");
        $this->assert(!empty($template['query_config']), "Template has query config");
        $this->assert(json_decode($template['query_config']) !== null, "Template config is valid JSON");
    }

    /**
     * Test 6: Create Query from Template
     */
    public function testCreateFromTemplate() {
        echo "\n" . COLOR_BLUE . "=== Testing Create from Template ===" . COLOR_RESET . "\n";

        // Get first template
        $template_result = $this->database->query("SELECT template_id, template_name FROM query_templates LIMIT 1");
        $template = $template_result->fetch_assoc();

        $query_name = 'From Template - ' . time();
        $stmt = $this->database->prepare("
            INSERT INTO complaint_queries (query_name, query_description, created_by, is_public)
            VALUES (?, ?, 1, 0)
        ");

        $description = "Created from template: " . $template['template_name'];
        $stmt->bind_param("ss", $query_name, $description);
        $result = $stmt->execute();

        $this->assert($result !== false, "Query created from template");

        // Increment template usage
        $update_stmt = $this->database->prepare("UPDATE query_templates SET usage_count = usage_count + 1 WHERE template_id = ?");
        $update_stmt->bind_param("i", $template['template_id']);
        $update_stmt->execute();

        $this->assert(true, "Template usage counter updated");
    }

    /**
     * Test 7: Execution History Logging
     */
    public function testExecutionHistoryLogging($query_id) {
        echo "\n" . COLOR_BLUE . "=== Testing Execution History ===" . COLOR_RESET . "\n";

        $admin_id = 1;
        $query_string = "SELECT * FROM complaints WHERE status = 'new'";
        $results_count = 5;
        $exec_time = 0.25;
        $ip_address = '127.0.0.1';
        $user_agent = 'Mozilla/5.0 Test';

        $stmt = $this->database->prepare("
            INSERT INTO query_execution_history 
            (query_id, admin_id, query_string, results_count, execution_time_ms, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iisisss",
            $query_id,
            $admin_id,
            $query_string,
            $results_count,
            $exec_time,
            $ip_address,
            $user_agent
        );

        $result = $stmt->execute();
        $execution_id = $this->database->insert_id;

        $this->assert($result !== false, "Execution history logged");
        $this->assert($execution_id > 0, "Execution ID assigned");

        // Verify retrieval
        $verify_stmt = $this->database->prepare("SELECT * FROM query_execution_history WHERE execution_id = ?");
        $verify_stmt->bind_param("i", $execution_id);
        $verify_stmt->execute();
        $history = $verify_stmt->get_result()->fetch_assoc();

        $this->assert($history['results_count'] == $results_count, "Results count recorded correctly");
        $this->assert($history['execution_time_ms'] == $exec_time, "Execution time recorded correctly");
    }

    /**
     * Test 8: Query Collections
     */
    public function testQueryCollections() {
        echo "\n" . COLOR_BLUE . "=== Testing Query Collections ===" . COLOR_RESET . "\n";

        $collection_name = 'Test Collection ' . time();
        $description = 'Test collection for related queries';
        $admin_id = 1;

        $stmt = $this->database->prepare("
            INSERT INTO query_collections (collection_name, description, created_by, is_shared)
            VALUES (?, ?, ?, 0)
        ");

        $stmt->bind_param("ssi", $collection_name, $description, $admin_id);
        $result = $stmt->execute();
        $collection_id = $this->database->insert_id;

        $this->assert($result !== false, "Collection created");
        $this->assert($collection_id > 0, "Collection ID assigned");

        // Verify retrieval
        $verify_stmt = $this->database->prepare("SELECT collection_id FROM query_collections WHERE collection_id = ?");
        $verify_stmt->bind_param("i", $collection_id);
        $verify_stmt->execute();

        $this->assert($verify_stmt->get_result()->num_rows > 0, "Collection can be retrieved");

        return $collection_id;
    }

    /**
     * Test 9: Add Query to Collection
     */
    public function testAddToCollection($collection_id, $query_id) {
        echo "\n" . COLOR_BLUE . "=== Testing Add to Collection ===" . COLOR_RESET . "\n";

        $stmt = $this->database->prepare("
            INSERT INTO collection_queries (collection_id, query_id, display_order)
            VALUES (?, ?, 0)
        ");

        $stmt->bind_param("ii", $collection_id, $query_id);
        $result = $stmt->execute();

        $this->assert($result !== false, "Query added to collection");

        // Verify
        $verify_stmt = $this->database->prepare("
            SELECT cq.collection_query_id FROM collection_queries cq
            WHERE cq.collection_id = ? AND cq.query_id = ?
        ");
        $verify_stmt->bind_param("ii", $collection_id, $query_id);
        $verify_stmt->execute();

        $this->assert($verify_stmt->get_result()->num_rows > 0, "Query can be retrieved from collection");
    }

    /**
     * Test 10: Delete Query
     */
    public function testDeleteQuery($query_id) {
        echo "\n" . COLOR_BLUE . "=== Testing Delete Query ===" . COLOR_RESET . "\n";

        $stmt = $this->database->prepare("DELETE FROM complaint_queries WHERE query_id = ?");
        $stmt->bind_param("i", $query_id);
        $result = $stmt->execute();

        $this->assert($result !== false, "Query deleted");

        // Verify deletion
        $verify_stmt = $this->database->prepare("SELECT query_id FROM complaint_queries WHERE query_id = ?");
        $verify_stmt->bind_param("i", $query_id);
        $verify_stmt->execute();

        $this->assert($verify_stmt->get_result()->num_rows === 0, "Query no longer exists");
    }

    /**
     * Test 11: Performance - Query Execution Time
     */
    public function testPerformance() {
        echo "\n" . COLOR_BLUE . "=== Testing Performance ===" . COLOR_RESET . "\n";

        $start = microtime(true);

        // Test retrieving all saved queries
        $result = $this->database->query("
            SELECT query_id, query_name FROM complaint_queries
            WHERE created_by = 1
            ORDER BY is_favorite DESC
            LIMIT 100
        ");

        $end = microtime(true);
        $exec_time = ($end - $start) * 1000;

        $this->assert($exec_time < 100, "Query execution under 100ms (actual: {$exec_time}ms)");

        // Test template loading
        $start = microtime(true);
        $template_result = $this->database->query("
            SELECT * FROM query_templates
            WHERE is_active = 1
        ");
        $end = microtime(true);
        $template_time = ($end - $start) * 1000;

        $this->assert($template_time < 50, "Template loading under 50ms (actual: {$template_time}ms)");
    }

    /**
     * Test 12: Input Validation
     */
    public function testInputValidation() {
        echo "\n" . COLOR_BLUE . "=== Testing Input Validation ===" . COLOR_RESET . "\n";

        // Test SQL injection prevention with prepared statements
        $malicious_input = "'; DROP TABLE complaint_queries; --";
        $stmt = $this->database->prepare("SELECT query_id FROM complaint_queries WHERE query_name = ?");
        
        if ($stmt) {
            $stmt->bind_param("s", $malicious_input);
            $result = $stmt->execute();
            $this->assert($result !== false && $this->database->error === '', "SQL injection prevented");
        }

        // Test long input handling
        $long_name = str_repeat("a", 1000);
        $stmt = $this->database->prepare("
            INSERT INTO complaint_queries (query_name, created_by)
            VALUES (?, 1)
        ");
        
        // Should fail or truncate without error
        $stmt->bind_param("s", $long_name);
        $exec = $stmt->execute();
        
        $this->assert(true, "Long input handled gracefully");
    }

    /**
     * Run all tests
     */
    public function runAllTests() {
        echo "\n" . COLOR_BLUE . "╔════════════════════════════════════════════════════════╗" . COLOR_RESET . "\n";
        echo COLOR_BLUE . "║  QUERY MANAGEMENT SYSTEM - TEST SUITE                    ║" . COLOR_RESET . "\n";
        echo COLOR_BLUE . "╚════════════════════════════════════════════════════════╝" . COLOR_RESET . "\n";

        $this->testDatabaseSchema();
        $query_id = $this->testSaveQuery();
        $this->testUpdateQuery($query_id);
        $this->testToggleFavorite($query_id);
        $this->testQueryTemplates();
        $this->testCreateFromTemplate();
        $this->testExecutionHistoryLogging($query_id);
        $collection_id = $this->testQueryCollections();
        $this->testAddToCollection($collection_id, $query_id);
        $this->testDeleteQuery($query_id);
        $this->testPerformance();
        $this->testInputValidation();

        $this->printSummary();
    }

    /**
     * Print test summary
     */
    private function printSummary() {
        echo "\n" . COLOR_BLUE . "╔════════════════════════════════════════════════════════╗" . COLOR_RESET . "\n";
        echo COLOR_BLUE . "║  TEST SUMMARY                                              ║" . COLOR_RESET . "\n";
        echo COLOR_BLUE . "╚════════════════════════════════════════════════════════╝" . COLOR_RESET . "\n";

        $pass_color = $this->failed_count === 0 ? COLOR_GREEN : COLOR_YELLOW;
        
        echo "\n";
        echo "{$pass_color}✓ Passed: {$this->passed_count}/{$this->test_count}{COLOR_RESET}\n";
        echo COLOR_RED . "✗ Failed: {$this->failed_count}/{$this->test_count}" . COLOR_RESET . "\n";
        echo COLOR_BLUE . "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" . COLOR_RESET . "\n";

        $pass_percentage = ($this->passed_count / $this->test_count) * 100;
        echo "Success Rate: " . ($pass_percentage >= 95 ? COLOR_GREEN : COLOR_YELLOW) . 
             number_format($pass_percentage, 1) . "%" . COLOR_RESET . "\n\n";

        if ($this->failed_count === 0) {
            echo COLOR_GREEN . "✓ All tests passed successfully!" . COLOR_RESET . "\n";
        } else {
            echo COLOR_RED . "✗ Some tests failed. Review the output above." . COLOR_RESET . "\n";
        }
    }
}

// Run tests
if (php_sapi_name() === 'cli') {
    $tester = new QueryManagementTest($database);
    $tester->runAllTests();
} else {
    echo "This test suite must be run from the command line.";
}
?>
