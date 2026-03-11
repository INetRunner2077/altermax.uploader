<?
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
use Bitrix\Main\HttpRequest;
use Altermax\Uploader\Import\Main\Main;

\Bitrix\Main\Loader::includeModule('altermax.uploader');

$request = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();
$action = $request->get("action");

$Main = new Main();
$data = $Main->dispatch($action);

header('Content-Type: application/json; charset=utf-8');
echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

?>