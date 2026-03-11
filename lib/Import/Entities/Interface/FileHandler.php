<?
namespace Altermax\Uploader\Import\Entities\Interface;

interface FileHandler {
    public function process(string $filePath);
    public function setConfig(array $config = array());
    public function renderTable(string $filePath, $profile_id);
    public function getColumOption($iblock_id);
        
    }

?>