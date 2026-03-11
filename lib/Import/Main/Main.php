<?php
namespace Altermax\Uploader\Import\Main;

use Altermax\Uploader\Import\Profile\Profile;
use Altermax\Uploader\Import\File\FileWork;
use Altermax\Uploader\Import\UploadClass\UploadFile;
use Altermax\Uploader\Import\Iblock\IblockHelper;
use Altermax\Uploader\Import\Settings\SettingsExtension;

class Main
{
    protected $request;
    protected $postData;
    protected $profile_id;
    protected $iblock_id;
    protected $file_path;

    public function __construct()
    {
        $this->request    = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();
        $this->postData   = $this->request->toArray();
        $this->profile_id = $this->postData['profile_id'] ?? -1;
        $this->iblock_id  = $this->postData['typeIB'] ?? null;
        $this->file_path  = $this->postData['file_path'] ?? null;
    }

    public function dispatch(string $action): array
    {
        $routes = [
            'get_sections'   => 'getSections',
            'load_profile'   => 'loadProfile',
            'delete_profile' => 'deleteProfile',
            'change_profile' => 'changeProfile',
            'start_first'    => 'startFirstHandler',
            'start_load'     => 'startLoadProduct',
            'render_new'     => 'renderNew',
        ];

        if (isset($routes[$action])) {
            return $this->{$routes[$action]}();
        }

        return ['status' => 'error', 'message' => "Неизвестное действие: $action"];
    }

    protected function getSections(): array
    {
        $helper = new IblockHelper();
        return $helper->GetAllSections($this->iblock_id);
    }

    protected function loadProfile(): array
    {
        $profile = (new Profile($this->profile_id))->GetInfoProfile();
        $profile['columnOptions'] = (new IblockHelper)->getWritableFields($profile['IBLOCK_ID'], false);
        $profile['CONFIG_STR']    = unserialize($profile['CONFIG_STR']);
        $profile['CONFIG_FORMAT'] = unserialize($profile['CONFIG_FORMAT']);
        $profile['CONFIG_EXTENSION'] = unserialize($profile['CONFIG_EXTENSION']);


        $settings = new SettingsExtension($profile['EXTENSION']);
        foreach($profile['CONFIG_EXTENSION'] as $key => $value) {
            $profile['CONFIG_EXTENSION_CODE'][$key] = $settings->GetCodeSettings($value);
        }
        $labels = $settings->getSettingLabels();
        $settings = $settings->GetSettings($profile['CONFIG_EXTENSION_CODE']);
        $profile['CONFIG_EXTENSION'] = $settings;
        $profile['CONFIG_EXTENSION']['labels'] = $labels;

        return $profile;
    }

    protected function deleteProfile(): array
    {
        return Profile::DeleteProfile($this->profile_id);
    }

    protected function changeProfile(): array
    {
        $configStr = json_decode($this->postData['CONFIG_STR'], true) ?? [];

        $nonEmpty = array_filter($configStr, fn($v) => $v !== null && trim($v) !== '');

        if (count($nonEmpty) !== count(array_unique($nonEmpty))) {
            return ['status' => 'error', 'message' => 'Ошибка: В CONFIG_STR выбрано одно и то же поле для нескольких столбцов.'];
        }

        $this->postData['CONFIG_STR'] = $configStr;
        return Profile::ChangeProfile($this->profile_id, $this->postData);
    }

    protected function renderNew(): array
    {
        if (!$this->file_path) {
            return ['status' => 'error', 'message' => 'Файл не найден'];
        }

        $configStr = serialize($this->postData['CONFIG_STR']);
        $fileWork = new FileWork($this->file_path, $configStr, $this->postData['iblock_id']);
        $fileWork->setConfig($this->postData);
        $fileWork->GetExtensionHandler()->SetConfigFormat($this->postData);

        return $fileWork->DoFileRender($this->profile_id);
    }

    protected function startLoadProduct(): array
    {
        $configStr   = serialize($this->postData['CONFIG_STR']);
        $configFormat = json_decode($this->postData['CONFIG_FORMAT'], true) ?? [];
        $configExtension = json_decode($this->postData['CONFIG_EXTENSION'], true) ?? [];

        if ($this->profile_id == "-1" && !empty($this->postData['profile_name'])) {
            $filename  = basename($this->file_path);
            $profileID = Profile::CreateProfileStr($filename, $this->file_path, $this->postData['profile_name'], $this->postData['iblock_id'], $configFormat, $configExtension);
            Profile::AddConfigProfile($configStr, $profileID);
        } elseif (is_numeric($this->profile_id)) {
            Profile::AddConfigProfile($configStr, (int)$this->profile_id);
            Profile::ChangeProfile((int)$this->profile_id, $this->postData);
        } else {
            return ['status' => 'error', 'message' => 'Ошибка обновления профиля'];
        }

        $fileWork = new FileWork($this->file_path, unserialize($configStr), $this->postData['iblock_id']);
        $fileWork->setConfig($this->postData);
        $fileWork->GetExtensionHandler()->SetConfigFormat($configFormat);

        return $fileWork->DoFile($this->file_path);
    }

    protected function startFirstHandler(): array
    {
        $upload = (new UploadFile())->handleUpload($this->request);
        $this->file_path = $upload['filePath'] ?? null;

        if ($upload['status'] !== 'success') {
            return ['status' => 'error', 'message' => 'Загрузка не удалась'];
        }

        return $this->profile_id == "-1"
            ? $this->missingProfile()
            : $this->existsProfile($this->profile_id, $this->iblock_id);
    }

    protected function missingProfile(): array
    {
        $fileWork = new FileWork($this->file_path, [], $this->iblock_id);
        $fileWork->GetExtensionHandler(); // в будущем можно передать сюда конфиг
        return $fileWork->DoFileRender();
    }

    protected function existsProfile($profile_id, $iblock_id): array
    {
        $profile = (new Profile($profile_id))->GetInfoProfile();
        $fileWork = new FileWork($this->file_path, $profile['CONFIG_STR'], $iblock_id);
        $fileWork->GetExtensionHandler()->SetConfigFormat(unserialize($profile['CONFIG_FORMAT']));
        $fileWork->setConfig(unserialize($profile['CONFIG_EXTENSION']));
        return $fileWork->DoFileRender($profile_id);
    }
}

?>