<?php
namespace Altermax\Uploader\Import\Entities\XLS;;

use Altermax\Uploader\Import\ExelLib\PhpSpreadsheetAutoloader;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use Altermax\Uploader\Import\ProductClass\ProductLoader;
use Altermax\Uploader\Import\Iblock\IblockHelper;
use Altermax\Uploader\Import\Settings\SettingsExtension;
use Altermax\Uploader\Import\Entities\Interface\FileHandler;

class XlsHandler implements FileHandler
{
    protected $filePath;
    protected $iblock_id;
    protected $config_str;
    protected $whatThis;
    protected $columnOptions;
    protected $encoding;
    protected $extension = 'xls';
    protected $IblockHelper;
    protected $startRow = 1;
    protected $section_id = 0;
    protected $decimal_separator = ',';
    protected $thousand_separator = ' ';
    private $priceMylt = 1;
    private $deliveryTime = null;
    private $POST;

    public function __construct($iblock_id)
    {
        PhpSpreadsheetAutoloader::register();
        $this->iblock_id = $iblock_id;
        $this->getColumOption($iblock_id);
        
    }

    public function getColumOption($iblock_id) {

        $this->IblockHelper = new IblockHelper();
        $this->columnOptions = $this->IblockHelper->getWritableFields($iblock_id, false);
        $this->whatThis = $this->IblockHelper->getWritableFields($iblock_id, true);
  
      }

      public function SetConfigFormat($config) {

        if (isset($config['PRICE_MULTIPLIER'])) {
            $this->priceMylt = $config['PRICE_MULTIPLIER']; // Используем переданный разделитель
        }

        if (isset($config['DELIVERY_TIME'])) {
            $this->deliveryTime = $config['DELIVERY_TIME'];
        }

    }

    public function setConfig(array $config = [])
    {

        $SettingsExtension = new SettingsExtension($this->extension); 

        if (isset($config['StartRow'])) {
            $this->startRow =  $SettingsExtension->GetCodeSettings($config['StartRow']); // с какой строки начинаем
        }

        if (isset($config['section_id']) && (int)$config['section_id'] > 0) {
            $this->section_id = $config['section_id']; // раздел для загрузки
        }
        if (isset($config['DecimalSeparator'])) {
            $this->decimal_separator =  $SettingsExtension->GetCodeSettings($config['DecimalSeparator']); // раздел для загрузки
        }
        if (isset($config['ThousandSeparator'])) {
            $this->thousand_separator =  $SettingsExtension->GetCodeSettings($config['ThousandSeparator']);
        }
        $this->POST = $config; 
    }

    public function setConfig_str($config_str = [])
    {
        $this->config_str = $config_str;
    }

    public function process(string $filePath)
    {
        $this->filePath = $filePath;
        $this->extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (!file_exists($this->filePath)) {
            throw new \Exception("Файл не найден: $filePath");
        }
        $spreadsheet = $this->loadSpreadsheet($this->filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $ProductLoader = new ProductLoader($this->iblock_id, $this->section_id);
        $ProductLoader->setSeparators($this->decimal_separator, $this->thousand_separator);
        $ProductLoader->priceMylt($this->priceMylt);
        $ProductLoader->setDeliveryTime($this->deliveryTime);

        $errors = [];
        $addSuccess = 0;
        $counter = 0;


        foreach ($sheet->getRowIterator($this->startRow) as $rowIndex => $row) {
            $cells = [];
            foreach ($row->getCellIterator() as $cell) {
                $cells[] = trim((string) $cell->getValue());
            }

            $ProductLoader->clearErrors(); // сброс ошибок перед строкой

            $data = $this->InstallColumns($cells);
            $ProductLoader->addProduct($data, $rowIndex);
            $counter++;

            $error = $ProductLoader->getErrors();
            empty($error) ? $addSuccess++ : $errors[] = $error;
            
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
        $this->extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (!file_exists($this->filePath)) {
            return ['status' => 'error', 'message' => 'Файл не найден'];
        }

        $spreadsheet = $this->loadSpreadsheet($this->filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $totalRows = $sheet->getHighestRow();
        if ($this->startRow > $totalRows) {
            return ['status' => 'error', 'message' => "Файл содержит только $totalRows строк, а начальная строка задана как {$this->startRow}. Нет данных для отображения.",];
        }    

        $rows = [];
        $counter = 0;

        foreach ($sheet->getRowIterator($this->startRow) as $row) {
            $rowData = [];
            foreach ($row->getCellIterator() as $cell) {
                $rowData[] = (string) $cell->getFormattedValue();
            }
            $rows[] = $rowData;
            $counter++;
            if ($counter >= 10) break;
        }

        if (empty($rows)) {
            return ['status' => 'error', 'message' => 'Нет данных'];
        }

        $SettingsExtension = new SettingsExtension($this->extension);
        $settings = $SettingsExtension->GetSettings([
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

    protected function loadSpreadsheet($filePath)
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        switch ($extension) {
            case 'xlsx':
                $reader = new Xlsx();
                break;
            case 'xls':
                $reader = new Xls();
                break;
            default:
                throw new \Exception("Неподдерживаемое расширение: .$extension");
        }

        return $reader->load($filePath);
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
