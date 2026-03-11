class FieldGroupManager {
    constructor(configSelectorName = "CONFIG_STR[]") {
        this.configSelectorName = configSelectorName;
        this.groupMap = {}; // ключ = тип, значение = [id селекторов]
    }

    addGroup(dataType, fieldIds) {
        this.groupMap[dataType] = fieldIds;
    }

    init() {
        const checkGroups = () => {
            const activeTypes = new Set();
            document.querySelectorAll(`select[name='${this.configSelectorName}']`).forEach(select => {
                if (select.value) {
                    activeTypes.add(select.value);
                }
            });

            Object.entries(this.groupMap).forEach(([dataType, fieldIds]) => {
                const shouldShow = activeTypes.has(dataType);

                fieldIds.forEach(fieldId => {
                    const select = document.getElementById(fieldId);
                    if (!select) return;

                    const wrapper = $(select).closest(".option-group, #option_price_settings");
                    if (shouldShow) {
                        wrapper.show();
                        $(select).attr("name", fieldId); // включаем для FormData
                    } else {
                        wrapper.hide();
                        $(select).removeAttr("name");
                    }
                });
            });
        };

        // запускаем после загрузки и на каждую смену
        setTimeout(() => {
            checkGroups();
            document.querySelectorAll(`select[name='${this.configSelectorName}']`).forEach(select => {
                select.addEventListener("change", checkGroups);
            });
        }, 0);
    }
}
