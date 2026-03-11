<?php
namespace Altermax\Uploader\Import\Entities\CSV;

use Altermax\Uploader\Import\Settings\SettingsExtension;
use Altermax\Uploader\Import\Entities\Interface\FileHandler;
use Altermax\Uploader\Import\ProductClass\ProductLoader;
use Altermax\Uploader\Import\Iblock\IblockHelper;

class CsvHandler implements FileHandler {
    protected $filePath; /* путь до оригинального файла */
    protected $fullPath; /* путь до декодированного файла */
    protected $delimiter;
    protected $encoding; // Кодировка по умолчанию
    protected $column;
    protected $config_str;
    protected $extension = 'csv';
    protected $IblockHelper;
    protected $iblock_id;
    protected $whatThis;
    protected $startRow = 1;
    protected $section_id = 0;
    protected $decimal_separator = '.';
    protected $thousand_separator = ',';
    private $settingsExtension;
    private $settingsNormalizer;
    private $priceMylt = 1;
    private $deliveryTime = null;
    private $POST;

    public function __construct($iblock_id) {

        $this->iblock_id = $iblock_id;
        $this->getColumOption($iblock_id);

    }

    public function getColumOption($iblock_id) {

      $this->IblockHelper = new IblockHelper();
      $this->columnOptions =  $this->IblockHelper->getWritableFields($iblock_id, false);
    }

    public function SetConfigFormat($config) {

        if (isset($config['PRICE_MULTIPLIER'])) {
            $this->priceMylt = $config['PRICE_MULTIPLIER']; // Используем переданный разделитель
        }

        if (isset($config['DELIVERY_TIME'])) {
            $this->deliveryTime = $config['DELIVERY_TIME'];
        }

    }

    /* Метод разпределяет свойства по категориям */
    public function resolveFieldGroup(string $fieldCode) {
            foreach ($this->whatThis as $group => $fields) {
                if (array_key_exists($fieldCode, $fields)) {
                    return $group;
                }
            }
            return null; // если не найдено
    }

    public function process(string $filePath) {

        $this->filePath = $filePath;
        $this->whatThis = $this->IblockHelper->getWritableFields($this->iblock_id, true);
        $this->detectAndConvertEncoding();

        $fullPath = $this->fullPath;
        $ProductLoader = new ProductLoader($this->iblock_id, $this->section_id);
        $ProductLoader->setSeparators($this->decimal_separator, $this->thousand_separator);
        $ProductLoader->priceMylt($this->priceMylt);
        $ProductLoader->setDeliveryTime($this->deliveryTime);

        if (!file_exists($fullPath)) {
            throw new \Exception("Файл не найден: $fullPath");
        }

        // Определяем разделитель, если он не указан вручную
        if (!isset($this->delimiter)) {
            $this->delimiter = $this->autoDetectDelimiter($fullPath);
        }


        $handle = fopen($fullPath, "r");
        if (!$handle) {
            throw new \Exception("Ошибка открытия файла: $fullPath");
        }

        $errors = [];
        $addSuccess = 0;
        $counter = 0;
        $rowIndex = 1;
        while (($data = fgetcsv($handle, 1000, $this->delimiter)) !== false) {
            if ($rowIndex < $this->startRow) {
                $rowIndex++;
                continue;
            }

            $ProductLoader->clearErrors(); // сброс перед каждой строкой
            $structured = $this->InstallColumns($data);
            $ProductLoader->addProduct($structured, $rowIndex);

            $error = $ProductLoader->getErrors();
            empty($error) ? $addSuccess++ : $errors[] = $error;
            
            $counter++;
            if ($counter >= 10) break;

            $rowIndex++;
        }

        fclose($handle);

        return [
            'status' => 'success',
            'message' => "Успешно добавлено $addSuccess элементов",
            'errors' => $errors,
            'add' => $addSuccess,
        ];
        
    }




    public function renderTable(string $filePath, $profile_id) {

        $this->filePath = $filePath;
        $this->detectAndConvertEncoding();
        $rows = $this->previewCsv();
    
        if (empty($rows)) {
            return ['status' => 'error', 'message' => 'Нет данных'];
        }
    
        $currentSettings = [
         "Delimiter" => $this->delimiter,
         'Encoding' => $this->encoding,
         'StartRow' => $this->startRow,
         'DecimalSeparator' => $this->decimal_separator,
         'ThousandSeparator' => $this->thousand_separator
        ];
        $SettingsExtension = new SettingsExtension($this->extension); 
        $settings = $SettingsExtension->GetSettings($currentSettings);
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

    private function InstallColumns($data) {

        $newData = array();
        
        foreach ($this->config_str as $key => $column) {

            if(!empty($column)) {
            $what = $this->resolveFieldGroup($column);   
            $newData[$what][$column] = trim($data[$key]);
            }
        }

        return $newData;


    }

    public function setConfig(array $config = []) {

        $SettingsExtension = new SettingsExtension($this->extension); 


        if (isset($config['Delimiter'])) {
            $this->delimiter = $SettingsExtension->GetCodeSettings($config['Delimiter']); // Используем переданный разделитель
        }
        if (isset($config['Encoding'])) {
            $this->encoding = $SettingsExtension->GetCodeSettings($config['Encoding']); // Используем кодировку из конфига
        }
        if (isset($config['StartRow']) && (int)$config['StartRow'] > 0) {
            $this->startRow = $SettingsExtension->GetCodeSettings($config['StartRow']); // с какой строки начинаем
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

    public function SetFormat(array $config = []) {

    if (isset($config['PRICE_MULTIPLIER'])) {
    $this->priceMylt = $config['PRICE_MULTIPLIER'];
    }

    }

    public function setConfig_str($config_str = []) {

        $this->config_str = $config_str;

    }

    protected function ChangePath($path) {

        $pathInfo = pathinfo($path);
        $newPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_encoding.' . $pathInfo['extension'];

        return $newPath;


    }

    private function detectAndConvertEncoding() {
        
        $this->fullPath = $this->ChangePath($this->filePath);
    
        if (!file_exists($this->filePath)) {
            throw new \Exception("Файл не найден: $this->filePath");
        }
    
        $content = file_get_contents($this->filePath);
        $supportedEncodings = ['UTF-8', 'Windows-1251', 'ISO-8859-1', 'CP1252', 'KOI8-R'];
    
        $detectedEncoding = mb_detect_encoding($content, $supportedEncodings, true);
    
        // Если кодировка была указана в конфиге, проверяем необходимость конвертации
        if (isset($this->encoding)) {
            if ($this->encoding !== "UTF-8" or $this->encoding !== $detectedEncoding) {
                if (!$detectedEncoding) {
                    throw new \Exception("Кодировка файла не определена, проверьте конфиг.");
                }
                $content = mb_convert_encoding($content, "UTF-8", $this->encoding);
                file_put_contents($this->fullPath, $content);
            } else { 
                $this->fullPath = $this->filePath;
                return; 
            }
           
            return; // Завершаем метод, так как конфиг уже определил кодировку
        }
    
        // Если кодировка не указана в конфиге, пытаемся определить её
        if (!$detectedEncoding) {
            //throw new \Exception("Кодировка не определена! Попробуйте указать её вручную.");
        }
    
        // Конвертируем только если кодировка отличается от UTF-8
        if ($detectedEncoding !== "UTF-8") {
            $content = mb_convert_encoding($content, "UTF-8", $detectedEncoding);
            file_put_contents($this->fullPath, $content);
        } else {
            $this->fullPath = $this->filePath;
        }
    
        // Устанавливаем определённую кодировку, если она не была задана
        $this->encoding = $detectedEncoding;
    }

    private function autoDetectDelimiter($filePath) {
        $handle = fopen($filePath, "r");
        if (!$handle) {
            throw new \Exception("Ошибка открытия файла: $filePath");
        }

        $sampleLine = fgets($handle); // Берём первую строку
        fclose($handle);

        $possibleDelimiters = [";", ",", "\t"];
        $detectedDelimiter = ";"; // По умолчанию

        foreach ($possibleDelimiters as $delimiter) {
            if (substr_count($sampleLine, $delimiter) > 0) {
                $detectedDelimiter = $delimiter;
                break;
            }
        }

        return $detectedDelimiter;
    }


    public function previewCsv() {

        $fullPath =  $this->fullPath;

        if (!file_exists($fullPath)) {
            throw new \Exception("Файл не найден: $fullPath");
        }

        // Определяем разделитель, если он не указан вручную
        if (!isset($this->delimiter)) {
            $this->delimiter = $this->autoDetectDelimiter($fullPath);
        }

        $handle = fopen($fullPath, "r");
        if (!$handle) {
            throw new \Exception("Ошибка открытия файла: $fullPath");
        }


        $rows = [];
        $counter = 0;

        $rowIndex = 1;
        while (($data = fgetcsv($handle, 1000, $this->delimiter)) !== false) {
            if ($rowIndex < $this->startRow) {
                $rowIndex++;
                continue;
            }

            $rows[] = $data;
            $counter++;
            if ($counter >= 10) break;

            $rowIndex++;
        }

        fclose($handle);

        if (empty($rows)) {
            throw new \Exception("Файл прочитан, но данные отсутствуют! Проверь кодировку и разделители.");
        }

        return $rows;
    }
}



?>