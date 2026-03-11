<?

namespace Altermax\Uploader\Import\Orm;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields;
use Bitrix\Main\Entity;
use Bitrix\Main\Application;
use Bitrix\Main\Entity\Base;


class ProfileTable extends DataManager {
    public static function getTableName() {
        return 'profile_table';
    }

    public static function getMap() {
        return [
            new Entity\IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true
            ]),

          new Entity\StringField('NAME', [
                'required' => true,
            ]),
            new Entity\IntegerField('IBLOCK_ID', [
                'required' => true
            ]),
            new Entity\StringField('FILE_PATH', [
                'required' => true,
                'validation' => function () {
                    return [
                        new Entity\Validator\Length(null, 255)
                    ];
                }
            ]),
            new Entity\StringField('FILE_NAME', [
                'required' => true,
                'validation' => function () {
                    return [
                        new Entity\Validator\Length(null, 100)
                    ];
                }
            ]),
            new Entity\StringField('CONFIG_STR', [
                            'required' => false,
                        ]),
            new Entity\StringField('CONFIG_FORMAT', [
                            'required' => false,
                        ]),
            new Entity\StringField('CONFIG_EXTENSION', [
                'required' => false,
            ]),
            new Entity\StringField('EXTENSION', [
                'required' => false,
            ]),
        ];
    }

}


?>