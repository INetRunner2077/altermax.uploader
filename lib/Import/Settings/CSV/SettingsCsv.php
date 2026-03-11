<?php
namespace Altermax\Uploader\Import\Settings\CSV;

use Altermax\Uploader\Import\Settings\Base\AbstractSettings;

class SettingsCsv extends AbstractSettings
{
    protected function getSettingOptions(): array
    {
        return [
            'Encoding' => [
                'utf8'       => 'UTF-8',
                'windows1251'=> 'Windows-1251',
                'iso88591'   => 'ISO-8859-1',
                'cp1252'     => 'CP1252',
                'koi8r'      => 'KOI8-R',
            ],
            'Delimiter' => [
                'comma'         => ',',
                'semicolon'     => ';',
                'vertical_line' => '|',
            ],
            'StartRow' => [
                '1'  => '1',
                '2'  => '2',
                '3'  => '3',
                '4'  => '4',
                '5'  => '5',
                '6'  => '6',
                '7'  => '7',
                '8'  => '8',
                '9'  => '9',
                '10' => '10',
            ],
            'DecimalSeparator' => [
                'comma' => ',',
                'dot'   => '.',
            ],
            'ThousandSeparator' => [
                'space' => 'Пробел',
                'dot'   => '.',
                'comma' => ',',
            ],
        ];
        
    }
   

    public function getSettingLabels(): array
    {
        return [
            'Encoding' => 'Кодировка',
            'Delimiter' => 'Разделитель',
            'StartRow' => 'Начать с строки',
            'DecimalSeparator' => 'Разделитель дробной части',
            'ThousandSeparator' => 'Разделитель тысяч',
        ];
    }

    protected function GetOptionsForKey() {

       

    }
}
