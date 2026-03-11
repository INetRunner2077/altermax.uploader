<?php
namespace Altermax\Uploader\Import\Entities\TXT;

use Altermax\Uploader\Import\ProductClass\ProductLoader;
use Altermax\Uploader\Import\Iblock\IblockHelper;
use Altermax\Uploader\Import\Settings\SettingsExtension;
use Altermax\Uploader\Import\Entities\Interface\FileHandler;

class TxtHandler implements FileHandler
{
    protected $filePath;
    protected $fullPath;
    protected $iblock_id;
    protected $config_str;
    protected $whatThis;
    protected $columnOptions;
    protected $delimiter = ';';
    protected $encoding = 'UTF-8';
    protected $startRow = 1;
    protected $extension = 'txt';
    protected $IblockHelper;
    protected $section_id = 0;
    protected $decimal_separator = '.';
    protected $thousand_separator = ' ';
    private $priceMylt = 1;
    private $deliveryTime = null;
    private $POST;

    public function __construct($iblock_id)
    {
        $this->iblock_id = $iblock_id;
        $this->getColumOption($iblock_id);
    }

    public function getColumOption($iblock_id) {

        $this->IblockHelper = new IblockHelper();
        $this->columnOptions = $this->IblockHelper->getWritableFields($iblock_id, false);
        $this->whatThis = $this->IblockHelper->getWritableFields($iblock_id, true);
  
      }

    public function setConfig(array $config = [])
    {

        $SettingsExtension = new SettingsExtension($this->extension);

        if (isset($config['Encoding'])) {
            $this->encoding = $SettingsExtension->GetCodeSettings($config['Encoding']);
        }

        if (isset($config['Delimiter'])) {
            $this->delimiter = $SettingsExtension->GetCodeSettings($config['Delimiter']);
        }

        if (isset($config['StartRow']) && (int)$config['StartRow'] > 0) {
            $this->startRow = $SettingsExtension->GetCodeSettings($config['StartRow']);
        }

        if (isset($config['section_id']) && (int)$config['section_id'] > 0) {
            $this->section_id = $config['section_id']; // раздел для загрузки
        }
        if (isset($config['DecimalSeparator'])) {
            $this->decimal_separator = $SettingsExtension->GetCodeSettings($config['DecimalSeparator']); // раздел для загрузки
        }

        if (isset($config['ThousandSeparator'])) {
            $this->thousand_separator = $SettingsExtension->GetCodeSettings($config['ThousandSeparator']);
        }
        $this->POST = $config;
    }

    public function SetConfigFormat($config) {

        if (isset($config['PRICE_MULTIPLIER'])) {
            $this->priceMylt = $config['PRICE_MULTIPLIER']; // Используем переданный разделитель
        }

        if (isset($config['DELIVERY_TIME'])) {
            $this->deliveryTime = $config['DELIVERY_TIME'];
        }

    }

    public function setConfig_str($config_str = [])
    {
        $this->config_str = $config_str;
    }

    protected function ChangePath($path)
    {
        $pathInfo = pathinfo($path);
        return $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_encoding.' . $pathInfo['extension'];
    }

    protected function detectAndConvertEncoding()
    {
        $this->fullPath = $this->ChangePath($this->filePath);

        if (!file_exists($this->filePath)) {
            throw new \Exception("Файл не найден: {$this->filePath}");
        }

        $content = file_get_contents($this->filePath);
        $supportedEncodings = ['UTF-8', 'Windows-1251', 'ISO-8859-1', 'CP1252', 'KOI8-R'];
        $detectedEncoding = mb_detect_encoding($content, $supportedEncodings, true);

        if (isset($this->encoding)) {
            if ($this->encoding !== 'UTF-8' || $this->encoding !== $detectedEncoding) {
                if (!$detectedEncoding) {
                    throw new \Exception("Не удалось определить кодировку. Укажите её в настройках.");
                }
                $converted = mb_convert_encoding($content, 'UTF-8', $this->encoding);
                file_put_contents($this->fullPath, $converted);
            } else {
                $this->fullPath = $this->filePath;
            }
            return;
        }

        if (!$detectedEncoding) {
            throw new \Exception("Кодировка файла не определена и не задана вручную.");
        }

        if ($detectedEncoding !== 'UTF-8') {
            $converted = mb_convert_encoding($content, 'UTF-8', $detectedEncoding);
            file_put_contents($this->fullPath, $converted);
        } else {
            $this->fullPath = $this->filePath;
        }

        $this->encoding = $detectedEncoding;
    }

    public function process(string $filePath)
    {
        $this->filePath = $filePath;
        $this->detectAndConvertEncoding();

        $lines = file($this->fullPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $ProductLoader = new ProductLoader($this->iblock_id, $this->section_id);
        $ProductLoader->setSeparators($this->decimal_separator, $this->thousand_separator);
        $ProductLoader->priceMylt($this->priceMylt);
        $ProductLoader->setDeliveryTime($this->deliveryTime);

        $errors = [];
        $addSuccess = 0;
        $counter = 0;


        foreach ($lines as $index => $line) {

            $rowNumber = $index + 1;
            if ($index + 1 < $this->startRow) continue;

            $ProductLoader->clearErrors(); // очищаем ошибки перед строкой

            $cells = explode($this->delimiter, $line);
            $data = $this->InstallColumns($cells);
            $ProductLoader->addProduct($data, $rowNumber);
            
            $error = $ProductLoader->getErrors();
            empty($error) ? $addSuccess++ : $errors[] = $error;

            $counter++;
            if ($counter >= 10) break;
        }

        return [
            'status' => 'success',
            'message' => "Успешно добавлено" .$addSuccess. "элементов",
            'errors' => $errors,
            'add' => $addSuccess,
        ];
    }

    public function renderTable(string $filePath, $profile_id)
    {
        $this->filePath = $filePath;
        $this->detectAndConvertEncoding();

        $lines = file($this->fullPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $rows = [];
        $counter = 0;

        if($this->delimiter == "Табуляция") { // Господи, прости меня за этот костыль !!!!!!!!!!!!
            $this->delimiter = "\t"; 
        }

        foreach ($lines as $index => $line) {
            if ($index + 1 < $this->startRow) continue;

            $cells = explode($this->delimiter, $line);
            $rows[] = $cells;

            $counter++;
            if ($counter >= 10) break;
        }

        $SettingsExtension = new SettingsExtension($this->extension);
        $settings = $SettingsExtension->GetSettings([
            'Encoding' => $this->encoding,
            'Delimiter' => $this->delimiter,
            'StartRow' => $this->startRow,
            'DecimalSeparator' => $this->decimal_separator,
            'ThousandSeparator' => $this->thousand_separator
        ]);
        $otherSettings = $SettingsExtension->GetExtensionHandler();
        
        $currentOtherSettings = [
            "PRICE_MULTIPLIER" => $this->priceMylt,
            "DELIVERY_TIME" => !empty($this->deliveryTime) ? $this->deliveryTime : $this->POST['DELIVERY_TIME'],
        ];
        
        $otherSettings = $otherSettings->OtherSettings($currentOtherSettings);

        return [
            'status' => 'success',
            'iblock_id' => $this->iblock_id,
            'rows' => $rows,
            'columnOptions' => $this->columnOptions,
            'profile_id' => $profile_id,
            'config_str' => !empty($this->config_str) ? unserialize($this->config_str) : '',
            'file_path' => $this->filePath,
            'settings_extension' => $settings,
            'CONFIG_FORMAT' => $otherSettings,
            'profile_name' =>  !empty($this->POST['profile_name']) ? $this->POST['profile_name'] : '',
        ];
    }

    protected function InstallColumns(array $cells)
    {
        $result = [];
        foreach ($this->config_str as $index => $fieldCode) {
            if (!empty($fieldCode)) {
                $group = $this->resolveFieldGroup($fieldCode);
                $result[$group][$fieldCode] = $cells[$index] ?? '';
            }
        }
        return $result;
    }

    protected function resolveFieldGroup(string $fieldCode)
    {
        foreach ($this->whatThis as $group => $fields) {
            if (array_key_exists($fieldCode, $fields)) {
                return $group;
            }
        }
        return null;
    }
}
