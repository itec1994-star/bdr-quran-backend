<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseBackUp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $get_all_table_query = 'SHOW TABLES';
        $result = DB::select(DB::raw($get_all_table_query));
        $tables = collect($result)->pluck('Tables_in_' . config('database.connections.' . config('database.default') . '.database'));

        // ########################### work around to get tables ordered by foreign key
        $m_files = glob(__DIR__ . '/../../../database/migrations/*.php');
        $test = [];
        $newTables = [];
        foreach ($m_files as $m_file) {
            $words = preg_replace('/[0-9]+/', '', $m_file);
            $p = $this->getStringBetween($words, '____', '.php');
            $q = Str::snake(trim((string) $p));
            array_push($test, $q);

            for ($i = 0; $i < count($tables); $i++) {
                if (str_contains($q, (string) $tables[$i])) {

                    if (in_array($tables[$i], $newTables)) {
                        if (str_contains($q, '_id')) {
                            array_splice($newTables, array_search($tables[$i], $newTables), 1);
                            array_push($newTables, $tables[$i]);
                        }
                    } else {
                        array_push($newTables, $tables[$i]);
                    }
                }
            }
        }

        $tables = $newTables;
        // ###########################

        $structure = '';
        $data = '';
        foreach ($tables as $table) {
            $show_table_query = 'SHOW CREATE TABLE ' . $table . '';

            $show_table_result = DB::select(DB::raw($show_table_query));

            foreach ($show_table_result as $show_table_row) {
                $show_table_row = (array) $show_table_row;
                $structure .= "\n\n" . $show_table_row['Create Table'] . ";\n\n";
            }
            $select_query = 'SELECT * FROM ' . $table;
            $records = DB::select(DB::raw($select_query));

            foreach ($records as $record) {
                $record = (array) $record;
                $table_column_array = array_keys($record);
                foreach ($table_column_array as $key => $name) {
                    $table_column_array[$key] = '`' . $table_column_array[$key] . '`';
                }

                $table_value_array = array_values($record);
                $data .= "\nINSERT INTO {$table} (";

                $data .= '' . implode(', ', $table_column_array) . ") VALUES \n";

                foreach ($table_value_array as $key => $record_column) {
                    $table_value_array[$key] = addslashes((string) $record_column);
                }

                $data .= "('" . implode("','", $table_value_array) . "');\n";
            }
        }

        $files = glob(__DIR__ . '/../../../database/*.sql');

        if (count($files) == 0) {
            $num = 0;
        } else {
            $num = (int) $this->getStringBetween($files[0], 'backup_', '.');
            $oldFile = 'database_backup_' . $num . '.sql';
            $path = database_path($oldFile);

            // get database dir path
            $arr = explode('database_backup_', $path, 2);

            // move old sql file to backups/
            // rename($path, $arr[0] . 'backups/database_backup_' . $num . '.sql');

            $backups = glob(__DIR__ . '/../../../database/backups/*.sql');

            // if more than three backups delete oldest
            if (count($backups) > config('ejadmin.backups_num')) {
                $old_num = $num - config('ejadmin.backups_num');
                unlink($arr[0] . 'backups/database_backup_' . $old_num . '.sql');
            }
        }

        $num++;
        $file_name = __DIR__ . '/../../../database/database_backup_' . $num . '.sql';
        $file_handle = fopen($file_name, 'w + ');

        $output = $structure . $data;
        fwrite($file_handle, $output);
        fclose($file_handle);

        return 0;
    }

    public function getStringBetween($string, $start, $end)
    {
        $string = ' ' . $string;
        $ini = strpos($string, (string) $start);
        if ($ini == 0) {
            return '';
        }
        $ini += strlen((string) $start);
        $len = strpos($string, (string) $end, $ini) - $ini;

        return substr($string, $ini, $len);
    }
}
