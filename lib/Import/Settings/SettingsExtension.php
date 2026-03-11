<?
namespace Altermax\Uploader\Import\Settings;

use Altermax\Uploader\Import\Settings\CSV\SettingsCsv;
use Altermax\Uploader\Import\Settings\XLSX\SettingsXlsx;
use Altermax\Uploader\Import\Settings\TXT\SettingsTxt;

class SettingsExtension {

    protected $extension;
    protected $handlerSettings;

    public function __construct($extension) {

        $this->extension = $extension;
        switch ($this->extension) {
            case 'csv':
                return $this->handlerSettings = new SettingsCsv();
                break;
            case 'xls':
            case 'xlsx':
                $this->handlerSettings = new SettingsXlsx();
                break;
            case 'txt':
                $this->handlerSettings = new SettingsTxt();  
                break; 
            default:
                throw new \Exception("Нет настроек для файлов типа: $this->extension");
        }

    }

    public function GetExtensionHandler() {
        return $this->handlerSettings;
    }

    public function getSettingLabels() {

        return $this->handlerSettings->getSettingLabels();
       
      }

    public function GetSettings($currentSettings) {

      return $this->handlerSettings->GetSettings($currentSettings);
     
    }

   public function GetCodeSettings($setting) {
    return $this->handlerSettings->GetCodeSettings($setting);

   } 

}

?>