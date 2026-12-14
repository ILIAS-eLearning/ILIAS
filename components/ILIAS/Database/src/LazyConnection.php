<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

namespace ILIAS\Database;

use ilDBStatement;
use ilDBConstants;
use ilDatabaseException;
use ilAtomQuery;
use ILIAS\Database\Integrity\Integrity;
use ILIAS\Database\PDO\FieldDefinition\ForeignKeyConstraints;

/**
 * Opens the database on the first call.
 *
 * Components are built before the legacy DIC has a database. PHP 8.3 cannot
 * create a lazy proxy, so every call is forwarded to the connection that
 * exists once initialisation has finished.
 */
final class LazyConnection implements Connection
{
    private \Closure $resolve;

    /**
     * @param \Closure(): \ilDBInterface $resolve
     */
    public function __construct(\Closure $resolve)
    {
        $this->resolve = function () use (&$resolve) {
            $x = $resolve();
            $this->resolve = static fn() => $x;
            return $x;
        };
    }

    private function connection(): \ilDBInterface
    {
        return ($this->resolve)();
    }

    public function nextId(string $table_name): int
    {
        return $this->connection()->nextId($table_name);
    }

    public function createTable(
        string $table_name,
        array $fields,
        bool $drop_table = false,
        bool $ignore_erros = false
    ): bool {
        return $this->connection()->createTable(
            $table_name,
            $fields,
            $drop_table,
            $ignore_erros
        );
    }

    public function addPrimaryKey(string $table_name, array $primary_keys): bool
    {
        return $this->connection()->addPrimaryKey($table_name, $primary_keys);
    }

    public function createSequence(string $table_name, int $start = 1): bool
    {
        return $this->connection()->createSequence($table_name, $start);
    }

    public function getSequenceName(string $table_name): string
    {
        return $this->connection()->getSequenceName($table_name);
    }

    public function tableExists(string $table_name): bool
    {
        return $this->connection()->tableExists($table_name);
    }

    public function tableColumnExists(string $table_name, string $column_name): bool
    {
        return $this->connection()->tableColumnExists($table_name, $column_name);
    }

    public function addTableColumn(string $table_name, string $column_name, array $attributes): bool
    {
        return $this->connection()->addTableColumn($table_name, $column_name, $attributes);
    }

    public function dropTable(string $table_name, bool $error_if_not_existing = true): bool
    {
        return $this->connection()->dropTable($table_name, $error_if_not_existing);
    }

    public function renameTable(string $old_name, string $new_name): bool
    {
        return $this->connection()->renameTable($old_name, $new_name);
    }

    /**
     * Run a (read-only) Query on the database
     */
    public function query(string $query): ilDBStatement
    {
        return $this->connection()->query($query);
    }

    public function fetchAll(ilDBStatement $statement, int $fetch_mode = ilDBConstants::FETCHMODE_ASSOC): array
    {
        return $this->connection()->fetchAll($statement, $fetch_mode);
    }

    public function dropSequence(string $table_name): bool
    {
        return $this->connection()->dropSequence($table_name);
    }

    public function dropTableColumn(string $table_name, string $column_name): bool
    {
        return $this->connection()->dropTableColumn($table_name, $column_name);
    }

    public function renameTableColumn(string $table_name, string $column_old_name, string $column_new_name): bool
    {
        return $this->connection()->renameTableColumn($table_name, $column_old_name, $column_new_name);
    }

    /**
     * @return int The number of rows affected by the manipulation
     */
    public function insert(string $table_name, array $values): int
    {
        return $this->connection()->insert($table_name, $values);
    }

    /**
     * @description $where MUST contain existing columns only. statements like [1 => ['integer', 1]] will not work, use a full query and @see manipulate() instead in that case.
     *
     * @return int The number of rows affected by the manipulation
     */
    public function update(string $table_name, array $values, array $where): int
    {
        return $this->connection()->update($table_name, $values, $where);
    }

    /**
     * Run a (write) Query on the database
     * @return int The number of rows affected by the manipulation
     */
    public function manipulate(string $query): int
    {
        return $this->connection()->manipulate($query);
    }

    public function fetchAssoc(ilDBStatement $statement): ?array
    {
        return $this->connection()->fetchAssoc($statement);
    }

    public function numRows(ilDBStatement $statement): int
    {
        return $this->connection()->numRows($statement);
    }

    public function quote($value, string $type): string
    {
        return $this->connection()->quote($value, $type);
    }

    public function addIndex(string $table_name, array $fields, string $index_name = '', bool $fulltext = false): bool
    {
        return $this->connection()->addIndex($table_name, $fields, $index_name, $fulltext);
    }

    public function indexExistsByFields(string $table_name, array $fields): bool
    {
        return $this->connection()->indexExistsByFields($table_name, $fields);
    }

    public function in(string $field, array $values, bool $negate = false, string $type = ""): string
    {
        return $this->connection()->in($field, $values, $negate, $type);
    }

    /**
     * @param $types  string[]
     */
    public function queryF(string $query, array $types, array $values): ilDBStatement
    {
        return $this->connection()->queryF($query, $types, $values);
    }

    /**
     * @param $types  string[]
     * @return int The number of rows affected by the manipulation
     */
    public function manipulateF(string $query, array $types, array $values): int
    {
        return $this->connection()->manipulateF($query, $types, $values);
    }

    public function setLimit(int $limit, int $offset = 0): void
    {
        $this->connection()->setLimit($limit, $offset);
    }

    /**
     * Generate a like subquery.
     */
    public function like(string $column, string $type, string $value = "?", bool $case_insensitive = true): string
    {
        return $this->connection()->like($column, $type, $value, $case_insensitive);
    }

    /**
     * @return string the now statement
     */
    public function now(): string
    {
        return $this->connection()->now();
    }

    /**
     * Replace into method.
     * @param string        table name
     * @param array         primary key values: array("field1" => array("text", $name), "field2" => ...)
     * @param array         other values: array("field1" => array("text", $name), "field2" => ...)
     * @return int The number of rows affected by the manipulation
     */
    public function replace(string $table, array $primary_keys, array $other_columns): int
    {
        return $this->connection()->replace($table, $primary_keys, $other_columns);
    }

    public function equals(string $columns, $value, string $type, bool $emptyOrNull = false): string
    {
        return $this->connection()->equals($columns, $value, $type, $emptyOrNull);
    }

    public function upper(string $expression): string
    {
        return $this->connection()->upper($expression);
    }

    public function lower(string $expression): string
    {
        return $this->connection()->lower($expression);
    }

    public function substr(string $expression): string
    {
        return $this->connection()->substr($expression);
    }

    /**
     * Prepare a statement to be used with execute.
     */
    public function prepare(string $a_query, ?array $a_types = null, ?array $a_result_types = null): ilDBStatement
    {
        return $this->connection()->prepare($a_query, $a_types, $a_result_types);
    }

    public function enableResultBuffering(bool $a_status): void
    {
        $this->connection()->enableResultBuffering($a_status);
    }

    /**
     * @throws ilDatabaseException
     */
    public function execute(ilDBStatement $stmt, array $data = []): ilDBStatement
    {
        return $this->connection()->execute($stmt, $data);
    }

    public function sequenceExists(string $sequence): bool
    {
        return $this->connection()->sequenceExists($sequence);
    }

    /**
     * @return string[]
     */
    public function listSequences(): array
    {
        return $this->connection()->listSequences();
    }

    public function supports(string $feature): bool
    {
        return $this->connection()->supports($feature);
    }

    public function supportsFulltext(): bool
    {
        return $this->connection()->supportsFulltext();
    }

    public function supportsSlave(): bool
    {
        return $this->connection()->supportsSlave();
    }

    public function supportsTransactions(): bool
    {
        return $this->connection()->supportsTransactions();
    }

    /**
     * @return string[]
     */
    public function listTables(): array
    {
        return $this->connection()->listTables();
    }

    /**
     * @return string[]
     */
    public function getAllowedAttributes(): array
    {
        return $this->connection()->getAllowedAttributes();
    }

    public function concat(array $values, bool $allow_null = true): string
    {
        return $this->connection()->concat($values, $allow_null);
    }

    public function locate(string $needle, string $string, int $start_pos = 1): string
    {
        return $this->connection()->locate($needle, $string, $start_pos);
    }

    public function quoteIdentifier(string $identifier, bool $check_option = false): string
    {
        return $this->connection()->quoteIdentifier($identifier, $check_option);
    }

    public function modifyTableColumn(string $table, string $column, array $attributes): bool
    {
        return $this->connection()->modifyTableColumn($table, $column, $attributes);
    }

    public function free(ilDBStatement $a_st): void
    {
        $this->connection()->free($a_st);
    }

    public function checkTableName(string $a_name): bool
    {
        return $this->connection()->checkTableName($a_name);
    }

    /**
     * @throws \ilDatabaseException
     */
    public function beginTransaction(): bool
    {
        return $this->connection()->beginTransaction();
    }

    /**
     * @throws \ilDatabaseException
     */
    public function commit(): bool
    {
        return $this->connection()->commit();
    }

    /**
     * @throws \ilDatabaseException
     */
    public function rollback(): bool
    {
        return $this->connection()->rollback();
    }

    public function dropIndex(string $a_table, string $a_name = "i1"): bool
    {
        return $this->connection()->dropIndex($a_table, $a_name);
    }

    public function createDatabase(string $a_name, string $a_charset = "utf8", string $a_collation = ""): bool
    {
        return $this->connection()->createDatabase($a_name, $a_charset, $a_collation);
    }

    public function dropIndexByFields(string $table_name, array $afields): bool
    {
        return $this->connection()->dropIndexByFields($table_name, $afields);
    }

    public function getPrimaryKeyIdentifier(): string
    {
        return $this->connection()->getPrimaryKeyIdentifier();
    }

    public function addFulltextIndex(string $table_name, array $afields, string $a_name = 'in'): bool
    {
        return $this->connection()->addFulltextIndex($table_name, $afields, $a_name);
    }

    public function dropFulltextIndex(string $a_table, string $a_name): bool
    {
        return $this->connection()->dropFulltextIndex($a_table, $a_name);
    }

    public function isFulltextIndex(string $a_table, string $a_name): bool
    {
        return $this->connection()->isFulltextIndex($a_table, $a_name);
    }

    public function setStorageEngine(string $storage_engine): void
    {
        $this->connection()->setStorageEngine($storage_engine);
    }

    public function getStorageEngine(): string
    {
        return $this->connection()->getStorageEngine();
    }

    public function buildAtomQuery(): ilAtomQuery
    {
        return $this->connection()->buildAtomQuery();
    }

    public function groupConcat(string $a_field_name, string $a_seperator = ",", ?string $a_order = null): string
    {
        return $this->connection()->groupConcat($a_field_name, $a_seperator, $a_order);
    }

    /**
     * @param string[] $field_names
     * @param string[] $reference_field_names
     */
    public function addForeignKey(
        string $foreign_key_name,
        array $field_names,
        string $table_name,
        array $reference_field_names,
        string $reference_table,
        ?ForeignKeyConstraints $on_update = null,
        ?ForeignKeyConstraints $on_delete = null
    ): bool {
        return $this->connection()->addForeignKey(
            $foreign_key_name,
            $field_names,
            $table_name,
            $reference_field_names,
            $reference_table,
            $on_update,
            $on_delete
        );
    }

    public function dropForeignKey(string $foreign_key_name, string $table_name): bool
    {
        return $this->connection()->dropForeignKey($foreign_key_name, $table_name);
    }

    public function foreignKeyExists(string $foreign_key_name, string $table_name): bool
    {
        return $this->connection()->foreignKeyExists($foreign_key_name, $table_name);
    }

    public function buildIntegrityAnalyser(): Integrity
    {
        return $this->connection()->buildIntegrityAnalyser();
    }

    public function primaryExistsByFields(string $table_name, array $fields): bool
    {
        return $this->connection()->primaryExistsByFields($table_name, $fields);
    }
}
