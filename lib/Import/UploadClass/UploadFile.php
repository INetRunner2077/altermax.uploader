<?php

namespace Altermax\Uploader\Import\UploadClass;

use Bitrix\Main\HttpRequest;
use Altermax\Uploader\Import\Orm\ProfileTable;
use Altermax\Uploader\Import\Profile\Profile;
use Altermax\Uploader\Import\File\FileWork;

class UploadFile
{
    private string $uploadDir;
    private $profileID;
    private $FileWork;
    private $filePath;

    public function __construct()
    {
        $this->uploadDir = $_SERVER["DOCUMENT_ROOT"] . "/upload/";
    }

    public function handleUpload(HttpRequest $request): array
    {
        if (!$request->isPost()) {
            return ["status" => "error", "message" => "Некорректный метод запроса"];
        }

        if (empty($_FILES["uploaded_file"])) {
            return ["status" => "error", "message" => "Файл не загружен"];
        }

        $fileName = basename($_FILES["uploaded_file"]["name"]);
        $filePath = $this->uploadDir . $fileName;

        if (move_uploaded_file($_FILES["uploaded_file"]["tmp_name"], $filePath)) {


           //$this->FileWork = new FileWork($filePath);

            return [
                "status" => "success",
                "filename" => $fileName,
                "filePath" => $filePath,
            ];
        }

        return ["status" => "error", "message" => "Ошибка загрузки файла"];
    }


}
