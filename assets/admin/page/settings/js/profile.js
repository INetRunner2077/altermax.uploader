class Profile {
    constructor() {
        this.profileForm = $("#profile_change");
        this.profileSelect = this.profileForm.find("select[name='profile_id']");
        this.container = $("#profile_form_container");

        this.preloadStart();
        this.bindProfileSelect();

        this.configDescriptions = {
            PRICE_MULTIPLIER: "Коэффициент увелечения цены (если используется) [Умножение]",
            DELIVERY_TIME: "Время поставки",
        };
    }

    preloadStart() {
        $(document).ajaxStart(() => {
            $("#preloader").fadeIn(200);
        }).ajaxStop(() => {
            $("#preloader").fadeOut(200);
        });
    }

    
    bindProfileSelect() {
        this.profileSelect.off("change").on("change", () => {
            const profileId = this.profileSelect.val();

            if (!profileId || profileId === "-1") {
                this.container.empty();
                return;
            }

            const formData = this.profileForm.serializeArray();
            formData.push({ name: "action", value: "load_profile" });

            $.ajax({
                url: "/local/modules/altermax.uploader/handler/dispatcher.php",
                type: "POST",
                data: $.param(formData),
                success: (profileData) => {
                    if (typeof profileData === "string") {
                        try {
                            profileData = JSON.parse(profileData);
                        } catch {
                            this.container.html("<div class='error'>Ошибка: некорректный формат ответа</div>");
                            return;
                        }
                    }

                    this.renderTableFromProfile(profileData);
                },
                error: () => {
                    this.container.html("<div class='error'>Ошибка загрузки профиля</div>");
                }
            });
        });
    }


    renderConfigExtensionSelects(selects = {}, labels = {}) {
        if (!this.optionContainer) {
            this.optionContainer = $("#option_extension");
    
            if (this.optionContainer.length === 0) {
                this.optionContainer = $("<div>").attr("id", "option_extension");
            }
        }
    
        for (const [key, values] of Object.entries(selects)) {
            const labelText = labels[key] || key;
            this.createSelect(key, values, labelText);
        }
    
        return this.optionContainer;
    }


    createSelect(key, values, labelText) {
        if (!this.optionContainer) this.optionContainer = $("#option_extension");
    
        const activeValue = values.active || null;
    
        let wrapper;
    
        if (key === "DecimalSeparator" || key === "ThousandSeparator") {
            // 🔍 Найти существующий блок, если он уже есть
            wrapper = document.getElementById("option_price_settings");
    
            if (!wrapper) {
                wrapper = document.createElement("div");
                wrapper.id = "option_price_settings";
                wrapper.className = "price-settings-block";
    
                const labelBlock = document.createElement("div");
                labelBlock.className = "price-settings-label";
                labelBlock.innerHTML = "💰 <strong>Настройки отображения цены</strong>";
                wrapper.appendChild(labelBlock);
    
                this.optionContainer.append(wrapper);
            }
    
            wrapper = $(wrapper); // обернуть в jQuery для совместимости
        } else {
            wrapper = $("<div>").addClass("option-group");
            this.optionContainer.append(wrapper);
        }
    
        const label = $("<label></label>").text(labelText).attr("for", key);
        const select = $("<select></select>").attr({ id: key, name: key });
    
        Object.entries(values).forEach(([value, text]) => {
            if (value === "active") return;
    
            const option = $("<option></option>").val(value).text(text);
            if (value === activeValue) {
                option.attr("selected", "selected");
            }
            select.append(option);
        });
    
        wrapper.append(label).append(select);
    }
    
    
    

    renderConfigFormatFields(configObj = {}) {
        const wrapper = $("<div>")
            .addClass("config-format-block")
            .attr("id", "configFormatBlock")
            .css("display", "block"); // открыто по умолчанию
    
        const toggleBtn = $(`
            <button type="button" class="toggle-config-btn" style="margin-bottom:12px;">
                🔼 Скрыть дополнительные параметры
            </button>
        `);
    
        toggleBtn.on("click", () => {
            const isVisible = wrapper.is(":visible");
            wrapper.slideToggle(200);
            toggleBtn.text(isVisible ? "🔽 Показать дополнительные параметры" : "🔼 Скрыть дополнительные параметры");
        });
    
        const blockTitle = $("<div>").addClass("config-format-title").text("🔧 Дополнительные параметры профиля");
    
        const fields = $("<div>").addClass("config-format-wrapper");
    
        debugger;
        for (const [key, value] of Object.entries(configObj)) {
            const label = this.configDescriptions?.[key] || key;
            const safeValue = typeof value === "string" || typeof value === "number"
                ? value
                : JSON.stringify(value);
    
            const group = $("<div>").addClass("form-group");
            const labelEl = $("<label>").attr("for", key).text(label);
            const inputEl = $("<input>").attr({
                type: "text",
                name: key,
                id: key,
                value: safeValue
            });
    
            group.append(labelEl).append(inputEl);
            fields.append(group);
        }
    
        wrapper.append(blockTitle).append(fields);
    
        return $("<div>").append(toggleBtn).append(wrapper);
    }
    
    renderVerticalConfigStr(configStr = [], columnOptions = {}) {
        const wrapper = $("<div>").addClass("vertical-config-str");
        const pairsBlock = $("<div>").addClass("config-str-pairs");
    
        const addPair = (field = "", index = "") => {
            const row = $("<div>").addClass("config-str-row").css("margin-bottom", "12px");
    
            const fieldSelect = $("<select>")
                .addClass("config-str-field")
                .css("margin-right", "12px");
    
            fieldSelect.append(`<option value="">Выбрать поле</option>`);
            for (const [key, label] of Object.entries(columnOptions)) {
                const selected = key === field ? "selected" : "";
                fieldSelect.append(`<option value="${key}" ${selected}>${label}</option>`);
            }
    
            const indexSelect = $("<select>")
                .addClass("config-str-index")
                .css("margin-right", "12px");
    
            indexSelect.append(`<option value="">Номер столбца</option>`);
            for (let i = 1; i <= 30; i++) {
                const selected = String(i) === String(index) ? "selected" : "";
                indexSelect.append(`<option value="${i}" ${selected}>${i}</option>`);
            }
    
            const deleteBtn = $("<button type='button'>🗑️</button>").css({
                "padding": "6px 10px",
                "background": "#e00",
                "color": "#fff",
                "border": "none",
                "border-radius": "4px",
                "cursor": "pointer"
            });
    
            deleteBtn.on("click", () => {
                row.remove();
                this.setupSelectRestrictions?.();
            });
    
            row.append(fieldSelect).append(indexSelect).append(deleteBtn);
            pairsBlock.append(row);
    
            this.setupSelectRestrictions?.();
        };
    
        // ⚙️ Добавляем только заполненные строки
        configStr.forEach((field, idx) => {
            if (field && field.trim() !== "") {
                addPair(field, idx + 1);
            }
        });
    
        const addBtn = $("<button type='button'>➕ Добавить строку</button>").css({
            "margin-top": "10px",
            "padding": "8px 12px",
            "background": "#0078d7",
            "color": "#fff",
            "border": "none",
            "border-radius": "5px",
            "cursor": "pointer"
        });
    
        addBtn.on("click", () => addPair());
    
        wrapper.append(`<h3 style="margin-bottom:8px;">🔗 Связь полей и столбцов</h3>`);
        wrapper.append(pairsBlock);
        wrapper.append(addBtn);
    
        return wrapper;
    }
    
    
    

    renderTableFromProfile(profileData) {
        const form = $(`
            <form id="uploadProfile">
                <input type="hidden" name="profile_id" value="${profileData.ID}" />
    
                <div class="profile-settings-block">
                    <div class="form-group">
                        <label for="profile_name">Название профиля:</label>
                        <input type="text" id="profile_name" name="NAME" value="${profileData.NAME || ""}" required />
                    </div>
                </div>
    
            </form>
        `);
    

        if (profileData.CONFIG_EXTENSION?.select) {
            const selectBlock = this.renderConfigExtensionSelects(
                profileData.CONFIG_EXTENSION.select,
                profileData.CONFIG_EXTENSION.labels || {}
            );
            form.append(selectBlock);
        }
        

        // 🔧 Рендер дополнительных параметров CONFIG_FORMAT
        const configFormatBlock = this.renderConfigFormatFields(profileData.CONFIG_FORMAT || {});
        form.append(configFormatBlock);
    
        // 🔄 Рендер вертикального блока для CONFIG_STR
        const configStrBlock = this.renderVerticalConfigStr(
            profileData.CONFIG_STR || [],
            profileData.columnOptions || {}
        );
        form.append(configStrBlock);
    
        // 🎯 Кнопки действия
        const actionButtons = $(`
            <div class="profile-actions" style="margin-top: 18px;">
                <button type="submit" class="profile-save-button">💾 Сохранить профиль</button>
                <button type="button" id="deleteProfileBtn" class="profile-delete-button">🗑️ Удалить профиль</button>
            </div>
        `);
    
        form.append(actionButtons);
    
        this.container.empty().append(form);
    
        // ⚙️ Инициализация
        this.setupSelectRestrictions();
        this.setupFormSubmission();
        this.setupDeleteProfile(profileData.ID);
    }
    
    
    
    
    getPriceMultiplier(configFormatStr) {
        try {
            const parsed = JSON.parse(configFormatStr || "{}");
            return typeof parsed.PRICE_MULTIPLIER === "number" ? parsed.PRICE_MULTIPLIER : 1;
        } catch {
            return 1;
        }
    }
    

    setupDeleteProfile(profileId) {
        $("#deleteProfileBtn").off("click").on("click", () => {
            if (!confirm("Вы точно хотите удалить профиль? Это действие необратимо.")) return;
    
            $.ajax({
                url: "/local/modules/altermax.uploader/handler/dispatcher.php",
                type: "POST",
                data: {
                    action: "delete_profile",
                    profile_id: profileId
                },
                success: response => {
                    if(response.status == 'success') {
                    alert("🗑️ Профиль удалён");
                    this.container.empty();
                    this.profileSelect.val("-1").trigger("change");
                    // При необходимости — удалим <option> из select:
                    this.profileSelect.find(`option[value="${profileId}"]`).remove();
                    } else {
                        alert("❌ Ошибка при удалении профиля");
                    }
                },
                error: () => {
                    alert("❌ Ошибка при удалении профиля");
                }
            });
        });
    }
    
    

    parseSerializedConfig(str) {
        try {
            const phpDecoded = window.phpUnserialize ? window.phpUnserialize(str) : [];
            return Array.isArray(phpDecoded) ? phpDecoded : [];
        } catch {
            return [];
        }
    }


    
    setupSelectRestrictions() {
        const updateRestrictions = () => {
            const fieldSelects = document.querySelectorAll("select.config-str-field");
            const indexSelects = document.querySelectorAll("select.config-str-index");
    
            const selectedFields = new Set();
            const selectedIndices = new Set();
    
            fieldSelects.forEach(s => s.value && selectedFields.add(s.value));
            indexSelects.forEach(s => s.value && selectedIndices.add(s.value));
    
            fieldSelects.forEach(s => {
                const current = s.value;
                s.querySelectorAll("option").forEach(opt => {
                    const used = selectedFields.has(opt.value);
                    opt.disabled = used && opt.value !== current;
                });
            });
    
            indexSelects.forEach(s => {
                const current = s.value;
                s.querySelectorAll("option").forEach(opt => {
                    const used = selectedIndices.has(opt.value);
                    opt.disabled = used && opt.value !== current;
                });
            });
        };
    
        $(document)
            .off("change", "select.config-str-field")
            .on("change", "select.config-str-field", updateRestrictions);
    
        $(document)
            .off("change", "select.config-str-index")
            .on("change", "select.config-str-index", updateRestrictions);
    
        updateRestrictions();
    }
    

    setupFormSubmission() {
        $("#uploadProfile").off("submit").on("submit", function (e) {
            e.preventDefault();
    
            // 🧪 Проверка коэффициента
            const multiplierInput = document.querySelector("input[name='PRICE_MULTIPLIER']");
            const raw = multiplierInput?.value || "";
    
            if (raw.includes(",")) {
                alert("⚠️ Используйте точку вместо запятой. Например: 1.25");
                multiplierInput.focus();
                return;
            }
    
            if (!/^\d+(\.\d+)?$/.test(raw)) {
                alert("❗️ Некорректный формат коэффициента. Введите число, например: 1.00");
                multiplierInput.focus();
                return;
            }
    
            const formData = new FormData(this);
            formData.delete("CONFIG_STR_INDEX[]");
            formData.delete("CONFIG_STR_FIELD[]");
    
            // 🔗 Собираем CONFIG_STR[]
            const configStrRaw = [];
            const rows = document.querySelectorAll(".config-str-row");
    
            rows.forEach(row => {
                const fieldSelect = row.querySelector("select.config-str-field");
                const indexSelect = row.querySelector("select.config-str-index");
    
                const field = fieldSelect?.value || "";
                const index = parseInt(indexSelect?.value || "0", 10);
    
                if (index > 0 && index <= 30) {
                    configStrRaw[index - 1] = field;
                }
            });
    
            // 🔪 Обрезаем по последнему заполненному
            let lastUsedIndex = -1;
            configStrRaw.forEach((val, idx) => {
                if (val && val.trim() !== "") {
                    lastUsedIndex = idx;
                }
            });
    
            const configStr = configStrRaw.slice(0, lastUsedIndex + 1);
    
            //  Добавляем CONFIG_STR как JSON
            formData.append("CONFIG_STR", JSON.stringify(configStr));
    
            //  Собираем CONFIG_FORMAT из .config-format-wrapper
            const configFormatInputs = document.querySelectorAll(".config-format-wrapper input");
            const configFormatObj = {};
    
            configFormatInputs.forEach(input => {
                const name = input.name;
                let value = input.value;
    
                // Попытка привести к числу, если применимо
                if (!isNaN(value) && value.trim() !== "") {
                    value = parseFloat(value);
                }
    
                configFormatObj[name] = value;
            });
    
            formData.append("CONFIG_FORMAT", JSON.stringify(configFormatObj));



            //  Собираем CONFIG_EXTENSION из #option_extension
            const extensionInputs = document.querySelectorAll("#option_extension select, #option_extension input");
            const configExtensionObj = {};

            extensionInputs.forEach(input => {
                const name = input.name;
                if (!name || input.type === "hidden") return;

                const style = window.getComputedStyle(input);
                const isVisible = style.display !== "none" && style.visibility !== "hidden";
                if (!isVisible || input.offsetParent === null) return;

                let value;

                if (input.tagName === "SELECT") {
                    value = input.value;
                } else if (input.type === "number") {
                    value = parseFloat(input.value.replace(",", ".")) || 0;
                } else {
                    value = input.value;
                }

                configExtensionObj[name] = value;
            });

            formData.append("CONFIG_EXTENSION", JSON.stringify(configExtensionObj));


    
            formData.append("action", "change_profile");
    
            $.ajax({
                url: "/local/modules/altermax.uploader/handler/dispatcher.php",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: (response) => {
                    if (response.status === 'success') {
                        alert("✅ Профиль сохранён");
                    } else {
                        alert("❌ " + (response.message || "Ошибка при сохранении"));
                    }
                },
                error: () => {
                    alert("❌ Ошибка при загрузке данных");
                }
            });
        });
    }
    
    
    
    
    
}
