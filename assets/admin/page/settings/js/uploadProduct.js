class FileUploader {
    constructor() {

        
        this.preloadStart(); 
        this.displayFileName();
        this.setupTypeIBChangeListener();
        this.setupProfileSelectListener(); // отслеживание изменения профиля
        this.uploadForm = $("#uploadForm");
        this.statusMessage = $("#statusMessage")
        this.formContainer = $("#formContainer");
        this.fileInput = $("#fileInput");
        this.drawContainer = $("#drawContainer");

        // this.uploadForm.addEventListener("submit", (event) => {
        //     event.preventDefault();
        //     //this.handleFileUpload();
        // });

       this.handleUploadFile();

    }


    setupProfileSelectListener() {
        const profileSelect = $("select[name='profile_id']");
        if (profileSelect.length === 0) return;
    
        profileSelect.off("change").on("change", () => {
            const selectedProfile = profileSelect.val();
    
            if (this.optionContainer) {
                this.optionContainer.find("input[name='profile_id']").remove();
    
                const hidden = $("<input>", {
                    type: "hidden",
                    name: "profile_id",
                    value: selectedProfile
                });
    
                this.optionContainer.append(hidden);
    
                const formData = new FormData(this.uploadForm[0]);
                let typeIB = this.uploadForm.find("[name='typeIB']").val();
                formData.append("typeIB", typeIB);
                this.firstRender(formData);
            }
        });
    }

    getSectionIblock(sections) {
        const sectionContainer = document.getElementById("sectionContainer");
        sectionContainer.innerHTML = "";
    
        const label = document.createElement("label");
        //label.setAttribute("for", "section_id");
        label.innerHTML = `
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#007acc" viewBox="0 0 24 24">
        <path d="M4 5h16v2H4V5zm0 6h10v2H4v-2zm0 6h6v2H4v-2zm14-6.83 2.59 2.58L20 13l-4-4 4-4 1.41 1.41L18 10.17z"/>
      </svg>
            Выберите раздел
        `;
    
        const select = document.createElement("select");
        select.name = "section_id";
        select.classList.add("form-control");
    
        const defaultOption = document.createElement("option");
        defaultOption.value = "0";
        defaultOption.textContent = "Корневой каталог";
        select.appendChild(defaultOption);
    
        Object.entries(sections).forEach(([id, section]) => {
            const option = document.createElement("option");
            option.value = id;
    
            const indent = "&nbsp;".repeat((section.DEPTH_LEVEL - 1) * 4); // 4 пробела на уровень
            option.innerHTML = indent + (section.DEPTH_LEVEL > 1 ? "↳ " : "") + section.NAME;
    
            select.appendChild(option);
        });
    
        sectionContainer.appendChild(label);
        sectionContainer.appendChild(select);

        this.setupSectionChangeListener();
    }
    
    
    setupSectionChangeListener() {
        const sectionSelect = document.querySelector("select[name='section_id']");
        if (!sectionSelect) return;
    
        sectionSelect.addEventListener("change", () => {
            this.addSection(); // 🔁 Обновим скрытое поле при смене раздела
        });
    }

    setupTypeIBChangeListener() {
        const typeIBSelect = document.querySelector('select[name="typeIB"]');
        if (!typeIBSelect) return;
    
        typeIBSelect.addEventListener("change", () => {
            const selectedValue = typeIBSelect.value;
    
            $.ajax({
                url: "/local/modules/altermax.uploader/handler/dispatcher.php",
                type: "POST",
                data: { typeIB: selectedValue, action: "get_sections" },
                success: (response) => {
                    this.getSectionIblock(response); // ← передаём ответ сюда
                },
                error: () => {
                    alert("Ошибка при загрузке разделов.");
                }
            });
        });

         //  Принудительно инициируем событие при загрузке страницы
    typeIBSelect.dispatchEvent(new Event("change"));
    }
    

    displayFileName() {
        document.getElementById("fileInput").addEventListener("change", function () {
            const fileName = this.files[0] ? this.files[0].name : "Файл не выбран";
            document.getElementById("fileNameDisplay").textContent = fileName;
          });          
    }

    preloadStart() {
        $(document).ajaxStart(function() {
            $("#preloader").fadeIn(200);
        }).ajaxStop(function() {
            $("#preloader").fadeOut(200);
        });
    }

    handleUploadFile() {
        this.fileInput.on("change", () => { // Используем стрелочную функцию
            let formData = new FormData(this.uploadForm[0]);
            let typeIB = this.uploadForm.find("[name='typeIB']").val();
            formData.append("typeIB", typeIB);
           this.firstRender(formData);

        });
    }

    firstRender(formData) {

        formData.append("action", "start_first");

        $.ajax({
            url: "/local/modules/altermax.uploader/handler/dispatcher.php",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: (response) => { // Стрелочная функция сохраняет `this`
                this.fileData = response;
                this.drawContainer.empty();
                this.renderTable();
                this.renderOption();
                this.monitorPriceSelection();
                this.nameProfile();
                this.changeOption();
            },
            error: () => {
                alert("Ошибка загрузки файла.");
            }
        }); 

    }


    submitOptionForm() {

        
        const form = document.getElementById("uploadProduct");
        const formData = new FormData(form);
        if (!this.validateConfigStr()) return; // Прерываем, если есть конфликт

        formData.append("action", "render_new");

        $.ajax({
            url: "/local/modules/altermax.uploader/handler/dispatcher.php",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: (response) => { // Стрелочная функция сохраняет `this`
                this.drawContainer.empty();
                this.fileData = response;
                if(this.fileData.status == 'error') {
                 alert(this.fileData.message);
                } else {
                this.renderTable();
                this.renderOption();
                this.nameProfile();
                this.changeOption();
                }
            },
            error: () => {
                alert("Ошибка при отправке опций.");
            }
        });

    }

    changeOption() {
        const container = document.getElementById("option_extension");
    
        container.querySelectorAll("select").forEach(element => {
            element.addEventListener("change", () => {
                this.submitOptionForm(); // теперь this будет правильно указывать на FileUploader
            });
        });
    }

    renderOption() {
        this.optionContainer = $("#option_extension"); // Переинициализируем на всякий случай
    
        const labels = this.fileData.settings_extension.labels;
        const selects = this.fileData.settings_extension.select;
    
        Object.entries(selects).forEach(([key, config]) => {
            const labelText = labels[key] || key;
            this.createSelect(key, config, labelText);
        });
    
        // 🚀 Инициализация менеджера групп
        this.fieldManager = new FieldGroupManager(); // Предварительно подключённый класс
        this.fieldManager.addGroup("PRICE", ["DecimalSeparator", "ThousandSeparator"]);
        this.fieldManager.init();
    }
    
    
    

    nameProfile() {

        if(this.fileData.profile_id == -1) {
        this.optionContainer = $("#option_extension");
         const input = $(" <div id='option_check'><label>Имя профиля (введите если хотите сохранить настройки)</label> <input type='text' value = '"+this.fileData.profile_name+"' placeholder='Введите название' name ='profile_name'> </div>");
         this.optionContainer.append(input);
        }
         const filePath = $("<input type='hidden' value = '"+this.fileData.file_path+"' name ='file_path'>");
         this.optionContainer.append(filePath);

         const iblock_id = $("<input type='hidden' value = '"+this.fileData.iblock_id+"' name ='iblock_id'>");
         this.optionContainer.append(iblock_id);

         const profile_id = $("<input type='hidden' value='"+this.fileData.profile_id+"' name='profile_id'>");
         this.optionContainer.append(profile_id);

         this.addSection();
       

    }

    addSection() {
        if (!this.optionContainer) {
            return; // Контейнер ещё не инициализирован — не продолжаем
        }
    
        const sectionSelect = document.querySelector('select[name="section_id"]');
        if (sectionSelect) {
            const sectionId = sectionSelect.value;
    
            // Удалим старый input если он уже существует — на случай повторного вызова
            this.optionContainer.find("input[name='section_id']").remove();
    
            const section_id_input = $("<input>", {
                type: "hidden",
                name: "section_id",
                value: sectionId
            });
    
            this.optionContainer.append(section_id_input);
        }
    } 

    createSelect(key, values, labelText) {

        debugger;

        if (!this.optionContainer) this.optionContainer = $("#option_extension");
    
        const activeValue = values.active || null;
    
        // 🧱 Группируем оба селектора в общий блок
        let wrapper;
        if (key === "DecimalSeparator" || key === "ThousandSeparator") {
            wrapper = $("#option_price_settings");
        
            if (wrapper.length === 0) {
                wrapper = $(`
                    <div id="option_price_settings" class="price-settings-block">
                        <div class="price-settings-label">
                            💰 <strong>Настройки отображения цены</strong>
                        </div>
                    </div>
                `);
                this.optionContainer.append(wrapper);
            }
        }
         else {
            wrapper = $("<div>").addClass("option-group");
            this.optionContainer.append(wrapper);
        }
    
        const label = $("<label></label>").text(labelText).attr("for", key);
        const select = $("<select></select>").attr({ id: key, name: key });
    
        Object.entries(values).forEach(([value, text]) => {
            if (value === "active") return; // пропустить служебное поле
        
            const option = $("<option></option>").val(value).text(text);
            if (value === activeValue) {
                option.attr("selected", "selected");
            }
            select.append(option);
        });
        
    
        wrapper.append(label).append(select);
    }
    
    
    


    monitorPriceSelection() {
        const priceSettings = $("#option_price_settings");
    
        const checkPriceSelected = () => {
            let hasPrice = false;
            document.querySelectorAll("select[name='CONFIG_STR[]']").forEach(select => {
                if (select.value === "PRICE") {
                    hasPrice = true;
                }
            });
    
            if (hasPrice) {
                priceSettings.show();
                priceSettings.find("select").each(function() {
                    $(this).attr("name", $(this).attr("id"));
                });
            } else {
                priceSettings.hide();
                priceSettings.find("select").each(function() {
                    $(this).removeAttr("name");
                });
            }
        };
    
        // Обеспечим запуск после полного DOM-обновления
        setTimeout(() => {
            checkPriceSelected();
            document.querySelectorAll("select[name='CONFIG_STR[]']").forEach(select => {
                select.removeEventListener("change", checkPriceSelected);
                select.addEventListener("change", checkPriceSelected);
            });
        }, 0);
    }
    
    
    
    

    lockTypeIBSelect() {
        const typeIBSelect = document.querySelector('select[name="typeIB"]');
        if (!typeIBSelect) return;
    
        // Блокируем
        typeIBSelect.setAttribute("disabled", "disabled");
    
        const formGroup = typeIBSelect.closest(".form-group");
        if (!formGroup || formGroup.querySelector(".change-iblock-btn")) return;
    
        // Создаём кнопку
        const resetBtn = document.createElement("button");
        resetBtn.textContent = "Выбрать другой инфоблок";
        resetBtn.type = "button";
        resetBtn.className = "change-iblock-btn";
    
        resetBtn.addEventListener("click", () => {
            location.reload();
        });
    
        formGroup.appendChild(resetBtn);
    }
    


    renderConfigFormatFields(configObj = {}) {
        debugger;
        const wrapper = $("<div>")
            .addClass("config-format-wrapper")
            //.css("display", "none") // Скрыто по умолчанию
            .attr("id", "configFormatBlock");
    
        const title = $("<div>").addClass("config-format-title").text("🔧 Дополнительные параметры профиля");
        wrapper.append(title);
    
        for (const [key, meta] of Object.entries(configObj)) {
            const type = meta.type || "text";
            const label = meta.label || key;
            const defaultValue = meta.default ?? "";
    
            const group = $("<div>").addClass("form-group");
            const labelElement = $("<label>").attr("for", key).text(label);
            let input;
    
            if (type === "bool") {
                input = $("<input>").attr({ type: "checkbox", name: key, id: key }).prop("checked", Boolean(defaultValue));
            } else {
                input = $("<input>").attr({
                    type: type === "float" || type === "number" ? "number" : "text",
                    step: type === "float" ? "0.01" : undefined,
                    name: key,
                    id: key,
                    value: defaultValue
                });
            }
    
            group.append(labelElement, input);
            wrapper.append(group);
        }
    
        return wrapper;
    }
    
    
    highlightSelectedColumns() {
        const selects = document.querySelectorAll("select[name='CONFIG_STR[]']");
    
        selects.forEach(select => {
            const updateHighlight = () => {
                if (select.value) {
                    select.closest("th")?.classList.add("column-selected");
                } else {
                    select.closest("th")?.classList.remove("column-selected");
                }
            };
    
            updateHighlight(); // при инициализации
    
            select.removeEventListener("change", updateHighlight); // подстраховка
            select.addEventListener("change", updateHighlight);
        });
    }
    

    renderTable() {
        const configFormatBlock = this.renderConfigFormatFields(this.fileData.CONFIG_FORMAT || {});
    
        const form = $(`
            <form id="uploadProduct">
                <div id="option_extension"></div>
            </form>
        `);
    
        const toggleBtn = $(`
            <button type="button" class="toggle-config-btn" style="margin-bottom:12px;">
                🔼 Скрыть дополнительные параметры
            </button>
        `);

        toggleBtn.on("click", () => {
            const isVisible = configFormatBlock.is(":visible");
            configFormatBlock.slideToggle(200);
            toggleBtn.text(isVisible ? "🔽 Показать дополнительные параметры" : "🔼 Скрыть дополнительные параметры");
        });
    
        form.append(toggleBtn);
        form.append(configFormatBlock); // блок CONFIG_FORMAT — по умолчанию скрыт
    
        // 📊 Строим таблицу
        const configStr = this.fileData.config_str || [];
        const columnOptions = this.fileData.columnOptions || {};
        let table = `
            <table border="1">
                <thead><tr>`;
    
        this.fileData.rows[0].forEach((column, index) => {
            const selectedValue = configStr[index] || "";
    
            table += `
            <th class="select-cell">
                    <select name="CONFIG_STR[]" class="column-select" data-index="${index + 1}">
                        <option value="">Не использовать</option>`;
    
            for (const [key, label] of Object.entries(columnOptions)) {
                const selected = key === selectedValue ? "selected" : "";
                table += `<option value="${key}" ${selected}>${label}</option>`;
            }
    
            table += `</select></th>`;
        });
    
        table += `</tr></thead><tbody>`;
    
        this.fileData.rows.forEach(row => {
            table += "<tr>";
            row.forEach(cell => {
                table += `<td>${cell}</td>`;
            });
            table += "</tr>";
        });
    
        table += `</tbody></table>
            <button type="submit">Загрузить файл</button>`;
    
        form.append(table); //  Вставляем таблицу после доп. параметров
        this.drawContainer.empty().append(form); // ⬅️ вставляем всё в основной контейнер
    
        //  Инициализация поведения
        this.setupSelectRestrictions();
        document.querySelectorAll("select[name='CONFIG_STR[]']").forEach(select => {
            select.dispatchEvent(new Event("change"));
        });
        this.setupFormSubmission();
        this.lockTypeIBSelect();
        this.highlightSelectedColumns(); 
    }
    
    

    validateConfigStr() {
        const selects = document.querySelectorAll("select[name='CONFIG_STR[]']");
        const valueMap = new Map();
        let hasConflict = false;
    
        selects.forEach(select => {
            const value = select.value;
            if (!value) return;
    
            if (valueMap.has(value)) {
                valueMap.set(value, valueMap.get(value) + 1);
                hasConflict = true;
            } else {
                valueMap.set(value, 1);
            }
        });
    
        if (hasConflict) {
            let duplicates = [];
            valueMap.forEach((count, value) => {
                if (count > 1) {
                    duplicates.push(`${value} ×${count}`);
                }
            });
    
            const message = `⚠️ Обнаружены повторяющиеся типы данных:\n\n${duplicates.join("\n")}`;
            alert(message);
            return false;
        }
    
        return true;
    }
    
    

    setupSelectRestrictions() {
        let selects = document.querySelectorAll(".column-select");

        selects.forEach(select => {
            select.addEventListener("change", function() {
                let selectedValues = new Set();
                selects.forEach(s => {
                    if (s.value) {
                        selectedValues.add(s.value);
                    }
                });

                selects.forEach(s => {
                    let options = s.querySelectorAll("option");
                    options.forEach(option => {
                        option.disabled = selectedValues.has(option.value) && option.value !== s.value;
                    });
                });
            });
        });
    }


    showPopupResult(response) {
        const popup = $("#uploadResultPopup");
        const title = $("#popupTitle");
        const body = $("#popupBody");
        const closeBtn = $("#popupCloseBtn");
    
        title.text("");
        body.empty();
    
        if (response.status === "success" && Array.isArray(response.errors) && response.errors.length > 0) {
            title.text("⚠️ Импорт завершён с ошибками");
    
            const list = $("<ul></ul>");
            response.errors.forEach(errGroup => {
                if (Array.isArray(errGroup)) {
                    errGroup.forEach(msg => list.append(`<li>${msg}</li>`));
                }
            });
    
            body.append(list);
    
            // ✅ Добавлено товаров — если add это число и > 0
            if (typeof response.add === "number" && response.add > 0) {
                const info = $(`<div style="margin-top:12px;font-weight:bold;">
                    ✅ Успешно добавлено товаров: ${response.add}
                </div>`);
                body.append(info);
            }
    
        } else if (response.status === "success") {
            title.text("✅ Успешная загрузка");
            body.text(response.message || "Импорт выполнен без ошибок.");
        } else {
            title.text("❌ Произошла ошибка");
            body.text(response.message || "Не удалось загрузить данные.");
        }
    
        popup.addClass("show");
    
        closeBtn.off("click").on("click", () => {
            popup.removeClass("show");
        });
    }
    
    
    

    setupFormSubmission() {
        document.getElementById("uploadProduct").addEventListener("submit", (event) => {
            event.preventDefault();
    
            const form = event.target;
            const formData = new FormData(form);
    
            // Собираем CONFIG_FORMAT из config-format-wrapper
            const configInputs = document.querySelectorAll(".config-format-wrapper input");
            const configFormat = {};
    
            configInputs.forEach(input => {
                const key = input.name;
                let value;
    
                if (input.type === "checkbox") {
                    value = input.checked;
                } else if (input.type === "number") {
                    value = parseFloat(input.value.replace(",", ".")) || 0;
                } else {
                    value = input.value;
                }
    
                configFormat[key] = value;
            });

    
            formData.append("CONFIG_FORMAT", JSON.stringify(configFormat)); // 📦 JSON формат
    
            formData.append("action", "start_load");


            // 🧩 Собираем CONFIG_EXTENSION (все select + input из #option_extension, кроме profile_name)
            const configExtension = {};
            const extensionConfigKeys = Object.keys(this.fileData.settings_extension.select || {});

            extensionConfigKeys.forEach(key => {
                const input = document.querySelector(`#option_extension [name="${key}"]`);
                if (!input) return;

                const style = window.getComputedStyle(input);
                const isVisible = style.display !== "none" && style.visibility !== "hidden";

                if (!isVisible || input.offsetParent === null) return; // ⛔️ Только видимые

                let value;

                if (input.tagName === "SELECT") {
                    value = input.value;
                } else if (input.type === "number") {
                    value = parseFloat(input.value.replace(",", ".")) || 0;
                } else {
                    value = input.value;
                }

                configExtension[key] = value;
            });

            formData.append("CONFIG_EXTENSION", JSON.stringify(configExtension));


    
            fetch("/local/modules/altermax.uploader/handler/dispatcher.php", {
                method: "POST",
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                this.showPopupResult(data);
            })
            .catch(error => {
                this.showPopupResult({
                    status: "error",
                    message: "Произошла ошибка при отправке данных."
                });
                console.error("Ошибка:", error);
            });
        });
    }
    
}
