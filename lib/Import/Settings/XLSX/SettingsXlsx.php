<?php
namespace Altermax\Uploader\Import\Settings\XLSX;

use Altermax\Uploader\Import\Settings\Base\AbstractSettings;

class SettingsXlsx extends AbstractSettings
{
    protected function getSettingOptions(): array
    {
        return [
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
            'StartRow' => 'Начать с строки',
            'DecimalSeparator' => 'Разделитель дробной части',
            'ThousandSeparator' => 'Разделитель тысяч',
        ];
    }
}
