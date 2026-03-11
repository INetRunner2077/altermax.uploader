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

global $APPLICATION, $USER;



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
$APPLICATION->SetAdditionalCss("/local/modules/altermax.uploader/assets/admin/page/settings/style/profile.css");
$APPLICATION->AddHeadScript("/local/modules/altermax.uploader/assets/admin/page/settings/js/profile.js");
$profiles = Profile::GiveProfiles();

?>

   <div id="statusMessage"></div>
   <div class="import-container">
        <h2>Редактирование профилей</h2>

        <div class="profile-select-block" id="profile-select-block">
    <form id="profile_change" data-action="load_profile">
        <label for="profile_select" class="profile-label">Выберите профиль:</label>
        <select id="profile_select" name="profile_id">
            <option value="-1">— Не выбран —</option>
            <?php foreach ($profiles as $profile): ?>
                <option value="<?= htmlspecialchars($profile["ID"]) ?>">
                    <?= htmlspecialchars($profile["NAME"]) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    </div>    

        <div id="profile_form_container" class="form-placeholder">
        <!-- AJAX-загруженная форма появится здесь -->
        </div>
       

    </div>

        </form>

    <div id="preloader" style="display:none;">
       <div class="spinner"></div>
    </div>


<script>

document.addEventListener("DOMContentLoaded", function () {
    const uploader = new Profile();
});


</script>     


<?
// завершение страницы
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_admin.php");
?>