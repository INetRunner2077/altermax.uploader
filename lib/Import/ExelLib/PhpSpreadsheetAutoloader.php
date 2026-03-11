<?php
namespace Altermax\Uploader\Import\ExelLib;

class PhpSpreadsheetAutoloader
{
    public static function register()
    {
        spl_autoload_register([__CLASS__, 'autoload']);
    }

    public static function autoload($class)
    {
        $prefixes = [
            'PhpOffice\\PhpSpreadsheet\\' => '/local/modules/altermax.uploader/lib/Import/ExelLib/PhpSpreadsheet/',
            'MyCLabs\\Enum\\'             => '/local/modules/altermax.uploader/lib/Import/ExelLib/PhpSpreadsheetDependencies/MyCLabs/Enum/src/',
            'Psr\\SimpleCache\\'         => '/local/modules/altermax.uploader/lib/Import/ExelLib/Psr/SimpleCache/',
            'Composer\\Pcre\\'           => '/local/modules/altermax.uploader/lib/Import/ExelLib/Composer/Pcre/',
        ];

        foreach ($prefixes as $prefix => $baseDir) {
            if (strpos($class, $prefix) === 0) {
                $relativeClass = substr($class, strlen($prefix));
                $file = $_SERVER['DOCUMENT_ROOT'] . $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
                if (file_exists($file)) {
                    require_once $file;
                    return true;
                }
            }
        }

        return false;
    }
}
