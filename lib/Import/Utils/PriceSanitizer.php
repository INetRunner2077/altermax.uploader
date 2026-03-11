<?
namespace Altermax\Uploader\Import\Utils;

class PriceSanitizer
{
    protected string $decimalSeparator;
    protected string $thousandSeparator;
    protected string $currencyPattern;

    public function __construct(string $decimalSeparator = '.', string $thousandSeparator = '', string $currencyPattern = '/[^0-9.,]/u')
    {
        $this->decimalSeparator = $decimalSeparator;
        $this->thousandSeparator = $thousandSeparator;
        $this->currencyPattern = $currencyPattern;
    }

    public function sanitize($raw): ?float
    {
        if (!is_string($raw) && !is_numeric($raw)) {
            return null;
        }

        $value = trim((string) $raw);

        // Удаляем валютообразные символы и пробелы
        $value = preg_replace($this->currencyPattern, '', $value);
        $value = str_replace(' ', '', $value);

        // Приводим к стандартному виду
        if ($this->decimalSeparator === ',') {
            $value = str_replace('.', '', $value);        // Убираем возможные точки-разделители тысяч
            $value = str_replace(',', '.', $value);       // Заменяем запятую на точку
        } else {
            $value = str_replace(',', '', $value);        // Убираем возможные запятые-разделители тысяч
        }

        return is_numeric($value) ? (float) $value : null;
    }
}


?>