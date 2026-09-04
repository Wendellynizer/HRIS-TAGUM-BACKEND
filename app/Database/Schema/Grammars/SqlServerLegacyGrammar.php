<?php

namespace App\Database\Schema\Grammars;

use Illuminate\Database\Schema\Grammars\SqlServerGrammar;

class SqlServerLegacyGrammar extends SqlServerGrammar
{
    /**
     * Compile the query to determine the indexes.
     *
     * @param  string|null  $schema
     * @param  string  $table
     * @return string
     */
    public function compileIndexes($schema, $table)
    {
        return sprintf(
            'select idx.name as name, '
            ."stuff((select ',' + col.name "
            .'from sys.index_columns as idxcol '
            .'join sys.columns as col on idxcol.object_id = col.object_id and idxcol.column_id = col.column_id '
            .'where idxcol.object_id = idx.object_id and idxcol.index_id = idx.index_id '
            .'order by idxcol.key_ordinal '
            ."for xml path('')), 1, 1, '') as [columns], "
            .'idx.type_desc as [type], idx.is_unique as [unique], idx.is_primary_key as [primary] '
            .'from sys.indexes as idx '
            .'join sys.tables as tbl on idx.object_id = tbl.object_id '
            .'join sys.schemas as scm on tbl.schema_id = scm.schema_id '
            .'where tbl.name = %s and scm.name = %s '
            .'group by idx.name, idx.type_desc, idx.is_unique, idx.is_primary_key, idx.object_id, idx.index_id',
            $this->quoteString($table),
            $schema ? $this->quoteString($schema) : 'schema_name()',
        );
    }

    /**
     * Compile the query to determine the foreign keys.
     *
     * @param  string|null  $schema
     * @param  string  $table
     * @return string
     */
    public function compileForeignKeys($schema, $table)
    {
        return sprintf(
            'select fk.name as name, '
            ."stuff((select ',' + lc.name from sys.foreign_key_columns as fkc join sys.columns as lc on fkc.parent_object_id = lc.object_id and fkc.parent_column_id = lc.column_id where fkc.constraint_object_id = fk.object_id order by fkc.constraint_column_id for xml path('')), 1, 1, '') as [columns], "
            .'fs.name as foreign_schema, ft.name as foreign_table, '
            ."stuff((select ',' + fc.name from sys.foreign_key_columns as fkc join sys.columns as fc on fkc.referenced_object_id = fc.object_id and fkc.referenced_column_id = fc.column_id where fkc.constraint_object_id = fk.object_id order by fkc.constraint_column_id for xml path('')), 1, 1, '') as foreign_columns, "
            .'fk.update_referential_action_desc as on_update, '
            .'fk.delete_referential_action_desc as on_delete '
            .'from sys.foreign_keys as fk '
            .'join sys.tables as lt on lt.object_id = fk.parent_object_id '
            .'join sys.schemas as ls on lt.schema_id = ls.schema_id '
            .'join sys.tables as ft on ft.object_id = fk.referenced_object_id '
            .'join sys.schemas as fs on ft.schema_id = fs.schema_id '
            .'where lt.name = %s and ls.name = %s',
            $this->quoteString($table),
            $schema ? $this->quoteString($schema) : 'schema_name()',
        );
    }
}
