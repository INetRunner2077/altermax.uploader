<?
namespace Altermax\Uploader\Import\File;
use Altermax\Uploader\Import\Entities\CSV\CsvHandler;
use Altermax\Uploader\Import\Entities\XLS\XlsHandler;
use Altermax\Uploader\Import\Entities\TXT\TxtHandler;

class FileWork {

protected $handler;
protected $profile_id;
protected $extension;
protected $file_path;
protected $config_str;
protected $iblock_id;

public function __construct($file_path, $config_str = array(), $iblock_id) {

    $this->config_str = $config_str;
    $this->file_path = $file_path;
    $this->iblock_id = $iblock_id;
    $this->getFileExtension();
    $this->setFileHandler();

}

private function setFileHandler() {
    switch ($this->extension) {
        case 'csv':
            $this->handler = new CsvHandler($this->iblock_id);
            break;
        case 'xls':
        case 'xlsx':
            $this->handler = new XlsHandler($this->iblock_id);
            break;
        case 'txt':
            $this->handler = new TxtHandler($this->iblock_id);
            break;    
        default:
            throw new \Exception("Нет обработчика для файлов типа: $this->extension");
    }
    //$this->handler->setConfig(); // Устанавливаем настройки для обработчика
    $this->handler->setConfig_str($this->config_str);
}

public function GetExtensionHandler() {

    return  $this->handler;

}

private function getFileExtension() {


    if(file_exists(\Bitrix\Main\Application::getDocumentRoot().$this->file_path)) {
        throw new \Exception("Файла не сущесвует");
    }

    if (!isset($this->file_path)) {
        throw new \Exception("У файла отуствует расширение");
    }

    $this->extension =  pathinfo($this->file_path, PATHINFO_EXTENSION);
}

public function DoFileRender($profile_id = -1) {

    return $this->handler->renderTable($this->file_path, $profile_id);

}

public function DoFile($file_path) {

    return $this->handler->process($file_path);

}

public function setConfig($config) {

    $this->handler->setConfig($config);

}

}

?>