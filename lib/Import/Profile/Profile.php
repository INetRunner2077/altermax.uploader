<?
namespace Altermax\Uploader\Import\Profile;
use Altermax\Uploader\Import\Orm\ProfileTable;
use Altermax\Uploader\Import\Entities\CSV\CsvHandler;
use Altermax\Uploader\Import\File\FileWork;

class Profile {

   protected $profile_id;
   protected $extension;
   protected $handler;
   protected $FileWork;
   protected $file_path;
   protected $anonim_profile = 'ANONIM';

   public function __construct($profile_id = false) {
        
       $this->file_path = $file_path; 
       $this->profile_id = $profile_id;
       $this->profile_id == false ? $this->profile = $this->$anonim_profile : $this->profile = ProfileTable::getByPrimary($profile_id)->fetch();
       
    }


    public static function DeleteProfile($profile_id) {

        $existing = ProfileTable::getByPrimary($profile_id)->fetch();
        if ($existing) {
            ProfileTable::delete($profile_id);
            return [
                'status' => 'success',
            ];
        } else {
            return [
                'status' => 'error',
            ];
        }

    }
    
    public function GetInfoProfile() {

        return $this->profile;

    }

    public static function ChangeProfile(int $profile_id, $postData): array
    {
        if ($profile_id <= 0 || empty($postData) || !is_array($postData)) {
            return [
                'status' => 'error',
                'message' =>  'Профиль пустой',
            ];
        
        }
    
        $fieldsToUpdate = [];
    
        // Обновление NAME
        if (!empty($postData['NAME'])) {
            $fieldsToUpdate['NAME'] = trim($postData['NAME']);
        }
    
        // Обновление CONFIG_STR
        if (!empty($postData['CONFIG_STR']) && is_array($postData['CONFIG_STR'])) {
            $fieldsToUpdate['CONFIG_STR'] = serialize($postData['CONFIG_STR']);
        }
    
        // Обновление CONFIG_FORMAT 
        if (isset($postData['CONFIG_FORMAT']) && $postData['CONFIG_FORMAT'] !== '') {
            $jsonCONFIG = json_decode($postData['CONFIG_FORMAT'], true);

            $multiplier = floatval(str_replace(",", ".", $jsonCONFIG['PRICE_MULTIPLIER'])); // защита от запятой
            $DELIVERY_TIME = $jsonCONFIG["DELIVERY_TIME"];
            $configFormat = [
                'PRICE_MULTIPLIER' => $multiplier,
                'DELIVERY_TIME' => $jsonCONFIG["DELIVERY_TIME"],
            ];
    
            $fieldsToUpdate['CONFIG_FORMAT'] = serialize($configFormat);
            // Или JSON: json_encode($configFormat)
        }

        if (!empty($postData['CONFIG_EXTENSION'] && $postData['CONFIG_EXTENSION'] !== '')) {
            $jsonExtension = json_decode($postData['CONFIG_EXTENSION'], true);
            $fieldsToUpdate['CONFIG_EXTENSION'] = serialize($jsonExtension);
        }

    
    
        // Если нечего обновлять
        if (empty($fieldsToUpdate)) {
            return [
                'status' => 'error',
                'message' =>  'Ошибка обновления профиля',
            ];
        }
    
        $result = ProfileTable::update($profile_id, $fieldsToUpdate);
    
        if($result->isSuccess()) {
            return [
                'status' => 'success',
                'message' =>  'Обновленно',
            ];
        } else {
            return [
                'status' => 'error',
                'message' =>  'Ошибка обновления профиля',
            ];
        }
    }
    


    public static function GiveProfiles() {

        $result = ProfileTable::getList([
            'select' => ['ID', 'NAME', 'IBLOCK_ID', 'FILE_PATH', 'FILE_NAME', 'CONFIG_STR', 'CONFIG_FORMAT'], // Какие поля выбираем
        ]);

        // Формируем массив данных
        $profiles = [];
        while ($row = $result->fetch()) {
            $profiles[] = $row;
        }

        return $profiles;

    }

    public static function AddConfigProfile($configStr, int $profile_id) {

        $result =  ProfileTable::update($profile_id, [
            'CONFIG_STR' => $configStr
        ]);

        if ($result->isSuccess()) {
            return true;
        } else {
            return false;
        }

    }

    public static function CreateProfileStr($name, $path, $name_profile, $iblock_id, $CONFIG_FORMAT, $CONFIG_EXTENSION) {

        global $USER;
        $userId = $USER->GetID();

        $result = ProfileTable::add([
            'IBLOCK_ID' => $iblock_id,
            'FILE_PATH' => $path,
            'FILE_NAME' => $name,
            'NAME' =>  empty($name_profile) ? "Новый профиль" : $name_profile,
            'CONFIG_FORMAT' => serialize($CONFIG_FORMAT),
            'EXTENSION' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            'CONFIG_EXTENSION' => serialize($CONFIG_EXTENSION),
        ]);
        
        if ($result->isSuccess()) {
            return $profileID =  $result->getId();
        } else {
            unlink($path);
            return false;
        }

    }



}
?>