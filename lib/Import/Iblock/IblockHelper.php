<?
namespace Altermax\Uploader\Import\Iblock;

use Bitrix\Main\Loader;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\PropertyTable;
use Bitrix\Catalog\GroupTable;

class IblockHelper {
    
    public function __construct() {
        Loader::includeModule('iblock');
        Loader::includeModule('catalog');
    }


    public function GetAllSections(int $iblockId): array {
        $sections = [];
    
        $res = \CIBlockSection::GetList(
            ['LEFT_MARGIN' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'],
            false,
            ['ID', 'NAME', 'DEPTH_LEVEL']
        );
    
        while ($section = $res->GetNext()) {
            $sections[$section['ID']] = [
                'NAME' => $section['NAME'],
                'DEPTH_LEVEL' => (int)$section['DEPTH_LEVEL']
            ];
        }
    
        return $sections;
    }
    

    public function getAllIblocks(): array {
        $iblocks = [];

        $iblockData = IblockTable::getList([
            'select' => ['ID', 'NAME']
        ])->fetchAll();

        foreach ($iblockData as $iblock) {
            $iblocks[$iblock['ID']] = $iblock['NAME'];
        }

        return $iblocks;
    }

    public function getWritableFields(int $iblockId, $delail = true): array {
        $fields = [];

        // Читаемые названия стандартных полей
        $fieldNames = [
            "ID"  => "Код в системе",
            'NAME' => 'Название',
            'ACTIVE' => 'Активность',
            // 'SORT' => 'Сортировка',
            'CODE' => 'Символьный код',
            'XML_ID' => 'Внешний код',
            'PREVIEW_TEXT' => 'Краткое описание',
            'DETAIL_TEXT' => 'Полное описание',
            // 'PREVIEW_PICTURE' => 'Картинка анонса',
            // 'DETAIL_PICTURE' => 'Детальная картинка'
        ];

        foreach ($fieldNames as $key => $name) {
       
          $delail == true ? $fields['STANDARD_FIELDS'][$key] = $name : $fields[$key] = $name;
           
        }

        // Получаем ТОЛЬКО свойства типа "Строка" и "Число"
        $properties = PropertyTable::getList([
            'filter' => ['IBLOCK_ID' => $iblockId, 'PROPERTY_TYPE' => ['S', 'N']],
            'select' => ['CODE', 'NAME']
        ])->fetchAll();

        foreach ($properties as $property) {
            $delail == true ? $fields['PROPERTIES'][$property['CODE']] = $property['NAME'] : $fields[$property['CODE']] = $property['NAME'];
        }

        // Если инфоблок — каталог, добавляем параметры товаров
        if (\Bitrix\Catalog\CatalogIblockTable::getList(['filter' => ['IBLOCK_ID' => $iblockId]])->fetch()) {
            $fieldsCatalog = [
                'QUANTITY' => 'Количество',
                'WEIGHT' => 'Вес',
                'LENGTH' => 'Длина',
                'WIDTH' => 'Ширина',
                'HEIGHT' => 'Высота'
            ];
            
            foreach($fieldsCatalog as $key_catalog => $val) {

            $delail == true ? $fields['CATALOG_FIELDS'][$key_catalog] = $val  : $fields[$key_catalog] = $val;

            } 

            // Получаем базовый тип цены
            $basePrice = GroupTable::getList([
                'filter' => ['BASE' => 'Y'],
                'select' => ['ID']
            ])->fetch();

            if ($basePrice) {
                $delail == true ? $fields['CATALOG_PRICE']['PRICE'] = $basePrice["ID"]  : $fields['PRICE'] = 'Цена';
            }
        }

        return $fields;
    }
}



?>