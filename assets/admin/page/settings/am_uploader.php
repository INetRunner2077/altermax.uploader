<?
// подключим все необходимые файлы:
require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin_before.php"); // первый общий пролог
CUtil::InitJSCore();
CJSCore::Init(array("jquery3"));
use Bitrix\Main\IO;
use Bitrix\Intranet;
use Bitrix\Main\ModuleManager;
use \Bitrix\Main\Config\Option;
use Altermax\Uploader\Import\Profile\Profile;
use Altermax\Uploader\Import\Iblock\IblockHelper;

global $APPLICATION, $USER;

\Bitrix\Main\Loader::includeModule('altermax.uploader');

$instance = \Bitrix\Main\Application::getInstance();
$context = $instance->getContext();
$request = $context->getRequest();
$arPostList = $request->toArray();

// не забудем разделить подготовку данных и вывод
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin_after.php");
?>

<?

// установим заголовок страницы
$APPLICATION->SetTitle('Импотр из файла');
$APPLICATION->SetAdditionalCss("/local/modules/altermax.uploader/assets/admin/page/settings/style/am_uploader.css");
$APPLICATION->AddHeadScript("/local/modules/altermax.uploader/assets/admin/page/settings/js/FieldGroupManager.js");
$APPLICATION->AddHeadScript("/local/modules/altermax.uploader/assets/admin/page/settings/js/uploadProduct.js");
$profiles = Profile::GiveProfiles();
$IblockHelper = new IblockHelper();
$typeIB = $IblockHelper->getAllIblocks();


?>
   
   <div id="statusMessage"></div>
   <div class="import-container">
        <h2>Импорт товаров</h2>

        <div class="import-card">

        <form id="uploadForm">
        
        <div class="form-group">
        <label for="typeIB">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#007acc" viewBox="0 0 24 24">
          <path d="M4 4h16v4H4V4zm0 6h16v4H4v-4zm0 6h10v4H4v-4z"/>
        </svg>
        Выберите инфоблок
      </label>

        <select name="typeIB">

        <? foreach ($typeIB as $key => $nameIB): ?>
         <option value="<?=$key?>"> <?=$nameIB?> </option>
        <? endforeach; ?>
        </select>

        </div>


        <div class="form-group" id="sectionContainer">
  
        </div>


        <div class="form-group">

        <label for="profile_id">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#007acc" viewBox="0 0 24 24">
          <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 
          1.79-4 4 1.79 4 4 4zm0 2c-2.67 
          0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
        </svg>
        Выберите профиль
      </label>
        <select name="profile_id">
        <option value="-1"> Не выбранно </option>
    <? foreach($profiles as $profile): ?>
        <option value="<?=$profile["ID"]?>"> <?=$profile["NAME"]?> </option>
    <? endforeach; ?>    
   </select>

        </div>

        <div class="form-group">

        <label for="fileInput">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#007acc" viewBox="0 0 24 24">
          <path d="M19 9h-4V3H9v6H5l7 8 7-8zm-14 
          8v2h14v-2H5z"/>
        </svg>
        Выберите файл (CSV, XLS, XLSX):
      </label>

        <label class="custom-file-wrapper">
        <input type="file" id="fileInput" name="uploaded_file">
        </label>
        <span id="fileNameDisplay" style="margin-left: 12px; font-size: 13px; color: #555;"></span>

        </div>

    </form>

    </div>

    </div>


    <div id="drawContainer"> </div>

    <div id="formContainer"> </div>
    

    <div id="uploadResultPopup" class="upload-popup hidden">
    <div class="popup-content">
        <h3 id="popupTitle"></h3>
        <div id="popupBody"></div>
        <button id="popupCloseBtn">Закрыть</button>
    </div>
</div>

    <div id="preloader" style="display:none;">
       <div class="spinner"></div>
    </div>


    <script>

document.addEventListener("DOMContentLoaded", function () {
    const uploader = new FileUploader();
});

    </script>


<?
// завершение страницы
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_admin.php");
?>