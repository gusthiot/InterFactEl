<?php

/**
 * Csv class is a base class to extract and write csv files
 */
class Csv
{

    /**
     * Extracts a csv file as an array of lines in UTF-8
     *
     * @param string $file the csv file name
     * @param boolean $header if there's a header we don't want
     * @return array
     */
    static function extract(string $file, bool $header = false): array
    {
        $result = [];
        $first = true;
        if((file_exists($file)) && (($open = fopen($file, "r")) !== false)) {
            while (($data = fgetcsv($open, 2000, ";")) !== false) {
                if($first && $header) {
                    $first = false;
                    continue;
                }
                $first = false;
                if(mb_check_encoding($data, 'UTF-8')) {
                    $result[] = $data;

                }
                else {
                    $result[] = mb_convert_encoding($data, 'UTF-8', 'Windows-1252');
                }
            }
            fclose($open);
        }
        return $result;
    }

    /**
     * Writes lines as array in a csv file from the beginning
     *
     * @param string $file the csv file name
     * @param array $array array of lines, each line as an array of fields
     * @return void
     */
    static function write(string $file, array $array): void
    {
        self::put($file, $array, "w");
    }

    /**
     * Writes lines as array in a csv file in the following
     *
     * @param string $file the csv file name
     * @param array $array array of lines, each line as an array of fields
     * @return void
     */
    static function append(string $file, array $array): void
    {
        self::put($file, $array, "a");
    }

    /**
     * Writes lines as array in a csv file
     *
     * @param string $file the csv file name
     * @param array $array array of lines, each line as an array of fields
     * @param string $mode "w" for write, "a" for append
     * @return void
     */
    static private function put(string $file, array $array, string $mode): void
    {
        if(($open = fopen($file, $mode)) !== false) {
            foreach($array as $row) {
                $row = self::formatLine($row);
                $row = str_replace('"', '', $row);
                if(!fputcsv($open, $row,';')) {
                    break;
                }
            }
            fclose($open);
        }
    }

    /**
     * Formats row characters
     *
     * @param array|string $row given row
     * @return array|string
     */
    static function formatLine(array|string $row): array|string
    {
        if(mb_check_encoding($row, 'UTF-8')) {
            $row = mb_convert_encoding($row, 'Windows-1252', 'UTF-8');
        }
        return $row;
    }

    /**
     * Checks if text need to be enclosed and enclosed it, usually when not using fputcsv
     *
     * @param string $text given text
     * @return string
     */
    static function enclose(string $text): string
    {
        /*foreach([' ', ',', ';', '\n', '\r', ':'] as $ch) {
            if(str_contains($text, $ch)) {
                return "\"".$text."\"";
            }
        }*/

        return is_numeric($text) ? $text : "\"".$text."\"";
    }

}
