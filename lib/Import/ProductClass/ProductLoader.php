<?
namespace Altermax\Uploader\Import\ProductClass;

use Bitrix\Main\Loader;
use Bitrix\Catalog\PriceTable;
use Bitrix\Catalog\Model\Product;
use Bitrix\Catalog\GroupTable;
use Altermax\Uploader\Import\Utils\PriceSanitizer;

class ProductLoader {
    
    protected $products = [];
    protected $iblockId;
    protected $MassElement = [];
    protected $MassProduct = [];
    protected $MassPrice = [];
    protected $basePriceId;
    protected $element_id;
    protected $section_id;
    protected $priceSanitizer;
    protected $errors = [];
    protected $priceMylt = 1;
    protected $deliveryTime = null;

    public function __construct($iblockId, $section_id) {

        Loader::includeModule("iblock");
        Loader::includeModule("catalog");
        $this->iblockId = $iblockId;
        $this->section_id = (int)$section_id;
        $this->el = new \CIBlockElement;
        $this->GetBasePriceId();

    }


    public function setDeliveryTime($deliveryTime) {

        $this->deliveryTime = $deliveryTime;
        
    }

    public function clearErrors(): void {

    $this->errors = [];
    
    }

    public function priceMylt($koeff) {

        $this->priceMylt = $koeff;

    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function setSeparators(string $decimal = '.', string $thousand = ' ')
    {
        $this->decimal_separator = $decimal;
        $this->thousand_separator = $thousand;
        $this->priceSanitizer = new PriceSanitizer($decimal, $thousand);
    }

    protected function GetBasePriceId() {

        $basePrice = GroupTable::getList([
            'filter' => ['BASE' => 'Y'],
            'select' => ['ID']
        ])->fetch();

        if ($basePrice) {
            $this->basePriceId = $basePrice["ID"];
        }

    }

    protected function applyStandardFieldRules(string $key, $value): ?array
    {
    if ($key === 'ACTIVE') {
        if ($value === 'Y') {
            return ['ACTIVE' => 'Y'];
        } elseif ($value === 'N') {
            return ['ACTIVE' => 'N'];
        }
        return null; // Не обрабатываем другие значения
    }

    // Здесь можно будет дописывать правила для других ключей
    // if ($key === 'PREVIEW_TEXT') ...

    return [$key => $value]; // Значение по умолчанию
    }

    public function addProduct($data, int $lineNumber = 0)
    {
        $this->lineNumber = $lineNumber;
        $this->MassElelmentBuild($data);
        $this->element_id = $this->el->Add($this->MassElement);
    
        if (!$this->element_id) {
            $this->errors[] = "Строка {$this->lineNumber}: Ошибка при добавлении элемента — {$this->el->LAST_ERROR}";
            return;
        }
    
        // Флаг успешной обработки
        $success = true;
    
        //  Обработка CATALOG_FIELDS
        if (!empty($data['CATALOG_FIELDS']) && is_array($data['CATALOG_FIELDS'])) {
            $this->MassProductBuild($data);
            $result = $this->AddProductInfo();
    
            if ($result === false) {
                $success = false;
            }
        }
    
        //  Обработка CATALOG_PRICE
        if (!empty($data['CATALOG_PRICE']) && is_array($data['CATALOG_PRICE'])) {
            $this->MassPriceBuild($data);
    
            if (!empty($this->MassPrice['PRICE'])) {
                $res = $this->AddProductPrice();
    
                if ($res === false) {
                    $success = false;
                }
            }
        }
    
        //  Если что-то не получилось — удаляем элемент
        if (!$success) {
            \CIBlockElement::Delete($this->element_id);
            $this->errors[] = "Строка {$this->lineNumber}: Товар не был загружен из-за ошибки в дополнительных параметрах.";
        }
    }
    


    protected function MassPriceBuild($data) {

        foreach($data['CATALOG_PRICE'] as $key => $value) {
            $fields[$key] = $this->priceSanitizer->sanitize($value);
        }

        $this->MassPrice = $fields;


    }

    protected function MassProductBuild($data) {

        foreach($data['CATALOG_FIELDS'] as $key => $value) {
            $fields[$key] = $value;
        }

        $fields["ID"] = $this->element_id;
        $this->MassProduct = $fields;

    }

    protected function MassElelmentBuild($data) {

        $fields = [
            "IBLOCK_ID" => $this->iblockId,
            "IBLOCK_SECTION_ID" => $this->section_id,

        ];

        foreach ($data['STANDARD_FIELDS'] as $key => $value) {
            $result = $this->applyStandardFieldRules($key, $value);
            if (is_array($result)) {
                $fields = array_merge($fields, $result);
            }
        }
        

        foreach ($data['PROPERTIES'] as $key => $value) {
            $fields['PROPERTY_VALUES'][$key] = $value;
        }

        if($this->deliveryTime != null) {
            $fields['PROPERTY_VALUES']["DELIVERY_TIME"] = $this->deliveryTime;
        }


        $this->MassElement = $fields;

    }

    protected function AddProductInfo(): bool {
        $exists = Product::getList(["filter" => ["ID" => $this->element_id]])->fetch();
    
        $result = $exists 
            ? Product::update($this->element_id, $this->MassProduct)
            : Product::add($this->MassProduct);
    
        if (!$result->isSuccess()) {
            $this->errors[] = "Строка {$this->lineNumber}: Ошибка при добавлении товара — " . implode(', ', $result->getErrorMessages());
            return false;
        }
    
        return true;
    }
    

    protected function AddProductPrice(): bool {
        $existingPrice = PriceTable::getList(["filter" => ["PRODUCT_ID" => $this->element_id]])->fetch();
    
        $priceFields = [
            "PRICE" => $this->MassPrice['PRICE'] * $this->priceMylt,
            "PRICE_SCALE" => $this->MassPrice['PRICE'] * $this->priceMylt
        ];
    
        $result = $existingPrice
            ? PriceTable::update($existingPrice["ID"], $priceFields)
            : PriceTable::add($priceFields + [
                "PRODUCT_ID" => $this->element_id,
                "CATALOG_GROUP_ID" => $this->basePriceId,
                "CURRENCY" => "RUB"
            ]);
    
        if (!$result->isSuccess()) {
            $this->errors[] = "Строка {$this->lineNumber}: Ошибка при добавлении цены — " . implode(', ', $result->getErrorMessages());
            return false;
        }
    
        return true;
    }
    
   
}

?>