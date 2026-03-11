<?
namespace Altermax\Uploader\Import\Settings\Base;


abstract class AbstractSettings
{
    protected array $currentSettings = [];

    abstract protected function getSettingOptions(): array;

    protected function getSettingLabels(): array
    {
        return [];
    }

    public function GetSettings(array $currentSettings): array
    {
        $this->currentSettings = $currentSettings;
        $options = $this->getSettingOptions();
        $labels = $this->getSettingLabels();

        foreach ($options as $key => &$values) {
            if (!isset($currentSettings[$key])) continue;

            $index = array_search($currentSettings[$key], $values, true);

            if ($index !== false) {
                $values['active'] = (string)$index;
                //unset($values[$index]);
            }
        }

        return [
            'select' => $options,
            'labels' => $labels
        ];
    }

    public function GetCodeSettings(string $rawValue): ?string
    {
        $options = $this->getSettingOptions();
    
        foreach ($options as $group) {
            if (isset($group[$rawValue])) {
                return $group[$rawValue];
            }
        }
    
        return null; // если не найдено
    }

    public function OtherSettings($currentOtherSettings = array()) {

        $priceMultiplier = 1.0;
        $deliveryTime = "1-2 дня";

        if (!empty($currentOtherSettings['PRICE_MULTIPLIER'])) {
            $priceMultiplier = floatval($currentOtherSettings['PRICE_MULTIPLIER']);
        }

        if (!empty($currentOtherSettings['DELIVERY_TIME'])) {
            $deliveryTime = $currentOtherSettings['DELIVERY_TIME'];
        }
    
        return [
            'PRICE_MULTIPLIER' => [
                'type' => 'float',
                'label' => 'Коэффициент увелечения цены (если используется) [Умножение]',
                'default' => $priceMultiplier,
            ],
            'DELIVERY_TIME' => [
                'type' => 'text',
                'label' => 'Сроки поставки',
                'default' => $deliveryTime,
            ],
        ];

    }
}

?>